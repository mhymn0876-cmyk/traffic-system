<x-app-layout>
    <x-slot name="header">رخصتي ومركباتي</x-slot>

    @php
        $license = $driver->drivingLicense;
        $daysLeft = $license ? (int) now()->startOfDay()->diffInDays($license->expiry_date, false) : null;
    @endphp

    @if ($offline)
        <x-alert type="warning" class="flex items-start gap-3">
            <x-icon name="warning" class="w-5 h-5 shrink-0" />
            <span>تعذّر الاتصال بمنظومة تسجيل المركبات، والبيانات المعروضة محفوظة منذ {{ $license?->synced_at?->format('Y-m-d H:i') ?? '—' }}.</span>
        </x-alert>
    @endif

    <div class="grid grid-cols-1 xl:grid-cols-5 gap-4 items-start">
        {{-- بطاقة الرخصة --}}
        <div class="xl:col-span-2">
            <div class="group relative overflow-hidden rounded-2xl bg-gradient-to-bl from-blue-800 via-blue-700 to-sky-600 p-5 sm:p-6 text-white shadow-xl transition duration-300 hover:-translate-y-1 hover:shadow-2xl animate-fade-up">
                <div aria-hidden="true" class="absolute -top-16 -end-16 w-56 h-56 rounded-full bg-white/10 transition-transform duration-500 group-hover:scale-125"></div>
                <div aria-hidden="true" class="absolute -bottom-20 -start-10 w-48 h-48 rounded-full bg-sky-300/20"></div>
                <div class="relative flex items-start justify-between">
                    <div>
                        <p class="text-xs text-white/70">رخصة قيادة</p>
                        <p class="text-lg font-bold">{{ Auth::user()->name }}</p>
                    </div>
                    <x-application-logo class="w-10 h-10" />
                </div>
                <dl class="relative mt-6 grid grid-cols-2 gap-4 text-sm">
                    <div><dt class="text-xs text-white/60">رقم الرخصة</dt><dd class="font-mono font-bold tracking-wider" dir="ltr" style="text-align:right">{{ $license?->license_number }}</dd></div>
                    <div><dt class="text-xs text-white/60">النوع</dt><dd class="font-bold">{{ $license?->license_type }}</dd></div>
                    <div><dt class="text-xs text-white/60">الرقم الوطني</dt><dd class="font-mono font-bold" dir="ltr" style="text-align:right">{{ $driver->national_id }}</dd></div>
                    <div><dt class="text-xs text-white/60">تاريخ الانتهاء</dt><dd class="font-bold">{{ $license?->expiry_date?->format('Y-m-d') }}</dd></div>
                </dl>
                @if ($license)
                    <div class="relative mt-5 rounded-xl px-3 py-2 text-sm font-semibold {{ $daysLeft < 0 ? 'bg-red-500/90' : ($daysLeft <= 30 ? 'bg-amber-400 text-slate-900' : 'bg-white/15') }}">
                        @if ($daysLeft < 0)
                            انتهت صلاحية الرخصة. يرجى تجديدها لدى جهة الترخيص.
                        @elseif ($daysLeft <= 30)
                            تنتهي الرخصة خلال {{ $daysLeft }} يومًا. يرجى تجديدها.
                        @else
                            الرخصة سارية لمدة {{ $license->expiry_date->diffForHumans(null, true) }}.
                        @endif
                    </div>
                @endif
            </div>
        </div>

        {{-- المركبات --}}
        <div class="xl:col-span-3 space-y-3">
            <div class="flex items-center justify-between">
                <h2 class="font-bold text-slate-800">المركبات المسجلة باسمك ({{ $vehicles->count() }})</h2>
                @unless ($offline)<span class="text-xs text-emerald-600 flex items-center gap-1"><x-icon name="check" class="w-4 h-4" /> محدّثة من المنظومة الآن</span>@endunless
            </div>

            @forelse ($vehicles as $vehicle)
                @php $impounded = (bool) $vehicle->activeImpoundment; @endphp
                <div class="group rounded-2xl bg-white p-4 sm:p-5 ring-1 shadow-sm transition duration-200 hover:-translate-y-0.5 hover:shadow-md animate-fade-up {{ $impounded ? 'ring-red-200' : 'ring-slate-200 hover:ring-slate-300' }}"
                     style="animation-delay: {{ $loop->index * 60 }}ms">
                    <div class="flex flex-col sm:flex-row sm:items-center gap-4">
                        <span class="flex w-14 h-14 shrink-0 items-center justify-center rounded-2xl bg-slate-100 text-slate-600 transition group-hover:bg-blue-600 group-hover:text-white group-hover:scale-105"><x-icon name="truck" class="w-7 h-7" /></span>
                        <div class="min-w-0 flex-1">
                            <div class="font-bold text-slate-800">{{ $vehicle->make }} {{ $vehicle->model }} <span class="font-normal text-slate-500">{{ $vehicle->manufacture_year }}</span></div>
                            <div class="text-sm text-slate-500">اللون: {{ $vehicle->color ?? '—' }}</div>
                        </div>
                        <div class="flex flex-wrap items-center gap-2">
                            <x-plate :number="$vehicle->plate_number" />
                            @if ($impounded)
                                <x-badge color="red"><x-icon name="lock" class="w-3.5 h-3.5 me-1" /> محجوزة</x-badge>
                            @endif
                            @if ($vehicle->due_count)
                                <a href="{{ route('driver.violations.index') }}"><x-badge color="amber">{{ $vehicle->due_count }} مخالفة مستحقة</x-badge></a>
                            @else
                                <x-badge color="green">لا توجد مخالفات مستحقة</x-badge>
                            @endif
                        </div>
                    </div>

                    {{-- أوراق المركبة --}}
                    <div class="mt-4 grid grid-cols-2 lg:grid-cols-4 gap-2">
                        @foreach (\App\Models\Vehicle::DOCUMENTS as $field => $label)
                            @php $st = $vehicle->documentStatus($field); @endphp
                            <div class="rounded-xl p-2.5 ring-1 transition hover:shadow-sm {{ ['valid' => 'ring-emerald-200 bg-emerald-50/50', 'soon' => 'ring-amber-200 bg-amber-50', 'expired' => 'ring-red-300 bg-red-50', 'unknown' => 'ring-slate-200 bg-slate-50'][$st] }}">
                                <div class="flex items-center justify-between gap-1">
                                    <span class="text-xs font-bold text-slate-700">{{ $label }}</span>
                                    <x-doc-status :status="$st" class="!px-1.5 !text-[10px]" />
                                </div>
                                <div class="mt-1 text-xs text-slate-500 tabular-nums">{{ $vehicle->{$field}?->format('Y-m-d') ?? '—' }}</div>
                            </div>
                        @endforeach
                    </div>
                    @if ($vehicle->expiredDocuments())
                        <p class="mt-2 text-xs font-semibold text-red-600">يرجى تجديد: {{ implode('، ', $vehicle->expiredDocuments()) }}. القيادة بأوراق منتهية تعرّضك للمخالفة.</p>
                    @endif
                </div>
            @empty
                <x-card><x-empty-state icon="truck" title="لا توجد مركبات مسجلة باسمك" text="تظهر هنا المركبات المسجلة برقمك الوطني في منظومة تسجيل المركبات." /></x-card>
            @endforelse
        </div>
    </div>
</x-app-layout>
