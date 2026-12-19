<x-app-layout>
    <x-slot name="header">البلاغات المحالة</x-slot>

    <x-tabs route="police.reports.index" :current="$tab" :counts="$counts" alert="pending" :tabs="[
        'pending' => ['بانتظار قراري', 'inbox'], 'decided' => ['تم البت فيها', 'check'], 'closed' => ['مغلقة', 'archive'],
    ]" />

    @if ($reports->isEmpty())
        <x-card>
            <x-empty-state :icon="$tab === 'pending' ? 'check' : 'inbox'"
                :title="$tab === 'pending' ? 'لا توجد بلاغات بانتظارك' : 'لا توجد بلاغات هنا'"
                :text="$tab === 'pending' ? 'عندما يحيل إليك المدير بلاغًا سيظهر هنا، وسيصلك تنبيه.' : null" />
        </x-card>
    @else
        <div class="grid grid-cols-1 lg:grid-cols-2 2xl:grid-cols-3 gap-3 sm:gap-4">
            @foreach ($reports as $report)
                <article class="group relative flex flex-col rounded-2xl bg-white ring-1 ring-slate-200 shadow-sm transition duration-200 hover:-translate-y-1 hover:shadow-lg hover:ring-slate-300 animate-fade-up" style="animation-delay: {{ $loop->index * 40 }}ms">
                    <div class="flex items-start gap-3 p-4 sm:p-5">
                        <x-report-type-icon :type="$report->type" class="group-hover:scale-110 group-hover:-rotate-3" />
                        <div class="min-w-0 flex-1">
                            <div class="flex items-start justify-between gap-2">
                                <h3 class="font-bold">
                                    <a href="{{ route('police.reports.show', $report) }}" class="after:absolute after:inset-0 after:rounded-2xl">{{ \App\Support\Labels::reportType($report->type) }}</a>
                                </h3>
                                <x-report-status :status="$report->status" />
                            </div>
                            <p class="text-xs text-slate-400 font-mono" dir="ltr" style="text-align:right">{{ $report->reference_no }}</p>
                            <p class="mt-2 text-sm text-slate-600 line-clamp-2">{{ $report->description }}</p>
                        </div>
                    </div>
                    <div class="mt-auto flex flex-wrap items-center gap-x-4 gap-y-1 border-t border-slate-100 px-4 sm:px-5 py-3 text-xs text-slate-500">
                        <span class="inline-flex items-center gap-1"><x-icon name="map" class="w-4 h-4" />{{ $report->area }} · {{ $report->location }}</span>
                        <span class="inline-flex items-center gap-1"><x-icon name="clock" class="w-4 h-4" />أُحيل {{ $report->updated_at->diffForHumans() }}</span>
                        <x-icon name="chevron" class="ms-auto w-5 h-5 rotate-180 text-slate-300 transition group-hover:text-slate-600 group-hover:-translate-x-1" />
                    </div>
                </article>
            @endforeach
        </div>
        {{ $reports->links('partials.pagination') }}
    @endif
</x-app-layout>
