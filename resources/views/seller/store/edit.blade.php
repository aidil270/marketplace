<x-seller-layout title="Pengaturan Toko">
    <x-slot name="header">
        Pengaturan Profil Toko
    </x-slot>

    <div class="max-w-4xl mx-auto space-y-6">
        <!-- Notification Alert -->
        @if (session('success'))
            <div class="p-4 bg-emerald-50 border-l-4 border-emerald-500 rounded-r-xl text-emerald-800 text-xs font-semibold flex items-center justify-between shadow-sm">
                <span>{{ session('success') }}</span>
            </div>
        @endif

        @if ($errors->any())
            <div class="p-4 bg-red-50 border-l-4 border-red-500 rounded-r-xl text-red-800 text-xs font-semibold">
                <ul class="list-disc list-inside space-y-1">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <!-- Card Toko Overview -->
        <div
            class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden"
            x-data="bannerCropper({{ Js::from($store->banner_url) }})"
        >
            <!-- Preview Banner 4:1 (Konsisten dengan halaman toko publik) -->
            <div data-banner-url="{{ $store->banner_url }}" class="w-full aspect-[4/1] bg-gradient-to-r from-secondary to-primary overflow-hidden border-b border-gray-100 relative">
                <template x-if="previewBannerUrl">
                    <img :src="previewBannerUrl" alt="{{ $store->name }}" class="w-full h-full object-cover object-center block">
                </template>
                <span x-show="hasCroppedBanner" x-cloak class="absolute top-3 right-3 px-2.5 py-1 rounded-full bg-emerald-600 text-white text-[10px] font-bold shadow">
                    Preview Banner Baru (Belum Disimpan)
                </span>
            </div>

            <div class="px-6 py-4 bg-white border-b border-gray-100 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                <div class="flex items-center gap-4">
                    <div class="w-16 h-16 rounded-2xl bg-white shadow-md border-2 border-gray-100 overflow-hidden flex items-center justify-center font-black text-secondary text-2xl shrink-0">
                        @if ($store->logo_url)
                            <img src="{{ $store->logo_url }}" alt="{{ $store->name }}" class="w-full h-full object-cover">
                        @else
                            {{ strtoupper(substr($store->name, 0, 1)) }}
                        @endif
                    </div>
                    <div>
                        <h2 class="text-lg font-black text-gray-900">{{ $store->name }}</h2>
                        <p class="text-xs text-gray-500 flex items-center gap-1">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                            {{ $store->city }} &bull; Bergabung {{ $store->created_at->format('M Y') }}
                        </p>
                    </div>
                </div>
                <a href="{{ route('stores.show', $store->slug) }}" target="_blank"
                    class="bg-slate-100 hover:bg-slate-200 text-gray-900 text-xs font-bold px-4 py-2 rounded-xl transition inline-flex items-center gap-1.5 self-start sm:self-auto">
                    <svg class="w-3.5 h-3.5 text-primary" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"/></svg>
                    <span>Kunjungi Toko Publik</span>
                </a>
            </div>

            <!-- Edit Form -->
            <form method="POST" action="{{ route('seller.store.update') }}" enctype="multipart/form-data" class="p-6 sm:p-8 space-y-6">
                @csrf
                @method('PUT')

                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <!-- Nama Toko -->
                    <div>
                        <label for="name" class="block text-xs font-bold text-gray-700 uppercase tracking-wider mb-1">
                            Nama Toko <span class="text-red-500">*</span>
                        </label>
                        <input type="text" name="name" id="name" value="{{ old('name', $store->name) }}" required
                            class="w-full text-sm border-gray-300 rounded-xl focus:ring-primary focus:border-primary shadow-sm" />
                    </div>

                    <!-- Nomor Telepon -->
                    <div>
                        <label for="phone" class="block text-xs font-bold text-gray-700 uppercase tracking-wider mb-1">
                            Nomor WhatsApp / Telepon <span class="text-red-500">*</span>
                        </label>
                        <input type="text" name="phone" id="phone" value="{{ old('phone', $store->phone) }}" required
                            class="w-full text-sm border-gray-300 rounded-xl focus:ring-primary focus:border-primary shadow-sm" />
                    </div>

                    <!-- Kota Asal Pengiriman -->
                    <div>
                        <label for="city" class="block text-xs font-bold text-gray-700 uppercase tracking-wider mb-1">
                            Kota Asal Pengiriman <span class="text-red-500">*</span>
                        </label>
                        <input type="text" name="city" id="city" value="{{ old('city', $store->city) }}" required
                            class="w-full text-sm border-gray-300 rounded-xl focus:ring-primary focus:border-primary shadow-sm" />
                    </div>

                    <!-- Slug Toko (Readonly) -->
                    <div>
                        <label class="block text-xs font-bold text-gray-500 uppercase tracking-wider mb-1">
                            URL Toko Publik
                        </label>
                        <input type="text" value="{{ url('/toko/'.$store->slug) }}" readonly disabled
                            class="w-full text-sm bg-gray-50 border-gray-200 text-gray-500 rounded-xl cursor-not-allowed" />
                    </div>
                </div>

                <!-- Alamat Lengkap Toko -->
                <div>
                    <label for="address" class="block text-xs font-bold text-gray-700 uppercase tracking-wider mb-1">
                        Alamat Lengkap Toko / Gudang
                    </label>
                    <textarea name="address" id="address" rows="2"
                        placeholder="Alamat fisik toko atau gudang pengiriman..."
                        class="w-full text-sm border-gray-300 rounded-xl focus:ring-primary focus:border-primary shadow-sm">{{ old('address', $store->address) }}</textarea>
                </div>

                <!-- Deskripsi Toko -->
                <div>
                    <label for="description" class="block text-xs font-bold text-gray-700 uppercase tracking-wider mb-1">
                        Deskripsi Toko
                    </label>
                    <textarea name="description" id="description" rows="4"
                        placeholder="Tuliskan deskripsi lengkap profil tokomu..."
                        class="w-full text-sm border-gray-300 rounded-xl focus:ring-primary focus:border-primary shadow-sm">{{ old('description', $store->description) }}</textarea>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-6 pt-4 border-t border-gray-100">
                    <!-- Ganti Logo -->
                    <div>
                        <label class="block text-xs font-bold text-gray-700 uppercase tracking-wider mb-1">
                            Ganti Logo Toko
                        </label>
                        <input type="file" name="logo" id="logo" accept="image/png, image/jpeg, image/webp"
                            class="block w-full text-xs text-gray-500 file:mr-4 file:py-2 file:px-4 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-primary/10 file:text-primary hover:file:bg-primary/20 cursor-pointer" />
                        <p class="mt-1 text-[11px] text-gray-400">PNG, JPG, WEBP. Maks 2MB.</p>
                    </div>

                    <!-- Ganti Banner -->
                    <div>
                        <label class="block text-xs font-bold text-gray-700 uppercase tracking-wider mb-1">
                            Ganti Banner Toko
                        </label>
                        <div class="flex flex-wrap items-center gap-2">
                            <input type="file" name="banner" id="banner" x-ref="bannerInput" @change="onFileSelected($event)" accept="image/png, image/jpeg, image/webp"
                                class="block flex-1 min-w-0 text-xs text-gray-500 file:mr-4 file:py-2 file:px-4 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-secondary/10 file:text-secondary hover:file:bg-secondary/20 cursor-pointer" />
                            <button
                                type="button"
                                x-show="previewBannerUrl"
                                x-cloak
                                @click="openExistingBanner()"
                                class="px-3 py-2 rounded-lg border border-secondary text-secondary hover:bg-secondary/10 text-xs font-bold transition shrink-0"
                            >
                                Sesuaikan Banner
                            </button>
                        </div>
                        <p class="mt-1 text-[11px] text-gray-400">Gunakan gambar banner berukuran 1200 × 300 px (atau 1600 × 400 px) dengan rasio 4:1 untuk hasil terbaik. Maks 4MB.</p>
                    </div>
                </div>

                <!-- Submit Button -->
                <div class="flex items-center justify-end pt-4 border-t border-gray-100">
                    <button type="submit" class="px-6 py-2.5 rounded-xl bg-primary hover:bg-emerald-700 text-white text-xs font-bold shadow-md shadow-emerald-700/20 transition flex items-center gap-2">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                        Simpan Perubahan Profil
                    </button>
                </div>
            </form>

            <!-- Modal Sesuaikan Banner Toko (4:1 Crop & Pan/Zoom) -->
            <div x-show="modalOpen" x-cloak class="fixed inset-0 z-50 bg-slate-900/70 backdrop-blur-xs flex items-center justify-center p-4">
                <div class="bg-white rounded-2xl max-w-3xl w-full p-5 sm:p-6 space-y-4 shadow-2xl" @click.stop>
                    <div class="flex items-center justify-between border-b border-gray-100 pb-3">
                        <div>
                            <h3 class="text-base font-extrabold text-gray-900">Sesuaikan Banner Toko</h3>
                            <p class="text-xs text-gray-500">Geser dan atur ukuran gambar agar pas pada area banner rasio 4:1.</p>
                        </div>
                        <button type="button" @click="cancelCrop()" class="p-1.5 text-gray-400 hover:text-gray-700 rounded-lg">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                        </button>
                    </div>

                    <!-- Area Crop 4:1 -->
                    <div
                        x-ref="cropBox"
                        @pointerdown="startDrag($event)"
                        @pointermove.window="onDrag($event)"
                        @pointerup.window="endDrag()"
                        @pointercancel.window="endDrag()"
                        class="relative w-full aspect-[4/1] bg-slate-900 rounded-xl overflow-hidden border-2 border-primary/50 cursor-grab active:cursor-grabbing select-none touch-none"
                    >
                        <img
                            x-show="sourceUrl"
                            :src="sourceUrl"
                            alt="Crop Banner"
                            draggable="false"
                            :style="`width: ${imgW}px; height: ${imgH}px; transform: translate3d(${offsetX}px, ${offsetY}px, 0) scale(${scale}); transform-origin: top left; max-width: none;`"
                            class="pointer-events-none select-none"
                        >
                        <div class="absolute inset-0 pointer-events-none border border-white/40 rounded-xl"></div>
                    </div>

                    <!-- Kontrol Zoom & Reset -->
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 bg-slate-50 p-3 rounded-xl border border-slate-200">
                        <div class="flex items-center gap-2 flex-1">
                            <button type="button" @click="adjustZoom(-0.1)" class="w-8 h-8 rounded-lg bg-white border border-slate-300 text-slate-700 font-bold hover:bg-slate-100 flex items-center justify-center" title="Zoom Out">-</button>
                            <input
                                type="range"
                                :min="minScale"
                                :max="maxScale"
                                :step="Math.max(0.001, (maxScale - minScale) / 100)"
                                :value="scale"
                                @input="setZoom(parseFloat($event.target.value))"
                                class="flex-1 accent-primary cursor-pointer"
                            >
                            <button type="button" @click="adjustZoom(0.1)" class="w-8 h-8 rounded-lg bg-white border border-slate-300 text-slate-700 font-bold hover:bg-slate-100 flex items-center justify-center" title="Zoom In">+</button>
                        </div>
                        <button type="button" @click="resetPosition()" class="px-3 py-1.5 rounded-lg bg-white border border-slate-300 text-xs font-bold text-slate-700 hover:bg-slate-100">
                            Reset Posisi
                        </button>
                    </div>

                    <p x-show="cropError" x-cloak class="text-xs font-semibold text-rose-600" x-text="cropError"></p>

                    <div class="flex items-center justify-end gap-2 pt-2 border-t border-gray-100">
                        <button type="button" @click="cancelCrop()" class="px-4 py-2 rounded-xl border border-gray-300 text-gray-700 text-xs font-bold hover:bg-gray-50">
                            Batal
                        </button>
                        <button type="button" @click="applyCrop()" class="px-5 py-2 rounded-xl bg-primary hover:bg-emerald-700 text-white text-xs font-bold shadow-sm">
                            Terapkan Banner
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <!-- Pengaturan Pengantaran Langsung oleh Penjual -->
        <div
            class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden"
            x-data="{
                enabled: {{ old('seller_delivery_enabled', $store->seller_delivery_enabled) ? 'true' : 'false' }},
                submitting: false
            }"
        >
            <div class="px-6 py-5 border-b border-gray-100 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div class="flex items-start gap-3">
                    <div class="w-10 h-10 rounded-xl bg-primary/10 text-primary flex items-center justify-center shrink-0">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 17a2 2 0 104 0m-4 0a2 2 0 114 0m6 0a2 2 0 104 0m-4 0a2 2 0 114 0M3 13l2-5h8l2 5m-12 0h14m-2 0l2-3h3l1 3" />
                        </svg>
                    </div>
                    <div>
                        <h3 class="text-sm font-extrabold text-gray-900">Pengaturan Pengantaran Langsung</h3>
                        <p class="text-xs text-gray-500 mt-0.5">
                            Izinkan pembeli di wilayah tertentu memilih metode "Diantar Langsung oleh Penjual" tanpa ekspedisi.
                        </p>
                    </div>
                </div>
                <span
                    class="px-2.5 py-1 rounded-full text-[11px] font-bold self-start sm:self-auto"
                    :class="enabled ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : 'bg-gray-100 text-gray-600 border border-gray-200'"
                    x-text="enabled ? 'Aktif' : 'Nonaktif'"
                ></span>
            </div>

            <form method="POST" action="{{ route('seller.store.delivery.update') }}" @submit="submitting = true" class="p-6 sm:p-8 space-y-5">
                @csrf
                @method('PUT')

                <!-- Toggle Aktifkan -->
                <div class="flex items-center justify-between p-4 rounded-xl bg-slate-50 border border-slate-200">
                    <div>
                        <label for="seller_delivery_enabled" class="text-xs font-bold text-slate-900 block">
                            Aktifkan Pengantaran Langsung oleh Penjual
                        </label>
                        <p class="text-[11px] text-slate-500 mt-0.5">
                            Hanya tersedia bagi pembeli apabila toko berstatus aktif dan telah terverifikasi.
                        </p>
                    </div>
                    <label class="relative inline-flex items-center cursor-pointer shrink-0">
                        <input type="hidden" name="seller_delivery_enabled" value="0">
                        <input
                            id="seller_delivery_enabled"
                            type="checkbox"
                            name="seller_delivery_enabled"
                            value="1"
                            x-model="enabled"
                            class="sr-only peer"
                        >
                        <div class="w-11 h-6 bg-slate-300 peer-focus:outline-none peer-focus:ring-2 peer-focus:ring-primary/30 rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-slate-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-primary"></div>
                    </label>
                </div>

                <div x-show="enabled" x-transition class="space-y-5">
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                        <!-- Biaya Pengantaran -->
                        <div>
                            <label for="seller_delivery_fee" class="block text-xs font-bold text-gray-700 uppercase tracking-wider mb-1">
                                Biaya Pengantaran (Rp) <span class="text-red-500">*</span>
                            </label>
                            <div class="relative">
                                <span class="absolute left-3 top-2.5 text-xs font-bold text-gray-400">Rp</span>
                                <input
                                    type="number"
                                    name="seller_delivery_fee"
                                    id="seller_delivery_fee"
                                    min="0"
                                    step="1"
                                    value="{{ old('seller_delivery_fee', (int) ($store->seller_delivery_fee ?? 0)) }}"
                                    :required="enabled"
                                    class="w-full text-sm border-gray-300 rounded-xl pl-9 focus:ring-primary focus:border-primary shadow-sm"
                                />
                            </div>
                            <p class="mt-1 text-[11px] text-gray-400">Isi 0 apabila ingin memberikan pengantaran gratis.</p>
                            @error('seller_delivery_fee')
                                <p class="mt-1 text-[11px] font-medium text-red-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <!-- Estimasi Waktu Pengantaran -->
                        <div>
                            <label class="block text-xs font-bold text-gray-700 uppercase tracking-wider mb-1">
                                Estimasi Waktu Pengantaran <span class="text-red-500">*</span>
                            </label>
                            <div class="grid grid-cols-3 gap-2">
                                <div>
                                    <input
                                        type="number"
                                        name="seller_delivery_estimate_min"
                                        id="seller_delivery_estimate_min"
                                        min="1"
                                        max="720"
                                        placeholder="Min"
                                        value="{{ old('seller_delivery_estimate_min', $store->seller_delivery_estimate_min ?? 1) }}"
                                        :required="enabled"
                                        class="w-full text-sm border-gray-300 rounded-xl focus:ring-primary focus:border-primary shadow-sm"
                                    />
                                </div>
                                <div>
                                    <input
                                        type="number"
                                        name="seller_delivery_estimate_max"
                                        id="seller_delivery_estimate_max"
                                        min="1"
                                        max="720"
                                        placeholder="Maks"
                                        value="{{ old('seller_delivery_estimate_max', $store->seller_delivery_estimate_max ?? 3) }}"
                                        :required="enabled"
                                        class="w-full text-sm border-gray-300 rounded-xl focus:ring-primary focus:border-primary shadow-sm"
                                    />
                                </div>
                                <div>
                                    <select
                                        name="seller_delivery_estimate_unit"
                                        id="seller_delivery_estimate_unit"
                                        class="w-full text-sm border-gray-300 rounded-xl focus:ring-primary focus:border-primary shadow-sm"
                                    >
                                        <option value="jam" {{ old('seller_delivery_estimate_unit', $store->seller_delivery_estimate_unit ?? 'jam') === 'jam' ? 'selected' : '' }}>Jam</option>
                                        <option value="hari" {{ old('seller_delivery_estimate_unit', $store->seller_delivery_estimate_unit) === 'hari' ? 'selected' : '' }}>Hari</option>
                                    </select>
                                </div>
                            </div>
                            @error('seller_delivery_estimate_min')
                                <p class="mt-1 text-[11px] font-medium text-red-600">{{ $message }}</p>
                            @enderror
                            @error('seller_delivery_estimate_max')
                                <p class="mt-1 text-[11px] font-medium text-red-600">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>

                    <!-- Wilayah Pengantaran -->
                    <div>
                        <label class="block text-xs font-bold text-gray-700 uppercase tracking-wider mb-1">
                            Wilayah Pengantaran yang Dilayani (Kota/Kabupaten) <span class="text-red-500">*</span>
                        </label>
                        <p class="text-[11px] text-gray-400 mb-2">
                            Pilih satu atau lebih kota/kabupaten tujuan alamat pembeli yang dapat Anda antar langsung.
                        </p>
                        @php
                            $selectedAreas = collect(old('seller_delivery_areas', $store->seller_delivery_areas ?? []))
                                ->map(fn ($a) => mb_strtolower(trim((string) $a)))
                                ->all();
                        @endphp
                        <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 gap-2 max-h-52 overflow-y-auto p-3 rounded-xl border border-gray-200 bg-gray-50">
                            @foreach ($availableAreas as $area)
                                <label class="flex items-center gap-2 text-xs text-gray-700 bg-white px-2.5 py-2 rounded-lg border border-gray-200 cursor-pointer hover:border-primary/50 transition">
                                    <input
                                        type="checkbox"
                                        name="seller_delivery_areas[]"
                                        value="{{ $area }}"
                                        {{ in_array(mb_strtolower($area), $selectedAreas, true) ? 'checked' : '' }}
                                        class="rounded border-gray-300 text-primary focus:ring-primary"
                                    >
                                    <span class="truncate">{{ $area }}</span>
                                </label>
                            @endforeach
                        </div>
                        @error('seller_delivery_areas')
                            <p class="mt-1 text-[11px] font-medium text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <!-- Catatan Pengantaran -->
                    <div>
                        <label for="seller_delivery_note" class="block text-xs font-bold text-gray-700 uppercase tracking-wider mb-1">
                            Catatan Pengantaran untuk Pembeli (Opsional)
                        </label>
                        <textarea
                            name="seller_delivery_note"
                            id="seller_delivery_note"
                            rows="2"
                            placeholder="Contoh: Pesanan sebelum pukul 15.00 WIB diantar di hari yang sama."
                            class="w-full text-sm border-gray-300 rounded-xl focus:ring-primary focus:border-primary shadow-sm"
                        >{{ old('seller_delivery_note', $store->seller_delivery_note) }}</textarea>
                        @error('seller_delivery_note')
                            <p class="mt-1 text-[11px] font-medium text-red-600">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                <div class="flex items-center justify-end pt-4 border-t border-gray-100">
                    <button
                        type="submit"
                        :disabled="submitting"
                        class="min-h-[42px] px-6 py-2.5 rounded-xl bg-primary hover:bg-primary/90 disabled:opacity-60 text-white text-xs font-bold shadow-sm transition flex items-center gap-2"
                    >
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                        <span x-text="submitting ? 'Menyimpan...' : 'Simpan Pengaturan Pengantaran'"></span>
                    </button>
                </div>
            </form>
        </div>
    </div>

    <script>
        function bannerCropper(initialBannerUrl) {
            return {
                previewBannerUrl: initialBannerUrl || null,
                hasCroppedBanner: false,
                modalOpen: false,
                sourceUrl: null,
                sourceImage: null,
                imgW: 1,
                imgH: 1,
                scale: 1,
                minScale: 1,
                maxScale: 3,
                offsetX: 0,
                offsetY: 0,
                dragging: false,
                dragStartX: 0,
                dragStartY: 0,
                startOffsetX: 0,
                startOffsetY: 0,
                openedFromFileInput: false,
                cropError: '',

                onFileSelected(event) {
                    const file = event.target.files && event.target.files[0];
                    if (!file) return;
                    if (!['image/jpeg', 'image/png', 'image/webp'].includes(file.type)) {
                        this.cropError = 'Format gambar harus JPG, PNG, atau WEBP.';
                        return;
                    }
                    this.openedFromFileInput = true;
                    const reader = new FileReader();
                    reader.onload = (e) => this.loadSourceImage(e.target.result);
                    reader.readAsDataURL(file);
                },

                openExistingBanner() {
                    if (!this.previewBannerUrl) return;
                    this.openedFromFileInput = false;
                    this.loadSourceImage(this.previewBannerUrl);
                },

                loadSourceImage(url) {
                    this.cropError = '';
                    const img = new Image();
                    img.crossOrigin = 'anonymous';
                    img.onload = () => {
                        this.sourceImage = img;
                        this.sourceUrl = url;
                        this.imgW = img.naturalWidth || img.width;
                        this.imgH = img.naturalHeight || img.height;
                        this.modalOpen = true;
                        this.$nextTick(() => this.resetPosition());
                    };
                    img.onerror = () => {
                        this.cropError = 'Gagal memuat gambar untuk disesuaikan.';
                    };
                    img.src = url;
                },

                resetPosition() {
                    const box = this.$refs.cropBox;
                    if (!box || !this.imgW || !this.imgH) return;
                    const boxW = box.clientWidth || 720;
                    const boxH = box.clientHeight || (boxW / 4);
                    this.minScale = Math.max(boxW / this.imgW, boxH / this.imgH);
                    this.maxScale = this.minScale * 3;
                    this.scale = this.minScale;
                    this.offsetX = (boxW - this.imgW * this.scale) / 2;
                    this.offsetY = (boxH - this.imgH * this.scale) / 2;
                    this.clampOffsets();
                },

                setZoom(newScale) {
                    const box = this.$refs.cropBox;
                    if (!box) return;
                    const boxW = box.clientWidth;
                    const boxH = box.clientHeight;
                    const prevScale = this.scale;
                    const clampedScale = Math.min(this.maxScale, Math.max(this.minScale, newScale));
                    const centerX = boxW / 2;
                    const centerY = boxH / 2;
                    const imgCenterX = (centerX - this.offsetX) / prevScale;
                    const imgCenterY = (centerY - this.offsetY) / prevScale;
                    this.scale = clampedScale;
                    this.offsetX = centerX - imgCenterX * clampedScale;
                    this.offsetY = centerY - imgCenterY * clampedScale;
                    this.clampOffsets();
                },

                adjustZoom(delta) {
                    const step = (this.maxScale - this.minScale) * delta;
                    this.setZoom(this.scale + step);
                },

                clampOffsets() {
                    const box = this.$refs.cropBox;
                    if (!box) return;
                    const boxW = box.clientWidth;
                    const boxH = box.clientHeight;
                    const minX = Math.min(0, boxW - this.imgW * this.scale);
                    const minY = Math.min(0, boxH - this.imgH * this.scale);
                    this.offsetX = Math.min(0, Math.max(minX, this.offsetX));
                    this.offsetY = Math.min(0, Math.max(minY, this.offsetY));
                },

                startDrag(event) {
                    this.dragging = true;
                    this.dragStartX = event.clientX;
                    this.dragStartY = event.clientY;
                    this.startOffsetX = this.offsetX;
                    this.startOffsetY = this.offsetY;
                },

                onDrag(event) {
                    if (!this.dragging) return;
                    this.offsetX = this.startOffsetX + (event.clientX - this.dragStartX);
                    this.offsetY = this.startOffsetY + (event.clientY - this.dragStartY);
                    this.clampOffsets();
                },

                endDrag() {
                    this.dragging = false;
                },

                cancelCrop() {
                    this.modalOpen = false;
                    this.dragging = false;
                    if (this.openedFromFileInput && !this.hasCroppedBanner && this.$refs.bannerInput) {
                        this.$refs.bannerInput.value = '';
                    }
                },

                applyCrop() {
                    const box = this.$refs.cropBox;
                    if (!box || !this.sourceImage) return;
                    const boxW = box.clientWidth;
                    const boxH = box.clientHeight;
                    const outW = 1600;
                    const outH = 400;

                    const canvas = document.createElement('canvas');
                    canvas.width = outW;
                    canvas.height = outH;
                    const ctx = canvas.getContext('2d');
                    ctx.fillStyle = '#ffffff';
                    ctx.fillRect(0, 0, outW, outH);

                    const sx = Math.max(0, -this.offsetX / this.scale);
                    const sy = Math.max(0, -this.offsetY / this.scale);
                    const sw = Math.min(this.imgW - sx, boxW / this.scale);
                    const sh = Math.min(this.imgH - sy, boxH / this.scale);

                    ctx.drawImage(this.sourceImage, sx, sy, sw, sh, 0, 0, outW, outH);

                    canvas.toBlob((blob) => {
                        if (!blob) {
                            this.cropError = 'Gagal memproses hasil potongan banner.';
                            return;
                        }
                        const croppedFile = new File([blob], 'store-banner.jpg', { type: 'image/jpeg' });
                        const dt = new DataTransfer();
                        dt.items.add(croppedFile);
                        this.$refs.bannerInput.files = dt.files;

                        this.previewBannerUrl = canvas.toDataURL('image/jpeg', 0.92);
                        this.hasCroppedBanner = true;
                        this.modalOpen = false;
                    }, 'image/jpeg', 0.92);
                }
            };
        }
    </script>
</x-seller-layout>
