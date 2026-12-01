<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ config('app.name', 'TokoKu') }} - Marketplace Terlengkap & Terpercaya</title>

        <!-- Fonts -->
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=inter:400,500,600,700|plus-jakarta-sans:600,700,800&display=swap" rel="stylesheet" />

        <!-- Styles & Scripts -->
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="font-sans antialiased bg-slate-50 text-slate-900 flex flex-col min-h-screen {{ request()->routeIs('checkout.index') ? 'pb-6 md:pb-0' : (request()->routeIs('products.show') ? 'pb-20 md:pb-0' : 'pb-[calc(4.5rem+env(safe-area-inset-bottom))] md:pb-0') }}">
        <!-- Master Navigation -->
        @include('layouts.navigation')

        <!-- Flash Session Messages -->
        @if (session('success'))
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 mt-4 w-full">
                <div class="bg-blue-50/80 border-l-4 border-primary text-slate-800 p-4 rounded-r-xl shadow-sm flex items-center justify-between border border-blue-100">
                    <div class="flex items-center space-x-2">
                        <svg class="w-5 h-5 text-secondary" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/></svg>
                        <span class="text-sm font-medium">{{ session('success') }}</span>
                    </div>
                </div>
            </div>
        @endif

        @if (session('error'))
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 mt-4 w-full">
                <div class="bg-red-50/80 border-l-4 border-red-500 text-slate-800 p-4 rounded-r-xl shadow-sm flex items-center justify-between border border-red-100">
                    <div class="flex items-center space-x-2">
                        <svg class="w-5 h-5 text-red-500" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7 4a1 1 0 11-2 0 1 1 0 012 0zm-1-9a1 1 0 00-1 1v4a1 1 0 102 0V6a1 1 0 00-1-1z" clip-rule="evenodd"/></svg>
                        <span class="text-sm font-medium">{{ session('error') }}</span>
                    </div>
                </div>
            </div>
        @endif

        <!-- Main Content -->
        <main class="flex-grow">
            {{ $slot }}
        </main>

        <!-- Marketplace Footer (Apex Tech Commerce Style) -->
        <footer class="bg-white border-t border-slate-200 mt-12 text-sm text-slate-600">
            <!-- Features Highlights -->
            <div class="border-b border-slate-200 bg-slate-50/80 py-6">
                <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 grid grid-cols-2 md:grid-cols-4 gap-6 text-center md:text-left">
                    <div class="flex items-center space-x-3 justify-center md:justify-start">
                        <div class="w-10 h-10 rounded-xl bg-blue-50 text-primary border border-blue-100 flex items-center justify-center shrink-0">
                            <svg class="w-5 h-5 text-primary" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/></svg>
                        </div>
                        <div>
                            <h4 class="font-bold text-slate-900 text-xs sm:text-sm font-heading">100% Produk Original</h4>
                            <p class="text-[11px] text-slate-500">Jaminan uang kembali jika palsu</p>
                        </div>
                    </div>
                    <div class="flex items-center space-x-3 justify-center md:justify-start">
                        <div class="w-10 h-10 rounded-xl bg-sky-50 text-secondary border border-sky-100 flex items-center justify-center shrink-0">
                            <svg class="w-5 h-5 text-secondary" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        </div>
                        <div>
                            <h4 class="font-bold text-slate-900 text-xs sm:text-sm font-heading">Pengiriman Cepat</h4>
                            <p class="text-[11px] text-slate-500">Dukungan ekspedisi terpercaya</p>
                        </div>
                    </div>
                    <div class="flex items-center space-x-3 justify-center md:justify-start">
                        <div class="w-10 h-10 rounded-xl bg-blue-50 text-primary border border-blue-100 flex items-center justify-center shrink-0">
                            <svg class="w-5 h-5 text-primary" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z"/></svg>
                        </div>
                        <div>
                            <h4 class="font-bold text-slate-900 text-xs sm:text-sm font-heading">Transaksi Aman</h4>
                            <p class="text-[11px] text-slate-500">Dana ditahan hingga barang diterima</p>
                        </div>
                    </div>
                    <div class="flex items-center space-x-3 justify-center md:justify-start">
                        <div class="w-10 h-10 rounded-xl bg-sky-50 text-secondary border border-sky-100 flex items-center justify-center shrink-0">
                            <svg class="w-5 h-5 text-secondary" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18.364 5.636l-3.536 3.536m0 5.656l3.536 3.536M9.172 9.172L5.636 5.636m3.536 9.192l-3.536 3.536M21 12a9 9 0 11-18 0 9 9 0 0118 0zm-5 0a4 4 0 11-8 0 4 4 0 018 0z"/></svg>
                        </div>
                        <div>
                            <h4 class="font-bold text-slate-900 text-xs sm:text-sm font-heading">Layanan 24/7</h4>
                            <p class="text-[11px] text-slate-500">Pusat bantuan pelanggan siap membantu</p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Footer Links -->
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10 grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 gap-8">
                <div>
                    <h5 class="text-xs font-bold uppercase tracking-wider text-slate-900 mb-3 font-heading">Layanan Pelanggan</h5>
                    <ul class="space-y-2 text-xs">
                        <li><a href="#" class="hover:text-primary transition">Pusat Bantuan</a></li>
                        <li><a href="#" class="hover:text-primary transition">Cara Membeli</a></li>
                        <li><a href="#" class="hover:text-primary transition">Pengiriman & Pelacakan</a></li>
                        <li><a href="#" class="hover:text-primary transition">Pengembalian Barang & Dana</a></li>
                        <li><a href="#" class="hover:text-primary transition">Garansi {{ config('app.name', 'TokoKu') }}</a></li>
                    </ul>
                </div>
                <div>
                    <h5 class="text-xs font-bold uppercase tracking-wider text-slate-900 mb-3 font-heading">Jelajahi {{ config('app.name', 'TokoKu') }}</h5>
                    <ul class="space-y-2 text-xs">
                        <li><a href="#" class="hover:text-primary transition">Tentang Kami</a></li>
                        <li><a href="#" class="hover:text-primary transition">Karir</a></li>
                        <li><a href="#" class="hover:text-primary transition">Kebijakan Privasi</a></li>
                        <li><a href="#" class="hover:text-primary transition">Syarat & Ketentuan</a></li>
                        <li><a href="#" class="hover:text-primary transition">Mitra Penjual</a></li>
                    </ul>
                </div>
                <div>
                    <h5 class="text-xs font-bold uppercase tracking-wider text-slate-900 mb-3 font-heading">Metode Pembayaran</h5>
                    <div class="grid grid-cols-3 gap-2">
                        <span class="bg-slate-100 p-2 text-center rounded-lg text-[11px] font-bold text-slate-700 border border-slate-200">BCA</span>
                        <span class="bg-slate-100 p-2 text-center rounded-lg text-[11px] font-bold text-slate-700 border border-slate-200">Mandiri</span>
                        <span class="bg-slate-100 p-2 text-center rounded-lg text-[11px] font-bold text-slate-700 border border-slate-200">BRI</span>
                        <span class="bg-slate-100 p-2 text-center rounded-lg text-[11px] font-bold text-slate-700 border border-slate-200">BNI</span>
                        <span class="bg-slate-100 p-2 text-center rounded-lg text-[11px] font-bold text-slate-700 border border-slate-200">QRIS</span>
                        <span class="bg-slate-100 p-2 text-center rounded-lg text-[11px] font-bold text-slate-700 border border-slate-200">COD</span>
                    </div>
                    <h5 class="text-xs font-bold uppercase tracking-wider text-slate-900 mt-4 mb-2 font-heading">Jasa Pengiriman</h5>
                    <div class="flex flex-wrap gap-2 text-[11px] font-semibold text-slate-600">
                        <span class="bg-slate-100 px-2.5 py-1 rounded-lg border border-slate-200">JNE</span>
                        <span class="bg-slate-100 px-2.5 py-1 rounded-lg border border-slate-200">J&T</span>
                        <span class="bg-slate-100 px-2.5 py-1 rounded-lg border border-slate-200">SiCepat</span>
                        <span class="bg-slate-100 px-2.5 py-1 rounded-lg border border-slate-200">GoSend</span>
                    </div>
                </div>
            </div>

            <!-- Bottom Copyright -->
            <div class="border-t border-slate-200 py-4 bg-slate-50 text-center text-xs text-slate-500">
                <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 flex flex-col sm:flex-row justify-between items-center gap-2">
                    <p>&copy; {{ date('Y') }} {{ config('app.name', 'TokoKu') }}. Hak Cipta Dilindungi Undang-Undang.</p>
                    <p>Negara: <span class="font-semibold text-slate-700">Indonesia</span></p>
                </div>
            </div>
        </footer>
        @stack('scripts')
    </body>
</html>
