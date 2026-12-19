{{-- لوحة مركبة بشكل لوحة حقيقية --}}
@props(['number', 'size' => 'md'])
@php $s = $size === 'lg' ? 'text-2xl px-4 py-1.5' : ($size === 'sm' ? 'text-xs px-2 py-0.5' : 'text-sm px-3 py-1'); @endphp
<span dir="ltr" {{ $attributes->merge(['class' => 'inline-flex items-stretch overflow-hidden rounded-lg border-2 border-slate-800 bg-white font-mono font-bold tracking-widest text-slate-900 shadow-sm transition']) }}>
    <span class="flex items-center bg-blue-700 px-1 text-[9px] font-sans tracking-normal text-white">LY</span>
    <span class="{{ $s }}">{{ $number }}</span>
</span>
