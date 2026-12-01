<x-admin-layout title="Mediasi Komplain {{ $complaint->complaint_number }}">
    <div class="space-y-6">
        <!-- Breadcrumb -->
        <div class="flex items-center gap-2 text-xs text-slate-500">
            <a href="{{ route('admin.complaints.index') }}" class="hover:text-primary transition">Daftar Komplain</a>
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
                <span class="font-bold">Terdapat kesalahan pengisian data:</span>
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
                                Menunggu Respon Penjual
                            </span>
                            @break
                        @case('responded')
                            <span class="px-3 py-1 rounded-full text-xs font-bold bg-sky-50 text-secondary border border-sky-200">
                                Ditanggapi Penjual
                            </span>
                            @break
                        @case('escalated')
                            <span class="px-3 py-1 rounded-full text-xs font-bold bg-orange-50 text-orange-700 border border-orange-200 animate-pulse">
                                Butuh Mediasi Admin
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
                <p class="text-xs text-slate-500">Diajukan pada {{ $complaint->created_at->translatedFormat('d F Y, H:i') }} WIB</p>
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            <!-- Kolom Kiri: Bukti Kedua Pihak & Panel Mediasi (2 Kolom) -->
            <div class="lg:col-span-2 space-y-6">
                <!-- 1. Keterangan dari Pembeli -->
                <div class="bg-white rounded-2xl border border-slate-200 p-6 shadow-sm space-y-4">
                    <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                        <div class="flex items-center gap-2.5">
                            <div class="w-8 h-8 rounded-lg bg-primary/10 text-primary flex items-center justify-center font-bold text-xs">
                                P
                            </div>
                            <div>
                                <h3 class="text-xs font-bold text-slate-900 font-heading">Keterangan Pembeli: {{ $complaint->buyer->name }}</h3>
                                <span class="text-[11px] text-slate-400">{{ $complaint->buyer->email }}</span>
                            </div>
                        </div>
                    </div>

                    <div class="text-xs text-slate-800 leading-relaxed whitespace-pre-line bg-slate-50 p-4 rounded-xl border border-slate-100">
                        {{ $complaint->description }}
                    </div>

                    <!-- Lampiran Bukti Pembeli -->
                    @php
                        $buyerEvidences = $complaint->evidences->where('uploaded_by', $complaint->buyer_id);
                    @endphp
                    @if ($buyerEvidences->isNotEmpty())
                        <div class="space-y-2 pt-2">
                            <span class="text-xs font-bold text-slate-700 uppercase tracking-wide block">Berkas Bukti Pembeli ({{ $buyerEvidences->count() }}):</span>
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
                                            <span class="text-[10px] text-slate-400">{{ $ev->formatted_size }} &bull; Buka berkas</span>
                                        </div>
                                    </a>
                                @endforeach
                            </div>
                        </div>
                    @endif
                </div>

                <!-- 2. Keterangan & Tanggapan Penjual -->
                <div class="bg-white rounded-2xl border border-slate-200 p-6 shadow-sm space-y-4">
                    <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                        <div class="flex items-center gap-2.5">
                            <div class="w-8 h-8 rounded-lg bg-sky-50 text-secondary border border-sky-200 flex items-center justify-center font-bold text-xs">
                                T
                            </div>
                            <div>
                                <h3 class="text-xs font-bold text-slate-900 font-heading">Keterangan Penjual: {{ $complaint->store->name }}</h3>
                                <span class="text-[11px] text-slate-400">Pemilik: {{ $complaint->store->user?->name }} ({{ $complaint->store->user?->email }})</span>
                            </div>
                        </div>
                        <span class="text-xs font-bold px-2 py-0.5 rounded {{ $complaint->seller_response ? 'bg-sky-50 text-secondary' : 'bg-amber-50 text-amber-700' }}">
                            {{ $complaint->seller_response ? 'Telah Ditanggapi' : 'Belum Ditanggapi' }}
                        </span>
                    </div>

                    @if ($complaint->seller_response)
                        <div class="text-xs text-slate-800 leading-relaxed whitespace-pre-line bg-sky-50/30 p-4 rounded-xl border border-sky-100">
                            {{ $complaint->seller_response }}
                        </div>

                        <!-- Bukti dari Penjual -->
                        @php
                            $sellerEvidences = $complaint->evidences->where('uploaded_by', '!=', $complaint->buyer_id);
                        @endphp
                        @if ($sellerEvidences->isNotEmpty())
                            <div class="space-y-2 pt-2">
                                <span class="text-xs font-bold text-slate-700 uppercase tracking-wide block">Berkas Bukti dari Penjual ({{ $sellerEvidences->count() }}):</span>
                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                    @foreach ($sellerEvidences as $ev)
                                        <a href="{{ route('complaints.evidence', $ev->id) }}" target="_blank" class="p-3 rounded-xl border border-slate-200 hover:border-sky-400 hover:bg-slate-50 transition flex items-center gap-3 text-xs">
                                            <div class="w-8 h-8 rounded-lg bg-sky-50 text-secondary flex items-center justify-center shrink-0">
                                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.172 7l-6.586 6.586a2 2 0 102.828 2.828l6.414-6.586a4 4 0 00-5.656-5.656l-6.415 6.585a6 6 0 108.486 8.486L20.5 13"/></svg>
                                            </div>
                                            <div class="min-w-0 flex-1">
                                                <span class="font-bold text-slate-800 truncate block">{{ $ev->original_filename }}</span>
                                                <span class="text-[10px] text-slate-400">{{ $ev->formatted_size }} &bull; Buka berkas</span>
                                            </div>
                                        </a>
                                    @endforeach
                                </div>
                            </div>
                        @endif
                    @else
                        <p class="text-xs text-slate-400 italic">Penjual belum memberikan respon atas tiket komplain ini.</p>
                    @endif
                </div>

                <!-- 3. Panel Keputusan Mediasi Admin -->
                @if ($complaint->isEscalated())
                    <div class="bg-white rounded-2xl border-2 border-orange-400 p-6 shadow-sm space-y-6" x-data="{ actionType: 'resolve' }">
                        <div class="flex items-center gap-3 border-b border-orange-100 pb-3">
                            <div class="w-9 h-9 rounded-xl bg-orange-50 text-orange-600 flex items-center justify-center shrink-0">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 6l3 1m0 0l-3 9a5.002 5.002 0 006.001 0M6 7l3 9M6 7l6-2m6 2l3-1m-3 1l-3 9a5.002 5.002 0 006.001 0M18 7l3 9m-3-9l-6-2m0-2v2m0 16V5m0 16H9m3 0h3"/></svg>
                            </div>
                            <div>
                                <h3 class="text-sm font-bold text-slate-900 font-heading">Keputusan Mediasi Admin</h3>
                                <p class="text-xs text-slate-500">Pilih tindakan resolusi atau penolakan komplain setelah meninjau bukti kedua pihak</p>
                            </div>
                        </div>

                        <!-- Pilihan Jenis Keputusan Tab -->
                        <div class="flex items-center gap-2 p-1 bg-slate-100 rounded-xl text-xs font-bold">
                            <button type="button" @click="actionType = 'resolve'" :class="actionType === 'resolve' ? 'bg-white text-emerald-700 shadow-xs' : 'text-slate-600 hover:text-slate-900'" class="flex-1 py-2 rounded-lg transition text-center">
                                Selesaikan Komplain (Beri Solusi)
                            </button>
                            <button type="button" @click="actionType = 'reject'" :class="actionType === 'reject' ? 'bg-white text-rose-700 shadow-xs' : 'text-slate-600 hover:text-slate-900'" class="flex-1 py-2 rounded-lg transition text-center">
                                Tolak Komplain Pembeli
                            </button>
                        </div>

                        <!-- Form Selesaikan Komplain -->
                        <form x-show="actionType === 'resolve'" action="{{ route('admin.complaints.resolve', $complaint->id) }}" method="POST" class="space-y-4">
                            @csrf
                            <div>
                                <label for="resolution_type" class="block text-xs font-bold text-slate-800 uppercase tracking-wide mb-1.5">
                                    Jenis Rekomendasi Resolusi <span class="text-rose-500">*</span>
                                </label>
                                <select id="resolution_type" name="resolution_type" required class="w-full text-xs rounded-xl border-slate-200 focus:border-emerald-500 focus:ring focus:ring-emerald-200">
                                    <option value="">-- Pilih Jenis Rekomendasi Resolusi --</option>
                                    <option value="replacement">Penggantian Barang</option>
                                    <option value="missing_item">Pengiriman Barang yang Kurang</option>
                                    <option value="return_item">Pengembalian Barang</option>
                                    <option value="refund_recommended">Rekomendasi Pengembalian Dana</option>
                                    <option value="other">Penyelesaian Lainnya</option>
                                </select>
                            </div>

                            <div>
                                <label for="admin_decision_resolve" class="block text-xs font-bold text-slate-800 uppercase tracking-wide mb-1.5">
                                    Pertimbangan & Catatan Keputusan Admin <span class="text-rose-500">*</span>
                                </label>
                                <textarea id="admin_decision_resolve" name="admin_decision" rows="4" required maxlength="2000" placeholder="Jelaskan dasar pertimbangan bukti dokumen dan langkah teknis yang harus dilakukan kedua pihak..." class="w-full text-xs rounded-xl border-slate-200 focus:border-emerald-500 focus:ring focus:ring-emerald-200 leading-relaxed">{{ old('admin_decision') }}</textarea>
                                <span class="text-[11px] text-slate-400 mt-1 block">Maksimal 2000 karakter. Keputusan ini akan dikirimkan kepada pembeli dan penjual.</span>
                            </div>

                            <!-- Disclaimer Mediasi Transparan -->
                            <div class="p-3.5 bg-sky-50 rounded-xl border border-sky-200 text-xs text-slate-700 space-y-1">
                                <span class="font-bold text-secondary flex items-center gap-1.5">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                    Catatan Implementasi Kebijakan:
                                </span>
                                <p class="text-[11px] text-slate-600 leading-relaxed">
                                    Marketplace TokoKu berfungsi sebagai mediator independen. Rekomendasi penyelesaian tidak melakukan penarikan saldo secara otomatis; tindak lanjut kesepakatan diselesaikan secara langsung oleh para pihak.
                                </p>
                            </div>

                            <div class="flex justify-end pt-2">
                                <button type="submit" class="min-h-[44px] px-6 py-2.5 bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-xs rounded-xl transition shadow flex items-center gap-2">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                                    <span>Tetapkan Keputusan Selesai</span>
                                </button>
                            </div>
                        </form>

                        <!-- Form Tolak Komplain -->
                        <form x-show="actionType === 'reject'" x-cloak action="{{ route('admin.complaints.reject', $complaint->id) }}" method="POST" class="space-y-4">
                            @csrf
                            <div>
                                <label for="admin_decision_reject" class="block text-xs font-bold text-slate-800 uppercase tracking-wide mb-1.5">
                                    Alasan Penolakan Komplain <span class="text-rose-500">*</span>
                                </label>
                                <textarea id="admin_decision_reject" name="admin_decision" rows="4" required maxlength="2000" placeholder="Tuliskan secara jelas alasan penolakan (misalnya: bukti video unboxing tidak disertakan, barang rusak karena kelalaian kurir, masa garansi toko telah lewat)..." class="w-full text-xs rounded-xl border-slate-200 focus:border-rose-500 focus:ring focus:ring-rose-200 leading-relaxed"></textarea>
                                <span class="text-[11px] text-slate-400 mt-1 block">Maksimal 2000 karakter.</span>
                            </div>

                            <div class="flex justify-end pt-2">
                                <button type="submit" class="min-h-[44px] px-6 py-2.5 bg-rose-600 hover:bg-rose-700 text-white font-bold text-xs rounded-xl transition shadow flex items-center gap-2">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                                    <span>Tolak Komplain Pembeli</span>
                                </button>
                            </div>
                        </form>
                    </div>
                @elseif ($complaint->isClosed())
                    <!-- Tampilan Status Sudah Selesai / Ditolak -->
                    <div class="bg-white rounded-2xl border {{ $complaint->isResolved() ? 'border-emerald-200' : ($complaint->isRejected() ? 'border-rose-200' : 'border-slate-200') }} p-6 shadow-sm space-y-4">
                        <div class="flex items-center justify-between border-b pb-3 {{ $complaint->isResolved() ? 'border-emerald-100' : 'border-rose-100' }}">
                            <div class="flex items-center gap-2.5">
                                <div class="w-8 h-8 rounded-lg {{ $complaint->isResolved() ? 'bg-emerald-50 text-emerald-600' : 'bg-rose-50 text-rose-600' }} flex items-center justify-center font-bold text-xs">
                                    A
                                </div>
                                <div>
                                    <h3 class="text-xs font-bold text-slate-900 font-heading">Keputusan Akhir Mediasi Admin</h3>
                                    <span class="text-[11px] text-slate-400">
                                        Diselesaikan oleh: {{ $complaint->resolver?->name ?? 'Admin' }} &bull; {{ $complaint->resolved_at?->translatedFormat('d F Y, H:i') }}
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
                            <div class="text-xs text-slate-800 leading-relaxed whitespace-pre-line bg-slate-50 p-4 rounded-xl border border-slate-200">
                                {{ $complaint->admin_decision }}
                            </div>
                        @endif
                    </div>
                @endif
            </div>

            <!-- Kolom Kanan: Rincian Pesanan & Audit History (1 Kolom) -->
            <div class="space-y-6">
                <!-- Info Pesanan Lengkap -->
                <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm space-y-4">
                    <h3 class="text-xs font-bold text-slate-900 font-heading uppercase tracking-wide border-b border-slate-100 pb-2">
                        Data Pesanan & Pembeli
                    </h3>

                    <div class="space-y-2 text-xs">
                        <div class="flex justify-between">
                            <span class="text-slate-400">Invoice:</span>
                            <span class="font-bold text-slate-900 font-mono">{{ $complaint->order->invoice_number }}</span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-slate-400">Status Pesanan:</span>
                            <span class="font-bold text-slate-800 uppercase">{{ $complaint->order->status }}</span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-slate-400">Toko:</span>
                            <span class="font-semibold text-slate-800">{{ $complaint->store->name }}</span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-slate-400">Pembeli:</span>
                            <span class="font-semibold text-slate-800">{{ $complaint->buyer->name }}</span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-slate-400">Total Belanja:</span>
                            <span class="font-bold text-slate-900 font-heading tabular-price">Rp {{ number_format($complaint->order->final_amount, 0, ',', '.') }}</span>
                        </div>
                    </div>

                    <div class="pt-2 border-t border-slate-100 space-y-2">
                        <span class="text-[11px] font-bold text-slate-500 uppercase block">Barang Pesanan:</span>
                        @foreach ($complaint->order->items as $item)
                            <div class="flex items-center justify-between text-[11px]">
                                <span class="font-medium text-slate-700 truncate max-w-[180px]">{{ $item->product_name }}</span>
                                <span class="text-slate-500 tabular-price">&times; {{ $item->quantity }}</span>
                            </div>
                        @endforeach
                    </div>
                </div>

                <!-- Jejak Audit (Histories Timeline) -->
                <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm space-y-4">
                    <h3 class="text-xs font-bold text-slate-900 font-heading uppercase tracking-wide border-b border-slate-100 pb-2">
                        Audit Trail Tiket Komplain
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
</x-admin-layout>
