<x-card title="تغيير كلمة المرور" subtitle="استخدم كلمة مرور طويلة وما تستعملهاش في مواقع ثانية.">
    @if (session('status') === 'password-updated')
        <x-alert type="success" class="mb-4">تم تغيير كلمة المرور.</x-alert>
    @endif

    <form method="post" action="{{ route('password.update') }}" class="space-y-4">
        @csrf
        @method('put')

        <div>
            <x-input-label for="update_password_current_password" value="كلمة المرور الحالية" />
            <x-text-input id="update_password_current_password" name="current_password" type="password" autocomplete="current-password" dir="ltr" class="text-start" />
            <x-input-error :messages="$errors->updatePassword->get('current_password')" />
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
                <x-input-label for="update_password_password" value="كلمة المرور الجديدة" />
                <x-text-input id="update_password_password" name="password" type="password" autocomplete="new-password" dir="ltr" class="text-start" />
                <x-input-error :messages="$errors->updatePassword->get('password')" />
            </div>
            <div>
                <x-input-label for="update_password_password_confirmation" value="تأكيد كلمة المرور" />
                <x-text-input id="update_password_password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" dir="ltr" class="text-start" />
                <x-input-error :messages="$errors->updatePassword->get('password_confirmation')" />
            </div>
        </div>

        <div class="flex justify-end">
            <x-primary-button class="w-full sm:w-auto">تغيير كلمة المرور</x-primary-button>
        </div>
    </form>
</x-card>
