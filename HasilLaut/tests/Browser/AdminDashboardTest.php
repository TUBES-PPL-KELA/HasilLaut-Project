<?php

namespace Tests\Browser;

use App\Models\Discount;
use App\Models\FlashSaleItem;
use App\Models\InventoryBatch;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Models\Product;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

class AdminDashboardTest extends DuskTestCase
{
    

    /**
     * Durasi jeda slow-motion dalam milidetik (2500 = 2,5 detik)
     * agar perubahan halaman dan data terlihat jelas saat demo ke dosen.
     * Ubah ke 0 jika ingin menjalankan test dengan kecepatan normal.
     */
    private int $demoDelay = 2500;

    /**
     * Helper jeda slow-motion untuk demo / rekaman layar
     */
    private function slowMo(Browser $browser, ?int $ms = null): void
    {
        $delay = $ms ?? $this->demoDelay;
        if ($delay > 0) {
            $browser->pause($delay);
        }
    }

    /**
 * Mengosongkan tabel uji SEBELUM test dimulai,
 * sehingga setelah test selesai datanya tetap ada untuk dilihat di database.
 */
private function resetDatabase(): void
{
    Schema::disableForeignKeyConstraints();

    $tables = [
        'payments',
        'order_items',
        'orders',
        'flash_sale_item',
        'discount',
        'inventory_batches',
        'product',
        'categories',
        'users',
    ];

    foreach ($tables as $table) {
        if (Schema::hasTable($table)) {
            DB::table($table)->truncate();
        }
    }

    Schema::enableForeignKeyConstraints();
}

    /**
     * Helper smooth scroll agar perpindahan area widget terlihat halus
     */
    private function smoothScrollTo(Browser $browser, int $y, ?int $ms = null): void
    {
        $browser->script("window.scrollTo({ top: {$y}, behavior: 'smooth' });");
        $this->slowMo($browser, $ms ?? $this->demoDelay);
    }

    /**
     * Helper membuat akun Admin
     */
    private function createAdmin(): User
    {
        return User::create([
            'name' => 'Admin Penguji',
            'username' => 'admin_dusk',
            'password' => 'password123',
            'role' => 'admin',
        ]);
    }

    /**
     * Helper membuat akun Pembeli
     */
    private function createPembeli(string $username = 'pembeli_dusk', string $name = 'Budi Santoso'): User
    {
        return User::create([
            'name' => $name,
            'username' => $username,
            'password' => 'password123',
            'role' => 'pembeli',
        ]);
    }

    /**
     * Helper membuat produk
     */
    private function createProduct(string $name, float $price, int $categoryId, bool $isTopTren = true): Product
    {
        return Product::create([
            'name' => $name,
            'description' => 'Hasil laut segar tangkapan nelayan Pangandaran.',
            'price' => $price,
            'image' => 'products/sample.jpg',
            'max_storage_days' => 5,
            'categories_id_categories' => $categoryId,
            'hub_name' => 'Hub Pangandaran',
            'is_top_tren' => $isTopTren,
        ]);
    }

    /**
     * Helper membuat pesanan + item + pembayaran
     */
    private function createOrderWithPayment(
        User $pembeli,
        Product $product,
        string $orderNumber,
        float $qty,
        float $shippingCost,
        string $orderStatus,
        string $paymentStatus,
        string $paymentMethod,
        Carbon $timestamp
    ): Order {
        $subtotal = $product->price * $qty;
        $total = $subtotal + $shippingCost;

        $order = Order::forceCreate([
            'order_number' => $orderNumber,
            'is_pangandaran_area' => 1,
            'subtotal_amount' => $subtotal,
            'shipping_cost' => $shippingCost,
            'total_amount' => $total,
            'users_id_users' => $pembeli->id_users,
            'status_pesanan' => $orderStatus,
            'created_at' => $timestamp,
            'updated_at' => $timestamp,
        ]);

        OrderItem::create([
            'orders_id_orders' => $order->id_orders,
            'product_id_product' => $product->id_product,
            'quantity' => $qty,
            'price' => $product->price,
        ]);

        Payment::forceCreate([
            'orders_id_orders' => $order->id_orders,
            'payment_gateway_inv_id' => 'INV-' . $orderNumber,
            'payment_method' => $paymentMethod,
            'amount' => $total,
            'status' => $paymentStatus,
            'created_at' => $timestamp,
            'updated_at' => $timestamp,
        ]);

        return $order;
    }

    /**
     * Mengisi seluruh data dashboard secara lengkap & realistis
     * agar tampilan UI dan file ekspor PDF/Excel terisi penuh.
     */
    private function seedRichDashboardData(): User
    {
        $this->resetDatabase();
        $admin = $this->createAdmin();

        $siti = $this->createPembeli('siti_dusk', 'Siti Rahmawati');
        $budi = $this->createPembeli('budi_dusk', 'Budi Santoso');
        $rina = $this->createPembeli('rina_dusk', 'Rina Marlina');

        // 1. Kategori Produk
        $catIkan = DB::table('categories')->insertGetId([
            'name' => 'Ikan Segar',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $catUdang = DB::table('categories')->insertGetId([
            'name' => 'Udang & Lobster',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $catCumi = DB::table('categories')->insertGetId([
            'name' => 'Cumi & Kerang',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $catKepiting = DB::table('categories')->insertGetId([
            'name' => 'Kepiting & Rajungan',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        // 2. Katalog Produk (7 produk)
        $udangVaname   = $this->createProduct('Udang Vaname Laut Segar', 100000, $catUdang, true);
        $kakapMerah    = $this->createProduct('Ikan Kakap Merah Segar', 85000, $catIkan, true);
        $cumiSegar     = $this->createProduct('Cumi Cumi Segar', 65000, $catCumi, true);
        $kepitingBakau = $this->createProduct('Kepiting Bakau Super', 120000, $catKepiting, true);
        $tunaKuning    = $this->createProduct('Ikan Tuna Sirip Kuning', 75000, $catIkan, false);
        $kerapuMacan   = $this->createProduct('Ikan Kerapu Macan', 95000, $catIkan, false);
        $tongkolSegar  = $this->createProduct('Ikan Tongkol Segar', 45000, $catIkan, false);

        // 3. Batch Stok Gudang (5 stok aman > 15 kg, 2 stok krisis <= 15 kg)
        $batchUdang = InventoryBatch::create([
            'received_date' => now()->subDays(2)->toDateString(),
            'stock' => 45.00,
            'is_flash_sale_excluded' => false,
            'purchase_price' => 70000,
            'users_id_users' => $admin->id_users,
            'product_id_product' => $udangVaname->id_product,
        ]);

        $batchKakap = InventoryBatch::create([
            'received_date' => now()->subDays(2)->toDateString(),
            'stock' => 40.00,
            'is_flash_sale_excluded' => false,
            'purchase_price' => 60000,
            'users_id_users' => $admin->id_users,
            'product_id_product' => $kakapMerah->id_product,
        ]);

        InventoryBatch::create([
            'received_date' => now()->subDays(1)->toDateString(),
            'stock' => 55.00,
            'is_flash_sale_excluded' => false,
            'purchase_price' => 50000,
            'users_id_users' => $admin->id_users,
            'product_id_product' => $tunaKuning->id_product,
        ]);

        InventoryBatch::create([
            'received_date' => now()->subDays(1)->toDateString(),
            'stock' => 50.00,
            'is_flash_sale_excluded' => false,
            'purchase_price' => 65000,
            'users_id_users' => $admin->id_users,
            'product_id_product' => $kerapuMacan->id_product,
        ]);

        InventoryBatch::create([
            'received_date' => now()->subDays(1)->toDateString(),
            'stock' => 60.00,
            'is_flash_sale_excluded' => false,
            'purchase_price' => 30000,
            'users_id_users' => $admin->id_users,
            'product_id_product' => $tongkolSegar->id_product,
        ]);

        // Stok Krisis (<= 15 kg)
        InventoryBatch::create([
            'received_date' => now()->toDateString(),
            'stock' => 6.00,
            'is_flash_sale_excluded' => false,
            'purchase_price' => 90000,
            'users_id_users' => $admin->id_users,
            'product_id_product' => $kepitingBakau->id_product,
        ]);

        InventoryBatch::create([
            'received_date' => now()->toDateString(),
            'stock' => 11.00,
            'is_flash_sale_excluded' => false,
            'purchase_price' => 45000,
            'users_id_users' => $admin->id_users,
            'product_id_product' => $cumiSegar->id_product,
        ]);

        // 4. Flash Sale Aktif (2 produk default)
        $disc25 = Discount::create(['percent' => 25]);
        $disc20 = Discount::create(['percent' => 20]);

        FlashSaleItem::create([
            'flash_sale_price' => 75000,
            'stock' => 12,
            'inventory_batches_id_inventory_batches' => $batchUdang->id_inventory_batches,
            'discount_id_discount' => $disc25->id_discount,
        ]);

        FlashSaleItem::create([
            'flash_sale_price' => 68000,
            'stock' => 10,
            'inventory_batches_id_inventory_batches' => $batchKakap->id_inventory_batches,
            'discount_id_discount' => $disc20->id_discount,
        ]);

        // 5. Transaksi Lunas Bulan Lalu (Rp 195.000) -> untuk pembanding pertumbuhan bulanan
        $lastMonth = Carbon::now()->subMonthNoOverflow();
        $this->createOrderWithPayment(
            $budi,
            $tongkolSegar,
            'HSL-2026-PREV01',
            4.00,
            15000,
            'Selesai',
            'paid',
            'QRIS',
            $lastMonth
        );

        // 6. Transaksi Lunas Bulan Berjalan & 7 Hari Terakhir (Total: Rp 8.100.000 | 5 Selesai | 89 kg)
        // Rank 1: Udang Vaname (28 kg = Rp 2.820.000)
        $this->createOrderWithPayment($siti, $udangVaname, 'HSL-2026-001', 28.00, 20000, 'Selesai', 'paid', 'Virtual Account', now()->subDays(3));
        // Rank 2: Ikan Kakap Merah (22 kg = Rp 1.885.000)
        $this->createOrderWithPayment($budi, $kakapMerah, 'HSL-2026-002', 22.00, 15000, 'Selesai', 'paid', 'QRIS', now()->subDays(2));
        // Rank 3: Cumi Cumi Segar (17 kg = Rp 1.120.000)
        $this->createOrderWithPayment($rina, $cumiSegar, 'HSL-2026-003', 17.00, 15000, 'Selesai', 'paid', 'QRIS', now()->subDays(1));
        // Rank 4 (Hari Ini): Kepiting Bakau (12 kg = Rp 1.455.000)
        $this->createOrderWithPayment($siti, $kepitingBakau, 'HSL-2026-004', 12.00, 15000, 'Selesai', 'paid', 'Virtual Account', now());
        // Rank 5 (Hari Ini): Ikan Tuna Sirip Kuning (8 kg = Rp 615.000)
        $this->createOrderWithPayment($budi, $tunaKuning, 'HSL-2026-005', 8.00, 15000, 'Dikirim', 'paid', 'QRIS', now());
        // Rank 6 (Di luar Top 5): Ikan Kerapu Macan (2 kg = Rp 205.000)
        $this->createOrderWithPayment($rina, $kerapuMacan, 'HSL-2026-006', 2.00, 15000, 'Selesai', 'paid', 'E-Wallet', now()->subDays(4));

        // 7. Pesanan Masuk Terbaru (Menunggu Pembayaran)
        $this->createOrderWithPayment($siti, $kakapMerah, 'ORD-HSL-901', 2.00, 15000, 'Menunggu Pembayaran', 'pending', 'QRIS', now());
        $this->createOrderWithPayment($budi, $udangVaname, 'ORD-HSL-902', 3.00, 15000, 'Menunggu Pembayaran', 'pending', 'Virtual Account', now()->subMinutes(15));
        $this->createOrderWithPayment($rina, $kepitingBakau, 'ORD-HSL-903', 1.50, 15000, 'Menunggu Pembayaran', 'pending', 'QRIS', now()->subMinutes(30));

        return $admin;
    }

    /**
     * Helper bersihkan cookie sesi & login via UI halaman /login
     */
    private function loginViaBrowser(Browser $browser, string $username, string $password = 'password123'): void
    {
        $browser->driver->manage()->deleteAllCookies();

        $browser->visit('/login')
            ->waitFor('#loginForm');

        $this->slowMo($browser, 1000);
        $browser->type('#username', $username);
        $this->slowMo($browser, 800);
        $browser->type('#password', $password);
        $this->slowMo($browser, 1000);
        $browser->click('#loginSubmitBtn');
    }

    /**
     * TC-DASH-001: [Normal] Memuat ringkasan performa penjualan
     */
    public function test_tc_dash_001_memuat_ringkasan_kpi(): void
    {
        $admin = $this->seedRichDashboardData();

        $this->browse(function (Browser $browser) use ($admin) {
            $this->loginViaBrowser($browser, $admin->username);

            $browser->waitForLocation('/admin/dashboard')
                ->assertPathIs('/admin/dashboard')
                ->assertSee('2.070.000')      // Pendapatan Hari Ini
                ->assertSee('8.100.000')      // Pendapatan Bulan Ini
                ->assertSee('8.295.000')      // Akumulasi Tahunan
                ->assertSee('dari bulan lalu') // Persentase kenaikan/penurunan bulanan
                ->assertSee('5 Pesanan')      // Total Pesanan Selesai bulan ini
                ->assertSee('89 kg');         // Total Ikan Terjual bulan ini

            $this->slowMo($browser, 4000);
        });
    }

    /**
     * TC-DASH-002: [Normal] Grafik tren penjualan 7 hari terakhir, bulanan, & kategori
     */
    public function test_tc_dash_002_grafik_tren_penjualan_dan_toggle_bulanan(): void
    {
        $admin = $this->seedRichDashboardData();

        $this->browse(function (Browser $browser) use ($admin) {
            $this->loginViaBrowser($browser, $admin->username);

            $browser->waitForLocation('/admin/dashboard');
            $this->smoothScrollTo($browser, 350, 3000);

            $browser->assertSee('7 Hari Terakhir')
                ->assertSee('Bulanan')
                ->assertSee('Ikan Segar')
                ->assertSee('Udang & Lobster')
                ->assertSee('%');

            $this->slowMo($browser, 2500);
            $browser->press('Bulanan');
            $this->slowMo($browser, 3500);

            $browser->assertSee('Jan')
                ->assertSee('Des')
                ->assertPathIs('/admin/dashboard');

            $this->slowMo($browser, 2500);
        });
    }

    /**
     * TC-DASH-003: [Normal] Widget Flash Sale Aktif (maksimal 3 data) & navigasi Kelola ->
     */
    public function test_tc_dash_003_widget_flash_sale_aktif(): void
    {
        $admin = $this->seedRichDashboardData();

        // Tambah 2 item flash sale lagi agar total menjadi 4 (membuktikan batas maksimal 3 terbaru)
        $tuna = Product::where('name', 'Ikan Tuna Sirip Kuning')->first();
        $tongkol = Product::where('name', 'Ikan Tongkol Segar')->first();
        $disc15 = Discount::create(['percent' => 15]);
        $disc10 = Discount::create(['percent' => 10]);

        $batchTuna = InventoryBatch::where('product_id_product', $tuna->id_product)->first();
        $batchTongkol = InventoryBatch::where('product_id_product', $tongkol->id_product)->first();

        FlashSaleItem::create([
            'flash_sale_price' => 63750,
            'stock' => 8,
            'inventory_batches_id_inventory_batches' => $batchTuna->id_inventory_batches,
            'discount_id_discount' => $disc15->id_discount,
        ]);

        FlashSaleItem::create([
            'flash_sale_price' => 40500,
            'stock' => 10,
            'inventory_batches_id_inventory_batches' => $batchTongkol->id_inventory_batches,
            'discount_id_discount' => $disc10->id_discount,
        ]);

        $this->browse(function (Browser $browser) use ($admin) {
            $this->loginViaBrowser($browser, $admin->username);

            $browser->waitForLocation('/admin/dashboard');
            $this->smoothScrollTo($browser, 750, 3500);

            $browser->assertSee('Flash Sale Aktif')
                ->assertSee('Ikan Tongkol Segar')
                ->assertSee('Ikan Tuna Sirip Kuning')
                ->assertSee('Ikan Kakap Merah Segar')
                ->assertPresent('img');

            $this->slowMo($browser, 3000);
            $browser->clickLink('Kelola →')
                ->waitForLocation('/admin/flash-sale')
                ->assertPathIs('/admin/flash-sale');

            $this->slowMo($browser, 3000);
        });
    }

    /**
     * TC-DASH-004: [Normal] Top 5 Produk Paling Laris bulan berjalan
     */
    public function test_tc_dash_004_top_5_produk_paling_laris(): void
    {
        $admin = $this->seedRichDashboardData();

        $this->browse(function (Browser $browser) use ($admin) {
            $this->loginViaBrowser($browser, $admin->username);

            $browser->waitForLocation('/admin/dashboard');
            $this->smoothScrollTo($browser, 750, 3500);

            $browser->assertSee('Udang Vaname Laut Segar')
                ->assertSee('28')
                ->assertSee('Ikan Tuna Sirip Kuning')
                ->assertDontSee('Ikan Kerapu Macan'); // Peringkat 6 tersaring keluar

            $this->slowMo($browser, 3500);
        });
    }

    /**
     * TC-DASH-005: [Normal] Peringatan Stok Krisis (<= 15 kg) & navigasi Tambah Stok ->
     */
    public function test_tc_dash_005_peringatan_stok_krisis(): void
    {
        $admin = $this->seedRichDashboardData();

        $this->browse(function (Browser $browser) use ($admin) {
            $this->loginViaBrowser($browser, $admin->username);

            $browser->waitForLocation('/admin/dashboard');
            $this->smoothScrollTo($browser, 1100, 3500);

            $browser->assertSee('Kepiting Bakau Super')
                ->assertSee('Sisa 6 kg')
                ->assertSee('Cumi Cumi Segar')
                ->assertSee('Sisa 11 kg')
                ->assertDontSee('Ikan Tongkol Segar'); // Stok aman 60 kg tidak muncul

            $this->slowMo($browser, 3000);
            $browser->clickLink('Tambah Stok →')
                ->waitForLocation('/admin/product')
                ->assertPathIs('/admin/product');

            $this->slowMo($browser, 3000);
        });
    }

    /**
     * TC-DASH-006: [Normal] Tabel Pesanan Masuk Terbaru (Menunggu Pembayaran)
     */
    public function test_tc_dash_006_tabel_pesanan_masuk_terbaru(): void
    {
        $admin = $this->seedRichDashboardData();

        $this->browse(function (Browser $browser) use ($admin) {
            $this->loginViaBrowser($browser, $admin->username);

            $browser->waitForLocation('/admin/dashboard');
            $this->smoothScrollTo($browser, 1500, 3500);

            $browser->assertSee('ORD-HSL-901')
                ->assertSee('Siti Rahmawati')
                ->assertSee('Ikan Kakap Merah Segar')
                ->assertSee('185.000')
                ->assertSee('QRIS')
                ->assertSee('Menunggu Pembayaran');

            $this->slowMo($browser, 3000);
            $browser->clickLink('Lihat Semua Pesanan →')
                ->waitForLocation('/admin/pesanan-masuk')
                ->assertPathIs('/admin/pesanan-masuk');

            $this->slowMo($browser, 3000);
        });
    }

    /**
     * TC-DASH-007: [Normal] Ekspor Laporan (PDF dengan data lengkap)
     */
    public function test_tc_dash_007_ekspor_laporan_pdf(): void
    {
        $admin = $this->seedRichDashboardData();

        $this->browse(function (Browser $browser) use ($admin) {
            $this->loginViaBrowser($browser, $admin->username);

            $browser->waitForLocation('/admin/dashboard');
            $this->slowMo($browser, 2000);

            $browser->press('Ekspor Laporan');
            $this->slowMo($browser, 3000);

            $browser->assertSee('Unduh Laporan')
                ->press('Unduh Laporan');
            $this->slowMo($browser, 3500);

            $browser->assertPathIs('/admin/dashboard');
        });
    }

    /**
     * TC-DASH-008: [Normal] Ekspor Laporan (Excel dengan data lengkap)
     */
    public function test_tc_dash_008_ekspor_laporan_excel(): void
    {
        $admin = $this->seedRichDashboardData();

        $this->browse(function (Browser $browser) use ($admin) {
            $this->loginViaBrowser($browser, $admin->username);

            $browser->waitForLocation('/admin/dashboard');
            $this->slowMo($browser, 2000);

            $browser->press('Ekspor Laporan');
            $this->slowMo($browser, 2500);

            $browser->clickAtXPath("//label[.//input[@name='format' and @value='excel']]");
            $this->slowMo($browser, 2500);

            $browser->press('Unduh Laporan');
            $this->slowMo($browser, 3500);

            $browser->assertPathIs('/admin/dashboard');
        });
    }

    /**
     * TC-DASH-009: [Boundary] Penanganan Data Kosong (Empty State)
     */
    public function test_tc_dash_009_penanganan_data_kosong_empty_state(): void
    {
        $this->resetDatabase();

        $admin = $this->createAdmin();

        $this->browse(function (Browser $browser) use ($admin) {
            $this->loginViaBrowser($browser, $admin->username);

            $browser->waitForLocation('/admin/dashboard');
            $this->slowMo($browser, 3000);

            $browser->assertSee('Rp 0')
                ->assertSee('0 Pesanan')
                ->assertSee('0 kg');

            $this->smoothScrollTo($browser, 900, 3500);

            $browser->assertSee('Belum ada data penjualan produk lunas bulan ini.')
                ->assertSee('Tidak ada pesanan baru yang sedang menunggu pembayaran saat ini.');

            $this->slowMo($browser, 3500);
        });
    }

    /**
     * TC-DASH-010: [Security] Keamanan & Hak Akses (Guest & Role Pembeli)
     */
    public function test_tc_dash_010_keamanan_dan_hak_akses(): void
    {
        $this->resetDatabase();

        $pembeli = $this->createPembeli('pembeli_security', 'Pembeli Biasa');

        $this->browse(function (Browser $browser) use ($pembeli) {
            $browser->driver->manage()->deleteAllCookies();

            // 1. Guest (belum login) mencoba mengakses /admin/dashboard -> diarahkan ke /login
            $browser->visit('/admin/dashboard')
                ->waitForLocation('/login')
                ->assertPathIs('/login');
            $this->slowMo($browser, 2500);

            // 2. Login sebagai Pembeli
            $this->loginViaBrowser($browser, $pembeli->username);
            $browser->waitUntilMissing('#loginForm');
            $this->slowMo($browser, 2500);

            // 3. Pembeli mencoba akses paksa /admin/dashboard -> ditolak (HTTP 403)
            $browser->visit('/admin/dashboard');
            $this->slowMo($browser, 3500);

            $currentPath = parse_url($browser->driver->getCurrentURL(), PHP_URL_PATH);
            $isBlocked = ($currentPath !== '/admin/dashboard')
                || str_contains($browser->driver->getPageSource(), '403');

            $this->assertTrue($isBlocked, 'Akun pembeli seharusnya diblokir dari halaman /admin/dashboard.');
        });
    }
}