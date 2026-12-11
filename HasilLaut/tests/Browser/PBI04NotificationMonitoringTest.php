<?php

namespace Tests\Browser;

use App\Models\Order;
use App\Models\Payment;
use App\Models\PembeliDetail;
use App\Models\Shipment;
use App\Models\User;
use App\Services\AdminOrderNotificationService;
use Illuminate\Support\Facades\Schema;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

class PBI04NotificationMonitoringTest extends DuskTestCase
{
    protected User $admin;
    protected User $buyerUser;
    protected Order $order;

    protected function setUp(): void
    {
        parent::setUp();

        $suffix = uniqid();
        $this->admin = $this->createTestUser('admin_notif_' . $suffix, 'Admin Hub Test', 'admin');
        $this->buyerUser = $this->createTestUser('buyer_notif_' . $suffix, 'Hilya Shafwa Najla Abadi', 'pembeli');

        if (Schema::hasTable('pembeli_detail')) {
            $buyerData = [];
            $cols = Schema::getColumnListing('pembeli_detail');

            if (in_array('users_id_users', $cols, true)) {
                $buyerData['users_id_users'] = $this->buyerUser->getKey();
            }
            if (in_array('name', $cols, true)) {
                $buyerData['name'] = 'Hilya Shafwa Najla Abadi';
            }
            if (in_array('address', $cols, true)) {
                $buyerData['address'] = 'Jl. Pantai Barat No. 10, Pangandaran';
            }

            if (!empty($buyerData)) {
                PembeliDetail::create($buyerData);
            }
        }

        $this->order = Order::create([
            'order_number' => 'ORD-20261201-TEST01',
            'is_pangandaran_area' => 1,
            'subtotal_amount' => 77000,
            'shipping_cost' => 0,
            'total_amount' => 77000,
            'users_id_users' => $this->buyerUser->getKey(),
        ]);

        if (Schema::hasTable('payments')) {
            Payment::create([
                'orders_id_orders' => $this->order->id_orders,
                'payment_method' => 'QRIS',
                'amount' => 77000,
                'status' => 'pending',
                'payment_gateway_inv_id' => '-',
            ]);
        }

        if (Schema::hasTable('shipment')) {
            Shipment::create([
                'status' => 'assigned',
                'assigned_at' => null,
                'picked_up_at' => null,
                'delivered_at' => null,
                'orders_id_orders' => $this->order->id_orders,
            ]);
        }
    }

    protected function createTestUser(string $username, string $name, string $role): User
    {
        $data = [
            'name' => $name,
            'username' => $username,
            'password' => bcrypt('password123'),
        ];

        if (Schema::hasColumn('users', 'email')) {
            $data['email'] = $username . '@hasillaut.test';
        }
        if (Schema::hasColumn('users', 'role')) {
            $data['role'] = $role;
        }

        return User::create($data);
    }

    /**
     * TC-NOTIF-001: Memantau daftar pesanan masuk terbaru & pemberitahuan notifikasi di beranda admin
     */
    public function test_tc_notif_001_memantau_daftar_pesanan_masuk_dan_notifikasi_di_beranda_admin(): void
    {
        if (class_exists(AdminOrderNotificationService::class)) {
            app(AdminOrderNotificationService::class)->notifyNewOrder($this->order);
        }

        $this->browse(function (Browser $browser) {
            $browser->loginAs($this->admin)
                ->visit('/admin/pesanan-masuk')
                ->assertSee('Manajemen Pesanan Masuk & Operasional Hub')
                ->assertSee('ORD-20261201-TEST01')
                ->assertSee('Hilya Shafwa Najla Abadi')
                ->assertSee('Rp 77.000');
        });
    }

    /**
     * TC-NOTIF-002: Navigasi dari notifikasi atau item Pesanan Masuk Terbaru ke detail pesanan
     */
    public function test_tc_notif_002_navigasi_dari_notifikasi_atau_daftar_ke_detail_pesanan(): void
    {
        $this->browse(function (Browser $browser) {
            $browser->loginAs($this->admin)
                ->visit('/admin/pesanan-masuk?selected=' . $this->order->id_orders)
                ->assertSee('ORD-20261201-TEST01')
                ->assertSee('Hilya Shafwa Najla Abadi')
                ->assertSee('QRIS');
        });
    }

    /**
     * TC-NOTIF-003: Menerima notifikasi adaptif saat ada transaksi/pembayaran baru dari pembeli
     */
    public function test_tc_notif_003_menerima_notifikasi_saat_ada_transaksi_baru_dari_pembeli(): void
    {
        if (class_exists(AdminOrderNotificationService::class)) {
            app(AdminOrderNotificationService::class)->notifyPaymentReceived($this->order);
        }

        $this->assertDatabaseHas('notifications', [
            'notifiable_id' => $this->admin->getKey(),
        ]);

        $this->browse(function (Browser $browser) {
            $browser->loginAs($this->admin)
                ->visit('/admin/pesanan-masuk?selected=' . $this->order->id_orders)
                ->assertSee('ORD-20261201-TEST01');
        });
    }

    /**
     * TC-NOTIF-004: Memantau daftar pesanan masuk saat belum ada pesanan baru
     */
    public function test_tc_notif_004_memantau_daftar_pesanan_masuk_saat_belum_ada_pesanan_baru(): void
    {
        $this->order->delete();

        $this->browse(function (Browser $browser) {
            $browser->loginAs($this->admin)
                ->visit('/admin/pesanan-masuk')
                ->assertSee('Manajemen Pesanan Masuk & Operasional Hub');
        });
    }

    /**
     * TC-NOTIF-005: Membuka tautan detail pesanan dari notifikasi dengan ID pesanan yang tidak ada
     */
    public function test_tc_notif_005_membuka_tautan_detail_pesanan_dengan_id_tidak_ada(): void
    {
        $this->browse(function (Browser $browser) {
            $browser->loginAs($this->admin)
                ->visit('/admin/pesanan-masuk?selected=999999')
                ->waitFor('#error-popup-modal')
                ->assertSee('Pesanan dengan ID #999999 tidak ditemukan. Menampilkan pesanan aktif default.');
        });
    }
}