<?php

namespace Tests\Browser;

use App\Models\KurirDetail;
use App\Models\Order;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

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
        string $orderStatus = 'Menunggu Konfirmasi'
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

    public function testTc01AdminAssignsAvailableCourierViaBrowser(): void
    {
        $plainPassword = 'password123';
        $admin = $this->createDummyUser('admin', '01', $plainPassword);
        $pembeli = $this->createDummyUser('pembeli', '01');
        $courier = $this->createDummyCourier('available', '01');
        $courierUser = User::findOrFail($courier->users_id_users);

        $order = $this->createDummyOrderWithPayment($pembeli, 'PAID-01', 'QRIS', 'paid');

        $this->browse(function (Browser $browser) use ($admin, $plainPassword, $order, $courier, $courierUser) {
            $browser->driver->manage()->deleteAllCookies();

            $browser->visit('/login')
                ->waitFor('input[name="username"]', 5)
                ->type('username', $admin->username)
                ->type('password', $plainPassword)
                ->press('button[type="submit"]')
                ->waitForLocation('/admin/pesanan-masuk', 10);

            $browser->visit('/admin/pesanan-masuk?tab=all&selected=' . $order->id_orders)
                ->waitFor('#operational_stage', 5)
                ->assertSee($order->order_number)
                ->select('#operational_stage', 'assigned')
                ->select('#kurir_detail_id', (string) $courier->id_kurir_detail)
                ->press('Simpan & Serahkan ke Kurir')
                ->waitForText('berhasil diperbarui', 10);

            $browser->assertSee("Operasional pesanan {$order->order_number} berhasil diperbarui")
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

    public function testTc02AllCouriersBusyShowsWarningAndDisablesDropdown(): void
    {
        $plainPassword = 'password123';
        $admin = $this->createDummyUser('admin', '02', $plainPassword);
        $pembeli = $this->createDummyUser('pembeli', '02');
        $busyCourier = $this->createDummyCourier('busy', '02');
        $order = $this->createDummyOrderWithPayment($pembeli, 'COD-02', 'COD', 'pending');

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
            $browser->driver->manage()->deleteAllCookies();

            $browser->visit('/login')
                ->waitFor('input[name="username"]', 5)
                ->type('username', $admin->username)
                ->type('password', $plainPassword)
                ->press('button[type="submit"]')
                ->waitForLocation('/admin/pesanan-masuk', 10);

            $browser->visit('/admin/pesanan-masuk?tab=all&selected=' . $order->id_orders)
                ->waitFor('#kurir_detail_id', 5)
                ->assertSee($order->order_number)
                ->assertSee('Semua kurir internal sedang bertugas di jalan')
                ->assertSee('-- Tidak ada kurir tersedia saat ini --')
                ->assertDisabled('#kurir_detail_id');
        });

        $busyCourier->refresh();
        $this->assertSame('busy', $busyCourier->status);
    }
}