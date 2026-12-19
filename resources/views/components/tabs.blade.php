{{-- تبويبات بعدّاد. :tabs = [key => [label, icon]] --}}
@props(['tabs', 'current', 'counts' => [], 'route', 'params' => [], 'alert' => null])
<nav class="flex gap-2 overflow-x-auto pb-1 -mx-1 px-1" aria-label="تبويبات">
    @foreach ($tabs as $key => [$label, $icon])
        @php $active = (string) $current === (string) $key; $n = $counts[$key] ?? null; @endphp
        <a href="{{ route($route, array_merge($params, ['tab' => $key])) }}" @if ($active) aria-current="page" @endif
           class="group inline-flex items-center gap-2 whitespace-nowrap rounded-xl px-4 py-2 text-sm font-semibold ring-1 ring-inset transition active:scale-95
                  {{ $active ? 'bg-slate-900 text-white ring-slate-900 shadow' : 'bg-white text-slate-600 ring-slate-200 hover:ring-slate-300 hover:bg-slate-50' }}">
            <x-icon :name="$icon" class="w-4 h-4 transition group-hover:scale-110" />
            {{ $label }}
            @if ($n !== null)
                <span class="rounded-full px-2 py-0.5 text-xs {{ $alert === $key && $n ? ($active ? 'bg-red-500' : 'bg-red-100 text-red-700') : ($active ? 'bg-white/20' : 'bg-slate-100') }}">{{ $n }}</span>
            @endif
        </a>
    @endforeach
</nav>
