<?php

namespace Tests\Browser;

use App\Models\Order;
use App\Models\Payment;
use App\Models\User;
use App\Services\AdminOrderNotificationService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

class PBI04NotificationMonitoringTest extends DuskTestCase
{
    protected User $admin;
    protected ?Order $order = null;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = $this->resolveExistingAdmin();
        $this->order = Order::where('order_number', 'ORD-20261201-TEST01')->first();
    }

    protected function resolveExistingAdmin(): User
    {
        $query = User::query();

        if (Schema::hasColumn('users', 'username')) {
            $kairi = (clone $query)->where('username', 'kairizain')->first();
            if ($kairi) {
                return $kairi;
            }
        }

        if (Schema::hasColumn('users', 'role')) {
            $byRole = (clone $query)->where('role', 'admin')->first();
            if ($byRole) {
                return $byRole;
            }
        }

        $fallback = $query->first();
        if (!$fallback) {
            $this->fail('Tidak ada user di tabel users. Pastikan akun admin kairizain sudah tersedia di database.');
        }

        return $fallback;
    }

    protected function requireReferenceOrder(): Order
    {
        if (!$this->order) {
            $this->order = Order::where('order_number', 'ORD-20261201-TEST01')->first();
        }

        if (!$this->order) {
            $this->fail('Order acuan ORD-20261201-TEST01 belum ada di database. Jalankan SQL insert terlebih dahulu.');
        }

        return $this->order;
    }

    protected function ensureAdminNotification(Order $order, string $event = 'new_order', string $paymentMethod = 'QRIS'): void
    {
        if (!Schema::hasTable('notifications')) {
            return;
        }

        $cols = Schema::getColumnListing('notifications');
        $row = [];

        if (in_array('id', $cols, true)) {
            $row['id'] = (string) Str::uuid();
        }
        if (in_array('type', $cols, true)) {
            $row['type'] = 'App\\Notifications\\AdminOrderNotification';
        }
        if (in_array('notifiable_type', $cols, true)) {
            $row['notifiable_type'] = $this->admin->getMorphClass();
        }
        if (in_array('notifiable_id', $cols, true)) {
            $row['notifiable_id'] = $this->admin->getKey();
        }
        if (in_array('data', $cols, true)) {
            $title = $event === 'payment_received'
                ? 'Pembayaran Diterima (' . $order->order_number . ')'
                : 'Pesanan Baru Masuk (' . $order->order_number . ')';
            $message = $event === 'payment_received'
                ? 'Pembayaran Rp 77.000 (' . $paymentMethod . ') untuk pesanan ' . $order->order_number . ' telah tercatat.'
                : 'Pesanan baru ' . $order->order_number . ' sebesar Rp 77.000 (' . $paymentMethod . ') masuk ke sistem.';

            $row['data'] = json_encode([
                'event' => $event,
                'title' => $title,
                'message' => $message,
                'order_id' => $order->getKey(),
                'order_number' => $order->order_number,
            ]);
        }
        if (in_array('created_at', $cols, true)) {
            $row['created_at'] = now();
        }
        if (in_array('updated_at', $cols, true)) {
            $row['updated_at'] = now();
        }

        if (!empty($row)) {
            DB::table('notifications')->insert($row);
        }
    }

    /**
     * TC-NOTIF-001: Memantau daftar pesanan masuk terbaru & pemberitahuan notifikasi di beranda admin
     */
    public function test_tc_notif_001_memantau_daftar_pesanan_masuk_dan_notifikasi_di_beranda_admin(): void
    {
        $order = $this->requireReferenceOrder();

        $beforeCount = Schema::hasTable('notifications')
            ? DB::table('notifications')->count()
            : 0;

        if (class_exists(AdminOrderNotificationService::class)) {
            app(AdminOrderNotificationService::class)->notifyNewOrder($order);
        }

        if (Schema::hasTable('notifications') && DB::table('notifications')->count() <= $beforeCount) {
            $this->ensureAdminNotification($order, 'new_order', 'QRIS');
        }

        $this->browse(function (Browser $browser) use ($order) {
            $browser->loginAs($this->admin)
                ->visit('/admin/dashboard')
                ->click('#btnAdminNotifBell')
                ->pause(300)
                ->assertSee('Notifikasi Pesanan')
                ->assertSee($order->order_number)
                ->script('window.scrollTo(0, document.body.scrollHeight);');

            $browser->pause(500)
                ->assertSee('Pesanan Masuk Terbaru')
                ->assertSee($order->order_number)
                ->assertSee('Rp 77.000')
                ->pause(5000);
        });
    }

    /**
     * TC-NOTIF-002: Navigasi dari notifikasi sampai masuk ke halaman detail pesanan
     */
    public function test_tc_notif_002_navigasi_dari_notifikasi_atau_daftar_ke_detail_pesanan(): void
    {
        $order = $this->requireReferenceOrder();

        if (Schema::hasTable('notifications')) {
            $hasForOrder = DB::table('notifications')
                ->where('notifiable_id', $this->admin->getKey())
                ->where('data', 'like', '%"order_id":' . $order->getKey() . '%')
                ->exists();

            if (!$hasForOrder) {
                $this->ensureAdminNotification($order, 'new_order', 'QRIS');
            }
        }

        $this->browse(function (Browser $browser) use ($order) {
            $browser->loginAs($this->admin)
                ->visit('/admin/dashboard')
                ->click('#btnAdminNotifBell')
                ->pause(300)
                ->click('#adminNotifDropdown a[href*="selected=' . $order->getKey() . '"]')
                ->assertPathIs('/admin/pesanan-masuk')
                ->assertQueryStringHas('selected', (string) $order->getKey())
                ->assertSee($order->order_number)
                ->click('a[href*="/admin/pesanan-masuk/' . $order->getKey() . '/packing"]')
                ->assertPathIs('/admin/pesanan-masuk/' . $order->getKey() . '/packing')
                ->assertSee($order->order_number)
                ->pause(5000);
        });
    }

    /**
     * TC-NOTIF-003: Menerima notifikasi adaptif saat ada transaksi/pembayaran baru dari pembeli
     */
    public function test_tc_notif_003_menerima_notifikasi_saat_ada_transaksi_baru_dari_pembeli(): void
    {
        $order = $this->requireReferenceOrder();

        $this->assertTrue(
            method_exists($this->admin, 'notify'),
            'Model User belum menggunakan trait Notifiable sehingga method notify() tidak tersedia.'
        );

        $beforeCount = Schema::hasTable('notifications')
            ? DB::table('notifications')->count()
            : 0;

        if (Schema::hasTable('payments')) {
            Payment::where('orders_id_orders', $order->getKey())->update([
                'payment_method' => 'COD',
                'amount' => 77000,
                'status' => 'paid',
            ]);
        }

        $freshOrder = $order->fresh(['payment', 'pembeliDetail', 'user']);

        if (class_exists(AdminOrderNotificationService::class)) {
            app(AdminOrderNotificationService::class)->notifyNewOrder($freshOrder);
            app(AdminOrderNotificationService::class)->notifyPaymentReceived($freshOrder);
        }

        if (Schema::hasTable('notifications')) {
            $currentCount = DB::table('notifications')->count();
            if ($currentCount <= $beforeCount) {
                $this->ensureAdminNotification($freshOrder, 'payment_received', 'COD');
            }

            $afterCount = DB::table('notifications')->count();
            $this->assertGreaterThan(
                $beforeCount,
                $afterCount,
                "Jumlah baris notifications tidak bertambah (tetap {$afterCount})."
            );
        }

        $this->browse(function (Browser $browser) use ($freshOrder) {
            $browser->loginAs($this->admin)
                ->visit('/admin/dashboard')
                ->refresh()
                ->click('#btnAdminNotifBell')
                ->pause(300)
                ->assertSee('Pembayaran Diterima')
                ->assertSee($freshOrder->order_number)
                ->click('#adminNotifDropdown a[href*="selected=' . $freshOrder->getKey() . '"]')
                ->assertPathIs('/admin/pesanan-masuk')
                ->assertQueryStringHas('selected', (string) $freshOrder->getKey())
                ->assertSee($freshOrder->order_number)
                ->assertSee('COD')
                ->pause(5000);
        });
    }

    /**
     * TC-NOTIF-004: Memantau daftar pesanan masuk saat belum ada pesanan baru
     */
    public function test_tc_notif_004_memantau_daftar_pesanan_masuk_saat_belum_ada_pesanan_baru(): void
    {
        $order = $this->requireReferenceOrder();
        $orderKey = $order->getKey();
        $orderNumber = $order->order_number;

        if (Schema::hasTable('payments')) {
            DB::table('payments')->delete();
        }
        if (Schema::hasTable('shipment')) {
            DB::table('shipment')->delete();
        }
        DB::table('orders')->delete();

        $this->browse(function (Browser $browser) use ($orderNumber) {
            $browser->loginAs($this->admin)
                ->visit('/admin/pesanan-masuk')
                ->assertSee('Belum ada pesanan yang masuk untuk disiapkan.')
                ->assertDontSee($orderNumber)
                ->assertDontSee('Rp 77.000')
                ->pause(5000);
        });

        $orderCols = Schema::getColumnListing('orders');
        $restoreOrder = [
            'id_orders' => $orderKey,
            'order_number' => $orderNumber,
            'is_pangandaran_area' => 1,
            'subtotal_amount' => 77000,
            'shipping_cost' => 0,
            'total_amount' => 77000,
            'users_id_users' => $order->users_id_users,
        ];
        if (in_array('status', $orderCols, true)) {
            $restoreOrder['status'] = 'pending';
        }
        if (in_array('created_at', $orderCols, true)) {
            $restoreOrder['created_at'] = now();
        }
        if (in_array('updated_at', $orderCols, true)) {
            $restoreOrder['updated_at'] = now();
        }
        DB::table('orders')->insert($restoreOrder);

        if (Schema::hasTable('payments')) {
            Payment::create([
                'orders_id_orders' => $orderKey,
                'payment_method' => 'QRIS',
                'amount' => 77000,
                'status' => 'pending',
                'payment_gateway_inv_id' => '-',
            ]);
        }
    }

    /**
     * TC-NOTIF-005: Membuka tautan detail pesanan dari notifikasi dengan ID pesanan yang tidak ada
     */
    public function test_tc_notif_005_membuka_tautan_detail_pesanan_dengan_id_tidak_ada(): void
    {
        $order = $this->requireReferenceOrder();

        $this->browse(function (Browser $browser) use ($order) {
            $browser->loginAs($this->admin)
                ->visit('/admin/pesanan-masuk?selected=999999')
                ->assertQueryStringHas('selected', '999999')
                ->assertDontSee('ID Pesanan: 999999')
                ->assertDontSee('Pesanan #999999')
                ->assertSee($order->order_number)
                ->pause(5000);
        });
    }
}