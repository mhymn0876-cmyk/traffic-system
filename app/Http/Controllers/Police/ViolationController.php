<?php

namespace App\Http\Controllers\Police;

use App\Exceptions\RegistryUnavailable;
use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Vehicle;
use App\Models\Violation;
use App\Models\ViolationType;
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
            ->with(['vehicle', 'type', 'officer.user', 'impoundment'])
            ->when($tab === 'registered', fn ($w) => $w->orderBy('due_date'), fn ($w) => $w->latest('occurred_at'))
            ->paginate(15)->withQueryString();

        return view('police.violations.index', compact('violations', 'tabs', 'tab', 'counts', 'mine'));
    }

    // خطوة 1: رقم اللوحة ← خطوة 2: بيانات المخالفة
    public function create(Request $request, VehicleLookup $lookup): View
    {
        $vehicle = null;
        $fromRegistry = false;
        $lookupError = null;

        if ($request->filled('plate')) {
            try {
                [$vehicle, $fromRegistry] = $lookup->find($request->query('plate'));
                $lookupError = $vehicle ? null : 'اللوحة «'.VehicleLookup::normalize($request->query('plate')).'» غير مسجلة في منظومة تسجيل المركبات. تأكد من الرقم.';
            } catch (RegistryUnavailable $e) {
                $lookupError = $e->getMessage();
            }
        }

        $vehicle?->load(['owner.user', 'violations' => fn ($q) => $q->whereIn('status', ['registered', 'expired'])->with('type')]);
        $types = ViolationType::orderBy('name')->get();

        return view('police.violations.create', compact('vehicle', 'fromRegistry', 'lookupError', 'types'));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'vehicle_id'        => ['required', 'exists:vehicles,id'],
            'violation_type_id' => ['required', 'exists:violation_types,id'],
            'location'          => ['required', 'string', 'max:255'],
            'occurred_at'       => ['required', 'date', 'before_or_equal:now', 'after:'.now()->subDays(7)->toDateTimeString()],
            'details'           => ['nullable', 'string', 'max:1000'],
        ], [
            'occurred_at.before_or_equal' => 'لا يمكن أن يكون وقت المخالفة في المستقبل.',
            'occurred_at.after'           => 'لا يمكن تحرير مخالفة مضى عليها أكثر من 7 أيام.',
        ], ['violation_type_id' => 'نوع المخالفة', 'occurred_at' => 'وقت المخالفة', 'details' => 'ملاحظات']);

        // ما يجوزش تحرير مخالفة على مركبة محجوزة
        if (Vehicle::findOrFail($data['vehicle_id'])->isImpounded()) {
            return back()->withInput()->with('error', 'لا يمكن تحرير مخالفة على مركبة محجوزة.');
        }

        $violation = DB::transaction(function () use ($data, $request) {
            $violation = Violation::create($data + [
                'reference_no' => Violation::nextReference(),
                'officer_id'   => $request->user()->id,
                'status'       => 'registered',
            ]); // due_date = occurred_at + 3 أيام (تلقائيًا من الـModel)

            $violation->load(['vehicle', 'type']);

            AuditLog::record('violation_created', $violation, null, [
                'reference_no' => $violation->reference_no, 'plate_number' => $violation->vehicle->plate_number,
                'type' => $violation->type->name, 'fine' => $violation->type->fine_amount,
            ]);

            Notify::user($violation->vehicle->owner_id, 'violation_created', 'مخالفة مرورية جديدة',
                "تم تحرير مخالفة «{$violation->type->name}» على المركبة {$violation->vehicle->plate_number}. يرجى سدادها قبل {$violation->due_date->format('Y-m-d')} في مكتب المرور.",
                'violation', $violation->id);

            return $violation;
        });

        return redirect()->route('police.violations.show', $violation)
            ->with('success', "تم تحرير المخالفة {$violation->reference_no}. آخر موعد للسداد {$violation->due_date->format('Y-m-d')}.");
    }

    public function show(Violation $violation): View
    {
        $violation->load(['vehicle.owner.user', 'type', 'officer.user', 'impoundment']);
        $logs = AuditLog::with('user')->where('entity_type', 'Violation')->where('entity_id', $violation->id)->latest('created_at')->get();

        return view('violations.show', compact('violation', 'logs'));
    }

    // FR-12: السداد يصير في مكتب المرور، والشرطي يسجّله هنا
    public function pay(Request $request, Violation $violation): RedirectResponse
    {
        if (! in_array($violation->status, ['registered', 'expired'], true)) {
            return back()->with('error', 'هذه المخالفة غير مطلوب سدادها.');
        }

        DB::transaction(function () use ($violation) {
            $old = $violation->status;
            $violation->update(['status' => 'paid', 'paid_at' => now()]);

            AuditLog::record('violation_paid', $violation, ['status' => $old], ['status' => 'paid']);

            Notify::user($violation->vehicle?->owner_id, 'violation_paid', 'تم تسجيل سداد المخالفة',
                "تم تسجيل سداد المخالفة رقم {$violation->reference_no}.", 'violation', $violation->id);
        });

        $msg = 'تم تسجيل السداد.';
        $vehicle = $violation->vehicle;
        if ($vehicle?->isImpounded()) {
            $msg .= $vehicle->violations()->whereIn('status', ['registered', 'expired'])->exists()
                ? ' ما زالت على المركبة مخالفات مستحقة، ولا يمكن الإفراج عنها قبل سدادها.'
                : ' يمكنك الآن الإفراج عن المركبة.';
        }

        return back()->with('success', $msg);
    }
}
