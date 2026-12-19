<x-app-layout>
    <x-slot name="header">المستخدمون</x-slot>

    @php
        $typeLabels = ['citizen' => 'مواطن', 'police' => 'شرطي', 'admin' => 'مدير'];
        $typeColors = ['citizen' => 'blue', 'police' => 'purple', 'admin' => 'amber'];
        $current = request('type');
    @endphp

    {{-- تبويب حسب النوع --}}
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div class="flex gap-2 overflow-x-auto pb-1 -mx-1 px-1">
            @foreach (['' => 'الكل', 'citizen' => 'المواطنون', 'police' => 'الشرطة', 'admin' => 'المدراء'] as $key => $label)
                <a href="{{ route('admin.users.index', array_filter(['type' => $key, 'q' => request('q'), 'status' => request('status')])) }}"
                   class="whitespace-nowrap rounded-full px-4 py-1.5 text-sm font-semibold ring-1 ring-inset {{ (string) $current === (string) $key ? 'bg-slate-900 text-white ring-slate-900' : 'bg-white text-slate-600 ring-slate-200 hover:bg-slate-50' }}">
                    {{ $label }}
                    <span class="ms-1 opacity-70">{{ $key === '' ? $counts->sum() : ($counts[$key] ?? 0) }}</span>
                </a>
            @endforeach
        </div>

        <div class="flex gap-2 w-full sm:w-auto">
            <a href="{{ route('admin.users.create', ['type' => 'police']) }}" class="flex-1 sm:flex-none inline-flex items-center justify-center gap-1.5 rounded-lg bg-slate-900 px-4 py-2 text-sm font-semibold text-white hover:bg-slate-700">
                <x-icon name="user-plus" class="w-5 h-5" /> شرطي جديد
            </a>
            <a href="{{ route('admin.users.create', ['type' => 'admin']) }}" class="flex-1 sm:flex-none inline-flex items-center justify-center gap-1.5 rounded-lg bg-white px-4 py-2 text-sm font-semibold text-slate-700 ring-1 ring-slate-300 hover:bg-slate-50">
                <x-icon name="user-plus" class="w-5 h-5" /> مدير جديد
            </a>
        </div>
    </div>

    {{-- البحث والتصفية --}}
    <form method="GET" class="bg-white rounded-xl shadow-sm ring-1 ring-slate-200 p-3 sm:p-4 grid grid-cols-1 sm:grid-cols-[1fr_auto_auto] gap-3">
        <input type="hidden" name="type" value="{{ $current }}">
        <div class="relative">
            <x-icon name="search" class="w-5 h-5 absolute top-1/2 -translate-y-1/2 start-3 text-slate-400" />
            <x-text-input name="q" :value="request('q')" placeholder="ابحث بالاسم أو البريد أو الهاتف أو الرقم" class="ps-10" />
        </div>
        <x-select name="status" :options="['active' => 'المفعّلة', 'inactive' => 'الموقوفة']" :selected="request('status')" placeholder="كل الحالات" class="sm:w-40" />
        <x-primary-button>بحث</x-primary-button>
    </form>

    @if ($users->isEmpty())
        <div class="bg-white rounded-xl ring-1 ring-slate-200 py-12 text-center text-slate-500">
            <x-icon name="users" class="w-10 h-10 mx-auto mb-2 text-slate-300" />
            لا توجد حسابات تطابق البحث.
        </div>
    @else
        {{-- جوال: بطاقات --}}
        <ul class="md:hidden space-y-3">
            @foreach ($users as $user)
                <li class="bg-white rounded-2xl shadow-sm ring-1 ring-slate-200 p-4 transition hover:shadow-md hover:ring-slate-300 animate-fade-up" style="animation-delay: {{ $loop->index * 40 }}ms">
                    <div class="flex items-start justify-between gap-3">
                        <a href="{{ route('admin.users.edit', $user) }}" class="min-w-0">
                            <div class="font-bold truncate">{{ $user->name }}</div>
                            <div class="text-xs text-slate-500 truncate" dir="ltr">{{ $user->email }}</div>
                        </a>
                        <div class="flex flex-col items-end gap-1 shrink-0">
                            <x-badge :color="$typeColors[$user->type]">{{ $typeLabels[$user->type] }}</x-badge>
                            @unless ($user->is_active)<x-badge color="red">موقوف</x-badge>@endunless
                        </div>
                    </div>
                    <div class="mt-2 text-xs text-slate-500">@include('admin.users._user-meta')</div>
                    <div class="mt-3 flex gap-2">
                        <a href="{{ route('admin.users.edit', $user) }}" class="flex-1 inline-flex items-center justify-center gap-1.5 rounded-lg px-3 py-2 text-sm font-semibold ring-1 ring-inset ring-slate-200 text-slate-700 hover:bg-slate-50">
                            <x-icon name="pencil" class="w-5 h-5" /> تعديل
                        </a>
                        <div class="flex-1 [&>form>button]:w-full">@include('admin.users._toggle')</div>
                    </div>
                </li>
            @endforeach
        </ul>

        {{-- تابلت وكمبيوتر: جدول --}}
        <div class="hidden md:block bg-white rounded-2xl shadow-sm ring-1 ring-slate-200 overflow-x-auto animate-fade-up">
            <table class="min-w-full text-sm">
                <thead class="bg-slate-50 text-slate-500">
                    <tr>
                        <th class="px-4 lg:px-6 py-3 text-start font-semibold">المستخدم</th>
                        <th class="px-4 lg:px-6 py-3 text-start font-semibold">النوع</th>
                        <th class="px-4 lg:px-6 py-3 text-start font-semibold hidden lg:table-cell">الهاتف</th>
                        <th class="px-4 lg:px-6 py-3 text-start font-semibold">الحالة</th>
                        <th class="px-4 lg:px-6 py-3 text-start font-semibold hidden xl:table-cell">تاريخ التسجيل</th>
                        <th class="px-4 lg:px-6 py-3"><span class="sr-only">إجراءات</span></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach ($users as $user)
                        <tr class="group transition hover:bg-slate-50 {{ $user->is_active ? '' : 'bg-red-50/40' }}">
                            <td class="px-4 lg:px-6 py-3">
                                <div class="flex items-center gap-3">
                                <span class="hidden lg:flex w-9 h-9 shrink-0 items-center justify-center rounded-full font-bold text-sm transition group-hover:scale-110 {{ ['citizen' => 'bg-blue-100 text-blue-700', 'police' => 'bg-purple-100 text-purple-700', 'admin' => 'bg-amber-100 text-amber-700'][$user->type] }}">{{ mb_substr($user->name, 0, 1) }}</span>
                                <div class="min-w-0">
                                <div class="font-semibold text-slate-800">{{ $user->name }}</div>
                                <div class="text-xs text-slate-500 text-right" dir="ltr">{{ $user->email }}</div>
                                <div class="text-xs text-slate-400 mt-0.5">@include('admin.users._user-meta')</div>
                                </div>
                                </div>
                            </td>
                            <td class="px-4 lg:px-6 py-3"><x-badge :color="$typeColors[$user->type]">{{ $typeLabels[$user->type] }}</x-badge></td>
                            <td class="px-4 lg:px-6 py-3 hidden lg:table-cell text-right" dir="ltr">{{ $user->phone ?? '—' }}</td>
                            <td class="px-4 lg:px-6 py-3">
                                @if ($user->is_active)<x-badge color="green">مفعّل</x-badge>@else<x-badge color="red">موقوف</x-badge>@endif
                            </td>
                            <td class="px-4 lg:px-6 py-3 text-slate-500 hidden xl:table-cell whitespace-nowrap">{{ $user->created_at?->format('Y-m-d') }}</td>
                            <td class="px-4 lg:px-6 py-3">
                                <div class="flex justify-end gap-2">
                                    <a href="{{ route('admin.users.edit', $user) }}" class="inline-flex items-center gap-1.5 rounded-lg px-3 py-2 text-sm font-semibold ring-1 ring-inset ring-slate-200 text-slate-700 hover:bg-slate-50">
                                        <x-icon name="pencil" class="w-5 h-5" /><span class="hidden lg:inline">تعديل</span>
                                    </a>
                                    @include('admin.users._toggle')
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        {{ $users->links('partials.pagination') }}
    @endif
</x-app-layout>
