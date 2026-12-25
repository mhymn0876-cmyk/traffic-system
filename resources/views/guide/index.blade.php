<x-app-layout>
    <x-slot name="header">الإرشادات</x-slot>

    @php
        $hours = config('traffic.report_handling_reminder_hours');
        $days  = config('traffic.violation_payment_days');

        // خطوات الاستخدام لكل نوع مستخدم
        $steps = [
            'citizen' => [
                ['plus', 'أرسل بلاغًا', 'من «بلاغ جديد» اختر نوع المشكلة والمنطقة، واضغط «تحديد موقعي الحالي» أو اضغط على الخريطة لتحديد المكان، ثم اكتب الوصف وأرفق صورًا إن أمكن.'],
                ['document', 'تابع بلاغك', 'من «بلاغاتي» تتابع حالة كل بلاغ ومساره خطوة بخطوة، ويصلك تنبيه عند أي تغيير.'],
                ['id', 'اربط هويتك', 'إذا كانت لديك رخصة قيادة، اربط رقمك الوطني ورقم الرخصة لعرض رخصتك ومركباتك ومخالفاتك.'],
                ['bell', 'راقب التنبيهات', 'يعرض الجرس في أعلى الصفحة عدد التنبيهات الجديدة، والضغط على التنبيه يفتح البلاغ المرتبط به.'],
            ],
            'driver' => [
                ['truck', 'رخصتك ومركباتك', 'من «رخصتي ومركباتي» تطّلع على تاريخ انتهاء رخصتك والمركبات المسجلة باسمك.'],
                ['warning', 'مخالفاتك', "من «مخالفاتي» تطّلع على كل مخالفة والمدة المتبقية لسدادها. لديك {$days} أيام من تاريخ المخالفة."],
                ['lock', 'تجنّب الحجز', "إذا مرّت {$days} أيام دون سداد، تنتهي مهلة المخالفة وتصبح المركبة مطلوبة للحجز."],
                ['plus', 'بلّغ عن مشكلة', 'يمكنك إرسال البلاغات ومتابعتها مثل أي مواطن.'],
            ],
            'police' => [
                ['inbox', 'البلاغات المحالة', 'يحيل إليك المدير البلاغات التي تحتاج إلى نزول ميداني في منطقتك. اتخذ القرار فيها (قبول أو رفض مع ذكر السبب) ثم أغلقها.'],
                ['search', 'الاستعلام والبحث', 'اكتب رقم اللوحة لفتح ملف المركبة وأوراقها والتحقق من رخصة السائق، ثم حرّر المخالفات أو احجز المركبة من الصفحة نفسها. ويمكنك كتابة رقم مخالفة أو بلاغ لفتحه مباشرة.'],
                ['cash', 'السداد النقدي', 'السداد نقدًا في مكتب المرور. استلم المبلغ وسجّله، فيولّد النظام إيصالًا برقم متسلسل تطبعه للمالك. لا يمكنك تسجيل سداد مخالفة حررتها بنفسك.'],
                ['clipboard', 'السجلات والخزينة', 'في «السجلات» تجد المخالفات والحجز والخزينة اليومية. يجب أن يطابق المبلغ النقدي الذي معك في نهاية اليوم إجمالي خزينتك.'],
                ['lock', 'الحجز والإفراج', 'تظهر المركبات التي انتهت مهلة سداد مخالفاتها في «السجلات ← الحجز». إذا حررت مخالفة مضى على وقوعها أكثر من '.$days.' أيام تُسجَّل منتهية المدة فورًا. لا يُفرج عن المركبة إلا بعد سداد كل مخالفاتها.'],
                ['id', 'مخالفات الأوراق والرخصة', 'مخالفات أوراق المركبة الأربع ومخالفة «انتهاء رخصة القيادة» لا تتفعّل إلا إذا كانت الورقة أو الرخصة منتهية فعلًا.'],
            ],
            'admin' => [
                ['inbox', 'استلم البلاغ', "يظهر البلاغ الجديد لجميع المدراء، ويصبح أول من يستلمه مسؤولًا عنه. إذا مرّت {$hours} ساعات دون استلام، يُرسل تذكير للجميع."],
                ['hand', 'أحِل البلاغ', 'أحِل الحوادث والازدحام والمركبات المتروكة إلى المرور، وأحِل الأعطال التي تحتاج صيانة (حفرة، عائق، إشارة معطلة) إلى الأشغال العامة، مع المرور أيضًا إذا احتاج الموقع تنظيمًا للسير.'],
                ['users', 'إدارة الحسابات', 'من «المستخدمون» تنشئ حسابات الشرطة والمدراء وتعدّلها، وتوقف أي حساب.'],
                ['chart', 'التقارير والسجل', 'من «التقارير» تطّلع على إحصائيات أي فترة وتصدّرها، ومن «سجل الإجراءات» تراجع من قام بأي إجراء ومتى.'],
                ['cash', 'خزائن الشرطة', 'من «خزائن الشرطة» تطّلع على المبالغ النقدية التي استلمها كل شرطي في أي يوم مع إيصالاتها. العرض للاطلاع فقط.'],
            ],
        ];

        $faq = [
            'citizen' => [
                ['كم يستغرق البلاغ حتى تتم معالجته؟', "البلاغ يستلمه مدير النظام عادةً خلال {$hours} ساعات، ثم يعالجه أو يحيله إلى شرطي. ويصلك تنبيه عند كل خطوة."],
                ['لماذا رُفض بلاغي؟', 'سبب الرفض مذكور في صفحة البلاغ، وغالبًا ما يكون البلاغ مكررًا أو المشكلة خارج اختصاص المرور.'],
                ['هل يمكنني تعديل البلاغ بعد إرساله؟', 'لا. إذا كانت هناك معلومة ناقصة، أرسل بلاغًا جديدًا واذكر فيه رقم البلاغ السابق.'],
                ['لماذا لا يمكنني تعديل رقمي الوطني؟', 'يُسجَّل الرقم الوطني مرة واحدة عند ربط الهوية ويُتحقق منه عبر منظومة تسجيل المركبات، لذا لا يمكن تغييره من حسابك.'],
            ],
            'driver' => [
                ['كيف أسدد المخالفة؟', 'السداد نقدًا فقط في مكتب المرور. قدّم رقم المخالفة وادفع الغرامة، وستستلم إيصالًا مطبوعًا برقم متسلسل. احتفظ به.'],
                ['ماذا يحدث إذا لم أسدد في الوقت المحدد؟', "بعد {$days} أيام تتحول حالة المخالفة إلى «انتهت مدتها»، وتصبح المركبة مطلوبة للحجز، ويصلك تنبيه بذلك."],
                ['مركبتي جديدة ولم تظهر؟', 'تُحدَّث بيانات المركبات من منظومة التسجيل في كل مرة تفتح فيها صفحة «رخصتي ومركباتي».'],
                ['اقترب موعد انتهاء رخصتي؟', 'يصلك تنبيه قبل 30 يومًا من انتهائها، ويتم تجديدها لدى جهة الترخيص.'],
            ],
            'police' => [
                ['ماذا لو كان البلاغ المحال إليّ خارج منطقتي؟', 'يختار المدير شرطة المنطقة نفسها أولًا، وقد يحيل البلاغ إلى منطقة قريبة عند عدم توفر أحد. يمكنك رفضه مع ذكر السبب.'],
                ['ماذا لو لم تكن اللوحة موجودة في النظام؟', 'يبحث النظام عنها في منظومة التسجيل ويحفظها. إذا لم يجدها، تأكد من الرقم.'],
                ['هل يمكنني إلغاء مخالفة حررتها خطأً؟', 'تواصل مع مدير النظام، ويُسجَّل كل تعديل في سجل الإجراءات.'],
            ],
            'admin' => [
                ['متى أحيل البلاغ إلى الأشغال العامة؟', 'عندما يحتاج إلى صيانة: حفرة، أو عائق في الطريق، أو إشارة معطلة. ضع علامة على «إحالة للمرور أيضًا» إذا احتاج الموقع إلى دورية تنظّم السير أثناء الصيانة. البلاغ المحال إلى الأشغال العامة وحدها تتخذ قراره وتغلقه أنت بعد انتهاء الصيانة.'],
                ['ماذا لو استلم مدير آخر البلاغ قبلي؟', 'يُسند البلاغ إلى أول من يضغط «استلام»، وتظهر للآخر رسالة تفيد بأن البلاغ لدى مدير آخر.'],
                ['متى أحيل البلاغ إلى شرطي؟', 'عندما يحتاج إلى نزول ميداني: حادث، أو ازدحام، أو مركبة متروكة في مكان خطر. تُرتَّب القائمة بحيث يظهر شرطة المنطقة نفسها أولًا.'],
                ['هل يمكنني إيقاف حسابي؟', 'لا، يمنع النظام المدير من إيقاف حسابه حتى لا يُغلق النظام على الجميع.'],
                ['هل يمكنني حذف إجراء من السجل؟', 'لا، سجل الإجراءات للعرض فقط ولا يمكن تعديله، لأنه المرجع عند أي مراجعة.'],
            ],
        ];

        $tips = [
            ['shield', 'حزام الأمان', 'اربط حزام الأمان أنت ومرافقوك، حتى في المشاوير القصيرة.', 'emerald'],
            ['warning', 'السرعة', 'التزم بالسرعة المحددة، وخفّف سرعتك أمام المدارس وفي الزحام.', 'amber'],
            ['signal', 'الإشارة الضوئية', 'اللون الأصفر يعني الاستعداد للتوقف، وليس الإسراع لتجاوز الإشارة.', 'red'],
            ['question', 'الهاتف', 'لا تستخدم الهاتف أثناء القيادة، وإذا اضطررت فتوقف في مكان آمن.', 'blue'],
            ['map', 'وقت الحادث', 'شغّل إشارات التنبيه، وابتعد عن الطريق إلى مكان آمن، ثم أرسل بلاغًا.', 'purple'],
            ['id', 'وثائقك', 'احرص على أن تكون رخصتك ووثائق المركبة سارية ومعك دائمًا.', 'slate'],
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
                <div class="group relative rounded-2xl bg-white p-5 ring-1 ring-slate-200 shadow-sm transition duration-200 hover:shadow-lg hover:ring-blue-200 animate-fade-up" style="animation-delay: {{ $loop->index * 70 }}ms">
                    <span class="absolute top-4 end-4 text-4xl font-black text-slate-100 transition group-hover:text-blue-100">{{ $loop->iteration }}</span>
                    <span class="relative flex w-12 h-12 items-center justify-center rounded-xl bg-gradient-to-br from-blue-500 to-blue-700 text-white shadow-lg shadow-blue-500/30 transition ">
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
                <p x-show="none" x-cloak class="text-sm text-slate-500 py-4 text-center">لا يوجد سؤال يطابق بحثك.</p>
            </div>
          </div>
        </x-card>

        {{-- حالات البلاغ --}}
        <x-card title="معنى حالات البلاغ" icon="document" class="xl:col-span-2">
            <ol class="relative ms-3 border-s-2 border-slate-100 space-y-4">
                @foreach ([
                    'new' => 'وصل البلاغ وهو بانتظار أن يستلمه مدير.',
                    'under_review' => 'استلمه مدير النظام ويعمل على دراسته.',
                    'forwarded' => 'أُحيل إلى المرور (وإلى الأشغال العامة إن احتاج صيانة).',
                    'accepted' => 'البلاغ صحيح وتم التعامل معه.',
                    'rejected' => 'البلاغ لا يستدعي إجراءً، والسبب مذكور.',
                    'closed' => 'انتهى التعامل مع البلاغ.',
                ] as $status => $meaning)
                    <li class="relative ps-6 group">
                        <span class="absolute -start-[9px] top-1 w-4 h-4 rounded-full ring-4 ring-white transition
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
                    <span class="flex w-12 h-12 shrink-0 items-center justify-center rounded-xl transition duration-200 group-hover:text-white {{ $tipColors[$color] }}">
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
    <x-card title="المخالفات والغرامات" :subtitle="'مهلة السداد '.$days.' أيام من تاريخ المخالفة، وبعدها تصبح المركبة مطلوبة للحجز.'" icon="warning" :padded="false">
        <ul class="divide-y divide-slate-100">
            @forelse ($violationTypes as $type)
                <li class="group flex items-center gap-3 px-4 sm:px-6 py-3 transition hover:bg-slate-50">
                    <span class="flex w-9 h-9 shrink-0 items-center justify-center rounded-lg bg-amber-50 text-amber-600 transition"><x-icon name="warning" class="w-5 h-5" /></span>
                    <span class="flex-1 min-w-0">
                        <span class="block font-semibold text-slate-800">{{ $type->name }}</span>
                        @if ($type->description)<span class="block text-xs text-slate-500">{{ $type->description }}</span>@endif
                    </span>
                    <span class="rounded-lg bg-slate-100 px-3 py-1 text-sm font-bold tabular-nums text-slate-800 transition group-hover:bg-amber-100">
                        {{ $type->fine_amount ? number_format($type->fine_amount).' دينار' : '—' }}
                    </span>
                </li>
            @empty
                <li class="px-6 py-6 text-sm text-slate-500">لا توجد أنواع مخالفات مسجلة.</li>
            @endforelse
        </ul>
    </x-card>
</x-app-layout>
