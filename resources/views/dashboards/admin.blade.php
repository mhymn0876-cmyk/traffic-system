<x-app-layout>
    <x-slot name="header">لوحة مدير النظام</x-slot>

    <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4">
        <x-stat-card label="بلاغات تنتظر الاستلام" :value="$stats['unhandled']" color="red" icon="inbox"
            :href="Route::has('admin.reports.index') ? route('admin.reports.index') : null" />
        <x-stat-card label="بلاغات عندي قيد المراجعة" :value="$stats['mine']" color="amber" icon="document" />
        <x-stat-card label="عدد المستخدمين" :value="$stats['users']" color="blue" icon="users"
            :href="route('admin.users.index')" />
        <x-stat-card label="مركبات محجوزة حاليًا" :value="$stats['impounded']" color="slate" icon="lock" />
    </div>

    <div class="grid grid-cols-1 xl:grid-cols-3 gap-4">
        <x-card title="أقدم البلاغات اللي تنتظر الاستلام" class="xl:col-span-2">
            @include('dashboards._reports-table', ['reports' => $latestUnhandled, 'empty' => 'ما فيش بلاغات جديدة.'])
        </x-card>

        <x-card title="إجراءات سريعة">
            <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-1 gap-3">
                <a href="{{ route('admin.users.create', ['type' => 'police']) }}" class="flex items-center gap-3 rounded-lg ring-1 ring-slate-200 p-3 hover:bg-slate-50">
                    <x-icon name="user-plus" class="text-blue-600" />
                    <span class="text-sm font-semibold">إضافة حساب شرطي</span>
                </a>
                <a href="{{ route('admin.users.create', ['type' => 'admin']) }}" class="flex items-center gap-3 rounded-lg ring-1 ring-slate-200 p-3 hover:bg-slate-50">
                    <x-icon name="user-plus" class="text-amber-600" />
                    <span class="text-sm font-semibold">إضافة حساب مدير</span>
                </a>
            </div>
        </x-card>
    </div>
</x-app-layout>
