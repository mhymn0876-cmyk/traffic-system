<x-app-layout>
    <x-slot name="header">إنشاء حساب جديد</x-slot>

    <form method="POST" action="{{ route('admin.users.store') }}" x-data="{ type: @js(old('type', $type)) }" class="max-w-3xl">
        @csrf
        <div class="space-y-4">

        {{-- نوع الحساب --}}
        <x-card title="نوع الحساب" subtitle="يسجّل المواطنون حساباتهم بأنفسهم من صفحة التسجيل.">
            <div class="grid grid-cols-2 gap-3">
                @foreach (['police' => ['شرطي مرور', 'يستقبل البلاغات المحالة ويحرر المخالفات'], 'admin' => ['مدير نظام', 'يستلم البلاغات ويدير الحسابات']] as $key => [$label, $desc])
                    <label class="relative flex cursor-pointer flex-col gap-1 rounded-xl p-4 ring-1 transition"
                           :class="type === '{{ $key }}' ? 'ring-2 ring-slate-900 bg-slate-50' : 'ring-slate-200 hover:bg-slate-50'">
                        <input type="radio" name="type" value="{{ $key }}" x-model="type" class="sr-only">
                        <span class="font-bold">{{ $label }}</span>
                        <span class="text-xs text-slate-500 leading-relaxed">{{ $desc }}</span>
                    </label>
                @endforeach
            </div>
            <x-input-error :messages="$errors->get('type')" />
        </x-card>

        <x-card title="البيانات الأساسية">
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div class="sm:col-span-2">
                    <x-input-label for="name" value="الاسم الكامل" required />
                    <x-text-input id="name" name="name" :value="old('name')" required />
                    <x-input-error :messages="$errors->get('name')" />
                </div>
                <div>
                    <x-input-label for="email" value="البريد الإلكتروني" required />
                    <x-text-input id="email" name="email" type="email" :value="old('email')" required dir="ltr" class="text-start" />
                    <x-input-error :messages="$errors->get('email')" />
                </div>
                <div>
                    <x-input-label for="phone" value="رقم الهاتف" />
                    <x-text-input id="phone" name="phone" type="tel" :value="old('phone')" placeholder="091xxxxxxx" dir="ltr" class="text-start" />
                    <x-input-error :messages="$errors->get('phone')" />
                </div>
                <div>
                    <x-input-label for="password" value="كلمة المرور الأولى" required />
                    <x-text-input id="password" name="password" type="password" required autocomplete="new-password" dir="ltr" class="text-start" />
                    <x-input-error :messages="$errors->get('password')" />
                </div>
                <div>
                    <x-input-label for="password_confirmation" value="تأكيد كلمة المرور" required />
                    <x-text-input id="password_confirmation" name="password_confirmation" type="password" required autocomplete="new-password" dir="ltr" class="text-start" />
                </div>
            </div>
        </x-card>

        {{-- بيانات الشرطي --}}
        <x-card title="بيانات الشرطي" x-show="type === 'police'" x-cloak>
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div>
                    <x-input-label for="badge_number" value="الرقم العسكري" required />
                    <x-text-input id="badge_number" name="badge_number" :value="old('badge_number')" placeholder="P-1003" dir="ltr" class="text-start" />
                    <x-input-error :messages="$errors->get('badge_number')" />
                </div>
                <div>
                    <x-input-label for="rank" value="الرتبة" required />
                    <x-select id="rank" name="rank" :options="config('traffic.police_ranks')" :selected="old('rank')" placeholder="اختر الرتبة" />
                    <x-input-error :messages="$errors->get('rank')" />
                </div>
                <div>
                    <x-input-label for="station" value="المركز" required />
                    <x-select id="station" name="station" :options="config('traffic.areas')" :selected="old('station')" placeholder="اختر المركز" />
                    <x-input-error :messages="$errors->get('station')" />
                </div>
            </div>
        </x-card>

        {{-- بيانات المدير --}}
        <x-card title="بيانات المدير" x-show="type === 'admin'" x-cloak>
            <div class="sm:w-1/2">
                <x-input-label for="employee_number" value="الرقم الوظيفي" required />
                <x-text-input id="employee_number" name="employee_number" :value="old('employee_number')" placeholder="A-003" dir="ltr" class="text-start" />
                <x-input-error :messages="$errors->get('employee_number')" />
            </div>
        </x-card>

        <div class="flex flex-col-reverse sm:flex-row sm:justify-end gap-3">
            <a href="{{ route('admin.users.index') }}" class="inline-flex justify-center rounded-lg px-5 py-2.5 text-sm font-semibold text-slate-600 ring-1 ring-slate-300 bg-white hover:bg-slate-50">إلغاء</a>
            <x-primary-button>إنشاء الحساب</x-primary-button>
        </div>
        </div>
    </form>
</x-app-layout>
