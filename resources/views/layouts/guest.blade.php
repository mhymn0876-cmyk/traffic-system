<!DOCTYPE html>
<html lang="ar" dir="rtl">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <meta name="theme-color" content="#0f172a">

        <title>{{ config('app.name') }}</title>

        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=cairo:400,500,600,700&display=optional" rel="stylesheet" />

        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="font-sans antialiased text-slate-800 bg-slate-100">
        <div class="min-h-screen lg:grid lg:grid-cols-2">
            {{-- لوحة تعريفية: على الكمبيوتر فقط --}}
            <div class="hidden lg:flex flex-col justify-between bg-slate-900 text-white p-12">
                <div class="flex items-center gap-3">
                    <x-application-logo class="w-12 h-12" />
                    <span class="text-xl font-bold">نظام المرور</span>
                </div>
                <div class="max-w-md">
                    <h1 class="text-3xl font-bold leading-snug">نظام البلاغات والمخالفات المرورية</h1>
                    <p class="mt-4 text-slate-300 leading-relaxed">
                        بلّغ عن الحوادث والأعطال في الطريق وتابع بلاغك، واطّلع على رخصتك ومركباتك ومخالفاتك من مكان واحد.
                    </p>
                </div>
                <div class="flex gap-2" aria-hidden="true">
                    <span class="h-1.5 w-10 rounded-full bg-red-500"></span>
                    <span class="h-1.5 w-10 rounded-full bg-amber-400"></span>
                    <span class="h-1.5 w-10 rounded-full bg-green-500"></span>
                </div>
            </div>

            {{-- النموذج --}}
            <div class="flex flex-col items-center justify-center px-4 py-10 sm:px-6">
                <a href="/" class="lg:hidden flex flex-col items-center gap-2 mb-6">
                    <x-application-logo class="w-14 h-14" />
                    <span class="text-lg font-bold text-slate-700 text-center">نظام البلاغات والمخالفات المرورية</span>
                </a>

                <div class="w-full max-w-md bg-white shadow-sm ring-1 ring-slate-200 rounded-2xl px-5 py-6 sm:px-8 sm:py-8">
                    {{ $slot }}
                </div>
            </div>
        </div>
    </body>
</html>
