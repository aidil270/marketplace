<button {{ $attributes->merge(['type' => 'button', 'class' => 'inline-flex items-center justify-center px-5 py-2.5 bg-transparent border border-primary text-primary rounded-xl font-semibold text-xs uppercase tracking-wider hover:bg-primary/5 active:bg-primary/10 focus:outline-none focus:ring-2 focus:ring-secondary focus:ring-offset-2 transition-all duration-150 shadow-sm disabled:opacity-50']) }}>
    {{ $slot }}
</button>
