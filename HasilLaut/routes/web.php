<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\KatalogController;
use App\Http\Controllers\CartController;
use App\Http\Controllers\StockAdjustmentController;
use App\Http\Controllers\CheckoutController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\PembeliProfileController;
use App\Http\Controllers\WelcomeController;
use App\Http\Controllers\PencarianProdukController;
use App\Http\Controllers\PencarianIkanController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\FlashSaleController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\AdminUserController;
use App\Http\Controllers\KurirTaskController;
use App\Http\Controllers\BuyerOrderTrackingController;
use App\Http\Controllers\KurirDeliveryController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\ReviewController;

// Route Modul PBI-01: Manajemen Produk & Stok Gudang
Route::get('/admin/product', [ProductController::class, 'index'])->name('admin.product.index');
Route::get('/admin/product/create', [ProductController::class, 'create'])->name('admin.product.create');
Route::post('/admin/product', [ProductController::class, 'store'])->name('admin.product.store');
Route::post('/admin/product/{id}/batch', [ProductController::class, 'storeBatch'])->whereNumber('id')->name('admin.product.batch.store');
Route::get('/admin/product/{id}/edit', [ProductController::class, 'edit'])->whereNumber('id')->name('admin.product.edit');
Route::put('/admin/product/{id}', [ProductController::class, 'update'])->whereNumber('id')->name('admin.product.update');
Route::delete('/admin/product/{id}', [ProductController::class, 'destroy'])->whereNumber('id')->name('admin.product.destroy');

// Route Kategori (mencakup admin.category.index, create, store, edit, update, destroy)
Route::resource('/admin/category', CategoryController::class)->names('admin.category');

Route::get('/pembeli/pencarian-ikan', [PencarianIkanController::class, 'index'])
    ->name('pembeli.pencarian-ikan');

// Rute Keranjang Belanja (Dikeluarkan dari prefix pembeli agar namanya pas: cart, cart.store, dll)
Route::get('/pembeli/keranjang', [CartController::class, 'index'])->name('pembeli.cart');
Route::post('/keranjang/tambah', [CartController::class, 'store'])->name('cart.store');
Route::put('/keranjang/update/{id}', [CartController::class, 'update'])->name('cart.update');
Route::delete('/keranjang/hapus/{id}', [CartController::class, 'destroy'])->name('cart.destroy');
Route::get('/', WelcomeController::class)->name('welcome');

// Rute Langsung Akses Modul Ulasan & Penilaian (PBI-17 / FR-19)
Route::get('/ulasan', [ReviewController::class, 'landingReview'])->name('ulasan.index');
Route::get('/pembeli/ulasan', [ReviewController::class, 'landingReview'])->name('pembeli.ulasan.index');

// Pastikan dibungkus middleware auth jika memerlukan login pembeli
Route::prefix('pembeli')->name('pembeli.')->group(function () {
    Route::get('/katalog', [KatalogController::class, 'index'])->name('katalog');
    Route::get('/checkout', [CheckoutController::class, 'index'])->name('checkout.index');
    Route::post('/checkout/process', [CheckoutController::class, 'store'])->name('checkout.store');
    Route::get('/profile/edit', [PembeliProfileController::class, 'edit'])->name('profile.edit');
    Route::put('/profile/update', [PembeliProfileController::class, 'update'])->name('profile.update');
    Route::get('/produk/{id}', [KatalogController::class, 'show'])->name('produk.detail');

    // Route Modul PBI-17: Penilaian & Ulasan Produk (FR-19)
    Route::get('/produk/{id}/ulasan', [ReviewController::class, 'index'])->name('produk.reviews');
    Route::post('/produk/{id}/ulasan', [ReviewController::class, 'store'])->name('produk.reviews.store');
});

// Autentikasi (Login, Register, Logout)
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.process');
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register'])->name('register.process');
});
Route::post('/logout', [AuthController::class, 'logout'])
    ->middleware('auth')
    ->name('logout');

// Route Modul PBI-02: Penyesuaian Stok Defect / Rusak
Route::prefix('admin/stok')->group(function () {
    Route::get('/penyesuaian', [StockAdjustmentController::class, 'index'])->name('admin.stok.penyesuaian');
    Route::get('/get-batches/{productId}', [StockAdjustmentController::class, 'getBatchesByProduct'])->name('admin.stok.get-batches');
    Route::post('/penyesuaian', [StockAdjustmentController::class, 'store'])->name('admin.stok.penyesuaian.store');
});

// Route Modul PBI-03: Flash Sale Otomatis Stok Lama
Route::prefix('admin/flash-sale')->group(function () {
    Route::get('/', [FlashSaleController::class, 'index'])->name('admin.flash_sale.index');
    Route::post('/discount', [FlashSaleController::class, 'updateGlobalDiscount'])->name('admin.flash_sale.discount.store');
    Route::delete('/hentikan/{id}', [FlashSaleController::class, 'destroy'])->name('admin.flash_sale.destroy');
});

// Route Halaman Status Pesanan setelah selesai bayar di Midtrans (Mockup No. 6)
Route::get('/pesanan/status', [CheckoutController::class, 'status'])->name('pembeli.pesanan.status');

// Route Webhook Midtrans (PBI-15 & PBI-02 FIFO)
Route::post('/midtrans/webhook', [CheckoutController::class, 'webhook'])->name('midtrans.webhook');

use App\Http\Controllers\OrderPackingController;

// Route Modul PBI-05: Manajemen Penyiapan & Pengemasan Pesanan
Route::prefix('admin/pesanan-masuk')->name('admin.packing.')->group(function () {
    Route::get('/', [OrderPackingController::class, 'index'])->name('index');
    Route::get('/{id}/packing', [OrderPackingController::class, 'show'])->whereNumber('id')->name('show');
    Route::post('/{id}/packing', [OrderPackingController::class, 'markAsPacked'])->whereNumber('id')->name('update');
});

use App\Http\Controllers\OrderMonitoringController;


/*
|--------------------------------------------------------------------------
| 3. AREA PEMBELI (WAJIB LOGIN & ROLE: PEMBELI)
|--------------------------------------------------------------------------
| Fitur transaksi checkout, profil, keranjang, dan pelacakan pesanan.
*/

Route::middleware(['auth', 'role:pembeli'])->group(function () {

    // Grup Route dengan prefix URL '/pembeli/...' dan prefix nama 'pembeli....'
    Route::prefix('pembeli')->name('pembeli.')->group(function () {
        // Halaman & Proses Checkout Pesanan
        Route::get('/checkout', [CheckoutController::class, 'index'])->name('checkout.index');
        Route::post('/checkout/process', [CheckoutController::class, 'store'])->name('checkout.store');

        // Pengaturan Profil & Alamat Pengiriman Pembeli
        Route::get('/profile/edit', [PembeliProfileController::class, 'edit'])->name('profile.edit');
        Route::put('/profile/update', [PembeliProfileController::class, 'update'])->name('profile.update');
    });

    // Manajemen Keranjang Belanja (Dipisah dari prefix agar nama route tetap ringkas)
    Route::get('/pembeli/keranjang', [CartController::class, 'index'])->name('pembeli.cart');
    Route::post('/keranjang/tambah', [CartController::class, 'store'])->name('cart.store');
    Route::match(['put', 'patch'], '/pembeli/cart/{id}', [CartController::class, 'update'])->name('cart.update');
    Route::delete('/keranjang/hapus/{id}', [CartController::class, 'destroy'])->name('cart.destroy');

    // Halaman Status Pesanan setelah pembayaran Midtrans / COD
    Route::get('/pesanan/status', [CheckoutController::class, 'status'])->name('pembeli.pesanan.status');
});


/*
|--------------------------------------------------------------------------
| 4. AREA ADMIN (WAJIB LOGIN & ROLE: ADMIN)
|--------------------------------------------------------------------------
| Mengelola produk, stok gudang, kategori, flash sale, dan pesanan masuk.
*/

Route::middleware(['auth', 'role:admin'])->group(function () {

    // Dashboard Utama Admin (Dialihkan sementara ke Pesanan Masuk sampai PBI-08 siap)
    Route::get('/admin/dashboard', function () {
        return redirect()->route('admin.orders.index');
    })->name('admin.dashboard');

    // Modul PBI-01: Manajemen Produk & Stok Batch Gudang
    Route::get('/admin/product', [ProductController::class, 'index'])->name('admin.product.index');
    Route::get('/admin/product/create', [ProductController::class, 'create'])->name('admin.product.create');
    Route::post('/admin/product', [ProductController::class, 'store'])->name('admin.product.store');
    Route::post('/admin/product/{id}/batch', [ProductController::class, 'storeBatch'])->whereNumber('id')->name('admin.product.batch.store');
    Route::get('/admin/product/{id}/edit', [ProductController::class, 'edit'])->whereNumber('id')->name('admin.product.edit');
    Route::put('/admin/product/{id}', [ProductController::class, 'update'])->whereNumber('id')->name('admin.product.update');
    Route::delete('/admin/product/{id}', [ProductController::class, 'destroy'])->whereNumber('id')->name('admin.product.destroy');

    // Manajemen Kategori Produk (Sudah mencakup index, create, store, edit, update, destroy)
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

    // Modul PBI-04: Manajemen Pesanan Masuk & Operasional Hub
    Route::get('/admin/pesanan-masuk', [OrderController::class, 'index'])->name('admin.orders.index');
    Route::match(['put', 'patch'], '/admin/pesanan-masuk/{id}/operasional', [OrderController::class, 'updateOperational'])
        ->whereNumber('id')
        ->name('admin.orders.update-operational');

    // Modul Manajemen Pengguna (Admin, Kurir, Pembeli)
    Route::get('/admin/users', [AdminUserController::class, 'index'])->name('admin.users.index');
    Route::post('/admin/users', [AdminUserController::class, 'store'])->name('admin.users.store');
    Route::put('/admin/users/{id}', [AdminUserController::class, 'update'])->whereNumber('id')->name('admin.users.update');
    Route::delete('/admin/users/{id}', [AdminUserController::class, 'destroy'])->whereNumber('id')->name('admin.users.destroy');
});


/*
|--------------------------------------------------------------------------
| 5. AREA KURIR (WAJIB LOGIN & ROLE: KURIR)
|--------------------------------------------------------------------------
*/

Route::middleware(['auth', 'role:kurir'])->group(function () {
    Route::get('/kurir/tugas-pengiriman', function () {
        return view('kurir.tugas');
    })->name('kurir.tugas');

    // Modul PBI-19: Detail Tujuan & Peta Navigasi Kurir
    Route::get('/kurir/tugas-pengiriman/{order}', [KurirDeliveryController::class, 'show'])
        ->whereNumber('order')
        ->name('kurir.tugas.show');
    Route::post('/kurir/tugas-pengiriman/{order}/status', [KurirDeliveryController::class, 'updateStatus'])
        ->whereNumber('order') 
        ->name('kurir.tugas.update-status');

    // API Tugas & Notifikasi Kurir
    Route::get('/api/tugas', [KurirTaskController::class, 'tasks'])->name('kurir.api.tasks');
    Route::get('/api/notifikasi', [KurirTaskController::class, 'notifications'])->name('kurir.api.notifications');
    Route::patch('/api/notifikasi/{id}/read', [KurirTaskController::class, 'markAsRead'])->name('kurir.api.notifications.read');
});

Route::middleware(['auth'])->prefix('pesanan-saya')->name('buyer.orders.')->group(function () {
    Route::get('/', [BuyerOrderTrackingController::class, 'index'])->name('index');
    Route::get('/{id_orders}', [BuyerOrderTrackingController::class, 'show'])->name('show');
    Route::get('/{id_orders}/live-location', [BuyerOrderTrackingController::class, 'getLiveLocation'])->name('live');
});
// Route Modul PBI-07: Pemantauan Operasional Pesanan
Route::prefix('admin/monitoring-pesanan')->name('admin.monitoring.')->group(function () {
    Route::get('/', [OrderMonitoringController::class, 'index'])->name('index');
    Route::get('/{id}', [OrderMonitoringController::class, 'show'])->whereNumber('id')->name('show');
});

Route::get('/login', function () {
    foreach (['auth.login', 'pembeli.login', 'login'] as $view) {
        if (view()->exists($view)) {
            return view($view);
        }
    }

    return redirect()->route('welcome');
})->name('login');

Route::post('/logout', function (\Illuminate\Http\Request $request) {
    \Illuminate\Support\Facades\Auth::logout();
    $request->session()->invalidate();
    $request->session()->regenerateToken();
    return redirect('/');
})->name('logout');