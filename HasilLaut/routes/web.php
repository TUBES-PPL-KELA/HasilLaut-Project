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
Route::middleware(['auth', 'role:kurir'])->prefix('kurir')->name('kurir.')->group(function () {
    Route::get('/tugas', [KurirDeliveryController::class, 'index'])->name('tugas');
    Route::get('/tugas/{id}', [KurirDeliveryController::class, 'show'])->name('tugas.show');
    Route::post('/tugas/{id}/status', [KurirDeliveryController::class, 'updateStatus'])->name('tugas.update-status');
});


/*
|--------------------------------------------------------------------------
| 5. AREA ADMIN (WAJIB LOGIN & ROLE: ADMIN)
|--------------------------------------------------------------------------
*/
Route::middleware(['auth', 'role:admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/dashboard', [AdminDashboardController::class, 'index'])->name('dashboard');
});