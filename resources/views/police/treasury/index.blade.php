<x-app-layout>
    <x-slot name="header">السجلات</x-slot>

    <x-records-nav current="treasury" />

    {{-- الخزينة اليومية: المبالغ النقدية اللي استلمها الشرطي في يوم معيّن --}}
    <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-3">
        <div>
            <h2 class="text-lg font-bold">خزينتي ليوم {{ $date->format('Y-m-d') }}</h2>
            <p class="text-sm text-slate-500">يجب أن يطابق المبلغ النقدي الذي معك في نهاية اليوم الإجمالي أدناه.</p>
        </div>
        <form method="GET" class="flex items-end gap-2 no-print">
            <div>
                <x-input-label for="date" value="اليوم" />
                <x-text-input id="date" type="date" name="date" :value="$date->format('Y-m-d')" max="{{ today()->format('Y-m-d') }}" />
            </div>
            <x-primary-button>عرض</x-primary-button>
        </form>
    </div>

    <div class="grid grid-cols-2 gap-3 sm:gap-4">
        <div class="rounded-2xl bg-slate-900 p-4 sm:p-5 text-white shadow">
            <div class="text-sm text-slate-300">إجمالي المبالغ المستلمة</div>
            <div class="mt-1 text-2xl sm:text-3xl font-bold">{{ number_format($total, 2) }} <span class="text-base font-semibold">دينار</span></div>
        </div>
        <div class="rounded-2xl bg-white p-4 sm:p-5 ring-1 ring-slate-200 shadow-sm">
            <div class="text-sm text-slate-500">عدد الإيصالات</div>
            <div class="mt-1 text-2xl sm:text-3xl font-bold">{{ $payments->count() }}</div>
        </div>
    </div>

    @if ($payments->isEmpty())
        <x-card><x-empty-state icon="cash" title="لا توجد مبالغ مستلمة في هذا اليوم" text="يظهر هنا كل سداد تسجّله، مع رقم إيصاله ومبلغه." /></x-card>
    @else
        <x-card title="الإيصالات" icon="document" :padded="false">
            {{-- على الجوال: قائمة بطاقات بدل الجدول --}}
            <ul class="sm:hidden divide-y divide-slate-100">
                @foreach ($payments as $p)
                    @php $v = $p['violation']; @endphp
                    <li class="flex items-center gap-3 px-4 py-3">
                        <div class="min-w-0 flex-1">
                            <a href="{{ route('police.violations.show', $v) }}" class="block truncate text-sm font-semibold">{{ $v->type?->name }}</a>
                            <div class="text-xs text-slate-500" dir="ltr">{{ $v->receipt_number }} · {{ $p['at']->format('H:i') }} · {{ $v->vehicle?->plate_number }}</div>
                        </div>
                        <div class="text-end">
                            <div class="font-bold whitespace-nowrap">{{ number_format((float) $v->paid_amount, 2) }} د.ل</div>
                            <a href="{{ route('police.violations.receipt', $v) }}" target="_blank" class="no-print text-xs font-bold text-slate-500">الإيصال</a>
                        </div>
                    </li>
                @endforeach
                <li class="flex justify-between px-4 py-3 bg-slate-50 font-bold"><span>الإجمالي</span><span>{{ number_format($total, 2) }} د.ل</span></li>
            </ul>
            <div class="hidden sm:block overflow-x-auto">
                <table class="w-full text-sm">
                    <thead class="bg-slate-50 text-xs text-slate-500">
                        <tr>
                            <th class="px-4 py-3 text-start font-semibold">رقم الإيصال</th>
                            <th class="px-4 py-3 text-start font-semibold">الوقت</th>
                            <th class="px-4 py-3 text-start font-semibold">المخالفة</th>
                            <th class="px-4 py-3 text-start font-semibold">اللوحة</th>
                            <th class="px-4 py-3 text-end font-semibold">المبلغ</th>
                            <th class="px-4 py-3 no-print"></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($payments as $p)
                            @php $v = $p['violation']; @endphp
                            <tr class="hover:bg-slate-50">
                                <td class="px-4 py-3 font-mono font-semibold" dir="ltr">{{ $v->receipt_number }}</td>
                                <td class="px-4 py-3" dir="ltr">{{ $p['at']->format('H:i') }}</td>
                                <td class="px-4 py-3">
                                    <a href="{{ route('police.violations.show', $v) }}" class="font-semibold hover:underline">{{ $v->type?->name }}</a>
                                    <div class="text-xs text-slate-500" dir="ltr">{{ $v->reference_no }}</div>
                                </td>
                                <td class="px-4 py-3"><x-plate :number="$v->vehicle?->plate_number" /></td>
                                <td class="px-4 py-3 text-end font-bold whitespace-nowrap">{{ number_format((float) $v->paid_amount, 2) }} د.ل</td>
                                <td class="px-4 py-3 no-print">
                                    <a href="{{ route('police.violations.receipt', $v) }}" target="_blank" class="inline-flex items-center gap-1 text-xs font-bold text-slate-600 hover:text-slate-900">
                                        <x-icon name="printer" class="w-4 h-4" /> الإيصال
                                    </a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot class="bg-slate-50 font-bold">
                        <tr>
                            <td colspan="4" class="px-4 py-3">الإجمالي</td>
                            <td class="px-4 py-3 text-end whitespace-nowrap">{{ number_format($total, 2) }} د.ل</td>
                            <td class="no-print"></td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </x-card>

        <button type="button" onclick="window.print()" class="no-print inline-flex items-center gap-2 rounded-xl bg-white px-4 py-2.5 text-sm font-bold text-slate-700 ring-1 ring-slate-200 hover:bg-slate-50">
            <x-icon name="printer" class="w-5 h-5" /> طباعة كشف اليوم
        </button>
    @endif
</x-app-layout>
