<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\UserNotification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Illuminate\View\View;

// FR-07: التنبيهات لكل المستخدمين
class NotificationController extends Controller
{
    public function index(Request $request): View
    {
        $filter = $request->query('filter') === 'unread' ? 'unread' : 'all';

        $notifications = $request->user()->userNotifications()
            ->when($filter === 'unread', fn ($q) => $q->unread())
            ->latest()
            ->paginate(15)
            ->withQueryString();

        $unread = $request->user()->userNotifications()->unread()->count();

        return view('notifications.index', compact('notifications', 'filter', 'unread'));
    }

    // يعلّم التنبيه مقروء، ويفتح الصفحة المرتبطة بيه لو موجودة
    public function open(Request $request, UserNotification $notification): RedirectResponse
    {
        abort_unless((int) $notification->user_id === (int) $request->user()->id, 403);

        $notification->update(['read_at' => $notification->read_at ?? now()]);

        $url = self::targetUrl($request->user(), $notification);

        return $url ? redirect($url) : back();
    }

    public function readAll(Request $request): RedirectResponse
    {
        $request->user()->userNotifications()->unread()->update(['read_at' => now()]);

        return back()->with('success', 'تم تعليم كل التنبيهات كمقروءة.');
    }

    // الصفحة المرتبطة بالتنبيه حسب نوع المستخدم.
    // لما تنضاف صفحات البلاغ للمواطن والشرطي أو صفحة المخالفة، تشتغل الروابط تلقائيًا.
    public static function targetUrl(User $user, UserNotification $n): ?string
    {
        $route = match ($n->related_type) {
            'report'    => match ($user->type) { 'admin' => 'admin.reports.show', 'police' => 'police.reports.show', default => 'citizen.reports.show' },
            'violation' => match ($user->type) { 'admin' => 'admin.violations.show', 'police' => 'police.violations.show', default => 'driver.violations.show' },
            'vehicle'   => match ($user->type) { 'police' => null, 'admin' => null, default => 'driver.vehicles.index' },
            default     => null,
        };

        if ($route === 'driver.vehicles.index') {
            return Route::has($route) && $user->isDriver() ? route($route) : null;
        }

        return ($route && $n->related_id && Route::has($route)) ? route($route, $n->related_id) : null;
    }
}
