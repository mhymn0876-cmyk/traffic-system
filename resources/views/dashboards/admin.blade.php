<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">لوحة مدير النظام</h2>
    </x-slot>

    <div class="py-8">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">

            <div class="grid grid-cols-1 sm:grid-cols-4 gap-4">
                <x-stat-card label="بلاغات جديدة ما استلمهاش حد" :value="$stats['unhandled']" color="red"
                    :href="Route::has('admin.reports.index') ? route('admin.reports.index') : null" />
                <x-stat-card label="بلاغات عندي قيد المراجعة" :value="$stats['mine']" color="yellow" />
                <x-stat-card label="عدد المستخدمين" :value="$stats['users']" color="blue"
                    :href="Route::has('admin.users.index') ? route('admin.users.index') : null" />
                <x-stat-card label="مركبات محجوزة حاليًا" :value="$stats['impounded']" color="gray" />
            </div>

            <div class="bg-white shadow-sm rounded-lg p-6">
                <h3 class="font-semibold text-gray-800 mb-4">أقدم البلاغات اللي تنتظر الاستلام</h3>
                @include('dashboards._reports-table', ['reports' => $latestUnhandled, 'empty' => 'ما فيش بلاغات جديدة.'])
            </div>
        </div>
    </div>
</x-app-layout>
