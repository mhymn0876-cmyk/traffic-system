{{-- أطراف البلاغ --}}
            <x-card title="الأطراف" icon="users">
    <ul class="space-y-3 text-sm">
        @foreach ([
            ['المبلّغ', $report->reporter?->user, $report->reporter?->user?->phone, 'blue'],
            ['المدير المسؤول', $report->handler?->user, null, 'amber'],
            ['الشرطي', $report->officer?->user, $report->officer ? $report->officer->rank.' · '.$report->officer->station : null, 'purple'],
        ] as [$role, $person, $extra, $color])
            <li class="flex items-center gap-3 rounded-lg p-2 -m-2 transition hover:bg-slate-50">
                <span class="flex w-9 h-9 shrink-0 items-center justify-center rounded-full font-bold
                    {{ ['blue' => 'bg-blue-100 text-blue-700', 'amber' => 'bg-amber-100 text-amber-700', 'purple' => 'bg-purple-100 text-purple-700'][$color] }}">
                    {{ $person ? mb_substr($person->name, 0, 1) : '—' }}
                </span>
                <span class="min-w-0">
                    <span class="block text-xs text-slate-500">{{ $role }}</span>
                    <span class="block font-semibold truncate">{{ $person?->name ?? 'لا يوجد بعد' }}</span>
                    @if ($extra)<span class="block text-xs text-slate-400" dir="auto">{{ $extra }}</span>@endif
                </span>
            </li>
        @endforeach
    </ul>
</x-card>
