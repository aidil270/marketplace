<x-seller-layout title="Tambah Produk / Jasa">
    <x-slot name="header">
        <span x-data="{ t: '{{ old('listing_type', 'physical') }}' }" x-text="t === 'service' ? 'Tambah Jasa Baru' : 'Tambah Produk Baru'">Tambah Produk Baru</span>
    </x-slot>

    @php
        $initialType = old('listing_type', request('type', 'physical')) === 'service' ? 'service' : 'physical';
    @endphp

    <div class="max-w-4xl mx-auto space-y-6" x-data="{
        submitting: false,
        listingType: '{{ $initialType }}',
        serviceMode: '{{ old('service_mode', 'online') }}',
        selectedCategoryId: '{{ old('category_id', '') }}',
        physicalCategories: @js($physicalCategories->map(fn($c) => ['id' => (string) $c->id, 'name' => $c->name])->values()),
        serviceCategories: @js($serviceCategories->map(fn($c) => ['id' => (string) $c->id, 'name' => $c->name])->values()),
        variants: [],
        get currentCategories() {
            return this.listingType === 'service' ? this.serviceCategories : this.physicalCategories;
        },
        selectType(type) {
            if (this.listingType !== type) {
                this.listingType = type;
                this.selectedCategoryId = '';
            }
        },
        addVariant() {
            this.variants.push({ name: '', value: '', additional_price: 0, stock: '' });
        },
        removeVariant(index) {
            this.variants.splice(index, 1);
        }
    }">
        @if ($errors->any())
            <div class="p-4 bg-red-50 border-l-4 border-red-500 rounded-r-xl text-red-800 text-xs font-semibold">
                <p class="font-bold mb-1">Terdapat kesalahan:</p>
                <ul class="list-disc list-inside space-y-1">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form method="POST" action="{{ route('seller.products.store') }}" enctype="multipart/form-data" @submit="submitting = true" class="space-y-6">
            @csrf
            <input type="hidden" name="listing_type" :value="listingType">

            <!-- 0. Pilih Jenis Penawaran -->
            <div class="bg-white rounded-2xl border border-gray-100 p-6 shadow-sm space-y-4">
                <div class="border-b border-gray-100 pb-3 flex items-center justify-between">
                    <div>
                        <h3 class="font-bold text-gray-900 text-sm" x-text="listingType === 'service' ? 'Tambah Jasa Baru' : 'Tambah Produk Baru'">Tambah Produk Baru</h3>
                        <p class="text-xs text-gray-500 mt-0.5">Pilih jenis penawaran agar formulir menyesuaikan kebutuhan produk fisik atau layanan jasa Anda.</p>
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <!-- Card Produk Fisik -->
                    <button type="button" @click="selectType('physical')"
                        :class="listingType === 'physical' ? 'border-primary bg-primary/5 ring-2 ring-primary/20' : 'border-gray-200 hover:border-gray-300 bg-white'"
                        class="text-left p-4 rounded-2xl border transition flex items-start gap-3.5">
                        <div :class="listingType === 'physical' ? 'bg-primary text-white' : 'bg-gray-100 text-gray-500'"
                            class="w-11 h-11 rounded-xl flex items-center justify-center shrink-0 transition">
                            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/>
                            </svg>
                        </div>
                        <div class="flex-1">
                            <div class="flex items-center justify-between">
                                <span class="text-sm font-bold text-gray-900">Produk Fisik</span>
                                <span x-show="listingType === 'physical'" class="text-[10px] font-bold px-2 py-0.5 rounded-full bg-primary text-white">Dipilih</span>
                            </div>
                            <p class="text-xs text-gray-500 mt-1">Barang berwujud dengan stok, berat pengiriman, variasi, dan ekspedisi kurir.</p>
                        </div>
                    </button>

                    <!-- Card Jasa / Layanan -->
                    <button type="button" @click="selectType('service')"
                        :class="listingType === 'service' ? 'border-secondary bg-sky-50/70 ring-2 ring-secondary/20' : 'border-gray-200 hover:border-gray-300 bg-white'"
                        class="text-left p-4 rounded-2xl border transition flex items-start gap-3.5">
                        <div :class="listingType === 'service' ? 'bg-secondary text-white' : 'bg-gray-100 text-gray-500'"
                            class="w-11 h-11 rounded-xl flex items-center justify-center shrink-0 transition">
                            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 13.255A23.931 23.931 0 0112 15c-3.183 0-6.22-.62-9-1.745M16 6V4a2 2 0 00-2-2h-4a2 2 0 00-2 2v2m4 6h.01M5 20h14a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/>
                            </svg>
                        </div>
                        <div class="flex-1">
                            <div class="flex items-center justify-between">
                                <span class="text-sm font-bold text-gray-900">Jasa / Layanan</span>
                                <span x-show="listingType === 'service'" class="text-[10px] font-bold px-2 py-0.5 rounded-full bg-secondary text-white">Dipilih</span>
                            </div>
                            <p class="text-xs text-gray-500 mt-1">Layanan keahlian atau servis tanpa berat barang, stok fisik, maupun ongkos kirim paket.</p>
                        </div>
                    </button>
                </div>
            </div>

            <!-- 1. Informasi Utama -->
            <div class="bg-white rounded-2xl border border-gray-100 p-6 shadow-sm space-y-5">
                <h3 class="font-bold text-gray-900 text-sm border-b border-gray-100 pb-3"
                    x-text="listingType === 'service' ? 'Informasi Utama Jasa' : 'Informasi Utama Produk'">
                    Informasi Utama Produk
                </h3>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                    <!-- Nama Produk / Jasa -->
                    <div class="md:col-span-2">
                        <label for="name" class="block text-xs font-bold text-gray-700 uppercase tracking-wider mb-1">
                            <span x-text="listingType === 'service' ? 'Nama Jasa' : 'Nama Produk'">Nama Produk</span> <span class="text-red-500">*</span>
                        </label>
                        <input type="text" name="name" id="name" value="{{ old('name') }}" required
                            :placeholder="listingType === 'service' ? 'Contoh: Jasa Pembuatan Website Toko Online Profesional' : 'Contoh: Sepatu Sneakers Pria Original Sporty'"
                            class="w-full text-sm border-gray-300 rounded-xl focus:ring-primary focus:border-primary shadow-sm" />
                    </div>

                    <!-- Kategori Dinamis -->
                    <div>
                        <label for="category_id" class="block text-xs font-bold text-gray-700 uppercase tracking-wider mb-1">
                            <span x-text="listingType === 'service' ? 'Kategori Jasa' : 'Kategori Produk'">Kategori Produk</span> <span class="text-red-500">*</span>
                        </label>
                        <select name="category_id" id="category_id" x-model="selectedCategoryId" required
                            class="w-full text-sm border-gray-300 rounded-xl focus:ring-primary focus:border-primary shadow-sm">
                            <option value="">Pilih Kategori</option>
                            <template x-for="cat in currentCategories" :key="cat.id">
                                <option :value="cat.id" x-text="cat.name" :selected="selectedCategoryId === cat.id"></option>
                            </template>
                        </select>
                    </div>

                    <!-- Harga -->
                    <div>
                        <label for="price" class="block text-xs font-bold text-gray-700 uppercase tracking-wider mb-1">
                            <span x-text="listingType === 'service' ? 'Harga Jasa (Rp)' : 'Harga Produk (Rp)'">Harga Produk (Rp)</span> <span class="text-red-500">*</span>
                        </label>
                        <input type="number" name="price" id="price" value="{{ old('price') }}" min="0" required
                            :placeholder="listingType === 'service' ? 'Contoh: 250000' : 'Contoh: 150000'"
                            class="w-full text-sm border-gray-300 rounded-xl focus:ring-primary focus:border-primary shadow-sm" />
                    </div>

                    <!-- Field Khusus Produk Fisik -->
                    <div x-show="listingType === 'physical'" x-cloak>
                        <label for="weight" class="block text-xs font-bold text-gray-700 uppercase tracking-wider mb-1">
                            Berat (Gram) <span class="text-red-500">*</span>
                        </label>
                        <input type="number" name="weight" id="weight" value="{{ old('weight', 1000) }}" min="1"
                            :required="listingType === 'physical'" :disabled="listingType !== 'physical'"
                            class="w-full text-sm border-gray-300 rounded-xl focus:ring-primary focus:border-primary shadow-sm" />
                        <p class="mt-1 text-[10px] text-gray-400">Default: 1000 gram (1 kg)</p>
                    </div>

                    <div x-show="listingType === 'physical'" x-cloak>
                        <label for="stock" class="block text-xs font-bold text-gray-700 uppercase tracking-wider mb-1">
                            Stok Utama <span class="text-red-500">*</span>
                        </label>
                        <input type="number" name="stock" id="stock" value="{{ old('stock', 10) }}" min="0"
                            :required="listingType === 'physical'" :disabled="listingType !== 'physical'"
                            class="w-full text-sm border-gray-300 rounded-xl focus:ring-primary focus:border-primary shadow-sm" />
                    </div>

                    <!-- Field Khusus Jasa -->
                    <div x-show="listingType === 'service'" x-cloak>
                        <label for="pricing_unit" class="block text-xs font-bold text-gray-700 uppercase tracking-wider mb-1">
                            Satuan Harga <span class="text-red-500">*</span>
                        </label>
                        <select name="pricing_unit" id="pricing_unit"
                            :required="listingType === 'service'" :disabled="listingType !== 'service'"
                            class="w-full text-sm border-gray-300 rounded-xl focus:ring-primary focus:border-primary shadow-sm">
                            @foreach (\App\Models\Product::PRICING_UNITS as $key => $label)
                                <option value="{{ $key }}" {{ old('pricing_unit', 'per_job') === $key ? 'selected' : '' }}>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div x-show="listingType === 'service'" x-cloak>
                        <label for="service_mode" class="block text-xs font-bold text-gray-700 uppercase tracking-wider mb-1">
                            Jenis Pelayanan <span class="text-red-500">*</span>
                        </label>
                        <select name="service_mode" id="service_mode" x-model="serviceMode"
                            :required="listingType === 'service'" :disabled="listingType !== 'service'"
                            class="w-full text-sm border-gray-300 rounded-xl focus:ring-primary focus:border-primary shadow-sm">
                            @foreach (\App\Models\Product::SERVICE_MODES as $key => $label)
                                <option value="{{ $key }}">{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div x-show="listingType === 'service'" x-cloak class="md:col-span-2">
                        <label class="block text-xs font-bold text-gray-700 uppercase tracking-wider mb-1">
                            Estimasi Pengerjaan <span class="text-red-500">*</span>
                        </label>
                        <div class="grid grid-cols-3 gap-3">
                            <div>
                                <input type="number" name="service_duration_min" value="{{ old('service_duration_min', 1) }}" min="1" max="365"
                                    placeholder="Min" :required="listingType === 'service'" :disabled="listingType !== 'service'"
                                    class="w-full text-sm border-gray-300 rounded-xl focus:ring-primary focus:border-primary shadow-sm" />
                                <p class="mt-1 text-[10px] text-gray-400">Minimal</p>
                            </div>
                            <div>
                                <input type="number" name="service_duration_max" value="{{ old('service_duration_max', 3) }}" min="1" max="365"
                                    placeholder="Maks" :required="listingType === 'service'" :disabled="listingType !== 'service'"
                                    class="w-full text-sm border-gray-300 rounded-xl focus:ring-primary focus:border-primary shadow-sm" />
                                <p class="mt-1 text-[10px] text-gray-400">Maksimal</p>
                            </div>
                            <div>
                                <select name="service_duration_unit" :required="listingType === 'service'" :disabled="listingType !== 'service'"
                                    class="w-full text-sm border-gray-300 rounded-xl focus:ring-primary focus:border-primary shadow-sm">
                                    <option value="jam" {{ old('service_duration_unit') === 'jam' ? 'selected' : '' }}>Jam</option>
                                    <option value="hari" {{ old('service_duration_unit', 'hari') === 'hari' ? 'selected' : '' }}>Hari</option>
                                    <option value="minggu" {{ old('service_duration_unit') === 'minggu' ? 'selected' : '' }}>Minggu</option>
                                </select>
                                <p class="mt-1 text-[10px] text-gray-400">Satuan waktu</p>
                            </div>
                        </div>
                    </div>

                    <div x-show="listingType === 'service' && serviceMode !== 'online'" x-cloak>
                        <label for="service_area" class="block text-xs font-bold text-gray-700 uppercase tracking-wider mb-1">
                            Wilayah Pelayanan <span class="text-red-500">*</span>
                        </label>
                        <input type="text" name="service_area" id="service_area" value="{{ old('service_area') }}"
                            placeholder="Contoh: Jakarta Selatan, Depok, Tangerang"
                            :required="listingType === 'service' && serviceMode !== 'online'"
                            :disabled="listingType !== 'service' || serviceMode === 'online'"
                            class="w-full text-sm border-gray-300 rounded-xl focus:ring-primary focus:border-primary shadow-sm" />
                        <p class="mt-1 text-[10px] text-gray-400">Sebutkan kota/wilayah yang dilayani (pisahkan dengan koma).</p>
                    </div>

                    <div x-show="listingType === 'service'" x-cloak>
                        <label for="service_availability" class="block text-xs font-bold text-gray-700 uppercase tracking-wider mb-1">
                            Status Ketersediaan Jasa <span class="text-red-500">*</span>
                        </label>
                        <select name="service_availability" id="service_availability"
                            :required="listingType === 'service'" :disabled="listingType !== 'service'"
                            class="w-full text-sm border-gray-300 rounded-xl focus:ring-primary focus:border-primary shadow-sm">
                            @foreach (\App\Models\Product::SERVICE_AVAILABILITIES as $key => $label)
                                <option value="{{ $key }}" {{ old('service_availability', 'available') === $key ? 'selected' : '' }}>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <!-- Deskripsi Lengkap -->
                <div>
                    <label for="description" class="block text-xs font-bold text-gray-700 uppercase tracking-wider mb-1">
                        <span x-text="listingType === 'service' ? 'Deskripsi Layanan' : 'Deskripsi Lengkap Produk'">Deskripsi Lengkap Produk</span> <span class="text-red-500">*</span>
                    </label>
                    <textarea name="description" id="description" rows="5" required
                        :placeholder="listingType === 'service' ? 'Jelaskan keahlian, pengalaman, alur pengerjaan, dan hasil yang diterima pelanggan...' : 'Jelaskan spesifikasi, bahan, keunggulan, dan garansi produk...'"
                        class="w-full text-sm border-gray-300 rounded-xl focus:ring-primary focus:border-primary shadow-sm">{{ old('description') }}</textarea>
                </div>

                <!-- Cakupan & Ketentuan Layanan (Khusus Jasa) -->
                <div x-show="listingType === 'service'" x-cloak class="grid grid-cols-1 md:grid-cols-2 gap-5">
                    <div>
                        <label for="service_scope" class="block text-xs font-bold text-gray-700 uppercase tracking-wider mb-1">
                            Cakupan Layanan
                        </label>
                        <textarea name="service_scope" id="service_scope" rows="3" :disabled="listingType !== 'service'"
                            placeholder="Contoh: Desain 5 halaman responsif, revisi maksimal 3x, integrasi domain..."
                            class="w-full text-sm border-gray-300 rounded-xl focus:ring-primary focus:border-primary shadow-sm">{{ old('service_scope') }}</textarea>
                    </div>
                    <div>
                        <label for="service_terms" class="block text-xs font-bold text-gray-700 uppercase tracking-wider mb-1">
                            Ketentuan Layanan
                        </label>
                        <textarea name="service_terms" id="service_terms" rows="3" :disabled="listingType !== 'service'"
                            placeholder="Contoh: Pelanggan menyiapkan materi teks & logo sebelum pengerjaan dimulai..."
                            class="w-full text-sm border-gray-300 rounded-xl focus:ring-primary focus:border-primary shadow-sm">{{ old('service_terms') }}</textarea>
                    </div>
                </div>

                <!-- Status Aktif -->
                <div class="flex items-center gap-2 pt-2">
                    <input type="checkbox" name="is_active" id="is_active" value="1" {{ old('is_active', true) ? 'checked' : '' }}
                        class="h-4 w-4 text-primary focus:ring-primary border-gray-300 rounded">
                    <label for="is_active" class="text-xs font-semibold text-gray-700"
                        x-text="listingType === 'service' ? 'Aktifkan jasa langsung di katalog TokoKu' : 'Aktifkan produk langsung di katalog toko TokoKu'">
                        Aktifkan produk langsung di katalog toko TokoKu
                    </label>
                </div>
            </div>

            <!-- 2. Upload Multi Foto Produk / Portofolio (Maks 8) -->
            <div class="bg-white rounded-2xl border border-gray-100 p-6 shadow-sm space-y-4">
                <div class="flex items-center justify-between border-b border-gray-100 pb-3">
                    <div>
                        <h3 class="font-bold text-gray-900 text-sm" x-text="listingType === 'service' ? 'Foto atau Portofolio Jasa (Maksimal 8 Foto)' : 'Foto Produk (Maksimal 8 Foto)'">Foto Produk (Maksimal 8 Foto)</h3>
                        <p class="text-xs text-gray-400">Foto pertama yang diunggah akan otomatis menjadi gambar utama di katalog</p>
                    </div>
                    <span class="text-[11px] font-bold text-secondary bg-blue-50 px-2 py-0.5 rounded-full">
                        JPG, PNG, WEBP (Maks 2MB)
                    </span>
                </div>

                <div>
                    <input type="file" name="images[]" multiple accept="image/jpeg,image/png,image/webp"
                        class="block w-full text-xs text-gray-500 file:mr-4 file:py-2.5 file:px-4 file:rounded-xl file:border-0 file:text-xs file:font-semibold file:bg-primary/10 file:text-primary hover:file:bg-primary/20 cursor-pointer" />
                    <p class="mt-2 text-[11px] text-gray-400">Pilih hingga 8 file foto sekaligus. Pastikan foto jelas dan beresolusi baik.</p>
                </div>
            </div>

            <!-- 3. Variasi Produk (Hanya untuk Produk Fisik) -->
            <div x-show="listingType === 'physical'" x-cloak class="bg-white rounded-2xl border border-gray-100 p-6 shadow-sm space-y-4">
                <div class="flex items-center justify-between border-b border-gray-100 pb-3">
                    <div>
                        <h3 class="font-bold text-gray-900 text-sm">Variasi Produk (Opsional)</h3>
                        <p class="text-xs text-gray-400">Tambahkan opsi ukuran, warna, atau model beserta harga tambahan dan stoknya</p>
                    </div>
                    <button type="button" @click="addVariant()"
                        class="px-3 py-1.5 bg-secondary hover:bg-blue-700 text-white text-xs font-bold rounded-xl transition flex items-center gap-1 shadow-sm">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                        <span>+ Tambah Variasi</span>
                    </button>
                </div>

                <div x-show="variants.length === 0" class="p-6 bg-gray-50 rounded-xl text-center text-xs text-gray-400">
                    Belum ada variasi. Jika produk memiliki ukuran atau warna berbeda, klik tombol <span class="font-bold text-secondary">+ Tambah Variasi</span> di atas.
                </div>

                <div class="space-y-3">
                    <template x-for="(variant, index) in variants" :key="index">
                        <div class="grid grid-cols-1 sm:grid-cols-4 gap-3 p-3 bg-gray-50 rounded-xl border border-gray-200 items-end">
                            <div>
                                <label class="block text-[10px] font-bold text-gray-600 uppercase mb-1">Tipe (Nama)</label>
                                <input type="text" :name="`variants[${index}][name]`" x-model="variant.name" placeholder="Misal: Warna / Ukuran"
                                    :required="listingType === 'physical'" :disabled="listingType !== 'physical'"
                                    class="w-full text-xs border-gray-300 rounded-lg focus:ring-primary focus:border-primary" />
                            </div>
                            <div>
                                <label class="block text-[10px] font-bold text-gray-600 uppercase mb-1">Pilihan (Nilai)</label>
                                <input type="text" :name="`variants[${index}][value]`" x-model="variant.value" placeholder="Misal: Hitam / XL"
                                    :required="listingType === 'physical'" :disabled="listingType !== 'physical'"
                                    class="w-full text-xs border-gray-300 rounded-lg focus:ring-primary focus:border-primary" />
                            </div>
                            <div>
                                <label class="block text-[10px] font-bold text-gray-600 uppercase mb-1">Harga Tambahan (Rp)</label>
                                <input type="number" :name="`variants[${index}][additional_price]`" x-model="variant.additional_price" min="0" placeholder="0"
                                    :disabled="listingType !== 'physical'"
                                    class="w-full text-xs border-gray-300 rounded-lg focus:ring-primary focus:border-primary" />
                            </div>
                            <div class="flex items-center gap-2">
                                <div class="flex-1">
                                    <label class="block text-[10px] font-bold text-gray-600 uppercase mb-1">Stok Variasi</label>
                                    <input type="number" :name="`variants[${index}][stock]`" x-model="variant.stock" min="0" placeholder="Stok"
                                        :disabled="listingType !== 'physical'"
                                        class="w-full text-xs border-gray-300 rounded-lg focus:ring-primary focus:border-primary" />
                                </div>
                                <button type="button" @click="removeVariant(index)" class="p-2 text-red-500 hover:bg-red-50 rounded-lg mt-5" title="Hapus Baris">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                </button>
                            </div>
                        </div>
                    </template>
                </div>
            </div>

            <!-- Submit Buttons -->
            <div class="flex items-center justify-end gap-3 pt-4">
                <a href="{{ route('seller.products.index') }}" class="min-h-[44px] px-5 py-2.5 rounded-xl border border-stone-300 text-stone-700 hover:bg-stone-50 text-xs font-bold transition flex items-center">
                    Batal
                </a>
                <button type="submit" :disabled="submitting" class="min-h-[44px] px-6 py-2.5 rounded-xl bg-primary hover:bg-primary-hover text-white text-xs font-bold shadow-md transition flex items-center justify-center gap-2 disabled:opacity-50">
                    <template x-if="submitting">
                        <span class="flex items-center gap-1.5">
                            <svg class="w-4 h-4 animate-spin text-white" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8z"></path></svg>
                            <span>Menyimpan...</span>
                        </span>
                    </template>
                    <template x-if="!submitting">
                        <span class="flex items-center gap-1.5">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                            <span x-text="listingType === 'service' ? 'Simpan Jasa' : 'Simpan Produk'">Simpan Produk</span>
                        </span>
                    </template>
                </button>
            </div>
        </form>
    </div>
</x-seller-layout>
