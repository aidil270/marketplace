<button {{ $attributes->merge(['type' => 'submit', 'class' => 'inline-flex items-center justify-center px-5 py-2.5 bg-primary hover:bg-[#172554] border border-transparent rounded-xl font-semibold text-xs text-white uppercase tracking-wider focus:outline-none focus:ring-2 focus:ring-secondary focus:ring-offset-2 transition-all duration-150 shadow-sm hover:-translate-y-0.5 active:translate-y-0 disabled:opacity-50']) }}>
    {{ $slot }}
</button>
