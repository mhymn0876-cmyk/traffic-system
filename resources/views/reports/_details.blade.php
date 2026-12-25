{{-- تفاصيل البلاغ (مشتركة بين صفحة المدير وصفحة الشرطي) --}}
@php
    $L = \App\Support\Labels::class;
    $dotColors = ['new' => 'bg-blue-500', 'under_review' => 'bg-amber-400', 'forwarded' => 'bg-purple-500', 'accepted' => 'bg-emerald-500', 'rejected' => 'bg-red-500', 'closed' => 'bg-slate-500'];
@endphp
            <x-card>
    <div class="flex items-start gap-4">
        <x-report-type-icon :type="$report->type" size="w-14 h-14" />
        <div class="min-w-0 flex-1">
            <div class="flex flex-wrap items-center gap-2">
                <h2 class="text-lg sm:text-xl font-bold">{{ $L::reportType($report->type) }}</h2>
                <x-report-status :status="$report->status" />
            </div>
            <p class="text-sm text-slate-400 font-mono" dir="ltr" style="text-align:right">{{ $report->reference_no }}</p>
        </div>
    </div>

    <p class="mt-5 text-slate-700 leading-loose whitespace-pre-line">{{ $report->description }}</p>

    <dl class="mt-5 grid grid-cols-1 sm:grid-cols-2 gap-3 text-sm">
        @foreach (array_filter([
            ['map', 'المنطقة', $report->area],
            $report->location && $report->location !== 'محدد على الخريطة' ? ['pin', $report->hasCoordinates() ? 'وصف المكان' : 'المكان', $report->location] : null,
            $report->destination() ? ['send', 'الجهة المحال إليها', $report->destination()] : null,
            ['clock', 'وقت الحادثة', $report->occurred_at?->format('Y-m-d H:i')],
            ['clock', 'وقت الإرسال', $report->created_at->format('Y-m-d H:i').' ('.$report->created_at->diffForHumans().')'],
        ]) as [$icon, $label, $value])
            <div class="flex items-start gap-3 rounded-xl bg-slate-50 p-3 transition hover:bg-slate-100">
                <x-icon :name="$icon" class="w-5 h-5 text-slate-400 mt-0.5" />
                <div>
                    <dt class="text-xs text-slate-500">{{ $label }}</dt>
                    <dd class="font-semibold text-slate-800">{{ $value }}</dd>
                </div>
            </div>
        @endforeach
    </dl>

    <x-report-map :report="$report" />

    @if ($report->public_works_referred_at && $report->assigned_officer_id)
        <div class="mt-4 flex items-start gap-3 rounded-xl bg-orange-50 p-4 text-sm text-orange-900 ring-1 ring-orange-200">
            <x-icon name="wrench" class="w-5 h-5 mt-0.5" />
            <p>أُحيل البلاغ إلى {{ config('traffic.public_works_name') }} لإجراء الصيانة، وإلى المرور لتنظيم حركة السير في الموقع أثناءها.</p>
        </div>
    @endif

    @if ($report->decision_note)
        <div class="mt-4 rounded-xl p-4 text-sm {{ $report->status === 'rejected' ? 'bg-red-50 text-red-800 ring-1 ring-red-200' : 'bg-emerald-50 text-emerald-800 ring-1 ring-emerald-200' }}">
            <b>سبب القرار:</b> {{ $report->decision_note }}
        </div>
    @endif
</x-card>
