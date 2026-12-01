<x-app-layout>
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8 space-y-6">
        <div class="bg-gradient-to-r from-secondary/10 to-primary/10 border border-emerald-200 rounded-2xl p-6 flex flex-col md:flex-row items-center justify-between gap-4">
            <div class="flex items-center space-x-4">
                <div class="w-16 h-16 rounded-2xl bg-gradient-to-tr from-secondary to-primary text-white flex items-center justify-center text-2xl font-black shadow-md">
                    {{ strtoupper(substr(Auth::user()->name, 0, 1)) }}
                </div>
                <div>
                    <h1 class="text-xl font-black text-gray-900">Halo, {{ Auth::user()->name }}!</h1>
                    <p class="text-xs text-gray-500 mt-0.5">{{ Auth::user()->email }} &bull; Member TokoKu</p>
                </div>
            </div>
            <div class="flex items-center gap-3">
                <a href="{{ url('/') }}" class="px-5 py-2.5 bg-primary hover:bg-emerald-700 text-white font-bold text-xs rounded-xl shadow-sm transition flex items-center gap-2">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z"/></svg>
                    Mulai Belanja
                </a>
                <a href="{{ route('orders.index') }}" class="px-5 py-2.5 bg-white border border-secondary text-secondary hover:bg-blue-50 font-bold text-xs rounded-xl shadow-sm transition flex items-center gap-1.5">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/></svg>
                    Pesanan Saya
                </a>
                <a href="{{ route('profile.edit') }}" class="px-5 py-2.5 bg-white border border-gray-200 hover:bg-gray-50 text-gray-700 font-bold text-xs rounded-xl shadow-sm transition">
                    Pengaturan Profil
                </a>
            </div>
        </div>

        <!-- Quick Status Cards Linked to Orders -->
        <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
            <a href="{{ route('orders.index', ['status' => 'pending']) }}" class="bg-white p-5 rounded-2xl border border-gray-100 shadow-sm flex items-center space-x-3 hover:border-amber-300 transition">
                <div class="w-10 h-10 rounded-xl bg-blue-50 text-secondary flex items-center justify-center shrink-0">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                </div>
                <div>
                    <div class="text-xs text-gray-500">Menunggu Bayar</div>
                    <div class="text-lg font-black text-gray-900">
                        {{ Auth::user()->orders()->where('status', 'pending')->count() }}
                    </div>
                </div>
            </a>

            <a href="{{ route('orders.index', ['status' => 'processing']) }}" class="bg-white p-5 rounded-2xl border border-gray-100 shadow-sm flex items-center space-x-3 hover:border-blue-300 transition">
                <div class="w-10 h-10 rounded-xl bg-amber-50 text-amber-600 flex items-center justify-center shrink-0">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 8h14M5 8a2 2 0 110-4h14a2 2 0 110 4M5 8v10a2 2 0 002 2h10a2 2 0 002-2V8m-9 4h4"/></svg>
                </div>
                <div>
                    <div class="text-xs text-gray-500">Sedang Diproses</div>
                    <div class="text-lg font-black text-gray-900">
                        {{ Auth::user()->orders()->where('status', 'processing')->count() }}
                    </div>
                </div>
            </a>

            <a href="{{ route('orders.index', ['status' => 'shipped']) }}" class="bg-white p-5 rounded-2xl border border-gray-100 shadow-sm flex items-center space-x-3 hover:border-purple-300 transition">
                <div class="w-10 h-10 rounded-xl bg-purple-50 text-purple-600 flex items-center justify-center shrink-0">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16V6a1 1 0 00-1-1H4a1 1 0 00-1 1v10a1 1 0 001 1h1m8-1a1 1 0 01-1 1H9m4-1V8a1 1 0 011-1h2.586a1 1 0 01.707.293l3.414 3.414a1 1 0 01.293.707V16a1 1 0 01-1 1h-1m-6-1a1 1 0 001 1h1M5 17a2 2 0 104 0m-4 0a2 2 0 114 0m6 0a2 2 0 104 0m-4 0a2 2 0 114 0"/></svg>
                </div>
                <div>
                    <div class="text-xs text-gray-500">Dalam Pengiriman</div>
                    <div class="text-lg font-black text-gray-900">
                        {{ Auth::user()->orders()->where('status', 'shipped')->count() }}
                    </div>
                </div>
            </a>

            <a href="{{ route('orders.index', ['status' => 'completed']) }}" class="bg-white p-5 rounded-2xl border border-gray-100 shadow-sm flex items-center space-x-3 hover:border-emerald-300 transition">
                <div class="w-10 h-10 rounded-xl bg-emerald-50 text-primary flex items-center justify-center shrink-0">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                </div>
                <div>
                    <div class="text-xs text-gray-500">Pesanan Selesai</div>
                    <div class="text-lg font-black text-gray-900">
                        {{ Auth::user()->orders()->where('status', 'completed')->count() }}
                    </div>
                </div>
            </a>
        </div>

        <!-- Menu Akun Lengkap -->
        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-5 sm:p-6">
            <h2 class="text-sm sm:text-base font-extrabold text-slate-900 mb-4 font-heading">Menu Akun</h2>
            <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-4 gap-3">
                <a href="{{ route('profile.edit') }}" class="flex items-center gap-3 p-3.5 rounded-xl border border-slate-200 hover:border-primary/40 hover:bg-blue-50/40 transition min-h-[52px]">
                    <div class="w-9 h-9 rounded-lg bg-slate-100 text-slate-700 flex items-center justify-center shrink-0">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg>
                    </div>
                    <div class="min-w-0">
                        <div class="text-xs font-bold text-slate-900 truncate">Profil &amp; Pengaturan</div>
                        <div class="text-[11px] text-slate-500 truncate">Ubah data &amp; sandi</div>
                    </div>
                </a>

                <a href="{{ route('addresses.index') }}" class="flex items-center gap-3 p-3.5 rounded-xl border border-slate-200 hover:border-primary/40 hover:bg-blue-50/40 transition min-h-[52px]">
                    <div class="w-9 h-9 rounded-lg bg-sky-50 text-secondary flex items-center justify-center shrink-0">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                    </div>
                    <div class="min-w-0">
                        <div class="text-xs font-bold text-slate-900 truncate">Alamat Pengiriman</div>
                        <div class="text-[11px] text-slate-500 truncate">Kelola alamat tujuan</div>
                    </div>
                </a>

                <a href="{{ route('wishlist.index') }}" class="flex items-center gap-3 p-3.5 rounded-xl border border-slate-200 hover:border-primary/40 hover:bg-blue-50/40 transition min-h-[52px]">
                    <div class="w-9 h-9 rounded-lg bg-rose-50 text-rose-500 flex items-center justify-center shrink-0">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4.318 6.318a4.5 4.5 0 000 6.364L12 20.364l7.682-7.682a4.5 4.5 0 00-6.364-6.364L12 7.636l-1.318-1.318a4.5 4.5 0 00-6.364 0z"/></svg>
                    </div>
                    <div class="min-w-0">
                        <div class="text-xs font-bold text-slate-900 truncate">Wishlist Saya</div>
                        <div class="text-[11px] text-slate-500 truncate">Produk favorit</div>
                    </div>
                </a>

                <a href="{{ route('orders.index') }}" class="flex items-center gap-3 p-3.5 rounded-xl border border-slate-200 hover:border-primary/40 hover:bg-blue-50/40 transition min-h-[52px]">
                    <div class="w-9 h-9 rounded-lg bg-blue-50 text-primary flex items-center justify-center shrink-0">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/></svg>
                    </div>
                    <div class="min-w-0">
                        <div class="text-xs font-bold text-slate-900 truncate">Riwayat Pesanan</div>
                        <div class="text-[11px] text-slate-500 truncate">Lacak &amp; bayar order</div>
                    </div>
                </a>

                <a href="{{ route('complaints.index') }}" class="flex items-center gap-3 p-3.5 rounded-xl border border-slate-200 hover:border-primary/40 hover:bg-blue-50/40 transition min-h-[52px]">
                    <div class="w-9 h-9 rounded-lg bg-amber-50 text-amber-600 flex items-center justify-center shrink-0">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                    </div>
                    <div class="min-w-0">
                        <div class="text-xs font-bold text-slate-900 truncate">Komplain</div>
                        <div class="text-[11px] text-slate-500 truncate">Pusat resolusi</div>
                    </div>
                </a>

                @if(Auth::user()->isSeller() && Auth::user()->store)
                    <a href="{{ route('seller.dashboard') }}" class="flex items-center gap-3 p-3.5 rounded-xl border border-sky-200 bg-sky-50/40 hover:bg-sky-50 transition min-h-[52px]">
                        <div class="w-9 h-9 rounded-lg bg-sky-100 text-secondary flex items-center justify-center shrink-0">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/></svg>
                        </div>
                        <div class="min-w-0">
                            <div class="text-xs font-bold text-slate-900 truncate">Seller Center</div>
                            <div class="text-[11px] text-secondary truncate">Kelola toko Anda</div>
                        </div>
                    </a>
                @else
                    <a href="{{ route('seller.register') }}" class="flex items-center gap-3 p-3.5 rounded-xl border border-blue-200 bg-blue-50/40 hover:bg-blue-50 transition min-h-[52px]">
                        <div class="w-9 h-9 rounded-lg bg-blue-100 text-primary flex items-center justify-center shrink-0">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6"/></svg>
                        </div>
                        <div class="min-w-0">
                            <div class="text-xs font-bold text-slate-900 truncate">Mulai Jual</div>
                            <div class="text-[11px] text-primary truncate">Buka toko gratis</div>
                        </div>
                    </a>
                @endif

                @if(Auth::user()->isAdmin())
                    <a href="{{ route('admin.dashboard') }}" class="flex items-center gap-3 p-3.5 rounded-xl border border-indigo-200 bg-indigo-50/40 hover:bg-indigo-50 transition min-h-[52px]">
                        <div class="w-9 h-9 rounded-lg bg-indigo-100 text-indigo-700 flex items-center justify-center shrink-0">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                        </div>
                        <div class="min-w-0">
                            <div class="text-xs font-bold text-slate-900 truncate">Panel Admin</div>
                            <div class="text-[11px] text-indigo-700 truncate">Kelola platform</div>
                        </div>
                    </a>
                @endif

                <form method="POST" action="{{ route('logout') }}" class="contents">
                    @csrf
                    <button type="submit" class="flex items-center gap-3 p-3.5 rounded-xl border border-red-200 bg-red-50/40 hover:bg-red-50 transition text-left min-h-[52px]">
                        <div class="w-9 h-9 rounded-lg bg-red-100 text-red-600 flex items-center justify-center shrink-0">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/></svg>
                        </div>
                        <div class="min-w-0">
                            <div class="text-xs font-bold text-red-600 truncate">Keluar</div>
                            <div class="text-[11px] text-red-500 truncate">Akhiri sesi</div>
                        </div>
                    </button>
                </form>
            </div>
        </div>
    </div>
</x-app-layout>
