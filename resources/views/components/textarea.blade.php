<textarea {{ $attributes->merge(['rows' => 3, 'class' => 'w-full rounded-lg border-slate-300 shadow-sm focus:border-slate-800 focus:ring-slate-800']) }}>{{ $slot }}</textarea>
