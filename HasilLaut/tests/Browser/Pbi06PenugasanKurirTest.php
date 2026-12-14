<?php

namespace Tests\Browser;

use App\Models\KurirDetail;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Shipment;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

/**
 * Strategi Pengujian E2E (Black-Box) — PBI-06: Penugasan Kurir Internal Berbasis Ketersediaan
 *
 * Equivalence Partitioning & Kondisi Batas:
 * 1. Partisi Valid (Penugasan Baru): Order 'Produk Disiapkan' + kurir 'available' -> shipment 'assigned', kurir 'busy', order 'Menunggu Kurir'.
 * 2. Kondisi Batas (0 Kurir Tersedia): Seluruh kurir 'busy'/'offline' -> muncul banner peringatan & dropdown #kurir_detail_id disabled.
 * 3. Partisi Valid (Batalkan Penugasan): Order 'Menunggu Kurir' (assigned) dibatalkan via dialog confirm -> order kembali 'Produk Disiapkan', kurir kembali 'available'.
 * 4. Partisi Valid (Ganti Kurir): Order 'Menunggu Kurir' dialihkan dari Kurir A ke Kurir B -> Kurir A kembali 'available', Kurir B menjadi 'busy'.
 * 5. Kondisi Batas (Status Terkunci / PBI-20): Order sudah 'Sedang Dikirim' (picked_up) -> panel tampil read-only, dropdown & tombol penugasan tidak tersedia.
 */
class Pbi06PenugasanKurirTest extends DuskTestCase
{
    private const PREFIX = 'DUSK-PBI06-';

    /** @var array<int> */
    private array $createdUserIds = [];

    /** @var array<int> */
    private array $createdKurirDetailIds = [];

    /** @var array<int> */
    private array $createdOrderIds = [];

    /** @var array<int> */
    private array $createdPaymentIds = [];

    /** @var array<int> */
    private array $createdShipmentIds = [];

    /** @var array<array{id_kurir_detail: int, status: string}> */
    private array $originalAvailableCouriers = [];

    protected function setUp(): void
    {
        parent::setUp();
        $this->cleanupTestData();
    }

    protected function tearDown(): void
    {
        $this->restoreOriginalAvailableCouriers();
        $this->cleanupTestData();
        parent::tearDown();
    }

    private function restoreOriginalAvailableCouriers(): void
    {
        foreach ($this->originalAvailableCouriers as $row) {
            DB::table('kurir_detail')
                ->where('id_kurir_detail', $row['id_kurir_detail'])
                ->update(['status' => $row['status']]);
        }
        $this->originalAvailableCouriers = [];
    }

    private function cleanupTestData(): void
    {
        $prefixLike = self::PREFIX . '%';

        $orderIds = DB::table('orders')
            ->where('order_number', 'like', $prefixLike)
            ->pluck('id_orders')
            ->merge($this->createdOrderIds)
            ->unique()
            ->values()
            ->all();

        $userIds = DB::table('users')
            ->where('username', 'like', $prefixLike)
            ->pluck('id_users')
            ->merge($this->createdUserIds)
            ->unique()
            ->values()
            ->all();

        $kurirDetailIds = DB::table('kurir_detail')
            ->whereIn('users_id_users', $userIds)
            ->pluck('id_kurir_detail')
            ->merge($this->createdKurirDetailIds)
            ->unique()
            ->values()
            ->all();

        if (!empty($orderIds)) {
            DB::table('shipment')->whereIn('orders_id_orders', $orderIds)->delete();
            DB::table('payments')->whereIn('orders_id_orders', $orderIds)->delete();
            DB::table('orders')->whereIn('id_orders', $orderIds)->delete();
        }

        if (!empty($this->createdShipmentIds)) {
            DB::table('shipment')->whereIn('id_shipment', $this->createdShipmentIds)->delete();
        }

        if (!empty($this->createdPaymentIds)) {
            DB::table('payments')->whereIn('id_payments', $this->createdPaymentIds)->delete();
        }

        if (!empty($kurirDetailIds)) {
            DB::table('shipment')->whereIn('kurir_detail_id', $kurirDetailIds)->delete();
            DB::table('kurir_detail')->whereIn('id_kurir_detail', $kurirDetailIds)->delete();
        }

        if (!empty($userIds)) {
            if (Schema::hasTable('notifications')) {
                DB::table('notifications')
                    ->where('notifiable_type', User::class)
                    ->whereIn('notifiable_id', $userIds)
                    ->delete();
            }
            DB::table('users')->whereIn('id_users', $userIds)->delete();
        }

        $this->createdUserIds = [];
        $this->createdKurirDetailIds = [];
        $this->createdOrderIds = [];
        $this->createdPaymentIds = [];
        $this->createdShipmentIds = [];
    }

    private function createDummyUser(string $role, string $suffix, string $plainPassword = 'password123'): User
    {
        $user = new User();
        $user->name = self::PREFIX . strtoupper($role) . '-' . $suffix;
        $user->username = self::PREFIX . $role . '-' . $suffix;
        $user->password = Hash::make($plainPassword);
        $user->role = $role;
        $user->save();

        $this->createdUserIds[] = $user->id_users;

        return $user;
    }

    private function createDummyCourier(string $status, string $suffix): KurirDetail
    {
        $user = $this->createDummyUser('kurir', $suffix);

        $kurir = new KurirDetail();
        $kurir->vehicle_number = 'Z ' . rand(1000, 9999) . ' DSK';
        $kurir->phone_number = '08130000' . rand(1000, 9999);
        $kurir->status = $status;
        $kurir->users_id_users = $user->id_users;
        $kurir->save();

        $this->createdKurirDetailIds[] = $kurir->id_kurir_detail;

        return $kurir;
    }

    private function createDummyOrderWithPayment(
        User $pembeli,
        string $suffix,
        string $paymentMethod,
        string $paymentStatus,
        string $orderStatus = 'Produk Disiapkan'
    ): Order {
        $order = new Order();
        $order->order_number = self::PREFIX . 'ORD-' . $suffix;
        $order->is_pangandaran_area = 1;
        $order->subtotal_amount = 75000;
        $order->shipping_cost = 10000;
        $order->total_amount = 85000;
        $order->users_id_users = $pembeli->id_users;
        $order->status_pesanan = $orderStatus;
        $order->save();

        $this->createdOrderIds[] = $order->id_orders;

        $payment = new Payment();
        $payment->payment_gateway_inv_id = self::PREFIX . 'INV-' . $suffix;
        $payment->payment_method = $paymentMethod;
        $payment->amount = 85000;
        $payment->status = $paymentStatus;
        $payment->orders_id_orders = $order->id_orders;
        $payment->save();

        $this->createdPaymentIds[] = $payment->id_payments;

        return $order;
    }

    private function loginAsAdmin(Browser $browser, User $admin, string $plainPassword): void
    {
        $browser->driver->manage()->deleteAllCookies();

        $browser->visit('/login')
            ->waitFor('input[name="username"]', 5)
            ->type('username', $admin->username)
            ->type('password', $plainPassword)
            ->press('button[type="submit"]')
            ->waitForLocation('/admin/dashboard', 10);
    }

    /**
     * TC-01 (Positif):
     * Admin menugaskan kurir 'available' melalui halaman /admin/penugasan-kurir
     * untuk pesanan berstatus 'Produk Disiapkan'.
     */
    public function testTc01AdminAssignsAvailableCourierViaBrowser(): void
    {
        $plainPassword = 'password123';
        $admin = $this->createDummyUser('admin', '01', $plainPassword);
        $pembeli = $this->createDummyUser('pembeli', '01');
        $courier = $this->createDummyCourier('available', '01');
        $courierUser = User::findOrFail($courier->users_id_users);

        $order = $this->createDummyOrderWithPayment($pembeli, 'PAID-01', 'QRIS', 'paid', 'Produk Disiapkan');

        $this->browse(function (Browser $browser) use ($admin, $plainPassword, $order, $courier, $courierUser) {
            $this->loginAsAdmin($browser, $admin, $plainPassword);

            $browser->visit('/admin/penugasan-kurir?tab=all&selected=' . $order->id_orders)
                ->waitFor('#kurir_detail_id', 5)
                ->assertSee($order->order_number)
                ->select('#kurir_detail_id', (string) $courier->id_kurir_detail)
                ->press('Tugaskan Kurir')
                ->waitForText('berhasil ditugaskan', 10);

            $browser->assertSee("Kurir {$courierUser->name} berhasil ditugaskan untuk pesanan {$order->order_number}.")
                ->assertSee("Kurir: {$courierUser->name} (On Duty)");
        });

        $courier->refresh();
        $order->refresh();

        $this->assertSame('busy', $courier->status);
        $this->assertSame('Menunggu Kurir', $order->status_pesanan);
        $this->assertDatabaseHas('shipment', [
            'orders_id_orders' => $order->id_orders,
            'kurir_detail_id' => $courier->id_kurir_detail,
            'status' => 'assigned',
        ]);
    }

    /**
     * TC-02 (Negatif):
     * Jika tidak ada kurir berstatus 'available', muncul peringatan dan dropdown kurir nonaktif (disabled).
     */
    public function testTc02AllCouriersBusyShowsWarningAndDisablesDropdown(): void
    {
        $plainPassword = 'password123';
        $admin = $this->createDummyUser('admin', '02', $plainPassword);
        $pembeli = $this->createDummyUser('pembeli', '02');
        $busyCourier = $this->createDummyCourier('busy', '02');
        $order = $this->createDummyOrderWithPayment($pembeli, 'COD-02', 'COD', 'pending', 'Produk Disiapkan');

        $existingAvailables = DB::table('kurir_detail')
            ->where('status', 'available')
            ->get(['id_kurir_detail', 'status']);

        foreach ($existingAvailables as $row) {
            $this->originalAvailableCouriers[] = [
                'id_kurir_detail' => (int) $row->id_kurir_detail,
                'status' => (string) $row->status,
            ];
        }

        DB::table('kurir_detail')
            ->where('status', 'available')
            ->update(['status' => 'busy']);

        $this->browse(function (Browser $browser) use ($admin, $plainPassword, $order) {
            $this->loginAsAdmin($browser, $admin, $plainPassword);

            $browser->visit('/admin/penugasan-kurir?tab=all&selected=' . $order->id_orders)
                ->waitFor('#kurir_detail_id', 5)
                ->assertSee($order->order_number)
                ->assertSee('Semua kurir internal sedang bertugas atau offline')
                ->assertSee('-- Tidak ada kurir tersedia saat ini --')
                ->assertDisabled('#kurir_detail_id');
        });

        $busyCourier->refresh();
        $this->assertSame('busy', $busyCourier->status);
    }

    /**
     * TC-03 (Positif):
     * Admin membatalkan penugasan kurir yang belum diambil (assigned) melalui tombol "Batalkan Penugasan" ->
     * pesanan kembali ke status 'Produk Disiapkan' dan kurir kembali 'available'.
     */
    public function testTc03AdminCancelsCourierAssignmentViaBrowser(): void
    {
        $plainPassword = 'password123';
        $admin = $this->createDummyUser('admin', '03', $plainPassword);
        $pembeli = $this->createDummyUser('pembeli', '03');
        $courier = $this->createDummyCourier('busy', '03');

        $order = $this->createDummyOrderWithPayment($pembeli, 'CANCEL-03', 'QRIS', 'paid', 'Menunggu Kurir');
        $shipment = Shipment::create([
            'status' => 'assigned',
            'assigned_at' => now()->subMinutes(5),
            'orders_id_orders' => $order->id_orders,
            'kurir_detail_id' => $courier->id_kurir_detail,
        ]);
        $this->createdShipmentIds[] = $shipment->id_shipment;

        $this->browse(function (Browser $browser) use ($admin, $plainPassword, $order) {
            $this->loginAsAdmin($browser, $admin, $plainPassword);

            $browser->visit('/admin/penugasan-kurir?tab=assigned&selected=' . $order->id_orders)
                ->waitFor('#kurir_detail_id', 5)
                ->assertSee($order->order_number)
                ->press('Batalkan Penugasan')
                ->acceptDialog()
                ->waitForText('Penugasan kurir berhasil dibatalkan', 10);
        });

        $courier->refresh();
        $order->refresh();
        $shipment->refresh();

        $this->assertSame('available', $courier->status);
        $this->assertSame('Produk Disiapkan', $order->status_pesanan);
        $this->assertNull($shipment->kurir_detail_id);
        $this->assertNull($shipment->assigned_at);
    }

    /**
     * TC-04 (Positif - Ganti Kurir):
     * Admin mengganti kurir dari Kurir A ke Kurir B sebelum paket diambil ->
     * Kurir A kembali 'available' dan Kurir B menjadi 'busy'.
     */
    public function testTc04AdminReassignsCourierViaBrowser(): void
    {
        $plainPassword = 'password123';
        $admin = $this->createDummyUser('admin', '04', $plainPassword);
        $pembeli = $this->createDummyUser('pembeli', '04');
        $courierA = $this->createDummyCourier('busy', '04A');
        $courierB = $this->createDummyCourier('available', '04B');
        $courierBUser = User::findOrFail($courierB->users_id_users);

        $order = $this->createDummyOrderWithPayment($pembeli, 'REASSIGN-04', 'QRIS', 'paid', 'Menunggu Kurir');
        $shipment = Shipment::create([
            'status' => 'assigned',
            'assigned_at' => now()->subMinutes(10),
            'orders_id_orders' => $order->id_orders,
            'kurir_detail_id' => $courierA->id_kurir_detail,
        ]);
        $this->createdShipmentIds[] = $shipment->id_shipment;

        $this->browse(function (Browser $browser) use ($admin, $plainPassword, $order, $courierB, $courierBUser) {
            $this->loginAsAdmin($browser, $admin, $plainPassword);

            $browser->visit('/admin/penugasan-kurir?tab=assigned&selected=' . $order->id_orders)
                ->waitFor('#kurir_detail_id', 5)
                ->assertSee($order->order_number)
                ->select('#kurir_detail_id', (string) $courierB->id_kurir_detail)
                ->press('Ganti Kurir')
                ->waitForText('berhasil ditugaskan', 10)
                ->assertSee("Kurir {$courierBUser->name} berhasil ditugaskan untuk pesanan {$order->order_number}.");
        });

        $courierA->refresh();
        $courierB->refresh();
        $shipment->refresh();

        $this->assertSame('available', $courierA->status);
        $this->assertSame('busy', $courierB->status);
        $this->assertSame($courierB->id_kurir_detail, $shipment->kurir_detail_id);
    }

    /**
     * TC-05 (Kondisi Batas - Status Terkunci):
     * Pesanan yang sudah berstatus 'Sedang Dikirim' (picked_up) menampilkan panel read-only
     * tanpa dropdown pemilihan kurir maupun tombol ubah/batalkan.
     */
    public function testTc05LockedOrderShowsReadOnlyPanel(): void
    {
        $plainPassword = 'password123';
        $admin = $this->createDummyUser('admin', '05', $plainPassword);
        $pembeli = $this->createDummyUser('pembeli', '05');
        $courier = $this->createDummyCourier('busy', '05');

        $order = $this->createDummyOrderWithPayment($pembeli, 'LOCKED-05', 'QRIS', 'paid', 'Sedang Dikirim');
        $shipment = Shipment::create([
            'status' => 'picked_up',
            'assigned_at' => now()->subMinutes(20),
            'picked_up_at' => now()->subMinutes(5),
            'orders_id_orders' => $order->id_orders,
            'kurir_detail_id' => $courier->id_kurir_detail,
        ]);
        $this->createdShipmentIds[] = $shipment->id_shipment;

        $this->browse(function (Browser $browser) use ($admin, $plainPassword, $order) {
            $this->loginAsAdmin($browser, $admin, $plainPassword);

            $browser->visit('/admin/penugasan-kurir?tab=assigned&selected=' . $order->id_orders)
                ->assertSee($order->order_number)
                ->assertSee('Pembaruan status pengiriman dilakukan langsung oleh kurir (PBI-20).')
                ->assertMissing('#kurir_detail_id');
        });
    }
}
