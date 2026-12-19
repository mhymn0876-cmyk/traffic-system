<x-app-layout>
    <x-slot name="header">التنبيهات</x-slot>

    @php
        $icons = [
            'report_new' => ['inbox', 'bg-blue-50 text-blue-600'], 'report_forwarded' => ['send', 'bg-purple-50 text-purple-600'],
            'report_status_changed' => ['document', 'bg-amber-50 text-amber-600'], 'report_unhandled' => ['clock', 'bg-red-50 text-red-600'],
            'violation_created' => ['warning', 'bg-amber-50 text-amber-600'], 'violation_expired' => ['lock', 'bg-red-50 text-red-600'],
            'license_expiring' => ['id', 'bg-red-50 text-red-600'], 'document_expiring' => ['document', 'bg-amber-50 text-amber-600'],
            'vehicle_impounded' => ['lock', 'bg-red-50 text-red-600'], 'vehicle_released' => ['check', 'bg-emerald-50 text-emerald-600'],
            'violation_paid' => ['check', 'bg-emerald-50 text-emerald-600'], 'violation_cancelled' => ['x-circle', 'bg-slate-100 text-slate-600'],
            'identity_linked' => ['id', 'bg-blue-50 text-blue-600'],
        ];
    @endphp

    <div class="flex flex-wrap items-center justify-between gap-3">
        <div class="inline-flex rounded-xl bg-white p-1 ring-1 ring-slate-200 text-sm font-semibold">
            <a href="{{ route('notifications.index') }}" class="rounded-lg px-4 py-1.5 transition {{ $filter === 'all' ? 'bg-slate-900 text-white' : 'text-slate-500 hover:text-slate-800' }}">الكل</a>
            <a href="{{ route('notifications.index', ['filter' => 'unread']) }}" class="rounded-lg px-4 py-1.5 transition {{ $filter === 'unread' ? 'bg-slate-900 text-white' : 'text-slate-500 hover:text-slate-800' }}">
                غير المقروءة @if ($unread)<span class="ms-1 rounded-full bg-red-500 px-1.5 text-xs text-white">{{ $unread }}</span>@endif
            </a>
        </div>
        @if ($unread)
            <form method="POST" action="{{ route('notifications.read-all') }}">
                @csrf
                <x-secondary-button type="submit"><x-icon name="check" class="w-5 h-5" /> تعليم الكل كمقروء</x-secondary-button>
            </form>
        @endif
    </div>

    @if ($notifications->isEmpty())
        <x-card><x-empty-state icon="bell" :title="$filter === 'unread' ? 'لا توجد لديك تنبيهات جديدة' : 'لا توجد لديك تنبيهات'" text="ستصلك هنا أي تحديثات تخصك." /></x-card>
    @else
        <div class="bg-white rounded-2xl shadow-sm ring-1 ring-slate-200 divide-y divide-slate-100 overflow-hidden">
            @foreach ($notifications as $n)
                @php [$icon, $cls] = $icons[$n->type] ?? ['bell', 'bg-slate-100 text-slate-600']; @endphp
                <a href="{{ route('notifications.open', $n) }}"
                   class="group relative flex items-start gap-3 px-4 sm:px-6 py-4 transition hover:bg-slate-50 {{ $n->read_at ? '' : 'bg-amber-50/40' }}">
                    @unless ($n->read_at)
                        <span class="absolute inset-y-3 start-0 w-1 rounded-e bg-amber-400"></span>
                    @endunless
                    <span class="flex w-10 h-10 shrink-0 items-center justify-center rounded-xl {{ $cls }} transition group-hover:scale-110"><x-icon :name="$icon" class="w-5 h-5" /></span>
                    <span class="min-w-0 flex-1">
                        <span class="flex items-center justify-between gap-2">
                            <span class="text-sm {{ $n->read_at ? 'font-semibold text-slate-700' : 'font-bold text-slate-900' }}">{{ $n->title }}</span>
                            <span class="text-xs text-slate-400 whitespace-nowrap">{{ $n->created_at->diffForHumans() }}</span>
                        </span>
                        <span class="block text-sm text-slate-600 mt-0.5">{{ $n->message }}</span>
                    </span>
                </a>
            @endforeach
        </div>

        {{ $notifications->links('partials.pagination') }}
    @endif
</x-app-layout>
