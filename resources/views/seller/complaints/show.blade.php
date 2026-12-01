<x-seller-layout title="Komplain {{ $complaint->complaint_number }}">
    <div class="space-y-6">
        <!-- Breadcrumb -->
        <div class="flex items-center gap-2 text-xs text-slate-500">
            <a href="{{ route('seller.complaints.index') }}" class="hover:text-primary transition">Komplain Masuk</a>
            <span>&rarr;</span>
            <span class="font-bold text-slate-800 font-mono">{{ $complaint->complaint_number }}</span>
        </div>

        <!-- Flash Alert -->
        @if (session('success'))
            <div class="p-4 bg-emerald-50 border-l-4 border-emerald-500 rounded-r-xl text-emerald-800 text-xs font-semibold shadow-sm">
                {{ session('success') }}
            </div>
        @endif
        @if (session('error'))
            <div class="p-4 bg-rose-50 border-l-4 border-rose-500 rounded-r-xl text-rose-800 text-xs font-semibold shadow-sm">
                {{ session('error') }}
            </div>
        @endif
        @if ($errors->any())
            <div class="p-4 bg-rose-50 border-l-4 border-rose-500 rounded-r-xl text-rose-800 text-xs shadow-sm space-y-1">
                <span class="font-bold">Perhatian:</span>
                <ul class="list-disc list-inside">
                    @foreach ($errors->all() as $err)
                        <li>{{ $err }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <!-- Status Header Card -->
        <div class="bg-white rounded-2xl border border-slate-200 p-6 shadow-sm flex flex-col md:flex-row md:items-center justify-between gap-4">
            <div class="space-y-1.5">
                <div class="flex items-center gap-2 flex-wrap">
                    <span class="font-mono font-bold text-sm text-primary bg-primary/10 px-3 py-1 rounded-xl">
                        {{ $complaint->complaint_number }}
                    </span>
                    <span class="text-xs font-bold px-2.5 py-1 rounded-xl bg-slate-100 text-slate-700">
                        {{ $complaint->category_label }}
                    </span>
                    @switch($complaint->status)
                        @case('open')
                            <span class="px-3 py-1 rounded-full text-xs font-bold bg-amber-50 text-amber-700 border border-amber-200">
                                Perlu Tanggapan Anda
                            </span>
                            @break
                        @case('responded')
                            <span class="px-3 py-1 rounded-full text-xs font-bold bg-sky-50 text-secondary border border-sky-200">
                                Sudah Anda Tanggapi
                            </span>
                            @break
                        @case('escalated')
                            <span class="px-3 py-1 rounded-full text-xs font-bold bg-orange-50 text-orange-700 border border-orange-200">
                                Dalam Mediasi Admin
                            </span>
                            @break
                        @case('resolved')
                            <span class="px-3 py-1 rounded-full text-xs font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                Selesai
                            </span>
                            @break
                        @case('rejected')
                            <span class="px-3 py-1 rounded-full text-xs font-bold bg-rose-50 text-rose-700 border border-rose-200">
                                Ditolak Admin
                            </span>
                            @break
                        @case('cancelled')
                            <span class="px-3 py-1 rounded-full text-xs font-bold bg-slate-100 text-slate-600 border border-slate-200">
                                Dibatalkan Pembeli
                            </span>
                            @break
                    @endswitch
                </div>
                <h1 class="text-lg font-bold text-slate-900 font-heading">{{ $complaint->subject }}</h1>
                <p class="text-xs text-slate-500">Masuk pada {{ $complaint->created_at->translatedFormat('d F Y, H:i') }} WIB</p>
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            <!-- Kolom Kiri: Keluhan Pembeli & Form Respon (2 Kolom) -->
            <div class="lg:col-span-2 space-y-6">
                <!-- Rincian Masalah Pembeli -->
                <div class="bg-white rounded-2xl border border-slate-200 p-6 shadow-sm space-y-4">
                    <div class="flex items-center gap-2.5 border-b border-slate-100 pb-3">
                        <div class="w-8 h-8 rounded-lg bg-slate-100 text-slate-700 flex items-center justify-center font-bold text-xs">
                            P
                        </div>
                        <div>
                            <h3 class="text-xs font-bold text-slate-900 font-heading">Keluhan dari Pembeli: {{ $complaint->buyer->name }}</h3>
                            <span class="text-[11px] text-slate-400">{{ $complaint->created_at->diffForHumans() }}</span>
                        </div>
                    </div>

                    <div class="text-xs text-slate-800 leading-relaxed whitespace-pre-line bg-slate-50 p-4 rounded-xl border border-slate-100">
                        {{ $complaint->description }}
                    </div>

                    <!-- Bukti Berkas Lampiran Pembeli -->
                    @php
                        $buyerEvidences = $complaint->evidences->where('uploaded_by', $complaint->buyer_id);
                    @endphp
                    @if ($buyerEvidences->isNotEmpty())
                        <div class="space-y-2 pt-2">
                            <span class="text-xs font-bold text-slate-700 uppercase tracking-wide block">Berkas Bukti dari Pembeli ({{ $buyerEvidences->count() }}):</span>
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                @foreach ($buyerEvidences as $ev)
                                    <a href="{{ route('complaints.evidence', $ev->id) }}" target="_blank" class="p-3 rounded-xl border border-slate-200 hover:border-primary hover:bg-slate-50 transition flex items-center gap-3 text-xs">
                                        <div class="w-8 h-8 rounded-lg bg-sky-50 text-secondary flex items-center justify-center shrink-0">
                                            @if ($ev->isPdf())
                                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z"/></svg>
                                            @else
                                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                                            @endif
                                        </div>
                                        <div class="min-w-0 flex-1">
                                            <span class="font-bold text-slate-800 truncate block">{{ $ev->original_filename }}</span>
                                            <span class="text-[10px] text-slate-400">{{ $ev->formatted_size }} &bull; Klik buka</span>
                                        </div>
                                    </a>
                                @endforeach
                            </div>
                        </div>
                    @endif
                </div>

                <!-- Formulir Tanggapan Penjual (Jika status OPEN) -->
                @if ($complaint->isOpen())
                    <div class="bg-white rounded-2xl border-2 border-amber-300 p-6 shadow-sm space-y-4">
                        <div class="flex items-center gap-2 border-b border-amber-100 pb-3 text-amber-800">
                            <svg class="w-5 h-5 text-amber-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                            <h3 class="text-sm font-bold font-heading">Kirim Tanggapan & Solusi Toko</h3>
                        </div>

                        <form action="{{ route('seller.complaints.respond', $complaint->id) }}" method="POST" enctype="multipart/form-data" class="space-y-4">
                            @csrf
                            <div>
                                <label for="seller_response" class="block text-xs font-bold text-slate-800 uppercase tracking-wide mb-1.5">
                                    Tanggapan & Solusi yang Ditawarkan <span class="text-rose-500">*</span>
                                </label>
                                <textarea id="seller_response" name="seller_response" rows="5" required maxlength="2000" placeholder="Jelaskan respon Anda dengan santun. Tawarkan opsi solusi seperti pengiriman barang pengganti, perbaikan, retur, atau klarifikasi penggunaan..." class="w-full text-xs rounded-xl border-slate-200 focus:border-primary focus:ring focus:ring-primary/20 leading-relaxed">{{ old('seller_response') }}</textarea>
                                <span class="text-[11px] text-slate-400 mt-1 block">Maksimal 2000 karakter. Solusi yang jelas akan mempercepat kesepakatan pembeli.</span>
                            </div>

                            <div>
                                <label for="evidences" class="block text-xs font-bold text-slate-800 uppercase tracking-wide mb-1.5">
                                    Lampirkan Berkas Bukti Foto Toko (Foto Packing / Bukti Pengiriman)
                                </label>
                                <input type="file" id="evidences" name="evidences[]" multiple accept="image/jpeg,image/png,image/webp" class="text-xs text-slate-600 file:mr-4 file:py-2 file:px-4 file:rounded-xl file:border-0 file:text-xs file:font-bold file:bg-primary/10 file:text-primary hover:file:bg-primary/20 cursor-pointer">
                                <span class="text-[10px] text-slate-400 block mt-1">Maksimal 5 foto (JPG, JPEG, PNG, WEBP), maks 2 MB per foto. PDF tidak diperbolehkan.</span>
                            </div>

                            <div class="flex justify-end pt-2">
                                <button type="submit" class="min-h-[44px] px-6 py-2.5 bg-primary hover:bg-[#172554] text-white text-xs font-bold rounded-xl transition shadow flex items-center gap-2">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 19l9 2-9-18-9 18 9-2zm0 0v-8"/></svg>
                                    <span>Kirimkan Solusi ke Pembeli</span>
                                </button>
                            </div>
                        </form>
                    </div>
                @elseif ($complaint->seller_response)
                    <!-- Tampilan Tanggapan Penjual yang Sudah Terkirim -->
                    <div class="bg-white rounded-2xl border border-sky-200 p-6 shadow-sm space-y-4">
                        <div class="flex items-center justify-between border-b border-sky-100 pb-3">
                            <div class="flex items-center gap-2.5">
                                <div class="w-8 h-8 rounded-lg bg-sky-50 text-secondary flex items-center justify-center font-bold text-xs">
                                    T
                                </div>
                                <div>
                                    <h3 class="text-xs font-bold text-slate-900 font-heading">Tanggapan Toko Anda</h3>
                                    <span class="text-[11px] text-slate-400">{{ $complaint->seller_responded_at?->translatedFormat('d F Y, H:i') }}</span>
                                </div>
                            </div>
                            <span class="text-xs font-bold px-2.5 py-0.5 rounded-full bg-sky-50 text-secondary border border-sky-200">
                                Terkirim
                            </span>
                        </div>

                        <div class="text-xs text-slate-800 leading-relaxed whitespace-pre-line bg-sky-50/40 p-4 rounded-xl border border-sky-100">
                            {{ $complaint->seller_response }}
                        </div>

                        <!-- Bukti dari Penjual -->
                        @php
                            $sellerEvidences = $complaint->evidences->where('uploaded_by', auth()->id());
                        @endphp
                        @if ($sellerEvidences->isNotEmpty())
                            <div class="space-y-2 pt-2">
                                <span class="text-xs font-bold text-slate-700 uppercase tracking-wide block">Berkas Bukti Toko ({{ $sellerEvidences->count() }}):</span>
                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                    @foreach ($sellerEvidences as $ev)
                                        <a href="{{ route('complaints.evidence', $ev->id) }}" target="_blank" class="p-3 rounded-xl border border-slate-200 hover:border-sky-400 hover:bg-slate-50 transition flex items-center gap-3 text-xs">
                                            <div class="w-8 h-8 rounded-lg bg-sky-50 text-secondary flex items-center justify-center shrink-0">
                                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.172 7l-6.586 6.586a2 2 0 102.828 2.828l6.414-6.586a4 4 0 00-5.656-5.656l-6.415 6.585a6 6 0 108.486 8.486L20.5 13"/></svg>
                                            </div>
                                            <div class="min-w-0 flex-1">
                                                <span class="font-bold text-slate-800 truncate block">{{ $ev->original_filename }}</span>
                                                <span class="text-[10px] text-slate-400">{{ $ev->formatted_size }} &bull; Buka file</span>
                                            </div>
                                        </a>
                                    @endforeach
                                </div>
                            </div>
                        @endif
                    </div>
                @endif

                <!-- Mediasi & Keputusan Admin -->
                @if ($complaint->isEscalated() || $complaint->isResolved() || $complaint->isRejected())
                    <div class="bg-white rounded-2xl border {{ $complaint->isResolved() ? 'border-emerald-200' : ($complaint->isRejected() ? 'border-rose-200' : 'border-orange-200') }} p-6 shadow-sm space-y-4">
                        <div class="flex items-center justify-between border-b pb-3 {{ $complaint->isResolved() ? 'border-emerald-100' : ($complaint->isRejected() ? 'border-rose-100' : 'border-orange-100') }}">
                            <div class="flex items-center gap-2.5">
                                <div class="w-8 h-8 rounded-lg {{ $complaint->isResolved() ? 'bg-emerald-50 text-emerald-600' : ($complaint->isRejected() ? 'bg-rose-50 text-rose-600' : 'bg-orange-50 text-orange-600') }} flex items-center justify-center font-bold text-xs">
                                    A
                                </div>
                                <div>
                                    <h3 class="text-xs font-bold text-slate-900 font-heading">Keputusan Mediasi Admin Marketplace</h3>
                                    <span class="text-[11px] text-slate-400">
                                        {{ $complaint->resolved_at ? $complaint->resolved_at->translatedFormat('d F Y, H:i') : 'Sedang Ditinjau Tim Admin' }}
                                    </span>
                                </div>
                            </div>

                            @if ($complaint->resolution_type)
                                <span class="text-xs font-bold px-3 py-1 rounded-full {{ $complaint->isResolved() ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : 'bg-rose-50 text-rose-700 border border-rose-200' }}">
                                    {{ $complaint->resolution_label }}
                                </span>
                            @endif
                        </div>

                        @if ($complaint->admin_decision)
                            <div class="space-y-2">
                                <span class="text-xs font-bold text-slate-700 uppercase tracking-wide block">Pertimbangan Keputusan Admin:</span>
                                <div class="text-xs text-slate-800 leading-relaxed whitespace-pre-line bg-slate-50 p-4 rounded-xl border border-slate-200">
                                    {{ $complaint->admin_decision }}
                                </div>
                            </div>
                        @elseif ($complaint->isEscalated())
                            <div class="p-4 bg-orange-50/50 rounded-xl border border-orange-200 text-xs text-orange-800 space-y-1">
                                <p class="font-bold">Komplain Telah Diteruskan (Eskalasi) ke Admin Marketplace</p>
                                <p class="text-[11px] text-orange-700 leading-relaxed">
                                    Pembeli meminta bantuan penengah pihak Admin TokoKu. Admin akan meninjau bukti dari pembeli dan toko Anda.
                                </p>
                            </div>
                        @endif
                    </div>
                @endif
            </div>

            <!-- Kolom Kanan: Info Pesanan & Timeline (1 Kolom) -->
            <div class="space-y-6">
                <!-- Info Pesanan & Pembeli -->
                <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm space-y-4">
                    <h3 class="text-xs font-bold text-slate-900 font-heading uppercase tracking-wide border-b border-slate-100 pb-2">
                        Rincian Pesanan
                    </h3>

                    <div class="space-y-2 text-xs">
                        <div class="flex justify-between">
                            <span class="text-slate-400">Invoice:</span>
                            <a href="{{ route('seller.orders.show', $complaint->order->invoice_number) }}" class="font-bold text-primary font-mono hover:underline">
                                {{ $complaint->order->invoice_number }}
                            </a>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-slate-400">Pembeli:</span>
                            <span class="font-semibold text-slate-800">{{ $complaint->buyer->name }}</span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-slate-400">Status Pesanan:</span>
                            <span class="font-bold text-slate-800 uppercase">{{ $complaint->order->status }}</span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-slate-400">Subtotal Produk:</span>
                            <span class="font-bold text-slate-900 tabular-price">Rp {{ number_format($complaint->order->total_amount, 0, ',', '.') }}</span>
                        </div>
                    </div>

                    <div class="pt-2 border-t border-slate-100 space-y-2">
                        <span class="text-[11px] font-bold text-slate-500 uppercase block">Produk Terkait:</span>
                        @foreach ($complaint->order->items as $item)
                            <div class="flex items-center justify-between text-[11px]">
                                <span class="font-medium text-slate-700 truncate max-w-[180px]">{{ $item->product_name }}</span>
                                <span class="text-slate-500 tabular-price">&times; {{ $item->quantity }}</span>
                            </div>
                        @endforeach
                    </div>
                </div>

                <!-- Timeline Jejak Audit -->
                <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm space-y-4">
                    <h3 class="text-xs font-bold text-slate-900 font-heading uppercase tracking-wide border-b border-slate-100 pb-2">
                        Riwayat Aktivitas Tiket
                    </h3>

                    <div class="relative pl-5 space-y-4 before:absolute before:left-2 before:top-2 before:bottom-2 before:w-0.5 before:bg-slate-200 text-xs">
                        @foreach ($complaint->histories as $history)
                            <div class="relative">
                                <div class="absolute -left-5 top-1 w-2.5 h-2.5 rounded-full bg-primary border-2 border-white shadow-xs"></div>
                                <div>
                                    <div class="flex items-center justify-between gap-1">
                                        <span class="font-bold text-slate-900 text-[11px]">{{ $history->action_label }}</span>
                                        <span class="text-[10px] text-slate-400">{{ $history->created_at->format('d/m H:i') }}</span>
                                    </div>
                                    <span class="text-[10px] text-slate-500 block">Oleh: {{ $history->user?->name ?? 'Sistem' }}</span>
                                    @if ($history->notes)
                                        <p class="text-[11px] text-slate-600 mt-1 bg-slate-50 p-2 rounded-lg border border-slate-100 leading-relaxed">
                                            {{ $history->notes }}
                                        </p>
                                    @endif
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>
    </div>
</x-seller-layout>
