<?php

namespace App\Console\Commands;

use App\Models\UserNotification;
use App\Models\Vehicle;
use App\Support\Notify;
use Illuminate\Console\Command;

// FR-07: تنبيه مالك المركبة قبل انتهاء أوراقها بـ30 يومًا (مرة واحدة لكل ورقة كل 30 يومًا)
class RemindExpiringDocuments extends Command
{
    protected $signature = 'documents:remind';

    protected $description = 'تنبيه مالكي المركبات بالأوراق التي تقترب من الانتهاء أو انتهت';

    public function handle(): int
    {
        $count = 0;

        Vehicle::whereNotNull('owner_id')->get()->each(function (Vehicle $v) use (&$count) {
            foreach (Vehicle::DOCUMENTS as $field => $label) {
                $status = $v->documentStatus($field);
                if (! in_array($status, ['soon', 'expired'], true)) {
                    continue;
                }

                $title = $status === 'expired' ? "انتهت صلاحية {$label}" : "{$label} يقترب من الانتهاء";
                $already = UserNotification::where('user_id', $v->owner_id)->where('type', 'document_expiring')
                    ->where('related_id', $v->id)->where('title', $title)->where('created_at', '>=', now()->subDays(30))->exists();
                if ($already) {
                    continue;
                }

                Notify::user($v->owner_id, 'document_expiring', $title,
                    $status === 'expired'
                        ? "انتهت صلاحية {$label} للمركبة {$v->plate_number} بتاريخ {$v->{$field}->format('Y-m-d')}. يرجى تجديدها لتجنب المخالفة."
                        : "تنتهي صلاحية {$label} للمركبة {$v->plate_number} بتاريخ {$v->{$field}->format('Y-m-d')}. يرجى تجديدها قبل هذا التاريخ.",
                    'vehicle', $v->id);
                $count++;
            }
        });

        $this->info("تم إرسال {$count} تنبيه.");

        return self::SUCCESS;
    }
}
