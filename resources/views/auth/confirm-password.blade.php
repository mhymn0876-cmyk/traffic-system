<x-guest-layout>
    <h2 class="text-xl font-bold text-slate-800 mb-1">تأكيد كلمة المرور</h2>
    <p class="text-sm text-slate-500 mb-6">هذه منطقة محمية. أكّد كلمة المرور للمتابعة.</p>

    <form method="POST" action="{{ route('password.confirm') }}" class="space-y-4">
        @csrf
        <div>
            <x-input-label for="password" value="كلمة المرور" />
            <x-text-input id="password" type="password" name="password" required autocomplete="current-password" dir="ltr" class="text-start" />
            <x-input-error :messages="$errors->get('password')" />
        </div>
        <x-primary-button class="w-full">تأكيد</x-primary-button>
    </form>
</x-guest-layout>
