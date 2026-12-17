{{-- شارة حالة البلاغ بلونها --}}
@props(['status'])
<x-badge :color="\App\Support\Labels::REPORT_STATUS_COLORS[$status] ?? 'slate'" {{ $attributes }}>
    @if (in_array($status, ['new']))<span class="me-1 w-1.5 h-1.5 rounded-full bg-current animate-pulse-soft"></span>@endif
    {{ \App\Support\Labels::reportStatus($status) }}
</x-badge>
