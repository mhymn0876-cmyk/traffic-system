<!DOCTYPE html>
<html lang="ar" dir="rtl">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ config('app.name', 'نظام البلاغات والمخالفات المرورية') }}</title>

        <!-- خط عربي -->
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=cairo:400,500,600,700&display=swap" rel="stylesheet" />

        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="font-sans antialiased">
        <div class="min-h-screen bg-gray-100">
            @include('layouts.navigation')

            @isset($header)
                <header class="bg-white shadow">
                    <div class="max-w-7xl mx-auto py-6 px-4 sm:px-6 lg:px-8">
                        {{ $header }}
                    </div>
                </header>
            @endisset

            <!-- رسائل النجاح والخطأ (تستخدمها كل الصفحات) -->
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 mt-6 space-y-3">
                @if (session('success'))
                    <div class="rounded-md bg-green-50 border border-green-200 p-4 text-green-800">{{ session('success') }}</div>
                @endif
                @if (session('error'))
                    <div class="rounded-md bg-red-50 border border-red-200 p-4 text-red-800">{{ session('error') }}</div>
                @endif
            </div>

            <main>
                {{ $slot }}
            </main>
        </div>
    </body>
</html>
