<x-app-layout>
    <x-slot name="header">بلاغاتي</x-slot>

    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <x-tabs route="citizen.reports.index" :current="$tab" :counts="$counts" :tabs="[
            'all' => ['الكل', 'document'], 'open' => ['قيد المعالجة', 'clock'], 'done' => ['منتهية', 'check'],
        ]" />
        <a href="{{ route('citizen.reports.create') }}" class="inline-flex items-center justify-center gap-2 rounded-xl bg-blue-700 px-4 py-2.5 text-sm font-bold text-white shadow hover:bg-blue-600 transition">
            <x-icon name="plus" class="w-5 h-5" /> بلاغ جديد
        </a>
    </div>

    @if ($reports->isEmpty())
        <x-card>
            <x-empty-state icon="document" :title="$tab === 'all' ? 'لم ترسل أي بلاغ بعد' : 'لا توجد بلاغات هنا'" text="بلّغ عن أي مشكلة تلاحظها في الطريق، وتابع معالجتها من هنا.">
                @if ($tab === 'all')
                    <a href="{{ route('citizen.reports.create') }}" class="mt-4 inline-flex rounded-xl bg-blue-700 px-5 py-2.5 text-sm font-bold text-white hover:bg-blue-600">أرسل أول بلاغ</a>
                @endif
            </x-empty-state>
        </x-card>
    @else
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-3 sm:gap-4">
            @foreach ($reports as $report)
                <article class="group relative rounded-2xl bg-white p-4 sm:p-5 ring-1 ring-slate-200 shadow-sm transition duration-200 hover:shadow-lg hover:ring-slate-300 animate-fade-up" style="animation-delay: {{ $loop->index * 40 }}ms">
                    <div class="flex items-start gap-3">
                        <x-report-type-icon :type="$report->type" class="" />
                        <div class="min-w-0 flex-1">
                            <div class="flex items-start justify-between gap-2">
                                <h3 class="font-bold">
                                    <a href="{{ route('citizen.reports.show', $report) }}" class="after:absolute after:inset-0 after:rounded-2xl">{{ \App\Support\Labels::reportType($report->type) }}</a>
                                </h3>
                                <x-report-status :status="$report->status" />
                            </div>
                            <p class="text-xs text-slate-500"><span dir="ltr">{{ $report->reference_no }}</span> · {{ $report->area }} · {{ $report->created_at->diffForHumans() }}</p>
                        </div>
                    </div>
                    <x-report-progress :report="$report" compact class="mt-4" />
                </article>
            @endforeach
        </div>
        {{ $reports->links('partials.pagination') }}
    @endif
</x-app-layout>
