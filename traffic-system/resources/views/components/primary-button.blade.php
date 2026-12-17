<button {{ $attributes->merge(['type' => 'submit', 'class' => 'inline-flex items-center justify-center gap-2 px-5 py-2.5 bg-slate-900 border border-transparent rounded-lg font-semibold text-sm text-white hover:bg-slate-700 focus:outline-none focus:ring-2 focus:ring-amber-400 focus:ring-offset-2 disabled:opacity-50 active:scale-[.98] transition']) }}>
    {{ $slot }}
</button>
