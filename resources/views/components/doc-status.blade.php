{{-- حالة ورقة من أوراق المركبة بلونها --}}
@props(['status'])
@php
    [$label, $color] = [
        'valid'   => ['سارية', 'green'],
        'soon'    => ['تنتهي قريبًا', 'amber'],
        'expired' => ['منتهية', 'red'],
        'unknown' => ['غير مسجلة', 'slate'],
    ][$status] ?? ['—', 'slate'];
@endphp
<x-badge :color="$color" {{ $attributes }}>
    @if ($status === 'expired')<span class="me-1 w-1.5 h-1.5 rounded-full bg-current animate-pulse-soft"></span>@endif
    {{ $label }}
</x-badge>
