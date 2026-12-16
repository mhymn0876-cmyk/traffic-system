<x-guest-layout>
    <h2 class="text-xl font-bold text-slate-800 mb-6">تعيين كلمة مرور جديدة</h2>

    <form method="POST" action="{{ route('password.store') }}" class="space-y-4">
        @csrf
        <input type="hidden" name="token" value="{{ $request->route('token') }}">

        <div>
            <x-input-label for="email" value="البريد الإلكتروني" />
            <x-text-input id="email" type="email" name="email" :value="old('email', $request->email)" required autofocus autocomplete="username" dir="ltr" class="text-start" />
            <x-input-error :messages="$errors->get('email')" />
        </div>

        <div>
            <x-input-label for="password" value="كلمة المرور الجديدة" />
            <x-text-input id="password" type="password" name="password" required autocomplete="new-password" dir="ltr" class="text-start" />
            <x-input-error :messages="$errors->get('password')" />
        </div>

        <div>
            <x-input-label for="password_confirmation" value="تأكيد كلمة المرور" />
            <x-text-input id="password_confirmation" type="password" name="password_confirmation" required autocomplete="new-password" dir="ltr" class="text-start" />
            <x-input-error :messages="$errors->get('password_confirmation')" />
        </div>

        <x-primary-button class="w-full">حفظ كلمة المرور</x-primary-button>
    </form>
</x-guest-layout>
