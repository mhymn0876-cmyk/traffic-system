@props(['label', 'value', 'color' => 'slate', 'href' => null, 'icon' => null])

@php
    $colors = [
        'slate'  => ['bg-slate-100 text-slate-600'],
        'blue'   => ['bg-blue-100 text-blue-600'],
        'green'  => ['bg-green-100 text-green-600'],
        'amber'  => ['bg-amber-100 text-amber-600'],
        'red'    => ['bg-red-100 text-red-600'],
    ];
    $iconCls = ($colors[$color] ?? $colors['slate'])[0];
    $tag = $href ? 'a' : 'div';
@endphp

<{{ $tag }} @if($href) href="{{ $href }}" @endif
    {{ $attributes->merge(['class' => 'flex items-center gap-3 sm:gap-4 bg-white rounded-xl shadow-sm ring-1 ring-slate-200 p-4 sm:p-5 '.($href ? 'hover:ring-slate-300 hover:shadow transition' : '')]) }}>
    @if ($icon)
        <span class="hidden min-[400px]:flex w-11 h-11 sm:w-12 sm:h-12 rounded-xl items-center justify-center shrink-0 {{ $iconCls }}">
            <x-icon :name="$icon" />
        </span>
    @endif
    <span class="min-w-0">
        <span class="block text-xs sm:text-sm text-slate-500 leading-snug">{{ $label }}</span>
        <span class="block mt-0.5 text-xl sm:text-2xl font-bold text-slate-800 truncate">{{ $value }}</span>
    </span>
</{{ $tag }}>
