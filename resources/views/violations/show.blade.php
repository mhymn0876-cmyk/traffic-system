{{-- تفاصيل المخالفة: نفس الصفحة للشرطي (تسجيل السداد) وللمدير (إلغاء) --}}
<x-app-layout>
    @php
        $isAdmin = Auth::user()->isAdmin();
        $isDriver = Auth::user()->isCitizen();
        $L = \App\Support\Labels::class;
        $open = in_array($violation->status, ['registered', 'expired'], true);
        $imp = $violation->vehicle?->activeImpoundment;
        $total = $violation->occurred_at->diffInMinutes($violation->due_date) ?: 1;
        $left = max(0, now()->diffInMinutes($violation->due_date, false));
        $pct = $violation->status === 'registered' ? round($left / $total * 100) : 0;
    @endphp

    <x-slot name="header">
        @if ($isDriver)
            <a href="{{ route('driver.violations.index') }}" class="text-slate-400 hover:text-slate-600">مخالفاتي</a><span class="text-slate-300 mx-1">/</span>
        @elseif (! $isAdmin)
            <a href="{{ route('police.violations.index') }}" class="text-slate-400 hover:text-slate-600">المخالفات</a><span class="text-slate-300 mx-1">/</span>
        @endif
        <span dir="ltr">{{ $violation->reference_no }}</span>
    </x-slot>

    {{-- على الجوال: التفاصيل ثم الإجراء ثم السجل --}}
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-4 items-start">
        <div class="lg:col-span-2 lg:row-start-1">
            <x-card>
                <div class="flex flex-col sm:flex-row sm:items-start gap-4">
                    <span class="flex w-14 h-14 shrink-0 items-center justify-center rounded-2xl bg-gradient-to-br from-amber-400 to-orange-500 text-white shadow-lg shadow-amber-500/30"><x-icon name="warning" class="w-7 h-7" /></span>
                    <div class="flex-1 min-w-0">
                        <div class="flex flex-wrap items-center gap-2">
                            <h2 class="text-lg sm:text-xl font-bold">{{ $violation->type?->name }}</h2>
                            <x-violation-status :status="$violation->status" />
                        </div>
                        <p class="text-sm text-slate-400 font-mono" dir="ltr" style="text-align:right">{{ $violation->reference_no }}</p>
                    </div>
                    <div class="text-start sm:text-end">
                        <div class="text-xs text-slate-500">الغرامة</div>
                        <div class="text-2xl font-bold tabular-nums">{{ number_format($violation->type?->fine_amount) }} <span class="text-sm font-semibold">دينار</span></div>
                    </div>
                </div>

                @if ($violation->status === 'registered')
                    <div class="mt-5">
                        <div class="flex justify-between text-sm mb-1">
                            <span class="text-slate-600">المدة الباقية للسداد</span>
                            <b class="{{ $pct < 33 ? 'text-red-600' : 'text-slate-800' }}">{{ $violation->due_date->diffForHumans(null, true) }}</b>
                        </div>
                        <div class="h-2.5 rounded-full bg-slate-100 overflow-hidden">
                            <div class="h-full rounded-full transition-all {{ $pct < 33 ? 'bg-red-500' : ($pct < 66 ? 'bg-amber-400' : 'bg-emerald-500') }}" style="width: {{ $pct }}%"></div>
                        </div>
                        <p class="mt-1 text-xs text-slate-400">آخر موعد: {{ $violation->due_date->format('Y-m-d H:i') }}</p>
                    </div>
                @endif

                <dl class="mt-5 grid grid-cols-1 sm:grid-cols-2 gap-3 text-sm">
                    @foreach ([
                        ['map', 'المكان', $violation->location],
                        ['clock', 'وقت المخالفة', $violation->occurred_at->format('Y-m-d H:i')],
                        ['shield', 'الشرطي المحرر', $violation->officer?->user?->name.' · '.$violation->officer?->badge_number],
                        ['id', 'رخصة السائق', $violation->driver_license_number ?? 'غير مسجلة'],
                        ['check', 'السداد', $violation->paid_at ? $violation->paid_at->format('Y-m-d H:i') : 'لم يتم بعد'],
                        ...($violation->receipt_number ? [['document', 'رقم الإيصال', $violation->receipt_number.' · '.number_format((float) $violation->paid_amount).' دينار']] : []),
                    ] as [$icon, $label, $value])
                        <div class="flex items-start gap-3 rounded-xl bg-slate-50 p-3 transition hover:bg-slate-100">
                            <x-icon :name="$icon" class="w-5 h-5 text-slate-400 mt-0.5" />
                            <div><dt class="text-xs text-slate-500">{{ $label }}</dt><dd class="font-semibold">{{ $value }}</dd></div>
                        </div>
                    @endforeach
                </dl>

                @if ($violation->details)
                    <p class="mt-4 rounded-xl bg-slate-50 p-3 text-sm text-slate-700"><b>ملاحظات:</b> {{ $violation->details }}</p>
                @endif
            </x-card>

        </div>

        <div class="space-y-4 lg:col-start-3 lg:row-start-1 lg:row-span-2 lg:sticky lg:top-20">
            <x-card title="الإجراء" icon="hand">
                @if ($isDriver && $open)
                    <div class="space-y-3 text-sm text-slate-700">
                        <p class="font-semibold">طريقة السداد:</p>
                        <ol class="list-decimal ps-5 space-y-1.5">
                            <li>توجّه إلى أقرب مكتب مرور.</li>
                            <li>قدّم رقم المخالفة <b dir="ltr">{{ $violation->reference_no }}</b> أو رقم اللوحة.</li>
                            <li>ادفع الغرامة: <b>{{ number_format($violation->type?->fine_amount) }} دينار</b>.</li>
                        </ol>
                        <p class="rounded-xl bg-amber-50 p-3 text-xs text-amber-900 ring-1 ring-amber-200">بعد تسجيل السداد يصلك تنبيه وتتغير حالة المخالفة إلى «مسددة».</p>
                    </div>
                @elseif (! $isAdmin && $open && (int) $violation->officer_id === (int) auth()->id())
                    <div class="flex items-start gap-3 rounded-xl bg-amber-50 p-4 text-sm text-amber-900 ring-1 ring-amber-200">
                        <x-icon name="warning" class="w-5 h-5 shrink-0" />
                        <p>أنت من حرّر هذه المخالفة، لذلك لا يمكنك تسجيل سدادها. يسجّل السداد شرطي آخر في مكتب المرور.</p>
                    </div>
                @elseif (! $isAdmin && $open)
                    <p class="text-sm text-slate-600 mb-3">السداد نقدًا في مكتب المرور. استلم المبلغ من المالك ثم سجّله هنا، ويولّد النظام إيصالًا برقم متسلسل.</p>
                    <form method="POST" action="{{ route('police.violations.pay', $violation) }}" onsubmit="return confirm('تأكيد استلام {{ number_format($violation->type?->fine_amount) }} دينار نقدًا؟')">
                        @csrf
                        <button class="w-full inline-flex items-center justify-center gap-2 rounded-xl bg-emerald-600 px-5 py-3 font-bold text-white shadow hover:bg-emerald-500 transition">
                            <x-icon name="check" class="w-5 h-5" /> تسجيل السداد ({{ number_format($violation->type?->fine_amount) }} دينار)
                        </button>
                    </form>
                @elseif ($isAdmin && $open)
                    <form method="POST" action="{{ route('admin.violations.cancel', $violation) }}" class="space-y-3" onsubmit="return confirm('هل تريد إلغاء المخالفة؟ لا يمكن التراجع عن ذلك.')">
                        @csrf
                        <p class="text-sm text-slate-600">إذا حُررت المخالفة خطأً يمكنك إلغاؤها. يُسجَّل الإلغاء في سجل الإجراءات، ويصل تنبيه إلى المالك والشرطي.</p>
                        <div>
                            <x-input-label for="reason" value="سبب الإلغاء" required />
                            <x-textarea id="reason" name="reason" rows="2">{{ old('reason') }}</x-textarea>
                            <x-input-error :messages="$errors->get('reason')" />
                        </div>
                        <x-danger-button class="w-full"><x-icon name="x-circle" class="w-5 h-5" /> إلغاء المخالفة</x-danger-button>
                    </form>
                @else
                    <div class="flex items-start gap-3 rounded-xl p-4 text-sm ring-1 {{ $violation->status === 'paid' ? 'bg-emerald-50 text-emerald-800 ring-emerald-200' : 'bg-slate-50 text-slate-700 ring-slate-200' }}">
                        <x-icon :name="$violation->status === 'paid' ? 'check' : 'x-circle'" class="w-5 h-5 mt-0.5" />
                        <p>{{ $violation->status === 'paid' ? 'المخالفة مسددة، ولا يوجد إجراء مطلوب.' : 'المخالفة ملغاة.' }}</p>
                    </div>
                    @if ($violation->receipt_number && ! $isDriver && ! $isAdmin)
                        <a href="{{ route('police.violations.receipt', $violation) }}" target="_blank"
                           class="mt-3 flex items-center justify-center gap-2 rounded-xl bg-white px-4 py-2.5 text-sm font-bold text-slate-700 ring-1 ring-slate-200 hover:bg-slate-50 transition">
                            <x-icon name="document" class="w-5 h-5" /> طباعة الإيصال <span dir="ltr">{{ $violation->receipt_number }}</span>
                        </a>
                    @endif
                @endif

                @if ($imp)
                    <div class="mt-4 rounded-xl bg-red-50 p-4 text-sm text-red-800 ring-1 ring-red-200">
                        <div class="flex items-center gap-2 font-bold"><x-icon name="lock" class="w-5 h-5" /> المركبة محجوزة</div>
                        <p class="mt-1">{{ $imp->reasonLabel() }} · {{ $imp->location }} · منذ {{ $imp->impounded_at->format('Y-m-d') }}</p>
                        @if (! $isAdmin && ! $isDriver)
                            <a href="{{ route('police.vehicles.index', ['plate' => $violation->vehicle->plate_number]) }}" class="mt-3 block rounded-lg bg-white px-4 py-2 text-center font-bold text-red-700 ring-1 ring-red-300 hover:bg-red-100 transition">فتح ملف المركبة</a>
                        @endif
                    </div>
                @elseif (! $isAdmin && ! $isDriver && $violation->status === 'expired')
                    <a href="{{ route('police.vehicles.index', ['plate' => $violation->vehicle->plate_number]) }}" class="mt-4 flex items-center gap-2 rounded-xl bg-red-50 p-4 text-sm font-semibold text-red-800 ring-1 ring-red-200 hover:bg-red-100 transition">
                        <x-icon name="lock" class="w-5 h-5" /> المركبة مطلوبة للحجز. افتح ملف المركبة لتسجيل الحجز.
                    </a>
                @endif
            </x-card>

            <x-card title="المركبة" icon="truck">
                <x-plate :number="$violation->vehicle?->plate_number" size="lg" />
                <dl class="mt-4 space-y-2 text-sm">
                    <div class="flex justify-between gap-3"><dt class="text-slate-500">المركبة</dt><dd class="font-semibold">{{ $violation->vehicle?->make }} {{ $violation->vehicle?->model }}</dd></div>
                    <div class="flex justify-between gap-3"><dt class="text-slate-500">المالك</dt><dd class="font-semibold">{{ $violation->vehicle?->owner?->user?->name ?? 'لم يربط هويته بعد' }}</dd></div>
                    <div class="flex justify-between gap-3"><dt class="text-slate-500">الرقم الوطني</dt><dd class="font-semibold" dir="ltr">{{ $violation->vehicle?->owner_national_id }}</dd></div>
                </dl>
            </x-card>
        </div>

        <div class="lg:col-span-2 lg:row-start-2">
            @unless ($isDriver)
            <x-card title="سجل المخالفة" icon="clipboard">
                <ol class="relative ms-3 border-s-2 border-slate-100 space-y-4">
                    @foreach ($logs as $log)
                        <li class="relative ps-6 group">
                            <span class="absolute -start-[9px] top-1 w-4 h-4 rounded-full ring-4 ring-white bg-slate-400 transition group-hover:bg-amber-400"></span>
                            <div class="text-sm"><b>{{ $L::action($log->action) }}</b> — {{ $log->user?->name ?? 'النظام' }}</div>
                            @if (! empty($log->new_values['reason']))<p class="text-sm text-slate-600">السبب: {{ $log->new_values['reason'] }}</p>@endif
                            <div class="text-xs text-slate-400">{{ $log->created_at?->format('Y-m-d H:i') }}</div>
                        </li>
                    @endforeach
                    @if ($violation->status === 'expired')
                        <li class="relative ps-6"><span class="absolute -start-[9px] top-1 w-4 h-4 rounded-full ring-4 ring-white bg-red-500"></span><div class="text-sm"><b>انتهت مدة السداد</b> — تلقائيًا</div><div class="text-xs text-slate-400">{{ $violation->due_date->format('Y-m-d H:i') }}</div></li>
                    @endif
                </ol>
            </x-card>
            @endunless
        </div>
    </div>
</x-app-layout>
