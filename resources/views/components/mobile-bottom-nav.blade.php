@php
    $hideOnRoute = request()->routeIs('products.show', 'checkout.index');

    $isHomeActive = request()->routeIs('home') || request()->is('/');
    $isCategoryActive = request()->is('produk*') || request()->is('kategori*') || request()->is('toko*');
    $isChatActive = request()->is('chat*');
    $isOrdersActive = request()->is('pesanan*') || request()->is('pembayaran*');
    $isAccountActive = request()->is('dashboard')
        || request()->is('profile*')
        || request()->is('alamat*')
        || request()->is('wishlist*')
        || request()->is('komplain*')
        || request()->is('notifikasi*')
        || request()->is('login')
        || request()->is('register');

    $unreadChat = (int) ($buyerUnreadChatCount ?? 0);
@endphp

@if (! $hideOnRoute)
    <nav
        x-data="{ hiddenForChat: {{ request()->routeIs('chat.index') && (request()->filled('conversation_id') || request()->filled('c')) ? 'true' : 'false' }} }"
        @toggle-mobile-bottom-nav.window="hiddenForChat = Boolean($event.detail?.hidden)"
        x-show="!hiddenForChat"
        aria-label="Navigasi Utama Mobile"
        class="md:hidden fixed bottom-0 inset-x-0 z-40 bg-white/95 backdrop-blur-md border-t border-slate-200 shadow-[0_-4px_20px_-4px_rgba(15,23,42,0.08)] pb-[env(safe-area-inset-bottom)]"
    >
        <div class="grid grid-cols-5 h-16 items-center px-1">
            {{-- 1. Beranda --}}
            <a
                href="{{ url('/') }}"
                class="flex flex-col items-center justify-center min-w-[44px] min-h-[44px] py-1 rounded-xl transition-all duration-150 active:scale-95 {{ $isHomeActive ? 'text-primary' : 'text-slate-500 hover:text-slate-800' }}"
                aria-current="{{ $isHomeActive ? 'page' : 'false' }}"
            >
                <svg class="w-6 h-6 {{ $isHomeActive ? 'stroke-[2.25]' : 'stroke-[1.75]' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M3 10.5L12 3l9 7.5M5 9.5V20a1 1 0 001 1h4v-6h4v6h4a1 1 0 001-1V9.5" />
                </svg>
                <span class="text-[11px] leading-tight mt-0.5 {{ $isHomeActive ? 'font-bold' : 'font-medium' }}">Beranda</span>
            </a>

            {{-- 2. Kategori --}}
            <a
                href="{{ route('products.index') }}"
                class="flex flex-col items-center justify-center min-w-[44px] min-h-[44px] py-1 rounded-xl transition-all duration-150 active:scale-95 {{ $isCategoryActive ? 'text-primary' : 'text-slate-500 hover:text-slate-800' }}"
                aria-current="{{ $isCategoryActive ? 'page' : 'false' }}"
            >
                <svg class="w-6 h-6 {{ $isCategoryActive ? 'stroke-[2.25]' : 'stroke-[1.75]' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M4 5a1 1 0 011-1h4a1 1 0 011 1v4a1 1 0 01-1 1H5a1 1 0 01-1-1V5zM14 5a1 1 0 011-1h4a1 1 0 011 1v4a1 1 0 01-1 1h-4a1 1 0 01-1-1V5zM4 15a1 1 0 011-1h4a1 1 0 011 1v4a1 1 0 01-1 1H5a1 1 0 01-1-1v-4zM14 15a1 1 0 011-1h4a1 1 0 011 1v4a1 1 0 01-1 1h-4a1 1 0 01-1-1v-4z" />
                </svg>
                <span class="text-[11px] leading-tight mt-0.5 {{ $isCategoryActive ? 'font-bold' : 'font-medium' }}">Kategori</span>
            </a>

            {{-- 3. Chat --}}
            <a
                href="{{ Auth::check() ? route('chat.index') : route('login') }}"
                class="flex flex-col items-center justify-center min-w-[44px] min-h-[44px] py-1 rounded-xl transition-all duration-150 active:scale-95 {{ $isChatActive ? 'text-primary' : 'text-slate-500 hover:text-slate-800' }}"
                aria-current="{{ $isChatActive ? 'page' : 'false' }}"
            >
                <div class="relative">
                    <svg class="w-6 h-6 {{ $isChatActive ? 'stroke-[2.25]' : 'stroke-[1.75]' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z" />
                    </svg>
                    @if ($unreadChat > 0)
                        <span class="absolute -top-1 -right-2 bg-tertiary text-slate-900 text-[10px] font-black rounded-full h-4 min-w-[1rem] px-1 flex items-center justify-center shadow-sm border border-white">
                            {{ $unreadChat > 99 ? '99+' : $unreadChat }}
                        </span>
                    @endif
                </div>
                <span class="text-[11px] leading-tight mt-0.5 {{ $isChatActive ? 'font-bold' : 'font-medium' }}">Chat</span>
            </a>

            {{-- 4. Pesanan --}}
            <a
                href="{{ Auth::check() ? route('orders.index') : route('login') }}"
                class="flex flex-col items-center justify-center min-w-[44px] min-h-[44px] py-1 rounded-xl transition-all duration-150 active:scale-95 {{ $isOrdersActive ? 'text-primary' : 'text-slate-500 hover:text-slate-800' }}"
                aria-current="{{ $isOrdersActive ? 'page' : 'false' }}"
            >
                <svg class="w-6 h-6 {{ $isOrdersActive ? 'stroke-[2.25]' : 'stroke-[1.75]' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4" />
                </svg>
                <span class="text-[11px] leading-tight mt-0.5 {{ $isOrdersActive ? 'font-bold' : 'font-medium' }}">Pesanan</span>
            </a>

            {{-- 5. Akun --}}
            <a
                href="{{ Auth::check() ? route('dashboard') : route('login') }}"
                class="flex flex-col items-center justify-center min-w-[44px] min-h-[44px] py-1 rounded-xl transition-all duration-150 active:scale-95 {{ $isAccountActive ? 'text-primary' : 'text-slate-500 hover:text-slate-800' }}"
                aria-current="{{ $isAccountActive ? 'page' : 'false' }}"
            >
                <svg class="w-6 h-6 {{ $isAccountActive ? 'stroke-[2.25]' : 'stroke-[1.75]' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                </svg>
                <span class="text-[11px] leading-tight mt-0.5 {{ $isAccountActive ? 'font-bold' : 'font-medium' }}">Akun</span>
            </a>
        </div>
    </nav>
@endif
