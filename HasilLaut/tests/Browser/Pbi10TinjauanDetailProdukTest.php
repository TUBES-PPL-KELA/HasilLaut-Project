<?php

namespace Tests\Browser;

use App\Models\Discount;
use App\Models\FlashSaleItem;
use App\Models\InventoryBatch;
use App\Models\Product;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

class Pbi10TinjauanDetailProdukTest extends DuskTestCase
{
    private function getOrCreatePembeliUser(): User
    {
        $user = User::where('role', 'pembeli')->first() ?? User::first();
        if ($user) {
            return $user;
        }

        return User::create([
            'name' => 'Pembeli HasilLaut',
            'username' => 'pembeli_dusk',
            'password' => Hash::make('password123'),
            'role' => 'pembeli',
        ]);
    }

    private function getOrCreateActiveProduct(): Product
    {
        $product = Product::whereHas('inventoryBatches', function ($q) {
            $q->where('stock', '>', 0);
        })->first() ?? Product::first();

        if (! $product) {
            $product = Product::create([
                'name' => 'Ikan Kakap Merah Segar',
                'description' => 'Ikan segar pilihan langsung dari nelayan.',
                'price' => 85000,
                'max_storage_days' => 5,
                'hub_name' => 'HasilLaut Hub Pangandaran',
                'is_top_tren' => 1,
            ]);
        } elseif (empty($product->hub_name)) {
            $product->update(['hub_name' => 'HasilLaut Hub Pangandaran']);
        }

        $hasStock = InventoryBatch::where('product_id_product', $product->id_product)
            ->where('stock', '>', 0)
            ->exists();

        if (! $hasStock) {
            $user = $this->getOrCreatePembeliUser();
            InventoryBatch::create([
                'received_date' => now()->toDateString(),
                'stock' => 25,
                'is_flash_sale_excluded' => 0,
                'purchase_price' => 60000,
                'users_id_users' => $user->id_users,
                'product_id_product' => $product->id_product,
            ]);
        }

        return $product->fresh();
    }

    private function getOrCreateFlashSaleItem(): FlashSaleItem
    {
        $flashSale = FlashSaleItem::with('inventoryBatch.product')
            ->where('stock', '>', 0)
            ->whereHas('inventoryBatch', function ($q) {
                $q->where('stock', '>', 0);
            })
            ->first();

        if ($flashSale && $flashSale->inventoryBatch && $flashSale->inventoryBatch->product) {
            return $flashSale;
        }

        $product = $this->getOrCreateActiveProduct();
        $user = $this->getOrCreatePembeliUser();

        $batch = InventoryBatch::where('product_id_product', $product->id_product)
            ->where('stock', '>', 0)
            ->first();

        if (! $batch) {
            $batch = InventoryBatch::create([
                'received_date' => now()->toDateString(),
                'stock' => 25,
                'is_flash_sale_excluded' => 0,
                'purchase_price' => 60000,
                'users_id_users' => $user->id_users,
                'product_id_product' => $product->id_product,
            ]);
        }

        $discount = Discount::firstOrCreate(['percent' => 20]);

        return FlashSaleItem::firstOrCreate(
            ['inventory_batches_id_inventory_batches' => $batch->id_inventory_batches],
            [
                'flash_sale_price' => 68000,
                'stock' => 10,
                'discount_id_discount' => $discount->id_discount,
            ]
        );
    }

    /**
     * TC-TDP-001: [Normal] Menampilkan halaman detail produk reguler yang aktif dan tersedia stoknya
     */
    public function test_tc_tdp_001_detail_produk_reguler(): void
    {
        $pembeli = $this->getOrCreatePembeliUser();
        $product = $this->getOrCreateActiveProduct();

        $this->browse(function (Browser $browser) use ($pembeli, $product) {
            $browser->loginAs($pembeli)
                    ->visit('/pembeli/produk/' . $product->id_product)
                    ->assertSee($product->name)
                    ->assertSee('Rp ' . number_format($product->price, 0, ',', '.'))
                    ->assertSee('Stok Tersedia:')
                    ->assertSee('Asal Hub Pesisir:')
                    ->assertSee($product->hub_name ?: 'Hub Pesisir HasilLaut')
                    ->assertSee('Standar Rantai Dingin:')
                    ->pause(3500);
        });
    }

    /**
     * TC-TDP-002: [Normal] Menampilkan halaman detail produk yang sedang dalam promo Flash Sale
     */
    public function test_tc_tdp_002_detail_produk_flash_sale(): void
    {
        $pembeli = $this->getOrCreatePembeliUser();
        $flashSale = $this->getOrCreateFlashSaleItem();
        $productId = $flashSale->inventoryBatch->product_id_product;

        $this->browse(function (Browser $browser) use ($pembeli, $productId, $flashSale) {
            $browser->loginAs($pembeli)
                    ->visit('/pembeli/produk/' . $productId . '?flash_sale_item_id=' . $flashSale->id_flash_sale_item)
                    ->assertSee('FLASH SALE')
                    ->assertSee('Harga Promo Stok Terbatas')
                    ->assertSee('Rp ' . number_format($flashSale->flash_sale_price, 0, ',', '.'))
                    ->pause(3500);
        });
    }

    /**
     * TC-TDP-003: [Normal] Memilih opsi pembelian harga Flash Sale vs harga stok segar normal
     */
    public function test_tc_tdp_003_pilih_opsi_harga(): void
    {
        $pembeli = $this->getOrCreatePembeliUser();
        $flashSale = $this->getOrCreateFlashSaleItem();
        $flashSaleProduct = $flashSale->inventoryBatch->product;

        // Produk terpisah yang tidak memiliki item Flash Sale aktif
        $regularProduct = Product::firstOrCreate(
            ['name' => 'Ikan Tongkol Segar Reguler'],
            [
                'description' => 'Produk reguler tanpa promo flash sale.',
                'price' => 55000,
                'max_storage_days' => 4,
                'hub_name' => 'HasilLaut Hub Pangandaran',
                'is_top_tren' => 0,
            ]
        );

        $hasRegularStock = InventoryBatch::where('product_id_product', $regularProduct->id_product)
            ->where('stock', '>', 0)
            ->exists();

        if (! $hasRegularStock) {
            InventoryBatch::create([
                'received_date' => now()->toDateString(),
                'stock' => 20,
                'is_flash_sale_excluded' => 0,
                'purchase_price' => 40000,
                'users_id_users' => $pembeli->id_users,
                'product_id_product' => $regularProduct->id_product,
            ]);
        }

        $this->browse(function (Browser $browser) use ($pembeli, $flashSaleProduct, $flashSale, $regularProduct) {
            // 1. Akses mode Flash Sale
            $browser->loginAs($pembeli)
                    ->visit('/pembeli/produk/' . $flashSaleProduct->id_product . '?flash_sale_item_id=' . $flashSale->id_flash_sale_item)
                    ->assertSee('Harga Promo Stok Terbatas')
                    ->assertSee('Rp ' . number_format($flashSale->flash_sale_price, 0, ',', '.'))
                    ->pause(2500);

            // 2. Beralih ke produk mode Stok Segar Normal (tanpa Flash Sale)
            $browser->visit('/pembeli/produk/' . $regularProduct->id_product)
                    ->assertDontSee('Harga Promo Stok Terbatas')
                    ->assertSee('Rp ' . number_format($regularProduct->price, 0, ',', '.'))
                    ->pause(2500);
        });
    }

    /**
     * TC-TDP-004: [Normal] Mengatur kuantitas berat pesanan (kg) dalam batas stok tersedia
     */
    public function test_tc_tdp_004_atur_kuantitas_valid(): void
    {
        $pembeli = $this->getOrCreatePembeliUser();
        $product = $this->getOrCreateActiveProduct();

        $this->browse(function (Browser $browser) use ($pembeli, $product) {
            $browser->loginAs($pembeli)
                    ->visit('/pembeli/produk/' . $product->id_product)
                    ->clear('#quantity')
                    ->type('#quantity', '3')
                    ->assertInputValue('#quantity', '3')
                    ->assertSee('Masukkan Keranjang')
                    ->assertSee('Beli Sekarang')
                    ->pause(3500);
        });
    }

    /**
     * TC-TDP-005: [Normal] Menampilkan ulasan, rating bintang, dan rekomendasi produk alternatif
     */
    public function test_tc_tdp_005_ulasan_dan_rekomendasi(): void
    {
        $pembeli = $this->getOrCreatePembeliUser();
        $product = $this->getOrCreateActiveProduct();

        $this->browse(function (Browser $browser) use ($pembeli, $product) {
            $browser->loginAs($pembeli)
                    ->visit('/pembeli/produk/' . $product->id_product)
                    ->scrollIntoView('section')
                    ->assertSee('Ulasan & Penilaian Pembeli')
                    ->assertSee('Pilihan Produk Lainnya')
                    ->pause(4000);
        });
    }

    /**
     * TC-TDP-006: [Exception] Mengakses detail produk dengan stok habis / tidak tersedia (0 kg)
     */
    public function test_tc_tdp_006_produk_stok_habis(): void
    {
        $pembeli = $this->getOrCreatePembeliUser();
        $emptyProduct = Product::firstOrCreate(
            ['name' => 'Produk Uji Stok Habis'],
            [
                'description' => 'Produk uji stok kosong',
                'price' => 50000,
                'max_storage_days' => 3,
                'hub_name' => 'HasilLaut Hub Pangandaran',
            ]
        );

        $this->browse(function (Browser $browser) use ($pembeli, $emptyProduct) {
            $browser->loginAs($pembeli)
                    ->visit('/pembeli/produk/' . $emptyProduct->id_product)
                    ->assertSee('Stok Tersedia: 0 kg')
                    ->assertDisabled('form[action*="keranjang"] button[type="submit"]')
                    ->pause(3500);
        });
    }

    /**
     * TC-TDP-007: [Exception] Menginput kuantitas pembelian melebihi sisa stok gudang
     */
    public function test_tc_tdp_007_kuantitas_melebihi_stok(): void
    {
        $pembeli = $this->getOrCreatePembeliUser();
        $product = $this->getOrCreateActiveProduct();

        $this->browse(function (Browser $browser) use ($pembeli, $product) {
            $browser->loginAs($pembeli)
                    ->visit('/pembeli/produk/' . $product->id_product)
                    ->clear('#quantity')
                    ->type('#quantity', '9999')
                    ->press('Masukkan Keranjang')
                    ->assertDontSee('Server Error')
                    ->pause(3500);
        });
    }

    /**
     * TC-TDP-008: [Exception] Menginput kuantitas bernilai nol (0), negatif (-), atau non-numerik
     */
    public function test_tc_tdp_008_kuantitas_tidak_valid(): void
    {
        $pembeli = $this->getOrCreatePembeliUser();
        $product = $this->getOrCreateActiveProduct();

        $this->browse(function (Browser $browser) use ($pembeli, $product) {
            $browser->loginAs($pembeli)
                    ->visit('/pembeli/produk/' . $product->id_product)
                    ->clear('#quantity')
                    ->type('#quantity', '-2')
                    ->press('Masukkan Keranjang')
                    ->assertDontSee('Server Error')
                    ->pause(3500);
        });
    }

    /**
     * TC-TDP-009: [Exception] Mengakses URL detail produk dengan ID produk yang tidak terdaftar di database
     */
    public function test_tc_tdp_009_id_produk_tidak_ditemukan(): void
    {
        $this->browse(function (Browser $browser) {
            $browser->visit('/pembeli/produk/99999')
                    ->assertSee('404')
                    ->pause(4000);
        });
    }
}