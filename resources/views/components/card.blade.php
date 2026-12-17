{{-- بطاقة بعنوان اختياري. :hover="true" يخليها ترتفع شوية لما الماوس يمر عليها --}}
@props(['title' => null, 'subtitle' => null, 'icon' => null, 'hover' => false, 'padded' => true])

<section {{ $attributes->merge(['class' => 'bg-white rounded-2xl shadow-sm ring-1 ring-slate-200 animate-fade-up '.($hover ? 'transition duration-200 hover:shadow-md hover:ring-slate-300' : '')]) }}>
    @if ($title || isset($actions))
        <div class="flex flex-wrap items-center justify-between gap-3 px-4 sm:px-6 py-4 border-b border-slate-100">
            <div class="flex items-center gap-3 min-w-0">
                @if ($icon)
                    <span class="flex w-9 h-9 shrink-0 items-center justify-center rounded-lg bg-slate-100 text-slate-600"><x-icon :name="$icon" class="w-5 h-5" /></span>
                @endif
                <div class="min-w-0">
                    @if ($title)<h3 class="font-bold text-slate-800">{{ $title }}</h3>@endif
                    @if ($subtitle)<p class="text-sm text-slate-500 mt-0.5">{{ $subtitle }}</p>@endif
                </div>
            </div>
            {{ $actions ?? '' }}
        </div>
    @endif
    <div class="{{ $padded ? 'p-4 sm:p-6' : '' }}">
        {{ $slot }}
    </div>
</section>
