<x-app-layout>
    <x-slot name="header">البلاغات</x-slot>

    @php
        $tabLabels = [
            'new' => ['جديدة', 'inbox'], 'mine' => ['المسندة إليّ', 'hand'], 'forwarded' => ['محالة إلى شرطي', 'send'],
            'done' => ['منتهية', 'archive'], 'all' => ['الكل', 'document'],
        ];
    @endphp

    {{-- التبويبات --}}
    <nav class="flex gap-2 overflow-x-auto pb-1 -mx-1 px-1" aria-label="تبويبات البلاغات">
        @foreach ($tabLabels as $key => [$label, $icon])
            <a href="{{ route('admin.reports.index', ['tab' => $key]) }}"
               @if ($tab === $key) aria-current="page" @endif
               class="group inline-flex items-center gap-2 whitespace-nowrap rounded-xl px-4 py-2 text-sm font-semibold ring-1 ring-inset transition active:scale-95
                      {{ $tab === $key ? 'bg-slate-900 text-white ring-slate-900 shadow' : 'bg-white text-slate-600 ring-slate-200 hover:ring-slate-300 hover:bg-slate-50' }}">
                <x-icon :name="$icon" class="w-4 h-4 transition group-hover:scale-110" />
                {{ $label }}
                <span class="rounded-full px-2 py-0.5 text-xs {{ $tab === $key ? 'bg-white/20' : 'bg-slate-100' }} {{ $key === 'new' && $counts['new'] ? ($tab === $key ? 'bg-red-500' : 'bg-red-100 text-red-700') : '' }}">{{ $counts[$key] }}</span>
            </a>
        @endforeach
    </nav>

    {{-- تصفية --}}
    <form method="GET" x-data="{ open: {{ request()->hasAny(['type', 'area', 'status']) ? 'true' : 'false' }} }" class="bg-white rounded-2xl shadow-sm ring-1 ring-slate-200 p-3 sm:p-4 space-y-3">
        <input type="hidden" name="tab" value="{{ $tab }}">
        <div class="flex gap-2">
            <div class="relative flex-1">
                <x-icon name="search" class="w-5 h-5 absolute top-1/2 -translate-y-1/2 start-3 text-slate-400" />
                <x-text-input name="q" :value="request('q')" placeholder="رقم البلاغ أو المكان أو الوصف" class="ps-10" />
            </div>
            <button type="button" @click="open = !open" :class="open ? 'bg-slate-100' : ''" class="inline-flex items-center gap-1.5 rounded-lg px-3 ring-1 ring-slate-300 text-sm font-semibold text-slate-600 hover:bg-slate-50" aria-label="تصفية">
                <x-icon name="filter" class="w-5 h-5" /><span class="hidden sm:inline">تصفية</span>
            </button>
            <x-primary-button>بحث</x-primary-button>
        </div>
        <div x-show="open" x-transition x-cloak class="grid grid-cols-1 sm:grid-cols-3 gap-3">
            <x-select name="type" :options="config('traffic.report_types')" :selected="request('type')" placeholder="كل الأنواع" />
            <x-select name="area" :options="config('traffic.areas')" :selected="request('area')" placeholder="كل المناطق" />
            <x-select name="status" :options="config('traffic.report_statuses')" :selected="request('status')" placeholder="كل الحالات" />
        </div>
    </form>

    @if ($reports->isEmpty())
        <x-card>
            <x-empty-state :icon="$tab === 'new' ? 'check' : 'inbox'"
                :title="$tab === 'new' ? 'لا توجد بلاغات جديدة' : 'لا توجد بلاغات هنا'"
                :text="$tab === 'new' ? 'استُلمت جميع البلاغات. سيظهر هنا أي بلاغ جديد.' : 'جرّب تبويبًا آخر أو غيّر التصفية.'" />
        </x-card>
    @else
        <div class="grid grid-cols-1 lg:grid-cols-2 2xl:grid-cols-3 gap-3 sm:gap-4">
            @foreach ($reports as $report)
                @php $late = $report->status === 'new' && $report->created_at->lt(now()->subHours(config('traffic.report_handling_reminder_hours'))); @endphp
                <article class="group relative flex flex-col rounded-2xl bg-white ring-1 shadow-sm transition duration-200 hover:-translate-y-1 hover:shadow-lg animate-fade-up {{ $late ? 'ring-red-200' : 'ring-slate-200 hover:ring-slate-300' }}"
                         style="animation-delay: {{ $loop->index * 40 }}ms">
                    @if ($late)
                        <span class="absolute top-0 inset-x-6 h-1 rounded-b bg-red-500"></span>
                    @endif
                    <div class="flex items-start gap-3 p-4 sm:p-5">
                        <x-report-type-icon :type="$report->type" class="group-hover:scale-110 group-hover:-rotate-3" />
                        <div class="min-w-0 flex-1">
                            <div class="flex items-start justify-between gap-2">
                                <h3 class="font-bold text-slate-800">
                                    {{-- الرابط يغطي البطاقة كاملة --}}
                                    <a href="{{ route('admin.reports.show', $report) }}" class="after:absolute after:inset-0 after:rounded-2xl focus:outline-none">
                                        {{ \App\Support\Labels::reportType($report->type) }}
                                    </a>
                                </h3>
                                <x-report-status :status="$report->status" />
                            </div>
                            <p class="text-xs text-slate-400 font-mono mt-0.5" dir="ltr" style="text-align:right">{{ $report->reference_no }}</p>
                            <p class="mt-2 text-sm text-slate-600 line-clamp-2">{{ $report->description }}</p>
                        </div>
                    </div>
                    <div class="mt-auto flex flex-wrap items-center gap-x-4 gap-y-1 border-t border-slate-100 px-4 sm:px-5 py-3 text-xs text-slate-500">
                        <span class="inline-flex items-center gap-1"><x-icon name="map" class="w-4 h-4" />{{ $report->area }}</span>
                        <span class="inline-flex items-center gap-1 {{ $late ? 'text-red-600 font-semibold' : '' }}"><x-icon name="clock" class="w-4 h-4" />{{ $report->created_at->diffForHumans() }}</span>
                        @if ($report->attachments_count)
                            <span class="inline-flex items-center gap-1"><x-icon name="photo" class="w-4 h-4" />{{ $report->attachments_count }}</span>
                        @endif
                        @if ($report->officer)
                            <span class="inline-flex items-center gap-1"><x-icon name="send" class="w-4 h-4" />{{ $report->officer->user->name }}</span>
                        @elseif ($report->handler)
                            <span class="inline-flex items-center gap-1"><x-icon name="user" class="w-4 h-4" />{{ $report->handler->user->name }}</span>
                        @endif

                        @if ($report->status === 'new')
                            <form method="POST" action="{{ route('admin.reports.take', $report) }}" class="relative z-10 ms-auto">
                                @csrf
                                <button class="inline-flex items-center gap-1.5 rounded-lg bg-slate-900 px-3 py-1.5 text-xs font-bold text-white hover:bg-amber-500 hover:text-slate-900 active:scale-95 transition">
                                    <x-icon name="hand" class="w-4 h-4" /> استلام
                                </button>
                            </form>
                        @else
                            <x-icon name="chevron" class="ms-auto w-5 h-5 rotate-180 text-slate-300 transition group-hover:text-slate-600 group-hover:-translate-x-1" />
                        @endif
                    </div>
                </article>
            @endforeach
        </div>

        {{ $reports->links('partials.pagination') }}
    @endif
</x-app-layout>
