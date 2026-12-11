<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\Review;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class Pbi17ReviewFeatureTest extends TestCase
{
    use DatabaseTransactions;

    private function createBuyer(string $name = 'Pembeli Uji PBI17'): User
    {
        return User::create([
            'name' => $name,
            'username' => 'buyer_' . uniqid(),
            'password' => bcrypt('password123'),
            'role' => 'pembeli',
        ]);
    }

    private function createProduct(string $name = 'Ikan Kakap Uji'): Product
    {
        $category = Category::firstOrCreate(['name' => 'Ikan Segar']);

        return Product::create([
            'name' => $name,
            'hub_name' => 'Hub Pangandaran',
            'description' => 'Produk uji PBI-17',
            'price' => 85000,
            'max_storage_days' => 5,
            'is_top_tren' => false,
            'categories_id_categories' => $category->id_categories,
        ]);
    }

    private function createOrderForProduct(User $user, Product $product, string $status = 'Selesai'): Order
    {
        $order = Order::create([
            'order_number' => 'HSL-TEST-' . random_int(100000, 999999),
            'status_pesanan' => $status,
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

    public function test_sn_17_01_pembeli_terverifikasi_berhasil_kirim_ulasan_dan_komentar(): void
    {
        $user = $this->createBuyer();
        $product = $this->createProduct();
        $order = $this->createOrderForProduct($user, $product, 'Selesai');

        $response = $this->actingAs($user)
            ->from("/pembeli/produk/{$product->id_product}/ulasan")
            ->post("/pembeli/produk/{$product->id_product}/ulasan", [
                'order_id' => $order->id_orders,
                'rating' => 5,
                'comment' => 'Ikan segar sekali dan dingin merata.',
            ]);

        $response->assertRedirect("/pembeli/produk/{$product->id_product}/ulasan");
        $response->assertSessionHas('success', 'Ulasan Anda berhasil dikirimkan!');

        $this->assertDatabaseHas('reviews', [
            'product_id_product' => $product->id_product,
            'orders_id_orders' => $order->id_orders,
            'users_id_users' => $user->id_users,
            'rating' => 5,
            'comment' => 'Ikan segar sekali dan dingin merata.',
        ]);
    }

    public function test_sn_17_02_halaman_ulasan_publik_menampilkan_agregasi_dan_mengunci_form_tamu(): void
    {
        $buyer1 = $this->createBuyer('Siti Uji');
        $buyer2 = $this->createBuyer('Budi Uji');
        $product = $this->createProduct('Ikan Tuna Uji Agregasi');

        $order1 = $this->createOrderForProduct($buyer1, $product, 'Selesai');
        $order2 = $this->createOrderForProduct($buyer2, $product, 'Delivered');

        Review::create([
            'product_id_product' => $product->id_product,
            'orders_id_orders' => $order1->id_orders,
            'users_id_users' => $buyer1->id_users,
            'rating' => 4,
            'comment' => 'Segar dan dingin.',
        ]);

        Review::create([
            'product_id_product' => $product->id_product,
            'orders_id_orders' => $order2->id_orders,
            'users_id_users' => $buyer2->id_users,
            'rating' => 5,
            'comment' => 'Sangat memuaskan!',
        ]);

        $response = $this->get("/pembeli/produk/{$product->id_product}/ulasan");

        $response->assertOk();
        $response->assertSee('4.5');
        $response->assertSee('2 ulasan terverifikasi');
        $response->assertSee('Siti Uji');
        $response->assertSee('Budi Uji');
        $response->assertSee('Verified Buyer');
        $response->assertSee('Masuk untuk Memberi Ulasan');
        $response->assertDontSee('id="btn-submit-review"', false);
    }

    public function test_ac_03_tamu_dan_pembeli_dapat_melihat_rating_ulasan_nama_dan_tanggal(): void
    {
        $buyers = [
            $this->createBuyer('Siti Uji Rating'),
            $this->createBuyer('Budi Uji Rating'),
            $this->createBuyer('Dewi Uji Rating'),
        ];
        $product = $this->createProduct('Ikan Kakap untuk AC-03');
        $reviews = [
            ['rating' => 5, 'comment' => 'Ikan segar dan kemasannya rapi.', 'date' => '2026-11-28 10:00:00'],
            ['rating' => 4, 'comment' => 'Kualitas baik dan pengiriman cepat.', 'date' => '2026-11-27 10:00:00'],
            ['rating' => 5, 'comment' => 'Cold chain terjaga sampai rumah.', 'date' => '2026-11-26 10:00:00'],
        ];

        foreach ($reviews as $index => $data) {
            $order = $this->createOrderForProduct($buyers[$index], $product, 'Selesai');
            $review = Review::create([
                'product_id_product' => $product->id_product,
                'orders_id_orders' => $order->id_orders,
                'users_id_users' => $buyers[$index]->id_users,
                'rating' => $data['rating'],
                'comment' => $data['comment'],
            ]);
            $review->forceFill(['created_at' => Carbon::parse($data['date'])])->save();
        }

        $url = "/pembeli/produk/{$product->id_product}/ulasan";

        // Pengunjung umum dapat membaca agregasi dan ulasan terverifikasi.
        $guestResponse = $this->get($url);
        $guestResponse->assertOk();
        $guestResponse->assertSee('4.7');
        $guestResponse->assertSee('3 ulasan terverifikasi');
        $guestResponse->assertSee('Siti Uji Rating');
        $guestResponse->assertSee('Budi Uji Rating');
        $guestResponse->assertSee('Dewi Uji Rating');
        $guestResponse->assertSee('28 November 2026');
        $guestResponse->assertSee('27 November 2026');
        $guestResponse->assertSee('26 November 2026');
        $guestResponse->assertSee('Ikan segar dan kemasannya rapi.');
        $guestResponse->assertSee('Verified Buyer');

        // Pembeli yang login tetap dapat membaca ulasan publik.
        $buyerResponse = $this->actingAs($this->createBuyer('Pembeli Pembaca'))
            ->get($url);
        $buyerResponse->assertOk();
        $buyerResponse->assertSee('4.7');
        $buyerResponse->assertSee('3 ulasan terverifikasi');
        $buyerResponse->assertSee('Siti Uji Rating');
    }

    public function test_sn_17_03_ulasan_tanpa_komentar_berhasil_disimpan_dengan_fallback_rapi(): void
    {
        $user = $this->createBuyer();
        $product = $this->createProduct();
        $order = $this->createOrderForProduct($user, $product, 'Selesai');

        $response = $this->actingAs($user)
            ->post("/pembeli/produk/{$product->id_product}/ulasan", [
                'order_id' => $order->id_orders,
                'rating' => 4,
                'comment' => '',
            ]);

        $response->assertSessionHas('success', 'Ulasan Anda berhasil dikirimkan!');

        $this->assertDatabaseHas('reviews', [
            'orders_id_orders' => $order->id_orders,
            'rating' => 4,
            'comment' => null,
        ]);

        $page = $this->get("/pembeli/produk/{$product->id_product}/ulasan");
        $page->assertOk();
        $page->assertSee('Pembeli tidak memberikan komentar tertulis.');
    }

    public function test_se_17_01_validasi_rating_kosong_dan_di_luar_rentang(): void
    {
        $user = $this->createBuyer();
        $product = $this->createProduct();
        $order = $this->createOrderForProduct($user, $product, 'Selesai');

        $emptyRating = $this->actingAs($user)
            ->post("/pembeli/produk/{$product->id_product}/ulasan", [
                'order_id' => $order->id_orders,
                'rating' => '',
                'comment' => 'Belum pilih bintang',
            ]);

        $emptyRating->assertSessionHasErrors(['rating']);

        $outOfRange = $this->actingAs($user)
            ->post("/pembeli/produk/{$product->id_product}/ulasan", [
                'order_id' => $order->id_orders,
                'rating' => 6,
                'comment' => 'Nilai tidak valid',
            ]);

        $outOfRange->assertSessionHasErrors(['rating']);

        $zeroRating = $this->actingAs($user)
            ->post("/pembeli/produk/{$product->id_product}/ulasan", [
                'order_id' => $order->id_orders,
                'rating' => 0,
                'comment' => 'Nilai terlalu rendah',
            ]);

        $zeroRating->assertSessionHasErrors(['rating']);
        $this->assertDatabaseMissing('reviews', ['orders_id_orders' => $order->id_orders]);
    }

    public function test_pengguna_tidak_dapat_mengulas_pesanan_pembeli_lain(): void
    {
        $orderOwner = $this->createBuyer('Pemilik Pesanan');
        $attacker = $this->createBuyer('Pembeli Lain');
        $product = $this->createProduct('Produk untuk uji otorisasi');
        $order = $this->createOrderForProduct($orderOwner, $product, 'Delivered');

        $response = $this->actingAs($attacker)
            ->post("/pembeli/produk/{$product->id_product}/ulasan", [
                'order_id' => $order->id_orders,
                'rating' => 5,
                'comment' => 'Mencoba memakai pesanan orang lain.',
            ]);

        $response->assertForbidden();
        $this->assertDatabaseMissing('reviews', [
            'orders_id_orders' => $order->id_orders,
            'users_id_users' => $attacker->id_users,
        ]);
    }

    public function test_se_17_02_pencegahan_ulasan_ganda_pada_pesanan_yang_sama(): void
    {
        $user = $this->createBuyer();
        $product = $this->createProduct();
        $order = $this->createOrderForProduct($user, $product, 'Selesai');

        Review::create([
            'product_id_product' => $product->id_product,
            'orders_id_orders' => $order->id_orders,
            'users_id_users' => $user->id_users,
            'rating' => 5,
            'comment' => 'Ulasan pertama.',
        ]);

        $response = $this->actingAs($user)
            ->post("/pembeli/produk/{$product->id_product}/ulasan", [
                'order_id' => $order->id_orders,
                'rating' => 2,
                'comment' => 'Coba ulas lagi.',
            ]);

        $response->assertSessionHas('error', 'Anda telah memberikan penilaian untuk pesanan ini.');
        $this->assertSame(1, Review::where('orders_id_orders', $order->id_orders)->count());

        $page = $this->actingAs($user)->get("/pembeli/produk/{$product->id_product}/ulasan");
        $page->assertOk();
        $page->assertSee('Sudah Mengulas');
        $page->assertDontSee('id="btn-submit-review"', false);
    }

    public function test_tc_pbi17_05_bypass_tanpa_pesanan_selesai_ditolak_403(): void
    {
        $user = $this->createBuyer();
        $product = $this->createProduct();
        $pendingOrder = $this->createOrderForProduct($user, $product, 'Diproses');

        // User tanpa pesanan selesai mencoba POST langsung
        $response = $this->actingAs($user)
            ->post("/pembeli/produk/{$product->id_product}/ulasan", [
                'order_id' => $pendingOrder->id_orders,
                'rating' => 5,
                'comment' => 'Bypass review.',
            ]);

        $response->assertForbidden();

        // Tanpa order_id pun tetap ditolak 403
        $responseNoOrder = $this->actingAs($user)
            ->post("/pembeli/produk/{$product->id_product}/ulasan", [
                'rating' => 5,
                'comment' => 'Bypass tanpa order.',
            ]);

        $responseNoOrder->assertForbidden();

        $page = $this->actingAs($user)->get("/pembeli/produk/{$product->id_product}/ulasan");
        $page->assertOk();
        $page->assertSee('Belum Dapat Memberikan Ulasan');
        $page->assertDontSee('Pesanan #HSL-251017-041');
    }

    public function test_tc_pbi17_06_sanitasi_xss_pada_komentar_ulasan(): void
    {
        $user = $this->createBuyer();
        $product = $this->createProduct();
        $order = $this->createOrderForProduct($user, $product, 'Selesai');

        $this->actingAs($user)
            ->post("/pembeli/produk/{$product->id_product}/ulasan", [
                'order_id' => $order->id_orders,
                'rating' => 5,
                'comment' => "<script>alert('XSS')</script>Ikan segar",
            ]);

        $page = $this->get("/pembeli/produk/{$product->id_product}/ulasan");
        $page->assertOk();
        $page->assertDontSee("<script>alert('XSS')</script>", false);
        $page->assertSee('Ikan segar');
    }

    public function test_halaman_detail_produk_dapat_diakses_dari_tab_ulasan(): void
    {
        $product = $this->createProduct();

        $response = $this->get("/pembeli/produk/{$product->id_product}");
        $response->assertOk();
        $response->assertSee($product->name);
    }
}
