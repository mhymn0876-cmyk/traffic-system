<x-app-layout>
    <x-slot name="header">مرحبًا {{ Auth::user()->name }}</x-slot>

    <div class="grid grid-cols-2 lg:grid-cols-3 gap-3 sm:gap-4">
        <x-stat-card label="كل بلاغاتي" :value="$stats['reports_total']" color="blue" icon="document"
            :href="Route::has('citizen.reports.index') ? route('citizen.reports.index') : null" />
        <x-stat-card label="بلاغات مفتوحة" :value="$stats['reports_open']" color="amber" icon="inbox" />
        <x-stat-card label="تنبيهات غير مقروءة" :value="$stats['unread']" color="red" icon="bell" class="col-span-2 lg:col-span-1" />
    </div>

    @if ($driverInfo)
        {{-- يظهر للسائق فقط (مواطن ربط هويته) --}}
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4">
            <x-stat-card label="انتهاء الرخصة" icon="id"
                :value="$driverInfo['license']?->expiry_date?->format('Y-m-d') ?? '—'"
                :color="$driverInfo['license']?->isExpiringSoon() ? 'red' : 'green'" />
            <x-stat-card label="مركباتي" :value="$driverInfo['vehicles']" color="blue" icon="truck"
                :href="Route::has('driver.vehicles.index') ? route('driver.vehicles.index') : null" />
            <x-stat-card label="مخالفات غير مسددة" :value="$driverInfo['unpaid']" color="amber" icon="warning"
                :href="Route::has('driver.violations.index') ? route('driver.violations.index') : null" />
            <x-stat-card label="مخالفات انتهت مدتها" :value="$driverInfo['expired']" color="red" icon="lock" />
        </div>
    @else
        <div class="flex flex-col sm:flex-row sm:items-center gap-3 rounded-xl bg-blue-50 ring-1 ring-blue-200 p-4 sm:p-5 text-blue-900">
            <x-icon name="id" class="w-8 h-8 text-blue-500" />
            <p class="flex-1 text-sm leading-relaxed">لو عندك رخصة قيادة، اربط هويتك باش تشوف رخصتك ومركباتك ومخالفاتك.</p>
            @if (Route::has('citizen.identity.create'))
                <a href="{{ route('citizen.identity.create') }}" class="inline-flex justify-center rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-500">اربط هويتك</a>
            @endif
        </div>
    @endif

    <x-card title="آخر بلاغاتي">
        @if (Route::has('citizen.reports.create'))
            <x-slot name="actions">
                <a href="{{ route('citizen.reports.create') }}" class="inline-flex items-center gap-1.5 rounded-lg bg-slate-900 px-4 py-2 text-sm font-semibold text-white hover:bg-slate-700">
                    <x-icon name="plus" class="w-5 h-5" /> بلاغ جديد
                </a>
            </x-slot>
        @endif
        @include('dashboards._reports-table', ['reports' => $latestReports, 'empty' => 'ما عندكش بلاغات لسه.'])
    </x-card>
</x-app-layout>
