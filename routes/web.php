<?php

use App\Http\Controllers\Admin\AuditLogController;
use App\Http\Controllers\Admin\ReportController as AdminReportController;
use App\Http\Controllers\Admin\StatsController;
use App\Http\Controllers\Admin\TreasuryController as AdminTreasuryController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Admin\ViolationController as AdminViolationController;
use App\Http\Controllers\Police\ImpoundmentController;
use App\Http\Controllers\Police\ReportController as PoliceReportController;
use App\Http\Controllers\Police\TreasuryController as PoliceTreasuryController;
use App\Http\Controllers\Police\VehicleController as PoliceVehicleController;
use App\Http\Controllers\Police\ViolationController as PoliceViolationController;
use App\Http\Controllers\Citizen\IdentityController;
use App\Http\Controllers\Citizen\ReportController as CitizenReportController;
use App\Http\Controllers\CronController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\Driver\VehicleController as DriverVehicleController;
use App\Http\Controllers\Driver\ViolationController as DriverViolationController;
use App\Http\Controllers\GuideController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\SearchController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return auth()->check() ? redirect()->route('dashboard') : redirect()->route('login');
});

// مشترك لكل المستخدمين بعد الدخول
Route::middleware('auth')->group(function () {
    // يحوّل كل مستخدم للوحته حسب نوعه (Breeze يرجع لهنا بعد الدخول والتسجيل)
    Route::get('/dashboard', DashboardController::class)->name('dashboard');

    // FR-04 الملف الشخصي
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');

    // الإرشادات (لكل المستخدمين، والمحتوى يتغير حسب النوع)
    Route::get('/guide', GuideController::class)->name('guide');

    // FR-07 التنبيهات (لكل المستخدمين)
    Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::get('/notifications/{notification}', [NotificationController::class, 'open'])->name('notifications.open');
    Route::post('/notifications/read-all', [NotificationController::class, 'readAll'])->name('notifications.read-all');
});

// ===== المواطن =====
Route::middleware(['auth', 'type:citizen'])->prefix('citizen')->name('citizen.')->group(function () {
    Route::get('/', [DashboardController::class, 'citizen'])->name('dashboard');

    // FR-05 ربط الهوية
    Route::get('/identity', [IdentityController::class, 'create'])->name('identity.create');
    Route::post('/identity', [IdentityController::class, 'store'])->name('identity.store');

    // FR-08 البلاغات
    Route::get('/reports', [CitizenReportController::class, 'index'])->name('reports.index');
    Route::get('/reports/create', [CitizenReportController::class, 'create'])->name('reports.create');
    Route::post('/reports', [CitizenReportController::class, 'store'])->name('reports.store');
    Route::get('/reports/{report}', [CitizenReportController::class, 'show'])->name('reports.show');
});

// ===== السائق (مواطن ربط هويته) =====
Route::middleware(['auth', 'type:driver'])->prefix('driver')->name('driver.')->group(function () {
    // FR-06 الرخصة والمركبات
    Route::get('/vehicles', [DriverVehicleController::class, 'index'])->name('vehicles.index');

    // FR-11 المخالفات
    Route::get('/violations', [DriverViolationController::class, 'index'])->name('violations.index');
    Route::get('/violations/{violation}', [DriverViolationController::class, 'show'])->name('violations.show');
});

// ===== الشرطي =====
Route::middleware(['auth', 'type:police'])->prefix('police')->name('police.')->group(function () {
    Route::get('/', [DashboardController::class, 'police'])->name('dashboard');

    // FR-09 البلاغات المحوّلة للشرطي
    Route::get('/reports', [PoliceReportController::class, 'index'])->name('reports.index');
    Route::get('/reports/{report}', [PoliceReportController::class, 'show'])->name('reports.show');
    Route::post('/reports/{report}/decide', [PoliceReportController::class, 'decide'])->name('reports.decide');
    Route::post('/reports/{report}/close', [PoliceReportController::class, 'close'])->name('reports.close');

    // FR-15 الاستعلام عن المركبة والسائق (ومنها تحرير المخالفة والحجز)
    Route::get('/vehicles', [PoliceVehicleController::class, 'index'])->name('vehicles.index');

    // FR-10 تحرير المخالفة، وFR-12 السداد
    Route::get('/violations', [PoliceViolationController::class, 'index'])->name('violations.index');
    Route::get('/violations/create', [PoliceViolationController::class, 'create'])->name('violations.create');
    Route::post('/violations', [PoliceViolationController::class, 'store'])->name('violations.store');
    Route::get('/violations/{violation}', [PoliceViolationController::class, 'show'])->name('violations.show');
    Route::post('/violations/{violation}/pay', [PoliceViolationController::class, 'pay'])->name('violations.pay');
    Route::get('/violations/{violation}/receipt', [PoliceViolationController::class, 'receipt'])->name('violations.receipt');

    // الخزينة اليومية (السداد نقدًا فقط)
    Route::get('/treasury', [PoliceTreasuryController::class, 'index'])->name('treasury.index');

    // FR-12 الحجز والإفراج
    Route::get('/impoundments', [ImpoundmentController::class, 'index'])->name('impoundments.index');
    Route::post('/vehicles/{vehicle}/impound', [ImpoundmentController::class, 'store'])->name('impoundments.store');
    Route::post('/impoundments/{impoundment}/release', [ImpoundmentController::class, 'release'])->name('impoundments.release');
    // FR-13 البحث (نفس صفحة المدير، بدون الحسابات)
    Route::get('/search', SearchController::class)->name('search');
});

// ===== مدير النظام =====
Route::middleware(['auth', 'type:admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/', [DashboardController::class, 'admin'])->name('dashboard');

    // FR-03 إدارة الحسابات
    Route::get('/users', [UserController::class, 'index'])->name('users.index');
    Route::get('/users/create', [UserController::class, 'create'])->name('users.create');
    Route::post('/users', [UserController::class, 'store'])->name('users.store');
    Route::get('/users/{user}/edit', [UserController::class, 'edit'])->name('users.edit');
    Route::put('/users/{user}', [UserController::class, 'update'])->name('users.update');
    Route::patch('/users/{user}/toggle', [UserController::class, 'toggle'])->name('users.toggle');

    // FR-09 استلام البلاغات ومعالجتها
    Route::get('/reports', [AdminReportController::class, 'index'])->name('reports.index');
    Route::get('/reports/{report}', [AdminReportController::class, 'show'])->name('reports.show');
    Route::post('/reports/{report}/take', [AdminReportController::class, 'take'])->name('reports.take');
    Route::post('/reports/{report}/forward', [AdminReportController::class, 'forward'])->name('reports.forward');
    Route::post('/reports/{report}/public-works', [AdminReportController::class, 'publicWorks'])->name('reports.public-works');
    Route::post('/reports/{report}/decide', [AdminReportController::class, 'decide'])->name('reports.decide');
    Route::post('/reports/{report}/close', [AdminReportController::class, 'close'])->name('reports.close');

    // FR-13 البحث
    Route::get('/search', SearchController::class)->name('search');

    // المخالفات: عرض وإلغاء
    Route::get('/violations/{violation}', [AdminViolationController::class, 'show'])->name('violations.show');
    Route::post('/violations/{violation}/cancel', [AdminViolationController::class, 'cancel'])->name('violations.cancel');

    // الاطلاع على خزائن الشرطة اليومية (قراءة فقط)
    Route::get('/treasury', [AdminTreasuryController::class, 'index'])->name('treasury.index');

    // التقارير والإحصائيات
    Route::get('/stats', [StatsController::class, 'index'])->name('stats.index');
    Route::get('/stats/export', [StatsController::class, 'export'])->name('stats.export');

    // FR-14 سجل الإجراءات (عرض فقط)
    Route::get('/audit', [AuditLogController::class, 'index'])->name('audit.index');
});

require __DIR__.'/auth.php';

// تشغيل الأوامر برابط محمي (للاستضافة بدون SSH). معطّل ما لم يُضبط CRON_TOKEN في .env
Route::get('/cron/{token}/{task?}', CronController::class)
    ->middleware('throttle:10,1')->where('task', '[a-z-]+')->name('cron');
