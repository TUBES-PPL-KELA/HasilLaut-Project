<?php

namespace Tests\Browser;

use App\Models\Cart;
use App\Models\CartItem;
use App\Models\InventoryBatch;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Models\PembeliDetail;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

/**
 * Strategi Pengujian E2E (Black-Box) — PBI-15: Pembayaran Digital (Payment Gateway Midtrans)
 *
 * Equivalence Partitioning & Kondisi Batas:
 * 1. Partisi Valid (Pembayaran Digital): Checkout QRIS menghasilkan Snap Token, membuat order & payment 'pending', mengosongkan keranjang.
 * 2. Partisi Valid (Webhook Settlement + Idempotensi): Signature SHA-512 valid + status 'settlement' -> payment 'paid', order 'Dibayar', stok FIFO berkurang tepat 1x (tidak terpotong ganda saat webhook ulang).
 * 3. Partisi Valid (Webhook Expire): Status 'expire' -> payment 'expired', order 'Dibatalkan', stok tetap utuh.
 * 4. Partisi Valid (Webhook Cancel/Deny): Status 'cancel' -> payment 'failed', order 'Dibatalkan', stok tetap utuh.
 * 5. Partisi Tidak Valid & Kondisi Batas Keamanan:
 *    - signature_key palsu -> ditolak HTTP 403 Forbidden (data DB aman tidak berubah).
 *    - payload tidak lengkap -> ditolak HTTP 400 Bad Request.
 *    - order_id tidak ditemukan -> ditolak HTTP 404 Not Found.
 * 6. Partisi Alternatif (COD): Checkout metode 'cod' -> langsung sukses tanpa Snap Token & redirect ke /pesanan-saya/{id}.
 */
class Pbi15PaymentGatewayTest extends DuskTestCase
{
    private const PREFIX = 'DUSK-PBI15-';

    /** @var array<int> */
    private array $createdUserIds = [];

    /** @var array<int> */
    private array $createdPembeliDetailIds = [];

    /** @var array<int> */
    private array $createdProductIds = [];

    /** @var array<int> */
    private array $createdBatchIds = [];

    /** @var array<int> */
    private array $createdCartIds = [];

    /** @var array<int> */
    private array $createdOrderIds = [];

    /** @var array<int> */
    private array $createdPaymentIds = [];

    protected function setUp(): void
    {
        parent::setUp();
        $this->cleanupTestData();
    }

    protected function tearDown(): void
    {
        $this->cleanupTestData();
        parent::tearDown();
    }

    /**
     * Membersihkan seluruh data dummy ber-prefix DUSK-PBI15- tanpa menyentuh data asli.
     */
    private function cleanupTestData(): void
    {
        $prefixLike = self::PREFIX . '%';

        $userIds = DB::table('users')
            ->where('username', 'like', $prefixLike)
            ->pluck('id_users')
            ->merge($this->createdUserIds)
            ->unique()
            ->values()
            ->all();

        $orderIds = DB::table('orders')
            ->where('order_number', 'like', $prefixLike)
            ->when(!empty($userIds), fn ($q) => $q->orWhereIn('users_id_users', $userIds))
            ->pluck('id_orders')
            ->merge($this->createdOrderIds)
            ->unique()
            ->values()
            ->all();

        $productIds = DB::table('product')
            ->where('name', 'like', $prefixLike)
            ->pluck('id_product')
            ->merge($this->createdProductIds)
            ->unique()
            ->values()
            ->all();

        $cartIds = DB::table('carts')
            ->when(!empty($userIds), fn ($q) => $q->whereIn('users_id_users', $userIds), fn ($q) => $q->whereRaw('1 = 0'))
            ->pluck('id_carts')
            ->merge($this->createdCartIds)
            ->unique()
            ->values()
            ->all();

        if (!empty($cartIds)) {
            DB::table('cart_items')->whereIn('carts_id_carts', $cartIds)->delete();
            DB::table('carts')->whereIn('id_carts', $cartIds)->delete();
        }

        if (!empty($orderIds)) {
            DB::table('shipment')->whereIn('orders_id_orders', $orderIds)->delete();
            DB::table('order_items')->whereIn('orders_id_orders', $orderIds)->delete();
            DB::table('payments')->whereIn('orders_id_orders', $orderIds)->delete();
            DB::table('orders')->whereIn('id_orders', $orderIds)->delete();
        }

        if (!empty($this->createdPaymentIds)) {
            DB::table('payments')->whereIn('id_payments', $this->createdPaymentIds)->delete();
        }

        if (!empty($this->createdBatchIds)) {
            DB::table('inventory_batches')->whereIn('id_inventory_batches', $this->createdBatchIds)->delete();
        }

        if (!empty($productIds)) {
            DB::table('inventory_batches')->whereIn('product_id_product', $productIds)->delete();
            DB::table('product')->whereIn('id_product', $productIds)->delete();
        }

        if (!empty($this->createdPembeliDetailIds)) {
            DB::table('pembeli_detail')->whereIn('id_pembeli_detail', $this->createdPembeliDetailIds)->delete();
        }

        if (!empty($userIds)) {
            DB::table('pembeli_detail')->whereIn('users_id_users', $userIds)->delete();
            DB::table('users')->whereIn('id_users', $userIds)->delete();
        }

        $this->createdUserIds = [];
        $this->createdPembeliDetailIds = [];
        $this->createdProductIds = [];
        $this->createdBatchIds = [];
        $this->createdCartIds = [];
        $this->createdOrderIds = [];
        $this->createdPaymentIds = [];
    }

    private function createDummyBuyer(string $suffix, string $plainPassword = 'password123'): User
    {
        $user = new User();
        $user->name = self::PREFIX . 'PEMBELI-' . $suffix;
        $user->username = self::PREFIX . 'pembeli-' . $suffix;
        $user->password = Hash::make($plainPassword);
        $user->role = 'pembeli';
        $user->save();

        $this->createdUserIds[] = $user->id_users;

        $detail = new PembeliDetail();
        $detail->users_id_users = $user->id_users;
        $detail->name = $user->name;
        $detail->phone_number = '08121500' . rand(1000, 9999);
        $detail->address = 'Jl. Pantai Pangandaran No. 15, Pangandaran';
        $detail->latitude = -7.685134;
        $detail->longitude = 108.654099;
        $detail->save();

        $this->createdPembeliDetailIds[] = $detail->id_pembeli_detail;

        return $user;
    }

    private function createDummyProductWithStock(User $owner, string $suffix, int $stockQty = 10, int $price = 50000): array
    {
        $categoryId = DB::table('categories')->value('id_categories');
        if (!$categoryId) {
            $categoryId = DB::table('categories')->insertGetId(['name' => 'Ikan Segar']);
        }

        $productId = DB::table('product')->insertGetId([
            'name' => self::PREFIX . 'Ikan-Segar-' . $suffix,
            'description' => 'Produk uji otomatis PBI-15',
            'price' => $price,
            'max_storage_days' => 3,
            'categories_id_categories' => $categoryId,
        ]);
        $this->createdProductIds[] = $productId;

        $batch = InventoryBatch::create([
            'product_id_product' => $productId,
            'received_date' => now()->toDateString(),
            'stock' => $stockQty,
            'purchase_price' => 35000,
            'users_id_users' => $owner->id_users,
        ]);
        $this->createdBatchIds[] = $batch->id_inventory_batches;

        return [$productId, $batch];
    }

    private function addProductToCart(User $buyer, int $productId, int $qty = 2): Cart
    {
        $cart = Cart::create(['users_id_users' => $buyer->id_users]);
        $this->createdCartIds[] = $cart->id_carts;

        CartItem::create([
            'carts_id_carts' => $cart->id_carts,
            'product_id_product' => $productId,
            'quantity' => $qty,
        ]);

        return $cart;
    }

    private function createPendingDigitalOrder(User $buyer, int $productId, string $suffix, int $qty = 2, int $unitPrice = 50000): array
    {
        $subtotal = $qty * $unitPrice;
        $shipping = 15000;
        $total = $subtotal + $shipping + 2500;

        $order = Order::create([
            'order_number' => self::PREFIX . 'ORD-' . $suffix,
            'is_pangandaran_area' => 1,
            'subtotal_amount' => $subtotal,
            'shipping_cost' => $shipping,
            'total_amount' => $total,
            'users_id_users' => $buyer->id_users,
            'status_pesanan' => 'Menunggu Pembayaran',
        ]);
        $this->createdOrderIds[] = $order->id_orders;

        OrderItem::create([
            'orders_id_orders' => $order->id_orders,
            'product_id_product' => $productId,
            'quantity' => $qty,
            'price' => $unitPrice,
        ]);

        $payment = Payment::create([
            'orders_id_orders' => $order->id_orders,
            'payment_method' => 'QRIS',
            'amount' => $total,
            'status' => 'pending',
            'payment_gateway_inv_id' => '-',
        ]);
        $this->createdPaymentIds[] = $payment->id_payments;

        return [$order, $payment];
    }

    private function makeValidSignature(string $orderId, string $statusCode, string $grossAmount): string
    {
        $secretKey = config('midtrans.signature_secret_key') ?: config('midtrans.server_key');

        return hash('sha512', $orderId . $statusCode . $grossAmount . $secretKey);
    }

    private function webhookUrl(): string
    {
        return rtrim((string) config('app.url', 'http://127.0.0.1:8000'), '/') . '/midtrans/webhook';
    }

    private function loginAsBuyer(Browser $browser, User $buyer, string $plainPassword): void
    {
        $browser->driver->manage()->deleteAllCookies();

        $browser->visit('/login')
            ->waitFor('input[name="username"]', 5)
            ->type('username', $buyer->username)
            ->type('password', $plainPassword)
            ->press('button[type="submit"]')
            ->waitForLocation('/pembeli/katalog', 10);
    }

    /**
     * TC-PAY-001 (Positif - UI Checkout QRIS & Generate Snap Token):
     * Pembeli memilih metode QRIS dan menekan "Buat Pesanan Sekarang" ->
     * sistem mengembalikan Snap Token, membuat order & payment 'pending', dan mengosongkan keranjang.
     */
    public function testTcPay001CheckoutQrisGeneratesSnapTokenAndCreatesPendingPayment(): void
    {
        $plainPassword = 'password123';
        $buyer = $this->createDummyBuyer('01', $plainPassword);
        [$productId] = $this->createDummyProductWithStock($buyer, '01', 10, 50000);
        $this->addProductToCart($buyer, $productId, 2);

        $this->browse(function (Browser $browser) use ($buyer, $plainPassword) {
            $this->loginAsBuyer($browser, $buyer, $plainPassword);

            $browser->visit('/pembeli/checkout')
                ->waitFor('#pay-button', 5)
                ->assertSee('Konfirmasi Pesanan & Pembayaran');

            // Pasang hook ringan pada window.snap.pay agar test dapat memverifikasi snap_token tanpa terblokir pop-up eksternal
            $browser->script("
                window.__capturedSnapToken = null;
                window.snap = window.snap || {};
                window.snap.pay = function(token, callbacks) {
                    window.__capturedSnapToken = token;
                };
            ");

            $browser->click('input[name="payment_method"][value="qris"]')
                ->click('#pay-button')
                ->waitUsing(15, 300, function () use ($browser) {
                    $token = $browser->script('return window.__capturedSnapToken;')[0] ?? null;
                    return is_string($token) && strlen($token) > 5;
                });

            $capturedToken = $browser->script('return window.__capturedSnapToken;')[0] ?? null;
            $this->assertNotEmpty($capturedToken, 'Snap Token Midtrans gagal dihasilkan.');
        });

        $order = Order::where('users_id_users', $buyer->id_users)->latest('id_orders')->first();
        $this->assertNotNull($order);
        $this->createdOrderIds[] = $order->id_orders;

        $this->assertDatabaseHas('payments', [
            'orders_id_orders' => $order->id_orders,
            'payment_method' => 'QRIS',
            'status' => 'pending',
        ]);
        $this->assertDatabaseMissing('carts', ['users_id_users' => $buyer->id_users]);
    }

    /**
     * TC-PAY-002 (Positif - Webhook Settlement, Potong Stok FIFO & Idempotensi):
     * Webhook 'settlement' dengan signature SHA-512 valid -> HTTP 200, payment 'paid',
     * order 'Dibayar', stok FIFO berkurang tepat 1x (idempoten), dan tampil PAID di halaman /pesanan-saya/{id}.
     */
    public function testTcPay002WebhookSettlementUpdatesStatusToPaidAndDeductsFifoStock(): void
    {
        $plainPassword = 'password123';
        $buyer = $this->createDummyBuyer('02', $plainPassword);
        [$productId, $batch] = $this->createDummyProductWithStock($buyer, '02', 10, 50000);
        [$order, $payment] = $this->createPendingDigitalOrder($buyer, $productId, 'SETTLE-02', 3, 50000);

        $grossAmount = number_format((float) $order->total_amount, 2, '.', '');
        $payload = [
            'order_id' => $order->order_number,
            'status_code' => '200',
            'gross_amount' => $grossAmount,
            'transaction_status' => 'settlement',
            'fraud_status' => 'accept',
            'transaction_id' => self::PREFIX . 'TRX-02',
            'signature_key' => $this->makeValidSignature($order->order_number, '200', $grossAmount),
        ];

        $response1 = Http::post($this->webhookUrl(), $payload);
        $this->assertSame(200, $response1->status());

        // Kirim ulang webhook yang sama untuk memastikan idempotensi (stok tidak terpotong 2x)
        $response2 = Http::post($this->webhookUrl(), $payload);
        $this->assertSame(200, $response2->status());

        $payment->refresh();
        $order->refresh();
        $batch->refresh();

        $this->assertSame('paid', $payment->status);
        $this->assertSame(self::PREFIX . 'TRX-02', $payment->payment_gateway_inv_id);
        $this->assertSame('Dibayar', $order->status_pesanan);
        $this->assertEquals(7, (float) $batch->stock);

        $this->browse(function (Browser $browser) use ($buyer, $plainPassword, $order) {
            $this->loginAsBuyer($browser, $buyer, $plainPassword);

            $browser->visit('/pesanan-saya/' . $order->id_orders)
                ->waitFor('#badge-payment', 5)
                ->assertSee($order->order_number)
                ->assertSeeIn('#badge-payment', 'PAID');
        });
    }

    /**
     * TC-PAY-003 (Positif - Webhook Expire):
     * Webhook 'expire' dengan signature valid -> HTTP 200, payment 'expired',
     * order 'Dibatalkan', stok produk tetap utuh, dan tampil EXPIRED di UI pembeli.
     */
    public function testTcPay003WebhookExpireCancelsOrderAndPreservesStock(): void
    {
        $plainPassword = 'password123';
        $buyer = $this->createDummyBuyer('03', $plainPassword);
        [$productId, $batch] = $this->createDummyProductWithStock($buyer, '03', 10, 50000);
        [$order, $payment] = $this->createPendingDigitalOrder($buyer, $productId, 'EXPIRE-03', 2, 50000);

        $grossAmount = number_format((float) $order->total_amount, 2, '.', '');
        $payload = [
            'order_id' => $order->order_number,
            'status_code' => '202',
            'gross_amount' => $grossAmount,
            'transaction_status' => 'expire',
            'signature_key' => $this->makeValidSignature($order->order_number, '202', $grossAmount),
        ];

        $response = Http::post($this->webhookUrl(), $payload);
        $this->assertSame(200, $response->status());

        $payment->refresh();
        $order->refresh();
        $batch->refresh();

        $this->assertSame('expired', $payment->status);
        $this->assertSame('Dibatalkan', $order->status_pesanan);
        $this->assertEquals(10, (float) $batch->stock);

        $this->browse(function (Browser $browser) use ($buyer, $plainPassword, $order) {
            $this->loginAsBuyer($browser, $buyer, $plainPassword);

            $browser->visit('/pesanan-saya/' . $order->id_orders)
                ->waitFor('#badge-payment', 5)
                ->assertSeeIn('#badge-payment', 'EXPIRED');
        });
    }

    /**
     * TC-PAY-004 (Positif - Webhook Cancel / Deny):
     * Webhook 'cancel' dengan signature valid -> HTTP 200, payment 'failed',
     * order 'Dibatalkan', dan stok produk tetap utuh.
     */
    public function testTcPay004WebhookCancelMarksPaymentFailedAndOrderCancelled(): void
    {
        $buyer = $this->createDummyBuyer('04');
        [$productId, $batch] = $this->createDummyProductWithStock($buyer, '04', 8, 50000);
        [$order, $payment] = $this->createPendingDigitalOrder($buyer, $productId, 'CANCEL-04', 2, 50000);

        $grossAmount = number_format((float) $order->total_amount, 2, '.', '');
        $payload = [
            'order_id' => $order->order_number,
            'status_code' => '202',
            'gross_amount' => $grossAmount,
            'transaction_status' => 'cancel',
            'signature_key' => $this->makeValidSignature($order->order_number, '202', $grossAmount),
        ];

        $response = Http::post($this->webhookUrl(), $payload);
        $this->assertSame(200, $response->status());

        $this->assertSame('failed', $payment->fresh()->status);
        $this->assertSame('Dibatalkan', $order->fresh()->status_pesanan);
        $this->assertEquals(8, (float) $batch->fresh()->stock);
    }

    /**
     * TC-PAY-005 (Negatif & Keamanan - Signature Palsu, Payload Tidak Lengkap, Order Tidak Ditemukan):
     * - signature_key salah -> HTTP 403 Forbidden (data tidak berubah).
     * - payload tidak lengkap -> HTTP 400 Bad Request.
     * - order_id tidak ada -> HTTP 404 Not Found.
     */
    public function testTcPay005WebhookRejectsInvalidSignatureIncompletePayloadAndUnknownOrder(): void
    {
        $buyer = $this->createDummyBuyer('05');
        [$productId, $batch] = $this->createDummyProductWithStock($buyer, '05', 10, 50000);
        [$order, $payment] = $this->createPendingDigitalOrder($buyer, $productId, 'SEC-05', 2, 50000);

        $grossAmount = number_format((float) $order->total_amount, 2, '.', '');

        // 1. Signature palsu -> 403 Forbidden
        $resForged = Http::post($this->webhookUrl(), [
            'order_id' => $order->order_number,
            'status_code' => '200',
            'gross_amount' => $grossAmount,
            'transaction_status' => 'settlement',
            'signature_key' => 'kunci_palsu_tidak_valid',
        ]);
        $this->assertSame(403, $resForged->status());
        $this->assertSame('pending', $payment->fresh()->status);
        $this->assertEquals(10, (float) $batch->fresh()->stock);

        // 2. Payload tidak lengkap -> 400 Bad Request
        $resBad = Http::post($this->webhookUrl(), ['order_id' => $order->order_number]);
        $this->assertSame(400, $resBad->status());

        // 3. Order tidak ditemukan dengan signature valid -> 404 Not Found
        $unknownOrderId = self::PREFIX . 'NOT-EXIST-999';
        $resNotFound = Http::post($this->webhookUrl(), [
            'order_id' => $unknownOrderId,
            'status_code' => '200',
            'gross_amount' => $grossAmount,
            'transaction_status' => 'settlement',
            'signature_key' => $this->makeValidSignature($unknownOrderId, '200', $grossAmount),
        ]);
        $this->assertSame(404, $resNotFound->status());
    }

    /**
     * TC-PAY-006 (Positif Alternatif - Checkout COD via Browser):
     * Pembeli memilih metode COD dan menekan "Buat Pesanan Sekarang" ->
     * muncul dialog konfirmasi COD, diarahkan ke /pesanan-saya/{id}, dan payment tersimpan sebagai COD pending.
     */
    public function testTcPay006CheckoutCodRedirectsToOrderDetailWithoutSnap(): void
    {
        $plainPassword = 'password123';
        $buyer = $this->createDummyBuyer('06', $plainPassword);
        [$productId] = $this->createDummyProductWithStock($buyer, '06', 10, 50000);
        $this->addProductToCart($buyer, $productId, 1);

        $this->browse(function (Browser $browser) use ($buyer, $plainPassword) {
            $this->loginAsBuyer($browser, $buyer, $plainPassword);

            $browser->visit('/pembeli/checkout')
                ->waitFor('#pay-button', 5)
                ->click('input[name="payment_method"][value="cod"]')
                ->click('#pay-button')
                ->waitForDialog(10)
                ->acceptDialog()
                ->waitFor('#badge-payment', 10)
                ->assertSee('Detail Pesanan #')
                ->assertSeeIn('#badge-payment', 'PENDING');
        });

        $order = Order::where('users_id_users', $buyer->id_users)->latest('id_orders')->first();
        $this->assertNotNull($order);
        $this->createdOrderIds[] = $order->id_orders;

        $this->assertDatabaseHas('payments', [
            'orders_id_orders' => $order->id_orders,
            'payment_method' => 'COD',
            'status' => 'pending',
        ]);
    }
}
