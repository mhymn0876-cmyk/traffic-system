<?php

namespace App\Http\Controllers\Police;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Impoundment;
use App\Models\Vehicle;
use App\Models\Violation;
use App\Support\Notify;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

// FR-12: الحجز والإفراج
// مطلوبة للحجز = مخالفة انتهت مدتها (violations:expire) وما عندهاش حجز
class ImpoundmentController extends Controller
{
    public function index(Request $request): View
    {
        $tab = in_array($request->query('tab'), ['required', 'active', 'released'], true) ? $request->query('tab') : 'required';

        // الحجز يكون على المركبة: كل مركبة تظهر مرة وحدة حتى لو عليها أكثر من مخالفة منتهية
        $required = fn () => Vehicle::whereHas('violations', fn ($q) => $q->where('status', 'expired'))
            ->whereDoesntHave('impoundments', fn ($q) => $q->where('impoundments.status', 'active'));

        $counts = [
            'required' => $required()->count(),
            'active'   => Impoundment::where('status', 'active')->count(),
            'released' => Impoundment::where('status', 'released')->count(),
        ];

        $items = $tab === 'required'
            ? $required()->with(['owner.user', 'violations' => fn ($q) => $q->whereIn('status', ['registered', 'expired'])->with('type')->orderBy('due_date')])
                ->paginate(12)->withQueryString()
            : Impoundment::where('status', $tab)
                ->with(['violation.vehicle.owner.user', 'violation.type', 'violation.vehicle.violations' => fn ($q) => $q->whereIn('status', ['registered', 'expired'])->with('type')])
                ->latest($tab === 'active' ? 'impounded_at' : 'released_at')->paginate(12)->withQueryString();

        return view('police.impoundments.index', compact('items', 'tab', 'counts'));
    }

    // الحجز على المركبة، ويرتبط بأقدم مخالفة منتهية عليها
    public function store(Request $request, Vehicle $vehicle): RedirectResponse
    {
        $data = $request->validate(['location' => ['required', 'string', 'max:255']], [], ['location' => 'مكان الحجز']);

        if ($vehicle->isImpounded()) {
            return back()->with('error', 'المركبة محجوزة مسبقًا.');
        }

        $violation = $vehicle->violations()->where('status', 'expired')->whereDoesntHave('impoundment')->orderBy('due_date')->first();
        if (! $violation) {
            return back()->with('error', 'المركبة غير مطلوبة للحجز.');
        }

        DB::transaction(function () use ($violation, $data) {
            $imp = Impoundment::create([
                'violation_id' => $violation->id, 'impounded_at' => now(), 'location' => $data['location'], 'status' => 'active',
            ]);

            AuditLog::record('vehicle_impounded', $imp, null, [
                'plate_number' => $violation->vehicle->plate_number, 'reference_no' => $violation->reference_no, 'location' => $data['location'],
            ]);

            Notify::user($violation->vehicle->owner_id, 'vehicle_impounded', 'تم حجز مركبتك',
                "تم حجز المركبة {$violation->vehicle->plate_number} في «{$data['location']}» بسبب عدم سداد المخالفة {$violation->reference_no}. يتم الإفراج بعد السداد.",
                'violation', $violation->id);
        });

        return redirect()->route('police.impoundments.index', ['tab' => 'active'])
            ->with('success', "تم تسجيل حجز المركبة {$violation->vehicle->plate_number}.");
    }

    public function release(Impoundment $impoundment): RedirectResponse
    {
        $violation = $impoundment->violation()->with('vehicle')->first();

        if ($impoundment->status !== 'active') {
            return back()->with('error', 'تم الإفراج عن المركبة مسبقًا.');
        }
        // الإفراج بعد سداد كل مخالفات المركبة المستحقة، مش بس المخالفة اللي انحجزت بسببها
        $unpaid = $violation->vehicle->violations()->whereIn('status', ['registered', 'expired'])->pluck('reference_no');
        if ($unpaid->isNotEmpty()) {
            return back()->with('error', 'لا يمكن الإفراج عن المركبة قبل سداد جميع مخالفاتها المستحقة: '.$unpaid->implode('، ').'.');
        }

        DB::transaction(function () use ($impoundment, $violation) {
            $impoundment->update(['status' => 'released', 'released_at' => now()]);

            AuditLog::record('vehicle_released', $impoundment, ['status' => 'active'], [
                'status' => 'released', 'plate_number' => $violation->vehicle->plate_number,
            ]);

            Notify::user($violation->vehicle->owner_id, 'vehicle_released', 'تم الإفراج عن مركبتك',
                "تم الإفراج عن المركبة {$violation->vehicle->plate_number}. يمكنك استلامها من «{$impoundment->location}».",
                'violation', $violation->id);
        });

        return back()->with('success', "تم الإفراج عن المركبة {$violation->vehicle->plate_number}.");
    }
}
