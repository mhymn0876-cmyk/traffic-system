<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">مرحبًا {{ Auth::user()->name }}</h2>
    </x-slot>

    <div class="py-8">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <x-stat-card label="كل بلاغاتي" :value="$stats['reports_total']" color="blue"
                    :href="Route::has('citizen.reports.index') ? route('citizen.reports.index') : null" />
                <x-stat-card label="بلاغات مفتوحة" :value="$stats['reports_open']" color="yellow" />
                <x-stat-card label="تنبيهات غير مقروءة" :value="$stats['unread']" color="red" />
            </div>

            @if ($driverInfo)
                {{-- يظهر للسائق فقط (مواطن ربط هويته) --}}
                <div class="grid grid-cols-1 sm:grid-cols-4 gap-4">
                    <x-stat-card label="انتهاء الرخصة"
                        :value="$driverInfo['license']?->expiry_date?->format('Y-m-d') ?? '—'"
                        :color="$driverInfo['license']?->isExpiringSoon() ? 'red' : 'green'" />
                    <x-stat-card label="مركباتي" :value="$driverInfo['vehicles']" color="blue" />
                    <x-stat-card label="مخالفات غير مسددة" :value="$driverInfo['unpaid']" color="yellow" />
                    <x-stat-card label="مخالفات انتهت مدتها" :value="$driverInfo['expired']" color="red" />
                </div>
            @else
                <div class="bg-blue-50 border border-blue-200 rounded-lg p-5 text-blue-900">
                    لو عندك رخصة قيادة، اربط هويتك باش تشوف رخصتك ومركباتك ومخالفاتك.
                    @if (Route::has('citizen.identity.create'))
                        <a href="{{ route('citizen.identity.create') }}" class="font-bold underline ms-2">اربط هويتك</a>
                    @endif
                </div>
            @endif

            <div class="bg-white shadow-sm rounded-lg p-6">
                <div class="flex justify-between items-center mb-4">
                    <h3 class="font-semibold text-gray-800">آخر بلاغاتي</h3>
                    @if (Route::has('citizen.reports.create'))
                        <a href="{{ route('citizen.reports.create') }}" class="text-sm bg-gray-800 text-white rounded-md px-4 py-2">بلاغ جديد</a>
                    @endif
                </div>
                @include('dashboards._reports-table', ['reports' => $latestReports, 'empty' => 'ما عندكش بلاغات لسه.'])
            </div>
        </div>
    </div>
</x-app-layout>
