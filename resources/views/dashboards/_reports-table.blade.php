{{-- جدول بلاغات صغير للوحات. المتغيرات: $reports و $empty --}}
@php
    $types    = config('traffic.report_types');
    $statuses = config('traffic.report_statuses');
@endphp

@if ($reports->isEmpty())
    <p class="text-gray-500 text-sm">{{ $empty }}</p>
@else
    <div class="overflow-x-auto">
        <table class="min-w-full text-sm text-start">
            <thead class="bg-gray-50 text-gray-600">
                <tr>
                    <th class="px-4 py-2 text-start">الرقم</th>
                    <th class="px-4 py-2 text-start">النوع</th>
                    <th class="px-4 py-2 text-start">المنطقة</th>
                    <th class="px-4 py-2 text-start">الحالة</th>
                    <th class="px-4 py-2 text-start">التاريخ</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                @foreach ($reports as $report)
                    <tr>
                        <td class="px-4 py-2 font-mono" dir="ltr">{{ $report->reference_no }}</td>
                        <td class="px-4 py-2">{{ $types[$report->type] ?? $report->type }}</td>
                        <td class="px-4 py-2">{{ $report->area }}</td>
                        <td class="px-4 py-2">{{ $statuses[$report->status] ?? $report->status }}</td>
                        <td class="px-4 py-2 text-gray-500">{{ $report->created_at->diffForHumans() }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
@endif
