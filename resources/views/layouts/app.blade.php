@php
    $user  = Auth::user();
    $nav   = \App\Support\Navigation::items($user);
    $unread = $user->userNotifications()->unread()->count();
@endphp
<!DOCTYPE html>
<html lang="ar" dir="rtl">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <meta name="theme-color" content="#0f172a">

        <title>{{ isset($title) ? $title.' | ' : '' }}{{ config('app.name') }}</title>

        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=cairo:400,500,600,700&display=optional" rel="stylesheet" />

        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="font-sans antialiased bg-slate-100 text-slate-800 print:bg-white">
        <div class="min-h-screen md:flex">

            {{-- الشريط الجانبي: من التابلت وفوق --}}
            @include('layouts.sidebar', ['nav' => $nav, 'unread' => $unread])

            <div class="flex-1 min-w-0 flex flex-col">
                {{-- الشريط العلوي --}}
                <header class="print:hidden sticky top-0 z-30 bg-white/95 backdrop-blur border-b border-slate-200">
                    <div class="h-16 px-4 sm:px-6 lg:px-8 flex items-center justify-between gap-3">
                        <div class="flex items-center gap-3 min-w-0">
                            <a href="{{ route('dashboard') }}" class="md:hidden shrink-0" aria-label="الرئيسية">
                                <x-application-logo class="w-8 h-8" />
                            </a>
                            <div class="min-w-0 truncate text-base sm:text-lg font-bold text-slate-800">
                                {{ $header ?? config('app.name') }}
                            </div>
                        </div>

                        <div class="flex items-center gap-1 sm:gap-2 shrink-0">
                            @if (Route::has('notifications.index'))
                                <a href="{{ route('notifications.index') }}" class="group relative p-2 rounded-full text-slate-500 hover:bg-slate-100 hover:text-slate-800 transition" aria-label="التنبيهات">
                                    <x-icon name="bell" class="w-6 h-6 transition " />
                                    @if ($unread)
                                        <span class="absolute top-1 end-1 min-w-[1.1rem] h-[1.1rem] px-1 rounded-full bg-red-500 text-white text-[10px] font-bold flex items-center justify-center ring-2 ring-white">{{ $unread > 9 ? '9+' : $unread }}</span>
                                    @endif
                                </a>
                            @endif
                            <a href="{{ route('profile.edit') }}" class="group flex items-center gap-2 rounded-full p-1 sm:pe-3 hover:bg-slate-100 transition" aria-label="الملف الشخصي">
                                <span class="w-8 h-8 rounded-full bg-gradient-to-br from-slate-700 to-slate-900 text-white flex items-center justify-center text-sm font-bold transition">{{ mb_substr($user->name, 0, 1) }}</span>
                                <span class="hidden sm:block text-sm leading-tight text-start">
                                    <span class="block font-semibold text-slate-700 max-w-[10rem] truncate">{{ $user->name }}</span>
                                    <span class="block text-xs text-slate-400">{{ \App\Support\Navigation::typeLabel($user) }}</span>
                                </span>
                            </a>
                        </div>
                    </div>
                </header>

                {{-- المحتوى: مسافة تحت على الجوال عشان الشريط السفلي ما يغطيش --}}
                <main class="flex-1 px-4 sm:px-6 lg:px-8 py-6 pb-28 md:pb-10 print:p-0">
                    <div class="max-w-7xl mx-auto space-y-4">
                        {{ $slot }}
                    </div>
                </main>
            </div>
        </div>

        {{-- رسائل النجاح والخطأ: تطفو فوق الصفحة وما تدفعش المحتوى لتحت، وتختفي وحدها بعد 6 ثواني --}}
        @foreach (['success', 'error'] as $kind)
            @if (session($kind))
                <div x-data="{ show: true }" x-init="setTimeout(() => show = false, {{ session('receipt') ? 15000 : 6000 }})" x-show="show"
                     x-transition.opacity.duration.200ms
                     class="toast fixed inset-x-3 top-3 z-[60] mx-auto max-w-lg md:top-5 print:hidden" role="status" aria-live="polite">
                    <div class="flex items-start gap-3 rounded-xl border p-4 text-sm shadow-lg {{ $kind === 'success' ? 'bg-green-50 border-green-200 text-green-800' : 'bg-red-50 border-red-200 text-red-800' }}">
                        <x-icon :name="$kind === 'success' ? 'check' : 'warning'" class="w-5 h-5 shrink-0 mt-0.5" />
                        <div class="flex-1">
                            <p>{{ session($kind) }}</p>
                            @if ($kind === 'success' && session('receipt') && Route::has('police.violations.receipt'))
                                <a href="{{ route('police.violations.receipt', session('receipt')) }}" target="_blank" class="mt-1 inline-block font-bold underline">طباعة الإيصال</a>
                            @endif
                        </div>
                        <button type="button" @click="show = false" class="shrink-0 rounded p-0.5 opacity-60 hover:opacity-100" aria-label="إغلاق">&times;</button>
                    </div>
                </div>
            @endif
        @endforeach

        {{-- حفظ مكان التمرير: لما ينتقل المستخدم بين تبويبات نفس الصفحة أو يضغط زر يرجّعه لنفس الصفحة، يرجع لنفس المكان بدل ما تقفز الصفحة للأعلى --}}
        <script>
            (function () {
                try {
                    var key = 'scroll:' + location.pathname, saved = sessionStorage.getItem(key);
                    if (saved !== null && performance.getEntriesByType('navigation')[0]?.type !== 'back_forward') {
                        window.scrollTo(0, parseInt(saved, 10) || 0);
                    }
                    sessionStorage.removeItem(key);
                    window.addEventListener('pagehide', function () { sessionStorage.setItem(key, String(window.scrollY)); });
                    // رابط لصفحة ثانية (مش نفس المسار) يبدأ من الأعلى
                    document.addEventListener('click', function (e) {
                        var a = e.target.closest('a[href]');
                        if (a && a.origin === location.origin && a.pathname !== location.pathname) {
                            sessionStorage.setItem('scroll:' + a.pathname, '0');
                        }
                    });
                } catch (e) {}
            })();
        </script>

        {{-- الشريط السفلي: على الجوال فقط --}}
        @include('layouts.bottom-nav', ['nav' => $nav, 'unread' => $unread])
    </body>
</html>
