<x-app-layout>
    <x-slot name="header">السجلات</x-slot>

    <x-records-nav current="violations" />

    @php $icons = ['registered' => 'clock', 'expired' => 'warning', 'paid' => 'check', 'cancelled' => 'x-circle', 'all' => 'document']; @endphp

    <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-3">
        <x-tabs route="police.violations.index" :current="$tab" :counts="$counts" alert="expired"
                :params="array_filter(['q' => request('q'), 'mine' => $mine ? 1 : null])"
                :tabs="collect($tabs)->map(fn ($l, $k) => [$l, $icons[$k]])->all()" />
        <a href="{{ route('police.vehicles.index') }}" class="inline-flex items-center justify-center gap-2 rounded-xl bg-slate-900 px-4 py-2.5 text-sm font-bold text-white shadow hover:bg-amber-500 hover:text-slate-900 transition">
            <x-icon name="pencil" class="w-5 h-5" /> تحرير مخالفة
        </a>
    </div>

    <form method="GET" class="bg-white rounded-2xl shadow-sm ring-1 ring-slate-200 p-3 sm:p-4 flex flex-col sm:flex-row gap-2 sm:items-center">
        <input type="hidden" name="tab" value="{{ $tab }}">
        <div class="relative flex-1">
            <x-icon name="search" class="w-5 h-5 absolute top-1/2 -translate-y-1/2 start-3 text-slate-400" />
            <x-text-input name="q" :value="request('q')" placeholder="رقم المخالفة أو رقم اللوحة" class="ps-10" />
        </div>
        <label class="inline-flex items-center gap-2 rounded-lg px-3 py-2.5 ring-1 ring-slate-200 text-sm text-slate-600 cursor-pointer hover:bg-slate-50">
            <input type="checkbox" name="mine" value="1" @checked($mine) class="rounded border-slate-300 text-slate-900 focus:ring-slate-800"> التي حررتها فقط
        </label>
        <x-primary-button>بحث</x-primary-button>
    </form>

    @if ($violations->isEmpty())
        <x-card><x-empty-state icon="warning" title="لا توجد مخالفات هنا" text="جرّب تبويبًا آخر أو غيّر البحث." /></x-card>
    @else
        <div class="bg-white rounded-2xl shadow-sm ring-1 ring-slate-200 divide-y divide-slate-100 overflow-hidden animate-fade-up">
            @foreach ($violations as $v)
                @php
                    $hoursLeft = $v->status === 'registered' ? now()->diffInHours($v->due_date, false) : null;
                    $urgent = $hoursLeft !== null && $hoursLeft < 24;
                @endphp
                <a href="{{ route('police.violations.show', $v) }}" class="group flex flex-col sm:flex-row sm:items-center gap-3 px-4 sm:px-6 py-4 transition hover:bg-slate-50">
                    <div class="flex items-center gap-3 sm:w-56 shrink-0">
                        <x-plate :number="$v->vehicle?->plate_number" class="group-hover:border-amber-500" />
                        @if ($v->vehicle?->activeImpoundment)
                            <span title="المركبة محجوزة" class="flex w-7 h-7 items-center justify-center rounded-full bg-red-100 text-red-600"><x-icon name="lock" class="w-4 h-4" /></span>
                        @endif
                    </div>
                    <div class="min-w-0 flex-1">
                        <div class="font-semibold text-slate-800 truncate">{{ $v->type?->name }}</div>
                        <div class="text-xs text-slate-500"><span dir="ltr">{{ $v->reference_no }}</span> · {{ $v->location }} · {{ $v->officer?->user?->name }}</div>
                    </div>
                    <div class="flex items-center justify-between sm:justify-end gap-3 sm:w-64">
                        <span class="text-xs {{ $urgent ? 'text-red-600 font-bold' : 'text-slate-500' }}">
                            @if ($v->status === 'registered')
                                <x-icon name="clock" class="w-4 h-4 inline" /> متبقٍ {{ $v->due_date->diffForHumans(null, true) }}
                            @elseif ($v->status === 'paid')
                                سُددت {{ $v->paid_at?->format('Y-m-d') }}
                            @else
                                {{ $v->occurred_at->format('Y-m-d') }}
                            @endif
                        </span>
                        <span class="font-bold tabular-nums text-sm whitespace-nowrap">{{ number_format($v->type?->fine_amount) }} دينار</span>
                        <x-violation-status :status="$v->status" />
                    </div>
                </a>
            @endforeach
        </div>
        {{ $violations->links('partials.pagination') }}
    @endif
</x-app-layout>
