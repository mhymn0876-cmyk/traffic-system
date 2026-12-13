<?php

namespace App\Console\Commands;

use App\Models\UserNotification;
use App\Models\Violation;
use Illuminate\Console\Command;

// يحوّل المخالفات غير المسددة التي انتهت مدتها (3 أيام) إلى "منتهية المدة"
// وينبّه مالك المركبة والشرطي المحرر بأنها أصبحت مطلوبة للحجز (FR-12، FR-07)
class ExpireViolations extends Command
{
    protected $signature = 'violations:expire';
    protected $description = 'Mark unpaid violations past their 3-day deadline as expired';

    public function handle(): int
    {
        $expired = Violation::with('vehicle')->where('status', 'registered')->where('due_date', '<', now())->get();

        foreach ($expired as $v) {
            $v->update(['status' => 'expired']);

            $ownerId = $v->vehicle?->owner_id; // السائق = مالك المركبة
            if ($ownerId) {
                UserNotification::create([
                    'user_id'      => $ownerId,
                    'type'         => 'violation_expired',
                    'title'        => 'انتهت مدة سداد المخالفة',
                    'message'      => "انتهت مدة سداد المخالفة رقم {$v->reference_no}، والمركبة {$v->vehicle->plate_number} مطلوبة للحجز.",
                    'related_type' => 'violation',
                    'related_id'   => $v->id,
                ]);
            }

            // تنبيه الشرطي الذي حرر المخالفة بأن المركبة مطلوبة للحجز
            UserNotification::create([
                'user_id'      => $v->officer_id,
                'type'         => 'violation_expired',
                'title'        => 'مركبة مطلوبة للحجز',
                'message'      => "انتهت مدة سداد المخالفة رقم {$v->reference_no}، والمركبة {$v->vehicle->plate_number} مطلوبة للحجز.",
                'related_type' => 'violation',
                'related_id'   => $v->id,
            ]);
        }

        $this->info("Expired: {$expired->count()}");

        return self::SUCCESS;
    }
}
