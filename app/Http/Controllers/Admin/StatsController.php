<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Impoundment;
use App\Models\Report;
use App\Models\ReportStatusHistory;
use App\Models\User;
use App\Models\Violation;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

// التقارير والإحصائيات لمدير النظام: البلاغات والمخالفات وأداء الموظفين خلال فترة
class StatsController extends Controller
{
    public function index(Request $request): View
    {
        [$from, $to, $period] = $this->period($request);

        $reports    = Report::whereBetween('created_at', [$from, $to])->get();
        $violations = Violation::with('type')->whereBetween('created_at', [$from, $to])->get();

        // متوسط زمن الاستلام والإغلاق من سجل الحالات
        $history = ReportStatusHistory::whereIn('report_id', $reports->pluck('id'))
            ->whereIn('new_status', ['under_review', 'closed'])->get()->groupBy('report_id');
        $takeMinutes = $closeMinutes = [];
        foreach ($reports as $r) {
            $h = $history->get($r->id, collect());
            if ($t = $h->firstWhere('new_status', 'under_review')) {
                $takeMinutes[] = $r->created_at->diffInMinutes(Carbon::parse($t->created_at));
            }
            if ($c = $h->firstWhere('new_status', 'closed')) {
                $closeMinutes[] = $r->created_at->diffInMinutes(Carbon::parse($c->created_at));
            }
        }

        $done = $reports->whereIn('status', ['accepted', 'rejected', 'closed'])->count();
        $fine = fn (Collection $v) => (float) $v->sum(fn ($x) => (float) ($x->type?->fine_amount ?? 0));

        $kpi = [
            'reports'        => $reports->count(),
            'done_rate'      => $reports->count() ? round($done / $reports->count() * 100) : 0,
            'avg_take'       => $takeMinutes ? (int) round(array_sum($takeMinutes) / count($takeMinutes)) : null,
            'avg_close'      => $closeMinutes ? (int) round(array_sum($closeMinutes) / count($closeMinutes)) : null,
            'unhandled'      => Report::unhandled()->count(),
            'violations'     => $violations->count(),
            'fines_total'    => $fine($violations),
            'fines_paid'     => $fine($violations->where('status', 'paid')),
            'fines_due'      => $fine($violations->whereIn('status', ['registered', 'expired'])),
            'expired'        => $violations->where('status', 'expired')->count(),
            'impounded'      => Impoundment::where('status', 'active')->count(),
            'new_users'      => User::whereBetween('created_at', [$from, $to])->count(),
        ];

        $trend = $this->trend($reports, $violations, $from, $to);

        $byStatus = collect(config('traffic.report_statuses'))->map(fn ($l, $k) => $reports->where('status', $k)->count());
        $byType   = collect(config('traffic.report_types'))->map(fn ($l, $k) => $reports->where('type', $k)->count())->sortDesc();
        $byArea   = collect(config('traffic.areas'))->mapWithKeys(fn ($a) => [$a => $reports->where('area', $a)->count()])->sortDesc();

        $violationsByType = $violations->groupBy(fn ($v) => $v->type?->name ?? '—')
            ->map(fn ($g) => ['count' => $g->count(), 'fines' => $fine($g), 'paid' => $g->where('status', 'paid')->count()])
            ->sortByDesc('count');
        $violationsByStatus = collect(\App\Support\Labels::VIOLATION_STATUSES)->map(fn ($l, $k) => $violations->where('status', $k)->count());

        // أداء الموظفين في الفترة
        $admins = User::where('type', 'admin')->get()->map(fn ($u) => [
            'user'      => $u,
            'handled'   => $reports->where('handled_by', $u->id)->count(),
            'forwarded' => $reports->where('handled_by', $u->id)->whereNotNull('assigned_officer_id')->count(),
        ])->sortByDesc('handled')->values();

        $officers = User::where('type', 'police')->with('policeOfficer')->get()->map(fn ($u) => [
            'user'       => $u,
            'violations' => $violations->where('officer_id', $u->id)->count(),
            'reports'    => $reports->where('assigned_officer_id', $u->id)->count(),
        ])->sortByDesc('violations')->values();

        return view('admin.stats.index', compact(
            'from', 'to', 'period', 'kpi', 'trend', 'byStatus', 'byType', 'byArea',
            'violationsByType', 'violationsByStatus', 'admins', 'officers'
        ));
    }

    // تصدير بلاغات ومخالفات الفترة لملف CSV يفتح في Excel
    public function export(Request $request): StreamedResponse
    {
        [$from, $to] = $this->period($request);
        $L = \App\Support\Labels::class;

        $filename = 'traffic-report-'.$from->format('Y-m-d').'-to-'.$to->format('Y-m-d').'.csv';

        return response()->streamDownload(function () use ($from, $to, $L) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF"); // باش Excel يقرا العربي صح

            fputcsv($out, ['البلاغات']);
            fputcsv($out, ['الرقم', 'النوع', 'المنطقة', 'الحالة', 'تاريخ الإرسال', 'المدير', 'الشرطي']);
            Report::with(['handler.user', 'officer.user'])->whereBetween('created_at', [$from, $to])->orderBy('created_at')
                ->each(fn ($r) => fputcsv($out, [
                    $r->reference_no, $L::reportType($r->type), $r->area, $L::reportStatus($r->status),
                    $r->created_at->format('Y-m-d H:i'), $r->handler?->user->name, $r->officer?->user->name,
                ]));

            fputcsv($out, []);
            fputcsv($out, ['المخالفات']);
            fputcsv($out, ['الرقم', 'النوع', 'اللوحة', 'الغرامة', 'الحالة', 'التاريخ', 'الشرطي']);
            Violation::with(['type', 'vehicle', 'officer.user'])->whereBetween('created_at', [$from, $to])->orderBy('created_at')
                ->each(fn ($v) => fputcsv($out, [
                    $v->reference_no, $v->type?->name, $v->vehicle?->plate_number, $v->type?->fine_amount,
                    $L::VIOLATION_STATUSES[$v->status] ?? $v->status, $v->created_at->format('Y-m-d H:i'), $v->officer?->user->name,
                ]));

            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    // الفترة: 7 أيام / 30 يوم / 90 يوم / هذه السنة / من - إلى
    private function period(Request $request): array
    {
        $request->validate([
            'from' => ['nullable', 'date'],
            'to'   => ['nullable', 'date', 'after_or_equal:from'],
        ], [], ['from' => 'من تاريخ', 'to' => 'إلى تاريخ']);

        $period = $request->query('period', '30d');

        if ($request->filled('from') || $request->filled('to')) {
            $from = Carbon::parse($request->query('from', now()->subDays(29)))->startOfDay();
            $to   = Carbon::parse($request->query('to', now()))->endOfDay();
            return [$from, $to, 'custom'];
        }

        $from = match ($period) {
            '7d'   => now()->subDays(6)->startOfDay(),
            '90d'  => now()->subDays(89)->startOfDay(),
            'year' => now()->startOfYear(),
            default => now()->subDays(29)->startOfDay(),
        };

        return [$from, now()->endOfDay(), in_array($period, ['7d', '90d', 'year'], true) ? $period : '30d'];
    }

    // البلاغات والمخالفات حسب اليوم (أو الأسبوع لو الفترة طويلة)
    private function trend(Collection $reports, Collection $violations, Carbon $from, Carbon $to): array
    {
        $days = (int) $from->diffInDays($to) + 1;
        $weekly = $days > 45;
        $buckets = [];

        for ($d = $from->copy(); $d->lte($to); $weekly ? $d->addWeek() : $d->addDay()) {
            $key = $weekly ? $d->copy()->startOfWeek()->format('Y-m-d') : $d->format('Y-m-d');
            $buckets[$key] ??= ['label' => $weekly ? $d->copy()->startOfWeek()->format('m/d') : $d->format('m/d'), 'reports' => 0, 'violations' => 0];
        }

        $key = fn ($date) => $weekly ? $date->copy()->startOfWeek()->format('Y-m-d') : $date->format('Y-m-d');
        foreach ($reports as $r) {
            if (isset($buckets[$k = $key($r->created_at)])) $buckets[$k]['reports']++;
        }
        foreach ($violations as $v) {
            if (isset($buckets[$k = $key($v->created_at)])) $buckets[$k]['violations']++;
        }

        return ['weekly' => $weekly, 'buckets' => array_values($buckets)];
    }
}
