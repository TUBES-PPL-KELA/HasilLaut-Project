<?php

namespace Tests\Browser;

use App\Models\Category;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Models\Product;
use App\Models\User;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

class Pbi05OrderPackingTest extends DuskTestCase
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

    protected function seedOrderScenario(string $method = 'bank_transfer', string $paymentStatus = 'paid', string $orderStatus = 'Dibayar'): Order
    {
        $buyer = User::first();
        $category = Category::firstOrCreate(['name' => 'Ikan Segar Laut']);
        $product = Product::firstOrCreate(
            ['name' => 'Ikan Tuna Sirip Kuning'],
            [
                'categories_id_categories' => $category->id_categories,
                'price' => 95000,
                'max_storage_days' => 7,
                'image' => 'products/dusk_default.png',
                'description' => 'Tuna segar potongan fillet.',
            ]
        );

        $subtotal = 190000;
        $shipping = 15000;
        $total = $subtotal + $shipping;

        $order = Order::create([
            'users_id_users' => $buyer->id_users,
            'order_number' => 'ORD-DUSK-' . strtoupper($method) . '-' . rand(1000, 9999),
            'subtotal_amount' => $subtotal,
            'shipping_cost' => $shipping,
            'total_amount' => $total,
            'status_pesanan' => $orderStatus,
        ]);

        OrderItem::create([
            'orders_id_orders' => $order->id_orders,
            'product_id_product' => $product->id_product,
            'quantity' => 2.00,
            'price' => 95000,
        ]);

        Payment::create([
            'orders_id_orders' => $order->id_orders,
            'amount' => $total,
            'payment_method' => $method,
            'status' => $paymentStatus,
            'payment_gateway_inv_id' => 'INV-DUSK-' . $order->id_orders,
        ]);

        return $order;
    }

    /**
     * TC-PBI05-001: [Normal] Memperbarui status pesanan berbayar menjadi "produk_disiapkan"
     */
    public function test_tc_pbi05_001_paid_order_can_be_marked_as_packed(): void
    {
        $order = $this->seedOrderScenario('bank_transfer', 'paid', 'Dibayar');

        $this->browse(function (Browser $browser) use ($order) {
            $this->loginAsAdmin($browser);

            $browser->visit('/admin/pesanan-masuk')
                ->pause(1200)
                ->visit("/admin/pesanan-masuk/{$order->id_orders}/packing")
                ->pause(1200)
                ->assertSee($order->order_number)
                ->check('input[value="timbang"]')
                ->pause(700)
                ->check('input[value="bersih"]')
                ->pause(700)
                ->check('input[value="pendingin"]')
                ->pause(700)
                ->check('input[value="label"]')
                ->pause(800)
                ->type('#packing_note', 'Sudah diberi 2 gel ice pack.')
                ->pause(1000)
                ->press('#btnTandaiDisiapkan')
                ->waitForText('produk_disiapkan', 15)
                ->pause(1500)
                ->assertSee('Status: produk_disiapkan')
                ->pause(1500);
        });
    }

    /**
     * TC-PBI05-002: [Normal] Memeriksa rincian item belanjaan pesanan masuk
     */
    public function test_tc_pbi05_002_displays_complete_order_items_and_notes(): void
    {
        $order = $this->seedOrderScenario('qris', 'paid', 'Dibayar');

        $this->browse(function (Browser $browser) use ($order) {
            $this->loginAsAdmin($browser);

            $browser->visit("/admin/pesanan-masuk/{$order->id_orders}/packing")
                ->pause(1500)
                ->assertSee('Rincian Item Belanjaan')
                ->assertSee('Ikan Tuna Sirip Kuning')
                ->assertSee('Berat: 2.00 kg')
                ->assertSee('Catatan Khusus Pembeli')
                ->assertSee('Cold Chain Packaging Checklist')
                ->pause(1500);
        });
    }

    /**
     * TC-PBI05-003: [Exception] Pesanan non-COD berstatus "Pending" mengunci tombol pengemasan
     */
    public function test_tc_pbi05_003_non_cod_pending_order_disables_packing_button(): void
    {
        $order = $this->seedOrderScenario('bank_transfer', 'pending', 'Pending');

        $this->browse(function (Browser $browser) use ($order) {
            $this->loginAsAdmin($browser);

            $browser->visit("/admin/pesanan-masuk/{$order->id_orders}/packing")
                ->pause(1500)
                ->assertSee('Status Pesanan: Pending (Belum Dibayar)')
                ->assertDisabled('#btnTandaiDisiapkan')
                ->assertDisabled('input[value="timbang"]')
                ->pause(1500);
        });
    }

    /**
     * TC-PBI05-004: [Exception] Memperbarui status pengemasan saat koneksi jaringan terputus
     */
    public function test_tc_pbi05_004_shows_error_when_client_offline(): void
    {
        $order = $this->seedOrderScenario('bank_transfer', 'paid', 'Dibayar');

        $this->browse(function (Browser $browser) use ($order) {
            $this->loginAsAdmin($browser);

            $browser->visit("/admin/pesanan-masuk/{$order->id_orders}/packing")
                ->pause(1200)
                ->check('input[value="timbang"]')
                ->pause(600)
                ->check('input[value="bersih"]')
                ->pause(600)
                ->check('input[value="pendingin"]')
                ->pause(600)
                ->check('input[value="label"]')
                ->pause(800)
                ->script("Object.defineProperty(navigator, 'onLine', { get: () => false });");

            $browser->press('#btnTandaiDisiapkan')
                ->pause(1000)
                ->acceptDialog()
                ->pause(1500)
                ->assertSee('Gagal memperbarui status pesanan')
                ->pause(1500);
        });
    }

}