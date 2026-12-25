<x-app-layout>
    <x-slot name="header">الاستعلام والبحث</x-slot>

    @php
        $docTone = ['valid' => 'ring-emerald-200 bg-emerald-50/50', 'soon' => 'ring-amber-200 bg-amber-50/60', 'expired' => 'ring-red-300 bg-red-50', 'unknown' => 'ring-slate-200 bg-slate-50'];
        $docIcon = ['registration_expiry' => 'id', 'inspection_expiry' => 'check', 'insurance_expiry' => 'shield', 'road_tax_expiry' => 'map'];
        $imp = $vehicle?->activeImpoundment;
        $dueTotal = $due->sum(fn ($v) => (float) $v->type?->fine_amount);
        $driverParams = array_filter(['plate' => $vehicle?->plate_number, 'driver' => request('driver'), 'license' => request('license')]);
    @endphp

    {{-- البحث باللوحة --}}
    <form method="GET" action="{{ route('police.vehicles.index') }}" x-data="{ busy: false }" @submit="busy = true"
          class="relative overflow-hidden rounded-2xl bg-gradient-to-l from-indigo-950 to-slate-800 p-4 sm:p-6 shadow-lg animate-fade-up">
        <div aria-hidden="true" class="absolute -top-16 -end-16 w-56 h-56 rounded-full bg-white/5"></div>
        <label for="plate" class="relative block text-white font-bold mb-2">رقم اللوحة أو الرقم المرجعي</label>
        <div class="relative flex flex-col sm:flex-row gap-2">
            <input id="plate" name="plate" value="{{ $vehicle?->plate_number ?? $plate }}" required @unless($vehicle) autofocus @endunless dir="ltr" autocomplete="off"
                   placeholder="5-100001" class="flex-1 rounded-xl border-0 py-3.5 text-center font-mono text-2xl font-bold tracking-widest focus:ring-4 focus:ring-amber-400/50">
            <button class="inline-flex items-center justify-center gap-2 rounded-xl bg-amber-400 px-6 py-3 font-bold text-slate-900 hover:bg-amber-300 transition disabled:opacity-60" :disabled="busy">
                <x-icon name="search" class="w-5 h-5" />
                <span x-text="busy ? 'جارٍ البحث...' : 'استعلام'">استعلام</span>
            </button>
        </div>
        <div class="relative mt-2 flex flex-col sm:flex-row sm:items-center justify-between gap-1 text-xs text-white/60">
            <p>اكتب رقم اللوحة لفتح ملف المركبة، أو رقم مخالفة (VL-...) أو بلاغ (RP-...) لفتحه مباشرة.</p>
            <a href="{{ route('police.search') }}" class="font-bold text-amber-300 hover:text-amber-200 whitespace-nowrap">بحث متقدم بالتاريخ والحالة ←</a>
        </div>
    </form>

    @if ($error)
        <x-alert type="error" class="flex items-start gap-3"><x-icon name="x-circle" class="w-5 h-5 shrink-0" />{{ $error }}</x-alert>
    @endif

    @if ($vehicle)
        @if ($offline)
            <x-alert type="warning" class="flex items-start gap-3"><x-icon name="warning" class="w-5 h-5 shrink-0" />منظومة التسجيل لا تستجيب، والبيانات المعروضة محفوظة منذ {{ $vehicle->synced_at?->format('Y-m-d H:i') ?? '—' }}.</x-alert>
        @endif

        @if ($unregistered)
            <section class="flex items-start gap-3 rounded-2xl bg-amber-50 p-4 sm:p-5 text-amber-900 ring-2 ring-amber-300">
                <x-icon name="warning" class="w-6 h-6 shrink-0" />
                <div class="text-sm">
                    <h2 class="font-bold text-base">اللوحة غير مسجلة في منظومة تسجيل المركبات</h2>
                    <p class="mt-1">البيانات المعروضة نسخة قديمة محفوظة في النظام منذ {{ $vehicle->synced_at?->format('Y-m-d') ?? '—' }}، وقد لا تكون صحيحة. لا يمكن تحرير مخالفة جديدة على هذه اللوحة، ولا الاعتماد على بيانات مالكها أو أوراقها. تحقق من أوراق المركبة يدويًا.</p>
                </div>
            </section>
        @endif

        {{-- حالة الحجز --}}
        @if ($imp)
            <section class="rounded-2xl bg-red-600 p-5 text-white shadow-lg animate-fade-up">
                <div class="flex flex-col lg:flex-row lg:items-center gap-4">
                    <span class="flex w-14 h-14 shrink-0 items-center justify-center rounded-2xl bg-white/15"><x-icon name="lock" class="w-8 h-8" /></span>
                    <div class="flex-1">
                        <h2 class="text-lg font-bold">المركبة محجوزة</h2>
                        <p class="text-sm text-white/85">السبب: {{ $imp->reasonLabel() }} · {{ $imp->location }} · منذ {{ $imp->impounded_at->format('Y-m-d H:i') }}</p>
                        @if ($imp->driver_license_number)<p class="text-xs text-white/70">رخصة السائق وقت الحجز: <span dir="ltr">{{ $imp->driver_license_number }}</span></p>@endif
                    </div>
                    <form method="POST" action="{{ route('police.impoundments.release', $imp) }}" class="flex flex-col sm:flex-row sm:items-end gap-2 lg:w-auto"
                          onsubmit="return confirm(@js('هل تريد الإفراج عن المركبة '.$vehicle->plate_number.'؟'))">
                        @csrf
                        @if ($imp->isForLicense())
                            <label class="flex flex-col gap-1">
                                <span class="text-xs font-semibold text-white/85">رقم رخصة من سيستلم المركبة</span>
                                <input name="receiver_license" value="{{ old('receiver_license') }}" dir="ltr" placeholder="LY-000000" required
                                       aria-label="رقم رخصة من سيستلم المركبة"
                                       class="rounded-xl border-0 py-2.5 text-center font-mono uppercase text-slate-900 placeholder:font-sans placeholder:normal-case placeholder:text-slate-400 focus:ring-4 focus:ring-white/40">
                            </label>
                        @endif
                        <button class="rounded-xl bg-white px-5 py-2.5 font-bold text-red-700 hover:bg-red-50 transition">الإفراج عن المركبة</button>
                    </form>
                </div>
                <p class="mt-3 text-xs text-white/80">
                    شروط الإفراج: سداد جميع المخالفات المستحقة{{ $imp->isForLicense() ? '، وأن يستلم المركبة سائق يحمل رخصة سارية.' : '.' }}
                </p>
            </section>
        @endif

        <div class="grid grid-cols-1 xl:grid-cols-3 gap-4 items-start">
            {{-- المركبة والمالك --}}
            <x-card title="المركبة" icon="truck">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <x-plate :number="$vehicle->plate_number" size="lg" />
                    @if ($isNew)<x-badge color="blue">مجلوبة من المنظومة</x-badge>@endif
                </div>
                <dl class="mt-4 space-y-2 text-sm">
                    <div class="flex justify-between gap-3"><dt class="text-slate-500">المركبة</dt><dd class="font-semibold">{{ $vehicle->make }} {{ $vehicle->model }} {{ $vehicle->manufacture_year }}</dd></div>
                    <div class="flex justify-between gap-3"><dt class="text-slate-500">اللون</dt><dd class="font-semibold">{{ $vehicle->color ?? '—' }}</dd></div>
                    <div class="flex justify-between gap-3"><dt class="text-slate-500">المالك</dt><dd class="font-semibold">{{ $ownerName ?? '—' }}</dd></div>
                    <div class="flex justify-between gap-3"><dt class="text-slate-500">الرقم الوطني للمالك</dt><dd class="font-semibold" dir="ltr">{{ $vehicle->owner_national_id }}</dd></div>
                </dl>
            </x-card>

            {{-- أوراق المركبة --}}
            <x-card title="أوراق المركبة" icon="document" class="xl:col-span-2" x-data="{}">
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    @foreach (\App\Models\Vehicle::DOCUMENTS as $field => $label)
                        @php $st = $vehicle->documentStatus($field); $typeId = $types->firstWhere('name', config("traffic.document_violation_types.$field"))?->id; @endphp
                        <div class="group flex items-center gap-3 rounded-xl p-3 ring-1 transition hover:shadow-sm {{ $docTone[$st] }}">
                            <span class="flex w-10 h-10 shrink-0 items-center justify-center rounded-lg bg-white ring-1 ring-slate-200 text-slate-600 transition"><x-icon :name="$docIcon[$field]" class="w-5 h-5" /></span>
                            <div class="min-w-0 flex-1">
                                <div class="flex items-center justify-between gap-2">
                                    <span class="font-bold text-slate-800">{{ $label }}</span>
                                    <x-doc-status :status="$st" />
                                </div>
                                <div class="text-xs text-slate-500">
                                    {{ $vehicle->{$field}?->format('Y-m-d') ?? 'لا يوجد تاريخ' }}
                                    @if ($field === 'insurance_expiry' && $vehicle->insurance_company) · {{ $vehicle->insurance_company }}@endif
                                </div>
                            </div>
                            @if ($st === 'expired' && ! $imp && $typeId)
                                <button type="button" @click="$dispatch('pick-type', {{ $typeId }})"
                                        class="shrink-0 rounded-lg bg-red-600 px-2.5 py-1.5 text-xs font-bold text-white hover:bg-red-500 transition">مخالفة</button>
                            @endif
                        </div>
                    @endforeach
                </div>
            </x-card>
        </div>

        <div class="grid grid-cols-1 xl:grid-cols-2 gap-4 items-start">
            {{-- السائق --}}
            <x-card title="من يقود المركبة؟" icon="id" x-data="{ other: {{ request('driver') === 'other' ? 'true' : 'false' }} }">
                <div class="grid grid-cols-2 gap-2">
                    @if ($unregistered)
                        {{-- المالك المحفوظ عندنا ما نعتمدوش عليه لأن اللوحة مش في المنظومة --}}
                        <span class="rounded-xl p-3 text-center text-sm font-bold ring-1 ring-slate-200 bg-slate-50 text-slate-400 cursor-not-allowed" title="المالك غير معروف لأن اللوحة غير مسجلة في المنظومة">السائق هو المالك</span>
                    @else
                    <a href="{{ route('police.vehicles.index', ['plate' => $vehicle->plate_number, 'driver' => 'owner']) }}"
                       class="rounded-xl p-3 text-center text-sm font-bold ring-1 transition {{ request('driver') === 'owner' ? 'bg-slate-900 text-white ring-slate-900' : 'ring-slate-200 hover:bg-slate-50' }}">
                        السائق هو المالك
                    </a>
                    @endif
                    <button type="button" @click="other = true"
                            class="rounded-xl p-3 text-center text-sm font-bold ring-1 transition {{ request('driver') === 'other' ? 'bg-slate-900 text-white ring-slate-900' : 'ring-slate-200 hover:bg-slate-50' }}">
                        سائق آخر
                    </button>
                </div>

                <form x-show="other" x-transition x-cloak method="GET" action="{{ route('police.vehicles.index') }}" class="mt-3 flex gap-2">
                    <input type="hidden" name="plate" value="{{ $vehicle->plate_number }}">
                    <input type="hidden" name="driver" value="other">
                    <x-text-input name="license" :value="request('license')" placeholder="رقم رخصة السائق" dir="ltr" class="text-center font-mono uppercase" required />
                    <x-primary-button>تحقق</x-primary-button>
                </form>

                @if ($license)
                    @php
                        $lt = ['valid' => ['bg-emerald-50 ring-emerald-200 text-emerald-900', 'check', 'رخصة سارية'],
                               'expired' => ['bg-red-50 ring-red-300 text-red-900', 'x-circle', 'رخصة منتهية'],
                               'not_found' => ['bg-red-50 ring-red-300 text-red-900', 'x-circle', $license['who'] === 'owner' ? 'المالك لا يحمل رخصة قيادة' : 'لا توجد رخصة بهذا الرقم'],
                               'unavailable' => ['bg-amber-50 ring-amber-200 text-amber-900', 'warning', 'تعذّر التحقق: منظومة التسجيل لا تستجيب']][$license['status']];
                    @endphp
                    <div class="mt-4 rounded-xl p-4 ring-1 {{ $lt[0] }}">
                        <div class="flex items-center gap-2 font-bold"><x-icon :name="$lt[1]" class="w-5 h-5" /> {{ $lt[2] }}</div>
                        @if (! empty($license['name']))
                            <dl class="mt-3 grid grid-cols-2 gap-2 text-sm">
                                <div><dt class="text-xs opacity-70">الاسم</dt><dd class="font-bold">{{ $license['name'] }}</dd></div>
                                <div><dt class="text-xs opacity-70">رقم الرخصة</dt><dd class="font-bold font-mono" dir="ltr" style="text-align:right">{{ $license['number'] }}</dd></div>
                                <div><dt class="text-xs opacity-70">النوع</dt><dd class="font-bold">{{ $license['type'] }}</dd></div>
                                <div><dt class="text-xs opacity-70">تاريخ الانتهاء</dt><dd class="font-bold">{{ $license['expiry']->format('Y-m-d') }}</dd></div>
                            </dl>
                            @if ($license['who'] === 'other')
                                <p class="mt-3 text-xs opacity-80">تأكد من مطابقة الاسم لبطاقة هوية السائق.</p>
                            @endif
                        @endif
                    </div>
                @else
                    <p class="mt-3 text-xs text-slate-500">حدّد من يقود المركبة للتحقق من رخصة القيادة. رخصة السائق تُسجَّل مع المخالفة أو الحجز.</p>
                @endif
            </x-card>

            {{-- المخالفات المستحقة --}}
            <x-card title="المخالفات المستحقة" :subtitle="$due->isEmpty() ? 'لا توجد مخالفات مستحقة على المركبة.' : $due->count().' مخالفة بإجمالي '.number_format($dueTotal).' دينار'" icon="warning" :padded="false">
                @foreach ($due as $v)
                    <div class="group flex flex-wrap items-center gap-3 px-4 sm:px-6 py-3 border-b border-slate-100 last:border-0 transition hover:bg-slate-50">
                        <a href="{{ route('police.violations.show', $v) }}" class="min-w-0 flex-1">
                            <span class="block text-sm font-semibold group-hover:underline">{{ $v->type?->name }}</span>
                            <span class="block text-xs text-slate-500"><span dir="ltr">{{ $v->reference_no }}</span> · {{ $v->occurred_at->format('Y-m-d') }} · {{ number_format($v->type?->fine_amount) }} دينار</span>
                        </a>
                        <x-violation-status :status="$v->status" />
                        @if ((int) $v->officer_id === (int) auth()->id())
                            {{-- اللي حرر المخالفة ما يسجلش سدادها --}}
                            <span class="rounded-lg bg-slate-100 px-3 py-1.5 text-xs font-semibold text-slate-500" title="لا يمكنك تسجيل سداد مخالفة حررتها بنفسك">حررتها أنت</span>
                        @else
                            <form method="POST" action="{{ route('police.violations.pay', $v) }}" onsubmit="return confirm(@js('تأكيد استلام '.number_format($v->type?->fine_amount).' دينار نقدًا؟'))">
                                @csrf
                                <button class="rounded-lg bg-emerald-600 px-3 py-1.5 text-xs font-bold text-white hover:bg-emerald-500 transition">تسجيل السداد</button>
                            </form>
                        @endif
                    </div>
                @endforeach
            </x-card>
        </div>

        {{-- الإجراءات --}}
        @unless ($imp)
            <div class="grid grid-cols-1 xl:grid-cols-3 gap-4 items-start">
                {{-- تحرير مخالفة أو أكثر (ممنوع على لوحة غير مسجلة في المنظومة) --}}
                @if ($unregistered)
                <x-card title="تحرير مخالفة" icon="pencil" class="xl:col-span-2">
                    <x-empty-state icon="ban" title="لا يمكن تحرير مخالفة على هذه اللوحة" text="اللوحة غير مسجلة في منظومة تسجيل المركبات." />
                </x-card>
                @else
                <form method="POST" action="{{ route('police.violations.store') }}" id="violation-form" class="xl:col-span-2"
                      x-data="{ picked: @js(array_values(array_diff(array_map('intval', old('violation_type_ids', $suggested)), array_keys($locked)))), fines: @js($types->pluck('fine_amount', 'id')),
                                get total() { return this.picked.reduce((s, id) => s + Number(this.fines[id] || 0), 0) } }"
                      @pick-type.window="if (! picked.includes($event.detail)) picked.push($event.detail); $el.scrollIntoView({ behavior: 'smooth' })">
                    @csrf
                    <input type="hidden" name="vehicle_id" value="{{ $vehicle->id }}">
                    <input type="hidden" name="driver" value="{{ $license['who'] ?? '' }}">
                    <x-card title="تحرير مخالفة" subtitle="يمكن اختيار أكثر من نوع، وتُسجَّل مخالفة منفصلة لكل نوع." icon="pencil">
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                            @foreach ($types as $t)
                                @if (isset($locked[$t->id]))
                                    {{-- نوع مقفول: الورقة أو الرخصة سارية --}}
                                    <div class="flex items-center gap-3 rounded-xl p-3 ring-1 ring-slate-200 bg-slate-50 text-slate-400 cursor-not-allowed" title="{{ $locked[$t->id] }}" data-locked>
                                        <input type="checkbox" disabled class="rounded border-slate-300">
                                        <span class="flex-1 min-w-0">
                                            <span class="block text-sm font-semibold">{{ $t->name }}</span>
                                            <span class="block text-xs text-emerald-700">{{ $locked[$t->id] }}</span>
                                        </span>
                                        <span class="rounded-md bg-slate-100 px-2 py-0.5 text-xs font-bold tabular-nums">{{ number_format($t->fine_amount) }} دينار</span>
                                    </div>
                                @else
                                <label class="group flex cursor-pointer items-center gap-3 rounded-xl p-3 ring-1 ring-slate-200 transition hover:ring-slate-300 hover:bg-slate-50 has-[:checked]:ring-2 has-[:checked]:ring-amber-500 has-[:checked]:bg-amber-50">
                                    <input type="checkbox" name="violation_type_ids[]" value="{{ $t->id }}" x-model.number="picked" class="rounded text-amber-500 focus:ring-amber-400">
                                    <span class="flex-1 text-sm font-semibold">{{ $t->name }}</span>
                                    <span class="rounded-md bg-slate-100 px-2 py-0.5 text-xs font-bold tabular-nums transition group-hover:bg-white">{{ number_format($t->fine_amount) }} دينار</span>
                                </label>
                                @endif
                            @endforeach
                        </div>
                        <x-input-error :messages="$errors->get('violation_type_ids')" />

                        <div class="mt-4 grid grid-cols-1 sm:grid-cols-3 gap-4">
                            <div class="sm:col-span-2">
                                <x-input-label for="location" value="مكان المخالفة" required />
                                <x-text-input id="location" name="location" :value="old('location')" placeholder="مثال: طريق المطار قرب الجسر" />
                                <x-input-error :messages="$errors->get('location')" />
                            </div>
                            <div>
                                <x-input-label for="occurred_at" value="وقت المخالفة" required />
                                <x-text-input id="occurred_at" name="occurred_at" type="datetime-local" :value="old('occurred_at', now()->format('Y-m-d\TH:i'))" :max="now()->format('Y-m-d\TH:i')" :min="now()->subDays(7)->format('Y-m-d\TH:i')" />
                                <p class="mt-1 text-xs text-slate-500">مهلة السداد {{ config('traffic.violation_payment_days', 3) }} أيام من وقت المخالفة. إذا انقضت تُسجَّل المخالفة منتهية المدة.</p>
                                <x-input-error :messages="$errors->get('occurred_at')" />
                            </div>
                            <div>
                                <x-input-label for="driver_license_number" value="رخصة السائق" />
                                <x-text-input id="driver_license_number" name="driver_license_number" :value="old('driver_license_number', $license['number'] ?? '')" dir="ltr" class="text-center font-mono uppercase" placeholder="LY-000000" />
                            </div>
                            <div class="sm:col-span-2">
                                <x-input-label for="details" value="ملاحظات" />
                                <x-text-input id="details" name="details" :value="old('details')" placeholder="اختياري" />
                            </div>
                        </div>
                    </x-card>
                    <div class="sticky bottom-20 md:bottom-4 z-20 mt-3 flex flex-col sm:flex-row sm:items-center justify-between gap-3 rounded-2xl bg-slate-900 p-4 text-white shadow-xl">
                        <div class="text-sm">
                            <span class="text-white/60">المخالفات المختارة:</span> <b x-text="picked.length">0</b>
                            <span class="text-white/60 ms-3">الإجمالي:</span> <b class="text-lg tabular-nums" x-text="total.toLocaleString('en') + ' دينار'">0</b>
                        </div>
                        <button class="inline-flex items-center justify-center gap-2 rounded-xl bg-amber-400 px-6 py-3 font-bold text-slate-900 hover:bg-amber-300 transition disabled:opacity-50" :disabled="! picked.length">
                            <x-icon name="pencil" class="w-5 h-5" /> تحرير المخالفات
                        </button>
                    </div>
                </form>
                @endif

                {{-- الحجز --}}
                <x-card title="حجز المركبة" icon="lock" class="{{ $reasons ? 'ring-2 ring-red-300' : '' }}">
                    @if ($reasons)
                        <form method="POST" action="{{ route('police.impoundments.store', $vehicle) }}" class="space-y-3"
                              onsubmit="return confirm(@js('تأكيد حجز المركبة '.$vehicle->plate_number.'؟'))">
                            @csrf
                            <input type="hidden" name="driver_license_number" value="{{ $license['number'] ?? request('license') }}">
                            <div class="space-y-2">
                                @foreach ($reasons as $r)
                                    <label class="flex cursor-pointer items-center gap-3 rounded-xl p-3 ring-1 ring-slate-200 transition hover:bg-slate-50 has-[:checked]:ring-2 has-[:checked]:ring-red-500 has-[:checked]:bg-red-50">
                                        <input type="radio" name="reason" value="{{ $r }}" @checked($loop->first) class="text-red-600 focus:ring-red-500">
                                        <span class="text-sm font-semibold">{{ \App\Models\Impoundment::REASONS[$r] }}</span>
                                    </label>
                                @endforeach
                            </div>
                            <div>
                                <x-input-label for="imp_location" value="مكان الحجز" required />
                                <x-text-input id="imp_location" name="location" placeholder="مثال: حظيرة مرور طرابلس" required />
                                <x-input-error :messages="$errors->get('location')" />
                            </div>
                            <div>
                                <x-input-label for="imp_note" value="ملاحظة" />
                                <x-text-input id="imp_note" name="note" placeholder="اختياري" />
                            </div>
                            <button class="w-full inline-flex items-center justify-center gap-2 rounded-xl bg-red-600 px-5 py-3 font-bold text-white shadow hover:bg-red-500 transition">
                                <x-icon name="lock" class="w-5 h-5" /> حجز المركبة
                            </button>
                            <p class="text-xs text-slate-500">حرّر المخالفات أولًا إن وُجدت، لأنه لا يمكن تحرير مخالفة على مركبة محجوزة.</p>
                        </form>
                    @else
                        <p class="text-sm text-slate-600 leading-relaxed">يظهر الحجز عند إحدى الحالات:</p>
                        <ul class="mt-2 space-y-1.5 text-sm text-slate-600">
                            @foreach (\App\Models\Impoundment::REASONS as $label)
                                <li class="flex items-center gap-2"><span class="w-1.5 h-1.5 rounded-full bg-slate-400"></span>{{ $label }}</li>
                            @endforeach
                        </ul>
                        @unless ($license)
                            <p class="mt-3 text-xs text-slate-500">تحقق من رخصة السائق أولًا من قسم «من يقود المركبة؟».</p>
                        @endunless
                    @endif
                </x-card>
            </div>
        @endunless
    @endif
</x-app-layout>
