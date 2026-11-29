<?php

namespace Tests\Browser;

use App\Models\Category;
use App\Models\InventoryBatch;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

class PencarianTest extends DuskTestCase
{
    use DatabaseMigrations;

    public function test_tc_pbi11_01_searches_products_by_valid_name_keyword(): void
    {
        $this->createProduct('Ikan Kakap Merah Segar', 'Hub Pangandaran');
        $this->createProduct('Udang Windu Laut', 'Hub Jepara');

        $this->browse(function (Browser $browser) {
            $browser->visit('/pembeli/katalog')
                ->type('#search-query', 'Kakap')
                ->keys('#search-query', '{ENTER}')
                ->assertPathIs('/pembeli/katalog')
                ->assertSeeIn('[data-testid="search-results"]', 'Ikan Kakap Merah Segar')
                ->assertDontSeeIn('[data-testid="search-results"]', 'Udang Windu Laut');
        });
    }

    public function test_tc_pbi11_02_search_is_case_insensitive(): void
    {
        $this->createProduct('Ikan Kakap Merah Segar', 'Hub Pangandaran');

        $this->browse(function (Browser $browser) {
            $browser->visit('/pembeli/katalog')
                ->type('#search-query', 'iKaN kAkAp')
                ->keys('#search-query', '{ENTER}')
                ->assertSeeIn('[data-testid="search-results"]', 'Ikan Kakap Merah Segar');
        });
    }

    public function test_tc_pbi11_03_searches_products_by_coastal_hub_name(): void
    {
        $this->createProduct('Ikan Kakap Merah Segar', 'Hub Pangandaran');
        $this->createProduct('Udang Windu Laut', 'Hub Jepara');

        $this->browse(function (Browser $browser) {
            $browser->visit('/pembeli/katalog')
                ->type('#search-query', 'Pangandaran')
                ->keys('#search-query', '{ENTER}')
                ->assertSeeIn('[data-testid="search-results"]', 'Ikan Kakap Merah Segar')
                ->assertDontSeeIn('[data-testid="search-results"]', 'Udang Windu Laut');
        });
    }

    public function test_tc_pbi11_04_unknown_keyword_shows_empty_results_state(): void
    {
        $this->createProduct('Ikan Kakap Merah Segar', 'Hub Pangandaran');

        $this->browse(function (Browser $browser) {
            $browser->visit('/pembeli/katalog')
                ->type('#search-query', 'ProdukTidakAda')
                ->keys('#search-query', '{ENTER}')
                ->assertVisible('[data-testid="search-empty-state"]')
                ->assertSeeIn('[data-testid="search-empty-state"]', 'Maaf, ikan yang Anda cari belum tersedia')
                ->assertMissing('[data-testid="search-result-card"]');
        });
    }

    public function test_tc_pbi11_05_blank_and_extra_whitespace_search_shows_all_products(): void
    {
        $this->createProduct('Ikan Kakap Merah Segar', 'Hub Pangandaran');
        $this->createProduct('Udang Windu Laut', 'Hub Jepara');

        $this->browse(function (Browser $browser) {
            $browser->visit('/pembeli/katalog')
                ->type('#search-query', '   ')
                ->keys('#search-query', '{ENTER}')
                ->assertPathIs('/pembeli/katalog')
                ->assertSeeIn('[data-testid="search-results"]', 'Ikan Kakap Merah Segar')
                ->assertSeeIn('[data-testid="search-results"]', 'Udang Windu Laut')
                ->assertInputValue('#search-query', '');
        });
    }

    public function test_tc_pbi11_06_search_is_resistant_to_sql_injection_input(): void
    {
        $this->createProduct('Ikan Kakap Merah Segar', 'Hub Pangandaran');
        $this->createProduct('Udang Windu Laut', 'Hub Jepara');

        $this->browse(function (Browser $browser) {
            $browser->visit('/pembeli/katalog')
                ->type('#search-query', "' OR 1=1 --")
                ->keys('#search-query', '{ENTER}')
                ->assertPathIs('/pembeli/katalog')
                ->assertVisible('[data-testid="search-empty-state"]')
                ->assertDontSeeIn('[data-testid="search-results"]', 'Ikan Kakap Merah Segar')
                ->assertDontSeeIn('[data-testid="search-results"]', 'Udang Windu Laut');
        });
    }

    public function test_tc_pbi11_07_search_input_is_resistant_to_xss_payloads(): void
    {
        $payload = '"><img src=x onerror=alert(1)>';

        $this->browse(function (Browser $browser) use ($payload) {
            $browser->visit('/pembeli/katalog?search='.urlencode($payload))
                ->assertPathIs('/pembeli/katalog')
                ->assertVisible('[data-testid="search-empty-state"]')
                ->assertInputValue('#search-query', $payload)
                ->assertMissing('[data-testid="search-results"] img[onerror*="alert"]')
                ->assertMissing('[data-testid="search-results"] script');
        });
    }

    public function test_tc_pbi11_08_guest_user_can_access_search_page_without_login(): void
    {
        $this->createProduct('Ikan Tongkol Segar', 'Hub Pangandaran');

        $this->browse(function (Browser $browser) {
            $browser->visit('/pembeli/katalog')
                ->assertPathIs('/pembeli/katalog')
                ->assertSee('Katalog Hasil Laut Terbaru')
                ->assertVisible('#search-query')
                ->assertSeeIn('[data-testid="search-results"]', 'Ikan Tongkol Segar');
        });
    }

    public function test_tc_pbi11_09_adding_to_cart_requires_login_scheme_for_guest(): void
    {
        $this->createProduct('Ikan Cakalang Segar', 'Hub Pangandaran');

        $this->browse(function (Browser $browser) {
            $browser->visit('/pembeli/katalog')
                ->assertVisible('[data-testid="btn-add-cart-guest"]')
                ->click('[data-testid="btn-add-cart-guest"]')
                ->pause(500)
                ->assertVisible('[data-testid="login-required-alert"]')
                ->assertSeeIn('[data-testid="login-required-alert"]', 'Perlu Masuk Akun')
                ->assertSeeIn('[data-testid="login-required-alert"]', 'Silakan masuk (login) terlebih dahulu');
        });
    }

    public function test_tc_pbi11_10_specific_search_by_multi_token_keywords(): void
    {
        $this->createProduct('Ikan Kakap Merah Segar', 'Hub Pangandaran');
        $this->createProduct('Ikan Kakap Putih', 'Hub Jepara');

        $this->browse(function (Browser $browser) {
            $browser->visit('/pembeli/katalog')
                ->type('#search-query', 'Kakap Pangandaran')
                ->keys('#search-query', '{ENTER}')
                ->assertSeeIn('[data-testid="search-results"]', 'Ikan Kakap Merah Segar')
                ->assertDontSeeIn('[data-testid="search-results"]', 'Ikan Kakap Putih');
        });
    }

    private function createProduct(string $name, string $hubName): Product
    {
        $user = User::firstOrCreate(
            ['username' => 'dusk_test_admin'],
            [
                'name' => 'Admin Dusk',
                'password' => bcrypt('password'),
                'role' => 'admin',
            ]
        );

        $product = Product::create([
            'name' => $name,
            'hub_name' => $hubName,
            'description' => 'Produk untuk pengujian pencarian.',
            'price' => 85000,
            'max_storage_days' => 7,
            'is_top_tren' => false,
        ]);

        InventoryBatch::create([
            'received_date' => now()->toDateString(),
            'stock' => 20.0,
            'purchase_price' => 60000,
            'users_id_users' => $user->id_users,
            'product_id_product' => $product->id_product,
        ]);

        return $product;
    }
}
