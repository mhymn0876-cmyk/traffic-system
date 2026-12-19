<x-app-layout>
    <x-slot name="header">لوحة مدير النظام</x-slot>

    @php
        $hour = now()->hour;
        $greeting = $hour < 12 ? 'صباح الخير' : 'مساء الخير';
        $totalReports = max($byStatus->sum(), 1);
        $statusBar = [
            'new' => 'bg-blue-500', 'under_review' => 'bg-amber-400', 'forwarded' => 'bg-purple-500',
            'accepted' => 'bg-emerald-500', 'rejected' => 'bg-red-500', 'closed' => 'bg-slate-400',
        ];
    @endphp

    <x-hero :title="$greeting.'، '.Auth::user()->name"
            :subtitle="$stats['unhandled'] ? 'يوجد '.$stats['unhandled'].' بلاغ جديد بانتظار الاستلام.' : 'لا توجد بلاغات جديدة بانتظار الاستلام.'">
        <x-slot name="actions">
            <a href="{{ route('admin.reports.index') }}" class="inline-flex items-center gap-2 rounded-xl bg-white px-4 py-2.5 text-sm font-bold text-slate-900 shadow hover:bg-amber-50 active:scale-[.98] transition">
                <x-icon name="inbox" class="w-5 h-5" /> البلاغات الجديدة
            </a>
            <a href="{{ route('admin.search') }}" class="inline-flex items-center gap-2 rounded-xl bg-white/10 px-4 py-2.5 text-sm font-bold text-white ring-1 ring-white/20 hover:bg-white/20 active:scale-[.98] transition">
                <x-icon name="search" class="w-5 h-5" /> بحث
            </a>
        </x-slot>
    </x-hero>

    @if ($overdue)
        <a href="{{ route('admin.reports.show', $oldest) }}" class="group flex items-center gap-3 rounded-xl bg-red-50 ring-1 ring-red-200 p-4 text-red-800 hover:bg-red-100 transition animate-fade-up">
            <span class="relative flex w-3 h-3">
                <span class="absolute inline-flex h-full w-full rounded-full bg-red-400 opacity-75 animate-ping"></span>
                <span class="relative inline-flex w-3 h-3 rounded-full bg-red-500"></span>
            </span>
            <span class="flex-1 text-sm">
                البلاغ <b dir="ltr">{{ $oldest->reference_no }}</b> بانتظار الاستلام منذ {{ $oldest->created_at->diffForHumans(null, true) }} ولم يستلمه أحد.
            </span>
            <span class="text-sm font-bold group-hover:underline">افتحه</span>
        </a>
    @endif

    <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4">
        <x-stat-card label="تنتظر الاستلام" :value="$stats['unhandled']" color="red" icon="inbox" :delay="0"
            :href="route('admin.reports.index')" />
        <x-stat-card label="قيد مراجعتي" :value="$stats['mine']" color="amber" icon="document" :delay="60"
            :href="route('admin.reports.index', ['tab' => 'mine'])" />
        <x-stat-card label="المستخدمون" :value="$stats['users']" color="blue" icon="users" :delay="120"
            :href="route('admin.users.index')" />
        <x-stat-card label="مركبات محجوزة" :value="$stats['impounded']" color="purple" icon="lock" :delay="180" />
    </div>

    <div class="grid grid-cols-1 xl:grid-cols-3 gap-4">
        {{-- البلاغات المنتظرة مع زر استلام مباشر --}}
        <x-card title="تنتظر الاستلام" subtitle="الأقدم أولًا" icon="inbox" class="xl:col-span-2" :padded="false">
            <x-slot name="actions">
                <a href="{{ route('admin.reports.index') }}" class="text-sm font-semibold text-slate-600 hover:text-slate-900">عرض الكل</a>
            </x-slot>

            @forelse ($latestUnhandled as $report)
                <div class="group flex items-center gap-3 px-4 sm:px-6 py-3.5 border-b border-slate-100 last:border-0 hover:bg-slate-50 transition">
                    <x-report-type-icon :type="$report->type" class="group-hover:scale-105" />
                    <a href="{{ route('admin.reports.show', $report) }}" class="min-w-0 flex-1">
                        <span class="block font-semibold text-slate-800 truncate group-hover:text-slate-950">{{ \App\Support\Labels::reportType($report->type) }} · {{ $report->area }}</span>
                        <span class="block text-xs text-slate-500 truncate">{{ $report->location }}</span>
                    </a>
                    <span class="hidden sm:flex items-center gap-1 text-xs whitespace-nowrap {{ $report->created_at->lt(now()->subHours(config('traffic.report_handling_reminder_hours'))) ? 'text-red-600 font-semibold' : 'text-slate-400' }}">
                        <x-icon name="clock" class="w-4 h-4" /> {{ $report->created_at->diffForHumans(null, true) }}
                    </span>
                    <form method="POST" action="{{ route('admin.reports.take', $report) }}">
                        @csrf
                        <button class="inline-flex items-center gap-1.5 rounded-lg bg-slate-900 px-3 py-2 text-xs sm:text-sm font-bold text-white hover:bg-amber-500 hover:text-slate-900 active:scale-95 transition">
                            <x-icon name="hand" class="w-4 h-4" /> استلام
                        </button>
                    </form>
                </div>
            @empty
                <x-empty-state icon="check" title="لا توجد بلاغات جديدة" text="سيظهر هنا أي بلاغ جديد." />
            @endforelse
        </x-card>

        <div class="space-y-4">
            {{-- توزيع البلاغات حسب الحالة --}}
            <x-card title="البلاغات حسب الحالة" icon="filter">
                <div class="flex h-3 rounded-full overflow-hidden bg-slate-100 mb-4" role="img" aria-label="توزيع البلاغات">
                    @foreach ($statusBar as $status => $bar)
                        @if ($byStatus[$status] ?? 0)
                            <span class="{{ $bar }} transition-all hover:opacity-80" style="width: {{ ($byStatus[$status] / $totalReports) * 100 }}%" title="{{ \App\Support\Labels::reportStatus($status) }}: {{ $byStatus[$status] }}"></span>
                        @endif
                    @endforeach
                </div>
                <ul class="grid grid-cols-2 gap-x-4 gap-y-2 text-sm">
                    @foreach ($statusBar as $status => $bar)
                        <li>
                            <a href="{{ route('admin.reports.index', ['tab' => 'all', 'status' => $status]) }}" class="flex items-center gap-2 rounded-md px-1 -mx-1 hover:bg-slate-50">
                                <span class="w-2.5 h-2.5 rounded-full {{ $bar }}"></span>
                                <span class="text-slate-600 flex-1">{{ \App\Support\Labels::reportStatus($status) }}</span>
                                <span class="font-bold tabular-nums">{{ $byStatus[$status] ?? 0 }}</span>
                            </a>
                        </li>
                    @endforeach
                </ul>
            </x-card>

            <x-card title="إجراءات سريعة" icon="user-plus">
                <div class="space-y-2">
                    <x-action-tile :href="route('admin.users.create', ['type' => 'police'])" icon="user-plus" color="blue" title="حساب شرطي جديد" desc="برقم عسكري ورتبة ومركز" />
                    <x-action-tile :href="route('admin.users.create', ['type' => 'admin'])" icon="user-plus" color="amber" title="حساب مدير جديد" desc="برقم وظيفي" />
                    <x-action-tile :href="route('admin.audit.index')" icon="clipboard" color="purple" title="سجل الإجراءات" desc="من قام بأي إجراء ومتى" />
                </div>
            </x-card>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
        {{-- أنواع البلاغات --}}
        <x-card title="أكثر أنواع البلاغات" icon="document">
            @forelse ($byType as $type => $count)
                <div class="group flex items-center gap-3 py-2">
                    <x-report-type-icon :type="$type" size="w-9 h-9" class="group-hover:scale-110" />
                    <div class="flex-1 min-w-0">
                        <div class="flex justify-between text-sm mb-1">
                            <span class="font-semibold text-slate-700">{{ \App\Support\Labels::reportType($type) }}</span>
                            <span class="font-bold tabular-nums">{{ $count }}</span>
                        </div>
                        <div class="h-2 rounded-full bg-slate-100 overflow-hidden">
                            <div class="h-full rounded-full bg-gradient-to-l from-slate-700 to-slate-500 transition-all duration-500 group-hover:from-amber-500 group-hover:to-amber-300" style="width: {{ ($count / max($byType->max(), 1)) * 100 }}%"></div>
                        </div>
                    </div>
                </div>
            @empty
                <x-empty-state icon="document" title="لا توجد بلاغات بعد" />
            @endforelse
        </x-card>

        {{-- آخر النشاط --}}
        <x-card title="آخر النشاط" icon="clock">
            <x-slot name="actions">
                <a href="{{ route('admin.audit.index') }}" class="text-sm font-semibold text-slate-600 hover:text-slate-900">السجل الكامل</a>
            </x-slot>
            <ol class="relative border-s-2 border-slate-100 ms-2 space-y-4">
                @forelse ($activity as $log)
                    <li class="ps-5 relative group">
                        <span class="absolute -start-[7px] top-1.5 w-3 h-3 rounded-full bg-white ring-2 ring-slate-300 group-hover:ring-amber-400 group-hover:bg-amber-400 transition"></span>
                        <div class="text-sm"><b>{{ $log->user?->name ?? 'النظام' }}</b> — {{ \App\Support\Labels::action($log->action) }}</div>
                        <div class="text-xs text-slate-400">{{ $log->created_at?->diffForHumans() }}</div>
                    </li>
                @empty
                    <li class="ps-5 text-sm text-slate-500">لا يوجد نشاط بعد.</li>
                @endforelse
            </ol>
        </x-card>
    </div>
</x-app-layout>
