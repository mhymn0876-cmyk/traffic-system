<x-card title="البيانات الشخصية" subtitle="عدّل اسمك وبريدك الإلكتروني ورقم هاتفك.">
    <form method="post" action="{{ route('profile.update') }}" class="space-y-4">
        @csrf
        @method('patch')

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div class="sm:col-span-2">
                <x-input-label for="name" value="الاسم الكامل" required />
                <x-text-input id="name" name="name" type="text" :value="old('name', $user->name)" required autocomplete="name" />
                <x-input-error :messages="$errors->get('name')" />
            </div>

            <div>
                <x-input-label for="email" value="البريد الإلكتروني" required />
                <x-text-input id="email" name="email" type="email" :value="old('email', $user->email)" required autocomplete="username" dir="ltr" class="text-start" />
                <x-input-error :messages="$errors->get('email')" />
            </div>

            <div>
                <x-input-label for="phone" value="رقم الهاتف" :required="$user->isCitizen()" />
                <x-text-input id="phone" name="phone" type="tel" :value="old('phone', $user->phone)" placeholder="091xxxxxxx" autocomplete="tel" dir="ltr" class="text-start" />
                <x-input-error :messages="$errors->get('phone')" />
            </div>

            @if ($user->isCitizen())
                <div>
                    <x-input-label for="city" value="المدينة" />
                    <x-text-input id="city" name="city" type="text" :value="old('city', $user->citizen?->city)" />
                    <x-input-error :messages="$errors->get('city')" />
                </div>
            @endif
        </div>

        <div class="flex justify-end">
            <x-primary-button class="w-full sm:w-auto">حفظ</x-primary-button>
        </div>
    </form>
</x-card>
