<x-app-layout>
    <x-slot name="header">لوحة الشرطي</x-slot>

    <x-hero tone="indigo" :title="$officer->rank.' '.Auth::user()->name" :subtitle="'مركز '.$officer->station.' · الرقم العسكري '.$officer->badge_number">
        <x-slot name="actions">
            {{-- بحث سريع باللوحة يفتح تحرير المخالفة مباشرة --}}
            <form method="GET" action="{{ route('police.vehicles.index') }}" class="flex w-full sm:w-auto gap-2">
                <input name="plate" dir="ltr" placeholder="رقم اللوحة" required
                       class="w-full sm:w-40 rounded-xl border-0 bg-white/95 py-2.5 text-center font-mono font-bold tracking-wider text-slate-900 focus:ring-4 focus:ring-amber-400/50">
                <button class="inline-flex items-center gap-2 whitespace-nowrap rounded-xl bg-amber-400 px-4 py-2.5 text-sm font-bold text-slate-900 shadow hover:bg-amber-300 active:scale-[.98] transition">
                    <x-icon name="search" class="w-5 h-5" /> استعلام
                </button>
            </form>
        </x-slot>
    </x-hero>

    <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4">
        <x-stat-card label="بلاغات تنتظر قراري" :value="$stats['forwarded']" color="purple" icon="inbox" :delay="0" :href="route('police.reports.index')" />
        <x-stat-card label="مخالفات حررتها اليوم" :value="$stats['violations_today']" color="blue" icon="pencil" :delay="60" :href="route('police.violations.index', ['mine' => 1, 'tab' => 'all'])" />
        <x-stat-card label="مخالفات غير مسددة" :value="$stats['unpaid']" color="amber" icon="clock" :delay="120" :href="route('police.violations.index')" />
        <x-stat-card label="مطلوبة للحجز" :value="$stats['required']" color="red" icon="lock" :delay="180" :href="route('police.impoundments.index')" />
    </div>

    <div class="grid grid-cols-1 xl:grid-cols-2 gap-4">
        <x-card title="بلاغات تنتظر قراري" icon="inbox" :padded="false">
            <x-slot name="actions"><a href="{{ route('police.reports.index') }}" class="text-sm font-semibold text-slate-600 hover:text-slate-900">عرض الكل</a></x-slot>
            @forelse ($latestReports as $report)
                <a href="{{ route('police.reports.show', $report) }}" class="group flex items-center gap-3 px-4 sm:px-6 py-3.5 border-b border-slate-100 last:border-0 hover:bg-slate-50 transition">
                    <x-report-type-icon :type="$report->type" class="group-hover:scale-105" />
                    <span class="min-w-0 flex-1">
                        <span class="block font-semibold truncate">{{ \App\Support\Labels::reportType($report->type) }} · {{ $report->area }}</span>
                        <span class="block text-xs text-slate-500 truncate">{{ $report->location }}</span>
                    </span>
                    <span class="text-xs text-slate-400 whitespace-nowrap">{{ $report->updated_at->diffForHumans(null, true) }}</span>
                    <x-icon name="chevron" class="w-5 h-5 rotate-180 text-slate-300 transition group-hover:text-slate-600 group-hover:-translate-x-1" />
                </a>
            @empty
                <x-empty-state icon="check" title="لا توجد بلاغات بانتظارك" />
            @endforelse
        </x-card>

        <x-card title="مطلوبة للحجز" icon="lock" :padded="false">
            <x-slot name="actions"><a href="{{ route('police.impoundments.index') }}" class="text-sm font-semibold text-slate-600 hover:text-slate-900">صفحة الحجز</a></x-slot>
            @forelse ($required as $vh)
                <a href="{{ route('police.vehicles.index', ['plate' => $vh->plate_number]) }}" class="group flex items-center gap-3 px-4 sm:px-6 py-3.5 border-b border-slate-100 last:border-0 hover:bg-red-50/50 transition">
                    <x-plate :number="$vh->plate_number" size="sm" class="group-hover:border-red-500" />
                    <span class="min-w-0 flex-1 text-sm truncate">{{ $vh->make }} {{ $vh->model }}</span>
                    <x-badge color="red">{{ $vh->expired_count }} مخالفة منتهية</x-badge>
                </a>
            @empty
                <x-empty-state icon="check" title="لا توجد مركبات مطلوبة للحجز" />
            @endforelse
        </x-card>
    </div>

    <x-card title="آخر المخالفات التي حررتها" icon="pencil" :padded="false">
        @forelse ($myRecent as $v)
            <a href="{{ route('police.violations.show', $v) }}" class="group flex flex-wrap items-center gap-3 px-4 sm:px-6 py-3 border-b border-slate-100 last:border-0 hover:bg-slate-50 transition">
                <x-plate :number="$v->vehicle?->plate_number" size="sm" />
                <span class="flex-1 min-w-0 text-sm font-semibold truncate">{{ $v->type?->name }}</span>
                <span class="text-xs text-slate-400">{{ $v->created_at->diffForHumans() }}</span>
                <x-violation-status :status="$v->status" />
            </a>
        @empty
            <x-empty-state icon="pencil" title="لم تحرر أي مخالفة بعد">
                <a href="{{ route('police.vehicles.index') }}" class="mt-3 inline-flex rounded-lg bg-slate-900 px-4 py-2 text-sm font-semibold text-white hover:bg-slate-700">حرّر أول مخالفة</a>
            </x-empty-state>
        @endforelse
    </x-card>
</x-app-layout>
