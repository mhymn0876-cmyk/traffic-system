{{-- بطاقة رقم تفاعلية
     <x-stat-card label="..." :value="5" color="blue" icon="inbox" :href="..." hint="..." :delay="100" /> --}}
@props(['label', 'value', 'color' => 'slate', 'href' => null, 'icon' => null, 'hint' => null, 'delay' => 0])

@php
    // أسماء الكلاسات كاملة (Tailwind ما يشوفش الكلاسات المركّبة من متغيرات)
    $c = [
        'slate' => ['icon' => 'from-slate-600 to-slate-800 shadow-slate-500/30', 'blob' => 'bg-slate-100', 'ring' => 'hover:ring-slate-300', 'text' => 'text-slate-600'],
        'blue'  => ['icon' => 'from-blue-500 to-blue-700 shadow-blue-500/30',    'blob' => 'bg-blue-100/70', 'ring' => 'hover:ring-blue-300', 'text' => 'text-blue-600'],
        'green' => ['icon' => 'from-emerald-500 to-emerald-700 shadow-emerald-500/30', 'blob' => 'bg-emerald-100/70', 'ring' => 'hover:ring-emerald-300', 'text' => 'text-emerald-600'],
        'amber' => ['icon' => 'from-amber-400 to-orange-500 shadow-amber-500/30', 'blob' => 'bg-amber-100/70', 'ring' => 'hover:ring-amber-300', 'text' => 'text-amber-600'],
        'red'   => ['icon' => 'from-rose-500 to-red-600 shadow-red-500/30',       'blob' => 'bg-red-100/70', 'ring' => 'hover:ring-red-300', 'text' => 'text-red-600'],
        'purple'=> ['icon' => 'from-violet-500 to-purple-700 shadow-purple-500/30', 'blob' => 'bg-purple-100/70', 'ring' => 'hover:ring-purple-300', 'text' => 'text-purple-600'],
    ][$color] ?? null;
    $c ??= ['icon' => 'from-slate-600 to-slate-800 shadow-slate-500/30', 'blob' => 'bg-slate-100', 'ring' => 'hover:ring-slate-300', 'text' => 'text-slate-600'];
    $tag = $href ? 'a' : 'div';
@endphp

<{{ $tag }} @if($href) href="{{ $href }}" @endif style="animation-delay: {{ (int) $delay }}ms"
    {{ $attributes->merge(['class' => 'group relative overflow-hidden flex items-center gap-3 sm:gap-4 rounded-2xl bg-white p-4 sm:p-5 ring-1 ring-slate-200 shadow-sm animate-fade-up transition duration-200 hover:-translate-y-1 hover:shadow-lg '.$c['ring']]) }}>
    <span aria-hidden="true" class="pointer-events-none absolute -top-10 -start-10 w-28 h-28 rounded-full {{ $c['blob'] }} transition-transform duration-500 ease-out group-hover:scale-[1.7]"></span>

    @if ($icon)
        <span class="relative hidden min-[400px]:flex w-11 h-11 sm:w-12 sm:h-12 shrink-0 items-center justify-center rounded-xl bg-gradient-to-br text-white shadow-lg {{ $c['icon'] }} transition duration-300 group-hover:scale-110 group-hover:-rotate-6">
            <x-icon :name="$icon" />
        </span>
    @endif

    <span class="relative min-w-0 flex-1">
        <span class="block text-xs sm:text-sm text-slate-500 leading-snug">{{ $label }}</span>
        <span class="block mt-0.5 text-xl sm:text-2xl font-bold text-slate-800 truncate tabular-nums">{{ $value }}</span>
        @if ($hint)
            <span class="block text-[11px] mt-0.5 {{ $c['text'] }}">{{ $hint }}</span>
        @endif
    </span>

    @if ($href)
        <x-icon name="chevron" class="relative w-5 h-5 text-slate-300 rotate-180 transition duration-200 group-hover:text-slate-500 group-hover:-translate-x-1" />
    @endif
</{{ $tag }}>
