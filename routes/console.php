<?php

use Illuminate\Support\Facades\Schedule;

// للتشغيل محليًا: php artisan schedule:work
Schedule::command('violations:expire')->hourly();                       // انتهاء مدة المخالفات (FR-12)
Schedule::command('reports:remind-unhandled')->everyFifteenMinutes();   // تذكير المدراء بالبلاغات التي لم تُستلم (FR-09)
