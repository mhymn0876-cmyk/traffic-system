{{-- الشريط السفلي للجوال: 4 مميزات أساسية + زر «المزيد» يفتح كل المميزات --}}
@php $primary = array_slice(array_values(array_filter($nav, fn ($i) => $i['primary'])), 0, 4); @endphp

<div x-data="{ more: false }" @keydown.escape.window="more = false" class="md:hidden print:hidden">
    <nav class="fixed inset-x-0 bottom-0 z-40 bg-white border-t border-slate-200 shadow-[0_-4px_12px_rgba(0,0,0,0.04)] pb-[env(safe-area-inset-bottom)]" aria-label="القائمة السفلية">
        <div class="grid grid-cols-5">
            @foreach ($primary as $item)
                @php $cls = 'relative flex flex-col items-center justify-center gap-0.5 min-h-[60px] px-1 text-[11px] font-medium transition active:scale-90'; @endphp
                @if ($item['available'])
                    <a href="{{ $item['url'] }}" @if ($item['active']) aria-current="page" @endif
                       class="{{ $cls }} {{ $item['active'] ? 'text-slate-900' : 'text-slate-500' }}">
                        @if ($item['active'])
                            <span class="absolute top-0 inset-x-4 h-0.5 rounded-b bg-amber-500" aria-hidden="true"></span>
                        @endif
                        <span class="relative">
                            <x-icon :name="$item['icon']" class="w-6 h-6 {{ $item['active'] ? 'text-amber-500' : '' }}" />
                            @if ($item['icon'] === 'bell' && $unread)
                                <span class="absolute -top-1 -end-2 min-w-[1rem] h-4 px-1 rounded-full bg-red-500 text-white text-[9px] font-bold flex items-center justify-center">{{ $unread > 9 ? '9+' : $unread }}</span>
                            @endif
                        </span>
                        <span class="truncate max-w-full">{{ $item['short'] }}</span>
                    </a>
                @else
                    <span class="{{ $cls }} text-slate-300" title="قريبًا">
                        <x-icon :name="$item['icon']" class="w-6 h-6" />
                        <span class="truncate max-w-full">{{ $item['label'] }}</span>
                    </span>
                @endif
            @endforeach

            <button type="button" @click="more = true" :aria-expanded="more"
                    class="flex flex-col items-center justify-center gap-0.5 min-h-[60px] text-[11px] font-medium text-slate-500 transition active:scale-90">
                <x-icon name="more" class="w-6 h-6" />
                <span>المزيد</span>
            </button>
        </div>
    </nav>

    {{-- لوحة «المزيد» --}}
    <div x-show="more" x-cloak x-transition.opacity @click="more = false" class="fixed inset-0 z-50 bg-slate-900/50"></div>

    <div x-show="more" x-cloak
         x-transition:enter="transition ease-out duration-200" x-transition:enter-start="translate-y-full" x-transition:enter-end="translate-y-0"
         x-transition:leave="transition ease-in duration-150" x-transition:leave-start="translate-y-0" x-transition:leave-end="translate-y-full"
         class="fixed inset-x-0 bottom-0 z-50 max-h-[85vh] overflow-y-auto rounded-t-2xl bg-white p-4 pb-[calc(1rem+env(safe-area-inset-bottom))]"
         role="dialog" aria-modal="true" aria-label="كل المميزات">
        <div class="mx-auto mb-4 h-1.5 w-12 rounded-full bg-slate-200"></div>

        <div class="flex items-center justify-between mb-4">
            <div class="flex items-center gap-3 min-w-0">
                <span class="w-10 h-10 rounded-full bg-slate-800 text-white flex items-center justify-center font-bold shrink-0">{{ mb_substr(Auth::user()->name, 0, 1) }}</span>
                <span class="min-w-0 leading-tight">
                    <span class="block font-semibold truncate">{{ Auth::user()->name }}</span>
                    <span class="block text-xs text-slate-500">{{ \App\Support\Navigation::typeLabel(Auth::user()) }}</span>
                </span>
            </div>
            <button type="button" @click="more = false" class="p-2 rounded-full text-slate-500 hover:bg-slate-100" aria-label="إغلاق">
                <x-icon name="close" />
            </button>
        </div>

        <div class="grid grid-cols-3 sm:grid-cols-4 gap-3">
            @foreach ($nav as $item)
                @php $tile = 'relative flex flex-col items-center justify-center gap-2 rounded-xl border p-3 min-h-[88px] text-center text-xs font-medium transition active:scale-95'; @endphp
                @if ($item['available'])
                    <a href="{{ $item['url'] }}" class="{{ $tile }} {{ $item['active'] ? 'border-amber-400 bg-amber-50 text-slate-900' : 'border-slate-200 text-slate-700 hover:bg-slate-50' }}">
                        <x-icon :name="$item['icon']" class="w-7 h-7" />
                        <span class="leading-tight">{{ $item['label'] }}</span>
                    </a>
                @else
                    <span class="{{ $tile }} border-dashed border-slate-200 text-slate-300">
                        <x-icon :name="$item['icon']" class="w-7 h-7" />
                        <span class="leading-tight">{{ $item['label'] }}</span>
                        <span class="absolute top-1.5 start-1.5 text-[9px] rounded bg-slate-100 text-slate-400 px-1">قريبًا</span>
                    </span>
                @endif
            @endforeach
        </div>

        <form method="POST" action="{{ route('logout') }}" class="mt-4">
            @csrf
            <button type="submit" class="w-full flex items-center justify-center gap-2 rounded-xl border border-red-200 py-3 text-sm font-semibold text-red-600 hover:bg-red-50">
                <x-icon name="logout" class="w-5 h-5 rtl:-scale-x-100" />
                تسجيل الخروج
            </button>
        </form>
    </div>
</div>
