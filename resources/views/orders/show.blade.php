<x-app-layout>
    <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 py-6 space-y-6" x-data="{ cancelling: false, completing: false }">
        <!-- Breadcrumb / Back button -->
        <div class="flex items-center justify-between border-b border-slate-200 pb-4">
            <div class="flex items-center gap-2">
                <a href="{{ route('orders.index') }}" class="text-xs font-semibold text-slate-500 hover:text-slate-900 flex items-center gap-1">
                    &larr; Riwayat Pesanan
                </a>
                <span class="text-slate-300">/</span>
                <span class="text-xs font-bold text-slate-900 font-mono">Detail #{{ $order->invoice_number }}</span>
            </div>
        </div>

        @php
            $statusColors = [
                'pending' => 'bg-amber-50 text-amber-800 border-amber-200',
                'processing' => 'bg-sky-50 text-sky-800 border-sky-200',
                'shipped' => 'bg-indigo-50 text-indigo-800 border-indigo-200',
                'completed' => 'bg-emerald-50 text-emerald-800 border-emerald-200',
                'cancelled' => 'bg-rose-50 text-rose-800 border-rose-200',
            ];
            $statusLabels = [
                'pending' => 'Menunggu Pembayaran',
                'processing' => 'Pesanan Sedang Diproses',
                'shipped' => 'Pesanan Sedang Dikirim',
                'completed' => 'Pesanan Selesai',
                'cancelled' => 'Pesanan Dibatalkan',
            ];
        @endphp

        <!-- 1. Status Bar Card -->
        <div class="bg-white rounded-2xl p-6 border border-slate-200 shadow-sm flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div class="space-y-1">
                <span class="text-xs font-mono text-slate-400 font-bold uppercase tracking-wider">No. Pesanan: {{ $order->invoice_number }}</span>
                <div class="flex items-center gap-3">
                    <h2 class="text-lg font-extrabold text-slate-900 font-heading">
                        {{ $order->status_label }}
                    </h2>
                    <span class="px-2.5 py-0.5 rounded-full text-xs font-bold border {{ $statusColors[$order->status] ?? 'bg-slate-100 text-slate-800 border-slate-200' }}">
                        {{ strtoupper($order->status) }}
                    </span>
                </div>
                <p class="text-xs text-slate-500">Dibuat pada {{ $order->created_at->format('d F Y, H:i') }} WIB</p>
            </div>

            <!-- Action Buttons for Order Status -->
            <div class="flex items-center gap-2">
                @if ($order->status === 'pending')
                    <form action="{{ route('orders.cancel', $order->id) }}" method="POST" @submit="cancelling = true" onsubmit="return confirm('Apakah kamu yakin ingin membatalkan pesanan ini?')">
                        @csrf
                        <button type="submit" :disabled="cancelling" class="min-h-[44px] px-4 py-2 border border-rose-300 text-rose-600 hover:bg-rose-50 text-xs font-bold rounded-xl transition flex items-center justify-center gap-2 disabled:opacity-50">
                            <template x-if="cancelling">
                                <span class="flex items-center gap-1.5">
                                    <svg class="w-4 h-4 animate-spin text-rose-600" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8z"></path></svg>
                                    <span>Membatalkan...</span>
                                </span>
                            </template>
                            <template x-if="!cancelling">
                                <span>Batalkan Pesanan</span>
                            </template>
                        </button>
                    </form>
                @endif

                @if ($order->status === 'shipped' && (! $order->isServiceOrder() || $order->service_completed_at !== null))
                    <form action="{{ route('orders.complete', $order->id) }}" method="POST" @submit="completing = true">
                        @csrf
                        <button type="submit" :disabled="completing" class="min-h-[44px] px-5 py-2.5 bg-secondary hover:bg-secondary-hover text-white text-xs font-bold rounded-xl shadow-sm hover:shadow transition flex items-center justify-center gap-2 disabled:opacity-50">
                            <template x-if="completing">
                                <span class="flex items-center gap-1.5">
                                    <svg class="w-4 h-4 animate-spin text-white" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8z"></path></svg>
                                    <span>Memproses...</span>
                                </span>
                            </template>
                            <template x-if="!completing">
                                <span>{{ $order->isServiceOrder() ? 'Konfirmasi Jasa Selesai' : 'Pesanan Diterima' }}</span>
                            </template>
                        </button>
                    </form>
                @endif

                @if ($order->complaint)
                    <a href="{{ route('complaints.show', $order->complaint->id) }}" class="min-h-[44px] px-4 py-2 border border-amber-300 bg-amber-50 hover:bg-amber-100 text-amber-800 text-xs font-bold rounded-xl transition flex items-center justify-center gap-1.5 shadow-xs">
                        <svg class="w-4 h-4 text-amber-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                        <span>Lihat Komplain ({{ $order->complaint->complaint_number }})</span>
                    </a>
                @elseif ($order->canBeComplained())
                    <a href="{{ route('complaints.create', $order->id) }}" class="min-h-[44px] px-4 py-2 border border-amber-300 text-amber-700 hover:bg-amber-50 text-xs font-bold rounded-xl transition flex items-center justify-center gap-1.5 shadow-xs">
                        <svg class="w-4 h-4 text-amber-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                        <span>Ajukan Komplain</span>
                    </a>
                @endif
            </div>
        </div>

        @if ($order->isServiceOrder())
            <!-- 2A. Detail Pelayanan & Timeline Pengerjaan Jasa -->
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <div class="bg-white rounded-2xl p-6 border border-slate-200 shadow-sm space-y-2">
                    <h3 class="text-xs font-bold text-slate-800 uppercase tracking-wide flex items-center gap-2 border-b border-slate-100 pb-2 font-heading">
                        <svg class="w-4 h-4 text-secondary" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 13.255A23.931 23.931 0 0112 15c-3.183 0-6.22-.62-9-1.745M16 6V4a2 2 0 00-2-2h-4a2 2 0 00-2 2v2m4 6h.01M5 20h14a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/></svg>
                        Detail Pelayanan Jasa
                    </h3>
                    <div class="text-xs space-y-2 text-slate-700 pt-1">
                        <div class="flex justify-between gap-2">
                            <span class="text-slate-500">Jenis Pelayanan:</span>
                            <span class="font-bold text-secondary">{{ $order->service_mode_label ?? 'Online / Digital' }}</span>
                        </div>
                        <div class="flex justify-between gap-2">
                            <span class="text-slate-500">Estimasi Pengerjaan:</span>
                            <span class="font-semibold text-slate-900">{{ $order->shipping_estimate ?? '-' }}</span>
                        </div>
                        @if ($order->service_location)
                            <div class="pt-1">
                                <span class="text-slate-500 block">Lokasi Pelayanan:</span>
                                <span class="font-semibold text-slate-900">{{ $order->service_location }}</span>
                            </div>
                        @endif
                        @if ($order->notes)
                            <div class="pt-1">
                                <span class="text-slate-500 block">Catatan Kebutuhan:</span>
                                <span class="text-slate-800">{{ $order->notes }}</span>
                            </div>
                        @endif
                    </div>
                </div>

                <div class="bg-white rounded-2xl p-6 border border-slate-200 shadow-sm space-y-3">
                    <h3 class="text-xs font-bold text-slate-800 uppercase tracking-wide border-b border-slate-100 pb-2 font-heading">Status Pengerjaan Jasa</h3>
                    <p class="text-sm font-bold text-primary">{{ $order->status_label }}</p>
                    <p class="text-xs text-slate-500">Tanpa pengiriman paket atau biaya ongkos kirim barang fisik.</p>
                </div>
            </div>

            <div class="bg-white rounded-2xl p-6 border border-slate-200 shadow-sm space-y-4">
                <h3 class="text-xs font-bold text-slate-800 uppercase tracking-wide font-heading">Timeline Pengerjaan Jasa</h3>
                <div class="grid grid-cols-1 sm:grid-cols-4 gap-3 text-xs">
                    <div class="p-3 rounded-xl border {{ $order->status !== 'cancelled' ? 'border-emerald-200 bg-emerald-50/50' : 'border-slate-200 bg-slate-50' }}">
                        <div class="font-bold text-slate-900">1. Menunggu / Dibuat</div>
                        <div class="text-[11px] text-slate-500 mt-0.5">{{ $order->created_at->format('d M Y, H:i') }}</div>
                    </div>
                    <div class="p-3 rounded-xl border {{ in_array($order->status, ['processing', 'shipped', 'completed']) ? 'border-emerald-200 bg-emerald-50/50' : 'border-slate-200 bg-slate-50' }}">
                        <div class="font-bold text-slate-900">2. Jasa Diproses</div>
                        <div class="text-[11px] text-slate-500 mt-0.5">{{ $order->payment?->paid_at ? $order->payment->paid_at->format('d M Y, H:i') : 'Menunggu pembayaran' }}</div>
                    </div>
                    <div class="p-3 rounded-xl border {{ $order->service_started_at ? 'border-emerald-200 bg-emerald-50/50' : 'border-slate-200 bg-slate-50' }}">
                        <div class="font-bold text-slate-900">3. Sedang Dikerjakan</div>
                        <div class="text-[11px] text-slate-500 mt-0.5">
                            @if ($order->service_completed_at)
                                Selesai dikerjakan: {{ $order->service_completed_at->format('d M Y, H:i') }}
                            @elseif ($order->service_started_at)
                                Mulai: {{ $order->service_started_at->format('d M Y, H:i') }}
                            @else
                                Menunggu pengerjaan
                            @endif
                        </div>
                    </div>
                    <div class="p-3 rounded-xl border {{ $order->status === 'completed' ? 'border-emerald-200 bg-emerald-50/50' : 'border-slate-200 bg-slate-50' }}">
                        <div class="font-bold text-slate-900">4. Pesanan Selesai</div>
                        <div class="text-[11px] text-slate-500 mt-0.5">{{ $order->completed_at ? $order->completed_at->format('d M Y, H:i') : 'Menunggu konfirmasi Anda' }}</div>
                    </div>
                </div>
            </div>
        @else
        <!-- 2. Alamat & Ekspedisi Pengiriman -->
        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            <!-- Alamat Penerima -->
            <div class="bg-white rounded-2xl p-6 border border-slate-200 shadow-sm space-y-2">
                <h3 class="text-xs font-bold text-slate-800 uppercase tracking-wide flex items-center gap-2 border-b border-slate-100 pb-2 font-heading">
                    <svg class="w-4 h-4 text-primary" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/></svg>
                    Alamat Pengiriman
                </h3>
                <div class="text-xs space-y-1 text-slate-700 pt-1 leading-relaxed">
                    <p class="whitespace-pre-line">{{ $order->shipping_address ?? $order->shipment->recipient_address ?? 'Alamat tidak ditemukan' }}</p>
                </div>
            </div>

            <!-- Kurir & Pelacakan / Pengantaran Langsung -->
            <div class="bg-white rounded-2xl p-6 border border-slate-200 shadow-sm space-y-2">
                <h3 class="text-xs font-bold text-slate-800 uppercase tracking-wide flex items-center gap-2 border-b border-slate-100 pb-2 font-heading">
                    <svg class="w-4 h-4 text-secondary" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16V6a1 1 0 00-1-1H4a1 1 0 00-1 1v10a1 1 0 001 1h1m8-1a1 1 0 01-1 1H9m4-1V8a1 1 0 011-1h2.586a1 1 0 01.707.293l3.414 3.414a1 1 0 01.293.707V16a1 1 0 01-1 1h-1m-6-1a1 1 0 001 1h1M5 17a2 2 0 104 0m-4 0a2 2 0 114 0m6 0a2 2 0 104 0m-4 0a2 2 0 114 0"/></svg>
                    Informasi Pengiriman
                </h3>
                @if ($order->isSellerDelivery())
                    <div class="text-xs space-y-2 text-slate-700 pt-1">
                        <div class="flex justify-between gap-2">
                            <span class="text-slate-500">Metode:</span>
                            <span class="font-bold text-emerald-700">Diantar Langsung oleh Penjual</span>
                        </div>
                        <div class="flex justify-between gap-2">
                            <span class="text-slate-500">Toko Pengantar:</span>
                            <span class="font-semibold text-slate-900">{{ $order->store->name ?? 'Toko' }}</span>
                        </div>
                        <div class="flex justify-between gap-2">
                            <span class="text-slate-500">Biaya Pengantaran:</span>
                            <span class="font-bold text-slate-900 tabular-price">{{ (float) $order->shipping_cost <= 0 ? 'Gratis (Rp 0)' : 'Rp ' . number_format($order->shipping_cost, 0, ',', '.') }}</span>
                        </div>
                        <div class="flex justify-between gap-2">
                            <span class="text-slate-500">Estimasi:</span>
                            <span class="font-semibold text-slate-800">{{ $order->shipping_estimate ?? '-' }}</span>
                        </div>
                        <div class="flex justify-between gap-2">
                            <span class="text-slate-500">Status Pengantaran:</span>
                            <span class="font-bold text-secondary text-right">{{ $order->status_label }}</span>
                        </div>
                    </div>
                @else
                    <div class="text-xs space-y-2 text-slate-700 pt-1">
                        <div class="flex justify-between">
                            <span class="text-slate-500">Kurir:</span>
                            <span class="font-bold text-slate-900">{{ $order->shipment->courier_name ?? 'Kurir' }} ({{ $order->shipment->service_type ?? 'REG' }})</span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-slate-500">Nomor Resi:</span>
                            <span class="font-mono font-bold text-secondary">{{ $order->shipment->tracking_number ?? 'Belum tersedia' }}</span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-slate-500">Status Kirim:</span>
                            <span class="font-semibold text-slate-800">{{ ucfirst($order->shipment->shipment_status ?? 'pending') }}</span>
                        </div>
                    </div>
                @endif
            </div>
        </div>

        @if ($order->isSellerDelivery())
            <!-- Timeline Pengantaran Langsung -->
            <div class="bg-white rounded-2xl p-6 border border-slate-200 shadow-sm space-y-4">
                <h3 class="text-xs font-bold text-slate-800 uppercase tracking-wide font-heading">Timeline Pengantaran Langsung</h3>
                <div class="grid grid-cols-1 sm:grid-cols-4 gap-3 text-xs">
                    <div class="p-3 rounded-xl border {{ $order->status !== 'cancelled' ? 'border-emerald-200 bg-emerald-50/50' : 'border-slate-200 bg-slate-50' }}">
                        <div class="font-bold text-slate-900">1. Pesanan Dibuat</div>
                        <div class="text-[11px] text-slate-500 mt-0.5">{{ $order->created_at->format('d M Y, H:i') }}</div>
                    </div>
                    <div class="p-3 rounded-xl border {{ in_array($order->status, ['processing', 'shipped', 'completed']) ? 'border-emerald-200 bg-emerald-50/50' : 'border-slate-200 bg-slate-50' }}">
                        <div class="font-bold text-slate-900">2. Sedang Diproses</div>
                        <div class="text-[11px] text-slate-500 mt-0.5">{{ $order->payment?->paid_at ? $order->payment->paid_at->format('d M Y, H:i') : 'Menunggu pembayaran' }}</div>
                    </div>
                    <div class="p-3 rounded-xl border {{ $order->delivery_started_at ? 'border-emerald-200 bg-emerald-50/50' : 'border-slate-200 bg-slate-50' }}">
                        <div class="font-bold text-slate-900">3. Diantar Penjual</div>
                        <div class="text-[11px] text-slate-500 mt-0.5">
                            @if ($order->seller_delivered_at)
                                Tiba: {{ $order->seller_delivered_at->format('d M Y, H:i') }}
                            @elseif ($order->delivery_started_at)
                                Mulai: {{ $order->delivery_started_at->format('d M Y, H:i') }}
                            @else
                                Belum dimulai
                            @endif
                        </div>
                    </div>
                    <div class="p-3 rounded-xl border {{ $order->status === 'completed' ? 'border-emerald-200 bg-emerald-50/50' : 'border-slate-200 bg-slate-50' }}">
                        <div class="font-bold text-slate-900">4. Pesanan Selesai</div>
                        <div class="text-[11px] text-slate-500 mt-0.5">{{ $order->completed_at ? $order->completed_at->format('d M Y, H:i') : 'Menunggu konfirmasi' }}</div>
                    </div>
                </div>
            </div>
        @endif
        @endif

        <!-- 3. Rincian Produk Dipesan -->
        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
            <div class="bg-slate-50 px-6 py-3 border-b border-slate-200 flex items-center justify-between text-xs">
                <div class="flex items-center gap-2">
                    <span class="bg-primary/10 text-primary text-xs font-bold px-2 py-0.5 rounded-md border border-primary/20">Toko</span>
                    <span class="font-bold text-slate-900">{{ $order->store->name ?? 'Toko' }}</span>
                </div>
                <div class="flex items-center gap-3">
                    <form action="{{ route('chat.start') }}" method="POST">
                        @csrf
                        <input type="hidden" name="store_id" value="{{ $order->store_id }}">
                        <input type="hidden" name="order_id" value="{{ $order->id }}">
                        <button type="submit"
                                class="inline-flex items-center gap-1.5 px-3 py-1 bg-emerald-50 text-emerald-700 hover:bg-emerald-100 border border-emerald-200 rounded-lg text-xs font-semibold transition">
                            <svg class="w-3.5 h-3.5 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z" />
                            </svg>
                            <span>Chat Penjual</span>
                        </button>
                    </form>
                    <span class="text-slate-500">{{ $order->store->city ?? 'Indonesia' }}</span>
                </div>
            </div>

            <div class="divide-y divide-slate-100 p-6 space-y-4">
                @foreach ($order->items as $item)
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pt-4 first:pt-0">
                        <div class="flex items-center gap-3">
                            <div class="w-16 h-16 rounded-xl bg-slate-50 border border-slate-200 overflow-hidden shrink-0 flex items-center justify-center">
                                @if ($item->product && $item->product->primaryImage)
                                    <img src="{{ $item->product->primaryImage->image_path }}" alt="{{ $item->product_name }}" class="w-full h-full object-cover">
                                @else
                                    <svg class="w-8 h-8 text-slate-300 stroke-current" fill="none" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z"/></svg>
                                @endif
                            </div>
                            <div class="text-xs space-y-1">
                                <h4 class="font-bold text-slate-900">{{ $item->product_name }}</h4>
                                <div class="text-slate-500 tabular-price">
                                    {{ $item->quantity }} x Rp {{ number_format($item->product_price, 0, ',', '.') }}
                                </div>
                            </div>
                        </div>

                        <div class="flex items-center justify-between sm:justify-end gap-4 border-t sm:border-t-0 pt-2 sm:pt-0 border-slate-100">
                            <div class="text-sm font-black text-slate-900 tabular-price">
                                Rp {{ number_format($item->subtotal, 0, ',', '.') }}
                            </div>

                            @if ($order->status === 'completed')
                                <div>
                                    @if ($item->review)
                                        <div class="flex items-center gap-2">
                                            <span class="inline-flex items-center gap-1 text-xs font-bold text-amber-700 bg-amber-50 px-2.5 py-1 rounded-lg border border-amber-200">
                                                <span>★</span> {{ $item->review->rating }}
                                            </span>
                                            @if ($item->review->created_at->diffInDays(now()) <= 7)
                                                <a href="{{ route('reviews.edit', $item->review->id) }}" class="text-xs text-secondary font-bold hover:underline">
                                                    Ubah
                                                </a>
                                            @endif
                                        </div>
                                    @else
                                        <a href="{{ route('reviews.create', ['order' => $order->id, 'orderItem' => $item->id]) }}" 
                                            class="inline-flex items-center gap-1.5 text-xs font-bold px-3 py-2 bg-primary hover:bg-[#172554] text-white rounded-xl transition shadow-sm hover:shadow min-h-[38px]">
                                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11.049 2.927c.3-.921 1.603-.921 1.902 0l1.519 4.674a1 1 0 00.95.69h4.915c.969 0 1.371 1.24.588 1.81l-3.976 2.888a1 1 0 00-.363 1.118l1.518 4.674c.3.922-.755 1.688-1.538 1.118l-3.976-2.888a1 1 0 00-1.176 0l-3.976 2.888c-.783.57-1.838-.197-1.538-1.118l1.518-4.674a1 1 0 00-.363-1.118l-3.976-2.888c-.784-.57-.38-1.81.588-1.81h4.914a1 1 0 00.951-.69l1.519-4.674z"/></svg>
                                            <span>{{ $order->isServiceOrder() ? 'Berikan Ulasan Jasa' : 'Beri Ulasan' }}</span>
                                        </a>
                                    @endif
                                </div>
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>
        </div>

        <!-- 4. Rincian Pembayaran & Status Gateway -->
        <div class="grid grid-cols-1 md:grid-cols-2 gap-6 items-start">
            <!-- Box Pembayaran DOKU Gateway -->
            <div class="bg-white rounded-2xl p-6 border border-slate-200 shadow-sm space-y-4">
                <h3 class="text-xs font-bold text-slate-800 uppercase tracking-wide flex items-center gap-2 border-b border-slate-100 pb-2 font-heading">
                    <svg class="w-4 h-4 text-primary" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z"/></svg>
                    Instruksi Pembayaran
                </h3>

                <div class="bg-sky-50 border border-sky-200 rounded-xl p-4 text-xs space-y-2">
                    <div class="flex items-center justify-between">
                        <span class="font-bold text-sky-950">Gateway: DOKU Checkout</span>
                        <span class="bg-secondary text-white text-xs font-bold px-1.5 py-0.5 rounded">SANDBOX</span>
                    </div>
                    <div class="flex justify-between text-sky-900">
                        <span>Status Pembayaran:</span>
                        <span class="font-bold uppercase">{{ $order->payment->status ?? 'pending' }}</span>
                    </div>

                    @if ($order->status === 'pending')
                        <div class="pt-2 border-t border-sky-200/60 space-y-2.5">
                            @php
                                $pg = $order->paymentGroup;
                                $isExpired = $pg ? $pg->isExpired() : false;
                            @endphp

                            @if ($isExpired)
                                <div class="p-2.5 bg-rose-50 border border-rose-200 text-rose-800 rounded-lg text-xs">
                                    Waktu pembayaran telah kedaluwarsa. Silakan klik tombol di bawah untuk membuat sesi pembayaran baru.
                                </div>
                                @if ($pg)
                                    <form action="{{ route('payment-groups.pay', $pg->id) }}" method="POST">
                                        @csrf
                                        <button type="submit" class="w-full min-h-[44px] py-2.5 bg-amber-500 hover:bg-amber-600 text-white font-bold text-xs uppercase tracking-wider rounded-xl transition shadow">
                                            Bayar Ulang Sekarang
                                        </button>
                                    </form>
                                @endif
                            @else
                                <div class="flex flex-col sm:flex-row items-center gap-2">
                                    @if ($pg)
                                        <form action="{{ route('payment-groups.pay', $pg->id) }}" method="POST" class="w-full">
                                            @csrf
                                            <button type="submit" class="w-full min-h-[44px] py-2.5 bg-primary hover:bg-[#172554] text-white font-bold text-xs uppercase tracking-wider rounded-xl transition text-center shadow-sm hover:shadow hover:-translate-y-0.5 active:translate-y-0 flex items-center justify-center gap-1.5">
                                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z"/></svg>
                                                <span>Bayar Sekarang</span>
                                            </button>
                                        </form>

                                        <form action="{{ route('payment-groups.check', $pg->id) }}" method="POST" class="w-full sm:w-auto">
                                            @csrf
                                            <button type="submit" class="w-full sm:w-auto min-h-[44px] px-4 py-2.5 bg-white hover:bg-slate-50 border border-slate-300 text-slate-700 font-bold text-xs rounded-xl transition shadow-xs whitespace-nowrap">
                                                Cek Status
                                            </button>
                                        </form>
                                    @else
                                        <span class="text-xs text-slate-500">Menunggu pembayaran</span>
                                    @endif
                                </div>
                            @endif
                        </div>
                    @elseif ($order->status === 'processing' || $order->status === 'shipped' || $order->status === 'completed' || $order->payment?->status === 'paid')
                        <div class="pt-2 border-t border-sky-200/60 text-secondary font-bold flex items-center gap-1.5">
                            <svg class="w-4 h-4 text-secondary fill-current" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/></svg>
                            Pembayaran Berhasil / Lunas
                        </div>
                    @endif
                </div>
            </div>

            <!-- Box Ringkasan Total Tagihan -->
            <div class="bg-white rounded-2xl p-6 border border-slate-200 shadow-sm space-y-3">
                <h3 class="text-xs font-bold text-slate-800 uppercase tracking-wide border-b border-slate-100 pb-2 font-heading">
                    Rincian Tagihan
                </h3>

                <div class="space-y-2 text-xs text-slate-600">
                    <div class="flex justify-between">
                        <span>Subtotal Produk:</span>
                        <span class="font-semibold text-slate-900 tabular-price">Rp {{ number_format($order->total_amount, 0, ',', '.') }}</span>
                    </div>
                    <div class="flex justify-between">
                        <span>Biaya Pengiriman (Ongkir):</span>
                        <span class="font-semibold text-slate-900 tabular-price">Rp {{ number_format($order->shipping_cost, 0, ',', '.') }}</span>
                    </div>
                    @if ($order->discount_amount > 0)
                        <div class="flex justify-between text-secondary font-bold">
                            <span>Diskon Voucher ({{ $order->voucher->code ?? 'VOUCHER' }}):</span>
                            <span class="tabular-price">-Rp {{ number_format($order->discount_amount, 0, ',', '.') }}</span>
                        </div>
                    @endif
                    <div class="border-t border-slate-200 pt-2 flex items-baseline justify-between">
                        <span class="font-bold text-slate-900">Total Akhir:</span>
                        <span class="text-lg font-extrabold text-primary font-heading tabular-price">
                            Rp {{ number_format($order->final_amount, 0, ',', '.') }}
                        </span>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <x-platform-review-modal :order="$order" />
</x-app-layout>
