<x-seller-layout title="Detail Pesanan">
    <x-slot name="header">
        Detail Pesanan: {{ $order->invoice_number }}
    </x-slot>

    <div class="max-w-4xl mx-auto space-y-6">
        <!-- Notification Alert -->
        @if (session('success'))
            <div class="p-4 bg-emerald-50 border-l-4 border-emerald-500 rounded-r-xl text-emerald-800 text-xs font-semibold flex items-center justify-between shadow-sm">
                <span>{{ session('success') }}</span>
            </div>
        @endif

        @if (session('error'))
            <div class="p-4 bg-rose-50 border-l-4 border-rose-500 rounded-r-xl text-rose-800 text-xs font-semibold">
                {{ session('error') }}
            </div>
        @endif

        <!-- 1. Header Ringkasan Pesanan -->
        <div class="bg-white rounded-2xl border border-slate-200 p-6 shadow-sm flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4">
            <div>
                <span class="text-xs text-slate-400 font-mono">Invoice Pesanan</span>
                <h2 class="text-xl font-black text-slate-900 font-mono">{{ $order->invoice_number }}</h2>
                <p class="text-xs text-slate-500 mt-1">
                    Waktu Transaksi: {{ $order->created_at->translatedFormat('d F Y, H:i:s') }}
                </p>
            </div>

            <div>
                @switch($order->status)
                    @case('processing')
                        <div class="text-right">
                            <span class="inline-flex items-center gap-1.5 px-3 py-1 bg-amber-50 text-amber-700 font-bold rounded-full text-xs border border-amber-200">
                                <span class="w-2 h-2 rounded-full bg-amber-500 animate-pulse"></span>
                                Perlu Diproses (Siap Kirim)
                            </span>
                            <span class="block text-[10px] text-slate-400 mt-1">Pembayaran sudah diterima</span>
                        </div>
                        @break
                    @case('shipped')
                        <div class="text-right">
                            <span class="inline-flex items-center gap-1.5 px-3 py-1 bg-sky-50 text-secondary font-bold rounded-full text-xs border border-sky-200">
                                <span class="w-2 h-2 rounded-full bg-secondary"></span>
                                {{ $order->status_label }}
                            </span>
                            <span class="block text-[10px] text-slate-400 mt-1">
                                {{ $order->isSellerDelivery() ? ($order->seller_delivered_at ? 'Menunggu pembeli mengonfirmasi penerimaan' : 'Penjual sedang mengantar pesanan') : 'Pesanan dalam perjalanan kurir' }}
                            </span>
                        </div>
                        @break
                    @case('completed')
                        <div class="text-right">
                            <span class="inline-flex items-center gap-1.5 px-3 py-1 bg-emerald-50 text-emerald-700 font-bold rounded-full text-xs border border-emerald-200">
                                <span class="w-2 h-2 rounded-full bg-emerald-600"></span>
                                Pesanan Selesai
                            </span>
                            <span class="block text-[10px] text-slate-400 mt-1">Barang telah diterima pembeli</span>
                        </div>
                        @break
                    @case('cancelled')
                        <div class="text-right">
                            <span class="inline-flex items-center gap-1.5 px-3 py-1 bg-rose-50 text-rose-700 font-bold rounded-full text-xs border border-rose-200">
                                Dibatalkan
                            </span>
                        </div>
                        @break
                    @default
                        <div class="text-right">
                            <span class="inline-flex items-center gap-1.5 px-3 py-1 bg-slate-100 text-slate-600 font-bold rounded-full text-xs border border-slate-200">
                                Menunggu Pembayaran
                            </span>
                            <span class="block text-[10px] text-slate-400 mt-1">Menunggu konfirmasi payment gateway</span>
                        </div>
                @endswitch
            </div>
        </div>

        <!-- 2. Aksi Pengelolaan Pesanan Jasa / Pengantaran / Pengiriman -->
        @if ($order->isServiceOrder())
            <div class="bg-gradient-to-r from-sky-50/80 via-indigo-50/40 to-white border border-sky-200 rounded-2xl p-6 shadow-sm space-y-4">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                    <div class="flex items-center gap-3">
                        <div class="w-10 h-10 rounded-xl bg-sky-100 text-secondary flex items-center justify-center shrink-0">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 13.255A23.931 23.931 0 0112 15c-3.183 0-6.22-.62-9-1.745M16 6V4a2 2 0 00-2-2h-4a2 2 0 00-2 2v2m4 6h.01M5 20h14a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/>
                            </svg>
                        </div>
                        <div>
                            <h3 class="font-bold text-slate-900 text-sm font-heading">Pesanan Jasa / Layanan</h3>
                            <p class="text-xs text-slate-600 mt-0.5">
                                Pelanggan: <strong>{{ $order->user->name ?? 'Pelanggan' }}</strong> &bull;
                                Pelayanan: <strong>{{ $order->service_mode_label ?? 'Online / Digital' }}</strong> &bull;
                                Estimasi: <strong>{{ $order->shipping_estimate ?? '-' }}</strong> &bull;
                                Pembayaran: <strong class="uppercase">{{ $order->payment->status ?? 'pending' }}</strong>
                            </p>
                        </div>
                    </div>
                    <form method="POST" action="{{ route('seller.orders.contact-buyer', $order->invoice_number) }}">
                        @csrf
                        <button type="submit" class="min-h-[40px] px-4 py-2 rounded-xl bg-white hover:bg-sky-50 border border-sky-200 text-secondary text-xs font-bold transition inline-flex items-center gap-1.5">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z"/></svg>
                            <span>Hubungi Pelanggan</span>
                        </button>
                    </form>
                </div>

                @if ($order->service_location)
                    <div class="p-3 rounded-xl bg-white border border-slate-200 text-xs text-slate-700">
                        <span class="font-bold text-slate-900">Lokasi Pelayanan:</span> {{ $order->service_location }}
                    </div>
                @endif

                @if ($order->notes)
                    <div class="p-3 rounded-xl bg-white border border-slate-200 text-xs text-slate-700">
                        <span class="font-bold text-slate-900">Catatan Kebutuhan Pelanggan:</span> {{ $order->notes }}
                    </div>
                @endif

                <div class="flex flex-wrap items-center gap-3 pt-1">
                    @if ($order->status === 'processing')
                        <form method="POST" action="{{ route('seller.orders.start-service', $order->invoice_number) }}" x-data="{ submitting: false }" @submit="submitting = true">
                            @csrf
                            <button type="submit" :disabled="submitting" class="min-h-[44px] px-5 py-2.5 bg-primary hover:bg-primary/90 disabled:opacity-60 text-white text-xs font-bold rounded-xl shadow-sm transition inline-flex items-center gap-2">
                                <span x-text="submitting ? 'Memproses...' : 'Mulai Pengerjaan'"></span>
                            </button>
                        </form>
                    @elseif ($order->status === 'shipped' && $order->service_completed_at === null)
                        <form method="POST" action="{{ route('seller.orders.complete-service', $order->invoice_number) }}" x-data="{ submitting: false }" @submit="submitting = true">
                            @csrf
                            <button type="submit" :disabled="submitting" class="min-h-[44px] px-5 py-2.5 bg-emerald-600 hover:bg-emerald-700 disabled:opacity-60 text-white text-xs font-bold rounded-xl shadow-sm transition inline-flex items-center gap-2">
                                <span x-text="submitting ? 'Menyimpan...' : 'Tandai Pekerjaan Selesai'"></span>
                            </button>
                        </form>
                    @elseif ($order->status === 'shipped' && $order->service_completed_at !== null)
                        <div class="px-4 py-2.5 rounded-xl bg-amber-50 border border-amber-200 text-xs text-amber-800 font-semibold">
                            Pekerjaan telah ditandai selesai pada {{ $order->service_completed_at->translatedFormat('d M Y, H:i') }}. Menunggu konfirmasi dari pelanggan.
                        </div>
                    @endif
                </div>
            </div>
        @elseif ($order->isSellerDelivery())
            <div class="bg-gradient-to-r from-emerald-50/70 via-sky-50/50 to-white border border-emerald-200 rounded-2xl p-6 shadow-sm space-y-4">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                    <div class="flex items-center gap-3">
                        <div class="w-10 h-10 rounded-xl bg-emerald-100 text-emerald-700 flex items-center justify-center shrink-0">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 17a2 2 0 104 0m-4 0a2 2 0 114 0m6 0a2 2 0 104 0m-4 0a2 2 0 114 0M3 13l2-5h8l2 5m-12 0h14m-2 0l2-3h3l1 3" />
                            </svg>
                        </div>
                        <div>
                            <h3 class="font-bold text-slate-900 text-sm font-heading">Pengantaran Langsung oleh Penjual</h3>
                            <p class="text-xs text-slate-600 mt-0.5">
                                Estimasi: <strong>{{ $order->shipping_estimate ?? '-' }}</strong> &bull;
                                Biaya Pengantaran: <strong>{{ (float) $order->shipping_cost <= 0 ? 'Gratis (Rp 0)' : 'Rp' . number_format($order->shipping_cost, 0, ',', '.') }}</strong> &bull;
                                Pembayaran: <strong class="uppercase">{{ $order->payment->status ?? 'pending' }}</strong>
                            </p>
                        </div>
                    </div>
                    <form method="POST" action="{{ route('seller.orders.contact-buyer', $order->invoice_number) }}">
                        @csrf
                        <button type="submit" class="min-h-[40px] px-4 py-2 rounded-xl bg-white hover:bg-emerald-50 border border-emerald-200 text-emerald-700 text-xs font-bold transition inline-flex items-center gap-1.5">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z"/></svg>
                            <span>Hubungi Pembeli</span>
                        </button>
                    </form>
                </div>

                @if ($order->notes)
                    <div class="p-3 rounded-xl bg-white border border-slate-200 text-xs text-slate-700">
                        <span class="font-bold text-slate-900">Catatan Pembeli:</span> {{ $order->notes }}
                    </div>
                @endif

                <div class="flex flex-wrap items-center gap-3 pt-1">
                    @if ($order->status === 'processing')
                        <form method="POST" action="{{ route('seller.orders.start-delivery', $order->invoice_number) }}" x-data="{ submitting: false }" @submit="submitting = true">
                            @csrf
                            <button type="submit" :disabled="submitting" class="min-h-[44px] px-5 py-2.5 bg-primary hover:bg-primary/90 disabled:opacity-60 text-white text-xs font-bold rounded-xl shadow-sm transition inline-flex items-center gap-2">
                                <span x-text="submitting ? 'Memproses...' : 'Mulai Pengantaran'"></span>
                            </button>
                        </form>
                    @elseif ($order->status === 'shipped' && $order->seller_delivered_at === null)
                        <form method="POST" action="{{ route('seller.orders.mark-delivered', $order->invoice_number) }}" x-data="{ submitting: false }" @submit="submitting = true">
                            @csrf
                            <button type="submit" :disabled="submitting" class="min-h-[44px] px-5 py-2.5 bg-emerald-600 hover:bg-emerald-700 disabled:opacity-60 text-white text-xs font-bold rounded-xl shadow-sm transition inline-flex items-center gap-2">
                                <span x-text="submitting ? 'Menyimpan...' : 'Tandai Sudah Diantar'"></span>
                            </button>
                        </form>
                    @elseif ($order->status === 'shipped' && $order->seller_delivered_at !== null)
                        <div class="px-4 py-2.5 rounded-xl bg-amber-50 border border-amber-200 text-xs text-amber-800 font-semibold">
                            Pesanan telah ditandai sudah diantar pada {{ $order->seller_delivered_at->translatedFormat('d M Y, H:i') }}. Menunggu konfirmasi penerimaan dari pembeli.
                        </div>
                    @endif
                </div>
            </div>
        @elseif ($order->status === 'processing')
            <div class="bg-gradient-to-r from-amber-50/60 via-sky-50/60 to-primary/5 border border-primary/20 rounded-2xl p-6 shadow-sm">
                <div class="flex items-center gap-2 mb-3">
                    <span class="w-3 h-3 rounded-full bg-primary animate-ping"></span>
                    <h3 class="font-bold text-slate-900 text-sm font-heading">Aksi Penjual: Input Resi Pengiriman</h3>
                </div>
                <p class="text-xs text-slate-600 mb-4">
                    Pesanan ini telah lunas dibayar. Silakan kemas produk dan masukkan kurir pengiriman beserta nomor resi resmi di bawah ini.
                </p>

                <form method="POST" action="{{ route('seller.orders.ship', $order->invoice_number) }}" @submit="submitting = true" x-data="{ submitting: false }" class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                    @csrf
                    <div>
                        <label class="block text-xs font-bold text-slate-700 uppercase mb-1">Kurir Pengiriman <span class="text-rose-500">*</span></label>
                        <select name="courier_name" required class="w-full text-xs border-slate-300 rounded-xl focus:ring-primary focus:border-primary shadow-sm py-2">
                            <option value="JNE">JNE Express</option>
                            <option value="J&T">J&T Express</option>
                            <option value="SiCepat">SiCepat Ekspres</option>
                            <option value="AnterAja">AnterAja</option>
                            <option value="ID Express">ID Express</option>
                            <option value="Ninja Xpress">Ninja Xpress</option>
                            <option value="Pos Indonesia">Pos Indonesia</option>
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 uppercase mb-1">Nomor Resi Pengiriman <span class="text-rose-500">*</span></label>
                        <input type="text" name="tracking_number" required placeholder="Contoh: JNE123456789ID"
                            class="w-full text-xs font-mono uppercase border-slate-300 rounded-xl focus:ring-primary focus:border-primary shadow-sm py-2" />
                    </div>

                    <div class="flex items-end">
                        <button type="submit" :disabled="submitting" class="w-full min-h-[44px] py-2.5 px-4 bg-primary hover:bg-primary-hover text-white text-xs font-bold rounded-xl shadow-sm transition flex items-center justify-center gap-2 disabled:opacity-50">
                            <template x-if="submitting">
                                <span class="flex items-center gap-1.5">
                                    <svg class="w-4 h-4 animate-spin text-white" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8z"></path></svg>
                                    <span>Memproses...</span>
                                </span>
                            </template>
                            <template x-if="!submitting">
                                <span class="flex items-center gap-1.5">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                                    <span>Kirim Pesanan Sekarang</span>
                                </span>
                            </template>
                        </button>
                    </div>
                </form>
            </div>
        @endif

        <!-- Informasi Pengiriman Terdata -->
        @if ($order->shipment && $order->shipment->tracking_number)
            <div class="bg-sky-50 border border-sky-200 rounded-2xl p-5 text-xs text-sky-900 flex flex-col sm:flex-row items-start sm:items-center justify-between gap-3 shadow-sm">
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 rounded-xl bg-sky-100 text-secondary flex items-center justify-center shrink-0">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16V6a1 1 0 00-1-1H4a1 1 0 00-1 1v10a1 1 0 001 1h1m8-1a1 1 0 01-1 1H9m4-1V8a1 1 0 011-1h2.586a1 1 0 01.707.293l3.414 3.414a1 1 0 01.293.707V16a1 1 0 01-1 1h-1m-6-1a1 1 0 001 1h1M5 17a2 2 0 104 0m-4 0a2 2 0 114 0m6 0a2 2 0 104 0m-4 0a2 2 0 114 0"/></svg>
                    </div>
                    <div>
                        <span class="font-bold block">Resi Pengiriman Aktif:</span>
                        <span class="font-mono text-sm font-bold text-secondary">{{ $order->shipment->courier_name }} - {{ $order->shipment->tracking_number }}</span>
                        <span class="text-[11px] text-sky-700 block mt-0.5">Dikirim pada: {{ $order->shipment->shipped_at?->translatedFormat('d F Y, H:i') ?? '-' }}</span>
                    </div>
                </div>
                <span class="px-2.5 py-1 bg-white rounded-lg text-[10px] font-bold text-secondary border border-sky-200">
                    Status: {{ ucfirst($order->shipment->shipment_status) }}
                </span>
            </div>
        @endif

        <!-- 3. Rincian Pembeli & Alamat -->
        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            <!-- Data Pembeli -->
            <div class="bg-white rounded-2xl border border-slate-200 p-6 shadow-sm space-y-3">
                <h4 class="font-bold text-slate-900 text-xs uppercase tracking-wider border-b border-slate-100 pb-2 font-heading">Informasi Pembeli</h4>
                <div class="space-y-1 text-xs">
                    <p class="font-bold text-slate-800">{{ $order->user->name ?? 'Pembeli' }}</p>
                    <p class="text-slate-500">{{ $order->user->email ?? '-' }}</p>
                    <p class="text-slate-500">Telepon: {{ $order->user->phone ?? '-' }}</p>
                </div>
            </div>

            <!-- Alamat Pengiriman -->
            <div class="bg-white rounded-2xl border border-slate-200 p-6 shadow-sm space-y-3">
                <h4 class="font-bold text-slate-900 text-xs uppercase tracking-wider border-b border-slate-100 pb-2 font-heading">Alamat Pengiriman</h4>
                <div class="text-xs text-slate-600 leading-relaxed">
                    {{ $order->shipping_address ?? 'Tidak ada data alamat.' }}
                </div>
            </div>
        </div>

        <!-- 4. Daftar Produk Pesanan -->
        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
            <div class="px-6 py-4 border-b border-slate-100">
                <h4 class="font-bold text-slate-900 text-xs uppercase tracking-wider font-heading">Produk yang Dipesan</h4>
            </div>

            <div class="divide-y divide-slate-100">
                @foreach ($order->items as $item)
                    <div class="p-6 flex items-center justify-between gap-4">
                        <div class="flex items-center gap-4">
                            <div class="w-14 h-14 rounded-xl bg-slate-100 border border-slate-200 overflow-hidden shrink-0">
                                @if ($item->product?->primaryImage)
                                    <img src="{{ $item->product->primaryImage->image_path }}" alt="{{ $item->product_name }}" class="w-full h-full object-cover">
                                @else
                                    <div class="w-full h-full flex items-center justify-center text-slate-400">
                                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                                    </div>
                                @endif
                            </div>
                            <div>
                                <h5 class="text-xs sm:text-sm font-bold text-slate-900">{{ $item->product_name }}</h5>
                                @if ($item->variant_name)
                                    <span class="inline-block text-[10px] text-slate-600 bg-slate-100 px-2 py-0.5 rounded mt-1">
                                        Variasi: {{ $item->variant_name }}
                                    </span>
                                @endif
                                <div class="text-xs text-slate-500 mt-1 tabular-price">
                                    Rp{{ number_format($item->product_price, 0, ',', '.') }} &times; {{ $item->quantity }}
                                </div>
                            </div>
                        </div>

                        <div class="text-right">
                            <span class="text-xs sm:text-sm font-bold text-slate-900 tabular-price">
                                Rp{{ number_format($item->subtotal, 0, ',', '.') }}
                            </span>
                        </div>
                    </div>
                @endforeach
            </div>

            <!-- Rincian Biaya -->
            <div class="p-6 bg-slate-50 border-t border-slate-100 space-y-2 text-xs">
                <div class="flex justify-between text-slate-600">
                    <span>Subtotal Produk</span>
                    <span class="tabular-price">Rp{{ number_format($order->total_amount, 0, ',', '.') }}</span>
                </div>
                <div class="flex justify-between text-slate-600">
                    <span>Ongkos Kirim</span>
                    <span class="tabular-price">Rp{{ number_format($order->shipping_cost, 0, ',', '.') }}</span>
                </div>
                @if ($order->discount_amount > 0)
                    <div class="flex justify-between text-emerald-600 font-semibold">
                        <span>Diskon Voucher</span>
                        <span class="tabular-price">-Rp{{ number_format($order->discount_amount, 0, ',', '.') }}</span>
                    </div>
                @endif
                <div class="pt-2 border-t border-slate-200 flex justify-between items-center text-sm font-black">
                    <span class="text-slate-900">Total Pembayaran</span>
                    <span class="text-primary text-base tabular-price">Rp{{ number_format($order->final_amount, 0, ',', '.') }}</span>
                </div>

                <!-- Rincian Komisi Marketplace & Pendapatan Bersih Penjual -->
                <div class="mt-4 pt-3 border-t border-dashed border-slate-200 space-y-2">
                    <div class="flex justify-between text-slate-500 text-xs">
                        <span>Subtotal Produk (Kotor)</span>
                        <span class="font-semibold text-slate-800 tabular-price">Rp{{ number_format($order->total_amount, 0, ',', '.') }}</span>
                    </div>
                    <div class="flex justify-between text-rose-600 text-xs font-medium">
                        <span>Potongan Komisi Platform ({{ number_format($order->commission_percent, 1) }}%)</span>
                        <span class="tabular-price">-Rp{{ number_format($order->commission_amount, 0, ',', '.') }}</span>
                    </div>
                    <div class="pt-2 border-t border-slate-200 flex justify-between items-center text-xs sm:text-sm font-black">
                        <span class="text-slate-900">Penghasilan Bersih Toko</span>
                        <span class="text-emerald-600 font-bold tabular-price">Rp{{ number_format($order->seller_net, 0, ',', '.') }}</span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Back Button -->
        <div class="flex justify-start">
            <a href="{{ route('seller.orders.index') }}" class="px-5 py-2.5 rounded-xl border border-slate-300 text-slate-700 hover:bg-slate-50 text-xs font-bold transition flex items-center gap-1">
                &larr; Kembali ke Daftar Pesanan
            </a>
        </div>
    </div>
</x-seller-layout>
