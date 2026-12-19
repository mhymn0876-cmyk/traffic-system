<x-guest-layout>
    <h2 class="text-xl font-bold text-slate-800 mb-1">تسجيل الدخول</h2>
    <p class="text-sm text-slate-500 mb-6">سجّل الدخول باستخدام بريدك الإلكتروني وكلمة المرور.</p>

    <x-auth-session-status class="mb-4" :status="session('status')" />

    <form method="POST" action="{{ route('login') }}" class="space-y-4">
        @csrf

        <div>
            <x-input-label for="email" value="البريد الإلكتروني" />
            <x-text-input id="email" type="email" name="email" :value="old('email')" required autofocus autocomplete="username" dir="ltr" class="text-start" />
            <x-input-error :messages="$errors->get('email')" />
        </div>

        <div>
            <x-input-label for="password" value="كلمة المرور" />
            <x-text-input id="password" type="password" name="password" required autocomplete="current-password" dir="ltr" class="text-start" />
            <x-input-error :messages="$errors->get('password')" />
        </div>

        <div class="flex items-center justify-between gap-3">
            <label for="remember_me" class="inline-flex items-center gap-2">
                <input id="remember_me" type="checkbox" class="rounded border-slate-300 text-slate-900 focus:ring-slate-800" name="remember">
                <span class="text-sm text-slate-600">تذكّرني</span>
            </label>
            @if (Route::has('password.request'))
                <a class="text-sm text-slate-600 underline hover:text-slate-900" href="{{ route('password.request') }}">نسيت كلمة المرور؟</a>
            @endif
        </div>

        <x-primary-button class="w-full">دخول</x-primary-button>

        <p class="text-center text-sm text-slate-600">
            ليس لديك حساب؟
            <a href="{{ route('register') }}" class="font-semibold text-slate-900 underline">إنشاء حساب</a>
        </p>
    </form>
</x-guest-layout>
