@props(['type' => 'success'])
@php
    $styles = [
        'success' => 'bg-green-50 border-green-200 text-green-800',
        'error'   => 'bg-red-50 border-red-200 text-red-800',
        'info'    => 'bg-blue-50 border-blue-200 text-blue-900',
        'warning' => 'bg-amber-50 border-amber-200 text-amber-900',
    ];
@endphp
<div {{ $attributes->merge(['class' => 'rounded-lg border p-4 text-sm '.($styles[$type] ?? $styles['info'])]) }} role="alert">
    {{ $slot }}
</div>
