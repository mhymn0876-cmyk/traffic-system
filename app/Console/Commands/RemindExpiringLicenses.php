<?php

namespace App\Console\Commands;

use App\Models\DrivingLicense;
use App\Models\UserNotification;
use App\Support\Notify;
use Illuminate\Console\Command;

// FR-07: تنبيه السائق قبل انتهاء رخصته بـ30 يوم (مرة وحدة كل 30 يوم)
class RemindExpiringLicenses extends Command
{
    protected $signature = 'licenses:remind';

    protected $description = 'تنبيه السائقين الذين تقترب رخصهم من الانتهاء';

    public function handle(): int
    {
        $count = 0;

        DrivingLicense::whereDate('expiry_date', '<=', now()->addDays(30))->get()->each(function ($license) use (&$count) {
            $already = UserNotification::where('user_id', $license->driver_id)->where('type', 'license_expiring')
                ->where('created_at', '>=', now()->subDays(30))->exists();
            if ($already) {
                return;
            }

            $expired = $license->expiry_date->isPast();
            Notify::user($license->driver_id, 'license_expiring',
                $expired ? 'انتهت صلاحية رخصة القيادة' : 'رخصة القيادة تقترب من الانتهاء',
                $expired
                    ? "انتهت صلاحية رخصتك رقم {$license->license_number} بتاريخ {$license->expiry_date->format('Y-m-d')}. يرجى تجديدها لدى جهة الترخيص."
                    : "تنتهي صلاحية رخصتك رقم {$license->license_number} بتاريخ {$license->expiry_date->format('Y-m-d')}. يرجى تجديدها قبل هذا التاريخ.");
            $count++;
        });

        $this->info("تم إرسال {$count} تنبيه.");

        return self::SUCCESS;
    }
}
