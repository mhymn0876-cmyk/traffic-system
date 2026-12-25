<x-app-layout>
    <x-slot name="header">
        <a href="{{ route('citizen.reports.index') }}" class="text-slate-400 hover:text-slate-600">بلاغاتي</a>
        <span class="text-slate-300 mx-1">/</span><span dir="ltr">{{ $report->reference_no }}</span>
    </x-slot>

    <x-card class="overflow-x-auto">
        <x-report-progress :report="$report" class="min-w-[420px]" />
    </x-card>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-4 items-start">
        <div class="lg:col-span-2 space-y-4">
            @include('reports._details')
            @include('reports._history')
        </div>
        <div class="space-y-4 lg:sticky lg:top-20">
            <x-card title="حالة البلاغ" icon="clock">
                @php
                    $msg = [
                        'new'          => ['بلاغك بانتظار أن يستلمه أحد مدراء النظام.', 'blue'],
                        'under_review' => [$report->public_works_referred_at ? 'أُحيل بلاغك إلى '.config('traffic.public_works_name').' لإجراء الصيانة.' : 'يدرس مدير النظام بلاغك حاليًا.', 'amber'],
                        'forwarded'    => [$report->public_works_referred_at ? 'أُحيل بلاغك إلى المرور و'.config('traffic.public_works_name').'.' : 'أُحيل بلاغك إلى شرطي المنطقة للنزول الميداني.', 'purple'],
                        'accepted'     => ['تم قبول بلاغك والتعامل معه. شكرًا لمساهمتك.', 'green'],
                        'rejected'     => ['تم رفض البلاغ، والسبب مذكور في التفاصيل.', 'red'],
                        'closed'       => ['انتهى التعامل مع بلاغك وأُغلق.', 'slate'],
                    ][$report->status];
                    $tone = ['blue' => 'bg-blue-50 text-blue-900 ring-blue-200', 'amber' => 'bg-amber-50 text-amber-900 ring-amber-200', 'purple' => 'bg-purple-50 text-purple-900 ring-purple-200', 'green' => 'bg-emerald-50 text-emerald-900 ring-emerald-200', 'red' => 'bg-red-50 text-red-900 ring-red-200', 'slate' => 'bg-slate-50 text-slate-700 ring-slate-200'][$msg[1]];
                @endphp
                <div class="rounded-xl p-4 text-sm ring-1 {{ $tone }}">{{ $msg[0] }}</div>
                <p class="mt-4 text-xs text-slate-500 leading-relaxed">لا يمكن تعديل البلاغ بعد إرساله. إذا كانت لديك معلومة إضافية، أرسل بلاغًا جديدًا واذكر فيه الرقم <span dir="ltr">{{ $report->reference_no }}</span>.</p>
            </x-card>
            <a href="{{ route('citizen.reports.create') }}" class="flex items-center justify-center gap-2 rounded-2xl bg-white p-4 text-sm font-bold text-blue-700 ring-1 ring-slate-200 shadow-sm hover:ring-blue-300 hover:shadow transition">
                <x-icon name="plus" class="w-5 h-5" /> إرسال بلاغ جديد
            </a>
        </div>
    </div>
</x-app-layout>
