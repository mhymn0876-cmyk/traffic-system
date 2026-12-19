<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

// يحمي مجموعات الصفحات حسب نوع المستخدم
// الاستخدام: ->middleware('type:admin') أو ->middleware('type:police,admin')
// القيمة driver تعني مواطن ربط هويته (عنده سجل في جدول drivers)
class EnsureUserType
{
    public function handle(Request $request, Closure $next, string ...$types): Response
    {
        $user = $request->user();

        abort_unless($user, 403);

        $allowed = collect($types)->contains(
            fn (string $type) => $type === 'driver' ? $user->isDriver() : $user->type === $type
        );

        // المواطن اللي ما ربطش هويته يحاول يدخل صفحات السائق
        if (! $allowed && in_array('driver', $types) && $user->isCitizen()) {
            return redirect()->route('citizen.dashboard')
                ->with('error', 'يجب ربط هويتك ورخصتك أولًا لعرض هذه الصفحة.');
        }

        abort_unless($allowed, 403, 'ليست لديك صلاحية للدخول إلى هذه الصفحة.');

        return $next($request);
    }
}
