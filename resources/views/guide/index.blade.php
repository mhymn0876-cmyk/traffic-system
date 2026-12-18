<x-app-layout>
    <x-slot name="header">الإرشادات</x-slot>

    @php
        $hours = config('traffic.report_handling_reminder_hours');
        $days  = config('traffic.violation_payment_days');

        // خطوات الاستخدام لكل نوع مستخدم
        $steps = [
            'citizen' => [
                ['plus', 'أرسل بلاغ', 'من «بلاغ جديد» اختار نوع المشكلة والمنطقة، واكتب المكان والوصف، وارفق صور لو تقدر.'],
                ['document', 'تابع بلاغك', 'من «بلاغاتي» تشوف حالة كل بلاغ ومساره خطوة بخطوة، وأي تغيير يوصلك عليه تنبيه.'],
                ['id', 'اربط هويتك', 'لو عندك رخصة قيادة، اربط رقمك الوطني ورقم الرخصة باش تظهرلك رخصتك ومركباتك ومخالفاتك.'],
                ['bell', 'راقب التنبيهات', 'الجرس فوق يوريك عدد التنبيهات الجديدة، واضغط على التنبيه يفتحلك البلاغ المرتبط بيه.'],
            ],
            'driver' => [
                ['truck', 'رخصتك ومركباتك', 'من «رخصتي ومركباتي» تشوف تاريخ انتهاء رخصتك والمركبات المسجلة باسمك.'],
                ['warning', 'مخالفاتك', "من «مخالفاتي» تشوف كل مخالفة والمدة الباقية لسدادها. عندك {$days} أيام من تاريخ المخالفة."],
                ['lock', 'تجنّب الحجز', "لو عدّت {$days} أيام بدون سداد، المخالفة تنتهي مدتها والمركبة تنطلب للحجز."],
                ['plus', 'بلّغ عن مشكلة', 'تقدر ترسل بلاغات وتتابعها زي أي مواطن.'],
            ],
            'police' => [
                ['inbox', 'البلاغات المحوّلة', 'المدير يحوّلك البلاغات اللي تحتاج نزول ميداني في منطقتك. قرر فيها (قبول أو رفض مع السبب) ثم أغلقها.'],
                ['pencil', 'تحرير مخالفة', 'دخّل رقم اللوحة، والنظام يجيب بيانات المركبة من منظومة التسجيل، بعدها اختار نوع المخالفة والمكان.'],
                ['check', 'تسجيل السداد', 'السداد يصير في مكتب المرور، وانت تسجّله في النظام باش تتقفل المخالفة.'],
                ['lock', 'الحجز والإفراج', 'المركبات اللي مخالفاتها انتهت مدتها تظهر في «الحجز». سجّل مكان الحجز، وما يتفرجش عنها إلا بعد السداد.'],
            ],
            'admin' => [
                ['inbox', 'استلم البلاغ', "البلاغ الجديد يظهر لكل المدراء، وأول واحد يستلمه يصير مسؤول عليه. لو عدّت {$hours} ساعات بدون استلام، يوصل تذكير للكل."],
                ['hand', 'تصرّف أو حوّل', 'المشاكل اللي ما تحتاجش نزول (حفرة، إشارة معطلة) قرر فيها بنفسك. الحوادث والازدحام حوّلها لشرطي المنطقة.'],
                ['users', 'إدارة الحسابات', 'من «المستخدمون» تنشئ حسابات الشرطة والمدراء، وتعدّلها، وتوقف أي حساب.'],
                ['chart', 'التقارير والسجل', 'من «التقارير» تشوف إحصائيات أي فترة وتصدّرها، ومن «سجل الإجراءات» تراجع مين عمل شنو ومتى.'],
            ],
        ];

        $faq = [
            'citizen' => [
                ['كم ياخذ البلاغ وقت باش يتعالج؟', "البلاغ يستلمه مدير النظام عادةً خلال {$hours} ساعات، وبعدها يتصرف فيه أو يحوّله لشرطي. كل خطوة توصلك عليها تنبيه."],
                ['ليش انرفض بلاغي؟', 'سبب الرفض مكتوب في صفحة البلاغ. غالبًا يكون البلاغ مكرر أو المشكلة مش من اختصاص المرور.'],
                ['نقدر نعدّل البلاغ بعد ما نرسله؟', 'لا. لو فيه معلومة ناقصة، ارسل بلاغ جديد واذكر فيه رقم البلاغ القديم.'],
                ['ليش ما نقدرش نعدّل رقمي الوطني؟', 'الرقم الوطني يتسجّل مرة وحدة عند ربط الهوية ويتأكد من منظومة تسجيل المركبات، فما ينفعش يتغير من حسابك.'],
            ],
            'driver' => [
                ['كيف نسدد المخالفة؟', 'السداد مش إلكتروني. امشي لمكتب المرور ومعاك رقم المخالفة، والشرطي يسجّل السداد في النظام.'],
                ['شن يصير لو ما سددتش في الوقت؟', "بعد {$days} أيام المخالفة تتحول لـ«انتهت مدتها»، والمركبة تنطلب للحجز، ويوصلك تنبيه."],
                ['مركبتي جديدة وما ظهرتش؟', 'بيانات المركبات تتحدث من منظومة التسجيل كل ما تفتح صفحة «رخصتي ومركباتي».'],
                ['رخصتي قربت تنتهي؟', 'يوصلك تنبيه قبل 30 يوم من انتهائها، وتجديدها يكون من جهة الترخيص.'],
            ],
            'police' => [
                ['البلاغ المحوّل لي مش في منطقتي؟', 'المدير يختار شرطة نفس المنطقة أولًا، لكن لو ما فيش حد متاح ممكن يحوّله لمنطقة قريبة. تقدر ترفضه مع ذكر السبب.'],
                ['اللوحة مش موجودة في النظام؟', 'النظام يدوّر عليها في منظومة التسجيل ويحفظها. لو ما لقاهاش، تأكد من الرقم.'],
                ['نقدر نلغي مخالفة حررتها غلط؟', 'تواصل مع مدير النظام، وكل تعديل يتسجّل في سجل الإجراءات.'],
            ],
            'admin' => [
                ['مدير ثاني استلم البلاغ قبلي؟', 'أول واحد يضغط «استلام» ياخذه، والثاني تطلعله رسالة إن البلاغ عند مدير آخر.'],
                ['متى نحوّل البلاغ لشرطي؟', 'لما يحتاج نزول ميداني: حادث، ازدحام، أو مركبة متروكة في مكان خطر. القائمة ترتّب شرطة نفس المنطقة أولًا.'],
                ['نقدر نوقف حسابي؟', 'لا. النظام يمنع المدير من إيقاف حسابه، باش ما يتقفلش النظام على الكل.'],
                ['نقدر نمسح إجراء من السجل؟', 'لا. سجل الإجراءات للعرض فقط وما يتعدّلش، لأنه هو المرجع عند أي مراجعة.'],
            ],
        ];

        $tips = [
            ['shield', 'حزام الأمان', 'اربط الحزام انت واللي معاك، حتى في المشاوير القصيرة.', 'emerald'],
            ['warning', 'السرعة', 'التزم بالسرعة المحددة، وخفّف أكثر قدام المدارس وفي الزحمة.', 'amber'],
            ['signal', 'الإشارة الضوئية', 'الأصفر معناه استعد للوقوف، مش أسرع باش تلحق.', 'red'],
            ['question', 'الهاتف', 'ما تستعملش الهاتف وانت تسوق. لو لازم، اوقف في مكان آمن.', 'blue'],
            ['map', 'وقت الحادث', 'شغّل إشارات التنبيه، وابعد عن الطريق لمكان آمن، وبعدين بلّغ.', 'purple'],
            ['id', 'أوراقك', 'خلّي رخصتك وأوراق المركبة سارية ومعاك دايمًا.', 'slate'],
        ];
        $tipColors = [
            'emerald' => 'bg-emerald-50 text-emerald-600 group-hover:bg-emerald-600', 'amber' => 'bg-amber-50 text-amber-600 group-hover:bg-amber-500',
            'red' => 'bg-red-50 text-red-600 group-hover:bg-red-600', 'blue' => 'bg-blue-50 text-blue-600 group-hover:bg-blue-600',
            'purple' => 'bg-purple-50 text-purple-600 group-hover:bg-purple-600', 'slate' => 'bg-slate-100 text-slate-600 group-hover:bg-slate-800',
        ];

        $roleTitle = ['citizen' => 'المواطن', 'driver' => 'السائق', 'police' => 'الشرطي', 'admin' => 'مدير النظام'][$role];
        $mySteps = $steps[$role];
        $myFaq = $role === 'driver' ? array_merge($faq['driver'], $faq['citizen']) : $faq[$role];
    @endphp

    <x-hero tone="blue" title="الإرشادات" :subtitle="'دليل استخدام النظام لـ'.$roleTitle.'، وإرشادات مرورية، وجدول المخالفات.'" />

    {{-- كيف تستخدم النظام --}}
    <section class="space-y-3">
        <h2 class="text-lg font-bold text-slate-800">كيف تستخدم النظام</h2>
        <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-3 sm:gap-4">
            @foreach ($mySteps as [$icon, $title, $text])
                <div class="group relative rounded-2xl bg-white p-5 ring-1 ring-slate-200 shadow-sm transition duration-200 hover:-translate-y-1 hover:shadow-lg hover:ring-blue-200 animate-fade-up" style="animation-delay: {{ $loop->index * 70 }}ms">
                    <span class="absolute top-4 end-4 text-4xl font-black text-slate-100 transition group-hover:text-blue-100">{{ $loop->iteration }}</span>
                    <span class="relative flex w-12 h-12 items-center justify-center rounded-xl bg-gradient-to-br from-blue-500 to-blue-700 text-white shadow-lg shadow-blue-500/30 transition group-hover:scale-110 group-hover:-rotate-6">
                        <x-icon :name="$icon" />
                    </span>
                    <h3 class="relative mt-4 font-bold text-slate-800">{{ $title }}</h3>
                    <p class="relative mt-1 text-sm text-slate-600 leading-relaxed">{{ $text }}</p>
                </div>
            @endforeach
        </div>
    </section>

    <div class="grid grid-cols-1 xl:grid-cols-5 gap-4 items-start">
        {{-- الأسئلة الشائعة مع بحث --}}
        <x-card title="أسئلة شائعة" icon="question" class="xl:col-span-3">
          <div x-data="{ q: '', open: 0, items: @js(array_map(fn ($f) => $f[0].' '.$f[1], $myFaq)),
                         match(t) { return this.q.trim() === '' || t.includes(this.q.trim()) },
                         get none() { return ! this.items.some(t => this.match(t)) } }">
            <div class="relative mb-4">
                <x-icon name="search" class="w-5 h-5 absolute top-1/2 -translate-y-1/2 start-3 text-slate-400" />
                <input x-model="q" type="search" placeholder="ابحث في الأسئلة..." class="w-full rounded-lg border-slate-300 py-2.5 ps-10 shadow-sm focus:border-slate-800 focus:ring-slate-800">
            </div>
            <div class="space-y-2">
                @foreach ($myFaq as [$question, $answer])
                    @php $i = $loop->iteration; @endphp
                    <div x-show="match(@js($question.' '.$answer))" class="rounded-xl ring-1 transition" :class="open === {{ $i }} ? 'ring-blue-200 bg-blue-50/40' : 'ring-slate-200 hover:ring-slate-300'">
                        <button type="button" @click="open = open === {{ $i }} ? 0 : {{ $i }}" :aria-expanded="open === {{ $i }}"
                                class="w-full flex items-center justify-between gap-3 px-4 py-3 text-start font-semibold text-slate-800">
                            {{ $question }}
                            <span class="flex w-7 h-7 shrink-0 items-center justify-center rounded-full bg-slate-100 text-slate-500 transition" :class="open === {{ $i }} ? 'rotate-45 bg-blue-600 text-white' : ''">
                                <x-icon name="plus" class="w-5 h-5" />
                            </span>
                        </button>
                        <div x-show="open === {{ $i }}" x-transition x-cloak class="px-4 pb-4 text-sm text-slate-600 leading-relaxed">{{ $answer }}</div>
                    </div>
                @endforeach
                <p x-show="none" x-cloak class="text-sm text-slate-500 py-4 text-center">ما فيش سؤال يطابق بحثك.</p>
            </div>
          </div>
        </x-card>

        {{-- حالات البلاغ --}}
        <x-card title="معنى حالات البلاغ" icon="document" class="xl:col-span-2">
            <ol class="relative ms-3 border-s-2 border-slate-100 space-y-4">
                @foreach ([
                    'new' => 'وصل البلاغ وينتظر مدير يستلمه.',
                    'under_review' => 'مدير النظام استلمه ويدرسه.',
                    'forwarded' => 'تحوّل لشرطي المنطقة للنزول الميداني.',
                    'accepted' => 'البلاغ صحيح وتم التعامل معاه.',
                    'rejected' => 'البلاغ ما يحتاجش إجراء، والسبب مكتوب.',
                    'closed' => 'انتهى التعامل مع البلاغ.',
                ] as $status => $meaning)
                    <li class="relative ps-6 group">
                        <span class="absolute -start-[9px] top-1 w-4 h-4 rounded-full ring-4 ring-white transition group-hover:scale-125
                            {{ ['new' => 'bg-blue-500', 'under_review' => 'bg-amber-400', 'forwarded' => 'bg-purple-500', 'accepted' => 'bg-emerald-500', 'rejected' => 'bg-red-500', 'closed' => 'bg-slate-400'][$status] }}"></span>
                        <x-report-status :status="$status" />
                        <p class="text-sm text-slate-600 mt-1">{{ $meaning }}</p>
                    </li>
                @endforeach
            </ol>
        </x-card>
    </div>

    {{-- إرشادات مرورية --}}
    <section class="space-y-3">
        <h2 class="text-lg font-bold text-slate-800">إرشادات السلامة المرورية</h2>
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3 sm:gap-4">
            @foreach ($tips as [$icon, $title, $text, $color])
                <div class="group flex items-start gap-4 rounded-2xl bg-white p-4 sm:p-5 ring-1 ring-slate-200 shadow-sm transition duration-200 hover:shadow-md hover:ring-slate-300 animate-fade-up" style="animation-delay: {{ $loop->index * 50 }}ms">
                    <span class="flex w-12 h-12 shrink-0 items-center justify-center rounded-xl transition duration-200 group-hover:text-white group-hover:scale-110 {{ $tipColors[$color] }}">
                        <x-icon :name="$icon" />
                    </span>
                    <div>
                        <h3 class="font-bold text-slate-800">{{ $title }}</h3>
                        <p class="mt-1 text-sm text-slate-600 leading-relaxed">{{ $text }}</p>
                    </div>
                </div>
            @endforeach
        </div>
    </section>

    {{-- جدول المخالفات والغرامات --}}
    <x-card title="المخالفات والغرامات" :subtitle="'مهلة السداد '.$days.' أيام من تاريخ المخالفة، وبعدها تنطلب المركبة للحجز.'" icon="warning" :padded="false">
        <ul class="divide-y divide-slate-100">
            @forelse ($violationTypes as $type)
                <li class="group flex items-center gap-3 px-4 sm:px-6 py-3 transition hover:bg-slate-50">
                    <span class="flex w-9 h-9 shrink-0 items-center justify-center rounded-lg bg-amber-50 text-amber-600 transition group-hover:scale-110"><x-icon name="warning" class="w-5 h-5" /></span>
                    <span class="flex-1 min-w-0">
                        <span class="block font-semibold text-slate-800">{{ $type->name }}</span>
                        @if ($type->description)<span class="block text-xs text-slate-500">{{ $type->description }}</span>@endif
                    </span>
                    <span class="rounded-lg bg-slate-100 px-3 py-1 text-sm font-bold tabular-nums text-slate-800 transition group-hover:bg-amber-100">
                        {{ $type->fine_amount ? number_format($type->fine_amount).' دينار' : '—' }}
                    </span>
                </li>
            @empty
                <li class="px-6 py-6 text-sm text-slate-500">ما فيش أنواع مخالفات مسجلة.</li>
            @endforelse
        </ul>
    </x-card>
</x-app-layout>
