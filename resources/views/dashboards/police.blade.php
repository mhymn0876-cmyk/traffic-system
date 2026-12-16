<x-app-layout>
    <x-slot name="header">
        لوحة الشرطي
        <span class="hidden sm:inline text-sm text-slate-400 font-normal ms-2">{{ $officer->badge_number }} · {{ $officer->station }}</span>
    </x-slot>

    <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4">
        <x-stat-card label="بلاغات محوّلة لي" :value="$stats['forwarded']" color="amber" icon="inbox"
            :href="Route::has('police.reports.index') ? route('police.reports.index') : null" />
        <x-stat-card label="مخالفات حررتها اليوم" :value="$stats['violations_today']" color="blue" icon="pencil" />
        <x-stat-card label="مخالفات غير مسددة" :value="$stats['unpaid']" color="red" icon="warning"
            :href="Route::has('police.violations.index') ? route('police.violations.index') : null" />
        <x-stat-card label="تنبيهات غير مقروءة" :value="$stats['unread']" color="slate" icon="bell" />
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
