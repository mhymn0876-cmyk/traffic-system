<?php

namespace App\Http\Controllers\Police;

use App\Http\Controllers\Controller;
use App\Models\Report;
use App\Services\ReportHandling;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpKernel\Exception\HttpException;

// FR-09 (جهة الشرطي): البلاغات اللي حوّلها المدير للشرطي — يقرر فيها ثم يغلقها
class ReportController extends Controller
{
    public function __construct(private ReportHandling $handling) {}

    public function index(Request $request): View
    {
        $me = $request->user()->id;

        $tabs = [
            'pending' => ['forwarded'],
            'decided' => ['accepted', 'rejected'],
            'closed'  => ['closed'],
        ];
        $tab = array_key_exists($request->query('tab'), $tabs) ? $request->query('tab') : 'pending';

        $mine = fn () => Report::where('assigned_officer_id', $me);
        $counts = collect($tabs)->map(fn ($statuses) => $mine()->whereIn('status', $statuses)->count());

        $reports = $mine()->whereIn('status', $tabs[$tab])
            ->with(['handler.user'])->withCount('attachments')
            ->when($tab === 'pending', fn ($q) => $q->oldest('updated_at'), fn ($q) => $q->latest('updated_at'))
            ->paginate(12)->withQueryString();

        return view('police.reports.index', compact('reports', 'counts', 'tab'));
    }

    public function show(Request $request, Report $report): View
    {
        // الشرطي يشوف بس البلاغات المحوّلة له
        abort_unless((int) $report->assigned_officer_id === (int) $request->user()->id, 403);

        $report->load(['reporter.user', 'handler.user', 'officer.user', 'attachments', 'statusHistory']);

        return view('police.reports.show', compact('report'));
    }

    public function decide(Request $request, Report $report): RedirectResponse
    {
        $data = $request->validate([
            'decision' => ['required', Rule::in(['accepted', 'rejected'])],
            'note'     => ['required', 'string', 'max:1000'],
        ], ['note.required' => 'اكتب نتيجة النزول الميداني، فهي تُرسل إلى المواطن.'], ['decision' => 'القرار']);

        return $this->attempt($report, function () use ($request, $report, $data) {
            $this->handling->decide($report, $data['decision'], $data['note'], $request->user());

            return 'تم حفظ قرارك وإبلاغ المواطن. أغلق البلاغ عند الانتهاء من التعامل معه.';
        });
    }

    public function close(Request $request, Report $report): RedirectResponse
    {
        return $this->attempt($report, function () use ($request, $report) {
            $this->handling->close($report, $request->user());

            return 'تم إغلاق البلاغ.';
        });
    }

    private function attempt(Report $report, callable $action): RedirectResponse
    {
        try {
            $message = $action();

            return redirect()->route('police.reports.show', $report)->with('success', $message);
        } catch (HttpException $e) {
            return redirect()->route('police.reports.show', $report)->with('error', match ($e->getStatusCode()) {
                403     => 'هذا البلاغ غير محال إليك.',
                default => $e->getMessage() ?: 'تعذّر تنفيذ الإجراء.',
            });
        }
    }
}
