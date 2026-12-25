{{-- قائمة الشرطة المقترحين (مشتركة بين «إحالة للمرور» و«إحالة للأشغال العامة») --}}
<div class="space-y-2 max-h-72 overflow-y-auto -mx-1 px-1">
    @forelse ($officers as $officer)
        <label class="group flex cursor-pointer items-center gap-3 rounded-xl p-3 ring-1 ring-slate-200 transition hover:ring-slate-300 hover:bg-slate-50 has-[:checked]:ring-2 has-[:checked]:ring-slate-900 has-[:checked]:bg-slate-50">
            <input type="radio" name="officer_id" value="{{ $officer->user_id }}" @checked(old('officer_id', $loop->first ? $officer->user_id : null) == $officer->user_id) class="text-slate-900 focus:ring-slate-800">
            <span class="min-w-0 flex-1">
                <span class="block text-sm font-bold">{{ $officer->user->name }}</span>
                <span class="block text-xs text-slate-500">{{ $officer->rank }} · {{ $officer->station }}</span>
            </span>
            <span class="flex flex-col items-end gap-1">
                @if ($officer->station === $report->area)<x-badge color="green">المنطقة نفسها</x-badge>@endif
                <span class="text-[11px] text-slate-400">{{ $officer->open_reports }} مفتوح</span>
            </span>
        </label>
    @empty
        <p class="text-sm text-slate-500">لا يوجد شرطة مفعّلون في النظام.</p>
    @endforelse
</div>
