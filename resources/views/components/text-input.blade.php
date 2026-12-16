@props(['disabled' => false])

<input @disabled($disabled) {{ $attributes->merge(['class' => 'w-full rounded-lg border-slate-300 py-2.5 shadow-sm focus:border-slate-800 focus:ring-slate-800 disabled:bg-slate-100 disabled:text-slate-500']) }}>
