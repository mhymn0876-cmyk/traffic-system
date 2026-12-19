@props(['status'])
<x-badge :color="\App\Support\Labels::VIOLATION_STATUS_COLORS[$status] ?? 'slate'" {{ $attributes }}>
    @if ($status === 'expired')<span class="me-1 w-1.5 h-1.5 rounded-full bg-current animate-pulse-soft"></span>@endif
    {{ \App\Support\Labels::VIOLATION_STATUSES[$status] ?? $status }}
</x-badge>
