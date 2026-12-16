<x-guest-layout>
    <h2 class="text-xl font-bold text-slate-800 mb-1">نسيت كلمة المرور؟</h2>
    <p class="text-sm text-slate-500 mb-6">اكتب بريدك الإلكتروني، ونبعتولك رابط تقدر تختار منه كلمة مرور جديدة.</p>

    <x-auth-session-status class="mb-4" :status="session('status')" />

    <form method="POST" action="{{ route('password.email') }}" class="space-y-4">
        @csrf
        <div>
            <x-input-label for="email" value="البريد الإلكتروني" />
            <x-text-input id="email" type="email" name="email" :value="old('email')" required autofocus dir="ltr" class="text-start" />
            <x-input-error :messages="$errors->get('email')" />
        </div>

        <x-primary-button class="w-full">إرسال رابط التعيين</x-primary-button>

        <p class="text-center text-sm">
            <a href="{{ route('login') }}" class="text-slate-600 underline">الرجوع لتسجيل الدخول</a>
        </p>
    </form>
</x-guest-layout>
