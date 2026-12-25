<?php

namespace App\Http\Controllers\Police;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Vehicle;
use App\Models\Violation;
use App\Models\ViolationType;
use App\Services\LicenseCheck;
use Illuminate\Support\Carbon;
use App\Exceptions\RegistryUnavailable;
use App\Services\RegistryClient;
use App\Services\VehicleLookup;
use App\Support\Notify;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

// FR-10 تحرير المخالفة، وFR-12 تسجيل السداد
class ViolationController extends Controller
{
    public function index(Request $request): View
    {
        $tabs = ['registered' => 'غير مسددة', 'expired' => 'انتهت مدتها', 'paid' => 'مسددة', 'cancelled' => 'ملغاة', 'all' => 'الكل'];
        $tab  = array_key_exists($request->query('tab'), $tabs) ? $request->query('tab') : 'registered';
        $mine = $request->boolean('mine');
        $q    = trim((string) $request->query('q'));

        $base = fn () => Violation::query()
            ->when($mine, fn ($w) => $w->where('officer_id', $request->user()->id))
            ->when($q !== '', fn ($w) => $w->where(fn ($x) => $x
                ->where('reference_no', 'like', "%{$q}%")
                ->orWhereHas('vehicle', fn ($v) => $v->where('plate_number', 'like', '%'.VehicleLookup::normalize($q).'%'))));

        $counts = collect($tabs)->keys()->mapWithKeys(fn ($t) => [$t => $t === 'all' ? $base()->count() : $base()->where('status', $t)->count()]);

        $violations = $base()
            ->when($tab !== 'all', fn ($w) => $w->where('status', $tab))
            ->with(['vehicle.activeImpoundment', 'type', 'officer.user'])
            ->when($tab === 'registered', fn ($w) => $w->orderBy('due_date'), fn ($w) => $w->latest('occurred_at'))
            ->paginate(15)->withQueryString();

        return view('police.violations.index', compact('violations', 'tabs', 'tab', 'counts', 'mine'));
    }

    // تحرير المخالفة صار من صفحة «الاستعلام عن مركبة»
    public function create(Request $request): RedirectResponse
    {
        return redirect()->route('police.vehicles.index', array_filter(['plate' => $request->query('plate')]));
    }

    // FR-10: مخالفة أو أكثر في مرة واحدة (مخالفة منفصلة لكل نوع)
    public function store(Request $request, RegistryClient $registry, LicenseCheck $licenses): RedirectResponse
    {
        $data = $request->validate([
            'vehicle_id'            => ['required', 'exists:vehicles,id'],
            'violation_type_ids'    => ['required', 'array', 'min:1'],
            'violation_type_ids.*'  => ['distinct', 'exists:violation_types,id'],
            'location'              => ['required', 'string', 'max:255'],
            'occurred_at'           => ['required', 'date', 'before_or_equal:now', 'after:'.now()->subDays(7)->toDateTimeString()],
            'driver_license_number' => ['nullable', 'string', 'max:30'],
            'details'               => ['nullable', 'string', 'max:1000'],
        ], [
            'violation_type_ids.required' => 'اختر نوع مخالفة واحدًا على الأقل.',
            'occurred_at.before_or_equal' => 'لا يمكن أن يكون وقت المخالفة في المستقبل.',
            'occurred_at.after'           => 'لا يمكن تحرير مخالفة مضى عليها أكثر من 7 أيام.',
        ], ['occurred_at' => 'وقت المخالفة', 'details' => 'ملاحظات']);

        $vehicle = Vehicle::findOrFail($data['vehicle_id']);

        // لا يجوز تحرير مخالفة على مركبة محجوزة
        if ($vehicle->isImpounded()) {
            return back()->withInput()->with('error', 'لا يمكن تحرير مخالفة على مركبة محجوزة.');
        }

        // FR-10: لا تُحرَّر مخالفة على لوحة غير موجودة في منظومة التسجيل.
        // لو المنظومة ما ترد، نكملوا بالنسخة المحلية (الشرطي شافها في ملف المركبة).
        $offline = false;
        try {
            if (! $registry->vehicle($vehicle->plate_number)) {
                return back()->withInput()->with('error', 'اللوحة غير مسجلة في منظومة تسجيل المركبات، فلا يمكن تحرير مخالفة عليها.');
            }
        } catch (RegistryUnavailable) {
            $offline = true;
        }

        $types = ViolationType::whereIn('id', $data['violation_type_ids'])->get();
        $licenseNo = ! empty($data['driver_license_number']) ? strtoupper(trim($data['driver_license_number'])) : null;

        // مخالفات الأوراق: ما تتحررش لو الورقة سارية (إلا لو المنظومة ما تردش)
        if (! $offline) {
            foreach (config('traffic.document_violation_types') as $field => $name) {
                if ($types->contains('name', $name) && $vehicle->documentStatus($field) !== 'expired' && $vehicle->{$field}) {
                    return back()->withInput()->with('error', "لا يمكن تحرير مخالفة «{$name}» لأن الورقة سارية حتى {$vehicle->{$field}->format('Y-m-d')}.");
                }
            }
        }

        // مخالفة انتهاء رخصة القيادة: تتحرر فقط لو رخصة السائق منتهية فعلًا
        if ($types->contains('name', config('traffic.license_violation_type'))) {
            if (! $licenseNo) {
                return back()->withInput()->with('error', 'أدخل رقم رخصة السائق لتحرير مخالفة انتهاء رخصة القيادة.');
            }
            $lic = $licenses->byNumber($licenseNo);
            $msg = match ($lic['status']) {
                'valid'     => 'لا يمكن تحرير مخالفة انتهاء رخصة القيادة لأن الرخصة '.$licenseNo.' سارية حتى '.$lic['expiry']->format('Y-m-d').'.',
                'not_found' => 'لا توجد رخصة قيادة بالرقم '.$licenseNo.' في منظومة التسجيل.',
                default     => null, // expired، أو المنظومة ما تردش
            };
            if ($msg) {
                return back()->withInput()->with('error', $msg);
            }
        }

        // مهلة السداد تُحسب من وقت وقوع المخالفة. لو فاتت قبل التحرير، تتسجل المخالفة «منتهية المدة» فورًا
        $dueDate = Carbon::parse($data['occurred_at'])->addDays(config('traffic.violation_payment_days', 3));
        $lapsed = $dueDate->isPast();

        $created = DB::transaction(function () use ($data, $request, $vehicle, $licenseNo, $dueDate, $lapsed) {
            $list = collect();

            foreach ($data['violation_type_ids'] as $typeId) {
                $violation = Violation::create([
                    'reference_no'          => Violation::nextReference(),
                    'vehicle_id'            => $vehicle->id,
                    'officer_id'            => $request->user()->id,
                    'violation_type_id'     => $typeId,
                    'driver_license_number' => $licenseNo,
                    'location'              => $data['location'],
                    'occurred_at'           => $data['occurred_at'],
                    'details'               => $data['details'] ?? null,
                    'due_date'              => $dueDate,
                    'status'                => $lapsed ? 'expired' : 'registered',
                ]);
                $violation->load('type');

                AuditLog::record('violation_created', $violation, null, [
                    'reference_no' => $violation->reference_no, 'plate_number' => $vehicle->plate_number,
                    'type' => $violation->type->name, 'fine' => $violation->type->fine_amount,
                    'driver_license_number' => $violation->driver_license_number, 'status' => $violation->status,
                ]);

                Notify::user($vehicle->owner_id, $lapsed ? 'violation_expired' : 'violation_created',
                    $lapsed ? 'مخالفة مرورية منتهية المدة' : 'مخالفة مرورية جديدة',
                    $lapsed
                        ? "تم تحرير مخالفة «{$violation->type->name}» على المركبة {$vehicle->plate_number}، وقد انتهت مهلة سدادها في {$violation->due_date->format('Y-m-d')}. المركبة مطلوبة للحجز."
                        : "تم تحرير مخالفة «{$violation->type->name}» على المركبة {$vehicle->plate_number}. يرجى سدادها قبل {$violation->due_date->format('Y-m-d')} في مكتب المرور.",
                    'violation', $violation->id);

                $list->push($violation);
            }

            return $list;
        });

        $refs = $created->pluck('reference_no')->implode('، ');
        $total = number_format($created->sum(fn ($v) => (float) $v->type->fine_amount));

        $msg = $created->count() > 1
            ? "تم تحرير {$created->count()} مخالفات ({$refs}) بإجمالي {$total} دينار."
            : "تم تحرير المخالفة {$refs} بغرامة {$total} دينار.";
        if ($lapsed) {
            $msg .= ' مهلة السداد انتهت بالفعل، فالمركبة مطلوبة للحجز.';
        }

        return back()->with('success', $msg);
    }

    public function show(Violation $violation): View
    {
        $violation->load(['vehicle.owner.user', 'vehicle.activeImpoundment', 'type', 'officer.user']);
        $logs = AuditLog::with('user')->where('entity_type', 'Violation')->where('entity_id', $violation->id)->latest('created_at')->get();

        return view('violations.show', compact('violation', 'logs'));
    }

    // FR-12: السداد نقدًا في مكتب المرور. الشرطي يستلم المبلغ ويسجله، والنظام يولّد إيصال برقم متسلسل.
    public function pay(Request $request, Violation $violation): RedirectResponse
    {
        if (! in_array($violation->status, ['registered', 'expired'], true)) {
            return back()->with('error', 'هذه المخالفة غير مطلوب سدادها.');
        }

        // منع تضارب المصالح: اللي حرر المخالفة ما يسجلش سدادها
        if ((int) $violation->officer_id === (int) $request->user()->id) {
            return back()->with('error', 'لا يمكنك تسجيل سداد مخالفة حررتها بنفسك. يسجّل سدادها شرطي آخر.');
        }

        $violation->loadMissing('type', 'vehicle');

        DB::transaction(function () use ($violation) {
            $old = $violation->status;
            $violation->update([
                'status'         => 'paid',
                'paid_at'        => now(),
                'receipt_number' => Violation::nextReceipt(),
                'paid_amount'    => $violation->type?->fine_amount ?? 0,
            ]);

            // سجل الإجراءات هو اللي يحدد مين استلم الفلوس (ومنه تُحسب الخزينة اليومية)
            AuditLog::record('violation_paid', $violation, ['status' => $old], [
                'status' => 'paid', 'receipt_number' => $violation->receipt_number, 'paid_amount' => $violation->paid_amount,
            ]);

            Notify::user($violation->vehicle?->owner_id, 'violation_paid', 'تم تسجيل سداد المخالفة',
                "تم تسجيل سداد المخالفة رقم {$violation->reference_no} بإيصال رقم {$violation->receipt_number}.", 'violation', $violation->id);
        });

        $msg = "تم تسجيل السداد بإيصال رقم {$violation->receipt_number}.";
        $vehicle = $violation->vehicle;
        if ($vehicle?->isImpounded()) {
            $msg .= $vehicle->violations()->whereIn('status', ['registered', 'expired'])->exists()
                ? ' ما زالت على المركبة مخالفات مستحقة، ولا يمكن الإفراج عنها قبل سدادها.'
                : ' يمكنك الآن الإفراج عن المركبة.';
        }

        return back()->with('success', $msg)->with('receipt', $violation->id);
    }

    // إيصال للطباعة
    public function receipt(Violation $violation): View
    {
        abort_unless($violation->receipt_number, 404);
        $violation->load(['vehicle', 'type']);
        $collector = AuditLog::with('user')->where('action', 'violation_paid')
            ->where('entity_type', 'Violation')->where('entity_id', $violation->id)->latest('created_at')->first()?->user;

        return view('violations.receipt', compact('violation', 'collector'));
    }
}
