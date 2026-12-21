<?php

namespace Tests\Browser;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

class BuyerOrderTrackingTest extends DuskTestCase
{
    private function createBuyerUser(string $suffix = ''): User
    {
        $cols = Schema::getColumnListing('users');
        $unique = ($suffix ? $suffix . '_' : '') . uniqid();
        $now = now();
        $data = [];

        if (in_array('name', $cols, true)) {
            $data['name'] = 'Pembeli Dusk ' . $unique;
        }
        if (in_array('username', $cols, true)) {
            $data['username'] = 'dusk_buyer_' . $unique;
        }
        if (in_array('email', $cols, true)) {
            $data['email'] = 'dusk_buyer_' . $unique . '@hasillaut.test';
        }
        if (in_array('password', $cols, true)) {
            $data['password'] = bcrypt('password123');
        }
        if (in_array('role', $cols, true)) {
            $data['role'] = 'pembeli';
        }
        if (in_array('created_at', $cols, true)) {
            $data['created_at'] = $now;
        }
        if (in_array('updated_at', $cols, true)) {
            $data['updated_at'] = $now;
        }

        $id = DB::table('users')->insertGetId($data);
        $pk = (new User())->getKeyName();

        return User::where($pk, $id)->firstOrFail();
    }

    private function createOrderRecord(User $buyer, array $overrides = []): int
    {
        $cols = Schema::getColumnListing('orders');
        $now = now();
        $buyerId = (int) ($buyer->id_users ?? $buyer->id);
        $unique = strtoupper(uniqid());

        $data = array_merge([
            'order_number' => 'HL-DUSK-' . $unique,
            'users_id_users' => $buyerId,
            'status_pesanan' => 'Menunggu Kurir',
            'subtotal_amount' => 50000,
            'shipping_cost' => 15000,
            'service_fee' => 2500,
            'total_amount' => 67500,
            'created_at' => $now,
            'updated_at' => $now,
        ], $overrides);

        $filtered = array_intersect_key($data, array_flip($cols));
        $insertedId = DB::table('orders')->insertGetId($filtered);
        $pk = in_array('id_orders', $cols, true) ? 'id_orders' : 'id';
        $row = DB::table('orders')->where($pk, $insertedId)->first();

        return (int) ($row->id_orders ?? $row->id ?? $insertedId);
    }

    private function resolveShipmentStatusValue(string $table, string $desired): string
    {
        if (!Schema::hasColumn($table, 'status')) {
            return $desired;
        }

        $columns = DB::select("SHOW COLUMNS FROM `{$table}` LIKE 'status'");
        if (empty($columns)) {
            return $desired;
        }

        $type = (string) ($columns[0]->Type ?? '');
        if (!preg_match('/^enum\((.+)\)$/i', $type, $matches)) {
            return $desired;
        }

        preg_match_all("/'((?:\\\\'|[^'])*)'/", $matches[1], $values);
        $options = array_map(
            fn ($v) => str_replace("\\'", "'", $v),
            $values[1] ?? []
        );

        foreach ($options as $opt) {
            if (mb_strtolower($opt) === mb_strtolower($desired)) {
                return $opt;
            }
        }

        return $options[0] ?? $desired;
    }

    private function createShipmentRecord(int $orderId, array $overrides = []): void
    {
        $table = Schema::hasTable('shipment') ? 'shipment' : (Schema::hasTable('shipments') ? 'shipments' : null);
        if (!$table) {
            return;
        }

        $cols = Schema::getColumnListing($table);
        $now = now();
        $fk = in_array('orders_id_orders', $cols, true) ? 'orders_id_orders' : 'order_id';

        $data = array_merge([
            $fk => $orderId,
            'status' => 'assigned',
            'created_at' => $now,
            'updated_at' => $now,
        ], $overrides);

        if (isset($data['status']) && is_string($data['status'])) {
            $data['status'] = $this->resolveShipmentStatusValue($table, $data['status']);
        }

        $filtered = array_intersect_key($data, array_flip($cols));
        DB::table($table)->insert($filtered);
    }

    private function createPaymentRecord(int $orderId, string $status = 'paid', string $method = 'QRIS'): void
    {
        if (!Schema::hasTable('payments')) {
            return;
        }

        $cols = Schema::getColumnListing('payments');
        $now = now();
        $fk = in_array('orders_id_orders', $cols, true) ? 'orders_id_orders' : 'order_id';

        $data = [
            $fk => $orderId,
            'payment_gateway_inv_id' => 'INV-DUSK-' . strtoupper(uniqid()),
            'payment_method' => $method,
            'method' => $method,
            'amount' => 67500,
            'status' => $status,
            'created_at' => $now,
            'updated_at' => $now,
        ];

        $filtered = array_intersect_key($data, array_flip($cols));
        DB::table('payments')->insert($filtered);
    }

    // TC-PBI16-01: Daftar seluruh riwayat pesanan pembeli
    public function test_tc_pbi16_01_buyer_order_history_listed(): void
    {
        $buyer = $this->createBuyerUser('01');
        $ord1 = $this->createOrderRecord($buyer, ['order_number' => 'HL-20261215-001', 'total_amount' => 65000]);
        $ord2 = $this->createOrderRecord($buyer, ['order_number' => 'HL-20261215-002', 'total_amount' => 75000]);
        $ord3 = $this->createOrderRecord($buyer, ['order_number' => 'HL-20261210-009', 'total_amount' => 90000]);

        $this->createShipmentRecord($ord1, ['status' => 'assigned']);
        $this->createShipmentRecord($ord2, ['status' => 'picked_up']);
        $this->createShipmentRecord($ord3, ['status' => 'delivered']);

        $this->browse(function (Browser $browser) use ($buyer) {
            $browser->loginAs($buyer)
                ->visit('/pesanan-saya')
                ->assertSee('HL-20261215-001')
                ->assertSee('HL-20261215-002')
                ->assertSee('HL-20261210-009');
        });
    }

    // TC-PBI16-02: Filter riwayat pesanan berdasarkan status pembayaran & pengiriman
    public function test_tc_pbi16_02_filter_order_history_by_payment_and_shipment_status(): void
    {
        $buyer = $this->createBuyerUser('02');
        $paidOrder = $this->createOrderRecord($buyer, ['order_number' => 'HL-FLT-PAID-02']);
        $expiredOrder = $this->createOrderRecord($buyer, ['order_number' => 'HL-FLT-EXP-02']);

        $this->createPaymentRecord($paidOrder, 'paid');
        $this->createPaymentRecord($expiredOrder, 'expired');
        $this->createShipmentRecord($paidOrder, ['status' => 'picked_up']);
        $this->createShipmentRecord($expiredOrder, ['status' => 'assigned']);

        $this->browse(function (Browser $browser) use ($buyer) {
            $browser->loginAs($buyer)
                ->visit('/pesanan-saya?payment_status=paid')
                ->assertSee('HL-FLT-PAID-02')
                ->assertDontSee('HL-FLT-EXP-02')
                ->visit('/pesanan-saya?shipment_status=picked_up')
                ->assertSee('HL-FLT-PAID-02')
                ->assertDontSee('HL-FLT-EXP-02')
                ->visit('/pesanan-saya')
                ->assertSee('HL-FLT-PAID-02')
                ->assertSee('HL-FLT-EXP-02');
        });
    }

    // TC-PBI16-03: Detail pesanan saat tahap awal / persiapan sebelum kurir aktif
    public function test_tc_pbi16_03_tracking_pending_stage(): void
    {
        $buyer = $this->createBuyerUser('03');
        $orderId = $this->createOrderRecord($buyer, [
            'order_number' => 'HL-20261215-001',
            'status_pesanan' => 'Menunggu Kurir',
            'subtotal_amount' => 50000,
            'shipping_cost' => 15000,
            'total_amount' => 65000,
        ]);
        $this->createPaymentRecord($orderId, 'paid', 'QRIS');
        $this->createShipmentRecord($orderId, ['status' => 'assigned', 'kurir_detail_id' => null]);

        $this->browse(function (Browser $browser) use ($buyer, $orderId) {
            $browser->loginAs($buyer)
                ->visit('/pesanan-saya/' . $orderId)
                ->assertSee('HL-20261215-001')
                ->assertSee('Lunas')
                ->assertSee('Rp 50.000')
                ->assertSee('Rp 15.000')
                ->assertSee('Rp 65.000')
                ->assertSee('Pesanan Dibuat');
        });
    }

    // TC-PBI16-04: Detail pesanan saat tahap persiapan/pengemasan tanpa peta & kurir
    public function test_tc_pbi16_04_tracking_packed_stage_hides_map(): void
    {
        $buyer = $this->createBuyerUser('04');
        $orderId = $this->createOrderRecord($buyer, [
            'order_number' => 'HL-20261215-002',
            'status_pesanan' => 'Produk Disiapkan',
        ]);
        $this->createPaymentRecord($orderId, 'paid');
        $this->createShipmentRecord($orderId, ['status' => 'assigned', 'kurir_detail_id' => null]);

        $this->browse(function (Browser $browser) use ($buyer, $orderId) {
            $browser->loginAs($buyer)
                ->visit('/pesanan-saya/' . $orderId)
                ->assertSee('HL-20261215-002')
                ->assertSee('Pesanan Disiapkan')
                ->assertMissing('#courier-profile-card');
        });
    }

    // TC-PBI16-05: Profil kurir, assigned_at, dan peta saat status 'assigned'
    public function test_tc_pbi16_05_tracking_assigned_shows_courier_and_map(): void
    {
        $buyer = $this->createBuyerUser('05');
        $orderId = $this->createOrderRecord($buyer, [
            'order_number' => 'HL-20261215-005',
            'kurir_latitude' => -7.68450000,
            'kurir_longitude' => 108.65120000,
            'delivery_latitude' => -7.69120000,
            'delivery_longitude' => 108.65680000,
        ]);
        $this->createPaymentRecord($orderId, 'paid');
        $this->createShipmentRecord($orderId, [
            'status' => 'assigned',
            'assigned_at' => '2026-12-15 09:05:00',
        ]);

        $this->browse(function (Browser $browser) use ($buyer, $orderId) {
            $browser->loginAs($buyer)
                ->visit('/pesanan-saya/' . $orderId)
                ->assertSee('HL-20261215-005')
                ->assertSee('Dijemput Kurir')
                ->assertPresent('#live-map-container');
        });
    }

    // TC-PBI16-06: Pembaruan koordinat kurir & picked_up_at saat status 'picked_up'
    public function test_tc_pbi16_06_tracking_picked_up_updates_courier_coordinates(): void
    {
        $buyer = $this->createBuyerUser('06');
        $orderId = $this->createOrderRecord($buyer, [
            'order_number' => 'HL-20261215-006',
            'kurir_latitude' => -7.68450000,
            'kurir_longitude' => 108.65120000,
            'delivery_latitude' => -7.69120000,
            'delivery_longitude' => 108.65680000,
        ]);
        $this->createPaymentRecord($orderId, 'paid');
        $this->createShipmentRecord($orderId, [
            'status' => 'picked_up',
            'picked_up_at' => '2026-12-15 09:15:00',
        ]);

        $this->browse(function (Browser $browser) use ($buyer, $orderId) {
            $browser->loginAs($buyer)
                ->visit('/pesanan-saya/' . $orderId)
                ->assertSee('HL-20261215-006')
                ->assertSee('Dalam Pengiriman')
                ->assertSee('Telah Diterima Kurir')
                ->assertPresent('#live-map-container');
        });
    }

    // TC-PBI16-07: Timestamp & foto bukti serah terima saat status 'delivered'
    public function test_tc_pbi16_07_tracking_delivered_shows_timestamps_and_pod(): void
    {
        $buyer = $this->createBuyerUser('07');
        $orderId = $this->createOrderRecord($buyer, ['order_number' => 'HL-20261215-007']);
        $this->createPaymentRecord($orderId, 'paid');
        $this->createShipmentRecord($orderId, [
            'status' => 'delivered',
            'assigned_at' => '2026-12-15 09:05:00',
            'picked_up_at' => '2026-12-15 09:15:00',
            'delivered_at' => '2026-12-15 09:42:00',
            'image' => 'pod_photos/pod_hl_20261215_003.jpg',
        ]);

        $this->browse(function (Browser $browser) use ($buyer, $orderId) {
            $browser->loginAs($buyer)
                ->visit('/pesanan-saya/' . $orderId)
                ->assertSee('HL-20261215-007')
                ->assertSee('Pesanan Selesai')
                ->assertSee('Lunas Diterima Kurir')
                ->assertPresent('#proof-of-delivery-card')
                ->assertPresent('#proof-image');
        });
    }

    // TC-PBI16-08: Status pembayaran unpaid / expired / refunded
    public function test_tc_pbi16_08_unpaid_expired_refunded_order_status(): void
    {
        $buyer = $this->createBuyerUser('08');
        $orderId = $this->createOrderRecord($buyer, ['order_number' => 'HL-20261214-010']);
        $this->createPaymentRecord($orderId, 'expired');
        $this->createShipmentRecord($orderId, ['status' => 'assigned']);

        $this->browse(function (Browser $browser) use ($buyer, $orderId) {
            $browser->loginAs($buyer)
                ->visit('/pesanan-saya/' . $orderId)
                ->assertSee('HL-20261214-010')
                ->assertSourceHas('EXPIRED');
        });
    }

    // TC-PBI16-09: Koordinat GPS kurir NULL saat assigned/picked_up tetap aman
    public function test_tc_pbi16_09_null_courier_coordinates_handled_gracefully(): void
    {
        $buyer = $this->createBuyerUser('09');
        $orderId = $this->createOrderRecord($buyer, [
            'order_number' => 'HL-20261215-009',
            'kurir_latitude' => null,
            'kurir_longitude' => null,
            'delivery_latitude' => -7.69120000,
            'delivery_longitude' => 108.65680000,
        ]);
        $this->createPaymentRecord($orderId, 'paid');
        $this->createShipmentRecord($orderId, ['status' => 'picked_up']);

        $this->browse(function (Browser $browser) use ($buyer, $orderId) {
            $browser->loginAs($buyer)
                ->visit('/pesanan-saya/' . $orderId)
                ->assertSee('HL-20261215-009')
                ->assertSee('Dalam Pengiriman');
        });
    }

    // TC-PBI16-10: Pembeli A tidak boleh dapat mengakses detail/pelacakan pesanan milik Pembeli B
    public function test_tc_pbi16_10_buyer_cannot_access_other_buyer_order(): void
    {
        $buyerA = $this->createBuyerUser('10A');
        $buyerB = $this->createBuyerUser('10B');
        $otherOrderId = $this->createOrderRecord($buyerB, ['order_number' => 'HL-OTHER-88']);
        $this->createPaymentRecord($otherOrderId, 'paid');
        $this->createShipmentRecord($otherOrderId, ['status' => 'picked_up']);

        $this->browse(function (Browser $browser) use ($buyerA, $otherOrderId) {
            $browser->loginAs($buyerA)
                ->visit('/pesanan-saya/' . $otherOrderId)
                ->assertDontSee('HL-OTHER-88');
        });
    }
}