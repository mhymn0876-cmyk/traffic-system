<?php

namespace App\Http\Controllers\Driver;

use App\Http\Controllers\Controller;
use App\Models\Violation;
use Illuminate\Http\Request;
use Illuminate\View\View;

// FR-11: مخالفات السائق (على كل المركبات المسجلة باسمه)
class ViolationController extends Controller
{
    public function index(Request $request): View
    {
        $driver = $request->user()->citizen->driver;
        $tab = in_array($request->query('tab'), ['due', 'paid', 'all'], true) ? $request->query('tab') : 'due';

        $mine = fn () => $driver->violations();
        $counts = [
            'due'  => $mine()->whereIn('violations.status', ['registered', 'expired'])->count(),
            'paid' => $mine()->where('violations.status', 'paid')->count(),
            'all'  => $mine()->count(),
        ];

        $dueTotal = $mine()->whereIn('violations.status', ['registered', 'expired'])->with('type')->get()
            ->sum(fn ($v) => (float) $v->type?->fine_amount);

        $violations = $mine()
            ->when($tab === 'due', fn ($q) => $q->whereIn('violations.status', ['registered', 'expired'])->orderBy('due_date'))
            ->when($tab === 'paid', fn ($q) => $q->where('violations.status', 'paid')->latest('paid_at'))
            ->when($tab === 'all', fn ($q) => $q->latest('occurred_at'))
            ->with(['vehicle.activeImpoundment', 'type'])
            ->paginate(12)->withQueryString();

        return view('driver.violations.index', compact('violations', 'counts', 'tab', 'dueTotal'));
    }

    public function show(Request $request, Violation $violation): View
    {
        abort_unless((int) $violation->vehicle?->owner_id === (int) $request->user()->id, 403);

        $violation->load(['vehicle.owner.user', 'vehicle.activeImpoundment', 'type', 'officer.user']);
        $logs = collect(); // سجل الإجراءات الداخلي ما يظهرش للسائق

        return view('violations.show', compact('violation', 'logs'));
    }
}
