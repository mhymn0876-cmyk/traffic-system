{{-- الشريط الجانبي
     تابلت (md): ضيّق، أيقونات وتحتها الاسم
     كمبيوتر (lg وفوق): عريض، أيقونة والاسم جنبها --}}
<aside class="print:hidden hidden md:flex md:flex-col md:w-24 lg:w-64 shrink-0 bg-slate-900 text-slate-300 sticky top-0 h-screen">
    <a href="{{ route('dashboard') }}" class="h-16 shrink-0 flex items-center justify-center lg:justify-start gap-3 px-4 border-b border-white/10">
        <x-application-logo class="w-9 h-9 shrink-0 transition duration-300 hover:scale-110 hover:-rotate-6" />
        <span class="hidden lg:block leading-tight">
            <span class="block text-white font-bold">نظام المرور</span>
            <span class="block text-xs text-slate-400">البلاغات والمخالفات</span>
        </span>
    </a>

    <nav class="flex-1 overflow-y-auto py-4 px-2 lg:px-3 space-y-1" aria-label="القائمة الرئيسية">
        @foreach ($nav as $item)
            @php
                $base = 'group relative flex flex-col lg:flex-row items-center gap-1 lg:gap-3 rounded-xl px-1 lg:px-3 py-2.5 text-[11px] lg:text-sm font-medium transition duration-200';
            @endphp

            @if ($item['available'])
                <a href="{{ $item['url'] }}"
                   @if ($item['active']) aria-current="page" @endif
                   class="{{ $base }} {{ $item['active'] ? 'bg-white/10 text-white shadow-inner' : 'hover:bg-white/5 hover:text-white lg:hover:-translate-x-1' }}">
                    @if ($item['active'])
                        <span class="absolute inset-y-2 start-0 w-1 rounded-e bg-amber-400" aria-hidden="true"></span>
                    @endif
                    <x-icon :name="$item['icon']" class="w-6 h-6 transition duration-200 group-hover:scale-110 {{ $item['active'] ? 'text-amber-400' : 'group-hover:text-amber-300' }}" />
                    <span class="text-center lg:text-start leading-tight">{{ $item['label'] }}</span>
                    @if ($item['icon'] === 'bell' && $unread)
                        <span class="absolute top-1 end-3 lg:static lg:ms-auto min-w-[1.25rem] h-5 px-1.5 rounded-full bg-red-500 text-white text-[10px] font-bold flex items-center justify-center">{{ $unread }}</span>
                    @endif
                </a>
            @else
                <span class="{{ $base }} opacity-40 cursor-not-allowed" title="قريبًا">
                    <x-icon :name="$item['icon']" class="w-6 h-6" />
                    <span class="text-center lg:text-start leading-tight">{{ $item['label'] }}</span>
                    <span class="hidden lg:inline ms-auto text-[10px] rounded bg-white/10 px-1.5 py-0.5">قريبًا</span>
                </span>
            @endif
        @endforeach
    </nav>

    <div class="shrink-0 border-t border-white/10 p-2 lg:p-3 space-y-2">
        <div class="flex flex-col lg:flex-row items-center gap-2 lg:gap-3 px-1 lg:px-2">
            <span class="w-9 h-9 rounded-full bg-gradient-to-br from-amber-300 to-amber-500 text-slate-900 flex items-center justify-center font-bold shrink-0">{{ mb_substr(Auth::user()->name, 0, 1) }}</span>
            <span class="hidden lg:block min-w-0 leading-tight">
                <span class="block text-sm text-white font-semibold truncate">{{ Auth::user()->name }}</span>
                <span class="block text-xs text-slate-400">{{ \App\Support\Navigation::typeLabel(Auth::user()) }}</span>
            </span>
        </div>
        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit" class="w-full flex flex-col lg:flex-row items-center gap-1 lg:gap-3 rounded-lg px-1 lg:px-3 py-2.5 text-[11px] lg:text-sm font-medium text-slate-300 hover:bg-red-500/10 hover:text-red-300 transition">
                <x-icon name="logout" class="w-6 h-6 rtl:-scale-x-100" />
                <span>تسجيل الخروج</span>
            </button>
        </form>
    </div>
</aside>
