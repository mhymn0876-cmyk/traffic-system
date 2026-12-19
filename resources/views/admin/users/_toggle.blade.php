{{-- زر إيقاف / تفعيل الحساب (ما يظهرش على حساب المدير نفسه) --}}
@unless ($user->is(Auth::user()))
    @php
        $question = $user->is_active
            ? "هل أنت متأكد من إيقاف حساب {$user->name}؟ لن يتمكن من الدخول إلى النظام."
            : "تفعيل حساب {$user->name}؟";
    @endphp
    <form method="POST" action="{{ route('admin.users.toggle', $user) }}" onsubmit="return confirm(@js($question))">
        @csrf
        @method('PATCH')
        <button type="submit" class="inline-flex items-center justify-center gap-1.5 rounded-lg px-3 py-2 text-sm font-semibold ring-1 ring-inset transition {{ $user->is_active ? 'text-red-600 ring-red-200 hover:bg-red-50' : 'text-green-700 ring-green-200 hover:bg-green-50' }}">
            <x-icon :name="$user->is_active ? 'ban' : 'check'" class="w-5 h-5" />
            {{ $user->is_active ? 'إيقاف' : 'تفعيل' }}
        </button>
    </form>
@endunless
