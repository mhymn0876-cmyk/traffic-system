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
            <x-card>
                <div class="flex items-start gap-4">
                    <x-report-type-icon :type="$report->type" size="w-14 h-14" />
                    <div class="min-w-0 flex-1">
                        <div class="flex flex-wrap items-center gap-2">
                            <h2 class="text-lg sm:text-xl font-bold">{{ $L::reportType($report->type) }}</h2>
                            <x-report-status :status="$report->status" />
                        </div>
                        <p class="text-sm text-slate-400 font-mono" dir="ltr" style="text-align:right">{{ $report->reference_no }}</p>
                    </div>
                </div>

                <p class="mt-5 text-slate-700 leading-loose whitespace-pre-line">{{ $report->description }}</p>

                <dl class="mt-5 grid grid-cols-1 sm:grid-cols-2 gap-3 text-sm">
                    @foreach ([
                        ['map', 'المنطقة', $report->area],
                        ['map', 'المكان', $report->location],
                        ['clock', 'وقت الحادثة', $report->occurred_at?->format('Y-m-d H:i')],
                        ['clock', 'وقت الإرسال', $report->created_at->format('Y-m-d H:i').' ('.$report->created_at->diffForHumans().')'],
                    ] as [$icon, $label, $value])
                        <div class="flex items-start gap-3 rounded-xl bg-slate-50 p-3 transition hover:bg-slate-100">
                            <x-icon :name="$icon" class="w-5 h-5 text-slate-400 mt-0.5" />
                            <div>
                                <dt class="text-xs text-slate-500">{{ $label }}</dt>
                                <dd class="font-semibold text-slate-800">{{ $value }}</dd>
                            </div>
                        </div>
                    @endforeach
                </dl>

                @if ($report->decision_note)
                    <div class="mt-4 rounded-xl p-4 text-sm {{ $report->status === 'rejected' ? 'bg-red-50 text-red-800 ring-1 ring-red-200' : 'bg-emerald-50 text-emerald-800 ring-1 ring-emerald-200' }}">
                        <b>سبب القرار:</b> {{ $report->decision_note }}
                    </div>
                @endif
            </x-card>
        </div>

        {{-- الإجراءات والأطراف --}}
        <div class="space-y-4 lg:col-start-3 lg:row-start-1 lg:row-span-2 lg:sticky lg:top-20">
            <x-card title="الإجراء" icon="hand">
                @if ($report->status === 'new')
                    <p class="text-sm text-slate-600 mb-4">البلاغ لسه ما استلمهاش حد. لما تستلمه يصير عندك، وتقدر تقرر فيه أو تحوّله لشرطي.</p>
                    <form method="POST" action="{{ route('admin.reports.take', $report) }}">
                        @csrf
                        <x-primary-button class="w-full py-3 hover:!bg-amber-500 hover:!text-slate-900"><x-icon name="hand" class="w-5 h-5" /> استلام البلاغ</x-primary-button>
                    </form>

                @elseif ($isMine && $report->status === 'under_review')
                    <div x-data="{ mode: @js($errors->has('officer_id') ? 'forward' : 'decide') }">
                        <div class="grid grid-cols-2 gap-1 rounded-xl bg-slate-100 p-1 mb-4 text-sm font-semibold">
                            <button type="button" @click="mode = 'decide'" :class="mode === 'decide' ? 'bg-white shadow text-slate-900' : 'text-slate-500 hover:text-slate-800'" class="rounded-lg py-2 transition">أتصرف فيه بنفسي</button>
                            <button type="button" @click="mode = 'forward'" :class="mode === 'forward' ? 'bg-white shadow text-slate-900' : 'text-slate-500 hover:text-slate-800'" class="rounded-lg py-2 transition">أحوّله لشرطي</button>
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
                                <x-input-label for="note" value="سبب القرار (يوصل للمواطن)" required />
                                <x-textarea id="note" name="note" placeholder="مثلًا: تم إبلاغ جهاز الطرق لصيانة الحفرة.">{{ old('note') }}</x-textarea>
                                <x-input-error :messages="$errors->get('note')" />
                            </div>
                            <x-primary-button class="w-full">حفظ القرار</x-primary-button>
                        </form>

                        {{-- التحويل --}}
                        <form x-show="mode === 'forward'" x-transition x-cloak method="POST" action="{{ route('admin.reports.forward', $report) }}" class="space-y-3">
                            @csrf
                            <p class="text-xs text-slate-500">مرتّبين: شرطة نفس المنطقة أولًا، ثم الأقل بلاغات مفتوحة.</p>
                            <div class="space-y-2 max-h-72 overflow-y-auto -mx-1 px-1">
                                @forelse ($officers as $officer)
                                    <label class="group flex cursor-pointer items-center gap-3 rounded-xl p-3 ring-1 ring-slate-200 transition hover:ring-slate-300 hover:bg-slate-50 has-[:checked]:ring-2 has-[:checked]:ring-slate-900 has-[:checked]:bg-slate-50">
                                        <input type="radio" name="officer_id" value="{{ $officer->user_id }}" @checked(old('officer_id', $loop->first ? $officer->user_id : null) == $officer->user_id) class="text-slate-900 focus:ring-slate-800">
                                        <span class="min-w-0 flex-1">
                                            <span class="block text-sm font-bold">{{ $officer->user->name }}</span>
                                            <span class="block text-xs text-slate-500">{{ $officer->rank }} · {{ $officer->station }}</span>
                                        </span>
                                        <span class="flex flex-col items-end gap-1">
                                            @if ($officer->station === $report->area)<x-badge color="green">نفس المنطقة</x-badge>@endif
                                            <span class="text-[11px] text-slate-400">{{ $officer->open_reports }} مفتوح</span>
                                        </span>
                                    </label>
                                @empty
                                    <p class="text-sm text-slate-500">ما فيش شرطة مفعّلين في النظام.</p>
                                @endforelse
                            </div>
                            <x-input-error :messages="$errors->get('officer_id')" />
                            <div>
                                <x-input-label for="fnote" value="ملاحظة للشرطي" />
                                <x-textarea id="fnote" name="note" rows="2" placeholder="اختياري">{{ old('note') }}</x-textarea>
                            </div>
                            <x-primary-button class="w-full" :disabled="$officers->isEmpty()"><x-icon name="send" class="w-5 h-5 rtl:-scale-x-100" /> تحويل</x-primary-button>
                        </form>
                    </div>

                @elseif ($isMine && in_array($report->status, ['accepted', 'rejected']) && ! $report->assigned_officer_id)
                    <p class="text-sm text-slate-600 mb-4">قررت في البلاغ. لما تخلص التعامل معاه أغلقه، ويوصل للمواطن تنبيه.</p>
                    <form method="POST" action="{{ route('admin.reports.close', $report) }}" onsubmit="return confirm('إغلاق البلاغ نهائيًا؟')">
                        @csrf
                        <x-primary-button class="w-full"><x-icon name="archive" class="w-5 h-5" /> إغلاق البلاغ</x-primary-button>
                    </form>

                @elseif ($report->status === 'forwarded')
                    <div class="flex items-start gap-3 rounded-xl bg-purple-50 p-4 text-sm text-purple-900 ring-1 ring-purple-200">
                        <x-icon name="send" class="w-5 h-5 mt-0.5" />
                        <p>البلاغ عند الشرطي <b>{{ $report->officer?->user->name }}</b>. القرار والإغلاق صاروا عنده.</p>
                    </div>

                @elseif ($report->status === 'closed')
                    <div class="flex items-start gap-3 rounded-xl bg-slate-50 p-4 text-sm text-slate-700 ring-1 ring-slate-200">
                        <x-icon name="archive" class="w-5 h-5 mt-0.5" />
                        <p>البلاغ مغلق، وما فيش إجراء مطلوب.</p>
                    </div>

                @else
                    <div class="flex items-start gap-3 rounded-xl bg-amber-50 p-4 text-sm text-amber-900 ring-1 ring-amber-200">
                        <x-icon name="user" class="w-5 h-5 mt-0.5" />
                        <p>
                            @if ($report->assigned_officer_id)
                                البلاغ عند الشرطي <b>{{ $report->officer?->user->name }}</b>.
                            @else
                                يعالجه المدير <b>{{ $report->handler?->user->name }}</b>، فالإجراء عنده.
                            @endif
                        </p>
                    </div>
                @endif
            </x-card>

            <x-card title="الأطراف" icon="users">
                <ul class="space-y-3 text-sm">
                    @foreach ([
                        ['المبلّغ', $report->reporter?->user, $report->reporter?->user?->phone, 'blue'],
                        ['المدير المسؤول', $report->handler?->user, null, 'amber'],
                        ['الشرطي', $report->officer?->user, $report->officer ? $report->officer->rank.' · '.$report->officer->station : null, 'purple'],
                    ] as [$role, $person, $extra, $color])
                        <li class="flex items-center gap-3 rounded-lg p-2 -m-2 transition hover:bg-slate-50">
                            <span class="flex w-9 h-9 shrink-0 items-center justify-center rounded-full font-bold
                                {{ ['blue' => 'bg-blue-100 text-blue-700', 'amber' => 'bg-amber-100 text-amber-700', 'purple' => 'bg-purple-100 text-purple-700'][$color] }}">
                                {{ $person ? mb_substr($person->name, 0, 1) : '—' }}
                            </span>
                            <span class="min-w-0">
                                <span class="block text-xs text-slate-500">{{ $role }}</span>
                                <span class="block font-semibold truncate">{{ $person?->name ?? 'لسه ما فيش' }}</span>
                                @if ($extra)<span class="block text-xs text-slate-400" dir="auto">{{ $extra }}</span>@endif
                            </span>
                        </li>
                    @endforeach
                </ul>
            </x-card>
        </div>

        <div class="lg:col-span-2 lg:row-start-2 space-y-4">
            {{-- الصور --}}
            <x-card title="الصور المرفقة" icon="photo" x-data="{ img: null }">
                @if ($report->attachments->isEmpty())
                    <p class="text-sm text-slate-500">المواطن ما رفقش صور مع البلاغ.</p>
                @else
                    <div class="grid grid-cols-2 sm:grid-cols-3 gap-3">
                        @foreach ($report->attachments as $file)
                            <button type="button" @click="img = @js(Storage::url($file->file_path))" class="group relative aspect-video overflow-hidden rounded-xl ring-1 ring-slate-200">
                                <img src="{{ Storage::url($file->file_path) }}" alt="صورة مرفقة {{ $loop->iteration }}" class="h-full w-full object-cover transition duration-300 group-hover:scale-110" loading="lazy">
                                <span class="absolute inset-0 bg-black/0 group-hover:bg-black/20 transition flex items-center justify-center">
                                    <x-icon name="eye" class="w-7 h-7 text-white opacity-0 group-hover:opacity-100 transition" />
                                </span>
                            </button>
                        @endforeach
                    </div>
                    <div x-show="img" x-cloak x-transition.opacity @click="img = null" @keydown.escape.window="img = null" class="fixed inset-0 z-[60] flex items-center justify-center bg-black/80 p-4">
                        <img :src="img" alt="" class="max-h-full max-w-full rounded-xl shadow-2xl">
                    </div>
                @endif
            </x-card>

            {{-- التسلسل الزمني --}}
            <x-card title="مسار البلاغ" icon="clock">
                <ol class="relative ms-3 border-s-2 border-slate-100 space-y-5">
                    @foreach ($report->statusHistory as $h)
                        <li class="relative ps-6 group animate-fade-up" style="animation-delay: {{ $loop->index * 60 }}ms">
                            <span class="absolute -start-[9px] top-1 w-4 h-4 rounded-full ring-4 ring-white {{ $dotColors[$h->new_status] ?? 'bg-slate-400' }} transition group-hover:scale-125"></span>
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="font-semibold">{{ $L::reportStatus($h->new_status) }}</span>
                                <span class="text-xs text-slate-400">{{ \Illuminate\Support\Carbon::parse($h->created_at)->format('Y-m-d H:i') }}</span>
                            </div>
                            @if ($h->note)<p class="text-sm text-slate-600 mt-0.5">{{ $h->note }}</p>@endif
                        </li>
                    @endforeach
                </ol>
            </x-card>
        </div>

    </div>
</x-app-layout>
