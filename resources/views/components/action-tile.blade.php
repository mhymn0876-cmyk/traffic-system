{{-- بطاقة إجراء سريع ملونة --}}
@props(['href', 'icon', 'title', 'desc' => null, 'color' => 'blue'])

@php
    $c = [
        'blue'   => 'bg-blue-50 text-blue-600 group-hover:bg-blue-600',
        'amber'  => 'bg-amber-50 text-amber-600 group-hover:bg-amber-500',
        'green'  => 'bg-emerald-50 text-emerald-600 group-hover:bg-emerald-600',
        'purple' => 'bg-purple-50 text-purple-600 group-hover:bg-purple-600',
        'red'    => 'bg-red-50 text-red-600 group-hover:bg-red-600',
        'slate'  => 'bg-slate-100 text-slate-700 group-hover:bg-slate-800',
    ][$color] ?? 'bg-slate-100 text-slate-700 group-hover:bg-slate-800';
@endphp

<a href="{{ $href }}" {{ $attributes->merge(['class' => 'group flex items-center gap-3 rounded-xl bg-white p-3 ring-1 ring-slate-200 transition duration-200 hover:ring-slate-300 hover:shadow-md active:scale-[.98]']) }}>
    <span class="flex w-11 h-11 shrink-0 items-center justify-center rounded-xl transition duration-200 group-hover:text-white {{ $c }}">
        <x-icon :name="$icon" />
    </span>
    <span class="min-w-0 flex-1">
        <span class="block text-sm font-bold text-slate-800">{{ $title }}</span>
        @if ($desc)<span class="block text-xs text-slate-500 truncate">{{ $desc }}</span>@endif
    </span>
    <x-icon name="chevron" class="w-5 h-5 text-slate-300 rotate-180 transition group-hover:text-slate-600 group-hover:-translate-x-1" />
</a>
