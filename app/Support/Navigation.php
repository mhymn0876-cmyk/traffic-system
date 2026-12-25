<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Support\Facades\Route;

// كل مميزات كل نوع مستخدم في مكان واحد.
// الشريط الجانبي والشريط السفلي يقروا من هنا.
// الميزة اللي صفحتها لسه ما تبرمجتش تظهر رمادية بعلامة «قريبًا»،
// وأول ما يتعرّف مسارها في routes/web.php بنفس الاسم تصير رابط تلقائيًا.
class Navigation
{
    // primary = تظهر في الشريط السفلي على الجوال (4 بالكثير)، والباقي في «المزيد»
    public static function items(User $user): array
    {
        $items = match ($user->type) {
            'admin' => [
                ['admin.dashboard',     'الرئيسية',       'home',           true],
                ['admin.reports.index', 'البلاغات',       'inbox',          true],
                ['admin.users.index',   'المستخدمون',     'users',          true],
                ['admin.stats.index',   'التقارير',       'chart',          false],
                ['admin.search',        'البحث',          'search',         false],
                ['admin.treasury.index', 'خزائن الشرطة',  'cash',           false],
                ['admin.audit.index',   'سجل الإجراءات',  'clipboard',      false],
            ],
            'police' => [
                ['police.dashboard',          'الرئيسية',          'home',     true],
                ['police.reports.index',      'البلاغات المحالة', 'inbox',    true, 'البلاغات'],
                // الاستعلام والبحث: خانة وحدة تقبل رقم اللوحة أو الرقم المرجعي، ومنها البحث المتقدم
                ['police.vehicles.index',     'الاستعلام والبحث',  'search',   true, 'استعلام', ['police.vehicles.*', 'police.search']],
                // السجلات: المخالفات والحجز والخزينة اليومية في صفحة وحدة بأقسام
                ['police.violations.index',   'السجلات',           'clipboard', false, null, ['police.violations.*', 'police.impoundments.*', 'police.treasury.*']],
            ],
            default => array_merge(
                [
                    ['citizen.dashboard',      'الرئيسية',  'home',     true],
                    ['citizen.reports.create', 'بلاغ جديد', 'plus',     true],
                    ['citizen.reports.index',  'بلاغاتي',   'document', true],
                ],
                $user->isDriver()
                    ? [
                        ['driver.vehicles.index',   'رخصتي ومركباتي', 'truck',   false],
                        ['driver.violations.index', 'مخالفاتي',       'warning', false],
                    ]
                    : [
                        ['citizen.identity.create', 'ربط الهوية', 'id', false],
                    ],
            ),
        };

        // مشترك للجميع
        $items[] = ['notifications.index', 'التنبيهات',     'bell', true];
        $items[] = ['guide',               'الإرشادات',     'book', false];
        $items[] = ['profile.edit',        'الملف الشخصي', 'user', false];

        $list = array_map(fn (array $i) => [
            'route'     => $i[0],
            'label'     => $i[1],
            'short'     => $i[4] ?? $i[1], // اسم أقصر للشريط السفلي في الجوال
            'icon'      => $i[2],
            'primary'   => $i[3],
            'available' => Route::has($i[0]),
            'url'       => Route::has($i[0]) ? route($i[0]) : null,
            // العنصر السادس (اختياري): صفحات إضافية يكون فيها العنصر نشط
            'active'    => request()->routeIs($i[0], self::group($i[0]), ...($i[5] ?? [])),
            'also'      => $i[5] ?? [],
        ], $items);

        // لو فيه عنصر يطابق الصفحة الحالية بالضبط (مثلًا «تحرير مخالفة»)، هو بس اللي يتعلّم نشط
        if (collect($list)->contains(fn ($i) => request()->routeIs($i['route']))) {
            $list = array_map(fn ($i) => ['active' => request()->routeIs($i['route'], ...$i['also'])] + $i, $list);
        }

        return $list;
    }

    // admin.users.index يكون نشط حتى في admin.users.create وadmin.users.edit
    private static function group(string $route): string
    {
        return str_ends_with($route, '.index') ? substr($route, 0, -6).'.*' : $route;
    }

    public static function typeLabel(User $user): string
    {
        return match ($user->type) {
            'admin'  => 'مدير النظام',
            'police' => 'شرطي',
            default  => $user->isDriver() ? 'سائق' : 'مواطن',
        };
    }
}
