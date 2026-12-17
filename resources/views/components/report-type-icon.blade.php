@props(['type', 'size' => 'w-11 h-11'])
@php [$icon, $cls] = \App\Support\Labels::REPORT_TYPE_STYLE[$type] ?? ['document', 'bg-slate-100 text-slate-600 ring-slate-200']; @endphp
<span {{ $attributes->merge(['class' => "flex $size shrink-0 items-center justify-center rounded-xl ring-1 ring-inset $cls transition duration-200"]) }}>
    <x-icon :name="$icon" />
</span>
