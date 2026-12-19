<x-app-layout>
    <x-slot name="header">
        <a href="{{ route('admin.reports.index') }}" class="text-slate-400 hover:text-slate-600">البلاغات</a>
        <span class="text-slate-300 mx-1">/</span>
        <span dir="ltr">{{ $report->reference_no }}</span>
    </x-slot>

    @php
        $L = \App\Support\Labels::class;
        $dotColors = ['new' => 'bg-blue-500', 'under_review' => 'bg-amber-400', 'forwarded' => 'bg-purple-500', 'accepted' => 'bg-emerald-500', 'rejected' => 'bg-red-500', 'closed' => 'bg-slate-500'];
    @endphp

    {{-- الترتيب: على الجوال التفاصيل ثم الإجراء ثم الصور والمسار، وعلى الكمبيوتر الإجراء عمود جانبي --}}
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-4 items-start">
        {{-- تفاصيل البلاغ --}}
        <div class="lg:col-span-2 lg:row-start-1">
            @include('reports._details')
        </div>

        {{-- الإجراءات والأطراف --}}
        <div class="space-y-4 lg:col-start-3 lg:row-start-1 lg:row-span-2 lg:sticky lg:top-20">
            <x-card title="الإجراء" icon="hand">
                @if ($report->status === 'new')
                    <p class="text-sm text-slate-600 mb-4">لم يستلم أحد هذا البلاغ بعد. عند استلامه يصبح من مسؤوليتك، ويمكنك اتخاذ القرار فيه أو إحالته إلى شرطي.</p>
                    <form method="POST" action="{{ route('admin.reports.take', $report) }}">
                        @csrf
                        <x-primary-button class="w-full py-3 hover:!bg-amber-500 hover:!text-slate-900"><x-icon name="hand" class="w-5 h-5" /> استلام البلاغ</x-primary-button>
                    </form>

                @elseif ($isMine && $report->status === 'under_review')
                    <div x-data="{ mode: @js($errors->has('officer_id') ? 'forward' : 'decide') }">
                        <div class="grid grid-cols-2 gap-1 rounded-xl bg-slate-100 p-1 mb-4 text-sm font-semibold">
                            <button type="button" @click="mode = 'decide'" :class="mode === 'decide' ? 'bg-white shadow text-slate-900' : 'text-slate-500 hover:text-slate-800'" class="rounded-lg py-2 transition">معالجته بنفسي</button>
                            <button type="button" @click="mode = 'forward'" :class="mode === 'forward' ? 'bg-white shadow text-slate-900' : 'text-slate-500 hover:text-slate-800'" class="rounded-lg py-2 transition">إحالته إلى شرطي</button>
                        </div>

                        {{-- القرار --}}
                        <form x-show="mode === 'decide'" x-transition method="POST" action="{{ route('admin.reports.decide', $report) }}" class="space-y-3" x-data="{ d: @js(old('decision', 'accepted')) }">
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
                                <x-input-label for="note" value="سبب القرار (يُرسل إلى المواطن)" required />
                                <x-textarea id="note" name="note" placeholder="مثال: تم إبلاغ جهاز الطرق لصيانة الحفرة.">{{ old('note') }}</x-textarea>
                                <x-input-error :messages="$errors->get('note')" />
                            </div>
                            <x-primary-button class="w-full">حفظ القرار</x-primary-button>
                        </form>

                        {{-- التحويل --}}
                        <form x-show="mode === 'forward'" x-transition x-cloak method="POST" action="{{ route('admin.reports.forward', $report) }}" class="space-y-3">
                            @csrf
                            <p class="text-xs text-slate-500">مرتبون حسب: شرطة المنطقة نفسها أولًا، ثم الأقل بلاغات مفتوحة.</p>
                            <div class="space-y-2 max-h-72 overflow-y-auto -mx-1 px-1">
                                @forelse ($officers as $officer)
                                    <label class="group flex cursor-pointer items-center gap-3 rounded-xl p-3 ring-1 ring-slate-200 transition hover:ring-slate-300 hover:bg-slate-50 has-[:checked]:ring-2 has-[:checked]:ring-slate-900 has-[:checked]:bg-slate-50">
                                        <input type="radio" name="officer_id" value="{{ $officer->user_id }}" @checked(old('officer_id', $loop->first ? $officer->user_id : null) == $officer->user_id) class="text-slate-900 focus:ring-slate-800">
                                        <span class="min-w-0 flex-1">
                                            <span class="block text-sm font-bold">{{ $officer->user->name }}</span>
                                            <span class="block text-xs text-slate-500">{{ $officer->rank }} · {{ $officer->station }}</span>
                                        </span>
                                        <span class="flex flex-col items-end gap-1">
                                            @if ($officer->station === $report->area)<x-badge color="green">المنطقة نفسها</x-badge>@endif
                                            <span class="text-[11px] text-slate-400">{{ $officer->open_reports }} مفتوح</span>
                                        </span>
                                    </label>
                                @empty
                                    <p class="text-sm text-slate-500">لا يوجد شرطة مفعّلون في النظام.</p>
                                @endforelse
                            </div>
                            <x-input-error :messages="$errors->get('officer_id')" />
                            <div>
                                <x-input-label for="fnote" value="ملاحظة للشرطي" />
                                <x-textarea id="fnote" name="note" rows="2" placeholder="اختياري">{{ old('note') }}</x-textarea>
                            </div>
                            <x-primary-button class="w-full" :disabled="$officers->isEmpty()"><x-icon name="send" class="w-5 h-5 rtl:-scale-x-100" /> إحالة</x-primary-button>
                        </form>
                    </div>

                @elseif ($isMine && in_array($report->status, ['accepted', 'rejected']) && ! $report->assigned_officer_id)
                    <p class="text-sm text-slate-600 mb-4">اتخذت قرارك في البلاغ. أغلقه عند الانتهاء من التعامل معه، وسيصل تنبيه إلى المواطن.</p>
                    <form method="POST" action="{{ route('admin.reports.close', $report) }}" onsubmit="return confirm('إغلاق البلاغ نهائيًا؟')">
                        @csrf
                        <x-primary-button class="w-full"><x-icon name="archive" class="w-5 h-5" /> إغلاق البلاغ</x-primary-button>
                    </form>

                @elseif ($report->status === 'forwarded')
                    <div class="flex items-start gap-3 rounded-xl bg-purple-50 p-4 text-sm text-purple-900 ring-1 ring-purple-200">
                        <x-icon name="send" class="w-5 h-5 mt-0.5" />
                        <p>البلاغ لدى الشرطي <b>{{ $report->officer?->user->name }}</b>، وأصبح القرار والإغلاق من مسؤوليته.</p>
                    </div>

                @elseif ($report->status === 'closed')
                    <div class="flex items-start gap-3 rounded-xl bg-slate-50 p-4 text-sm text-slate-700 ring-1 ring-slate-200">
                        <x-icon name="archive" class="w-5 h-5 mt-0.5" />
                        <p>البلاغ مغلق، ولا يوجد إجراء مطلوب.</p>
                    </div>

                @else
                    <div class="flex items-start gap-3 rounded-xl bg-amber-50 p-4 text-sm text-amber-900 ring-1 ring-amber-200">
                        <x-icon name="user" class="w-5 h-5 mt-0.5" />
                        <p>
                            @if ($report->assigned_officer_id)
                                البلاغ لدى الشرطي <b>{{ $report->officer?->user->name }}</b>.
                            @else
                                يعالجه المدير <b>{{ $report->handler?->user->name }}</b>، والإجراء من مسؤوليته.
                            @endif
                        </p>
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
