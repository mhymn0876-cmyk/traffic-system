<x-app-layout>
    <x-slot name="header">لوحة الشرطي</x-slot>

    <x-hero tone="indigo" :title="$officer->rank.' '.Auth::user()->name" :subtitle="'مركز '.$officer->station.' · الرقم العسكري '.$officer->badge_number">
        <x-slot name="actions">
            @if (Route::has('police.violations.create'))
                <a href="{{ route('police.violations.create') }}" class="inline-flex items-center gap-2 rounded-xl bg-white px-4 py-2.5 text-sm font-bold text-indigo-900 shadow hover:bg-amber-50 active:scale-[.98] transition">
                    <x-icon name="pencil" class="w-5 h-5" /> تحرير مخالفة
                </a>
            @endif
            <a href="{{ route('police.search') }}" class="inline-flex items-center gap-2 rounded-xl bg-white/10 px-4 py-2.5 text-sm font-bold text-white ring-1 ring-white/20 hover:bg-white/20 active:scale-[.98] transition">
                <x-icon name="search" class="w-5 h-5" /> بحث
            </a>
        </x-slot>
    </x-hero>

    <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4">
        <x-stat-card label="بلاغات محوّلة لي" :value="$stats['forwarded']" color="amber" icon="inbox" :delay="0"
            :href="Route::has('police.reports.index') ? route('police.reports.index') : null" />
        <x-stat-card label="مخالفات حررتها اليوم" :value="$stats['violations_today']" color="blue" icon="pencil" :delay="60" />
        <x-stat-card label="مخالفات غير مسددة" :value="$stats['unpaid']" color="red" icon="warning" :delay="120"
            :href="Route::has('police.violations.index') ? route('police.violations.index') : null" />
        <x-stat-card label="تنبيهات غير مقروءة" :value="$stats['unread']" color="slate" icon="bell" :delay="180" :href="route('notifications.index')" />
    </div>

    <x-card title="بلاغات تنتظر قرارك" :subtitle="$officer->rank.' · '.$officer->station">
        @if (Route::has('police.violations.create'))
            <x-slot name="actions">
                <a href="{{ route('police.violations.create') }}" class="inline-flex items-center gap-1.5 rounded-lg bg-slate-900 px-4 py-2 text-sm font-semibold text-white hover:bg-slate-700">
                    <x-icon name="pencil" class="w-5 h-5" /> تحرير مخالفة
                </a>
            </x-slot>
        @endif
        @include('dashboards._reports-table', ['reports' => $latestReports, 'empty' => 'ما فيش بلاغات محوّلة لك حاليًا.'])
    </x-card>
</x-app-layout>
