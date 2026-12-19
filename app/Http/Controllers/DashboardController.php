<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Impoundment;
use App\Models\Report;
use App\Models\User;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    // /dashboard: يحوّل المستخدم للوحة نوعه
    public function __invoke(Request $request)
    {
        return redirect()->route(match ($request->user()->type) {
            'admin'  => 'admin.dashboard',
            'police' => 'police.dashboard',
            default  => 'citizen.dashboard',
        });
    }

    // لوحة المواطن، وتظهر فيها بيانات السائق لو ربط هويته
    public function citizen(Request $request)
    {
        $user    = $request->user();
        $citizen = $user->citizen;
        $driver  = $citizen?->driver;

        $reports = $citizen ? $citizen->reports() : Report::query()->whereRaw('1 = 0');

        $stats = [
            'reports_total' => (clone $reports)->count(),
            'reports_open'  => (clone $reports)->whereIn('status', ['new', 'under_review', 'forwarded'])->count(),
            'unread'        => $user->userNotifications()->unread()->count(),
        ];

        $latestReports = (clone $reports)->latest()->take(5)->get();

        $driverInfo = null;
        if ($driver) {
            $driverInfo = [
                'license'     => $driver->drivingLicense,
                'vehicles'    => $driver->vehicles()->count(),
                'unpaid'      => $driver->violations()->where('violations.status', 'registered')->count(),
                'expired'     => $driver->violations()->where('violations.status', 'expired')->count(),
            ];
        }

        return view('dashboards.citizen', compact('stats', 'latestReports', 'driverInfo'));
    }

    // لوحة الشرطي
    public function police(Request $request)
    {
        $officer = $request->user()->policeOfficer;

        $stats = [
            'forwarded'        => $officer->assignedReports()->where('status', 'forwarded')->count(),
            'violations_today' => $officer->issuedViolations()->whereDate('created_at', today())->count(),
            'unpaid'           => \App\Models\Violation::where('status', 'registered')->count(),
            'required'         => $this->requiredVehicles()->count(),
        ];

        $latestReports = $officer->assignedReports()->where('status', 'forwarded')->oldest('updated_at')->take(5)->get();

        $required = $this->requiredVehicles()
            ->withCount(['violations as expired_count' => fn ($q) => $q->where('status', 'expired')])
            ->take(5)->get();

        $myRecent = $officer->issuedViolations()->with(['vehicle', 'type'])->latest()->take(5)->get();

        return view('dashboards.police', compact('officer', 'stats', 'latestReports', 'required', 'myRecent'));
    }

    // لوحة مدير النظام
    public function admin(Request $request)
    {
        $user = $request->user();

        $stats = [
            'unhandled' => Report::unhandled()->count(),
            'mine'      => Report::where('handled_by', $user->id)->where('status', 'under_review')->count(),
            'users'     => User::count(),
            'impounded' => Impoundment::where('status', 'active')->count(),
        ];

        // توزيع البلاغات حسب الحالة وحسب النوع (للأشرطة في اللوحة)
        $byStatus = Report::selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status');
        $byType   = Report::selectRaw('type, count(*) as total')->groupBy('type')->orderByDesc('total')->pluck('total', 'type');

        // أقدم بلاغ ينتظر: لو تجاوز مدة التذكير يظهر تحذير
        $oldest = Report::unhandled()->oldest()->first();
        $overdue = $oldest && $oldest->created_at->lt(now()->subHours(config('traffic.report_handling_reminder_hours', 2)));

        $latestUnhandled = Report::unhandled()->oldest()->take(5)->get();
        $activity = AuditLog::with('user')->where('action', '!=', 'login')->where('action', '!=', 'logout')
            ->latest('created_at')->latest('id')->take(6)->get();

        return view('dashboards.admin', compact('stats', 'byStatus', 'byType', 'latestUnhandled', 'activity', 'overdue', 'oldest'));
    }

    // مركبات عليها مخالفات منتهية وغير محجوزة
    private function requiredVehicles()
    {
        return \App\Models\Vehicle::whereHas('violations', fn ($q) => $q->where('status', 'expired'))
            ->whereDoesntHave('impoundments', fn ($q) => $q->where('impoundments.status', 'active'));
    }
}
