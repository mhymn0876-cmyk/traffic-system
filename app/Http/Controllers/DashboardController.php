<?php

namespace App\Http\Controllers;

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
            'unpaid'           => $officer->issuedViolations()->where('status', 'registered')->count(),
            'unread'           => $request->user()->userNotifications()->unread()->count(),
        ];

        $latestReports = $officer->assignedReports()->where('status', 'forwarded')->latest()->take(5)->get();

        return view('dashboards.police', compact('officer', 'stats', 'latestReports'));
    }

    // لوحة مدير النظام
    public function admin(Request $request)
    {
        $user = $request->user();

        $stats = [
            'unhandled'    => Report::unhandled()->count(),
            'mine'         => Report::where('handled_by', $user->id)->where('status', 'under_review')->count(),
            'users'        => User::count(),
            'impounded'    => Impoundment::where('status', 'active')->count(),
        ];

        $latestUnhandled = Report::unhandled()->oldest()->take(5)->get();

        return view('dashboards.admin', compact('stats', 'latestUnhandled'));
    }
}
