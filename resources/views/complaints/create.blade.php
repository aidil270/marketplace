<x-app-layout title="Ajukan Komplain Pesanan">
    <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 py-8 space-y-6">
        <!-- Breadcrumb / Header -->
        <div class="flex items-center gap-2 text-xs text-slate-500">
            <a href="{{ route('orders.index') }}" class="hover:text-primary transition">Pesanan Saya</a>
            <span>&rarr;</span>
            <a href="{{ route('orders.show', $order->id) }}" class="hover:text-primary transition">{{ $order->invoice_number }}</a>
            <span>&rarr;</span>
            <span class="font-bold text-slate-800">Ajukan Komplain</span>
        </div>

        <!-- Alert Error Validasi -->
        @if ($errors->any())
            <div class="p-4 bg-rose-50 border-l-4 border-rose-500 rounded-r-xl text-rose-800 text-xs shadow-sm space-y-1">
                <span class="font-bold">Mohon perbaiki kesalahan berikut:</span>
                <ul class="list-disc list-inside mt-1 space-y-0.5">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
            <div class="p-6 border-b border-slate-100 flex items-center justify-between">
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 rounded-xl bg-amber-50 text-amber-600 border border-amber-200 flex items-center justify-center shrink-0">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                    </div>
                    <div>
                        <h1 class="text-lg font-bold text-slate-900 font-heading">Formulir Pengajuan Komplain</h1>
                        <p class="text-xs text-slate-500">Sampaikan kendala pesanan Anda dengan bukti yang jelas untuk mendapatkan solusi dari penjual</p>
                    </div>
                </div>
            </div>

            <!-- Ringkasan Pesanan yang Dikomplain -->
            <div class="p-6 bg-slate-50/70 border-b border-slate-100 space-y-3">
                <h3 class="text-xs font-bold text-slate-700 uppercase tracking-wide">Ringkasan Pesanan</h3>
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 text-xs">
                    <div>
                        <span class="text-slate-400 block">No. Invoice:</span>
                        <span class="font-bold text-slate-900 font-mono">{{ $order->invoice_number }}</span>
                    </div>
                    <div>
                        <span class="text-slate-400 block">Toko Penjual:</span>
                        <span class="font-bold text-primary">{{ $order->store->name ?? '-' }}</span>
                    </div>
                    <div>
                        <span class="text-slate-400 block">Total Pembayaran:</span>
                        <span class="font-bold text-slate-900 font-heading tabular-price">Rp {{ number_format($order->final_amount, 0, ',', '.') }}</span>
                    </div>
                </div>

                <!-- Daftar Produk Singkat -->
                <div class="divide-y divide-slate-200/60 pt-2">
                    @foreach ($order->items as $item)
                        <div class="py-2 flex items-center justify-between text-xs">
                            <span class="font-medium text-slate-800">{{ $item->product_name }} &times; {{ $item->quantity }}</span>
                            <span class="text-slate-600 tabular-price">Rp {{ number_format($item->subtotal, 0, ',', '.') }}</span>
                        </div>
                    @endforeach
                </div>
            </div>

            <!-- Form Pengajuan -->
            <form action="{{ route('complaints.store', $order->id) }}" method="POST" enctype="multipart/form-data" class="p-6 space-y-6">
                @csrf

                <!-- Kategori Masalah -->
                <div>
                    <label for="category" class="block text-xs font-bold text-slate-800 uppercase tracking-wide mb-1.5">
                        Kategori Masalah <span class="text-rose-500">*</span>
                    </label>
                    <select id="category" name="category" required class="w-full text-xs rounded-xl border-slate-200 focus:border-primary focus:ring focus:ring-primary/20 transition py-2.5">
                        <option value="">-- Pilih Kategori Masalah --</option>
                        @foreach (\App\Models\Complaint::categoriesForOrder($order) as $key => $label)
                            <option value="{{ $key }}" {{ old('category') === $key ? 'selected' : '' }}>
                                {{ $label }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <!-- Judul / Subjek Komplain -->
                <div>
                    <label for="subject" class="block text-xs font-bold text-slate-800 uppercase tracking-wide mb-1.5">
                        Judul Singkat Kendala <span class="text-rose-500">*</span>
                    </label>
                    <input type="text" id="subject" name="subject" value="{{ old('subject') }}" required maxlength="150" placeholder="Contoh: Barang diterima dalam kondisi layar retak" class="w-full text-xs rounded-xl border-slate-200 focus:border-primary focus:ring focus:ring-primary/20 transition py-2.5">
                    <span class="text-[11px] text-slate-400 mt-1 block">Maksimal 150 karakter.</span>
                </div>

                <!-- Deskripsi Rinci Masalah -->
                <div>
                    <label for="description" class="block text-xs font-bold text-slate-800 uppercase tracking-wide mb-1.5">
                        Deskripsi Lengkap Kendala <span class="text-rose-500">*</span>
                    </label>
                    <textarea id="description" name="description" rows="5" required maxlength="2000" placeholder="Jelaskan secara rinci kronologi masalah saat paket dibuka, bagian mana yang rusak/kurang, dan harapan solusi Anda..." class="w-full text-xs rounded-xl border-slate-200 focus:border-primary focus:ring focus:ring-primary/20 transition leading-relaxed">{{ old('description') }}</textarea>
                    <span class="text-[11px] text-slate-400 mt-1 block">Maksimal 2000 karakter. Sampaikan secara sopan dan objektif.</span>
                </div>

                <!-- Unggah Bukti Berkas -->
                <div>
                    <label for="evidences" class="block text-xs font-bold text-slate-800 uppercase tracking-wide mb-1.5">
                        Unggah Bukti Pendukung Foto (JPG, PNG, WEBP)
                    </label>
                    <div class="border-2 border-dashed border-slate-200 rounded-2xl p-6 text-center hover:border-primary/50 transition bg-slate-50/50">
                        <svg class="w-8 h-8 text-slate-400 mx-auto mb-2" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                        <input type="file" id="evidences" name="evidences[]" multiple accept="image/jpeg,image/png,image/webp" class="text-xs text-slate-600 file:mr-4 file:py-2 file:px-4 file:rounded-xl file:border-0 file:text-xs file:font-bold file:bg-primary/10 file:text-primary hover:file:bg-primary/20 cursor-pointer">
                        <p class="text-[11px] text-slate-500 mt-2">
                            Maksimal 5 foto. Format yang didukung: JPG, JPEG, PNG, WEBP (Maksimal 2 MB per foto). PDF tidak diperbolehkan.
                        </p>
                    </div>
                </div>

                <!-- Disclaimer & Ketentuan Komplain -->
                <div class="p-4 bg-sky-50/60 rounded-xl border border-sky-200 text-slate-700 text-xs space-y-1.5">
                    <div class="flex items-center gap-2 text-secondary font-bold">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        <span>Ketentuan Pengajuan Komplain:</span>
                    </div>
                    <ul class="list-disc list-inside space-y-0.5 text-[11px] leading-relaxed text-slate-600">
                        <li>Penjual akan diberikan kesempatan menanggapi dan menawarkan solusi terlebih dahulu.</li>
                        <li>Jika tanggapan penjual tidak memuaskan, Anda dapat meneruskan (eskalasi) komplain ke Admin Marketplace.</li>
                        <li>Pastikan bukti yang Anda unggah asli dan tidak dimanipulasi agar proses mediasi berjalan adil.</li>
                    </ul>
                </div>

                <!-- Tombol Aksi -->
                <div class="flex items-center justify-end gap-3 pt-4 border-t border-slate-100">
                    <a href="{{ route('orders.show', $order->id) }}" class="min-h-[44px] px-5 py-2.5 border border-slate-300 text-slate-700 text-xs font-bold rounded-xl hover:bg-slate-50 transition flex items-center justify-center">
                        Batal
                    </a>
                    <button type="submit" class="min-h-[44px] px-6 py-2.5 bg-primary hover:bg-[#172554] text-white text-xs font-bold rounded-xl transition shadow-sm hover:shadow flex items-center justify-center gap-2">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 19l9 2-9-18-9 18 9-2zm0 0v-8"/></svg>
                        <span>Kirim Komplain Sekarang</span>
                    </button>
                </div>
            </form>
        </div>
    </div>
</x-app-layout>
