<?php

namespace Tests\Browser;

use App\Models\Category;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Models\Product;
use App\Models\Shipment;
use App\Models\User;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

class Pbi07OrderMonitoringTest extends DuskTestCase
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

    protected function seedMonitoringOrders(): array
    {
        $buyer = User::first();
        $category = Category::firstOrCreate(['name' => 'Ikan Segar Laut']);
        $product = Product::firstOrCreate(
            ['name' => 'Ikan Gurame Segar'],
            [
                'categories_id_categories' => $category->id_categories,
                'price' => 65000,
                'max_storage_days' => 5,
                'image' => 'products/dusk_default.png',
                'description' => 'Ikan gurame segar kolam air deras.',
            ]
        );

        $activeOrder = Order::create([
            'users_id_users' => $buyer->id_users,
            'order_number' => 'ORD-MON-AKTIF-' . rand(100, 999),
            'subtotal_amount' => 130000,
            'shipping_cost' => 15000,
            'total_amount' => 145000,
            'status_pesanan' => 'Sedang Dikirim',
        ]);

        OrderItem::create([
            'orders_id_orders' => $activeOrder->id_orders,
            'product_id_product' => $product->id_product,
            'quantity' => 2.00,
            'price' => 65000,
        ]);

        Payment::create([
            'orders_id_orders' => $activeOrder->id_orders,
            'amount' => 145000,
            'payment_method' => 'qris',
            'status' => 'paid',
            'payment_gateway_inv_id' => 'INV-MON-' . $activeOrder->id_orders,
        ]);

        Shipment::create([
            'orders_id_orders' => $activeOrder->id_orders,
            'status' => 'picked_up',
            'assigned_at' => now()->subHour(),
            'picked_up_at' => now()->subMinutes(30),
            'delivered_at' => now()->addHour(),
        ]);

        $completedOrder = Order::create([
            'users_id_users' => $buyer->id_users,
            'order_number' => 'ORD-MON-SELESAI-' . rand(100, 999),
            'subtotal_amount' => 65000,
            'shipping_cost' => 15000,
            'total_amount' => 80000,
            'status_pesanan' => 'Selesai',
        ]);

        OrderItem::create([
            'orders_id_orders' => $completedOrder->id_orders,
            'product_id_product' => $product->id_product,
            'quantity' => 1.00,
            'price' => 65000,
        ]);

        Payment::create([
            'orders_id_orders' => $completedOrder->id_orders,
            'amount' => 80000,
            'payment_method' => 'cod',
            'status' => 'paid',
            'payment_gateway_inv_id' => 'INV-MON-' . $completedOrder->id_orders,
        ]);

        Shipment::create([
            'orders_id_orders' => $completedOrder->id_orders,
            'status' => 'delivered',
            'assigned_at' => now()->subHours(4),
            'picked_up_at' => now()->subHours(3),
            'delivered_at' => now()->subHour(),
        ]);

        return [$activeOrder, $completedOrder, $buyer];
    }

    /**
     * TC-PBI07-001: [Normal] Menampilkan seluruh tabel rekapitulasi operasional & histori pergerakan
     */
    public function test_tc_pbi07_001_displays_operational_order_monitoring_list(): void
    {
        [$activeOrder, $completedOrder, $buyer] = $this->seedMonitoringOrders();

        $this->browse(function (Browser $browser) use ($activeOrder, $completedOrder, $buyer) {
            $this->loginAsAdmin($browser);

            $browser->visit('/admin/monitoring-pesanan')
                ->pause(1500)
                ->assertSee($activeOrder->order_number)
                ->assertSee($completedOrder->order_number)
                ->assertSee($buyer->name)
                ->pause(1500);
        });
    }

    /**
     * TC-PBI07-002: [Normal] Menyaring daftar pesanan berdasarkan status "Sedang Dikirim"
     */
    public function test_tc_pbi07_002_filter_orders_by_sedang_dikirim_status(): void
    {
        [$activeOrder, $completedOrder] = $this->seedMonitoringOrders();

        $this->browse(function (Browser $browser) use ($activeOrder, $completedOrder) {
            $this->loginAsAdmin($browser);

            $browser->visit('/admin/monitoring-pesanan?status=' . urlencode('Sedang Dikirim'))
                ->pause(1500)
                ->assertSee($activeOrder->order_number)
                ->assertDontSee($completedOrder->order_number)
                ->pause(1500);
        });
    }

    /**
     * TC-PBI07-003: [Exception] Mencari nomor pesanan (#ORD-99999999) yang tidak terdaftar
     */
    public function test_tc_pbi07_003_search_unregistered_order_number(): void
    {
        $this->browse(function (Browser $browser) {
            $this->loginAsAdmin($browser);

            $browser->visit('/admin/monitoring-pesanan?search=' . urlencode('#ORD-99999999'))
                ->pause(1500)
                ->assertDontSee('#ORD-99999999')
                ->pause(1500);
        });
    }

    /**
     * TC-PBI07-004: [Exception] Filter rentang tanggal awal (2026-10-30) > tanggal akhir (2026-10-01)
     */
    public function test_tc_pbi07_004_invalid_date_range_start_greater_than_end(): void
    {
        $this->browse(function (Browser $browser) {
            $this->loginAsAdmin($browser);

            $browser->visit('/admin/monitoring-pesanan?start_date=2026-10-30&end_date=2026-10-01')
                ->pause(1500)
                ->assertSee('Monitoring')
                ->pause(1500);
        });
    }
}