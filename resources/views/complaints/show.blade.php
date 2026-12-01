<x-app-layout title="Detail Komplain {{ $complaint->complaint_number }}">
    <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 py-8 space-y-6">
        <!-- Breadcrumb -->
        <div class="flex items-center gap-2 text-xs text-slate-500">
            <a href="{{ route('complaints.index') }}" class="hover:text-primary transition">Komplain Saya</a>
            <span>&rarr;</span>
            <span class="font-bold text-slate-800 font-mono">{{ $complaint->complaint_number }}</span>
        </div>

        <!-- Alert Flash Messages -->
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

        <!-- 1. Header Ringkasan Status Tiket -->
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
                <p class="text-xs text-slate-500">Diajukan pada {{ $complaint->created_at->translatedFormat('d F Y, H:i') }} WIB</p>
            </div>

            <!-- Tombol Batalkan (HANYA jika masih status open) -->
            @if ($complaint->isOpen())
                <div x-data="{ openCancel: false }">
                    <button @click="openCancel = !openCancel" type="button" class="min-h-[40px] px-4 py-2 border border-rose-300 text-rose-600 hover:bg-rose-50 text-xs font-bold rounded-xl transition shadow-xs">
                        Batalkan Komplain
                    </button>

                    <!-- Modal / Dropdown Konfirmasi Batal -->
                    <div x-show="openCancel" x-cloak class="fixed inset-0 z-50 bg-slate-900/40 backdrop-blur-xs flex items-center justify-center p-4">
                        <div @click.outside="openCancel = false" class="bg-white rounded-2xl max-w-md w-full p-6 space-y-4 shadow-xl border border-slate-200">
                            <h3 class="text-sm font-bold text-slate-900 font-heading">Konfirmasi Pembatalan Komplain</h3>
                            <p class="text-xs text-slate-600 leading-relaxed">
                                Apakah Anda yakin ingin membatalkan komplain ini? Tiket komplain yang dibatalkan akan ditutup secara permanen.
                            </p>
                            <form action="{{ route('complaints.cancel', $complaint->id) }}" method="POST" class="space-y-3">
                                @csrf
                                <div>
                                    <label for="cancel_reason" class="block text-[11px] font-bold text-slate-600 uppercase mb-1">Alasan Pembatalan (Opsional):</label>
                                    <textarea name="cancel_reason" id="cancel_reason" rows="2" placeholder="Contoh: Sudah selesai lewat kesepakatan langsung dengan penjual." class="w-full text-xs rounded-xl border-slate-200 focus:border-rose-500 focus:ring focus:ring-rose-200"></textarea>
                                </div>
                                <div class="flex items-center justify-end gap-2 pt-2">
                                    <button type="button" @click="openCancel = false" class="min-h-[36px] px-4 py-1.5 border border-slate-300 text-slate-700 text-xs font-bold rounded-xl hover:bg-slate-50">
                                        Kembali
                                    </button>
                                    <button type="submit" class="min-h-[36px] px-4 py-1.5 bg-rose-600 hover:bg-rose-700 text-white text-xs font-bold rounded-xl">
                                        Ya, Batalkan Komplain
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            @endif
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            <!-- Kolom Kiri: Rincian Tiket, Tanggapan, Mediasi (2 Kolom) -->
            <div class="lg:col-span-2 space-y-6">
                <!-- Rincian Masalah yang Dilaporkan Pembeli -->
                <div class="bg-white rounded-2xl border border-slate-200 p-6 shadow-sm space-y-4">
                    <div class="flex items-center gap-2.5 border-b border-slate-100 pb-3">
                        <div class="w-8 h-8 rounded-lg bg-primary/10 text-primary flex items-center justify-center font-bold text-xs">
                            P
                        </div>
                        <div>
                            <h3 class="text-xs font-bold text-slate-900 font-heading">Laporan Masalah Pembeli</h3>
                            <span class="text-[11px] text-slate-400">{{ $complaint->created_at->diffForHumans() }}</span>
                        </div>
                    </div>

                    <div class="text-xs text-slate-700 leading-relaxed whitespace-pre-line bg-slate-50/60 p-4 rounded-xl border border-slate-100">
                        {{ $complaint->description }}
                    </div>

                    <!-- Bukti Lampiran Pembeli -->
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
                                            <span class="text-[10px] text-slate-400">{{ $ev->formatted_size }} &bull; Buka file</span>
                                        </div>
                                    </a>
                                @endforeach
                            </div>
                        </div>
                    @endif
                </div>

                <!-- Bagian Tanggapan Penjual -->
                @if ($complaint->seller_response)
                    <div class="bg-white rounded-2xl border border-sky-200 p-6 shadow-sm space-y-4">
                        <div class="flex items-center justify-between border-b border-sky-100 pb-3">
                            <div class="flex items-center gap-2.5">
                                <div class="w-8 h-8 rounded-lg bg-sky-50 text-secondary border border-sky-200 flex items-center justify-center font-bold text-xs">
                                    T
                                </div>
                                <div>
                                    <h3 class="text-xs font-bold text-slate-900 font-heading">Tanggapan Penjual ({{ $complaint->store->name }})</h3>
                                    <span class="text-[11px] text-slate-400">
                                        {{ $complaint->seller_responded_at ? $complaint->seller_responded_at->translatedFormat('d F Y, H:i') : '' }}
                                    </span>
                                </div>
                            </div>
                            <span class="text-xs font-bold px-2.5 py-0.5 rounded-full bg-sky-50 text-secondary border border-sky-200">
                                Respon Toko
                            </span>
                        </div>

                        <div class="text-xs text-slate-800 leading-relaxed whitespace-pre-line bg-sky-50/30 p-4 rounded-xl border border-sky-100">
                            {{ $complaint->seller_response }}
                        </div>

                        <!-- Bukti Balasan Penjual jika ada -->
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
                                                <span class="text-[10px] text-slate-400">{{ $ev->formatted_size }} &bull; Buka file</span>
                                            </div>
                                        </a>
                                    @endforeach
                                </div>
                            </div>
                        @endif

                        <!-- Opsi Respon Pembeli (Jika status responded) -->
                        @if ($complaint->isResponded())
                            <div class="p-4 bg-slate-50 rounded-xl border border-slate-200 space-y-3" x-data="{ openEscalate: false }">
                                <h4 class="text-xs font-bold text-slate-900 font-heading">Tindakan Anda Terhadap Tanggapan Penjual:</h4>
                                <div class="flex flex-col sm:flex-row items-center gap-3">
                                    <!-- Tombol Terima Solusi -->
                                    <form action="{{ route('complaints.accept-solution', $complaint->id) }}" method="POST" onsubmit="return confirm('Apakah Anda puas dan menyetujui solusi dari penjual? Komplain akan diselesaikan.')">
                                        @csrf
                                        <button type="submit" class="w-full sm:w-auto min-h-[40px] px-5 py-2 bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold rounded-xl transition flex items-center justify-center gap-2 shadow-xs">
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                                            <span>Terima Solusi Penjual</span>
                                        </button>
                                    </form>

                                    <!-- Tombol Buka Form Eskalasi -->
                                    <button @click="openEscalate = !openEscalate" type="button" class="w-full sm:w-auto min-h-[40px] px-5 py-2 bg-orange-600 hover:bg-orange-700 text-white text-xs font-bold rounded-xl transition flex items-center justify-center gap-2 shadow-xs">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 6l3 1m0 0l-3 9a5.002 5.002 0 006.001 0M6 7l3 9M6 7l6-2m6 2l3-1m-3 1l-3 9a5.002 5.002 0 006.001 0M18 7l3 9m-3-9l-6-2m0-2v2m0 16V5m0 16H9m3 0h3"/></svg>
                                        <span>Eskalasi ke Admin Marketplace</span>
                                    </button>
                                </div>

                                <!-- Form Eskalasi ke Admin -->
                                <div x-show="openEscalate" x-cloak class="pt-3 border-t border-slate-200 space-y-3">
                                    <form action="{{ route('complaints.escalate', $complaint->id) }}" method="POST" class="space-y-3">
                                        @csrf
                                        <div>
                                            <label for="escalation_reason" class="block text-xs font-bold text-slate-700 mb-1">
                                                Alasan Mengapa Solusi Penjual Belum Memuaskan: <span class="text-rose-500">*</span>
                                            </label>
                                            <textarea id="escalation_reason" name="escalation_reason" rows="3" required maxlength="1000" placeholder="Tuliskan alasan penolakan dan bukti tambahan mengapa Anda meminta bantuan penengah admin..." class="w-full text-xs rounded-xl border-slate-200 focus:border-orange-500 focus:ring focus:ring-orange-200 leading-relaxed"></textarea>
                                        </div>
                                        <div class="flex justify-end gap-2">
                                            <button type="button" @click="openEscalate = false" class="min-h-[36px] px-4 py-1.5 border border-slate-300 text-slate-700 text-xs font-bold rounded-xl hover:bg-slate-50">
                                                Batal
                                            </button>
                                            <button type="submit" class="min-h-[36px] px-5 py-1.5 bg-orange-600 hover:bg-orange-700 text-white text-xs font-bold rounded-xl shadow-xs">
                                                Kirim Eskalasi ke Admin
                                            </button>
                                        </div>
                                    </form>
                                </div>
                            </div>
                        @endif
                    </div>
                @else
                    <div class="bg-amber-50/50 rounded-2xl border border-amber-200 p-6 text-center text-amber-800 space-y-3" x-data="{ openEscalateOpen: false }">
                        <svg class="w-8 h-8 text-amber-500 mx-auto" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        <h4 class="text-xs font-bold font-heading">Menunggu Tanggapan Penjual</h4>
                        <p class="text-xs text-amber-700 max-w-md mx-auto leading-relaxed">
                            Penjual sedang meninjau keluhan Anda. Anda juga dapat langsung meneruskan komplain ke Admin jika memerlukan mediasi segera.
                        </p>
                        @if ($complaint->isOpen())
                            <div>
                                <button @click="openEscalateOpen = !openEscalateOpen" type="button" class="px-4 py-2 bg-orange-600 hover:bg-orange-700 text-white text-xs font-bold rounded-xl transition inline-flex items-center gap-1.5 shadow-xs">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 6l3 1m0 0l-3 9a5.002 5.002 0 006.001 0M6 7l3 9M6 7l6-2m6 2l3-1m-3 1l-3 9a5.002 5.002 0 006.001 0M18 7l3 9m-3-9l-6-2m0-2v2m0 16V5m0 16H9m3 0h3"/></svg>
                                    <span>Eskalasi ke Admin Marketplace</span>
                                </button>
                                <div x-show="openEscalateOpen" x-cloak class="mt-3 text-left bg-white p-4 rounded-xl border border-orange-200 space-y-3 max-w-xl mx-auto shadow-sm">
                                    <form action="{{ route('complaints.escalate', $complaint->id) }}" method="POST" class="space-y-3">
                                        @csrf
                                        <div>
                                            <label for="escalation_reason_open" class="block text-xs font-bold text-slate-700 mb-1">
                                                Alasan Meminta Mediasi Admin Langsung: <span class="text-rose-500">*</span>
                                            </label>
                                            <textarea id="escalation_reason_open" name="escalation_reason" rows="3" required maxlength="1000" placeholder="Tuliskan alasan mengapa Anda meminta bantuan penengah admin..." class="w-full text-xs rounded-xl border-slate-200 focus:border-orange-500 focus:ring focus:ring-orange-200 leading-relaxed"></textarea>
                                        </div>
                                        <div class="flex justify-end gap-2">
                                            <button type="button" @click="openEscalateOpen = false" class="min-h-[36px] px-4 py-1.5 border border-slate-300 text-slate-700 text-xs font-bold rounded-xl hover:bg-slate-50">
                                                Batal
                                            </button>
                                            <button type="submit" class="min-h-[36px] px-5 py-1.5 bg-orange-600 hover:bg-orange-700 text-white text-xs font-bold rounded-xl shadow-xs">
                                                Kirim Eskalasi ke Admin
                                            </button>
                                        </div>
                                    </form>
                                </div>
                            </div>
                        @endif
                    </div>
                @endif

                <!-- Bagian Mediasi & Keputusan Admin -->
                @if ($complaint->isEscalated() || $complaint->isResolved() || $complaint->isRejected())
                    <div class="bg-white rounded-2xl border {{ $complaint->isResolved() ? 'border-emerald-200' : ($complaint->isRejected() ? 'border-rose-200' : 'border-orange-200') }} p-6 shadow-sm space-y-4">
                        <div class="flex items-center justify-between border-b pb-3 {{ $complaint->isResolved() ? 'border-emerald-100' : ($complaint->isRejected() ? 'border-rose-100' : 'border-orange-100') }}">
                            <div class="flex items-center gap-2.5">
                                <div class="w-8 h-8 rounded-lg {{ $complaint->isResolved() ? 'bg-emerald-50 text-emerald-600' : ($complaint->isRejected() ? 'bg-rose-50 text-rose-600' : 'bg-orange-50 text-orange-600') }} flex items-center justify-center font-bold text-xs">
                                    A
                                </div>
                                <div>
                                    <h3 class="text-xs font-bold text-slate-900 font-heading">Mediasi Admin Marketplace</h3>
                                    <span class="text-[11px] text-slate-400">
                                        {{ $complaint->resolved_at ? $complaint->resolved_at->translatedFormat('d F Y, H:i') : ($complaint->escalated_at ? 'Dieskalasi ' . $complaint->escalated_at->diffForHumans() : '') }}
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
                                <span class="text-xs font-bold text-slate-700 uppercase tracking-wide block">Pertimbangan & Keputusan Admin:</span>
                                <div class="text-xs text-slate-800 leading-relaxed whitespace-pre-line bg-slate-50 p-4 rounded-xl border border-slate-200">
                                    {{ $complaint->admin_decision }}
                                </div>
                            </div>
                        @elseif ($complaint->isEscalated())
                            <div class="p-4 bg-orange-50/50 rounded-xl border border-orange-200 text-xs text-orange-800 space-y-1">
                                <p class="font-bold">Tiket Sedang Dalam Proses Peninjauan Oleh Tim Mediasi Admin</p>
                                <p class="text-[11px] text-orange-700 leading-relaxed">
                                    Admin Marketplace sedang meninjau bukti dari kedua belah pihak secara objektif. Anda akan menerima notifikasi segera setelah keputusan diambil.
                                </p>
                            </div>
                        @endif

                        <!-- Catatan Edukasi Resolusi -->
                        @if ($complaint->isClosed())
                            <div class="text-[11px] text-slate-500 bg-slate-50 p-3 rounded-xl border border-slate-100 flex items-start gap-2">
                                <svg class="w-4 h-4 text-slate-400 shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                <span>Keputusan mediasi admin bersifat final dan mengikat berdasarkan bukti dokumen serta ketentuan marketplace TokoKu. Rekomendasi penyelesaian disepakati oleh kedua pihak.</span>
                            </div>
                        @endif
                    </div>
                @endif
            </div>

            <!-- Kolom Kanan: Rincian Pesanan & Audit Trail (1 Kolom) -->
            <div class="space-y-6">
                <!-- Info Pesanan Terkait -->
                <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm space-y-4">
                    <h3 class="text-xs font-bold text-slate-900 font-heading uppercase tracking-wide border-b border-slate-100 pb-2">
                        Pesanan Terkait
                    </h3>

                    <div class="space-y-2 text-xs">
                        <div class="flex justify-between">
                            <span class="text-slate-400">Invoice:</span>
                            <a href="{{ route('orders.show', $complaint->order->id) }}" class="font-bold text-primary font-mono hover:underline">
                                {{ $complaint->order->invoice_number }}
                            </a>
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
                            <span class="text-slate-400">Total Belanja:</span>
                            <span class="font-bold text-slate-900 font-heading tabular-price">Rp {{ number_format($complaint->order->final_amount, 0, ',', '.') }}</span>
                        </div>
                    </div>

                    <!-- Item Ringkas -->
                    <div class="pt-2 border-t border-slate-100 space-y-2">
                        @foreach ($complaint->order->items as $item)
                            <div class="flex items-center justify-between text-[11px]">
                                <span class="font-medium text-slate-700 truncate max-w-[180px]">{{ $item->product_name }}</span>
                                <span class="text-slate-500 tabular-price">&times; {{ $item->quantity }}</span>
                            </div>
                        @endforeach
                    </div>
                </div>

                <!-- Jejak Audit & Riwayat Aktivitas (Timeline) -->
                <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm space-y-4">
                    <h3 class="text-xs font-bold text-slate-900 font-heading uppercase tracking-wide border-b border-slate-100 pb-2">
                        Riwayat Aktivitas Tiket
                    </h3>

                    <div class="relative pl-5 space-y-4 before:absolute before:left-2 before:top-2 before:bottom-2 before:w-0.5 before:bg-slate-200 text-xs">
                        @foreach ($complaint->histories as $history)
                            <div class="relative">
                                <!-- Dot Indikator -->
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
</x-app-layout>
