@props(['label', 'value', 'color' => 'gray', 'href' => null])

@php
    $colors = [
        'gray'   => 'border-gray-300',
        'blue'   => 'border-blue-500',
        'green'  => 'border-green-500',
        'yellow' => 'border-yellow-500',
        'red'    => 'border-red-500',
    ];
    $tag = $href ? 'a' : 'div';
@endphp

<{{ $tag }} @if($href) href="{{ $href }}" @endif
    class="block bg-white shadow-sm rounded-lg p-5 border-s-4 {{ $colors[$color] ?? $colors['gray'] }} {{ $href ? 'hover:shadow-md transition' : '' }}">
    <div class="text-sm text-gray-500">{{ $label }}</div>
    <div class="mt-1 text-3xl font-bold text-gray-800">{{ $value }}</div>
</{{ $tag }}>
