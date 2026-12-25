<?php

use Illuminate\Support\Facades\Schedule;

// للتشغيل محليًا: php artisan schedule:work
Schedule::command('violations:expire')->hourly();                       // انتهاء مدة المخالفات (FR-12)
Schedule::command('reports:remind-unhandled')->everyFifteenMinutes();   // تذكير المدراء بالبلاغات التي لم تُستلم (FR-09)
Schedule::command('licenses:remind')->dailyAt('08:00');                // تنبيه قرب انتهاء الرخصة (FR-07)
Schedule::command('documents:remind')->dailyAt('08:15');               // تنبيه قرب انتهاء أوراق المركبات (FR-07) — 08:15 باش يتوافق مع تشغيل كل ربع ساعة على الاستضافة
