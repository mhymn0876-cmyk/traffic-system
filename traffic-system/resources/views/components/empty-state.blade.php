@props(['icon' => 'inbox', 'title', 'text' => null])

<div {{ $attributes->merge(['class' => 'py-10 px-4 text-center']) }}>
    <span class="mx-auto flex w-16 h-16 items-center justify-center rounded-2xl bg-slate-100 text-slate-400 mb-3">
        <x-icon :name="$icon" class="w-8 h-8" />
    </span>
    <p class="font-semibold text-slate-700">{{ $title }}</p>
    @if ($text)<p class="mt-1 text-sm text-slate-500">{{ $text }}</p>@endif
    {{ $slot }}
</div>
