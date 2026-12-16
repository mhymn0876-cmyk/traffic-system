{{-- بلاغات مختصرة للوحات: جدول على الشاشات الكبيرة، وبطاقات على الجوال. المتغيرات: $reports و $empty --}}
@php
    $types    = config('traffic.report_types');
    $statuses = config('traffic.report_statuses');
    $colors   = ['new' => 'blue', 'under_review' => 'amber', 'forwarded' => 'purple', 'accepted' => 'green', 'rejected' => 'red', 'closed' => 'slate'];
@endphp

@if ($reports->isEmpty())
    <div class="py-8 text-center text-sm text-slate-500">
        <x-icon name="inbox" class="w-10 h-10 mx-auto mb-2 text-slate-300" />
        {{ $empty }}
    </div>
@else
    {{-- جوال --}}
    <ul class="sm:hidden divide-y divide-slate-100 -my-2">
        @foreach ($reports as $report)
            <li class="py-3">
                <div class="flex items-center justify-between gap-2">
                    <span class="font-semibold text-slate-800">{{ $types[$report->type] ?? $report->type }}</span>
                    <x-badge :color="$colors[$report->status] ?? 'slate'">{{ $statuses[$report->status] ?? $report->status }}</x-badge>
                </div>
                <div class="mt-1 flex items-center justify-between text-xs text-slate-500">
                    <span>{{ $report->area }} · <span dir="ltr">{{ $report->reference_no }}</span></span>
                    <span>{{ $report->created_at->diffForHumans() }}</span>
                </div>
            </li>
        @endforeach
    </ul>

    {{-- تابلت وكمبيوتر --}}
    <div class="hidden sm:block overflow-x-auto -mx-6">
        <table class="min-w-full text-sm">
            <thead class="bg-slate-50 text-slate-500">
                <tr>
                    <th class="px-6 py-3 text-start font-semibold">الرقم</th>
                    <th class="px-6 py-3 text-start font-semibold">النوع</th>
                    <th class="px-6 py-3 text-start font-semibold">المنطقة</th>
                    <th class="px-6 py-3 text-start font-semibold">الحالة</th>
                    <th class="px-6 py-3 text-start font-semibold">التاريخ</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @foreach ($reports as $report)
                    <tr class="hover:bg-slate-50">
                        <td class="px-6 py-3 font-mono text-xs" dir="ltr">{{ $report->reference_no }}</td>
                        <td class="px-6 py-3">{{ $types[$report->type] ?? $report->type }}</td>
                        <td class="px-6 py-3">{{ $report->area }}</td>
                        <td class="px-6 py-3"><x-badge :color="$colors[$report->status] ?? 'slate'">{{ $statuses[$report->status] ?? $report->status }}</x-badge></td>
                        <td class="px-6 py-3 text-slate-500 whitespace-nowrap">{{ $report->created_at->diffForHumans() }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
@endif
