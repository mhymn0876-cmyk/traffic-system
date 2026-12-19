<x-app-layout>
    <x-slot name="header">
        <a href="{{ route('police.reports.index') }}" class="text-slate-400 hover:text-slate-600">البلاغات المحالة</a>
        <span class="text-slate-300 mx-1">/</span><span dir="ltr">{{ $report->reference_no }}</span>
    </x-slot>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-4 items-start">
        <div class="lg:col-span-2 lg:row-start-1">
            @include('reports._details')
        </div>

        <div class="space-y-4 lg:col-start-3 lg:row-start-1 lg:row-span-2 lg:sticky lg:top-20">
            <x-card title="الإجراء" icon="hand">
                @if ($report->status === 'forwarded')
                    @php $note = $report->statusHistory->where('new_status', 'forwarded')->last()?->note; @endphp
                    @if ($note)
                        <div class="mb-4 rounded-xl bg-purple-50 p-3 text-sm text-purple-900 ring-1 ring-purple-200">
                            <b>ملاحظة المدير:</b> {{ $note }}
                        </div>
                    @endif
                    <p class="text-sm text-slate-600 mb-3">بعد النزول الميداني سجّل النتيجة، ويُرسل القرار وسببه إلى المواطن.</p>
                    <form method="POST" action="{{ route('police.reports.decide', $report) }}" class="space-y-3" x-data="{ d: @js(old('decision', 'accepted')) }">
                        @csrf
                        <div class="grid grid-cols-2 gap-2">
                            <label class="cursor-pointer rounded-xl p-3 text-center ring-1 transition" :class="d === 'accepted' ? 'ring-2 ring-emerald-500 bg-emerald-50 text-emerald-800' : 'ring-slate-200 hover:bg-slate-50'">
                                <input type="radio" name="decision" value="accepted" x-model="d" class="sr-only">
                                <x-icon name="check" class="w-6 h-6 mx-auto mb-1" /><span class="text-sm font-bold">قبول</span>
                            </label>
                            <label class="cursor-pointer rounded-xl p-3 text-center ring-1 transition" :class="d === 'rejected' ? 'ring-2 ring-red-500 bg-red-50 text-red-800' : 'ring-slate-200 hover:bg-slate-50'">
                                <input type="radio" name="decision" value="rejected" x-model="d" class="sr-only">
                                <x-icon name="x-circle" class="w-6 h-6 mx-auto mb-1" /><span class="text-sm font-bold">رفض</span>
                            </label>
                        </div>
                        <div>
                            <x-input-label for="note" value="نتيجة النزول الميداني" required />
                            <x-textarea id="note" name="note" placeholder="مثال: تم تنظيم السير ورفع المركبات من الطريق.">{{ old('note') }}</x-textarea>
                            <x-input-error :messages="$errors->get('note')" />
                        </div>
                        <x-primary-button class="w-full">حفظ القرار</x-primary-button>
                    </form>

                @elseif (in_array($report->status, ['accepted', 'rejected']))
                    <p class="text-sm text-slate-600 mb-4">تم تسجيل قرارك. أغلق البلاغ عند الانتهاء من التعامل معه.</p>
                    <form method="POST" action="{{ route('police.reports.close', $report) }}" onsubmit="return confirm('إغلاق البلاغ نهائيًا؟')">
                        @csrf
                        <x-primary-button class="w-full"><x-icon name="archive" class="w-5 h-5" /> إغلاق البلاغ</x-primary-button>
                    </form>
                @else
                    <div class="flex items-start gap-3 rounded-xl bg-slate-50 p-4 text-sm text-slate-700 ring-1 ring-slate-200">
                        <x-icon name="archive" class="w-5 h-5 mt-0.5" /><p>البلاغ مغلق، ولا يوجد إجراء مطلوب.</p>
                    </div>
                @endif
            </x-card>

            @include('reports._parties')
        </div>

        <div class="lg:col-span-2 lg:row-start-2 space-y-4">
            @include('reports._history')
        </div>
    </div>
</x-app-layout>
