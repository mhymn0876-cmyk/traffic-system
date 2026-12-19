<x-app-layout>
    <x-slot name="header">مخالفاتي</x-slot>

    @if ($counts['due'])
        <div class="relative overflow-hidden rounded-2xl bg-gradient-to-l from-amber-500 to-orange-500 p-5 sm:p-6 text-white shadow-lg animate-fade-up">
            <div aria-hidden="true" class="absolute -top-14 -end-10 w-48 h-48 rounded-full bg-white/10"></div>
            <div class="relative flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div>
                    <p class="text-sm text-white/80">إجمالي المستحق عليك</p>
                    <p class="text-3xl font-bold tabular-nums">{{ number_format($dueTotal) }} <span class="text-lg">دينار</span></p>
                    <p class="text-sm text-white/80">{{ $counts['due'] }} مخالفة غير مسددة</p>
                </div>
                <p class="max-w-sm text-sm leading-relaxed bg-white/15 rounded-xl p-3">
                    يتم السداد في مكتب المرور خلال {{ config('traffic.violation_payment_days') }} أيام من تاريخ المخالفة، وبعدها تصبح المركبة مطلوبة للحجز.
                </p>
            </div>
        </div>
    @else
        <div class="flex items-center gap-3 rounded-2xl bg-emerald-50 p-5 text-emerald-800 ring-1 ring-emerald-200 animate-fade-up">
            <x-icon name="check" class="w-8 h-8" />
            <p class="font-semibold">لا توجد عليك مخالفات مستحقة. قيادة آمنة!</p>
        </div>
    @endif

    <x-tabs route="driver.violations.index" :current="$tab" :counts="$counts" alert="due" :tabs="[
        'due' => ['مستحقة', 'clock'], 'paid' => ['مسددة', 'check'], 'all' => ['الكل', 'document'],
    ]" />

    @if ($violations->isEmpty())
        <x-card><x-empty-state icon="warning" title="لا توجد مخالفات هنا" /></x-card>
    @else
        <div class="space-y-3">
            @foreach ($violations as $v)
                @php
                    $hoursLeft = $v->status === 'registered' ? now()->diffInHours($v->due_date, false) : null;
                    $total = max(1, $v->occurred_at->diffInMinutes($v->due_date));
                    $pct = $v->status === 'registered' ? max(0, min(100, round(now()->diffInMinutes($v->due_date, false) / $total * 100))) : 0;
                @endphp
                <a href="{{ route('driver.violations.show', $v) }}"
                   class="group block rounded-2xl bg-white p-4 sm:p-5 ring-1 shadow-sm transition duration-200 hover:-translate-y-0.5 hover:shadow-md animate-fade-up {{ $v->status === 'expired' ? 'ring-red-200' : 'ring-slate-200 hover:ring-slate-300' }}"
                   style="animation-delay: {{ $loop->index * 40 }}ms">
                    <div class="flex flex-col sm:flex-row sm:items-center gap-3">
                        <x-plate :number="$v->vehicle?->plate_number" class="self-start group-hover:border-amber-500" />
                        <div class="min-w-0 flex-1">
                            <div class="font-bold text-slate-800">{{ $v->type?->name }}</div>
                            <div class="text-xs text-slate-500"><span dir="ltr">{{ $v->reference_no }}</span> · {{ $v->location }} · {{ $v->occurred_at->format('Y-m-d H:i') }}</div>
                        </div>
                        <div class="flex items-center gap-3">
                            <span class="font-bold tabular-nums">{{ number_format($v->type?->fine_amount) }} دينار</span>
                            <x-violation-status :status="$v->status" />
                        </div>
                    </div>
                    @if ($v->status === 'registered')
                        <div class="mt-3">
                            <div class="flex justify-between text-xs mb-1">
                                <span class="text-slate-500">المدة المتبقية للسداد</span>
                                <b class="{{ $hoursLeft < 24 ? 'text-red-600' : 'text-slate-700' }}">{{ $v->due_date->diffForHumans(null, true) }}</b>
                            </div>
                            <div class="h-1.5 rounded-full bg-slate-100 overflow-hidden">
                                <div class="h-full rounded-full {{ $pct < 33 ? 'bg-red-500' : ($pct < 66 ? 'bg-amber-400' : 'bg-emerald-500') }}" style="width: {{ $pct }}%"></div>
                            </div>
                        </div>
                    @elseif ($v->status === 'expired')
                        <p class="mt-3 text-xs font-semibold text-red-600">انتهت مهلة السداد{{ $v->vehicle?->activeImpoundment ? '، والمركبة محجوزة.' : '، والمركبة مطلوبة للحجز.' }}</p>
                    @endif
                </a>
            @endforeach
        </div>
        {{ $violations->links('partials.pagination') }}
    @endif
</x-app-layout>
