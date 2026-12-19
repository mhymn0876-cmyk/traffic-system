<x-app-layout>
    <x-slot name="header">سجل الإجراءات</x-slot>

    @php $L = \App\Support\Labels::class; @endphp

    <x-alert type="info" class="flex items-start gap-3">
        <x-icon name="lock" class="w-5 h-5 shrink-0" />
        <span>السجل للعرض فقط: يُسجَّل هنا تلقائيًا كل إجراء مهم في النظام، ولا يمكن تعديله أو حذفه. اليوم: <b>{{ $today }}</b> إجراء.</span>
    </x-alert>

    <form method="GET" class="bg-white rounded-2xl shadow-sm ring-1 ring-slate-200 p-3 sm:p-4 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3 animate-fade-up">
        <x-select name="user_id" :options="$users->pluck('name', 'id')->all()" :selected="request('user_id')" placeholder="كل المستخدمين" />
        <x-select name="action" :options="$actions->mapWithKeys(fn ($a) => [$a => $L::action($a)])->all()" :selected="request('action')" placeholder="كل الإجراءات" />
        <x-select name="entity" :options="$entities->mapWithKeys(fn ($e) => [$e => $L::AUDIT_ENTITIES[$e] ?? $e])->all()" :selected="request('entity')" placeholder="كل الأنواع" />
        <div class="grid grid-cols-2 gap-2">
            <x-text-input type="date" name="from" :value="request('from')" aria-label="من تاريخ" />
            <x-text-input type="date" name="to" :value="request('to')" aria-label="إلى تاريخ" />
        </div>
        <div class="flex gap-2">
            <x-primary-button class="flex-1"><x-icon name="filter" class="w-5 h-5" /> تصفية</x-primary-button>
            @if (request()->hasAny(['user_id', 'action', 'entity', 'from', 'to']))
                <a href="{{ route('admin.audit.index') }}" class="inline-flex items-center rounded-lg px-3 ring-1 ring-slate-300 text-slate-500 hover:bg-slate-50" aria-label="مسح التصفية"><x-icon name="close" class="w-5 h-5" /></a>
            @endif
        </div>
        @if ($errors->any())<p class="sm:col-span-2 lg:col-span-5 text-sm text-red-600">{{ $errors->first() }}</p>@endif
    </form>

    @if ($logs->isEmpty())
        <x-card><x-empty-state icon="clipboard" title="لا توجد إجراءات تطابق التصفية" /></x-card>
    @else
        <div class="bg-white rounded-2xl shadow-sm ring-1 ring-slate-200 divide-y divide-slate-100 overflow-hidden">
            @foreach ($logs as $log)
                @php
                    $changes = collect(array_keys(($log->old_values ?? []) + ($log->new_values ?? [])));
                    $tone = str_contains($log->action, 'deactivated') || str_contains($log->action, 'rejected') ? 'bg-red-500'
                        : (str_contains($log->action, 'created') || str_contains($log->action, 'accepted') || str_contains($log->action, 'activated') || str_contains($log->action, 'registered') ? 'bg-emerald-500'
                        : (in_array($log->action, ['login', 'logout']) ? 'bg-slate-300' : 'bg-amber-400'));
                @endphp
                <div x-data="{ open: false }" class="group">
                    <button type="button" @click="open = !open" :aria-expanded="open" @disabled($changes->isEmpty())
                            class="w-full flex items-center gap-3 px-4 sm:px-6 py-3 text-start transition hover:bg-slate-50 disabled:cursor-default">
                        <span class="w-2.5 h-2.5 rounded-full shrink-0 {{ $tone }} transition group-hover:scale-150"></span>
                        <span class="min-w-0 flex-1">
                            <span class="block text-sm"><b>{{ $log->user?->name ?? 'النظام' }}</b> — {{ $L::action($log->action) }}</span>
                            <span class="block text-xs text-slate-500">
                                {{ $L::AUDIT_ENTITIES[$log->entity_type] ?? $log->entity_type }} #{{ $log->entity_id }}
                                <span class="hidden sm:inline">· IP <span dir="ltr">{{ $log->ip_address ?? '—' }}</span></span>
                            </span>
                        </span>
                        <span class="text-xs text-slate-400 whitespace-nowrap" title="{{ $log->created_at?->format('Y-m-d H:i:s') }}">
                            <span class="hidden sm:inline">{{ $log->created_at?->format('Y-m-d H:i') }}</span>
                            <span class="sm:hidden">{{ $log->created_at?->diffForHumans(null, true) }}</span>
                        </span>
                        @if ($changes->isNotEmpty())
                            <x-icon name="chevron" class="w-5 h-5 text-slate-400 transition" ::class="open ? '-rotate-90' : 'rotate-90'" />
                        @endif
                    </button>

                    @if ($changes->isNotEmpty())
                        <div x-show="open" x-transition x-cloak class="px-4 sm:px-6 pb-4">
                            <div class="rounded-xl bg-slate-50 ring-1 ring-slate-200 overflow-hidden text-sm">
                                <div class="grid grid-cols-3 bg-slate-100 text-xs font-semibold text-slate-500">
                                    <span class="px-3 py-2">الحقل</span><span class="px-3 py-2">قبل</span><span class="px-3 py-2">بعد</span>
                                </div>
                                @foreach ($changes as $field)
                                    <div class="grid grid-cols-3 border-t border-slate-200">
                                        <span class="px-3 py-2 font-semibold">{{ $L::FIELDS[$field] ?? $field }}</span>
                                        <span class="px-3 py-2 text-red-700 break-words">{{ $L::value($field, $log->old_values[$field] ?? null) }}</span>
                                        <span class="px-3 py-2 text-emerald-700 break-words">{{ $L::value($field, $log->new_values[$field] ?? null) }}</span>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @endif
                </div>
            @endforeach
        </div>

        {{ $logs->links('partials.pagination') }}
    @endif
</x-app-layout>
