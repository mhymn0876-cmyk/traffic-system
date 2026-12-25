{{-- أقسام صفحة «السجلات» للشرطي: المخالفات والحجز والخزينة في مكان واحد --}}
@props(['current'])
@php
    $sections = [
        'violations'   => ['المخالفات', 'warning', 'police.violations.index'],
        'impoundments' => ['الحجز', 'lock', 'police.impoundments.index'],
        'treasury'     => ['الخزينة', 'cash', 'police.treasury.index'],
    ];
@endphp
<nav class="grid grid-cols-3 gap-1 rounded-2xl bg-slate-200/70 p-1" aria-label="أقسام السجلات">
    @foreach ($sections as $key => [$label, $icon, $route])
        <a href="{{ route($route) }}" @if ($current === $key) aria-current="page" @endif
           class="flex items-center justify-center gap-2 rounded-xl px-2 py-2.5 text-sm font-bold transition
                  {{ $current === $key ? 'bg-white text-slate-900 shadow-sm' : 'text-slate-600 hover:bg-white/60' }}">
            <x-icon :name="$icon" class="w-5 h-5" />
            <span class="truncate">{{ $label }}</span>
        </a>
    @endforeach
</nav>
