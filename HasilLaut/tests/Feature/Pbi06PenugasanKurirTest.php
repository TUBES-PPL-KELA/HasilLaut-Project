<?php

namespace Tests\Feature;

use App\Models\KurirDetail;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Shipment;
use App\Models\User;
use App\Notifications\CourierTaskNotification;
use Illuminate\Support\Facades\DB; 
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class Pbi06PenugasanKurirTest extends TestCase
{
    private const PREFIX = 'TEST-PBI06-';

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

    protected function setUp(): void
    {
        parent::setUp();
        Notification::fake();
        $this->cleanupTestData();
    }

    protected function tearDown(): void
    {
        $this->cleanupTestData();
        parent::tearDown();
    }

    /**
     * Membersihkan seluruh data dummy ber-prefix TEST-PBI06- tanpa menyentuh data asli.
     */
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

    private function createDummyUser(string $role, string $suffix): User
    {
        $user = new User();
        $user->name = self::PREFIX . strtoupper($role) . '-' . $suffix;
        $user->username = self::PREFIX . $role . '-' . $suffix;
        $user->password = Hash::make('password123');
        $user->role = $role;
        $user->save();

        $this->createdUserIds[] = $user->id_users;

        return $user;
    }

    private function createDummyCourier(string $status, string $suffix): KurirDetail
    {
        $user = $this->createDummyUser('kurir', $suffix);

        $kurir = new KurirDetail();
        $kurir->vehicle_number = 'Z ' . rand(1000, 9999) . ' PBI';
        $kurir->phone_number = '08120000' . rand(1000, 9999);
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
        $order->subtotal_amount = 50000;
        $order->shipping_cost = 10000;
        $order->total_amount = 60000;
        $order->users_id_users = $pembeli->id_users;
        $order->status_pesanan = $orderStatus;
        $order->save();

        $this->createdOrderIds[] = $order->id_orders;

        $payment = new Payment();
        $payment->payment_gateway_inv_id = self::PREFIX . 'INV-' . $suffix;
        $payment->payment_method = $paymentMethod;
        $payment->amount = 60000;
        $payment->status = $paymentStatus;
        $payment->orders_id_orders = $order->id_orders;
        $payment->save();

        $this->createdPaymentIds[] = $payment->id_payments;

        return $order;
    }

    /**
     * TC-01 (Positif):
     * Admin menugaskan kurir 'available' pada pesanan Lunas/COD ->
     * shipment.kurir_detail_id tersimpan, shipment.status = 'assigned',
     * kurir_detail.status berubah jadi 'busy', orders.status_pesanan = 'Menunggu Kurir'.
     */
    public function test_tc01_admin_can_assign_available_courier_to_paid_or_cod_order(): void
    {
        $admin = $this->createDummyUser('admin', '01');
        $pembeli = $this->createDummyUser('pembeli', '01');
        $availableCourier = $this->createDummyCourier('available', '01');

        // 1. Uji pada pesanan pembayaran digital Lunas (paid)
        $paidOrder = $this->createDummyOrderWithPayment($pembeli, 'PAID-01', 'QRIS', 'paid');

        $responsePaid = $this->actingAs($admin)->put(
            route('admin.orders.update-operational', $paidOrder->id_orders),
            [
                'operational_stage' => 'assigned',
                'kurir_detail_id' => $availableCourier->id_kurir_detail,
            ]
        );

        $responsePaid->assertRedirect(route('admin.orders.index', [
            'tab' => 'all',
            'selected' => $paidOrder->id_orders,
        ]));
        $responsePaid->assertSessionHas('success_popup');

        $shipmentPaid = Shipment::where('orders_id_orders', $paidOrder->id_orders)->first();
        $this->assertNotNull($shipmentPaid);
        $this->createdShipmentIds[] = $shipmentPaid->id_shipment;

        $this->assertSame($availableCourier->id_kurir_detail, $shipmentPaid->kurir_detail_id);
        $this->assertSame('assigned', $shipmentPaid->status);
        $this->assertNotNull($shipmentPaid->assigned_at);

        $availableCourier->refresh();
        $paidOrder->refresh();
        $this->assertSame('busy', $availableCourier->status);
        $this->assertSame('Menunggu Kurir', $paidOrder->status_pesanan);

        Notification::assertSentTo($availableCourier->user, CourierTaskNotification::class);

        // 2. Uji pada pesanan COD dengan kurir available kedua
        $availableCourierCod = $this->createDummyCourier('available', '01-COD');
        $codOrder = $this->createDummyOrderWithPayment($pembeli, 'COD-01', 'COD', 'pending');

        $responseCod = $this->actingAs($admin)->patch(
            route('admin.orders.update-operational', $codOrder->id_orders),
            [
                'operational_stage' => 'assigned',
                'kurir_detail_id' => $availableCourierCod->id_kurir_detail,
            ]
        );

        $responseCod->assertSessionHas('success_popup');

        $shipmentCod = Shipment::where('orders_id_orders', $codOrder->id_orders)->first();
        $this->assertNotNull($shipmentCod);
        $this->createdShipmentIds[] = $shipmentCod->id_shipment;

        $this->assertSame($availableCourierCod->id_kurir_detail, $shipmentCod->kurir_detail_id);
        $this->assertSame('assigned', $shipmentCod->status);

        $availableCourierCod->refresh();
        $codOrder->refresh();
        $this->assertSame('busy', $availableCourierCod->status);
        $this->assertSame('Menunggu Kurir', $codOrder->status_pesanan);
    }

    /**
     * TC-02 (Negatif):
     * Menolak penugasan kurir yang sedang 'busy' pada pesanan lain (muncul session error_popup).
     */
    public function test_tc02_reject_assigning_busy_courier_to_another_order(): void
    {
        $admin = $this->createDummyUser('admin', '02');
        $pembeli = $this->createDummyUser('pembeli', '02');
        $busyCourier = $this->createDummyCourier('busy', '02');

        // Pesanan pertama yang sedang dipegang kurir busy
        $existingOrder = $this->createDummyOrderWithPayment($pembeli, 'BUSY-EXIST-02', 'QRIS', 'paid', 'Menunggu Kurir');
        $existingShipment = Shipment::create([
            'status' => 'assigned',
            'assigned_at' => now(),
            'orders_id_orders' => $existingOrder->id_orders,
            'kurir_detail_id' => $busyCourier->id_kurir_detail,
        ]);
        $this->createdShipmentIds[] = $existingShipment->id_shipment;

        // Pesanan lain yang mencoba menugaskan kurir busy tersebut
        $targetOrder = $this->createDummyOrderWithPayment($pembeli, 'BUSY-TARGET-02', 'QRIS', 'paid');

        $response = $this->actingAs($admin)
            ->from(route('admin.orders.index', ['selected' => $targetOrder->id_orders]))
            ->put(route('admin.orders.update-operational', $targetOrder->id_orders), [
                'operational_stage' => 'assigned',
                'kurir_detail_id' => $busyCourier->id_kurir_detail,
            ]);

        $response->assertRedirect(route('admin.orders.index', ['selected' => $targetOrder->id_orders]));
        $response->assertSessionHas('error_popup');

        $this->assertDatabaseMissing('shipment', [
            'orders_id_orders' => $targetOrder->id_orders,
            'kurir_detail_id' => $busyCourier->id_kurir_detail,
        ]);

        $targetOrder->refresh();
        $this->assertSame('Menunggu Konfirmasi', $targetOrder->status_pesanan);
    }

    /**
     * TC-03 (Negatif):
     * Menolak penugasan kurir yang sedang 'offline'.
     */
    public function test_tc03_reject_assigning_offline_courier(): void
    {
        $admin = $this->createDummyUser('admin', '03');
        $pembeli = $this->createDummyUser('pembeli', '03');
        $offlineCourier = $this->createDummyCourier('offline', '03');
        $order = $this->createDummyOrderWithPayment($pembeli, 'OFFLINE-03', 'QRIS', 'paid');

        $response = $this->actingAs($admin)
            ->from(route('admin.orders.index', ['selected' => $order->id_orders]))
            ->put(route('admin.orders.update-operational', $order->id_orders), [
                'operational_stage' => 'assigned',
                'kurir_detail_id' => $offlineCourier->id_kurir_detail,
            ]);

        $response->assertRedirect(route('admin.orders.index', ['selected' => $order->id_orders]));
        $response->assertSessionHas('error_popup');

        $this->assertDatabaseMissing('shipment', [
            'orders_id_orders' => $order->id_orders,
        ]);

        $offlineCourier->refresh();
        $order->refresh();
        $this->assertSame('offline', $offlineCourier->status);
        $this->assertSame('Menunggu Konfirmasi', $order->status_pesanan);
    }

    /**
     * TC-04 (Negatif):
     * Pesanan digital (QRIS) berstatus 'pending' tidak tampil di /admin/pesanan-masuk
     * dan ditolak saat ditugaskan ke kurir.
     */
    public function test_tc04_pending_qris_order_not_listed_and_rejected_when_assigned(): void
    {
        $admin = $this->createDummyUser('admin', '04');
        $pembeli = $this->createDummyUser('pembeli', '04');
        $availableCourier = $this->createDummyCourier('available', '04');
        $pendingQrisOrder = $this->createDummyOrderWithPayment($pembeli, 'QRIS-PENDING-04', 'QRIS', 'pending');

        // 1. Pastikan tidak tampil di halaman /admin/pesanan-masuk
        $indexResponse = $this->actingAs($admin)->get(route('admin.orders.index'));
        $indexResponse->assertOk();
        $indexResponse->assertDontSee($pendingQrisOrder->order_number);

        $viewOrders = $indexResponse->viewData('orders');
        $this->assertFalse($viewOrders->contains('id_orders', $pendingQrisOrder->id_orders));

        // 2. Pastikan ditolak saat admin mencoba menugaskan kurir pada pesanan pending tersebut
        $assignResponse = $this->actingAs($admin)
            ->from(route('admin.orders.index'))
            ->put(route('admin.orders.update-operational', $pendingQrisOrder->id_orders), [
                'operational_stage' => 'assigned',
                'kurir_detail_id' => $availableCourier->id_kurir_detail,
            ]);

        $assignResponse->assertRedirect(route('admin.orders.index'));
        $assignResponse->assertSessionHas('error_popup');

        $this->assertDatabaseMissing('shipment', [
            'orders_id_orders' => $pendingQrisOrder->id_orders,
        ]);

        $availableCourier->refresh();
        $pendingQrisOrder->refresh();
        $this->assertSame('available', $availableCourier->status);
        $this->assertSame('Menunggu Konfirmasi', $pendingQrisOrder->status_pesanan);
    }
}