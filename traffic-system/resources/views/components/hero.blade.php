{{-- بطاقة ترحيب ملونة أعلى اللوحات --}}
@props(['title', 'subtitle' => null, 'tone' => 'slate'])

@php
    $bg = [
        'slate'  => 'from-slate-900 via-slate-800 to-slate-700',
        'blue'   => 'from-blue-900 via-blue-800 to-sky-700',
        'indigo' => 'from-indigo-950 via-indigo-900 to-violet-800',
    ][$tone] ?? 'from-slate-900 via-slate-800 to-slate-700';
@endphp

<section {{ $attributes->merge(['class' => "relative overflow-hidden rounded-2xl bg-gradient-to-l $bg text-white p-5 sm:p-7 shadow-lg animate-fade-up"]) }}>
    {{-- زخرفة: خطوط طريق وإشارة مرور --}}
    <div aria-hidden="true" class="pointer-events-none absolute inset-0">
        <div class="absolute -bottom-16 -end-10 w-64 h-64 rounded-full bg-white/5"></div>
        <div class="absolute -top-20 end-40 w-48 h-48 rounded-full bg-amber-400/10 blur-2xl"></div>
        <div class="absolute bottom-0 inset-x-0 h-1.5 flex gap-3 opacity-30">
            @for ($i = 0; $i < 24; $i++)<span class="h-full w-10 bg-amber-300 rounded-full"></span>@endfor
        </div>
        <div class="hidden sm:flex absolute top-5 end-6 flex-col gap-1.5 rounded-xl bg-black/30 p-2 ring-1 ring-white/10">
            <span class="w-3 h-3 rounded-full bg-red-500 shadow-[0_0_10px] shadow-red-500"></span>
            <span class="w-3 h-3 rounded-full bg-amber-400/40"></span>
            <span class="w-3 h-3 rounded-full bg-green-500/40"></span>
        </div>
    </div>

    <div class="relative flex flex-col lg:flex-row lg:items-end lg:justify-between gap-4">
        <div class="max-w-2xl sm:pe-16">
            <h1 class="text-xl sm:text-2xl font-bold">{{ $title }}</h1>
            @if ($subtitle)
                <p class="mt-1.5 text-sm sm:text-base text-white/70 leading-relaxed">{{ $subtitle }}</p>
            @endif
        </div>
        @isset($actions)
            <div class="flex flex-wrap gap-2 lg:me-14">{{ $actions }}</div>
        @endisset
    </div>
</section>
