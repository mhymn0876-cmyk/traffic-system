<?php

namespace App\Http\Controllers;

use Illuminate\Http\Response;
use Illuminate\Support\Facades\Artisan;

// للاستضافات اللي ما فيهاش SSH (مثل HelioHost): أوامر artisan عن طريق رابط محمي برمز سري.
// المهمة المجدولة في Plesk تكون من نوع «Fetch a URL» على:
//   https://الموقع/cron/الرمز            ← يشغّل schedule:run (كل 15 دقيقة)
//   https://الموقع/cron/الرمز/migrate    ← مرة وحدة بعد رفع تحديث فيه migrations
// الرمز يتحط في .env باسم CRON_TOKEN. لو فاضي، الرابط ما يشتغلش أصلًا (404).
class CronController extends Controller
{
    private const TASKS = [
        'schedule'       => ['schedule:run', []],
        'migrate'        => ['migrate', ['--force' => true]],
        'storage-link'   => ['storage:link', []],
        'optimize-clear' => ['optimize:clear', []],
    ];

    public function __invoke(string $token, string $task = 'schedule'): Response
    {
        $secret = (string) config('services.cron.token');

        abort_if($secret === '' || ! hash_equals($secret, $token), 404);
        abort_unless(array_key_exists($task, self::TASKS), 404);

        [$command, $params] = self::TASKS[$task];
        $code = Artisan::call($command, $params);

        return response(trim(Artisan::output()) ?: 'OK', $code === 0 ? 200 : 500)
            ->header('Content-Type', 'text/plain; charset=UTF-8');
    }
}
