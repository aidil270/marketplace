<?php

use App\Http\Controllers\AddressController;
use App\Http\Controllers\Admin\AdminCategoryController;
use App\Http\Controllers\Admin\AdminCommissionController;
use App\Http\Controllers\Admin\AdminComplaintController;
use App\Http\Controllers\Admin\AdminDashboardController;
use App\Http\Controllers\Admin\AdminOrderController;
use App\Http\Controllers\Admin\AdminPlatformReviewController;
use App\Http\Controllers\Admin\AdminStoreController;
use App\Http\Controllers\Admin\AdminUserController;
use App\Http\Controllers\CartController;
use App\Http\Controllers\ChatController;
use App\Http\Controllers\CheckoutController;
use App\Http\Controllers\ComplaintController;
use App\Http\Controllers\ComplaintEvidenceController;
use App\Http\Controllers\DokuWebhookController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\PaymentGroupController;
use App\Http\Controllers\PlatformReviewController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\PublicStorageController;
use App\Http\Controllers\ReviewController;
use App\Http\Controllers\Seller\SellerChatController;
use App\Http\Controllers\Seller\SellerComplaintController;
use App\Http\Controllers\Seller\SellerDashboardController;
use App\Http\Controllers\Seller\SellerOrderController;
use App\Http\Controllers\Seller\SellerProductController;
use App\Http\Controllers\Seller\SellerRegisterController;
use App\Http\Controllers\Seller\SellerReportController;
use App\Http\Controllers\Seller\SellerStoreController;
use App\Http\Controllers\StoreController;
use App\Http\Controllers\WishlistController;
use Illuminate\Support\Facades\Route;

// Katalog & Produk Pembeli (Publik)
Route::get('/media/{path}', PublicStorageController::class)
    ->where('path', '.*')
    ->name('public.media');

Route::get('/', [HomeController::class, 'index'])->name('home');
Route::get('/produk', [ProductController::class, 'index'])->name('products.index');
Route::get('/kategori/{slug}', [ProductController::class, 'category'])->name('products.category');
Route::get('/produk/{slug}', [ProductController::class, 'show'])->name('products.show');
Route::get('/toko/{slug}', [StoreController::class, 'show'])->name('stores.show');

// Gateway Pembayaran DOKU (Publik & Webhook)
Route::post('/api/doku/notification', [DokuWebhookController::class, 'handle'])->name('doku.notification');
Route::get('/pembayaran/kembali', [PaymentGroupController::class, 'callback'])->name('payment-groups.callback');

Route::get('/dashboard', function () {
    return view('dashboard');
})->middleware(['auth', 'verified'])->name('dashboard');

// Fitur Pembeli (Harus Login)
Route::middleware('auth')->group(function () {
    // 1. Keranjang Belanja
    Route::get('/keranjang', [CartController::class, 'index'])->name('cart.index');
    Route::post('/keranjang', [CartController::class, 'store'])->name('cart.store');
    Route::patch('/keranjang/{cartItem}', [CartController::class, 'update'])->name('cart.update');
    Route::delete('/keranjang/{cartItem}', [CartController::class, 'destroy'])->name('cart.destroy');
    Route::post('/keranjang/{cartItem}/toggle-select', [CartController::class, 'toggleSelect'])->name('cart.toggle-select');
    Route::post('/keranjang/select-all', [CartController::class, 'selectAll'])->name('cart.select-all');

    // 2. Checkout & Pembayaran
    Route::get('/checkout', [CheckoutController::class, 'index'])->name('checkout.index');
    Route::post('/checkout', [CheckoutController::class, 'process'])->name('checkout.process');
    Route::post('/checkout/voucher', [CheckoutController::class, 'applyVoucher'])->name('checkout.voucher');
    Route::delete('/checkout/voucher', [CheckoutController::class, 'removeVoucher'])->name('checkout.remove-voucher');

    // 3. Riwayat & Detail Pesanan
    Route::get('/pesanan', [OrderController::class, 'index'])->name('orders.index');
    Route::get('/pesanan/{order}', [OrderController::class, 'show'])->name('orders.show');
    Route::post('/pesanan/{order}/batal', [OrderController::class, 'cancel'])->name('orders.cancel');
    Route::post('/pesanan/{order}/selesai', [OrderController::class, 'complete'])->name('orders.complete');

    // 4. Wishlist & Favorit
    Route::get('/wishlist', [WishlistController::class, 'index'])->name('wishlist.index');
    Route::post('/wishlist/toggle', [WishlistController::class, 'toggle'])->name('wishlist.toggle');
    Route::delete('/wishlist/{product}', [WishlistController::class, 'destroy'])->name('wishlist.destroy');

    // 5. Alamat Pengiriman (CRUD Lengkap)
    Route::resource('alamat', AddressController::class)->parameters(['alamat' => 'address'])->names('addresses');
    Route::patch('/alamat/{address}/set-primary', [AddressController::class, 'setPrimary'])->name('addresses.set-primary');

    // 6. Ulasan Produk Pesanan Selesai
    Route::get('/pesanan/{order}/ulasan/{orderItem}', [ReviewController::class, 'create'])->name('reviews.create');
    Route::post('/pesanan/{order}/ulasan/{orderItem}', [ReviewController::class, 'store'])->name('reviews.store');
    Route::post('/pesanan/{order}/ulasan-pengalaman', [PlatformReviewController::class, 'store'])->name('platform-reviews.store');
    Route::get('/ulasan/{review}/edit', [ReviewController::class, 'edit'])->name('reviews.edit');
    Route::put('/ulasan/{review}', [ReviewController::class, 'update'])->name('reviews.update');

    // 7. Grup Pembayaran DOKU Multi-Order
    Route::get('/pembayaran/{paymentGroup}', [PaymentGroupController::class, 'show'])->name('payment-groups.show');
    Route::post('/pembayaran/{paymentGroup}/bayar', [PaymentGroupController::class, 'pay'])->name('payment-groups.pay');
    Route::post('/pembayaran/{paymentGroup}/cek-status', [PaymentGroupController::class, 'check'])->name('payment-groups.check');

    // Profil Pengguna
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    // Notifikasi Dalam Aplikasi
    Route::get('/notifikasi', [NotificationController::class, 'index'])->name('notifications.index');
    Route::post('/notifikasi/{id}/read', [NotificationController::class, 'read'])->name('notifications.read');
    Route::post('/notifikasi/mark-all-read', [NotificationController::class, 'markAllRead'])->name('notifications.mark-all-read');

    // Komplain Pembeli
    Route::get('/komplain', [ComplaintController::class, 'index'])->name('complaints.index');
    Route::get('/pesanan/{order}/komplain', [ComplaintController::class, 'create'])->name('complaints.create');
    Route::post('/pesanan/{order}/komplain', [ComplaintController::class, 'store'])->name('complaints.store');
    Route::get('/komplain/{complaint}', [ComplaintController::class, 'show'])->name('complaints.show');
    Route::post('/komplain/{complaint}/batal', [ComplaintController::class, 'cancel'])->name('complaints.cancel');
    Route::post('/komplain/{complaint}/terima-solusi', [ComplaintController::class, 'acceptSolution'])->name('complaints.accept-solution');
    Route::post('/komplain/{complaint}/eskalasi', [ComplaintController::class, 'escalate'])->name('complaints.escalate');

    // Berkas Bukti Komplain Privat
    Route::get('/komplain/bukti/{evidence}', [ComplaintEvidenceController::class, 'show'])->name('complaints.evidence');

    // Fitur Chat Pembeli
    Route::get('/chat', [ChatController::class, 'index'])->name('chat.index');
    Route::post('/chat/mulai', [ChatController::class, 'start'])->name('chat.start');
    Route::post('/chat/{conversation}/messages', [ChatController::class, 'sendMessage'])->name('chat.send');
    Route::get('/chat/{conversation}/messages', [ChatController::class, 'messages'])->name('chat.messages');
    Route::post('/chat/{conversation}/read', [ChatController::class, 'markAsRead'])->name('chat.read');
    Route::get('/chat/lampiran/{message}', [ChatController::class, 'attachment'])->name('chat.attachment');

    // Pendaftaran Penjual (Bagi User Login yang Belum Punya Toko)
    Route::get('/penjual/daftar', [SellerRegisterController::class, 'create'])->name('seller.register');
    Route::post('/penjual/daftar', [SellerRegisterController::class, 'store'])->name('seller.register.store');
});

// Area Khusus Penjual (Hanya Seller Aktif dengan Toko)
Route::middleware(['auth', 'seller'])->prefix('penjual')->name('seller.')->group(function () {
    // 1. Dashboard Penjual
    Route::get('/', [SellerDashboardController::class, 'index'])->name('dashboard');

    // 2. Pengaturan Profil Toko & Akun Penjual
    Route::get('/toko', [SellerStoreController::class, 'edit'])->name('store.edit');
    Route::put('/toko', [SellerStoreController::class, 'update'])->name('store.update');
    Route::put('/toko/pengantaran', [SellerStoreController::class, 'updateDelivery'])->name('store.delivery.update');
    Route::patch('/toko/ajukan-ulang', [SellerStoreController::class, 'reapply'])->name('store.reapply');
    Route::get('/akun/password', [ProfileController::class, 'sellerPassword'])->name('account.password');

    // 3. Manajemen Produk Toko
    Route::get('/produk', [SellerProductController::class, 'index'])->name('products.index');
    Route::get('/produk/tambah', [SellerProductController::class, 'create'])->name('products.create');
    Route::post('/produk', [SellerProductController::class, 'store'])->name('products.store');
    Route::get('/produk/{product}/edit', [SellerProductController::class, 'edit'])->name('products.edit');
    Route::put('/produk/{product}', [SellerProductController::class, 'update'])->name('products.update');
    Route::delete('/produk/{product}', [SellerProductController::class, 'destroy'])->name('products.destroy');
    Route::patch('/produk/{product}/toggle-status', [SellerProductController::class, 'toggleStatus'])->name('products.toggle-status');
    Route::delete('/produk/{product}/foto/{image}', [SellerProductController::class, 'deleteImage'])->name('products.images.destroy');
    Route::patch('/produk/{product}/foto/{image}/primary', [SellerProductController::class, 'setPrimaryImage'])->name('products.images.primary');

    // 4. Manajemen Pesanan Toko
    Route::get('/pesanan', [SellerOrderController::class, 'index'])->name('orders.index');
    Route::post('/pesanan/{order_number}/kirim', [SellerOrderController::class, 'ship'])->where('order_number', '[A-Za-z0-9\/_-]+')->name('orders.ship');
    Route::post('/pesanan/{order_number}/mulai-antar', [SellerOrderController::class, 'startDelivery'])->where('order_number', '[A-Za-z0-9\/_-]+')->name('orders.start-delivery');
    Route::post('/pesanan/{order_number}/sudah-diantar', [SellerOrderController::class, 'markDelivered'])->where('order_number', '[A-Za-z0-9\/_-]+')->name('orders.mark-delivered');
    Route::post('/pesanan/{order_number}/mulai-jasa', [SellerOrderController::class, 'startService'])->where('order_number', '[A-Za-z0-9\/_-]+')->name('orders.start-service');
    Route::post('/pesanan/{order_number}/selesai-jasa', [SellerOrderController::class, 'completeService'])->where('order_number', '[A-Za-z0-9\/_-]+')->name('orders.complete-service');
    Route::post('/pesanan/{order_number}/hubungi-pembeli', [SellerOrderController::class, 'contactBuyer'])->where('order_number', '[A-Za-z0-9\/_-]+')->name('orders.contact-buyer');
    Route::get('/pesanan/{order_number}', [SellerOrderController::class, 'show'])->where('order_number', '[A-Za-z0-9\/_-]+')->name('orders.show');

    // 5. Laporan Penjualan Toko
    Route::get('/laporan', [SellerReportController::class, 'index'])->name('reports.index');
    Route::get('/laporan/export-csv', [SellerReportController::class, 'exportCsv'])->name('reports.export-csv');

    // 6. Manajemen Komplain Toko
    Route::get('/komplain', [SellerComplaintController::class, 'index'])->name('complaints.index');
    Route::get('/komplain/{complaint}', [SellerComplaintController::class, 'show'])->name('complaints.show');
    Route::post('/komplain/{complaint}/tanggapi', [SellerComplaintController::class, 'respond'])->name('complaints.respond');

    // 7. Chat Pelanggan Toko
    Route::get('/chat', [SellerChatController::class, 'index'])->name('chat.index');
    Route::post('/chat/{conversation}/messages', [SellerChatController::class, 'sendMessage'])->name('chat.send');
    Route::get('/chat/{conversation}/messages', [SellerChatController::class, 'messages'])->name('chat.messages');
    Route::post('/chat/{conversation}/read', [SellerChatController::class, 'markAsRead'])->name('chat.read');
    Route::get('/chat/lampiran/{message}', [SellerChatController::class, 'attachment'])->name('chat.attachment');
});

// Area Khusus Administrator
Route::middleware(['auth', 'admin'])->prefix('admin')->name('admin.')->group(function () {
    // 1. Dashboard & Akun Admin
    Route::get('/', [AdminDashboardController::class, 'index'])->name('dashboard');
    Route::get('/akun/password', [ProfileController::class, 'adminPassword'])->name('account.password');

    // 2. Kelola Pengguna
    Route::get('/pengguna', [AdminUserController::class, 'index'])->name('users.index');
    Route::get('/pengguna/tambah', [AdminUserController::class, 'create'])->name('users.create');
    Route::post('/pengguna', [AdminUserController::class, 'store'])->name('users.store');
    Route::get('/pengguna/{user}', [AdminUserController::class, 'show'])->name('users.show');
    Route::patch('/pengguna/{user}/toggle-status', [AdminUserController::class, 'toggleStatus'])->name('users.toggle-status');
    Route::delete('/pengguna/{user}', [AdminUserController::class, 'destroy'])->name('users.destroy');
    Route::delete('/pengguna/{user}/permanen', [AdminUserController::class, 'forceDestroy'])->name('users.force-destroy');
    Route::patch('/pengguna/{user}/pulihkan', [AdminUserController::class, 'restore'])->name('users.restore');

    // 3. Kelola Toko
    Route::get('/toko', [AdminStoreController::class, 'index'])->name('stores.index');
    Route::get('/toko/{store}', [AdminStoreController::class, 'show'])->name('stores.show');
    Route::patch('/toko/{store}/toggle-status', [AdminStoreController::class, 'toggleStatus'])->name('stores.toggle-status');
    Route::patch('/toko/{store}/approve', [AdminStoreController::class, 'approve'])->name('stores.approve');
    Route::patch('/toko/{store}/reject', [AdminStoreController::class, 'reject'])->name('stores.reject');
    Route::patch('/toko/{store}/commission', [AdminStoreController::class, 'updateCommission'])->name('stores.update-commission');
    Route::delete('/toko/{store}', [AdminStoreController::class, 'destroy'])->name('stores.destroy');
    Route::delete('/toko/{store}/permanen', [AdminStoreController::class, 'forceDestroy'])->name('stores.force-destroy');
    Route::patch('/toko/{store}/pulihkan', [AdminStoreController::class, 'restore'])->name('stores.restore');

    // Pengaturan Akun Admin
    Route::get('/akun/password', [ProfileController::class, 'adminPassword'])->name('account.password');

    // 4. Komisi Platform
    Route::get('/komisi', [AdminCommissionController::class, 'index'])->name('commissions.index');
    Route::put('/komisi/global', [AdminCommissionController::class, 'updateGlobalSetting'])->name('commissions.update-global');
    Route::get('/pesanan/{order}', [AdminOrderController::class, 'show'])->name('orders.show');

    // 5. Mediasi Komplain & Sengketa
    Route::get('/komplain', [AdminComplaintController::class, 'index'])->name('complaints.index');
    Route::get('/komplain/{complaint}', [AdminComplaintController::class, 'show'])->name('complaints.show');
    Route::post('/komplain/{complaint}/selesaikan', [AdminComplaintController::class, 'resolve'])->name('complaints.resolve');
    Route::post('/komplain/{complaint}/tolak', [AdminComplaintController::class, 'reject'])->name('complaints.reject');

    // 6. Ulasan Pengalaman Berbelanja Marketplace (Read-Only)
    Route::get('/ulasan-pengalaman', [AdminPlatformReviewController::class, 'index'])->name('platform-reviews.index');
    Route::get('/ulasan-pengalaman/{platformReview}', [AdminPlatformReviewController::class, 'show'])->name('platform-reviews.show');

    // 7. Kelola Kategori Produk & Jasa
    Route::get('/kategori', [AdminCategoryController::class, 'index'])->name('categories.index');
    Route::post('/kategori', [AdminCategoryController::class, 'store'])->name('categories.store');
    Route::put('/kategori/{category}', [AdminCategoryController::class, 'update'])->name('categories.update');
    Route::patch('/kategori/{category}/toggle-status', [AdminCategoryController::class, 'toggleStatus'])->name('categories.toggle-status');
    Route::delete('/kategori/{category}', [AdminCategoryController::class, 'destroy'])->name('categories.destroy');
});

require __DIR__.'/auth.php';
