<?php

namespace Tests\Browser;

use App\Models\Category;
use App\Models\InventoryBatch;
use App\Models\Product;
use App\Models\User;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

class Pbi01ManajemenProdukTest extends DuskTestCase
{
    protected function loginAsAdmin(Browser $browser): void
    {
        $browser->visit('/login')
            ->pause(1200);

        $currentPath = parse_url($browser->driver->getCurrentURL(), PHP_URL_PATH) ?? '';
        if ($currentPath === '/login') {
            $browser->type('username', 'admin_pangandaran')
                ->pause(800)
                ->type('password', 'password123')
                ->pause(800)
                ->press('Masuk ke Akun')
                ->pause(1500);
        }
    }

    protected function setDateInput(Browser $browser, string $selector, string $ymdDate): void
    {
        $browser->script("
            const el = document.querySelector('{$selector}');
            if (el) {
                el.value = '{$ymdDate}';
                el.dispatchEvent(new Event('input', { bubbles: true }));
                el.dispatchEvent(new Event('change', { bubbles: true }));
            }
        ");
    }

    protected function createTempImageFile(): string
    {
        $tempPath = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'dusk_kakap_' . uniqid() . '.png';
        $pngBase64 = 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg==';
        file_put_contents($tempPath, base64_decode($pngBase64));

        return $tempPath;
    }

    protected function createTempPdfFile(): string
    {
        $tempPath = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'dusk_sertifikat_' . uniqid() . '.pdf';
        file_put_contents($tempPath, "%PDF-1.4\n1 0 obj<<>>endobj\ntrailer<<>>\n%%EOF");

        return $tempPath;
    }

    /**
     * TC-PBI01-01: [Normal] Menambahkan master produk baru dengan data valid & foto
     */
    public function test_tc_pbi01_01_create_product_with_valid_data_and_image(): void
    {
        $category = Category::firstOrCreate(['name' => 'Ikan Segar Laut']);
        $tempImage = $this->createTempImageFile();
        $productName = 'Kakap Merah Segar ' . rand(100, 999);

        $this->browse(function (Browser $browser) use ($category, $tempImage, $productName) {
            $this->loginAsAdmin($browser);

            $browser->visit('/admin/product/create')
                ->pause(1200)
                ->assertSee('Tambah Hasil Laut Baru')
                ->type('name', $productName)
                ->pause(700)
                ->select('categories_id_categories', (string) $category->id_categories)
                ->pause(700)
                ->type('#purchase_price_view', '45000')
                ->pause(700)
                ->type('#price_view', '65000')
                ->pause(700)
                ->clear('stock')
                ->type('stock', '50')
                ->pause(700);

            $this->setDateInput($browser, 'input[name="received_date"]', '2026-10-28');

            $browser->pause(700)
                ->clear('max_storage_days')
                ->type('max_storage_days', '7')
                ->pause(700)
                ->type('description', 'Kakap merah segar hasil tangkapan harian.')
                ->pause(700)
                ->attach('image', $tempImage)
                ->pause(1200)
                ->press('#submit-btn')
                ->waitForLocation('/admin/product', 15)
                ->pause(1500)
                ->assertSee($productName)
                ->assertSee('50 kg')
                ->pause(1500);
        });

        @unlink($tempImage);
    }

    /**
     * TC-PBI01-002: [Normal] Pencatatan penerimaan batch stok masuk baru & total stok bertambah
     */
    public function test_tc_pbi01_002_add_batch_increases_total_stock(): void
    {
        $user = User::where('username', 'admin_pangandaran')->first() ?? User::first();
        $category = Category::firstOrCreate(['name' => 'Ikan Segar Laut']);
        $productName = 'Kakap Merah Batch ' . rand(100, 999);

        $product = Product::create([
            'categories_id_categories' => $category->id_categories,
            'name' => $productName,
            'price' => 65000,
            'max_storage_days' => 7,
            'image' => 'products/dusk_default.png',
            'description' => 'Kakap merah stok awal.',
        ]);

        InventoryBatch::create([
            'product_id_product' => $product->id_product,
            'users_id_users' => $user->id_users,
            'stock' => 20,
            'purchase_price' => 45000,
            'received_date' => '2026-10-20',
            'expired_date' => '2026-10-27',
        ]);

        $this->browse(function (Browser $browser) use ($productName) {
            $this->loginAsAdmin($browser);

            $browser->visit('/admin/product')
                ->pause(1200)
                ->type('#product-search', $productName)
                ->pause(1200)
                ->assertSee($productName)
                ->press('Tambah Batch Baru')
                ->waitFor('#batch-modal:not(.hidden)')
                ->pause(1200)
                ->type('#batch_stock', '30')
                ->pause(700)
                ->type('#batch_purchase_price_view', '45000')
                ->pause(1000)
                ->press('#batch-submit-btn')
                ->waitUntilMissing('#batch-modal:not(.hidden)')
                ->pause(1500)
                ->type('#product-search', $productName)
                ->pause(1200)
                ->assertSee('50 kg')
                ->pause(1500);
        });
    }

    /**
     * TC-PBI01-003: [Exception] Menambahkan produk dengan harga atau stok bernilai negatif
     */
    public function test_tc_pbi01_003_reject_negative_price_or_stock(): void
    {
        $category = Category::firstOrCreate(['name' => 'Udang & Kepiting']);
        $tempImage = $this->createTempImageFile();
        $productName = 'Udang Windu Negatif ' . rand(100, 999);

        $this->browse(function (Browser $browser) use ($category, $tempImage, $productName) {
            $this->loginAsAdmin($browser);

            $browser->visit('/admin/product/create')
                ->pause(1200)
                ->script("document.querySelectorAll('#product-form [required]').forEach(el => el.removeAttribute('required'));");

            $browser->type('name', $productName)
                ->pause(700)
                ->select('categories_id_categories', (string) $category->id_categories)
                ->pause(700)
                ->type('#price_view', '-10000')
                ->pause(700)
                ->clear('stock')
                ->type('stock', '-5')
                ->pause(700)
                ->attach('image', $tempImage)
                ->pause(1000)
                ->press('#submit-btn')
                ->pause(1500)
                ->assertPathIs('/admin/product/create')
                ->pause(1200);
        });

        @unlink($tempImage);
    }

    /**
     * TC-PBI01-004: [Exception] Mengunggah foto produk dengan format tidak didukung (.pdf)
     */
    public function test_tc_pbi01_004_reject_unsupported_pdf_image_upload(): void
    {
        $category = Category::firstOrCreate(['name' => 'Ikan Segar Laut']);
        $tempPdf = $this->createTempPdfFile();
        $productName = 'Tuna Loin PDF ' . rand(100, 999);

        $this->browse(function (Browser $browser) use ($category, $tempPdf, $productName) {
            $this->loginAsAdmin($browser);

            $browser->visit('/admin/product/create')
                ->pause(1200)
                ->script("document.querySelectorAll('#product-form [required]').forEach(el => el.removeAttribute('required'));");

            $browser->type('name', $productName)
                ->pause(700)
                ->select('categories_id_categories', (string) $category->id_categories)
                ->pause(700)
                ->type('#price_view', '85000')
                ->pause(700)
                ->clear('stock')
                ->type('stock', '15')
                ->pause(700)
                ->attach('image', $tempPdf)
                ->pause(1000)
                ->press('#submit-btn')
                ->pause(1500)
                ->assertPathIs('/admin/product/create')
                ->pause(1200);
        });

        @unlink($tempPdf);
    }

    /**
     * TC-PBI01-005: [Normal - Update] Memperbarui data master produk yang sudah ada
     */
    public function test_tc_pbi01_005_update_existing_product(): void
    {
        $user = User::where('username', 'admin_pangandaran')->first() ?? User::first();
        $category = Category::firstOrCreate(['name' => 'Udang & Kepiting']);
        $updatedName = 'Udang Windu Updated ' . rand(100, 999);

        $product = Product::create([
            'categories_id_categories' => $category->id_categories,
            'name' => 'Udang Windu Awal ' . rand(100, 999),
            'price' => 110000,
            'max_storage_days' => 4,
            'image' => 'products/dusk_default.png',
            'description' => 'Deskripsi awal udang windu.',
        ]);

        InventoryBatch::create([
            'product_id_product' => $product->id_product,
            'users_id_users' => $user->id_users,
            'stock' => 15,
            'purchase_price' => 85000,
            'received_date' => now()->toDateString(),
            'expired_date' => now()->addDays(4)->toDateString(),
        ]);

        $this->browse(function (Browser $browser) use ($product, $updatedName) {
            $this->loginAsAdmin($browser);

            $browser->visit("/admin/product/{$product->id_product}/edit")
                ->pause(1200)
                ->assertSee('Edit Produk Hasil Laut')
                ->clear('name')
                ->type('name', $updatedName)
                ->pause(700)
                ->clear('#price_view')
                ->type('#price_view', '125000')
                ->pause(700)
                ->clear('max_storage_days')
                ->type('max_storage_days', '6')
                ->pause(700)
                ->clear('description')
                ->type('description', 'Deskripsi udang windu diperbarui.')
                ->pause(1000)
                ->press('#submit-btn')
                ->waitForLocation('/admin/product', 15)
                ->pause(1500)
                ->assertSee($updatedName)
                ->assertSee('125.000')
                ->pause(1500);
        });
    }

    /**
     * TC-PBI01-006: [Normal - Delete] Menghapus produk dari katalog
     */
    public function test_tc_pbi01_006_delete_existing_product(): void
    {
        $category = Category::firstOrCreate(['name' => 'Cumi & Gurita']);
        $deleteName = 'Cumi Hapus Dusk ' . rand(100, 999);

        Product::create([
            'categories_id_categories' => $category->id_categories,
            'name' => $deleteName,
            'price' => 75000,
            'max_storage_days' => 5,
            'image' => 'products/dusk_default.png',
            'description' => 'Produk uji coba hapus.',
        ]);

        $this->browse(function (Browser $browser) use ($deleteName) {
            $this->loginAsAdmin($browser);

            $browser->visit('/admin/product')
                ->pause(1200)
                ->type('#product-search', $deleteName)
                ->pause(1200)
                ->assertSee($deleteName)
                ->press('Hapus')
                ->pause(1000)
                ->acceptDialog()
                ->pause(1500)
                ->assertDontSee($deleteName)
                ->pause(1500);
        });
    }
}