<button {{ $attributes->merge(['type' => 'submit', 'class' => 'inline-flex items-center justify-center px-5 py-2.5 bg-red-600 hover:bg-red-700 border border-transparent rounded-xl font-semibold text-xs text-white uppercase tracking-wider focus:outline-none focus:ring-2 focus:ring-red-500 focus:ring-offset-2 transition-all duration-150 shadow-sm disabled:opacity-50']) }}>
    {{ $slot }}
</button>
