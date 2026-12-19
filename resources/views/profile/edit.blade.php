<x-app-layout>
    <x-slot name="header">الملف الشخصي</x-slot>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-4 items-start">
        {{-- بيانات ما تتعدّلش من هنا --}}
        <x-card title="معلومات الحساب" class="lg:order-last">
            <div class="flex items-center gap-3 mb-5">
                <span class="w-14 h-14 rounded-full bg-slate-900 text-white flex items-center justify-center text-xl font-bold">{{ mb_substr($user->name, 0, 1) }}</span>
                <div>
                    <div class="font-bold">{{ $user->name }}</div>
                    <x-badge color="blue">{{ \App\Support\Navigation::typeLabel($user) }}</x-badge>
                </div>
            </div>

            <dl class="space-y-3 text-sm">
                @if ($user->isCitizen())
                    <div class="flex justify-between gap-3">
                        <dt class="text-slate-500">الرقم الوطني</dt>
                        <dd class="font-semibold" dir="ltr">{{ $user->citizen?->driver?->national_id ?? 'غير مربوط' }}</dd>
                    </div>
                    @if ($license = $user->citizen?->driver?->drivingLicense)
                        <div class="flex justify-between gap-3">
                            <dt class="text-slate-500">رقم الرخصة</dt>
                            <dd class="font-semibold" dir="ltr">{{ $license->license_number }}</dd>
                        </div>
                    @endif
                @elseif ($user->isPolice())
                    <div class="flex justify-between gap-3"><dt class="text-slate-500">الرقم العسكري</dt><dd class="font-semibold" dir="ltr">{{ $user->policeOfficer?->badge_number }}</dd></div>
                    <div class="flex justify-between gap-3"><dt class="text-slate-500">الرتبة</dt><dd class="font-semibold">{{ $user->policeOfficer?->rank }}</dd></div>
                    <div class="flex justify-between gap-3"><dt class="text-slate-500">المركز</dt><dd class="font-semibold">{{ $user->policeOfficer?->station }}</dd></div>
                @else
                    <div class="flex justify-between gap-3"><dt class="text-slate-500">الرقم الوظيفي</dt><dd class="font-semibold" dir="ltr">{{ $user->admin?->employee_number }}</dd></div>
                @endif
                <div class="flex justify-between gap-3"><dt class="text-slate-500">تاريخ التسجيل</dt><dd class="font-semibold">{{ $user->created_at?->format('Y-m-d') }}</dd></div>
            </dl>

            <p class="mt-5 text-xs text-slate-500 leading-relaxed">
                @if ($user->isCitizen())
                    يُسجَّل الرقم الوطني مرة واحدة عند ربط الهوية، ولا يمكن تعديله.
                @else
                    لتعديل هذه البيانات تواصل مع مدير النظام.
                @endif
            </p>
        </x-card>

        <div class="lg:col-span-2 space-y-4">
            @include('profile.partials.update-profile-information-form')
            @include('profile.partials.update-password-form')
        </div>
    </div>
</x-app-layout>
