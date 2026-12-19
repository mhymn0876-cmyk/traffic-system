<x-app-layout>
    <x-slot name="header">ربط الهوية</x-slot>

    <div class="grid grid-cols-1 lg:grid-cols-5 gap-4 items-start">
        <form method="POST" action="{{ route('citizen.identity.store') }}" x-data="{ busy: false }" @submit="busy = true" class="lg:col-span-3">
            @csrf
            <x-card title="بيانات الهوية ورخصة القيادة" subtitle="تُطابق البيانات مع منظومة تسجيل المركبات." icon="id">
                <div class="space-y-4">
                    <div>
                        <x-input-label for="national_id" value="الرقم الوطني" required />
                        <x-text-input id="national_id" name="national_id" :value="old('national_id')" inputmode="numeric" maxlength="12" dir="ltr"
                                      class="text-center font-mono text-lg tracking-[0.3em]" placeholder="000000000000" required />
                        <p class="mt-1 text-xs text-slate-500">12 رقمًا كما هو مدوّن في بطاقة الهوية.</p>
                        <x-input-error :messages="$errors->get('national_id')" />
                    </div>
                    <div>
                        <x-input-label for="license_number" value="رقم رخصة القيادة" required />
                        <x-text-input id="license_number" name="license_number" :value="old('license_number')" dir="ltr"
                                      class="text-center font-mono text-lg tracking-widest uppercase" placeholder="LY-000000" required />
                        <x-input-error :messages="$errors->get('license_number')" />
                    </div>
                    <div class="flex items-start gap-3 rounded-xl bg-amber-50 p-3 text-xs text-amber-900 ring-1 ring-amber-200">
                        <x-icon name="lock" class="w-5 h-5 shrink-0" />
                        <p>يُربط الرقم الوطني بحسابك مرة واحدة، ولا يمكن تعديله أو ربطه بحساب آخر بعد ذلك.</p>
                    </div>
                    <button class="w-full inline-flex items-center justify-center gap-2 rounded-xl bg-blue-700 px-5 py-3 font-bold text-white shadow-lg shadow-blue-700/20 hover:bg-blue-600 transition disabled:opacity-60" :disabled="busy">
                        <svg x-show="busy" x-cloak class="w-5 h-5 animate-spin" viewBox="0 0 24 24" fill="none"><circle cx="12" cy="12" r="10" stroke="currentColor" stroke-width="3" class="opacity-25"/><path d="M22 12a10 10 0 0 1-10 10" stroke="currentColor" stroke-width="3"/></svg>
                        <x-icon name="id" class="w-5 h-5" x-show="!busy" />
                        <span x-text="busy ? 'جارٍ التحقق...' : 'تحقق واربط'">تحقق واربط</span>
                    </button>
                </div>
            </x-card>
        </form>

        <x-card title="ماذا ستحصل عليه؟" icon="question" class="lg:col-span-2">
            <ul class="space-y-4">
                @foreach ([
                    ['id', 'رخصتك', 'نوعها وتاريخ انتهائها، مع تنبيه قبل انتهائها بـ30 يومًا.'],
                    ['truck', 'مركباتك', 'كل المركبات المسجلة باسمك في منظومة تسجيل المركبات.'],
                    ['warning', 'مخالفاتك', 'كل مخالفة على مركباتك والمدة المتبقية لسدادها، بما فيها المخالفات السابقة.'],
                ] as [$icon, $title, $text])
                    <li class="group flex items-start gap-3">
                        <span class="flex w-10 h-10 shrink-0 items-center justify-center rounded-xl bg-blue-50 text-blue-600 transition group-hover:bg-blue-600 group-hover:text-white"><x-icon :name="$icon" class="w-5 h-5" /></span>
                        <span><span class="block font-bold text-slate-800">{{ $title }}</span><span class="block text-sm text-slate-600">{{ $text }}</span></span>
                    </li>
                @endforeach
            </ul>
        </x-card>
    </div>
</x-app-layout>
