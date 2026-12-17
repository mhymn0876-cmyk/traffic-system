<?php

namespace App\Http\Controllers;

use App\Models\Report;
use App\Models\User;
use App\Models\Vehicle;
use App\Models\Violation;
use Illuminate\Http\Request;
use Illuminate\View\View;

// FR-13: البحث والتصفية — للمدير والشرطي.
// المدير يبحث في البلاغات والمخالفات والمركبات والحسابات، والشرطي في الثلاثة الأولى.
class SearchController extends Controller
{
    public function __invoke(Request $request): View
    {
        $request->validate([
            'from' => ['nullable', 'date'],
            'to'   => ['nullable', 'date', 'after_or_equal:from'],
        ], [], ['from' => 'من تاريخ', 'to' => 'إلى تاريخ']);

        $isAdmin = $request->user()->isAdmin();
        $scopes  = $isAdmin ? ['reports', 'violations', 'vehicles', 'users'] : ['reports', 'violations', 'vehicles'];
        $scope   = in_array($request->query('scope'), $scopes, true) ? $request->query('scope') : 'all';

        $q      = trim((string) $request->query('q'));
        $status = $request->query('status');
        $from   = $request->query('from');
        $to     = $request->query('to');

        $searched = $q !== '' || $request->filled('status') || $request->filled('from') || $request->filled('to');
        $results  = collect();

        $dates = fn ($query) => $query
            ->when($from, fn ($w) => $w->whereDate('created_at', '>=', $from))
            ->when($to, fn ($w) => $w->whereDate('created_at', '<=', $to));

        if ($searched && in_array($scope, ['all', 'reports'], true)) {
            $results['reports'] = $dates(Report::query()->with('reporter.user'))
                ->when($q !== '', fn ($w) => $w->where(fn ($x) => $x
                    ->where('reference_no', 'like', "%{$q}%")
                    ->orWhere('location', 'like', "%{$q}%")
                    ->orWhere('area', 'like', "%{$q}%")))
                ->when($status && array_key_exists($status, config('traffic.report_statuses')), fn ($w) => $w->where('status', $status))
                ->latest()->take(25)->get();
        }

        if ($searched && in_array($scope, ['all', 'violations'], true)) {
            $results['violations'] = $dates(Violation::query()->with(['vehicle', 'type', 'officer.user']))
                ->when($q !== '', fn ($w) => $w->where(fn ($x) => $x
                    ->where('reference_no', 'like', "%{$q}%")
                    ->orWhereHas('vehicle', fn ($v) => $v->where('plate_number', 'like', "%{$q}%"))))
                ->when($status && array_key_exists($status, \App\Support\Labels::VIOLATION_STATUSES), fn ($w) => $w->where('status', $status))
                ->latest()->take(25)->get();
        }

        if ($searched && $q !== '' && in_array($scope, ['all', 'vehicles'], true)) {
            $results['vehicles'] = Vehicle::query()->with('owner.citizen.user')->withCount('violations')
                ->where(fn ($x) => $x->where('plate_number', 'like', "%{$q}%")->orWhere('owner_national_id', 'like', "%{$q}%"))
                ->take(25)->get();
        }

        if ($isAdmin && $searched && $q !== '' && in_array($scope, ['all', 'users'], true)) {
            $results['users'] = User::query()
                ->where(fn ($x) => $x->where('name', 'like', "%{$q}%")->orWhere('email', 'like', "%{$q}%")->orWhere('phone', 'like', "%{$q}%"))
                ->take(25)->get();
        }

        return view('search.index', compact('results', 'scope', 'scopes', 'searched', 'isAdmin'));
    }
}
