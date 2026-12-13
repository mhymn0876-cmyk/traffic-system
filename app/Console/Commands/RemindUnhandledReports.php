<?php

namespace App\Console\Commands;

use App\Models\Report;
use App\Models\User;
use App\Models\UserNotification;
use Illuminate\Console\Command;

// ينبّه كل مدراء النظام بالبلاغات التي لم يستلمها أي مدير منذ أكثر من ساعتين (FR-07، FR-09)
// يُرسل التنبيه مرة واحدة لكل بلاغ
class RemindUnhandledReports extends Command
{
    protected $signature = 'reports:remind-unhandled';
    protected $description = 'Notify admins about reports nobody has taken yet';

    public function handle(): int
    {
        $hours  = config('traffic.report_handling_reminder_hours', 2);
        $admins = User::where('type', 'admin')->where('is_active', true)->pluck('id');

        $late = Report::unhandled()->where('created_at', '<', now()->subHours($hours))->get();
        $sent = 0;

        foreach ($late as $report) {
            $already = UserNotification::where('type', 'report_unhandled')
                ->where('related_type', 'report')->where('related_id', $report->id)->exists();
            if ($already) {
                continue;
            }

            foreach ($admins as $adminId) {
                UserNotification::create([
                    'user_id' => $adminId, 'type' => 'report_unhandled', 'title' => 'بلاغ متأخر لم يُستلم',
                    'message' => "البلاغ رقم {$report->reference_no} في منطقة {$report->area} لم يستلمه أي مدير منذ أكثر من {$hours} ساعة.",
                    'related_type' => 'report', 'related_id' => $report->id,
                ]);
            }
            $sent++;
        }

        $this->info("Reminders sent: {$sent}");

        return self::SUCCESS;
    }
}
