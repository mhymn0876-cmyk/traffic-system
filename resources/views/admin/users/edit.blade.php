<x-app-layout>
    <x-slot name="header">
        <a href="{{ route('admin.users.index') }}" class="text-slate-400 hover:text-slate-600">المستخدمون</a>
        <span class="text-slate-300 mx-1">/</span>
        {{ $user->name }}
    </x-slot>

    @php
        $actions = [
            'user_registered' => 'سجّل حسابًا', 'user_created' => 'إنشاء الحساب', 'user_updated' => 'تعديل البيانات',
            'user_activated' => 'تفعيل الحساب', 'user_deactivated' => 'إيقاف الحساب', 'profile_updated' => 'تعديل الملف الشخصي',
            'password_changed' => 'غيّر كلمة المرور', 'login' => 'دخول', 'logout' => 'خروج',
        ];
    @endphp

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-4 items-start">
        <form method="POST" action="{{ route('admin.users.update', $user) }}" class="lg:col-span-2">
            @csrf
            @method('PUT')
            <div class="space-y-4">

            <x-card title="البيانات الأساسية">
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div class="sm:col-span-2">
                        <x-input-label for="name" value="الاسم الكامل" required />
                        <x-text-input id="name" name="name" :value="old('name', $user->name)" required />
                        <x-input-error :messages="$errors->get('name')" />
                    </div>
                    <div>
                        <x-input-label for="email" value="البريد الإلكتروني" required />
                        <x-text-input id="email" name="email" type="email" :value="old('email', $user->email)" required dir="ltr" class="text-start" />
                        <x-input-error :messages="$errors->get('email')" />
                    </div>
                    <div>
                        <x-input-label for="phone" value="رقم الهاتف" />
                        <x-text-input id="phone" name="phone" type="tel" :value="old('phone', $user->phone)" dir="ltr" class="text-start" />
                        <x-input-error :messages="$errors->get('phone')" />
                    </div>
                    @if ($user->isCitizen())
                        <div>
                            <x-input-label for="city" value="المدينة" />
                            <x-text-input id="city" name="city" :value="old('city', $user->citizen?->city)" />
                            <x-input-error :messages="$errors->get('city')" />
                        </div>
                    @endif
                </div>
            </x-card>

            @if ($user->isPolice())
                <x-card title="بيانات الشرطي">
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                        <div>
                            <x-input-label for="badge_number" value="الرقم العسكري" required />
                            <x-text-input id="badge_number" name="badge_number" :value="old('badge_number', $user->policeOfficer?->badge_number)" required dir="ltr" class="text-start" />
                            <x-input-error :messages="$errors->get('badge_number')" />
                        </div>
                        <div>
                            <x-input-label for="rank" value="الرتبة" required />
                            <x-select id="rank" name="rank" :options="config('traffic.police_ranks')" :selected="old('rank', $user->policeOfficer?->rank)" />
                            <x-input-error :messages="$errors->get('rank')" />
                        </div>
                        <div>
                            <x-input-label for="station" value="المركز" required />
                            <x-select id="station" name="station" :options="config('traffic.areas')" :selected="old('station', $user->policeOfficer?->station)" />
                            <x-input-error :messages="$errors->get('station')" />
                        </div>
                    </div>
                </x-card>
            @elseif ($user->isAdmin())
                <x-card title="بيانات المدير">
                    <div class="sm:w-1/2">
                        <x-input-label for="employee_number" value="الرقم الوظيفي" required />
                        <x-text-input id="employee_number" name="employee_number" :value="old('employee_number', $user->admin?->employee_number)" required dir="ltr" class="text-start" />
                        <x-input-error :messages="$errors->get('employee_number')" />
                    </div>
                </x-card>
            @endif

            <x-card title="إعادة تعيين كلمة المرور" subtitle="اتركها فارغة إذا لم ترغب في تغييرها.">
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <x-input-label for="password" value="كلمة مرور جديدة" />
                        <x-text-input id="password" name="password" type="password" autocomplete="new-password" dir="ltr" class="text-start" />
                        <x-input-error :messages="$errors->get('password')" />
                    </div>
                    <div>
                        <x-input-label for="password_confirmation" value="تأكيدها" />
                        <x-text-input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" dir="ltr" class="text-start" />
                    </div>
                </div>
            </x-card>

            <div class="flex flex-col-reverse sm:flex-row sm:justify-end gap-3">
                <a href="{{ route('admin.users.index') }}" class="inline-flex justify-center rounded-lg px-5 py-2.5 text-sm font-semibold text-slate-600 ring-1 ring-slate-300 bg-white hover:bg-slate-50">رجوع</a>
                <x-primary-button>حفظ التعديلات</x-primary-button>
            </div>
            </div>
        </form>

        <div class="space-y-4">
            <x-card title="حالة الحساب">
                <div class="flex items-center justify-between gap-3">
                    @if ($user->is_active)
                        <x-badge color="green">مفعّل</x-badge>
                    @else
                        <x-badge color="red">موقوف</x-badge>
                    @endif
                    @include('admin.users._toggle')
                </div>
                @if ($user->is(Auth::user()))
                    <p class="mt-3 text-xs text-slate-500">هذا حسابك، ولا يمكنك إيقافه.</p>
                @endif
                <dl class="mt-4 space-y-2 text-sm">
                    <div class="flex justify-between"><dt class="text-slate-500">النوع</dt><dd class="font-semibold">{{ \App\Support\Navigation::typeLabel($user) }}</dd></div>
                    @if ($user->citizen?->driver)
                        <div class="flex justify-between"><dt class="text-slate-500">الرقم الوطني</dt><dd class="font-semibold" dir="ltr">{{ $user->citizen->driver->national_id }}</dd></div>
                    @endif
                    <div class="flex justify-between"><dt class="text-slate-500">تاريخ التسجيل</dt><dd class="font-semibold">{{ $user->created_at?->format('Y-m-d') }}</dd></div>
                </dl>
            </x-card>

            <x-card title="آخر الإجراءات على الحساب">
                @forelse ($logs as $log)
                    <div class="flex items-start justify-between gap-3 py-2 text-sm {{ $loop->first ? '' : 'border-t border-slate-100' }}">
                        <div>
                            <div class="font-semibold">{{ $actions[$log->action] ?? $log->action }}</div>
                            <div class="text-xs text-slate-500">بواسطة {{ $log->user?->name ?? 'النظام' }}</div>
                        </div>
                        <span class="text-xs text-slate-400 whitespace-nowrap">{{ $log->created_at?->diffForHumans() }}</span>
                    </div>
                @empty
                    <p class="text-sm text-slate-500">لا توجد إجراءات مسجلة.</p>
                @endforelse
            </x-card>
        </div>
    </div>
</x-app-layout>
