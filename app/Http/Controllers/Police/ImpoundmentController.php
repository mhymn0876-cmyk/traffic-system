<?php

namespace App\Http\Controllers\Police;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Impoundment;
use App\Models\Vehicle;
use App\Services\LicenseCheck;
use App\Support\Notify;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

// FR-12: الحجز والإفراج. الحجز على المركبة بأحد ثلاثة أسباب:
// رخصة السائق منتهية، أو القيادة دون رخصة، أو مخالفة انتهت مهلة سدادها
class ImpoundmentController extends Controller
{
    public function index(Request $request): View
    {
        $tab = in_array($request->query('tab'), ['required', 'active', 'released'], true) ? $request->query('tab') : 'required';

        // مطلوبة للحجز = عليها مخالفة انتهت مهلتها وغير محجوزة (كل مركبة مرة واحدة)
        $required = fn () => Vehicle::whereHas('violations', fn ($q) => $q->where('status', 'expired'))
            ->whereDoesntHave('impoundments', fn ($q) => $q->where('status', 'active'));

        $counts = [
            'required' => $required()->count(),
            'active'   => Impoundment::where('status', 'active')->count(),
            'released' => Impoundment::where('status', 'released')->count(),
        ];

        $due = fn ($q) => $q->whereIn('status', ['registered', 'expired'])->with('type')->orderBy('due_date');

        $items = $tab === 'required'
            ? $required()->with(['owner.user', 'violations' => $due])->paginate(12)->withQueryString()
            : Impoundment::where('status', $tab)->with(['vehicle.owner.user', 'vehicle.violations' => $due])
                ->latest($tab === 'active' ? 'impounded_at' : 'released_at')->paginate(12)->withQueryString();

        return view('police.impoundments.index', compact('items', 'tab', 'counts'));
    }

    public function store(Request $request, Vehicle $vehicle, LicenseCheck $licenses): RedirectResponse
    {
        $data = $request->validate([
            'reason'                => ['required', Rule::in(array_keys(Impoundment::REASONS))],
            'location'              => ['required', 'string', 'max:255'],
            'driver_license_number' => ['nullable', 'string', 'max:30'],
            'note'                  => ['nullable', 'string', 'max:500'],
        ], ['reason.required' => 'اختر سبب الحجز.'], ['reason' => 'سبب الحجز', 'location' => 'مكان الحجز']);

        if ($vehicle->isImpounded()) {
            return back()->with('error', 'المركبة محجوزة مسبقًا.');
        }

        // نتحقق من السبب في الخادم، ما نعتمدش على الواجهة بس
        $check = match ($data['reason']) {
            'unpaid_violation' => $vehicle->violations()->where('status', 'expired')->exists() ? null : 'لا توجد على المركبة مخالفة انتهت مهلة سدادها.',
            'expired_license'  => ($r = $licenses->byNumber($data['driver_license_number']))['status'] === 'expired' ? null
                                  : ($r['status'] === 'unavailable' ? 'تعذّر التحقق من الرخصة لأن منظومة التسجيل لا تستجيب.' : 'الرخصة المدخلة ليست منتهية.'),
            'no_license'       => in_array(($r = $licenses->byNumber($data['driver_license_number']))['status'], ['not_found'], true) ? null
                                  : ($r['status'] === 'unavailable' ? 'تعذّر التحقق من الرخصة لأن منظومة التسجيل لا تستجيب.' : 'السائق يحمل رخصة مسجلة، فلا يصح سبب «القيادة دون رخصة».'),
        };
        if ($check) {
            return back()->with('error', $check);
        }

        DB::transaction(function () use ($vehicle, $data) {
            $imp = Impoundment::create($data + ['vehicle_id' => $vehicle->id, 'impounded_at' => now(), 'status' => 'active']);

            AuditLog::record('vehicle_impounded', $imp, null, [
                'plate_number' => $vehicle->plate_number, 'reason' => $data['reason'],
                'driver_license_number' => $data['driver_license_number'] ?? null, 'location' => $data['location'],
            ]);

            Notify::user($vehicle->owner_id, 'vehicle_impounded', 'تم حجز مركبتك',
                "تم حجز المركبة {$vehicle->plate_number} في «{$data['location']}». السبب: {$imp->reasonLabel()}.",
                'vehicle', $vehicle->id);
        });

        return back()->with('success', "تم حجز المركبة {$vehicle->plate_number}. السبب: ".Impoundment::REASONS[$data['reason']].'.');
    }

    // الإفراج: سداد كل المخالفات المستحقة، وفي حجز الرخصة لازم سائق برخصة سارية يستلم المركبة
    public function release(Request $request, Impoundment $impoundment, LicenseCheck $licenses): RedirectResponse
    {
        $vehicle = $impoundment->vehicle;

        if ($impoundment->status !== 'active') {
            return back()->with('error', 'تم الإفراج عن المركبة مسبقًا.');
        }

        $unpaid = $vehicle->dueViolations()->pluck('reference_no');
        if ($unpaid->isNotEmpty()) {
            return back()->with('error', 'لا يمكن الإفراج عن المركبة قبل سداد جميع مخالفاتها المستحقة: '.$unpaid->implode('، ').'.');
        }

        $receiver = null;
        if ($impoundment->isForLicense()) {
            $request->validate(['receiver_license' => ['required', 'string', 'max:30']], [
                'receiver_license.required' => 'أدخل رقم رخصة السائق الذي سيستلم المركبة.',
            ]);
            $receiver = $licenses->byNumber($request->input('receiver_license'));
            if ($receiver['status'] !== 'valid') {
                return back()->withInput()->with('error', match ($receiver['status']) {
                    'expired'     => 'رخصة المستلم منتهية أيضًا. يجب أن يستلم المركبة سائق يحمل رخصة سارية.',
                    'unavailable' => 'تعذّر التحقق من رخصة المستلم لأن منظومة التسجيل لا تستجيب.',
                    default       => 'لا توجد رخصة بهذا الرقم في منظومة التسجيل.',
                });
            }
        }

        DB::transaction(function () use ($impoundment, $vehicle, $receiver) {
            $impoundment->update(['status' => 'released', 'released_at' => now()]);

            AuditLog::record('vehicle_released', $impoundment, ['status' => 'active'], array_filter([
                'status' => 'released', 'plate_number' => $vehicle->plate_number,
                'driver_license_number' => $receiver['number'] ?? null,
            ]));

            Notify::user($vehicle->owner_id, 'vehicle_released', 'تم الإفراج عن مركبتك',
                "تم الإفراج عن المركبة {$vehicle->plate_number}".($receiver ? " وتسلّمها {$receiver['name']}" : '').'.',
                'vehicle', $vehicle->id);
        });

        return back()->with('success', "تم الإفراج عن المركبة {$vehicle->plate_number}.");
    }
}
