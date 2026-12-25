<?php

namespace App\Http\Controllers\Citizen;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Report;
use App\Models\ReportStatusHistory;
use App\Models\User;
use App\Support\Notify;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

// FR-08: إرسال البلاغ ومتابعته
class ReportController extends Controller
{
    public function index(Request $request): View
    {
        $groups = [
            'open' => ['new', 'under_review', 'forwarded'],
            'done' => ['accepted', 'rejected', 'closed'],
        ];
        $tab = in_array($request->query('tab'), ['open', 'done', 'all'], true) ? $request->query('tab') : 'all';

        $mine = fn () => Report::where('reporter_id', $request->user()->id);
        $counts = [
            'all'  => $mine()->count(),
            'open' => $mine()->whereIn('status', $groups['open'])->count(),
            'done' => $mine()->whereIn('status', $groups['done'])->count(),
        ];

        $reports = $mine()
            ->when($tab !== 'all', fn ($q) => $q->whereIn('status', $groups[$tab]))
            ->withCount('attachments')->latest()->paginate(12)->withQueryString();

        return view('citizen.reports.index', compact('reports', 'counts', 'tab'));
    }

    public function create(): View
    {
        return view('citizen.reports.create');
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'type'          => ['required', Rule::in(array_keys(config('traffic.report_types')))],
            'area'          => ['required', Rule::in(config('traffic.areas'))],
            'location'      => ['required_without:latitude', 'nullable', 'string', 'max:255'],
            'latitude'      => ['nullable', 'required_with:longitude', 'numeric', 'between:-90,90'],
            'longitude'     => ['nullable', 'required_with:latitude', 'numeric', 'between:-180,180'],
            'occurred_at'   => ['required', 'date', 'before_or_equal:now', 'after:'.now()->subDays(30)->toDateTimeString()],
            'description'   => ['required', 'string', 'min:10', 'max:2000'],
            'attachments'   => ['nullable', 'array', 'max:5'],
            'attachments.*' => ['image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ], [
            'type.required'               => 'اختر نوع البلاغ.',
            'location.required_without'   => 'حدّد الموقع على الخريطة أو اكتب وصف المكان.',
            'latitude.*'                  => 'الموقع المحدد على الخريطة غير صالح.',
            'longitude.*'                 => 'الموقع المحدد على الخريطة غير صالح.',
            'occurred_at.before_or_equal' => 'لا يمكن أن يكون وقت الحادثة في المستقبل.',
            'occurred_at.after'           => 'لا يمكن الإبلاغ عن حادثة مضى عليها أكثر من 30 يومًا.',
            'attachments.max'             => 'يمكن إرفاق 5 صور كحد أقصى.',
            'attachments.*.image'         => 'يجب أن تكون المرفقات صورًا.',
            'attachments.*.mimes'         => 'الصور المقبولة: JPG أو PNG أو WEBP.',
            'attachments.*.max'           => 'حجم الصورة يجب ألا يتجاوز 5 ميغابايت.',
        ], ['type' => 'نوع البلاغ']);

        $report = DB::transaction(function () use ($data, $request) {
            $report = Report::create([
                'reference_no' => Report::nextReference(),
                'reporter_id'  => $request->user()->id,
                'type'         => $data['type'],
                'area'         => $data['area'],
                'location'     => $data['location'] ?: 'محدد على الخريطة',
                'latitude'     => $data['latitude'] ?? null,
                'longitude'    => $data['longitude'] ?? null,
                'occurred_at'  => $data['occurred_at'],
                'description'  => $data['description'],
                'status'       => 'new',
            ]);

            foreach ($request->file('attachments', []) as $file) {
                $report->attachments()->create([
                    'file_path' => $file->store("reports/{$report->id}", 'public'),
                    'file_type' => $file->getMimeType(),
                    'file_size' => $file->getSize(),
                ]);
            }

            ReportStatusHistory::create(['report_id' => $report->id, 'old_status' => null, 'new_status' => 'new', 'note' => 'أرسل المواطن البلاغ']);
            AuditLog::record('report_created', $report, null, ['reference_no' => $report->reference_no, 'type' => $report->type]);

            // كل المدراء المفعّلين يوصلهم تنبيه، وأول واحد يستلمه
            User::where('type', 'admin')->where('is_active', true)->pluck('id')->each(fn ($id) => Notify::user(
                $id, 'report_new', 'بلاغ جديد', "وصل بلاغ جديد رقم {$report->reference_no} في منطقة {$report->area}.", 'report', $report->id
            ));

            return $report;
        });

        return redirect()->route('citizen.reports.show', $report)
            ->with('success', "تم إرسال بلاغك بنجاح. الرقم المرجعي: {$report->reference_no}. سيصلك تنبيه عند كل تحديث.");
    }

    public function show(Request $request, Report $report): View
    {
        abort_unless((int) $report->reporter_id === (int) $request->user()->id, 403);

        $report->load(['attachments', 'statusHistory']);

        return view('citizen.reports.show', compact('report'));
    }
}
