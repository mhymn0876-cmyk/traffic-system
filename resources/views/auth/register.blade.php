<x-guest-layout>
    <h2 class="text-xl font-bold text-slate-800 mb-1">إنشاء حساب مواطن</h2>
    <p class="text-sm text-slate-500 mb-6">بعد التسجيل تقدر ترسل بلاغات، وتربط هويتك باش تشوف رخصتك ومخالفاتك.</p>

    <form method="POST" action="{{ route('register') }}" class="space-y-4">
        @csrf

        <div>
            <x-input-label for="name" value="الاسم الكامل" required />
            <x-text-input id="name" type="text" name="name" :value="old('name')" required autofocus autocomplete="name" />
            <x-input-error :messages="$errors->get('name')" />
        </div>

        <div>
            <x-input-label for="email" value="البريد الإلكتروني" required />
            <x-text-input id="email" type="email" name="email" :value="old('email')" required autocomplete="username" dir="ltr" class="text-start" />
            <x-input-error :messages="$errors->get('email')" />
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
                <x-input-label for="phone" value="رقم الهاتف" required />
                <x-text-input id="phone" type="tel" name="phone" :value="old('phone')" required autocomplete="tel" placeholder="091xxxxxxx" dir="ltr" class="text-start" />
                <x-input-error :messages="$errors->get('phone')" />
            </div>
            <div>
                <x-input-label for="city" value="المدينة" />
                <x-text-input id="city" type="text" name="city" :value="old('city')" autocomplete="address-level2" />
                <x-input-error :messages="$errors->get('city')" />
            </div>
        </div>

        <div>
            <x-input-label for="password" value="كلمة المرور" required />
            <x-text-input id="password" type="password" name="password" required autocomplete="new-password" dir="ltr" class="text-start" />
            <p class="mt-1 text-xs text-slate-500">8 أحرف على الأقل.</p>
            <x-input-error :messages="$errors->get('password')" />
        </div>

        <div>
            <x-input-label for="password_confirmation" value="تأكيد كلمة المرور" required />
            <x-text-input id="password_confirmation" type="password" name="password_confirmation" required autocomplete="new-password" dir="ltr" class="text-start" />
            <x-input-error :messages="$errors->get('password_confirmation')" />
        </div>

        <x-primary-button class="w-full">إنشاء الحساب</x-primary-button>

        <p class="text-center text-sm text-slate-600">
            عندك حساب؟
            <a href="{{ route('login') }}" class="font-semibold text-slate-900 underline">تسجيل الدخول</a>
        </p>
    </form>
</x-guest-layout>
