<x-app-layout>
    <x-slot name="header">التقارير</x-slot>

    @php
        $L = \App\Support\Labels::class;
        $money = fn ($v) => number_format($v).' دينار';
        $duration = function (?int $m) {
            if ($m === null) return '—';
            if ($m < 60) return $m.' دقيقة';
            if ($m < 1440) return round($m / 60, 1).' ساعة';
            return round($m / 1440, 1).' يوم';
        };
        $periods = ['7d' => 'آخر 7 أيام', '30d' => 'آخر 30 يومًا', '90d' => 'آخر 90 يومًا', 'year' => 'هذه السنة'];
        $maxTrend = max(1, collect($trend['buckets'])->max(fn ($b) => max($b['reports'], $b['violations'])));
        $statusBar = ['new' => 'bg-blue-500', 'under_review' => 'bg-amber-400', 'forwarded' => 'bg-purple-500', 'accepted' => 'bg-emerald-500', 'rejected' => 'bg-red-500', 'closed' => 'bg-slate-400'];
        $vBar = ['registered' => 'bg-amber-400', 'paid' => 'bg-emerald-500', 'expired' => 'bg-red-500', 'cancelled' => 'bg-slate-400'];
        $query = request()->only(['period', 'from', 'to']);
    @endphp

    {{-- الفترة والتصدير --}}
    <div x-data="{ custom: {{ $period === 'custom' ? 'true' : 'false' }} }" class="space-y-3 print:hidden">
        <div class="flex flex-col xl:flex-row xl:items-center justify-between gap-3">
            <div class="flex gap-2 overflow-x-auto pb-1 -mx-1 px-1">
                @foreach ($periods as $key => $label)
                    <a href="{{ route('admin.stats.index', ['period' => $key]) }}"
                       class="whitespace-nowrap rounded-xl px-4 py-2 text-sm font-semibold ring-1 ring-inset transition active:scale-95 {{ $period === $key ? 'bg-slate-900 text-white ring-slate-900 shadow' : 'bg-white text-slate-600 ring-slate-200 hover:bg-slate-50' }}">{{ $label }}</a>
                @endforeach
                <button type="button" @click="custom = !custom"
                        class="whitespace-nowrap rounded-xl px-4 py-2 text-sm font-semibold ring-1 ring-inset transition active:scale-95 {{ $period === 'custom' ? 'bg-slate-900 text-white ring-slate-900' : 'bg-white text-slate-600 ring-slate-200 hover:bg-slate-50' }}">فترة محددة</button>
            </div>

            <div class="flex gap-2">
                <a href="{{ route('admin.stats.export', $query) }}" class="flex-1 xl:flex-none inline-flex items-center justify-center gap-2 rounded-xl bg-emerald-600 px-4 py-2 text-sm font-bold text-white shadow hover:bg-emerald-500 active:scale-95 transition">
                    <x-icon name="download" class="w-5 h-5" /> تصدير Excel
                </a>
                <button type="button" onclick="window.print()" class="flex-1 xl:flex-none inline-flex items-center justify-center gap-2 rounded-xl bg-white px-4 py-2 text-sm font-bold text-slate-700 ring-1 ring-slate-300 hover:bg-slate-50 active:scale-95 transition">
                    <x-icon name="printer" class="w-5 h-5" /> طباعة
                </button>
            </div>
        </div>

        <form x-show="custom" x-transition x-cloak method="GET"
              class="bg-white rounded-2xl ring-1 ring-slate-200 p-3 grid grid-cols-1 sm:grid-cols-[1fr_1fr_auto] gap-2 items-center">
            <label class="flex items-center gap-2 text-sm text-slate-500">من <x-text-input type="date" name="from" :value="request('from', $from->format('Y-m-d'))" /></label>
            <label class="flex items-center gap-2 text-sm text-slate-500">إلى <x-text-input type="date" name="to" :value="request('to', $to->format('Y-m-d'))" /></label>
            <x-primary-button>عرض</x-primary-button>
            @if ($errors->any())<p class="col-span-full text-sm text-red-600">{{ $errors->first() }}</p>@endif
        </form>
    </div>

    {{-- عنوان التقرير (يظهر في الطباعة كمان) --}}
    <div class="flex flex-wrap items-baseline justify-between gap-2">
        <h2 class="text-lg font-bold text-slate-800">تقرير الفترة من {{ $from->format('Y-m-d') }} إلى {{ $to->format('Y-m-d') }}</h2>
        <span class="text-xs text-slate-400">أُنشئ {{ now()->format('Y-m-d H:i') }} بواسطة {{ Auth::user()->name }}</span>
    </div>

    {{-- المؤشرات --}}
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4">
        <x-stat-card label="بلاغات الفترة" :value="$kpi['reports']" color="blue" icon="document" :hint="$kpi['done_rate'].'% منها تمت معالجته'" :delay="0" />
        <x-stat-card label="متوسط زمن الاستلام" :value="$duration($kpi['avg_take'])" color="amber" icon="clock" :hint="'تنتظر الآن: '.$kpi['unhandled']" :delay="60" />
        <x-stat-card label="مخالفات الفترة" :value="$kpi['violations']" color="red" icon="warning" :hint="$kpi['expired'].' انتهت مدتها'" :delay="120" />
        <x-stat-card label="إجمالي الغرامات" :value="$money($kpi['fines_total'])" color="green" icon="chart" :hint="'مسدد '.$money($kpi['fines_paid'])" :delay="180" />
    </div>

    {{-- الاتجاه --}}
    <x-card title="البلاغات والمخالفات {{ $trend['weekly'] ? 'حسب الأسبوع' : 'حسب اليوم' }}" icon="chart">
        <x-slot name="actions">
            <div class="flex items-center gap-4 text-xs text-slate-500">
                <span class="flex items-center gap-1.5"><span class="w-3 h-3 rounded bg-blue-500"></span>بلاغات</span>
                <span class="flex items-center gap-1.5"><span class="w-3 h-3 rounded bg-amber-400"></span>مخالفات</span>
            </div>
        </x-slot>
        <div class="overflow-x-auto -mx-2 px-2" dir="ltr">
            <div class="flex items-end gap-1 h-48 min-w-max sm:min-w-0">
                @foreach ($trend['buckets'] as $b)
                    <div class="group relative flex-1 min-w-[14px] h-full flex flex-col justify-end items-center">
                        {{-- تلميح عند المرور --}}
                        <div class="pointer-events-none absolute bottom-full mb-1 z-10 whitespace-nowrap rounded-lg bg-slate-900 px-2 py-1 text-[11px] text-white opacity-0 transition group-hover:opacity-100" dir="rtl">
                            {{ $b['label'] }}: {{ $b['reports'] }} بلاغ · {{ $b['violations'] }} مخالفة
                        </div>
                        <div class="flex items-end gap-px w-full h-full">
                            <span class="flex-1 rounded-t bg-blue-500 transition-all duration-300 group-hover:bg-blue-600" style="height: {{ $b['reports'] / $maxTrend * 100 }}%"></span>
                            <span class="flex-1 rounded-t bg-amber-400 transition-all duration-300 group-hover:bg-amber-500" style="height: {{ $b['violations'] / $maxTrend * 100 }}%"></span>
                        </div>
                    </div>
                @endforeach
            </div>
            <div class="flex gap-1 mt-1 text-[10px] text-slate-400 min-w-max sm:min-w-0">
                @foreach ($trend['buckets'] as $b)
                    <span class="flex-1 min-w-[14px] text-center">{{ $loop->index % max(1, intdiv(count($trend['buckets']), 8)) === 0 ? $b['label'] : '' }}</span>
                @endforeach
            </div>
        </div>
    </x-card>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
        {{-- البلاغات حسب الحالة --}}
        <x-card title="البلاغات حسب الحالة" icon="filter">
            @php $tot = max(1, $byStatus->sum()); @endphp
            <div class="flex h-4 rounded-full overflow-hidden bg-slate-100 mb-4">
                @foreach ($byStatus as $s => $n)
                    @if ($n)<span class="{{ $statusBar[$s] }} transition hover:opacity-75" style="width: {{ $n / $tot * 100 }}%" title="{{ $L::reportStatus($s) }}: {{ $n }}"></span>@endif
                @endforeach
            </div>
            <div class="grid grid-cols-2 sm:grid-cols-3 gap-2">
                @foreach ($byStatus as $s => $n)
                    <div class="rounded-xl bg-slate-50 p-3 transition hover:bg-slate-100">
                        <div class="flex items-center gap-2 text-xs text-slate-500"><span class="w-2.5 h-2.5 rounded-full {{ $statusBar[$s] }}"></span>{{ $L::reportStatus($s) }}</div>
                        <div class="mt-1 text-xl font-bold tabular-nums">{{ $n }} <span class="text-xs font-normal text-slate-400">{{ round($n / $tot * 100) }}%</span></div>
                    </div>
                @endforeach
            </div>
            <p class="mt-4 text-sm text-slate-500">متوسط الزمن من الإرسال للإغلاق: <b class="text-slate-800">{{ $duration($kpi['avg_close']) }}</b></p>
        </x-card>

        {{-- البلاغات حسب النوع والمنطقة --}}
        <x-card title="البلاغات حسب النوع والمنطقة" icon="map" x-data="{ by: 'type' }">
            <x-slot name="actions">
                <div class="inline-flex rounded-lg bg-slate-100 p-0.5 text-xs font-semibold print:hidden">
                    <button type="button" @click="by = 'type'" :class="by === 'type' ? 'bg-white shadow' : 'text-slate-500'" class="rounded-md px-3 py-1 transition">النوع</button>
                    <button type="button" @click="by = 'area'" :class="by === 'area' ? 'bg-white shadow' : 'text-slate-500'" class="rounded-md px-3 py-1 transition">المنطقة</button>
                </div>
            </x-slot>
            @foreach (['type' => $byType, 'area' => $byArea] as $key => $rows)
                <div x-show="by === '{{ $key }}'" @if ($key === 'area') x-cloak @endif class="space-y-3">
                    @php $m = max(1, $rows->max()); @endphp
                    @foreach ($rows as $label => $n)
                        <div class="group">
                            <div class="flex justify-between text-sm mb-1">
                                <span class="font-semibold text-slate-700">{{ $key === 'type' ? $L::reportType($label) : $label }}</span>
                                <span class="font-bold tabular-nums">{{ $n }}</span>
                            </div>
                            <div class="h-2.5 rounded-full bg-slate-100 overflow-hidden">
                                <div class="h-full rounded-full bg-gradient-to-l from-blue-600 to-sky-400 transition-all duration-500 group-hover:from-amber-500 group-hover:to-amber-300" style="width: {{ $n / $m * 100 }}%"></div>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endforeach
        </x-card>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-5 gap-4">
        {{-- المخالفات حسب النوع --}}
        <x-card title="المخالفات حسب النوع" icon="warning" class="lg:col-span-3" :padded="false">
            @if ($violationsByType->isEmpty())
                <x-empty-state icon="warning" title="لا توجد مخالفات خلال الفترة" />
            @else
                <div class="overflow-x-auto">
                    <table class="min-w-full text-sm">
                        <thead class="bg-slate-50 text-slate-500">
                            <tr>
                                <th class="px-4 sm:px-6 py-3 text-start font-semibold">النوع</th>
                                <th class="px-4 py-3 text-start font-semibold">العدد</th>
                                <th class="px-4 py-3 text-start font-semibold">مسددة</th>
                                <th class="px-4 sm:px-6 py-3 text-start font-semibold">الغرامات</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach ($violationsByType as $name => $row)
                                <tr class="transition hover:bg-amber-50/50">
                                    <td class="px-4 sm:px-6 py-3 font-semibold">{{ $name }}</td>
                                    <td class="px-4 py-3 tabular-nums">{{ $row['count'] }}</td>
                                    <td class="px-4 py-3 tabular-nums">{{ $row['paid'] }}</td>
                                    <td class="px-4 sm:px-6 py-3 tabular-nums whitespace-nowrap">{{ $money($row['fines']) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                        <tfoot class="bg-slate-50 font-bold">
                            <tr>
                                <td class="px-4 sm:px-6 py-3">الإجمالي</td>
                                <td class="px-4 py-3 tabular-nums">{{ $kpi['violations'] }}</td>
                                <td class="px-4 py-3 tabular-nums">{{ $violationsByStatus['paid'] }}</td>
                                <td class="px-4 sm:px-6 py-3 tabular-nums whitespace-nowrap">{{ $money($kpi['fines_total']) }}</td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            @endif
        </x-card>

        {{-- حالة المخالفات والتحصيل --}}
        <x-card title="التحصيل" icon="check" class="lg:col-span-2">
            @php $pct = $kpi['fines_total'] ? round($kpi['fines_paid'] / $kpi['fines_total'] * 100) : 0; @endphp
            <div class="flex items-center gap-5">
                <div class="relative w-28 h-28 shrink-0 rounded-full transition hover:scale-105" style="background: conic-gradient(#10b981 {{ $pct * 3.6 }}deg, #f1f5f9 0)">
                    <div class="absolute inset-3 rounded-full bg-white flex flex-col items-center justify-center">
                        <span class="text-2xl font-bold tabular-nums">{{ $pct }}%</span>
                        <span class="text-[11px] text-slate-500">محصّل</span>
                    </div>
                </div>
                <dl class="flex-1 space-y-2 text-sm">
                    <div class="flex justify-between gap-2"><dt class="text-slate-500">مسدد</dt><dd class="font-bold text-emerald-600 tabular-nums">{{ $money($kpi['fines_paid']) }}</dd></div>
                    <div class="flex justify-between gap-2"><dt class="text-slate-500">غير مسدد</dt><dd class="font-bold text-red-600 tabular-nums">{{ $money($kpi['fines_due']) }}</dd></div>
                    <div class="flex justify-between gap-2"><dt class="text-slate-500">محجوزة حاليًا</dt><dd class="font-bold tabular-nums">{{ $kpi['impounded'] }}</dd></div>
                </dl>
            </div>
            <div class="mt-5 grid grid-cols-2 gap-2">
                @foreach ($violationsByStatus as $s => $n)
                    <div class="flex items-center gap-2 rounded-lg bg-slate-50 px-3 py-2 text-sm transition hover:bg-slate-100">
                        <span class="w-2.5 h-2.5 rounded-full {{ $vBar[$s] }}"></span>
                        <span class="flex-1 text-slate-600">{{ $L::VIOLATION_STATUSES[$s] }}</span>
                        <b class="tabular-nums">{{ $n }}</b>
                    </div>
                @endforeach
            </div>
        </x-card>
    </div>

    {{-- أداء الموظفين --}}
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
        <x-card title="أداء المدراء" subtitle="البلاغات التي استلموها خلال الفترة" icon="users" :padded="false">
            @php $mx = max(1, $admins->max('handled')); @endphp
            @foreach ($admins as $row)
                <div class="group flex items-center gap-3 px-4 sm:px-6 py-3 border-b border-slate-100 last:border-0 transition hover:bg-slate-50">
                    <span class="flex w-9 h-9 shrink-0 items-center justify-center rounded-full bg-amber-100 font-bold text-amber-700 transition group-hover:scale-110">{{ mb_substr($row['user']->name, 0, 1) }}</span>
                    <div class="flex-1 min-w-0">
                        <div class="flex justify-between text-sm">
                            <span class="font-semibold truncate">{{ $row['user']->name }}</span>
                            <span class="text-slate-500 whitespace-nowrap"><b class="text-slate-800">{{ $row['handled'] }}</b> بلاغ · {{ $row['forwarded'] }} محال</span>
                        </div>
                        <div class="mt-1.5 h-1.5 rounded-full bg-slate-100 overflow-hidden"><div class="h-full rounded-full bg-amber-400 transition-all duration-500" style="width: {{ $row['handled'] / $mx * 100 }}%"></div></div>
                    </div>
                </div>
            @endforeach
        </x-card>

        <x-card title="أداء الشرطة" subtitle="المخالفات والبلاغات المحالة خلال الفترة" icon="shield" :padded="false">
            @php $mx = max(1, $officers->max('violations')); @endphp
            @forelse ($officers as $row)
                <div class="group flex items-center gap-3 px-4 sm:px-6 py-3 border-b border-slate-100 last:border-0 transition hover:bg-slate-50">
                    <span class="flex w-9 h-9 shrink-0 items-center justify-center rounded-full bg-purple-100 font-bold text-purple-700 transition group-hover:scale-110">{{ mb_substr($row['user']->name, 0, 1) }}</span>
                    <div class="flex-1 min-w-0">
                        <div class="flex justify-between text-sm gap-2">
                            <span class="font-semibold truncate">{{ $row['user']->name }} <span class="text-xs font-normal text-slate-400">{{ $row['user']->policeOfficer?->station }}</span></span>
                            <span class="text-slate-500 whitespace-nowrap"><b class="text-slate-800">{{ $row['violations'] }}</b> مخالفة · {{ $row['reports'] }} بلاغ</span>
                        </div>
                        <div class="mt-1.5 h-1.5 rounded-full bg-slate-100 overflow-hidden"><div class="h-full rounded-full bg-purple-500 transition-all duration-500" style="width: {{ $row['violations'] / $mx * 100 }}%"></div></div>
                    </div>
                </div>
            @empty
                <x-empty-state icon="shield" title="لا يوجد شرطة في النظام" />
            @endforelse
        </x-card>
    </div>

    <p class="text-xs text-slate-400">حسابات جديدة في الفترة: {{ $kpi['new_users'] }}.</p>
</x-app-layout>
