<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            لوحة الشرطي
            <span class="text-sm text-gray-500 font-normal ms-2">
                رقم الشارة {{ $officer->badge_number }} · {{ $officer->station }}
            </span>
        </h2>
    </x-slot>

    <div class="py-8">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">

            <div class="grid grid-cols-1 sm:grid-cols-4 gap-4">
                <x-stat-card label="بلاغات محوّلة لي" :value="$stats['forwarded']" color="yellow"
                    :href="Route::has('police.reports.index') ? route('police.reports.index') : null" />
                <x-stat-card label="مخالفات حررتها اليوم" :value="$stats['violations_today']" color="blue" />
                <x-stat-card label="مخالفات غير مسددة" :value="$stats['unpaid']" color="red"
                    :href="Route::has('police.violations.index') ? route('police.violations.index') : null" />
                <x-stat-card label="تنبيهات غير مقروءة" :value="$stats['unread']" color="gray" />
            </div>

            <div class="bg-white shadow-sm rounded-lg p-6">
                <div class="flex justify-between items-center mb-4">
                    <h3 class="font-semibold text-gray-800">بلاغات تنتظر قرارك</h3>
                    @if (Route::has('police.violations.create'))
                        <a href="{{ route('police.violations.create') }}" class="text-sm bg-gray-800 text-white rounded-md px-4 py-2">تحرير مخالفة</a>
                    @endif
                </div>
                @include('dashboards._reports-table', ['reports' => $latestReports, 'empty' => 'ما فيش بلاغات محوّلة لك حاليًا.'])
            </div>
        </div>
    </div>
</x-app-layout>
