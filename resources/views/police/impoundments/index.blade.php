<x-app-layout>
    <x-slot name="header">الحجز</x-slot>

    <x-tabs route="police.impoundments.index" :current="$tab" :counts="$counts" alert="required" :tabs="[
        'required' => ['مطلوبة للحجز', 'warning'], 'active' => ['محجوزة حاليًا', 'lock'], 'released' => ['مُفرج عنها', 'check'],
    ]" />

    @if ($items->isEmpty())
        <x-card>
            <x-empty-state :icon="$tab === 'required' ? 'check' : 'lock'"
                :title="['required' => 'لا توجد مركبات مطلوبة للحجز', 'active' => 'لا توجد مركبات محجوزة', 'released' => 'لا توجد عمليات إفراج مسجلة'][$tab]"
                :text="$tab === 'required' ? 'تظهر المركبة هنا عند انتهاء مهلة سداد إحدى مخالفاتها.' : null" />
        </x-card>
    @else
        <div class="grid grid-cols-1 md:grid-cols-2 2xl:grid-cols-3 gap-3 sm:gap-4">
            @foreach ($items as $item)
                @php
                    $vehicle = $tab === 'required' ? $item : $item->violation->vehicle;
                    $imp     = $tab === 'required' ? null : $item;
                    $due     = $tab === 'required' ? $item->violations : $vehicle->violations;
                    $total   = $due->sum(fn ($v) => (float) $v->type?->fine_amount);
                @endphp
                <article x-data="{ open: {{ $errors->has('location') && old('vehicle_id') == $vehicle->id ? 'true' : 'false' }} }"
                         class="group flex flex-col rounded-2xl bg-white ring-1 shadow-sm transition duration-200 hover:-translate-y-1 hover:shadow-lg animate-fade-up {{ $tab === 'required' ? 'ring-red-200 hover:ring-red-300' : 'ring-slate-200 hover:ring-slate-300' }}"
                         style="animation-delay: {{ $loop->index * 40 }}ms">
                    <div class="p-4 sm:p-5">
                        <div class="flex items-center justify-between gap-3">
                            <x-plate :number="$vehicle->plate_number" size="lg" class="group-hover:border-amber-500" />
                            @if ($tab === 'active')
                                <x-badge :color="$due->isEmpty() ? 'green' : 'red'">{{ $due->isEmpty() ? 'جاهزة للإفراج' : 'مخالفات غير مسددة' }}</x-badge>
                            @elseif ($tab === 'released')
                                <x-badge>{{ $imp->released_at?->format('Y-m-d') }}</x-badge>
                            @endif
                        </div>
                        <div class="mt-3 text-sm font-semibold">{{ $vehicle->make }} {{ $vehicle->model }} · {{ $vehicle->owner?->user?->name ?? 'لم يربط المالك هويته بعد' }}</div>

                        @if ($imp)
                            <div class="mt-2 flex items-center gap-1.5 text-xs text-slate-500"><x-icon name="map" class="w-4 h-4" /> {{ $imp->location }} · منذ {{ $imp->impounded_at->format('Y-m-d') }}</div>
                        @endif

                        @if ($due->isNotEmpty())
                            <ul class="mt-3 space-y-1.5">
                                @foreach ($due as $v)
                                    <li>
                                        <a href="{{ route('police.violations.show', $v) }}" class="flex items-center justify-between gap-2 rounded-lg bg-slate-50 px-3 py-2 text-xs transition hover:bg-slate-100">
                                            <span class="truncate">{{ $v->type?->name }} · <span dir="ltr">{{ $v->reference_no }}</span></span>
                                            <x-violation-status :status="$v->status" />
                                        </a>
                                    </li>
                                @endforeach
                            </ul>
                            <p class="mt-2 text-xs text-slate-500">إجمالي المستحق: <b class="text-slate-800">{{ number_format($total) }} دينار</b></p>
                        @elseif ($imp)
                            <a href="{{ route('police.violations.show', $imp->violation) }}" class="mt-2 block text-xs text-slate-500 hover:underline">المخالفة: <span dir="ltr">{{ $imp->violation->reference_no }}</span></a>
                        @endif
                    </div>

                    <div class="mt-auto border-t border-slate-100 p-3 sm:p-4">
                        @if ($tab === 'required')
                            <button type="button" x-show="!open" @click="open = true; $nextTick(() => $refs.loc.focus())"
                                    class="w-full inline-flex items-center justify-center gap-2 rounded-xl bg-red-600 px-4 py-2.5 text-sm font-bold text-white hover:bg-red-500 active:scale-[.98] transition">
                                <x-icon name="lock" class="w-5 h-5" /> تسجيل الحجز
                            </button>
                            <form x-show="open" x-transition x-cloak method="POST" action="{{ route('police.impoundments.store', $vehicle) }}" class="space-y-2">
                                @csrf
                                <input type="hidden" name="vehicle_id" value="{{ $vehicle->id }}">
                                <x-text-input x-ref="loc" name="location" :value="old('vehicle_id') == $vehicle->id ? old('location') : ''" placeholder="مكان الحجز، مثل: حظيرة مرور طرابلس" />
                                @if (old('vehicle_id') == $vehicle->id)<x-input-error :messages="$errors->get('location')" />@endif
                                <div class="flex gap-2">
                                    <button class="flex-1 rounded-xl bg-red-600 px-4 py-2 text-sm font-bold text-white hover:bg-red-500 active:scale-[.98] transition">تأكيد الحجز</button>
                                    <button type="button" @click="open = false" class="rounded-xl px-4 py-2 text-sm font-semibold text-slate-600 ring-1 ring-slate-300 hover:bg-slate-50">إلغاء</button>
                                </div>
                            </form>
                        @elseif ($tab === 'active')
                            @if ($due->isEmpty())
                                <form method="POST" action="{{ route('police.impoundments.release', $imp) }}" onsubmit="return confirm(@js('هل تريد الإفراج عن المركبة '.$vehicle->plate_number.'؟'))">
                                    @csrf
                                    <button class="w-full inline-flex items-center justify-center gap-2 rounded-xl bg-emerald-600 px-4 py-2.5 text-sm font-bold text-white hover:bg-emerald-500 active:scale-[.98] transition">
                                        <x-icon name="check" class="w-5 h-5" /> الإفراج عن المركبة
                                    </button>
                                </form>
                            @else
                                <p class="text-center text-xs text-slate-500">سجّل سداد المخالفات أعلاه أولًا، ثم أفرج عن المركبة.</p>
                            @endif
                        @else
                            <p class="text-center text-xs text-slate-500">محجوزة من {{ $imp->impounded_at->format('Y-m-d') }} إلى {{ $imp->released_at?->format('Y-m-d') }}</p>
                        @endif
                    </div>
                </article>
            @endforeach
        </div>
        {{ $items->links('partials.pagination') }}
    @endif
</x-app-layout>
