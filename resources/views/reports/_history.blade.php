{{-- الصور ومسار البلاغ --}}
@php
    $L = \App\Support\Labels::class;
    $dotColors = ['new' => 'bg-blue-500', 'under_review' => 'bg-amber-400', 'forwarded' => 'bg-purple-500', 'accepted' => 'bg-emerald-500', 'rejected' => 'bg-red-500', 'closed' => 'bg-slate-500'];
@endphp
            {{-- الصور --}}
<x-card title="الصور المرفقة" icon="photo" x-data="{ img: null }">
    @if ($report->attachments->isEmpty())
        <p class="text-sm text-slate-500">لم يرفق المواطن صورًا مع البلاغ.</p>
    @else
        <div class="grid grid-cols-2 sm:grid-cols-3 gap-3">
            @foreach ($report->attachments as $file)
                <button type="button" @click="img = @js(Storage::url($file->file_path))" class="group relative aspect-video overflow-hidden rounded-xl ring-1 ring-slate-200">
                    <img src="{{ Storage::url($file->file_path) }}" alt="صورة مرفقة {{ $loop->iteration }}" class="h-full w-full object-cover transition duration-300 group-hover:scale-110" loading="lazy">
                    <span class="absolute inset-0 bg-black/0 group-hover:bg-black/20 transition flex items-center justify-center">
                        <x-icon name="eye" class="w-7 h-7 text-white opacity-0 group-hover:opacity-100 transition" />
                    </span>
                </button>
            @endforeach
        </div>
        <div x-show="img" x-cloak x-transition.opacity @click="img = null" @keydown.escape.window="img = null" class="fixed inset-0 z-[60] flex items-center justify-center bg-black/80 p-4">
            <img :src="img" alt="" class="max-h-full max-w-full rounded-xl shadow-2xl">
        </div>
    @endif
</x-card>

{{-- التسلسل الزمني --}}
<x-card title="مسار البلاغ" icon="clock">
    <ol class="relative ms-3 border-s-2 border-slate-100 space-y-5">
        @foreach ($report->statusHistory as $h)
            <li class="relative ps-6 group animate-fade-up" style="animation-delay: {{ $loop->index * 60 }}ms">
                <span class="absolute -start-[9px] top-1 w-4 h-4 rounded-full ring-4 ring-white {{ $dotColors[$h->new_status] ?? 'bg-slate-400' }} transition group-hover:scale-125"></span>
                <div class="flex flex-wrap items-center gap-2">
                    <span class="font-semibold">{{ $L::reportStatus($h->new_status) }}</span>
                    <span class="text-xs text-slate-400">{{ \Illuminate\Support\Carbon::parse($h->created_at)->format('Y-m-d H:i') }}</span>
                </div>
                @if ($h->note)<p class="text-sm text-slate-600 mt-0.5">{{ $h->note }}</p>@endif
            </li>
        @endforeach
    </ol>
</x-card>
