<?php

namespace App\Support;

use App\Models\AuditLog;
use App\Models\Violation;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

// الخزينة اليومية: كل سداد نقدي سجّله شرطي في يوم معيّن.
// مين استلم الفلوس يتعرف من سجل الإجراءات (violation_paid)، مش من عمود في جدول المخالفات،
// باش ما يصيرش بين المخالفات والشرطة علاقتين (دائرة).
class Treasury
{
    // ترجع [[officer_id, violation], ...] لليوم المحدد، ولشرطي واحد لو تحدد
    public static function payments(Carbon $date, ?int $officerId = null): Collection
    {
        $logs = AuditLog::query()
            ->where('action', 'violation_paid')->where('entity_type', 'Violation')
            ->whereBetween('created_at', [$date->copy()->startOfDay(), $date->copy()->endOfDay()])
            ->when($officerId, fn ($q) => $q->where('user_id', $officerId))
            ->orderBy('created_at')
            ->get(['user_id', 'entity_id', 'created_at']);

        $violations = Violation::with(['vehicle', 'type'])
            ->whereIn('id', $logs->pluck('entity_id'))
            ->whereNotNull('receipt_number')
            ->get()->keyBy('id');

        return $logs
            ->filter(fn ($log) => $violations->has($log->entity_id))
            ->map(fn ($log) => ['officer_id' => $log->user_id, 'at' => $log->created_at, 'violation' => $violations[$log->entity_id]])
            ->values();
    }

    public static function total(Collection $payments): float
    {
        return (float) $payments->sum(fn ($p) => (float) $p['violation']->paid_amount);
    }

    // تاريخ من الطلب، وافتراضيًا اليوم. ما يقبلش تاريخ في المستقبل.
    public static function date(?string $value): Carbon
    {
        try {
            $date = $value ? Carbon::createFromFormat('Y-m-d', $value)->startOfDay() : today();
        } catch (\Throwable) {
            $date = today();
        }

        return $date->isFuture() ? today() : $date;
    }
}
