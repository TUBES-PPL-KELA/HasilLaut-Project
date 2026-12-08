<?php

namespace Tests\Browser;

use App\Models\User;
use App\Models\Order;
use App\Models\Shipment;
use App\Models\KurirDetail;
use Illuminate\Support\Facades\Hash;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

class BuyerOrderTrackingTest extends DuskTestCase
{
    protected function tearDown(): void
    {
        Shipment::whereHas('order', fn($q) => $q->where('order_number', 'like', 'ORD-HAS16-%'))->delete();
        Order::where('order_number', 'like', 'ORD-HAS16-%')->delete();
        KurirDetail::where('vehicle_number', 'Z 1234 AB')->delete();
        User::where('username', 'like', 'has16_%')->delete();

        parent::tearDown();
    }

    /**
     * Test 1: Pembeli melihat riwayat pesanan & menggunakan filter status pembayaran
     */
    public function test_buyer_can_view_and_filter_order_history()
    {
        $buyer = User::create([
            'name' => 'Pembeli Test 1',
            'username' => 'has16_buyer1',
            'password' => Hash::make('password123'),
            'role' => 'pembeli',
        ]);

        $orderPaid = Order::create([
            'order_number' => 'ORD-HAS16-001',
            'is_pangandaran_area' => true,
            'subtotal_amount' => 100000,
            'shipping_cost' => 15000,
            'total_amount' => 115000,
            'status_pesanan' => 'paid',
            'users_id_users' => $buyer->id_users,
        ]);
        Shipment::create([
            'status' => null,
            'orders_id_orders' => $orderPaid->id_orders,
        ]);

        $orderUnpaid = Order::create([
            'order_number' => 'ORD-HAS16-002',
            'is_pangandaran_area' => true,
            'subtotal_amount' => 50000,
            'shipping_cost' => 10000,
            'total_amount' => 60000,
            'status_pesanan' => 'unpaid',
            'users_id_users' => $buyer->id_users,
        ]);
        Shipment::create([
            'status' => null,
            'orders_id_orders' => $orderUnpaid->id_orders,
        ]);

        $this->browse(function (Browser $browser) use ($buyer) {
            $browser->loginAs($buyer)
                ->visit('/pesanan-saya')
                ->pause(2500) // Jeda 2,5 detik melihat semua daftar pesanan
                ->assertSee('ORD-HAS16-001')
                ->assertSee('ORD-HAS16-002')
                ->select('#payment_status', 'paid')
                ->pause(1500) // Jeda 1,5 detik setelah memilih dropdown filter
                ->click('#btn-filter')
                ->pause(2500) // Jeda 2,5 detik melihat hasil setelah difilter
                ->assertSee('ORD-HAS16-001')
                ->assertDontSee('ORD-HAS16-002');
        });
    }

    /**
     * Test 2: Saat status pending/packed, peta & info kurir disembunyikan, muncul estimasi Hub
     */
    public function test_map_and_courier_hidden_when_status_is_packed()
    {
        $buyer = User::create([
            'name' => 'Pembeli Test 2',
            'username' => 'has16_buyer2',
            'password' => Hash::make('password123'),
            'role' => 'pembeli',
        ]);

        $order = Order::create([
            'order_number' => 'ORD-HAS16-PACKED',
            'is_pangandaran_area' => true,
            'subtotal_amount' => 80000,
            'shipping_cost' => 10000,
            'total_amount' => 90000,
            'status_pesanan' => 'paid',
            'users_id_users' => $buyer->id_users,
        ]);
        Shipment::create([
            'status' => null,
            'orders_id_orders' => $order->id_orders,
        ]);

        $this->browse(function (Browser $browser) use ($buyer, $order) {
            $browser->loginAs($buyer)
                ->visit('/pesanan-saya/' . $order->id_orders)
                ->pause(3000) // Jeda 3 detik melihat tampilan Estimasi Persiapan di Hub
                ->assertVisible('#hub-preparation-info')
                ->assertMissing('#courier-profile-card')
                ->assertMissing('#live-map-container');
        });
    }

    /**
     * Test 3: Saat status assigned/picked_up, profil kurir & peta pelacakan muncul
     */
    public function test_courier_info_and_live_map_visible_when_picked_up()
    {
        $buyer = User::create([
            'name' => 'Pembeli Test 3',
            'username' => 'has16_buyer3',
            'password' => Hash::make('password123'),
            'role' => 'pembeli',
        ]);

        $kurirUser = User::create([
            'name' => 'Budi Santoso',
            'username' => 'has16_kurir1',
            'password' => Hash::make('password123'),
            'role' => 'kurir',
        ]);

        $kurir = KurirDetail::create([
            'vehicle_number' => 'Z 1234 AB',
            'phone_number' => '081234567890',
            'status' => 'busy',
            'users_id_users' => $kurirUser->id_users,
        ]);

        $order = Order::create([
            'order_number' => 'ORD-HAS16-TRACK',
            'is_pangandaran_area' => true,
            'subtotal_amount' => 120000,
            'shipping_cost' => 15000,
            'total_amount' => 135000,
            'status_pesanan' => 'paid',
            'kurir_latitude' => -7.69000000,
            'kurir_longitude' => 108.65500000,
            'users_id_users' => $buyer->id_users,
        ]);

        Shipment::create([
            'status' => 'picked_up',
            'assigned_at' => now()->subMinutes(20),
            'picked_up_at' => now()->subMinutes(5),
            'orders_id_orders' => $order->id_orders,
            'kurir_detail_id' => $kurir->id_kurir_detail,
        ]);

        $this->browse(function (Browser $browser) use ($buyer, $order) {
            $browser->loginAs($buyer)
                ->visit('/pesanan-saya/' . $order->id_orders)
                ->pause(4000) // Jeda 4 detik agar tile peta Leaflet termuat penuh & terlihat jelas
                ->assertVisible('#courier-profile-card')
                ->assertSee('Budi Santoso')
                ->assertSee('Z 1234 AB')
                ->assertSee('081234567890')
                ->assertVisible('#live-map-container');
        });
    }

    /**
     * Test 4: Saat status delivered, bukti serah terima barang tampil & peta disembunyikan
     */
    public function test_proof_of_delivery_visible_when_delivered()
    {
        $buyer = User::create([
            'name' => 'Pembeli Test 4',
            'username' => 'has16_buyer4',
            'password' => Hash::make('password123'),
            'role' => 'pembeli',
        ]);

        $order = Order::create([
            'order_number' => 'ORD-HAS16-DONE',
            'is_pangandaran_area' => true,
            'subtotal_amount' => 150000,
            'shipping_cost' => 15000,
            'total_amount' => 165000,
            'status_pesanan' => 'paid',
            'users_id_users' => $buyer->id_users,
        ]);

        Shipment::create([
            'status' => 'delivered',
            'assigned_at' => now()->subHours(2),
            'picked_up_at' => now()->subHour(),
            'delivered_at' => now(),
            'image' => 'proofs/bukti-terima-001.jpg',
            'orders_id_orders' => $order->id_orders,
        ]);

        $this->browse(function (Browser $browser) use ($buyer, $order) {
            $browser->loginAs($buyer)
                ->visit('/pesanan-saya/' . $order->id_orders)
                ->pause(3000) // Jeda 3 detik melihat tampilan Bukti Serah Terima Barang
                ->assertVisible('#proof-of-delivery-card')
                ->assertMissing('#live-map-container');
        });
    }
}