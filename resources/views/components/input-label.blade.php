@props(['value', 'required' => false])

<label {{ $attributes->merge(['class' => 'block text-sm font-semibold text-slate-700 mb-1']) }}>
    {{ $value ?? $slot }}
    @if ($required)<span class="text-red-500">*</span>@endif
</label>
