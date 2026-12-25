<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\PoliceOfficer;
use App\Models\Report;
use App\Services\ReportHandling;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpKernel\Exception\HttpException;

// FR-09 (جهة مدير النظام): استلام البلاغات ومعالجتها أو تحويلها لشرطي
// كل منطق الحالات في App\Services\ReportHandling، وهنا الصفحات والأزرار بس
class ReportController extends Controller
{
    public function __construct(private ReportHandling $handling) {}

    // التبويبات: جديدة / عندي / محوّلة / منتهية / الكل
    public function index(Request $request): View
    {
        $adminId = $request->user()->id;
        $tab = $request->query('tab', 'new');

        $tabs = [
            'new'       => fn ($q) => $q->unhandled(),
            'mine'      => fn ($q) => $q->where('handled_by', $adminId)->whereIn('status', ['under_review', 'accepted', 'rejected'])->whereNull('assigned_officer_id'),
            'forwarded' => fn ($q) => $q->where(fn ($w) => $w->where('status', 'forwarded')
                ->orWhere(fn ($x) => $x->where('status', 'under_review')->whereNotNull('public_works_referred_at'))),
            'done'      => fn ($q) => $q->whereIn('status', ['accepted', 'rejected', 'closed']),
            'all'       => fn ($q) => $q,
        ];
        $tab = array_key_exists($tab, $tabs) ? $tab : 'new';

        $counts = collect($tabs)->map(fn ($scope) => $scope(Report::query())->count());

        $q = trim((string) $request->query('q'));

        $reports = $tabs[$tab](Report::query())
            ->with(['reporter.user', 'handler.user', 'officer.user'])
            ->withCount('attachments')
            ->when($q !== '', fn ($query) => $query->where(fn ($w) => $w
                ->where('reference_no', 'like', "%{$q}%")
                ->orWhere('location', 'like', "%{$q}%")
                ->orWhere('description', 'like', "%{$q}%")))
            ->when($request->filled('type'), fn ($query) => $query->where('type', $request->query('type')))
            ->when($request->filled('area'), fn ($query) => $query->where('area', $request->query('area')))
            ->when(array_key_exists((string) $request->query('status'), config('traffic.report_statuses')),
                fn ($query) => $query->where('status', $request->query('status')))
            // البلاغات الجديدة: الأقدم أول (اللي تستنى أكثر)، والباقي الأحدث أول
            ->when($tab === 'new', fn ($query) => $query->oldest(), fn ($query) => $query->latest('updated_at'))
            ->paginate(12)
            ->withQueryString();

        return view('admin.reports.index', compact('reports', 'counts', 'tab'));
    }

    public function show(Request $request, Report $report): View
    {
        $report->load(['reporter.user', 'handler.user', 'officer.user', 'attachments', 'statusHistory']);

        $isMine = (int) $report->handled_by === (int) $request->user()->id;

        // اقتراح الشرطة: نفس المنطقة أولًا، ثم الأقل بلاغات مفتوحة
        $officers = ($isMine && $report->status === 'under_review')
            ? $this->handling->suggestOfficers($report)->load('user')
            : collect();

        return view('admin.reports.show', compact('report', 'isMine', 'officers'));
    }

    public function take(Request $request, Report $report): RedirectResponse
    {
        return $this->attempt(function () use ($request, $report) {
            $this->handling->take($report, $request->user()->admin);

            return redirect()->route('admin.reports.show', $report)
                ->with('success', 'تم استلام البلاغ. أحِله الآن إلى المرور أو إلى الأشغال العامة.');
        }, $report);
    }

    public function forward(Request $request, Report $report): RedirectResponse
    {
        $data = $request->validate([
            'officer_id' => ['required', Rule::exists('police_officers', 'user_id')],
            'note'       => ['nullable', 'string', 'max:500'],
        ], [], ['officer_id' => 'الشرطي']);

        $officer = PoliceOfficer::with('user')->findOrFail($data['officer_id']);

        if (! $officer->user->is_active) {
            return back()->with('error', 'حساب هذا الشرطي موقوف. اختر شرطيًا آخر.');
        }

        return $this->attempt(function () use ($request, $report, $officer, $data) {
            $this->handling->forward($report, $officer, $request->user()->admin, $data['note'] ?? null);

            return redirect()->route('admin.reports.show', $report)
                ->with('success', "تمت إحالة البلاغ إلى الشرطي {$officer->user->name}، وتم إرسال تنبيه إليه.");
        }, $report);
    }

    // الإحالة إلى الأشغال العامة، ومع المرور لو اختار المدير «إحالة للمرور أيضًا»
    public function publicWorks(Request $request, Report $report): RedirectResponse
    {
        $data = $request->validate([
            'also_police' => ['nullable', 'boolean'],
            'officer_id'  => ['required_if:also_police,1', 'nullable', Rule::exists('police_officers', 'user_id')],
            'note'        => ['nullable', 'string', 'max:500'],
        ], ['officer_id.required_if' => 'اختر الشرطي الذي يُحال إليه البلاغ.'], ['officer_id' => 'الشرطي']);

        $officer = null;
        if ($request->boolean('also_police')) {
            $officer = PoliceOfficer::with('user')->findOrFail($data['officer_id']);
            if (! $officer->user->is_active) {
                return back()->with('error', 'حساب هذا الشرطي موقوف. اختر شرطيًا آخر.');
            }
        }

        return $this->attempt(function () use ($request, $report, $officer, $data) {
            $this->handling->referToPublicWorks($report, $request->user()->admin, $officer, $data['note'] ?? null);
            $pw = config('traffic.public_works_name');

            return redirect()->route('admin.reports.show', $report)->with('success', $officer
                ? "تمت إحالة البلاغ إلى {$pw} وإلى الشرطي {$officer->user->name}."
                : "تمت إحالة البلاغ إلى {$pw}. بعد انتهاء الصيانة اتخذ القرار وأغلق البلاغ.");
        }, $report);
    }

    public function decide(Request $request, Report $report): RedirectResponse
    {
        $data = $request->validate([
            'decision' => ['required', Rule::in(['accepted', 'rejected'])],
            'note'     => ['required', 'string', 'max:1000'],
        ], ['note.required' => 'اكتب سبب القرار، فهو يُرسل إلى المواطن.'], ['decision' => 'القرار']);

        // المدير لا يعالج البلاغ بنفسه: يحيله للمرور أو للأشغال العامة.
        // يقرر فقط في البلاغ المحال إلى الأشغال العامة وحدها، بعد انتهاء الصيانة.
        if (! $report->public_works_referred_at) {
            return redirect()->route('admin.reports.show', $report)->with('error', 'أحِل البلاغ إلى المرور أو إلى الأشغال العامة أولًا.');
        }

        return $this->attempt(function () use ($request, $report, $data) {
            $this->handling->decide($report, $data['decision'], $data['note'], $request->user());

            return redirect()->route('admin.reports.show', $report)
                ->with('success', $data['decision'] === 'accepted' ? 'تم قبول البلاغ وإبلاغ المواطن.' : 'تم رفض البلاغ وإبلاغ المواطن.');
        }, $report);
    }

    public function close(Request $request, Report $report): RedirectResponse
    {
        return $this->attempt(function () use ($request, $report) {
            $this->handling->close($report, $request->user());

            return redirect()->route('admin.reports.show', $report)->with('success', 'تم إغلاق البلاغ.');
        }, $report);
    }

    // أي رفض من ReportHandling (مثلًا مدير ثاني استلم البلاغ قبلك) يرجع كرسالة عربية بدل صفحة خطأ
    private function attempt(callable $action, Report $report): RedirectResponse
    {
        try {
            return $action();
        } catch (HttpException $e) {
            $message = match ($e->getStatusCode()) {
                403     => 'هذا البلاغ ليس مسندًا إليك، ولا يمكنك التصرف فيه.',
                default => $e->getMessage() ?: 'تعذّر تنفيذ الإجراء.',
            };

            return redirect()->route('admin.reports.show', $report)->with('error', $message);
        }
    }
}
