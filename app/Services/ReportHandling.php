<?php

namespace App\Services;

use App\Models\Admin;
use App\Models\AuditLog;
use App\Models\PoliceOfficer;
use App\Models\Report;
use App\Models\ReportStatusHistory;
use App\Models\User;
use App\Models\UserNotification;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

// معالجة البلاغات (FR-09):
// 1) مدير النظام يستلم البلاغ (أول مدير فقط — بتحديث شرطي لأن المدراء أكثر من واحد)
// 2) يعالجه بنفسه (مقبول/مرفوض) أو يحوّله لشرطي من نفس المنطقة إذا احتاج نزولًا ميدانيًا
// 3) من يعالجه (المدير أو الشرطي المحوَّل إليه) يضع القرار ثم يغلقه
class ReportHandling
{
    // الاستلام شرطي: يتحدّث البلاغ بس لو لسه «جديد» وما عندهش مدير.
    // لو مديرين ضغطوا مع بعض، واحد بس يتحدّث عنده سطر، والثاني ياخذ 409.
    // هكي يخدم صح على SQLite (اللي يتجاهل lockForUpdate) وعلى MySQL.
    public function take(Report $report, Admin $admin): Report
    {
        return DB::transaction(function () use ($report, $admin) {
            $claimed = Report::whereKey($report->id)
                ->where('status', 'new')
                ->whereNull('handled_by')
                ->update(['status' => 'under_review', 'handled_by' => $admin->user_id, 'updated_at' => now()]);

            abort_unless($claimed === 1, 409, 'استلم هذا البلاغ مدير آخر');

            $report = Report::findOrFail($report->id);
            $this->recordStatus($report, 'new', 'under_review', 'استلم مدير النظام البلاغ', ['handled_by' => $admin->user_id]);
            $this->notify($report->reporter_id, 'report_status_changed', 'بلاغك قيد المعالجة', "البلاغ رقم {$report->reference_no} قيد المعالجة.", $report);

            return $report;
        });
    }

    // الشرطة المقترحون للتحويل: نفس منطقة البلاغ أولًا، ثم الأقل بلاغات مفتوحة
    public function suggestOfficers(Report $report): Collection
    {
        return PoliceOfficer::query()
            ->whereHas('user', fn ($q) => $q->where('is_active', true))
            ->withCount(['assignedReports as open_reports' => fn ($q) => $q->where('status', 'forwarded')])
            ->get()
            ->sortBy([
                fn ($a, $b) => ($b->station === $report->area) <=> ($a->station === $report->area),
                fn ($a, $b) => $a->open_reports <=> $b->open_reports,
            ])
            ->values();
    }

    public function forward(Report $report, PoliceOfficer $officer, Admin $admin, ?string $note = null): void
    {
        DB::transaction(function () use ($report, $officer, $admin, $note) {
            // نفس فكرة الاستلام: التحويل يصير بس لو البلاغ لسه عند نفس المدير وقيد المراجعة
            $moved = Report::whereKey($report->id)
                ->where('status', 'under_review')
                ->where('handled_by', $admin->user_id)
                ->update(['status' => 'forwarded', 'assigned_officer_id' => $officer->user_id, 'updated_at' => now()]);

            abort_unless($moved === 1, 409, 'لا يمكن إحالة هذا البلاغ');

            $report = Report::findOrFail($report->id);
            $this->recordStatus($report, 'under_review', 'forwarded', $note ?? 'أُحيل البلاغ إلى شرطي للنزول الميداني', ['assigned_officer_id' => $officer->user_id]);
            $this->notify($officer->user_id, 'report_forwarded', 'بلاغ محال إليك', "أُحيل إليك البلاغ رقم {$report->reference_no} في منطقة {$report->area}.", $report);
        });
    }

    // الإحالة إلى جهاز الأشغال العامة (جهة خارجية بالاسم فقط)، ومعاها المرور اختياريًا.
    // بدون شرطي: البلاغ يبقى عند المدير وهو اللي يقرر ويغلق بعد الصيانة.
    // مع شرطي: البلاغ يتحال للجهتين، والشرطي ينظّم السير وهو اللي يقرر ويغلق.
    public function referToPublicWorks(Report $report, Admin $admin, ?PoliceOfficer $officer = null, ?string $note = null): void
    {
        DB::transaction(function () use ($report, $admin, $officer, $note) {
            $changes = ['public_works_referred_at' => now(), 'updated_at' => now()];
            if ($officer) {
                $changes += ['status' => 'forwarded', 'assigned_officer_id' => $officer->user_id];
            }

            $moved = Report::whereKey($report->id)
                ->where('status', 'under_review')
                ->where('handled_by', $admin->user_id)
                ->whereNull('public_works_referred_at')
                ->update($changes);

            abort_unless($moved === 1, 409, 'لا يمكن إحالة هذا البلاغ');

            $report = Report::findOrFail($report->id);
            $pw = config('traffic.public_works_name');
            $text = $officer ? "أُحيل البلاغ إلى المرور و{$pw}" : "أُحيل البلاغ إلى {$pw}";

            ReportStatusHistory::create([
                'report_id' => $report->id, 'old_status' => 'under_review', 'new_status' => $report->status,
                'note' => $note ? "{$text}. {$note}" : $text,
            ]);
            AuditLog::record('report_public_works', $report, ['status' => 'under_review'], array_filter([
                'status' => $report->status, 'public_works_referred_at' => $report->public_works_referred_at->format('Y-m-d H:i'),
                'assigned_officer_id' => $officer?->user_id,
            ]));

            $this->notify($report->reporter_id, 'report_status_changed', 'أُحيل بلاغك', "{$text}، رقم {$report->reference_no}.", $report);
            if ($officer) {
                $this->notify($officer->user_id, 'report_forwarded', 'بلاغ محال إليك',
                    "أُحيل إليك البلاغ رقم {$report->reference_no} في منطقة {$report->area}، وأُحيل أيضًا إلى {$pw}. نظّم حركة السير في الموقع.", $report);
            }
        });
    }

    // القرار: accepted أو rejected — من المدير المستلم، أو من الشرطي إذا كان البلاغ محوَّلًا إليه
    public function decide(Report $report, string $status, string $note, User $user): void
    {
        abort_unless(in_array($status, ['accepted', 'rejected'], true), 422);
        abort_if(trim($note) === '', 422, 'سبب القرار مطلوب');
        abort_unless(in_array($report->status, ['under_review', 'forwarded'], true), 422, 'البلاغ ليس قيد المعالجة');
        $this->authorizeHandler($report, $user);

        DB::transaction(function () use ($report, $status, $note) {
            $this->changeStatus($report, $status, $note, ['decision_note' => $note]);
            $title = $status === 'accepted' ? 'تم قبول بلاغك' : 'تم رفض بلاغك';
            $this->notify($report->reporter_id, 'report_status_changed', $title, "البلاغ رقم {$report->reference_no}: {$note}", $report);
        });
    }

    public function close(Report $report, User $user): void
    {
        abort_unless(in_array($report->status, ['accepted', 'rejected'], true), 422, 'يجب اتخاذ قرار قبل الإغلاق');
        $this->authorizeHandler($report, $user);

        $this->changeStatus($report, 'closed', 'أُغلق البلاغ');
        $this->notify($report->reporter_id, 'report_status_changed', 'أُغلق بلاغك', "البلاغ رقم {$report->reference_no} أُغلق.", $report);
    }

    private function authorizeHandler(Report $report, User $user): void
    {
        // إذا حُوّل البلاغ لشرطي فهو المسؤول عنه، وإلا فالمدير الذي استلمه
        $allowed = $report->assigned_officer_id !== null
            ? (int) $user->id === (int) $report->assigned_officer_id
            : (int) $user->id === (int) $report->handled_by;
        abort_unless($allowed, 403);
    }

    private function changeStatus(Report $report, string $new, string $note, array $extra = []): void
    {
        $old = $report->status;
        $report->update(['status' => $new] + $extra);
        $this->recordStatus($report, $old, $new, $note, $extra);
    }

    // سجل الحالة + سجل الإجراءات
    private function recordStatus(Report $report, string $old, string $new, string $note, array $extra = []): void
    {
        ReportStatusHistory::create(['report_id' => $report->id, 'old_status' => $old, 'new_status' => $new, 'note' => $note]);
        AuditLog::record("report_{$new}", $report, ['status' => $old], ['status' => $new] + $extra);
    }

    private function notify(int $userId, string $type, string $title, string $message, Report $report): void
    {
        UserNotification::create([
            'user_id' => $userId, 'type' => $type, 'title' => $title, 'message' => $message,
            'related_type' => 'report', 'related_id' => $report->id,
        ]);
    }
}
