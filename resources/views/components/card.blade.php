{{-- بطاقة بعنوان اختياري --}}
@props(['title' => null, 'subtitle' => null])

<section {{ $attributes->merge(['class' => 'bg-white rounded-xl shadow-sm ring-1 ring-slate-200']) }}>
    @if ($title || isset($actions))
        <div class="flex flex-wrap items-center justify-between gap-3 px-4 sm:px-6 py-4 border-b border-slate-100">
            <div>
                @if ($title)<h3 class="font-bold text-slate-800">{{ $title }}</h3>@endif
                @if ($subtitle)<p class="text-sm text-slate-500 mt-0.5">{{ $subtitle }}</p>@endif
            </div>
            {{ $actions ?? '' }}
        </div>
    @endif
    <div class="p-4 sm:p-6">
        {{ $slot }}
    </div>
</section>
