<?php

namespace Tests\Browser;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\Review;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

class Pbi17ReviewTest extends DuskTestCase
{
    use DatabaseMigrations;

    /**
     * TC-PBI17-01: Pengujian pengiriman ulasan valid (Rating 1–5 & komentar) oleh pembeli terverifikasi
     */
    public function test_tc_pbi17_01_pengiriman_ulasan_valid_oleh_pembeli_terverifikasi(): void
    {
        $user = $this->createUser();
        $product = $this->createProduct('Ikan Kakap Merah Segar (Loin)');
        $order = $this->createDeliveredOrder($user, $product);

        $this->browse(function (Browser $browser) use ($user, $product) {
            $browser->loginAs($user)
                ->visit('/pembeli/produk/' . $product->id_product . '/ulasan')
                ->assertSee('Ulasan & Penilaian Produk')
                ->assertVisible('[data-testid="review-form-card"]')
                ->assertSee('Beri ulasan Anda')
                ->script([
                    "document.getElementById('review-rating-input').value = '5';",
                    "updateStarsDisplay(5);"
                ]);

            $browser->type('#review-comment-input', 'Ikannya bener-bener masih segar banget kayak baru ditangkap dari laut! Mantap HasilLaut!')
                ->press('#btn-submit-review')
                ->assertPathIs('/pembeli/produk/' . $product->id_product . '/ulasan')
                ->assertSee('Ulasan Anda berhasil dikirimkan!')
                ->assertSee('Ikannya bener-bener masih segar banget');
        });
    }

    /**
     * TC-PBI17-02: Verifikasi pencegahan pengiriman form tanpa memilih rating bintang
     */
    public function test_tc_pbi17_02_verifikasi_pencegahan_form_tanpa_rating_bintang(): void
    {
        $user = $this->createUser();
        $product = $this->createProduct('Udang Windu Segar');
        $this->createDeliveredOrder($user, $product);

        $this->browse(function (Browser $browser) use ($user, $product) {
            $browser->loginAs($user)
                ->visit('/pembeli/produk/' . $product->id_product . '/ulasan')
                ->type('#review-comment-input', 'Pengiriman cepat tapi belum kasih bintang.')
                ->press('#btn-submit-review')
                ->assertVisible('#rating-validation-msg')
                ->assertSeeIn('#rating-validation-msg', 'Rating bintang wajib dipilih.');
        });
    }

    /**
     * TC-PBI17-03: Verifikasi penayangan rata-rata rating dan daftar ulasan di halaman produk
     */
    public function test_tc_pbi17_03_verifikasi_penayangan_rata_rata_dan_daftar_ulasan(): void
    {
        $user1 = $this->createUser('Siti Rahmawati');
        $user2 = $this->createUser('Budi Santoso');
        $product = $this->createProduct('Ikan Salmon Segar');

        $order1 = $this->createDeliveredOrder($user1, $product);
        $order2 = $this->createDeliveredOrder($user2, $product);

        Review::create([
            'product_id_product' => $product->id_product,
            'orders_id_orders' => $order1->id_orders,
            'users_id_users' => $user1->id_users,
            'rating' => 5,
            'comment' => 'Daging ikannya manis waktu dimasak kuah kuning.',
        ]);

        Review::create([
            'product_id_product' => $product->id_product,
            'orders_id_orders' => $order2->id_orders,
            'users_id_users' => $user2->id_users,
            'rating' => 4,
            'comment' => 'Pengiriman cepat pakai kurir khusus Hub, dingin terjaga.',
        ]);

        $this->browse(function (Browser $browser) use ($product) {
            $browser->visit('/pembeli/produk/' . $product->id_product . '/ulasan')
                ->assertSee('4.5')
                ->assertSee('2 ulasan terverifikasi')
                ->assertSeeIn('[data-testid="reviews-list-container"]', 'Siti Rahmawati')
                ->assertSeeIn('[data-testid="reviews-list-container"]', 'Budi Santoso')
                ->assertSeeIn('[data-testid="reviews-list-container"]', 'Verified Buyer');
        });
    }

    /**
     * TC-PBI17-04: Validasi pencegahan ulasan ganda (duplicate submission) pada pesanan yang sama
     */
    public function test_tc_pbi17_04_validasi_pencegahan_ulasan_ganda_pada_pesanan_sama(): void
    {
        $user = $this->createUser();
        $product = $this->createProduct('Cumi-Cumi Sero');
        $order = $this->createDeliveredOrder($user, $product);

        Review::create([
            'product_id_product' => $product->id_product,
            'orders_id_orders' => $order->id_orders,
            'users_id_users' => $user->id_users,
            'rating' => 5,
            'comment' => 'Ulasan pertama sudah terkirim.',
        ]);

        $this->browse(function (Browser $browser) use ($user, $product) {
            $browser->loginAs($user)
                ->visit('/pembeli/produk/' . $product->id_product . '/ulasan')
                ->assertSee('Anda telah memberikan penilaian untuk pesanan ini.')
                ->assertSee('Sudah Mengulas')
                ->assertMissing('#btn-submit-review');
        });
    }

    /**
     * TC-PBI17-05: Pengujian proteksi terhadap upaya penilaian oleh pengguna tanpa transaksi valid
     */
    public function test_tc_pbi17_05_proteksi_upaya_penilaian_tanpa_transaksi_valid(): void
    {
        $user = $this->createUser();
        $product = $this->createProduct('Ikan Tenggiri');

        $this->browse(function (Browser $browser) use ($user, $product) {
            $browser->loginAs($user)
                ->visit('/pembeli/produk/' . $product->id_product . '/ulasan')
                ->assertSee('Belum Dapat Memberikan Ulasan')
                ->assertSee('Anda belum memiliki pesanan berstatus Selesai untuk produk ini.')
                ->assertMissing('#btn-submit-review');
        });
    }

    /**
     * TC-PBI17-06: Pengujian sanitasi input terhadap muatan karakter berbahaya / skrip XSS pada teks ulasan
     */
    public function test_tc_pbi17_06_sanitasi_input_karakter_berbahaya_atau_xss(): void
    {
        $user = $this->createUser();
        $product = $this->createProduct('Ikan Kerapu');
        $order = $this->createDeliveredOrder($user, $product);

        $payload = '<script>alert("XSS-TEST")</script><b>Ikan mantap</b>';

        Review::create([
            'product_id_product' => $product->id_product,
            'orders_id_orders' => $order->id_orders,
            'users_id_users' => $user->id_users,
            'rating' => 5,
            'comment' => $payload,
        ]);

        $this->browse(function (Browser $browser) use ($product) {
            $browser->visit('/pembeli/produk/' . $product->id_product . '/ulasan')
                ->assertMissing('script')
                ->assertSee('&lt;script&gt;alert(&quot;XSS-TEST&quot;)&lt;/script&gt;')
                ->assertSee('Ikan mantap');
        });
    }

    private function createUser(string $name = 'Pembeli Dusk'): User
    {
        return User::create([
            'name' => $name,
            'username' => 'buyer-' . uniqid(),
            'password' => bcrypt('password'),
            'role' => 'pembeli',
        ]);
    }

    private function createProduct(string $name): Product
    {
        return Product::create([
            'name' => $name,
            'hub_name' => 'HasilLaut Hub Pangandaran',
            'description' => 'Produk untuk pengujian ulasan.',
            'price' => 85000,
            'max_storage_days' => 7,
            'is_top_tren' => false,
        ]);
    }

    private function createDeliveredOrder(User $user, Product $product): Order
    {
        $order = Order::create([
            'order_number' => 'HSL-' . date('ymd') . '-' . rand(100, 999),
            'status_pesanan' => 'Selesai',
            'subtotal_amount' => 85000,
            'shipping_cost' => 15000,
            'total_amount' => 100000,
            'users_id_users' => $user->id_users,
        ]);

        OrderItem::create([
            'orders_id_orders' => $order->id_orders,
            'product_id_product' => $product->id_product,
            'quantity' => 1,
            'price' => 85000,
        ]);

        return $order;
    }
}
