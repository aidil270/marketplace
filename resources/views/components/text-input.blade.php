@props(['disabled' => false])

<input @disabled($disabled) {{ $attributes->merge(['class' => 'bg-white border-slate-300 focus:border-secondary focus:ring focus:ring-secondary/20 rounded-xl text-slate-900 placeholder-slate-400 shadow-sm transition']) }}>
