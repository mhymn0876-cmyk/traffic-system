<x-app-layout>
    <x-slot name="header">البحث</x-slot>

    @php
        $L = \App\Support\Labels::class;
        $scopeLabels = ['all' => ['الكل', 'search'], 'reports' => ['البلاغات', 'document'], 'violations' => ['المخالفات', 'warning'], 'vehicles' => ['المركبات', 'truck'], 'users' => ['الحسابات', 'users']];
        $route = $isAdmin ? 'admin.search' : 'police.search';
        $statusOptions = match ($scope) {
            'reports'    => config('traffic.report_statuses'),
            'violations' => $L::VIOLATION_STATUSES,
            default      => array_merge(config('traffic.report_statuses'), $L::VIOLATION_STATUSES),
        };
        $total = $results->sum(fn ($r) => $r->count());
    @endphp

    <form method="GET" action="{{ route($route) }}" class="relative overflow-hidden rounded-2xl bg-gradient-to-l from-slate-900 to-slate-700 p-4 sm:p-6 shadow-lg animate-fade-up">
        <div aria-hidden="true" class="absolute -top-16 -end-16 w-56 h-56 rounded-full bg-white/5"></div>
        <div class="relative flex flex-col sm:flex-row gap-2">
            <div class="relative flex-1">
                <x-icon name="search" class="w-6 h-6 absolute top-1/2 -translate-y-1/2 start-4 text-slate-400" />
                <input name="q" value="{{ request('q') }}" autofocus
                       placeholder="رقم بلاغ أو مخالفة، رقم لوحة، رقم وطني{{ $isAdmin ? '، أو اسم مستخدم' : '' }}"
                       class="w-full rounded-xl border-0 py-3.5 ps-12 text-base shadow-inner focus:ring-4 focus:ring-amber-400/50">
            </div>
            <button class="rounded-xl bg-amber-400 px-6 py-3 font-bold text-slate-900 hover:bg-amber-300 active:scale-[.98] transition">بحث</button>
        </div>

        <div class="relative mt-3 flex gap-2 overflow-x-auto pb-1">
            @foreach (array_merge(['all'], $scopes) as $s)
                <label class="cursor-pointer whitespace-nowrap">
                    <input type="radio" name="scope" value="{{ $s }}" class="peer sr-only" @checked($scope === $s) onchange="this.form.submit()">
                    <span class="inline-flex items-center gap-1.5 rounded-full px-3 py-1.5 text-sm font-semibold text-white/70 ring-1 ring-white/20 transition hover:bg-white/10 peer-checked:bg-white peer-checked:text-slate-900">
                        <x-icon :name="$scopeLabels[$s][1]" class="w-4 h-4" />{{ $scopeLabels[$s][0] }}
                    </span>
                </label>
            @endforeach
        </div>

        <div class="relative mt-3 grid grid-cols-1 sm:grid-cols-3 gap-2">
            <x-select name="status" :options="$statusOptions" :selected="request('status')" placeholder="كل الحالات" class="!border-0" />
            <label class="flex items-center gap-2 rounded-lg bg-white px-3 text-sm text-slate-500">من
                <input type="date" name="from" value="{{ request('from') }}" class="flex-1 border-0 p-2 focus:ring-0">
            </label>
            <label class="flex items-center gap-2 rounded-lg bg-white px-3 text-sm text-slate-500">إلى
                <input type="date" name="to" value="{{ request('to') }}" class="flex-1 border-0 p-2 focus:ring-0">
            </label>
        </div>
        @if ($errors->any())
            <p class="relative mt-2 text-sm text-red-300">{{ $errors->first() }}</p>
        @endif
    </form>

    @if (! $searched)
        <x-card>
            <x-empty-state icon="search" title="اكتب كلمة البحث أو اختار تصفية" text="تقدر تبحث برقم البلاغ (RP-...) أو رقم المخالفة (VL-...) أو رقم اللوحة أو الرقم الوطني." />
        </x-card>
    @elseif ($total === 0)
        <x-card>
            <x-empty-state icon="x-circle" title="ما لقيناش نتائج" text="جرّب كلمة ثانية أو وسّع التاريخ." />
        </x-card>
    @else
        <p class="text-sm text-slate-500">لقينا <b class="text-slate-800">{{ $total }}</b> نتيجة.</p>

        @if (($results['reports'] ?? collect())->isNotEmpty())
            <x-card title="البلاغات" :subtitle="$results['reports']->count().' نتيجة'" icon="document" :padded="false">
                @foreach ($results['reports'] as $r)
                    @php $url = $isAdmin ? route('admin.reports.show', $r) : (Route::has('police.reports.show') ? route('police.reports.show', $r) : null); @endphp
                    <a @if ($url) href="{{ $url }}" @endif class="group flex items-center gap-3 px-4 sm:px-6 py-3 border-b border-slate-100 last:border-0 {{ $url ? 'hover:bg-slate-50' : '' }} transition">
                        <x-report-type-icon :type="$r->type" size="w-10 h-10" class="group-hover:scale-110" />
                        <span class="min-w-0 flex-1">
                            <span class="block font-semibold truncate">{{ $L::reportType($r->type) }} · {{ $r->area }}</span>
                            <span class="block text-xs text-slate-500"><span dir="ltr">{{ $r->reference_no }}</span> · {{ $r->created_at->format('Y-m-d') }}</span>
                        </span>
                        <x-report-status :status="$r->status" />
                    </a>
                @endforeach
            </x-card>
        @endif

        @if (($results['violations'] ?? collect())->isNotEmpty())
            <x-card title="المخالفات" :subtitle="$results['violations']->count().' نتيجة'" icon="warning" :padded="false">
                @foreach ($results['violations'] as $v)
                    <div class="group flex items-center gap-3 px-4 sm:px-6 py-3 border-b border-slate-100 last:border-0 hover:bg-slate-50 transition">
                        <span class="flex w-10 h-10 shrink-0 items-center justify-center rounded-xl bg-amber-50 text-amber-600 ring-1 ring-amber-100 transition group-hover:scale-110"><x-icon name="warning" /></span>
                        <span class="min-w-0 flex-1">
                            <span class="block font-semibold truncate">{{ $v->type?->name }}</span>
                            <span class="block text-xs text-slate-500">
                                <span dir="ltr">{{ $v->reference_no }}</span> · لوحة <span dir="ltr">{{ $v->vehicle?->plate_number }}</span> · {{ $v->occurred_at->format('Y-m-d') }}
                            </span>
                        </span>
                        <x-badge :color="$L::VIOLATION_STATUS_COLORS[$v->status] ?? 'slate'">{{ $L::VIOLATION_STATUSES[$v->status] ?? $v->status }}</x-badge>
                    </div>
                @endforeach
            </x-card>
        @endif

        @if (($results['vehicles'] ?? collect())->isNotEmpty())
            <x-card title="المركبات" :subtitle="$results['vehicles']->count().' نتيجة'" icon="truck" :padded="false">
                @foreach ($results['vehicles'] as $vh)
                    <div class="group flex items-center gap-3 px-4 sm:px-6 py-3 border-b border-slate-100 last:border-0 hover:bg-slate-50 transition">
                        <span class="rounded-lg border-2 border-slate-800 bg-white px-2.5 py-1 font-mono text-sm font-bold tracking-wider transition group-hover:bg-amber-50" dir="ltr">{{ $vh->plate_number }}</span>
                        <span class="min-w-0 flex-1">
                            <span class="block font-semibold truncate">{{ $vh->make }} {{ $vh->model }} {{ $vh->manufacture_year }}</span>
                            <span class="block text-xs text-slate-500">
                                المالك: {{ $vh->owner?->citizen?->user?->name ?? 'لسه ما ربطش هويته' }} · الرقم الوطني <span dir="ltr">{{ $vh->owner_national_id }}</span>
                            </span>
                        </span>
                        <x-badge :color="$vh->violations_count ? 'amber' : 'slate'">{{ $vh->violations_count }} مخالفة</x-badge>
                    </div>
                @endforeach
            </x-card>
        @endif

        @if (($results['users'] ?? collect())->isNotEmpty())
            <x-card title="الحسابات" :subtitle="$results['users']->count().' نتيجة'" icon="users" :padded="false">
                @foreach ($results['users'] as $u)
                    <a href="{{ route('admin.users.edit', $u) }}" class="group flex items-center gap-3 px-4 sm:px-6 py-3 border-b border-slate-100 last:border-0 hover:bg-slate-50 transition">
                        <span class="flex w-10 h-10 shrink-0 items-center justify-center rounded-full bg-slate-800 font-bold text-white transition group-hover:scale-110">{{ mb_substr($u->name, 0, 1) }}</span>
                        <span class="min-w-0 flex-1">
                            <span class="block font-semibold truncate">{{ $u->name }}</span>
                            <span class="block text-xs text-slate-500" dir="ltr" style="text-align:right">{{ $u->email }}</span>
                        </span>
                        <x-badge>{{ $L::USER_TYPES[$u->type] }}</x-badge>
                    </a>
                @endforeach
            </x-card>
        @endif
    @endif
</x-app-layout>
