<x-app-layout>
    <x-slot name="header">خزائن الشرطة</x-slot>

    {{-- المدير يطّلع فقط: ما يقدرش يسجل أو يعدّل أي سداد --}}
    <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-3">
        <div>
            <h2 class="text-lg font-bold">المبالغ المستلمة يوم {{ $date->format('Y-m-d') }}</h2>
            <p class="text-sm text-slate-500">عرض فقط. كل شرطي يسجّل ما يستلمه نقدًا، ويظهر هنا مجمّعًا حسب الشرطي.</p>
        </div>
        <form method="GET" class="flex items-end gap-2">
            <div>
                <x-input-label for="date" value="اليوم" />
                <x-text-input id="date" type="date" name="date" :value="$date->format('Y-m-d')" max="{{ today()->format('Y-m-d') }}" />
            </div>
            <x-primary-button>عرض</x-primary-button>
        </form>
    </div>

    <div class="grid grid-cols-2 lg:grid-cols-3 gap-3 sm:gap-4">
        <div class="rounded-2xl bg-slate-900 p-4 sm:p-5 text-white shadow">
            <div class="text-sm text-slate-300">إجمالي اليوم</div>
            <div class="mt-1 text-2xl sm:text-3xl font-bold">{{ number_format($total, 2) }} <span class="text-base font-semibold">دينار</span></div>
        </div>
        <div class="rounded-2xl bg-white p-4 sm:p-5 ring-1 ring-slate-200 shadow-sm">
            <div class="text-sm text-slate-500">عدد الإيصالات</div>
            <div class="mt-1 text-2xl sm:text-3xl font-bold">{{ $payments->count() }}</div>
        </div>
        <div class="col-span-2 lg:col-span-1 rounded-2xl bg-white p-4 sm:p-5 ring-1 ring-slate-200 shadow-sm">
            <div class="text-sm text-slate-500">عدد الشرطة المحصّلين</div>
            <div class="mt-1 text-2xl sm:text-3xl font-bold">{{ $groups->count() }}</div>
        </div>
    </div>

    @if ($groups->isEmpty())
        <x-card><x-empty-state icon="cash" title="لا توجد مبالغ مستلمة في هذا اليوم" /></x-card>
    @else
        <div class="space-y-3">
            @foreach ($groups as $g)
                <div x-data="{ open: false }" class="rounded-2xl bg-white ring-1 ring-slate-200 shadow-sm overflow-hidden">
                    <button type="button" @click="open = !open" class="w-full flex items-center gap-3 px-4 sm:px-6 py-4 text-start hover:bg-slate-50 transition" :aria-expanded="open">
                        <span class="flex w-10 h-10 items-center justify-center rounded-full bg-slate-100 text-slate-600"><x-icon name="shield" class="w-5 h-5" /></span>
                        <span class="min-w-0 flex-1">
                            <span class="block font-bold truncate">{{ $g['officer']?->name ?? 'شرطي محذوف' }}</span>
                            <span class="block text-xs text-slate-500">{{ $g['officer']?->policeOfficer?->rank }} · {{ $g['officer']?->policeOfficer?->station }} · {{ $g['payments']->count() }} إيصال</span>
                        </span>
                        <span class="font-bold whitespace-nowrap">{{ number_format($g['total'], 2) }} د.ل</span>
                        <x-icon name="chevron" class="w-5 h-5 text-slate-400 transition" ::class="open ? '-rotate-90' : 'rotate-180'" />
                    </button>
                    <div x-show="open" x-cloak class="border-t border-slate-100 overflow-x-auto">
                        <table class="w-full text-sm">
                            <thead class="bg-slate-50 text-xs text-slate-500">
                                <tr>
                                    <th class="px-4 py-2 text-start font-semibold">رقم الإيصال</th>
                                    <th class="px-4 py-2 text-start font-semibold">الوقت</th>
                                    <th class="px-4 py-2 text-start font-semibold">المخالفة</th>
                                    <th class="px-4 py-2 text-start font-semibold">اللوحة</th>
                                    <th class="px-4 py-2 text-end font-semibold">المبلغ</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                @foreach ($g['payments'] as $p)
                                    @php $v = $p['violation']; @endphp
                                    <tr>
                                        <td class="px-4 py-2 font-mono" dir="ltr">{{ $v->receipt_number }}</td>
                                        <td class="px-4 py-2" dir="ltr">{{ $p['at']->format('H:i') }}</td>
                                        <td class="px-4 py-2"><a href="{{ route('admin.violations.show', $v) }}" class="hover:underline">{{ $v->type?->name }}</a> <span class="text-xs text-slate-500" dir="ltr">{{ $v->reference_no }}</span></td>
                                        <td class="px-4 py-2" dir="ltr">{{ $v->vehicle?->plate_number }}</td>
                                        <td class="px-4 py-2 text-end font-semibold whitespace-nowrap">{{ number_format((float) $v->paid_amount, 2) }} د.ل</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            @endforeach
        </div>
    @endif
</x-app-layout>
