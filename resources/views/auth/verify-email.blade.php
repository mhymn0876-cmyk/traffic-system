<x-guest-layout>
    <h2 class="text-xl font-bold text-slate-800 mb-1">تأكيد البريد الإلكتروني</h2>
    <p class="text-sm text-slate-500 mb-6">أرسلنا رابط تأكيد إلى بريدك الإلكتروني. إذا لم يصلك، يمكننا إرساله مرة أخرى.</p>

    @if (session('status') == 'verification-link-sent')
        <x-auth-session-status class="mb-4" status="تم إرسال رابط تأكيد جديد لبريدك." />
    @endif

    <div class="flex flex-col sm:flex-row items-stretch sm:items-center justify-between gap-3">
        <form method="POST" action="{{ route('verification.send') }}">
            @csrf
            <x-primary-button class="w-full sm:w-auto">إعادة إرسال الرابط</x-primary-button>
        </form>
        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit" class="w-full text-sm text-slate-600 underline">تسجيل الخروج</button>
        </form>
    </div>
</x-guest-layout>
