<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>إيصال سداد {{ $violation->receipt_number }}</title>
    <link href="https://fonts.bunny.net/css?family=cairo:400,600,700&display=optional" rel="stylesheet" />
    @vite(['resources/css/app.css'])
    <style>
        @media print { .no-print { display: none !important; } body { background: #fff !important; } .sheet { box-shadow: none !important; border: 1px solid #cbd5e1; } }
    </style>
</head>
<body class="font-sans bg-slate-100 text-slate-800 antialiased">
    {{-- إيصال سداد نقدي: يطبعه الشرطي ويسلّمه لمالك المركبة --}}
    <div class="no-print mx-auto max-w-md px-4 pt-6 flex gap-2">
        <button onclick="window.print()" class="flex-1 rounded-xl bg-slate-900 px-4 py-2.5 font-bold text-white hover:bg-slate-700">طباعة</button>
        <button onclick="window.close()" class="rounded-xl bg-white px-4 py-2.5 font-semibold text-slate-700 ring-1 ring-slate-200 hover:bg-slate-50">إغلاق</button>
    </div>

    <main class="sheet mx-auto my-6 max-w-md rounded-2xl bg-white p-6 shadow">
        <header class="flex items-center justify-between border-b border-dashed border-slate-300 pb-4">
            <div>
                <h1 class="text-lg font-bold">إيصال سداد مخالفة مرورية</h1>
                <p class="text-xs text-slate-500">{{ config('app.name') }}</p>
            </div>
            <div class="text-left">
                <div class="text-xs text-slate-500">رقم الإيصال</div>
                <div class="font-mono font-bold" dir="ltr">{{ $violation->receipt_number }}</div>
            </div>
        </header>

        <dl class="mt-4 space-y-2.5 text-sm">
            @foreach ([
                ['رقم المخالفة', $violation->reference_no, true],
                ['نوع المخالفة', $violation->type?->name, false],
                ['رقم اللوحة', $violation->vehicle?->plate_number, true],
                ['المركبة', trim($violation->vehicle?->make.' '.$violation->vehicle?->model), false],
                ['تاريخ المخالفة', $violation->occurred_at->format('Y-m-d H:i'), true],
                ['تاريخ السداد', $violation->paid_at?->format('Y-m-d H:i'), true],
                ['طريقة السداد', 'نقدًا', false],
                ['استلم المبلغ', $collector?->name ?? '—', false],
            ] as [$label, $value, $ltr])
                <div class="flex justify-between gap-4">
                    <dt class="text-slate-500">{{ $label }}</dt>
                    <dd class="font-semibold" @if ($ltr) dir="ltr" @endif>{{ $value }}</dd>
                </div>
            @endforeach
        </dl>

        <div class="mt-5 flex items-center justify-between rounded-xl bg-slate-900 px-4 py-3 text-white">
            <span>المبلغ المدفوع</span>
            <span class="text-xl font-bold">{{ number_format((float) $violation->paid_amount, 2) }} دينار</span>
        </div>

        <p class="mt-5 border-t border-dashed border-slate-300 pt-3 text-center text-xs text-slate-500">
            احتفظ بهذا الإيصال. يمكن التحقق منه برقم الإيصال في مكتب المرور.
        </p>
    </main>
</body>
</html>
