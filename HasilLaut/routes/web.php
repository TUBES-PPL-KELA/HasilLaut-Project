<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\WelcomeController;
use App\Http\Controllers\KatalogController;
use App\Http\Controllers\PencarianProdukController;
use App\Http\Controllers\PencarianIkanController;
use App\Http\Controllers\CartController;
use App\Http\Controllers\CheckoutController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\PembeliProfileController;
use App\Http\Controllers\ReviewController;
use App\Http\Controllers\BuyerOrderTrackingController;
use App\Http\Controllers\OrderRefundController;
use App\Http\Controllers\AdminDashboardController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\StockAdjustmentController;
use App\Http\Controllers\FlashSaleController;
use App\Http\Controllers\OrderPackingController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\OrderMonitoringController;
use App\Http\Controllers\AdminUserController;
use App\Http\Controllers\KurirTaskController;
use App\Http\Controllers\KurirDeliveryController;

/*
|--------------------------------------------------------------------------
| 1. HALAMAN PUBLIK & WEBHOOK EKSTERNAL
|--------------------------------------------------------------------------
| Dapat diakses oleh siapa saja (termasuk Pengunjung Tamu) tanpa perlu login.
*/

// Halaman Beranda (Landing Page)
Route::get('/', WelcomeController::class)->name('welcome');

Route::view('/offline', 'offline')->name('offline');
// Webhook Notifikasi Pembayaran Midtrans
// Dikecualikan dari verifikasi CSRF di bootstrap/app.php
Route::post('/midtrans/webhook', [CheckoutController::class, 'webhook'])->name('midtrans.webhook');

// Rute Langsung Akses Modul Ulasan & Penilaian (PBI-17 / FR-19)
Route::get('/ulasan', [ReviewController::class, 'landingReview'])->name('ulasan.index');
Route::get('/pembeli/ulasan', [ReviewController::class, 'landingReview'])->name('pembeli.ulasan.index');

// Katalog, Pencarian Ikan, Detail Produk & Ulasan Produk (Bisa diakses sebelum login)
Route::get('/pembeli/pencarian-ikan', [PencarianIkanController::class, 'index'])->name('pembeli.pencarian-ikan');
Route::prefix('pembeli')->name('pembeli.')->group(function () {
    Route::get('/katalog', [KatalogController::class, 'index'])->name('katalog');
    Route::get('/produk/{id}', [KatalogController::class, 'show'])->name('produk.detail');
    Route::get('/produk/{id}/ulasan', [ReviewController::class, 'index'])->name('produk.reviews');
});


/*
|--------------------------------------------------------------------------
| 2. AUTENTIKASI (LOGIN, REGISTER & LOGOUT)
|--------------------------------------------------------------------------
| Middleware 'guest' memastikan user yang sudah login tidak kembali ke form
| login/register. Register dikhususkan untuk role 'pembeli'.
*/

Route::middleware('guest')->group(function () {
    // Halaman & Proses Login (Satu pintu untuk Admin, Pembeli, dan Kurir)
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.process');

    // Halaman & Proses Registrasi (Khusus Pembeli)
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register'])->name('register.process');
});

// Proses Logout (Hanya untuk user yang sudah login)
Route::post('/logout', [AuthController::class, 'logout'])
    ->middleware('auth')
    ->name('logout');


/*
|--------------------------------------------------------------------------
| 3. AREA PEMBELI (WAJIB LOGIN & ROLE: PEMBELI)
|--------------------------------------------------------------------------
| Fitur keranjang belanja, transaksi checkout, profil, ulasan, dan
| pelacakan pesanan aktif pembeli.
*/
Route::middleware(['auth', 'role:pembeli'])->group(function () {
    // Pelacakan Status & Riwayat Pesanan Pembeli (PBI-16)
    Route::get('/pesanan-saya', [BuyerOrderTrackingController::class, 'index'])
        ->name('buyer.orders.index');
    Route::get('/pesanan-saya/{id_orders}', [BuyerOrderTrackingController::class, 'show'])
        ->name('buyer.orders.show');
    Route::post('/pesanan-saya/{id_orders}/refund', [OrderRefundController::class, 'requestRefund'])
        ->whereNumber('id_orders')
        ->name('buyer.orders.refund');

    // Redirect ke halaman Status Pesanan & Lacak Pengiriman (PBI-16)
    Route::get('/pesanan/status', function (\Illuminate\Http\Request $request) {
        $orderId = $request->query('order_id') ?? $request->query('id');

        $order = $orderId
            ? \App\Models\Order::where('users_id_users', \Illuminate\Support\Facades\Auth::id())->where('id_orders', $orderId)->first()
            : \App\Models\Order::where('users_id_users', \Illuminate\Support\Facades\Auth::id())->latest('id_orders')->first();

        if ($order) {
            return redirect()->route('buyer.orders.show', $order->id_orders);
        }

        return redirect()->route('buyer.orders.index');
    })->name('pembeli.pesanan.status');

    // Grup Route dengan prefix URL '/pembeli/...' dan prefix nama 'pembeli....'
    Route::prefix('pembeli')->name('pembeli.')->group(function () {
        // Halaman & Proses Checkout Pesanan
        Route::get('/checkout', [CheckoutController::class, 'index'])->name('checkout.index');
        Route::post('/checkout/process', [CheckoutController::class, 'store'])->name('checkout.store');

        // Pengaturan Profil & Alamat Pengiriman Pembeli
        Route::get('/profile/edit', [PembeliProfileController::class, 'edit'])->name('profile.edit');
        Route::put('/profile/update', [PembeliProfileController::class, 'update'])->name('profile.update');

        // Kirim Penilaian & Ulasan Produk (PBI-17 / FR-19)
        Route::post('/produk/{id}/ulasan', [ReviewController::class, 'store'])->name('produk.reviews.store');
    });

    // Manajemen Keranjang Belanja (Dipisah dari prefix agar nama route tetap ringkas)
    Route::get('/pembeli/keranjang', [CartController::class, 'index'])->name('pembeli.cart');
    Route::post('/keranjang/tambah', [CartController::class, 'store'])->name('cart.store');
    Route::match(['put', 'patch'], '/pembeli/cart/{id}', [CartController::class, 'update'])->name('cart.update');
    Route::match(['put', 'patch'], '/keranjang/update/{id}', [CartController::class, 'update']);
    Route::delete('/keranjang/hapus/{id}', [CartController::class, 'destroy'])->name('cart.destroy');
});


/*
|--------------------------------------------------------------------------
| 4. AREA KURIR (WAJIB LOGIN & ROLE: KURIR)
|--------------------------------------------------------------------------
| Tugas pengiriman aktif, detail tugas, akses WhatsApp pembeli (PBI-21),
| dan pembaruan status serah terima (PBI-20).
*/
Route::middleware(['auth', 'role:kurir'])->group(function () {
    // Tugas Pengiriman Aktif & Detail (PBI-19, PBI-20, PBI-21)
    Route::get('/kurir/tugas-pengiriman', [KurirDeliveryController::class, 'index'])->name('kurir.tugas');
    Route::get('/kurir/tugas-pengiriman/{order}', [KurirDeliveryController::class, 'show'])->whereNumber('order')->name('kurir.tugas.show');
    Route::post('/kurir/tugas-pengiriman/{order}/status', [KurirDeliveryController::class, 'updateStatus'])->whereNumber('order')->name('kurir.tugas.update-status');

    // Pemantauan Riwayat Penugasan Kurir (PBI-18)
    Route::get('/kurir/riwayat-tugas', [KurirTaskController::class, 'history'])->name('kurir.riwayat');
    Route::get('/kurir/riwayat-tugas/{shipmentId}', [KurirTaskController::class, 'historyDetail'])->whereNumber('shipmentId')->name('kurir.riwayat.detail');

    // API Tugas & Notifikasi Kurir
    Route::get('/api/tugas', [KurirTaskController::class, 'tasks'])->name('kurir.api.tasks');
    Route::get('/api/notifikasi', [KurirTaskController::class, 'notifications'])->name('kurir.api.notifications');
    Route::patch('/api/notifikasi/{id}/read', [KurirTaskController::class, 'markAsRead'])->name('kurir.api.notifications.read');
});


/*
|--------------------------------------------------------------------------
| 5. AREA ADMIN (WAJIB LOGIN & ROLE: ADMIN)
|--------------------------------------------------------------------------
*/
Route::middleware(['auth', 'role:admin'])->group(function () {

    // Dashboard Utama Admin (PBI-08: Dasbor Analitik & Performa Hub)
    Route::get('/admin/dashboard', [AdminDashboardController::class, 'index'])->name('admin.dashboard');
    Route::get('/admin/dashboard/export', [AdminDashboardController::class, 'export'])->name('admin.dashboard.export');

    // Modul PBI-01: Manajemen Produk & Stok Batch Gudang
    Route::get('/admin/product', [ProductController::class, 'index'])->name('admin.product.index');
    Route::get('/admin/product/create', [ProductController::class, 'create'])->name('admin.product.create');
    Route::post('/admin/product', [ProductController::class, 'store'])->name('admin.product.store');
    Route::post('/admin/product/{id}/batch', [ProductController::class, 'storeBatch'])->whereNumber('id')->name('admin.product.batch.store');
    Route::get('/admin/product/{id}/edit', [ProductController::class, 'edit'])->whereNumber('id')->name('admin.product.edit');
    Route::put('/admin/product/{id}', [ProductController::class, 'update'])->whereNumber('id')->name('admin.product.update');
    Route::delete('/admin/product/{id}', [ProductController::class, 'destroy'])->whereNumber('id')->name('admin.product.destroy');

    // Manajemen Kategori Produk (Mencakup index, create, store, edit, update, destroy)
    Route::resource('/admin/category', CategoryController::class)->names('admin.category');

    // Modul PBI-02: Penyesuaian Stok Defect / Rusak
    Route::prefix('admin/stok')->group(function () {
        Route::get('/penyesuaian', [StockAdjustmentController::class, 'index'])->name('admin.stok.penyesuaian');
        Route::get('/get-batches/{productId}', [StockAdjustmentController::class, 'getBatchesByProduct'])->name('admin.stok.get-batches');
        Route::post('/penyesuaian', [StockAdjustmentController::class, 'store'])->name('admin.stok.penyesuaian.store');
    });

    // Modul PBI-03: Flash Sale Otomatis Stok Lama
    Route::prefix('admin/flash-sale')->group(function () {
        Route::get('/', [FlashSaleController::class, 'index'])->name('admin.flash_sale.index');
        Route::post('/discount', [FlashSaleController::class, 'updateGlobalDiscount'])->name('admin.flash_sale.discount.store');
        Route::delete('/hentikan/{id}', [FlashSaleController::class, 'destroy'])->name('admin.flash_sale.destroy');
    });

    // Modul PBI-05: Manajemen Penyiapan & Pengemasan Pesanan
    Route::prefix('admin/pesanan-masuk')->name('admin.packing.')->group(function () {
        Route::get('/', [OrderPackingController::class, 'index'])->name('index');
        Route::get('/{id}/packing', [OrderPackingController::class, 'show'])->whereNumber('id')->name('show');
        Route::post('/{id}/packing', [OrderPackingController::class, 'markAsPacked'])->whereNumber('id')->name('update');
    });

    // Modul PBI-04 & PBI-06: Penugasan Kurir Berbasis Ketersediaan & Operasional Hub
    Route::get('/admin/penugasan-kurir', [OrderController::class, 'index'])->name('admin.orders.index');
    Route::match(['put', 'patch'], '/admin/penugasan-kurir/{id}/operasional', [OrderController::class, 'updateOperational'])
        ->whereNumber('id')
        ->name('admin.orders.update-operational');
    Route::post('/admin/penugasan-kurir/{id}/batal', [OrderController::class, 'cancelAssignment'])
        ->whereNumber('id')
        ->name('admin.orders.cancel-assignment');

    // Modul PBI-07: Pemantauan Operasional Pesanan & ACC Refund
    Route::prefix('admin/monitoring-pesanan')->name('admin.monitoring.')->group(function () {
        Route::get('/', [OrderMonitoringController::class, 'index'])->name('index');
        Route::get('/{id}', [OrderMonitoringController::class, 'show'])->whereNumber('id')->name('show');
        Route::post('/{id}/refund/acc', [OrderRefundController::class, 'approveRefund'])
            ->whereNumber('id')
            ->name('refund.approve');
        Route::post('/{id}/refund/tolak', [OrderRefundController::class, 'rejectRefund'])
            ->whereNumber('id')
            ->name('refund.reject');
    });

    // Modul Manajemen Pengguna (Admin, Kurir, Pembeli)
    Route::get('/admin/users', [AdminUserController::class, 'index'])->name('admin.users.index');
    Route::post('/admin/users', [AdminUserController::class, 'store'])->name('admin.users.store');
    Route::put('/admin/users/{id}', [AdminUserController::class, 'update'])->whereNumber('id')->name('admin.users.update');
    Route::delete('/admin/users/{id}', [AdminUserController::class, 'destroy'])->whereNumber('id')->name('admin.users.destroy');
});

