<?php

namespace Tests\Browser;

use App\Models\Cart;
use App\Models\Category;
use App\Models\InventoryBatch;
use App\Models\Product;
use App\Models\User;
use Illuminate\Support\Str;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

class CartTest extends DuskTestCase
{
    private const STOCK = 5;

    private ?Cart $cart = null;

    private ?Product $product = null;

    private ?InventoryBatch $batch = null;

    private bool $createdCart = false;

    protected function setUp(): void
    {
        parent::setUp();

        $buyer = User::where('username', 'pembeli.test')->where('role', 'pembeli')->firstOrFail();
        $this->cart = Cart::firstOrCreate(['users_id_users' => $buyer->getKey()]);
        $this->createdCart = $this->cart->wasRecentlyCreated;

        $this->assertFalse(
            $this->cart->cartItems()->exists(),
            'Gunakan keranjang pembeli.test yang kosong agar tes tidak mengubah item yang sudah ada.'
        );
    }

    protected function tearDown(): void
    {
        try {
            if ($this->product) {
                $this->cart->cartItems()->where('product_id_product', $this->product->getKey())->delete();
                $this->batch?->delete();
                $this->product->delete();
            }

            if ($this->createdCart && ! $this->cart->cartItems()->exists()) {
                $this->cart->delete();
            }
        } finally {
            parent::tearDown();
        }
    }

    private function loginAsPembeli(Browser $browser): Browser
    {
        $browser->visit('/login');
        $browser->driver->manage()->deleteAllCookies();

        return $browser->visit('/login')
            ->waitFor('input[name="username"]', 10)
            ->type('username', 'pembeli.test')
            ->type('password', 'password123')
            ->click('#loginSubmitBtn')
            ->waitForLocation('/pembeli/katalog', 10);
    }

    private function createStockedProduct(): Product
    {
        $category = Category::query()->firstOrFail();
        $admin = User::where('role', 'admin')->firstOrFail();
        $this->product = Product::create([
            'name' => 'Ikan Uji Keranjang '.Str::random(8),
            'price' => 23000,
            'categories_id_categories' => $category->getKey(),
            'hub_name' => 'Pangandaran',
        ]);

        $this->batch = InventoryBatch::create([
            'received_date' => today()->toDateString(),
            'stock' => self::STOCK,
            'users_id_users' => $admin->getKey(),
            'product_id_product' => $this->product->getKey(),
        ]);

        return $this->product;
    }

    private function seedCartItem(int $quantity = 1): Product
    {
        $product = $this->createStockedProduct();

        $this->cart->cartItems()->create([
            'product_id_product' => $product->getKey(),
            'quantity' => $quantity,
        ]);

        return $product;
    }

    /** TC-CRT-001: Menambahkan produk dengan stok tersedia ke keranjang. */
    public function test_tc_crt_001_menambahkan_produk_valid_ke_keranjang(): void
    {
        $product = $this->createStockedProduct();
        $productPath = '/pembeli/produk/'.$product->getKey();

        $this->browse(function (Browser $browser) use ($product, $productPath) {
            $this->loginAsPembeli($browser)
                ->visit($productPath)
                ->assertPathIs($productPath)
                ->waitFor('@btn-add-cart')
                ->assertEnabled('@btn-add-cart')
                ->waitForReload(fn (Browser $page) => $page->click('@btn-add-cart'))
                ->assertSee('berhasil ditambahkan ke keranjang')
                ->visit('/pembeli/keranjang')
                ->assertSee($product->name);
        });

        $this->assertDatabaseHas('cart_items', [
            'carts_id_carts' => $this->cart->getKey(),
            'product_id_product' => $product->getKey(),
            'quantity' => 1,
        ]);
    }

    /** TC-CRT-002: Beli Sekarang membawa produk yang tersedia ke checkout. */
    public function test_tc_crt_002_direct_checkout_beli_sekarang(): void
    {
        $product = $this->createStockedProduct();
        $productPath = '/pembeli/produk/'.$product->getKey();

        $this->browse(function (Browser $browser) use ($product, $productPath) {
            $this->loginAsPembeli($browser)
                ->visit($productPath)
                ->assertPathIs($productPath)
                ->waitFor('@btn-buy-now')
                ->assertEnabled('@btn-buy-now')
                ->click('@btn-buy-now')
                ->waitForLocation('/pembeli/checkout')
                ->assertSee('Ringkasan Produk Dipesan')
                ->assertSee($product->name);
        });
    }

    /** TC-CRT-003: Keranjang menampilkan item, kuantitas, dan ringkasan harga. */
    public function test_tc_crt_003_menampilkan_daftar_item_keranjang(): void
    {
        $product = $this->seedCartItem(2);

        $this->browse(function (Browser $browser) use ($product) {
            $this->loginAsPembeli($browser)
                ->visit('/pembeli/keranjang')
                ->assertPathIs('/pembeli/keranjang')
                ->assertSee('Keranjang Belanja')
                ->assertSee($product->name)
                ->assertScript("Number(document.querySelector('[dusk=\"input-quantity\"]').value)", 2)
                ->assertSeeIn('#total-price', 'Rp 46.000')
                ->assertSeeIn('#grand-total', 'Rp 61.000');
        });
    }

    /** TC-CRT-004: Tombol tambah kuantitas menyimpan jumlah dalam batas stok. */
    public function test_tc_crt_004_mengubah_kuantitas_produk_valid(): void
    {
        $product = $this->seedCartItem();

        $this->browse(function (Browser $browser) {
            $this->loginAsPembeli($browser)
                ->visit('/pembeli/keranjang')
                ->waitFor('@btn-increment')
                ->waitForReload(fn (Browser $page) => $page->click('@btn-increment'))
                ->assertPathIs('/pembeli/keranjang')
                ->assertScript("Number(document.querySelector('[dusk=\"input-quantity\"]').value)", 2);
        });

        $this->assertDatabaseHas('cart_items', [
            'carts_id_carts' => $this->cart->getKey(),
            'product_id_product' => $product->getKey(),
            'quantity' => 2,
        ]);
    }

    /** TC-CRT-005: Keranjang menolak kuantitas melebihi stok. */
    public function test_tc_crt_005_kuantitas_melebihi_stok(): void
    {
        $product = $this->seedCartItem();
        $quantity = self::STOCK + 1;

        $this->browse(function (Browser $browser) use ($quantity) {
            $this->loginAsPembeli($browser)
                ->visit('/pembeli/keranjang')
                ->waitFor('@input-quantity')
                ->waitForReload(function (Browser $page) use ($quantity) {
                    $page->script(<<<JS
                        const input = document.querySelector('[dusk="input-quantity"]');
                        input.value = '{$quantity}';
                        input.form.requestSubmit();
                        JS);
                })
                ->assertSeeIn('#cart-error-alert', 'Kuantitas melebihi sisa stok gudang')
                ->assertScript("Number(document.querySelector('[dusk=\"input-quantity\"]').value)", 1);
        });

        $this->assertDatabaseHas('cart_items', [
            'carts_id_carts' => $this->cart->getKey(),
            'product_id_product' => $product->getKey(),
            'quantity' => 1,
        ]);
    }

    /** TC-CRT-006: Konfirmasi hapus mengeluarkan item dari keranjang. */
    public function test_tc_crt_006_menghapus_item_keranjang(): void
    {
        $product = $this->seedCartItem();

        $this->browse(function (Browser $browser) {
            $this->loginAsPembeli($browser)
                ->visit('/pembeli/keranjang')
                ->waitFor('@btn-delete')
                ->click('@btn-delete')
                ->waitForDialog()
                ->acceptDialog()
                ->waitFor('#empty-cart-message')
                ->assertMissing('@btn-delete');
        });

        $this->assertDatabaseMissing('cart_items', [
            'carts_id_carts' => $this->cart->getKey(),
            'product_id_product' => $product->getKey(),
        ]);
    }

    /** TC-CRT-007: Checkout dinonaktifkan saat keranjang kosong. */
    public function test_tc_crt_007_mencegah_checkout_keranjang_kosong(): void
    {
        $this->browse(function (Browser $browser) {
            $this->loginAsPembeli($browser)
                ->visit('/pembeli/keranjang')
                ->assertPathIs('/pembeli/keranjang')
                ->assertVisible('#empty-cart-message')
                ->assertDisabled('@btn-checkout')
                ->assertSee('Keranjang kosong. Tidak dapat melakukan checkout.');
        });
    }
}
