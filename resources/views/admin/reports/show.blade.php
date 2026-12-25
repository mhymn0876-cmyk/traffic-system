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
                    <p class="text-sm text-slate-600 mb-4">لم يستلم أحد هذا البلاغ بعد. عند استلامه يصبح من مسؤوليتك، ثم تحيله إلى المرور أو إلى الأشغال العامة.</p>
                    <form method="POST" action="{{ route('admin.reports.take', $report) }}">
                        @csrf
                        <x-primary-button class="w-full py-3 hover:!bg-amber-500 hover:!text-slate-900"><x-icon name="hand" class="w-5 h-5" /> استلام البلاغ</x-primary-button>
                    </form>

                @elseif ($isMine && $report->status === 'under_review')
                    @php $pwDone = $report->public_works_referred_at !== null; @endphp
                    @if ($pwDone)
                        <div class="mb-4 flex items-start gap-3 rounded-xl bg-orange-50 p-3 text-sm text-orange-900 ring-1 ring-orange-200">
                            <x-icon name="wrench" class="w-5 h-5 mt-0.5" />
                            <p>أُحيل البلاغ إلى {{ config('traffic.public_works_name') }} في {{ $report->public_works_referred_at->format('Y-m-d H:i') }}. بعد انتهاء الصيانة اتخذ القرار وأغلق البلاغ، أو أحِله للمرور إن احتاج تنظيم السير.</p>
                        </div>
                    @endif
                    {{-- قبل الإحالة: خياران فقط (للمرور أو للأشغال العامة). بعد الإحالة للأشغال وحدها: المدير يقرر ويغلق بعد الصيانة، أو يحيله للمرور --}}
                    <div x-data="{ mode: @js($pwDone ? (old('officer_id') ? 'forward' : 'decide') : (old('also_police') !== null ? 'works' : 'forward')) }">
                        <div class="grid grid-cols-2 gap-1 rounded-xl bg-slate-100 p-1 mb-4 text-xs sm:text-sm font-semibold">
                            @if ($pwDone)
                                <button type="button" @click="mode = 'decide'" :class="mode === 'decide' ? 'bg-white shadow text-slate-900' : 'text-slate-500 hover:text-slate-800'" class="rounded-lg py-2 transition">إنهاء بعد الصيانة</button>
                            @endif
                            <button type="button" @click="mode = 'forward'" :class="mode === 'forward' ? 'bg-white shadow text-slate-900' : 'text-slate-500 hover:text-slate-800'" class="rounded-lg py-2 transition">إحالة للمرور</button>
                            @unless ($pwDone)
                                <button type="button" @click="mode = 'works'" :class="mode === 'works' ? 'bg-white shadow text-slate-900' : 'text-slate-500 hover:text-slate-800'" class="rounded-lg py-2 transition">إحالة للأشغال العامة</button>
                            @endunless
                        </div>

                        {{-- القرار: للبلاغ المحال إلى الأشغال العامة وحدها --}}
                        @if ($pwDone)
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
                                <x-textarea id="note" name="note" placeholder="مثال: أنهى جهاز الأشغال العامة صيانة الحفرة.">{{ old('note') }}</x-textarea>
                                <x-input-error :messages="$errors->get('note')" />
                            </div>
                            <x-primary-button class="w-full">حفظ القرار</x-primary-button>
                        </form>
                        @endif

                        {{-- التحويل --}}
                        <form x-show="mode === 'forward'" x-transition @if ($pwDone) x-cloak @endif method="POST" action="{{ route('admin.reports.forward', $report) }}" class="space-y-3">
                            @csrf
                            <p class="text-xs text-slate-500">مرتبون حسب: شرطة المنطقة نفسها أولًا، ثم الأقل بلاغات مفتوحة.</p>
                            @include('admin.reports._officers')
                            <x-input-error :messages="$errors->get('officer_id')" />
                            <div>
                                <x-input-label for="fnote" value="ملاحظة للشرطي" />
                                <x-textarea id="fnote" name="note" rows="2" placeholder="اختياري">{{ old('note') }}</x-textarea>
                            </div>
                            <x-primary-button class="w-full" :disabled="$officers->isEmpty()"><x-icon name="send" class="w-5 h-5 rtl:-scale-x-100" /> إحالة للمرور</x-primary-button>
                        </form>

                        {{-- الإحالة إلى الأشغال العامة، والمرور معها اختياريًا --}}
                        @unless ($pwDone)
                        <form x-show="mode === 'works'" x-transition x-cloak method="POST" action="{{ route('admin.reports.public-works', $report) }}" class="space-y-3"
                              x-data="{ police: @js((bool) old('also_police')) }">
                            @csrf
                            <p class="text-xs text-slate-500">للأعطال التي تحتاج صيانة، مثل الحفر والعوائق والإشارات المعطلة. {{ config('traffic.public_works_name') }} جهة خارجية ليس لها حساب في النظام.</p>
                            <label class="flex cursor-pointer items-center gap-3 rounded-xl p-3 ring-1 ring-slate-200 transition hover:bg-slate-50 has-[:checked]:ring-2 has-[:checked]:ring-slate-900">
                                <input type="checkbox" name="also_police" value="1" x-model="police" class="rounded text-slate-900 focus:ring-slate-800">
                                <span class="min-w-0 flex-1">
                                    <span class="block text-sm font-bold">إحالة للمرور أيضًا</span>
                                    <span class="block text-xs text-slate-500">لتنظيم حركة السير في الموقع أثناء الصيانة</span>
                                </span>
                            </label>
                            <div x-show="police" x-transition x-cloak class="space-y-2">
                                <p class="text-xs text-slate-500">مرتبون حسب: شرطة المنطقة نفسها أولًا، ثم الأقل بلاغات مفتوحة.</p>
                                @include('admin.reports._officers')
                                <x-input-error :messages="$errors->get('officer_id')" />
                            </div>
                            <div>
                                <x-input-label for="wnote" value="ملاحظة" />
                                <x-textarea id="wnote" name="note" rows="2" placeholder="اختياري">{{ old('note') }}</x-textarea>
                            </div>
                            <x-primary-button class="w-full"><x-icon name="wrench" class="w-5 h-5" /> <span x-text="police ? 'إحالة للأشغال العامة والمرور' : 'إحالة للأشغال العامة'">إحالة للأشغال العامة</span></x-primary-button>
                        </form>
                        @endunless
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
                        <p>البلاغ لدى الشرطي <b>{{ $report->officer?->user->name }}</b>@if ($report->public_works_referred_at) ومُحال أيضًا إلى {{ config('traffic.public_works_name') }}@endif، وأصبح القرار والإغلاق من مسؤوليته.</p>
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
