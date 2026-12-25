{{-- شريط مراحل البلاغ للمواطن --}}
@props(['report', 'compact' => false])
@php
    $history  = $report->relationLoaded('statusHistory') ? $report->statusHistory : collect();
    $works = $report->public_works_referred_at !== null;
    $police = $report->status === 'forwarded' || $history->contains('new_status', 'forwarded') || $report->assigned_officer_id;
    $forwarded = $police || $works;
    $steps = array_values(array_filter([
        ['new', 'أُرسل'],
        ['under_review', 'قيد المراجعة'],
        $forwarded ? ['forwarded', $works && $police ? 'المرور والأشغال' : ($works ? 'الأشغال العامة' : 'لدى الشرطي')] : null,
        ['decision', in_array($report->status, ['rejected']) || ($report->status === 'closed' && $history->contains('new_status', 'rejected')) ? 'رُفض' : 'القرار'],
        ['closed', 'أُغلق'],
    ]));
    $order = ['new' => 0, 'under_review' => 1, 'forwarded' => 2, 'accepted' => 3, 'rejected' => 3, 'closed' => 4];
    $pos = ['new' => 0, 'under_review' => 1, 'forwarded' => 2, 'decision' => 3, 'closed' => 4];
    $current = $order[$report->status] ?? 0;
    if ($works && $report->status === 'under_review') $current = 2; // محال للأشغال العامة ولسه عند المدير
    $rejected = $report->status === 'rejected' || ($report->status === 'closed' && $history->contains('new_status', 'rejected'));
@endphp
<ol {{ $attributes->merge(['class' => 'flex items-center w-full']) }}>
    @foreach ($steps as [$key, $label])
        @php
            $done = $pos[$key] < $current || ($pos[$key] === $current && $key === 'closed');
            $now  = $pos[$key] === $current && $key !== 'closed';
            $bad  = $rejected && $key === 'decision';
        @endphp
        <li class="flex items-center {{ $loop->last ? '' : 'flex-1' }}">
            <span class="flex flex-col items-center gap-1">
                <span class="flex {{ $compact ? 'w-6 h-6 text-[10px]' : 'w-8 h-8 text-xs' }} items-center justify-center rounded-full font-bold transition
                    {{ $bad ? 'bg-red-500 text-white' : ($done ? 'bg-emerald-500 text-white' : ($now ? 'bg-amber-400 text-slate-900 ring-4 ring-amber-100' : 'bg-slate-200 text-slate-500')) }}">
                    @if ($bad)<x-icon name="close" class="w-4 h-4" />@elseif ($done)<x-icon name="check" class="w-4 h-4" />@else{{ $loop->iteration }}@endif
                </span>
                @unless ($compact)
                    <span class="text-[11px] sm:text-xs whitespace-nowrap {{ $now ? 'font-bold text-slate-800' : 'text-slate-500' }}">{{ $label }}</span>
                @endunless
            </span>
            @unless ($loop->last)
                <span class="flex-1 h-1 mx-1 {{ $compact ? '' : 'mb-5' }} rounded-full {{ $pos[$key] < $current ? 'bg-emerald-400' : 'bg-slate-200' }}"></span>
            @endunless
        </li>
    @endforeach
</ol>
