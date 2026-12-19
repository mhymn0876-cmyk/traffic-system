<x-app-layout>
    <x-slot name="header">تحرير مخالفة</x-slot>

    {{-- مؤشر الخطوات --}}
    <ol class="flex items-center gap-2 text-sm font-semibold">
        <li class="flex items-center gap-2 {{ $vehicle ? 'text-emerald-600' : 'text-slate-900' }}">
            <span class="flex w-7 h-7 items-center justify-center rounded-full {{ $vehicle ? 'bg-emerald-100' : 'bg-slate-900 text-white' }}">
                @if ($vehicle)<x-icon name="check" class="w-5 h-5" />@else 1 @endif
            </span> المركبة
        </li>
        <li class="h-0.5 w-10 sm:w-20 rounded {{ $vehicle ? 'bg-emerald-300' : 'bg-slate-200' }}"></li>
        <li class="flex items-center gap-2 {{ $vehicle ? 'text-slate-900' : 'text-slate-400' }}">
            <span class="flex w-7 h-7 items-center justify-center rounded-full {{ $vehicle ? 'bg-slate-900 text-white' : 'bg-slate-200' }}">2</span> بيانات المخالفة
        </li>
    </ol>

    {{-- الخطوة 1: اللوحة --}}
    <form method="GET" action="{{ route('police.violations.create') }}" x-data="{ busy: false }" @submit="busy = true"
          class="relative overflow-hidden rounded-2xl bg-gradient-to-l from-indigo-950 to-slate-800 p-4 sm:p-6 shadow-lg animate-fade-up">
        <div aria-hidden="true" class="absolute -top-16 -end-16 w-56 h-56 rounded-full bg-white/5"></div>
        <label for="plate" class="relative block text-white font-bold mb-2">رقم لوحة المركبة</label>
        <div class="relative flex flex-col sm:flex-row gap-2">
            <input id="plate" name="plate" value="{{ request('plate', $vehicle?->plate_number) }}" required autofocus dir="ltr" autocomplete="off"
                   placeholder="5-100001" class="flex-1 rounded-xl border-0 py-3.5 text-center font-mono text-2xl font-bold tracking-widest focus:ring-4 focus:ring-amber-400/50">
            <button class="inline-flex items-center justify-center gap-2 rounded-xl bg-amber-400 px-6 py-3 font-bold text-slate-900 hover:bg-amber-300 active:scale-[.98] transition disabled:opacity-60" :disabled="busy">
                <x-icon name="search" class="w-5 h-5" x-show="!busy" />
                <svg x-show="busy" x-cloak class="w-5 h-5 animate-spin" viewBox="0 0 24 24" fill="none"><circle cx="12" cy="12" r="10" stroke="currentColor" stroke-width="3" class="opacity-25"/><path d="M22 12a10 10 0 0 1-10 10" stroke="currentColor" stroke-width="3"/></svg>
                <span x-text="busy ? 'جاري البحث...' : 'ابحث'">ابحث</span>
            </button>
        </div>
        <p class="relative mt-2 text-xs text-white/60">إذا لم تكن اللوحة مسجلة لدينا، يجلبها النظام من منظومة تسجيل المركبات.</p>
    </form>

    @if ($lookupError)
        <x-alert type="error" class="flex items-start gap-3"><x-icon name="x-circle" class="w-5 h-5 shrink-0" />{{ $lookupError }}</x-alert>
    @endif

    @if ($vehicle)
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-4 items-start">
            {{-- بطاقة المركبة --}}
            <x-card title="المركبة" icon="truck" class="lg:order-last">
                <div class="flex items-center justify-between gap-3">
                    <x-plate :number="$vehicle->plate_number" size="lg" />
                    @if ($fromRegistry)<x-badge color="blue">مجلوبة من المنظومة</x-badge>@endif
                </div>
                <dl class="mt-4 space-y-2 text-sm">
                    <div class="flex justify-between gap-3"><dt class="text-slate-500">المركبة</dt><dd class="font-semibold">{{ $vehicle->make }} {{ $vehicle->model }} {{ $vehicle->manufacture_year }}</dd></div>
                    <div class="flex justify-between gap-3"><dt class="text-slate-500">اللون</dt><dd class="font-semibold">{{ $vehicle->color ?? '—' }}</dd></div>
                    <div class="flex justify-between gap-3"><dt class="text-slate-500">المالك</dt><dd class="font-semibold">{{ $vehicle->owner?->user?->name ?? 'لم يربط هويته بعد' }}</dd></div>
                    <div class="flex justify-between gap-3"><dt class="text-slate-500">الرقم الوطني</dt><dd class="font-semibold" dir="ltr">{{ $vehicle->owner_national_id }}</dd></div>
                </dl>


                @if ($vehicle->violations->isNotEmpty())
                    <div class="mt-4 rounded-xl bg-amber-50 ring-1 ring-amber-200 p-3">
                        <p class="text-sm font-bold text-amber-900 mb-2">عليها {{ $vehicle->violations->count() }} مخالفة غير مسددة:</p>
                        <ul class="space-y-1 text-xs text-amber-900">
                            @foreach ($vehicle->violations as $old)
                                <li class="flex justify-between gap-2">
                                    <a href="{{ route('police.violations.show', $old) }}" class="hover:underline">{{ $old->type?->name }}</a>
                                    <x-violation-status :status="$old->status" />
                                </li>
                            @endforeach
                        </ul>
                    </div>
                @endif
            </x-card>

            {{-- الخطوة 2: المخالفة (ممنوعة لو المركبة محجوزة) --}}
            @if ($vehicle->isImpounded())
                <div class="lg:col-span-2 flex flex-col items-center justify-center gap-3 rounded-2xl bg-red-50 p-8 text-center ring-1 ring-red-200 animate-fade-up">
                    <span class="flex w-16 h-16 items-center justify-center rounded-2xl bg-red-600 text-white shadow-lg shadow-red-500/30"><x-icon name="lock" class="w-8 h-8" /></span>
                    <h3 class="text-lg font-bold text-red-800">المركبة محجوزة حاليًا</h3>
                    <p class="max-w-md text-sm text-red-700">لا يمكن تحرير مخالفة على مركبة محجوزة. يمكنك مراجعة بيانات الحجز من صفحة «الحجز».</p>
                    <a href="{{ route('police.impoundments.index', ['tab' => 'active']) }}" class="rounded-xl bg-white px-4 py-2 text-sm font-bold text-red-700 ring-1 ring-red-300 hover:bg-red-100 transition">الانتقال إلى صفحة الحجز</a>
                </div>
            @else
            <form method="POST" action="{{ route('police.violations.store') }}" class="lg:col-span-2 space-y-4"
                  x-data="{ type: @js(old('violation_type_id')), fines: @js($types->pluck('fine_amount', 'id')) }">
                @csrf
                <input type="hidden" name="vehicle_id" value="{{ $vehicle->id }}">

                <x-card title="نوع المخالفة" icon="warning">
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                        @foreach ($types as $t)
                            <label class="group flex cursor-pointer items-center gap-3 rounded-xl p-3 ring-1 ring-slate-200 transition hover:ring-slate-300 hover:bg-slate-50 has-[:checked]:ring-2 has-[:checked]:ring-amber-500 has-[:checked]:bg-amber-50">
                                <input type="radio" name="violation_type_id" value="{{ $t->id }}" x-model="type" class="text-amber-500 focus:ring-amber-400">
                                <span class="flex-1 text-sm font-semibold">{{ $t->name }}</span>
                                <span class="rounded-md bg-slate-100 px-2 py-0.5 text-xs font-bold tabular-nums transition group-hover:bg-white">{{ number_format($t->fine_amount) }} دينار</span>
                            </label>
                        @endforeach
                    </div>
                    <x-input-error :messages="$errors->get('violation_type_id')" />
                </x-card>

                <x-card title="المكان والوقت" icon="map">
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <x-input-label for="location" value="مكان المخالفة" required />
                            <x-text-input id="location" name="location" :value="old('location')" placeholder="مثال: طريق المطار قرب الجسر" />
                            <x-input-error :messages="$errors->get('location')" />
                        </div>
                        <div>
                            <x-input-label for="occurred_at" value="وقت المخالفة" required />
                            <x-text-input id="occurred_at" name="occurred_at" type="datetime-local" :value="old('occurred_at', now()->format('Y-m-d\TH:i'))" :max="now()->format('Y-m-d\TH:i')" />
                            <x-input-error :messages="$errors->get('occurred_at')" />
                        </div>
                        <div class="sm:col-span-2">
                            <x-input-label for="details" value="ملاحظات" />
                            <x-textarea id="details" name="details" rows="2" placeholder="اختياري">{{ old('details') }}</x-textarea>
                        </div>
                    </div>
                </x-card>

                {{-- ملخص قبل الحفظ --}}
                <div class="sticky bottom-20 md:bottom-4 z-20 flex flex-col sm:flex-row sm:items-center justify-between gap-3 rounded-2xl bg-slate-900 p-4 text-white shadow-xl">
                    <div class="text-sm">
                        <span class="text-white/60">الغرامة:</span>
                        <b class="text-lg tabular-nums" x-text="type ? Number(fines[type]).toLocaleString('en') + ' دينار' : '—'">—</b>
                        <span class="block text-xs text-white/60">مهلة السداد {{ config('traffic.violation_payment_days') }} أيام من وقت المخالفة.</span>
                    </div>
                    <button class="inline-flex items-center justify-center gap-2 rounded-xl bg-amber-400 px-6 py-3 font-bold text-slate-900 hover:bg-amber-300 active:scale-[.98] transition disabled:opacity-50" :disabled="!type">
                        <x-icon name="pencil" class="w-5 h-5" /> تحرير المخالفة
                    </button>
                </div>
            </form>
            @endif
        </div>
    @endif
</x-app-layout>
