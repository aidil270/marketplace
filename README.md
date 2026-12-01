# TokoKu — Platform E-Commerce Marketplace Indonesia

TokoKu adalah platform e-commerce marketplace multi-toko (seperti Shopee) berbasis Laravel 12, Tailwind CSS, Alpine.js, dan MySQL yang dirancang khusus untuk memenuhi standar mata kuliah E-Bisnis. TokoKu mendukung multi-role (Admin, Penjual, Pembeli), checkout multi-toko, gateway pembayaran DOKU, sistem komisi dinamis, verifikasi toko, notifikasi internal, sistem komplain & sengketa, serta fitur live chat privat antar pengguna.

---

## 1. Identitas Visual
- **Warna Utama**: Hijau TokoKu (`#16A34A` / `emerald-600`)
- **Warna Sekunder**: Biru TokoKu (`#2563EB` / `blue-600`)

---

## 2. Fitur Utama Berdasarkan Role

### A. Fitur Pembeli (Customer)
- **Katalog & Pencarian**: Filter kategori, pencarian kata kunci, pengurutan harga/terbaru, variasi produk.
- **Keranjang & Wishlist**: Manajemen kuantitas produk, multi-varian, penyimpanan produk favorit.
- **Multi-Store Checkout**: Membeli produk dari beberapa toko sekaligus dalam satu invoice pembayaran.
- **Voucher Platform**: Potongan harga dengan kuota dan minimum belanja.
- **Pembayaran DOKU**: Integrasi payment gateway DOKU (Virtual Account, QRIS, Credit Card) dengan verifikasi otomatis.
- **Manajemen Pesanan & Alamat**: Pelacakan status pengiriman, nomor resi kurir, alamat utama dan sekunder.
- **Ulasan Produk**: Penilaian bintang dan ulasan foto setelah pesanan selesai.
- **Komplain & Sengketa**: Pengajuan komplain (maks 7 hari setelah pesanan selesai) dengan upload bukti foto privat.
- **Live Chat Toko**: Percakapan teks dan foto dengan penjual, badge unread, serta kartu konteks produk dan pesanan.
- **Notifikasi Internal**: Notifikasi status pesanan, pembayaran, komplain, dan promosi.

### B. Fitur Penjual (Merchant / Seller Center)
- **Pendaftaran & Verifikasi Toko**: Alur registrasi penjual dengan status verifikasi `pending` hingga disetujui admin.
- **Dashboard Metrik Penjualan**: Ringkasan omzet kotor, pendapatan bersih, pesanan baru, dan produk terlaris.
- **Manajemen Produk & Varian**: Tambah/edit produk, manajemen stok varian, upload galeri foto, status aktif/non-aktif.
- **Manajemen Pesanan**: Pemrosesan pesanan, input resi pengiriman kurir (JNE, SiCepat, J&T).
- **Laporan Penjualan & Ekspor**: Ringkasan pendapatan per periode (bersih setelah komisi platform) dan ekspor CSV.
- **Pusat Komplain**: Merespons keluhan pembeli dan menyepakati solusi penggantian atau pengembalian.
- **Pusat Chat Pelanggan**: Merespons calon pembeli dengan antarmuka dua panel desktop dan mobile drawer.

### C. Fitur Administrator
- **Dashboard Analitik**: Ringkasan GMV marketplace, total komisi terkumpul, toko aktif, dan transaksi harian.
- **Verifikasi Toko**: Meninjau permohonan toko baru, menyetujui (`approve`), atau menolak dengan alasan penolakan (`reject`).
- **Kelola Pengguna & Toko**: Toggle status aktif/suspend akun pengguna dan penangguhan toko bermasalah.
- **Pengaturan Komisi Platform**: Persentase komisi global (default 5%) dan override komisi khusus per toko.
- **Mediasi Sengketa & Komplain**: Mengambil keputusan sengketa yang dieskalasi (`replacement`, `return_item`, `refund_recommended`).
- **Privasi Pengguna**: Perlindungan kerahasiaan — admin tidak memiliki akses membaca obrolan chat pribadi pengguna.

---

## 3. Persyaratan Sistem
- **PHP**: Versi 8.2 atau lebih baru (ekstensi: `pdo_mysql`, `mbstring`, `openssl`, `tokenizer`, `xml`, `ctype`, `json`, `fileinfo`)
- **Node.js**: Versi 18 atau 20 LTS (dengan NPM)
- **Database**: MySQL 8.0+ atau MariaDB 10.4+
- **Composer**: Versi 2.x

---

## 4. Panduan Instalasi & Menjalankan Aplikasi

### Langkah 1: Kloning & Instalasi Dependency
```bash
# Masuk ke direktori project
cd web_e-bisnis

# Pasang dependency PHP
composer install

# Pasang dependency JavaScript/CSS
npm install
```

### Langkah 2: Konfigurasi Environment (.env)
Salin `.env.example` menjadi `.env` (atau gunakan file `.env` yang sudah terpasang):
```bash
cp .env.example .env
php artisan key:generate
```
Pastikan pengaturan database di `.env` sudah sesuai:
```ini
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=ecommerce_db
DB_USERNAME=root
DB_PASSWORD=
```
Konfigurasi database testing otomatis membaca `ecommerce_db_testing` saat menjalankan pengujian.

### Langkah 3: Menjalankan Migration Database
> [!IMPORTANT]
> Jangan menjalankan `migrate:fresh` pada database utama yang sudah memiliki data produk dan pesanan! Cukup jalankan migrasi incremental:
```bash
php artisan migrate
```

### Langkah 4: Build Aset Frontend
```bash
# Build untuk produksi
npm run build

# Atau jalankan dev server Vite untuk pengembangan
npm run dev
```

### Langkah 5: Menjalankan Server Aplikasi
```bash
php artisan serve
```
Aplikasi dapat diakses melalui browser di `http://127.0.0.1:8000`.

---

## 5. Menjalankan Rangkaian Pengujian (Automated Testing)
Seluruh pengujian unit dan fitur terisolasi pada database `ecommerce_db_testing`:
```bash
# Menjalankan seluruh test suite (196+ test)
php artisan test

# Menjalankan modul tertentu
php artisan test --filter=ChatTest
php artisan test --filter=ComplaintTest
php artisan test --filter=DokuPaymentTest
```

---

## 6. Akun Pengujian Development
Untuk demonstrasi dan pengujian sistem lokal (sesuai `UserSeeder`), tersedia akun bawaan berikut dengan password `password`:
- **Admin**: `admin@tokoku.com`
- **Penjual 1 (TechOfficial Store)**: `seller1@tokoku.com`
- **Penjual 2 (FashionBoutique ID)**: `seller2@tokoku.com`
- **Pembeli 1**: `buyer1@tokoku.com`
- **Pembeli 2**: `buyer2@tokoku.com`
- **Pembeli 3**: `buyer3@tokoku.com`

---

## 7. Catatan Keamanan & Batasan Sistem
- **Penyimpanan Privat**: Bukti komplain dan lampiran foto chat disimpan di disk `private` (`storage/app/private`) dan dilindungi oleh Gate Otorisasi.
- **Idempotensi Pesan**: Pengiriman chat dilengkapi token idempotensi unik pada database untuk mencegah duplikasi pesan saat jaringan lambat atau double submit.
- **Batas Komplain**: Pembeli hanya dapat mengajukan komplain maksimal 7 hari setelah pesanan diselesaikan secara sah (`completed_at`).
- **Payment Gateway DOKU**: Menggunakan mode sandbox dengan verifikasi signature HMAC-SHA256 pada webhook notifikasi.
