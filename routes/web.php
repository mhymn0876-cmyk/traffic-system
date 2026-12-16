<?php

use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ProfileController;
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

    // FR-07 التنبيهات (همام - المرحلة 5): notifications.index
});

// ===== المواطن =====
Route::middleware(['auth', 'type:citizen'])->prefix('citizen')->name('citizen.')->group(function () {
    Route::get('/', [DashboardController::class, 'citizen'])->name('dashboard');

    // FR-05 ربط الهوية (مهيمن - المرحلة 2): citizen.identity.create / citizen.identity.store
    // FR-08 البلاغات (همام - المرحلة 3):    citizen.reports.index / create / store / show
});

// ===== السائق (مواطن ربط هويته) =====
Route::middleware(['auth', 'type:driver'])->prefix('driver')->name('driver.')->group(function () {
    // FR-06 الرخصة والمركبات (مهيمن - المرحلة 2): driver.vehicles.index
    // FR-11 المخالفات (مهيمن - المرحلة 4):         driver.violations.index / show
});

// ===== الشرطي =====
Route::middleware(['auth', 'type:police'])->prefix('police')->name('police.')->group(function () {
    Route::get('/', [DashboardController::class, 'police'])->name('dashboard');

    // FR-09 البلاغات المحوّلة (همام - المرحلة 3):      police.reports.index / show
    // FR-10، 12 المخالفات والحجز (مهيمن - المرحلة 4): police.violations.index / create / store، police.impoundments.index
    // FR-13 البحث (همام - المرحلة 5):                 police.search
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

    // FR-09 البلاغات (همام - المرحلة 3):       admin.reports.index / show
    // FR-14 سجل الإجراءات (همام - المرحلة 5):  admin.audit.index
    // FR-13 البحث (همام - المرحلة 5):          admin.search
});

require __DIR__.'/auth.php';
