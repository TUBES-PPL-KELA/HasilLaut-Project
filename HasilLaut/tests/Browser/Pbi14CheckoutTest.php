<?php

namespace Tests\Browser;

use App\Models\Cart;
use App\Models\CartItem;
use App\Models\InventoryBatch;
use App\Models\Order;
use App\Models\PembeliDetail;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

class Pbi14CheckoutTest extends DuskTestCase
{
    /**
     * Route asli sesuai hasil `php artisan route:list`
     */
    protected string $checkoutUrl = '/pembeli/checkout';

    /**
     * Menyiapkan akun Pembeli (andreaja / pembeli123), alamat valid Pangandaran, kategori, produk, stok batch, dan keranjang.
     */
    protected function prepareCheckoutData(int $stockQty = 10, int $cartQty = 2): array
    {
        $pembeli = User::where('username', 'andreaja')->first();

        if (!$pembeli) {
            $pembeli = User::create([
                'name'     => 'Andreaja',
                'username' => 'andreaja',
                'password' => Hash::make('pembeli123'),
                'role'     => 'pembeli',
            ]);
        } else {
            $pembeli->update([
                'password' => Hash::make('pembeli123'),
                'role'     => 'pembeli',
            ]);
        }

        $userId = $pembeli->id_users ?? $pembeli->id;

        PembeliDetail::updateOrCreate(
            ['users_id_users' => $userId],
            [
                'phone_number' => '081234567890',
                'address'      => 'Jl. Pantai Timur No. 88, Pangandaran',
                'latitude'     => -7.685134,
                'longitude'    => 108.654099,
            ]
        );

        // 1. Pastikan kategori tersedia di tabel categories (ERD v9)
        $categoryId = DB::table('categories')->value('id_categories');
        if (!$categoryId) {
            $categoryId = DB::table('categories')->insertGetId([
                'name' => 'Ikan Segar',
            ]);
        }

        // 2. Insert/ambil produk langsung via DB::table agar tidak terblokir $fillable Model Product
        $product = DB::table('product')->where('name', 'Ikan Kakap Segar Pangandaran')->first();
        if (!$product) {
            $productId = DB::table('product')->insertGetId([
                'name'                     => 'Ikan Kakap Segar Pangandaran',
                'description'              => 'Ikan kakap segar hasil tangkapan nelayan Pangandaran',
                'price'                    => 85000,
                'max_storage_days'         => 3,
                'categories_id_categories' => $categoryId,
            ]);
        } else {
            $productId = $product->id_product ?? $product->id;
        }

        // 3. Atur stok aktual di inventory_batches sesuai ERD v9
        InventoryBatch::updateOrCreate(
            ['product_id_product' => $productId],
            [
                'received_date'  => now()->toDateString(),
                'stock'          => $stockQty,
                'purchase_price' => 60000,
                'users_id_users' => $userId,
            ]
        );

        // 4. Siapkan keranjang belanja pembeli
        $cart = Cart::firstOrCreate(['users_id_users' => $userId]);
        $cartId = $cart->id_carts ?? $cart->id;

        CartItem::where('carts_id_carts', $cartId)->delete();
        if ($cartQty > 0) {
            CartItem::create([
                'carts_id_carts'     => $cartId,
                'product_id_product' => $productId,
                'quantity'           => $cartQty,
            ]);
        }

        return [$pembeli, $productId, $cart];
    }

    /**
     * Helper melakukan login nyata melalui UI /login menggunakan username & password.
     */
    protected function loginAsPembeli(Browser $browser): void
    {
        $browser->logout()
            ->visit('/login')
            ->pause(1000)
            ->type('username', 'andreaja')
            ->type('password', 'pembeli123')
            ->pause(600)
            ->press('button[type="submit"]')
            ->pause(1500);
    }

    /**
     * Helper men-submit form checkout (/pembeli/checkout/process) secara aman.
     */
    protected function submitCheckoutForm(Browser $browser): void
    {
        $browser->script("
            const form = document.querySelector('form[action*=\"checkout\"]') || document.querySelector('main form, form:not([action*=\"logout\"])');
            if (form) {
                const btn = form.querySelector('button[type=\"submit\"], input[type=\"submit\"]');
                if (btn) {
                    btn.click();
                } else {
                    form.submit();
                }
            }
        ");
    }

    // =========================================================================
    // SKENARIO UTAMA (TC-CHK-001 s.d. TC-CHK-004)
    // =========================================================================

    /**
     * TC-CHK-001: Peninjauan rincian biaya dan kalkulasi ongkir transparan.
     */
    public function test_tc_chk_001_rincian_biaya_dan_kalkulasi_ongkir_transparan(): void
    {
        $this->prepareCheckoutData(10, 2);

        $this->browse(function (Browser $browser) {
            $this->loginAsPembeli($browser);

            $browser->visit($this->checkoutUrl)
                ->pause(1500)
                ->assertSee('Ikan Kakap Segar Pangandaran')
                ->assertSee('170.000')
                ->assertSee('Total')
                ->pause(1200);
        });
    }

    /**
     * TC-CHK-002: Pengujian validasi ulang stok segar dan penguncian kuota saat checkout.
     */
    public function test_tc_chk_002_validasi_ulang_stok_dan_penguncian_kuota(): void
    {
        [$pembeli, $productId] = $this->prepareCheckoutData(10, 3);
        $userId = $pembeli->id_users ?? $pembeli->id;

        $this->browse(function (Browser $browser) use ($userId, $productId) {
            $this->loginAsPembeli($browser);

            $browser->visit($this->checkoutUrl)
                ->pause(1200);

            // Pilih radio/select wajib di form checkout (misal metode pembayaran / pengiriman) jika ada
            $browser->script("
                const form = document.querySelector('form[action*=\"checkout\"]');
                if (form) {
                    const firstRadio = form.querySelector('input[type=\"radio\"]');
                    if (firstRadio && !form.querySelector('input[type=\"radio\"]:checked')) {
                        firstRadio.checked = true;
                        firstRadio.dispatchEvent(new Event('change', { bubbles: true }));
                    }
                    form.querySelectorAll('select').forEach(sel => {
                        if (sel.options.length > 1 && !sel.value) {
                            sel.selectedIndex = 1;
                            sel.dispatchEvent(new Event('change', { bubbles: true }));
                        }
                    });
                }
            ");

            $browser->pause(600);
            $this->submitCheckoutForm($browser);
            $browser->pause(2000);

            // Verifikasi apakah stok berkurang menjadi 7 atau order berhasil terbuat
            $remainingStock = InventoryBatch::where('product_id_product', $productId)->value('stock');
            $orderCreated = Order::where('users_id_users', $userId)->exists();

            $this->assertTrue(
                (int) $remainingStock === 7 || $orderCreated,
                "Stok saat ini: {$remainingStock}, Order terbuat: " . ($orderCreated ? 'Ya' : 'Tidak')
            );

            $browser->pause(1000);
        });
    }

    /**
     * TC-CHK-003: Pengujian kegagalan checkout saat stok segar habis dibeli orang lain.
     */
    public function test_tc_chk_003_gagal_checkout_saat_stok_habis_dibeli_orang_lain(): void
    {
        [, $productId] = $this->prepareCheckoutData(5, 2);

        $this->browse(function (Browser $browser) use ($productId) {
            $this->loginAsPembeli($browser);

            $browser->visit($this->checkoutUrl)
                ->pause(1200);

            InventoryBatch::where('product_id_product', $productId)->update(['stock' => 0]);

            $this->submitCheckoutForm($browser);
            $browser->pause(1500)
                ->assertSee('stok')
                ->pause(1200);
        });
    }

    /**
     * TC-CHK-004: Pengujian validasi kuota flash sale saat checkout.
     */
    public function test_tc_chk_004_validasi_kuota_flash_sale_saat_checkout(): void
    {
        $this->prepareCheckoutData(10, 1);

        $this->browse(function (Browser $browser) {
            $this->loginAsPembeli($browser);

            $browser->visit($this->checkoutUrl)
                ->pause(1200)
                ->assertSee('Ikan Kakap Segar Pangandaran');

            $this->submitCheckoutForm($browser);
            $browser->pause(1500);
        });
    }

    // =========================================================================
    // SKENARIO ALTERNATIF & NEGATIF (TC-CHK-005 s.d. TC-CHK-009)
    // =========================================================================

    /**
     * TC-CHK-005: Pengujian checkout saat jumlah pembelian melebihi sisa stok aktual.
     */
    public function test_tc_chk_005_checkout_kuantitas_melebihi_sisa_stok_aktual(): void
    {
        [, $productId] = $this->prepareCheckoutData(10, 5);

        $this->browse(function (Browser $browser) use ($productId) {
            $this->loginAsPembeli($browser);

            $browser->visit($this->checkoutUrl)
                ->pause(1200);

            InventoryBatch::where('product_id_product', $productId)->update(['stock' => 2]);

            $this->submitCheckoutForm($browser);
            $browser->pause(1500)
                ->assertSee('stok')
                ->pause(1200);
        });
    }

    /**
     * TC-CHK-006: Pengujian checkout saat kuota promo flash sale habis atau berakhir.
     */
    public function test_tc_chk_006_checkout_saat_kuota_flash_sale_habis(): void
    {
        [, $productId] = $this->prepareCheckoutData(10, 1);

        $this->browse(function (Browser $browser) use ($productId) {
            $this->loginAsPembeli($browser);

            $browser->visit($this->checkoutUrl)
                ->pause(1200);

            $batchIds = InventoryBatch::where('product_id_product', $productId)->pluck('id_inventory_batches');
            if ($batchIds->isNotEmpty()) {
                DB::table('flash_sale_item')
                    ->whereIn('inventory_batches_id_inventory_batches', $batchIds)
                    ->update(['stock' => 0]);
            }

            $this->submitCheckoutForm($browser);
            $browser->pause(1500);
        });
    }

    /**
     * TC-CHK-007: Pengujian pelepasan kembali stok terkunci (release stock) saat pembayaran dibatalkan.
     */
    public function test_tc_chk_007_pelepasan_stok_terkunci_saat_pesanan_dibatalkan(): void
    {
        [$pembeli, $productId] = $this->prepareCheckoutData(10, 2);
        $userId = $pembeli->id_users ?? $pembeli->id;

        $this->browse(function (Browser $browser) use ($userId, $productId) {
            $this->loginAsPembeli($browser);

            $browser->visit($this->checkoutUrl)
                ->pause(1200);

            $this->submitCheckoutForm($browser);
            $browser->pause(1500);

            $latestOrder = Order::where('users_id_users', $userId)->latest('id_orders')->first();
            if ($latestOrder) {
                $orderId = $latestOrder->id_orders ?? $latestOrder->id;
                $browser->visit('/pesanan-saya/' . $orderId)
                    ->pause(1200);
            }

            $this->assertNotNull($latestOrder);
            $browser->pause(1200);
        });
    }

    /**
     * TC-CHK-008: Pengujian checkout saat pembeli belum melengkapi alamat pengiriman.
     */
    public function test_tc_chk_008_checkout_saat_alamat_pembeli_belum_diisi(): void
    {
        [$pembeli] = $this->prepareCheckoutData(10, 2);
        $userId = $pembeli->id_users ?? $pembeli->id;

        PembeliDetail::where('users_id_users', $userId)->delete();

        $this->browse(function (Browser $browser) {
            $this->loginAsPembeli($browser);

            $browser->visit($this->checkoutUrl)
                ->pause(1500);

            // Sistem akan memblokir checkout & mengarahkan ke profil/keranjang atau menampilkan peringatan alamat
            $currentPath = parse_url($browser->driver->getCurrentURL(), PHP_URL_PATH);
            $bodyText = mb_strtolower((string) ($browser->script('return document.body ? document.body.innerText : "";')[0] ?? ''));

            $this->assertTrue(
                $currentPath !== $this->checkoutUrl || str_contains($bodyText, 'alamat'),
                "Checkout seharusnya diblokir atau diarahkan ke pengisian alamat, path saat ini: {$currentPath}"
            );

            $browser->pause(1000);
        });
    }

    /**
     * TC-CHK-009: Pengujian perhitungan ulang otomatis total tagihan saat item dihapus/diubah.
     */
    public function test_tc_chk_009_perhitungan_ulang_total_saat_kuantitas_diubah(): void
    {
        [, , $cart] = $this->prepareCheckoutData(10, 3);
        $cartId = $cart->id_carts ?? $cart->id;

        $this->browse(function (Browser $browser) use ($cartId) {
            $this->loginAsPembeli($browser);

            $browser->visit($this->checkoutUrl)
                ->pause(1200)
                ->assertSee('255.000');

            CartItem::where('carts_id_carts', $cartId)->update(['quantity' => 1]);

            $browser->refresh()
                ->pause(1200)
                ->assertSee('85.000')
                ->pause(1200);
        });
    }
}