<?php

namespace Tests\Feature;

use App\Models\KurirDetail;
use App\Models\Order;
use App\Models\Payment;
use App\Models\PembeliDetail;
use App\Models\Shipment;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class Pbi20PembaruanStatusPengirimanTest extends TestCase
{
    private const PREFIX = 'TEST-PBI20-';

    /** @var array<int> */
    private array $createdUserIds = [];

    /** @var array<int> */
    private array $createdKurirDetailIds = [];

    /** @var array<int> */
    private array $createdPembeliDetailIds = [];

    /** @var array<int> */
    private array $createdOrderIds = [];

    /** @var array<int> */
    private array $createdPaymentIds = [];

    /** @var array<int> */
    private array $createdShipmentIds = [];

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
     * Membersihkan seluruh data dummy ber-prefix TEST-PBI20- tanpa menyentuh data asli.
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

        if (!empty($this->createdPembeliDetailIds)) {
            DB::table('pembeli_detail')->whereIn('id_pembeli_detail', $this->createdPembeliDetailIds)->delete();
        }

        if (!empty($userIds)) {
            DB::table('pembeli_detail')->whereIn('users_id_users', $userIds)->delete();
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
        $this->createdPembeliDetailIds = [];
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

    private function createDummyCourier(string $status, string $suffix): array
    {
        $user = $this->createDummyUser('kurir', $suffix);

        $kurir = new KurirDetail();
        $kurir->vehicle_number = 'Z ' . rand(1000, 9999) . ' P20';
        $kurir->phone_number = '08120020' . rand(1000, 9999);
        $kurir->status = $status;
        $kurir->users_id_users = $user->id_users;
        $kurir->save();

        $this->createdKurirDetailIds[] = $kurir->id_kurir_detail;

        return [$user, $kurir];
    }

    private function createDummyBuyer(string $suffix): User
    {
        $pembeli = $this->createDummyUser('pembeli', $suffix);

        $detail = new PembeliDetail();
        $detail->users_id_users = $pembeli->id_users;
        $detail->name = $pembeli->name;
        $detail->phone_number = '08123456' . rand(1000, 9999);
        $detail->address = 'Jl. Pantai Barat Pangandaran No. ' . rand(1, 99);
        $detail->latitude = -7.685134;
        $detail->longitude = 108.654099;
        $detail->save();

        $this->createdPembeliDetailIds[] = $detail->id_pembeli_detail;

        return $pembeli;
    }

    private function createDummyOrderWithShipment(
        User $pembeli,
        ?KurirDetail $kurir,
        string $suffix,
        string $shipmentStatus = 'assigned',
        string $paymentMethod = 'COD',
        string $paymentStatus = 'pending',
        bool $createShipment = true
    ): array {
        $order = new Order();
        $order->order_number = self::PREFIX . 'ORD-' . $suffix;
        $order->is_pangandaran_area = 1;
        $order->subtotal_amount = 80000;
        $order->shipping_cost = 10000;
        $order->total_amount = 90000;
        $order->users_id_users = $pembeli->id_users;
        $order->status_pesanan = match ($shipmentStatus) {
            'picked_up' => 'Sedang Dikirim',
            'delivered' => 'Selesai',
            default => 'Menunggu Kurir',
        };
        $order->save();

        $this->createdOrderIds[] = $order->id_orders;

        $payment = new Payment();
        $payment->payment_gateway_inv_id = self::PREFIX . 'INV-' . $suffix;
        $payment->payment_method = $paymentMethod;
        $payment->amount = 90000;
        $payment->status = $paymentStatus;
        $payment->orders_id_orders = $order->id_orders;
        $payment->save();

        $this->createdPaymentIds[] = $payment->id_payments;

        $shipment = null;
        if ($createShipment) {
            $shipment = new Shipment();
            $shipment->orders_id_orders = $order->id_orders;
            $shipment->kurir_detail_id = $kurir?->id_kurir_detail;
            $shipment->status = $shipmentStatus;
            $shipment->assigned_at = now()->subMinutes(15);
            if (in_array($shipmentStatus, ['picked_up', 'delivered'], true)) {
                $shipment->picked_up_at = now()->subMinutes(5);
            }
            if ($shipmentStatus === 'delivered') {
                $shipment->delivered_at = now();
            }
            $shipment->save();

            $this->createdShipmentIds[] = $shipment->id_shipment;
        }

        return [$order, $shipment, $payment];
    }

    /**
     * TC-01 (Positif):
     * Kurir dapat melihat halaman Tugas Pengiriman Aktif beserta antrian (assigned)
     * dan pengiriman berjalan (picked_up).
     */
    public function test_tc01_courier_can_view_active_and_queued_deliveries_on_index(): void
    {
        [$kurirUser, $kurir] = $this->createDummyCourier('busy', '01');
        $pembeli = $this->createDummyBuyer('01');

        [$queuedOrder] = $this->createDummyOrderWithShipment($pembeli, $kurir, 'QUEUED-01', 'assigned', 'COD', 'pending');
        [$activeOrder] = $this->createDummyOrderWithShipment($pembeli, $kurir, 'ACTIVE-01', 'picked_up', 'QRIS', 'paid');

        $response = $this->actingAs($kurirUser)->get(route('kurir.tugas'));

        $response->assertOk();
        $response->assertSee('Tugas Pengiriman Aktif');
        $response->assertSee($queuedOrder->order_number);
        $response->assertSee($activeOrder->order_number);
        $response->assertSee('Ambil Barang (Pick Up)');
        $response->assertSee('Konfirmasi Selesai');
    }

    /**
     * TC-02 (Positif):
     * Kurir memperbarui status dari 'assigned' menjadi 'picked_up' (Sedang Dikirim),
     * baik dari halaman detail tugas maupun dari halaman index (redirect_to=index).
     */
    public function test_tc02_courier_can_update_status_from_assigned_to_picked_up(): void
    {
        [$kurirUser, $kurir] = $this->createDummyCourier('busy', '02');
        $pembeli = $this->createDummyBuyer('02');

        // 1. Update dari halaman detail tugas
        [$orderDetail, $shipmentDetail] = $this->createDummyOrderWithShipment($pembeli, $kurir, 'PICKUP-DETAIL-02', 'assigned');

        $responseDetail = $this->actingAs($kurirUser)->post(
            route('kurir.tugas.update-status', $orderDetail->id_orders),
            ['action_status' => 'dikirim']
        );

        $responseDetail->assertRedirect(route('kurir.tugas.show', $orderDetail->id_orders));
        $responseDetail->assertSessionHas('success');

        $shipmentDetail->refresh();
        $orderDetail->refresh();
        $this->assertSame('Sedang Dikirim', $orderDetail->status_pesanan);
        $this->assertSame('picked_up', $shipmentDetail->status);
        $this->assertNotNull($shipmentDetail->picked_up_at);

        // 2. Update dari halaman daftar tugas (redirect_to = index)
        [$orderIndex, $shipmentIndex] = $this->createDummyOrderWithShipment($pembeli, $kurir, 'PICKUP-INDEX-02', 'assigned');

        $responseIndex = $this->actingAs($kurirUser)->post(
            route('kurir.tugas.update-status', $orderIndex->id_orders),
            [
                'action_status' => 'dikirim',
                'redirect_to' => 'index',
            ]
        );

        $responseIndex->assertRedirect(route('kurir.tugas'));
        $responseIndex->assertSessionHas('success');

        $shipmentIndex->refresh();
        $orderIndex->refresh();
        $this->assertSame('Sedang Dikirim', $orderIndex->status_pesanan);
        $this->assertSame('picked_up', $shipmentIndex->status);
        $this->assertNotNull($shipmentIndex->picked_up_at);
    }

    /**
     * TC-03 (Positif):
     * Kurir mengonfirmasi serah terima ('picked_up' -> 'delivered') dengan unggah foto PoD
     * pada pesanan COD -> shipment.status = 'delivered', delivered_at & image terisi,
     * payment.status COD otomatis menjadi 'paid', dan kurir_detail.status menjadi 'available'.
     */
    public function test_tc03_courier_can_complete_cod_delivery_with_pod_photo(): void
    {
        Storage::fake('public');

        [$kurirUser, $kurir] = $this->createDummyCourier('busy', '03');
        $pembeli = $this->createDummyBuyer('03');
        [$order, $shipment, $payment] = $this->createDummyOrderWithShipment(
            $pembeli,
            $kurir,
            'DELIVER-COD-03',
            'picked_up',
            'COD',
            'pending'
        );

        $podFile = UploadedFile::fake()->image('bukti-terima.jpg', 640, 480);

        $response = $this->actingAs($kurirUser)->post(
            route('kurir.tugas.update-status', $order->id_orders),
            [
                'action_status' => 'sampai',
                'pod_photo' => $podFile,
            ]
        );

        $response->assertRedirect(route('kurir.tugas.show', $order->id_orders));
        $response->assertSessionHas('success');

        $shipment->refresh();
        $payment->refresh();
        $kurir->refresh();
        $order->refresh();
        $this->assertSame('Selesai', $order->status_pesanan);

        $this->assertSame('delivered', $shipment->status);
        $this->assertNotNull($shipment->delivered_at);
        $this->assertNotNull($shipment->image);
        Storage::disk('public')->assertExists($shipment->image);

        // COD otomatis lunas & kurir kembali available
        $this->assertSame('paid', $payment->status);
        $this->assertSame('available', $kurir->status);
    }

    /**
     * TC-04 (Positif):
     * Kurir menyelesaikan serah terima via JSON API (expectsJson) dengan foto PoD wajib,
     * dan jika kurir berstatus 'offline' maka status kurir tetap 'offline'.
     */
    public function test_tc04_complete_delivery_with_pod_supports_json_and_preserves_offline_status(): void
    {
        Storage::fake('public');

        [$kurirUser, $kurir] = $this->createDummyCourier('offline', '04');
        $pembeli = $this->createDummyBuyer('04');
        [$order, $shipment] = $this->createDummyOrderWithShipment(
            $pembeli,
            $kurir,
            'DELIVER-JSON-04',
            'picked_up',
            'QRIS',
            'paid'
        );

        $podFile = UploadedFile::fake()->image('pod-json.jpg', 400, 300);

        $response = $this->actingAs($kurirUser)->postJson(
            route('kurir.tugas.update-status', $order->id_orders),
            [
                'action_status' => 'sampai',
                'pod_photo' => $podFile,
            ]
        );

        $response->assertOk()
            ->assertJsonPath('status', 'success')
            ->assertJsonPath('data.order_id', $order->id_orders)
            ->assertJsonPath('data.order_status', 'Selesai')
            ->assertJsonPath('data.shipment_status', 'delivered');

        $shipment->refresh();
        $kurir->refresh();
        $order->refresh();
        $this->assertSame('Selesai', $order->status_pesanan);

        $this->assertSame('delivered', $shipment->status);
        $this->assertNotNull($shipment->delivered_at);
        $this->assertNotNull($shipment->image);
        Storage::disk('public')->assertExists($shipment->image);
        $this->assertSame('offline', $kurir->status);
    }

    /**
     * TC-05 (Negatif):
     * Menolak lompatan status langsung 'assigned' -> 'sampai' (delivered)
     * tanpa melewati tahap 'picked_up' (Sedang Dikirim).
     */
    public function test_tc05_reject_skipping_from_assigned_directly_to_delivered(): void
    {
        Storage::fake('public');

        [$kurirUser, $kurir] = $this->createDummyCourier('busy', '05');
        $pembeli = $this->createDummyBuyer('05');
        [$order, $shipment] = $this->createDummyOrderWithShipment($pembeli, $kurir, 'SKIP-05', 'assigned');

        // 1. Uji via Web Redirect (lampirkan foto valid agar menguji guard urutan transisi)
        $response = $this->actingAs($kurirUser)->post(
            route('kurir.tugas.update-status', $order->id_orders),
            [
                'action_status' => 'sampai',
                'pod_photo' => UploadedFile::fake()->image('pod-skip-web.jpg'),
            ]
        );

        $response->assertRedirect(route('kurir.tugas.show', $order->id_orders));
        $response->assertSessionHas('error');

        // 2. Uji via JSON API (422 Unprocessable Entity)
        $jsonResponse = $this->actingAs($kurirUser)->postJson(
            route('kurir.tugas.update-status', $order->id_orders),
            [
                'action_status' => 'sampai',
                'pod_photo' => UploadedFile::fake()->image('pod-skip-json.jpg'),
            ]
        );

        $jsonResponse->assertStatus(422)
            ->assertJsonPath('status', 'error');

        $shipment->refresh();
        $this->assertSame('assigned', $shipment->status);
        $this->assertNull($shipment->delivered_at);
    }

    /**
     * TC-06 (Negatif):
     * Menolak transisi berulang atau mundur:
     * - 'picked_up' -> 'dikirim' lagi
     * - 'delivered' -> 'dikirim' atau 'sampai' lagi
     */
    public function test_tc06_reject_duplicate_or_backward_status_transitions(): void
    {
        Storage::fake('public');

        [$kurirUser, $kurir] = $this->createDummyCourier('busy', '06');
        $pembeli = $this->createDummyBuyer('06');

        // 1. Sudah picked_up lalu kirim 'dikirim' lagi
        [$pickedOrder, $pickedShipment] = $this->createDummyOrderWithShipment($pembeli, $kurir, 'DUP-PICK-06', 'picked_up');

        $resPicked = $this->actingAs($kurirUser)->postJson(
            route('kurir.tugas.update-status', $pickedOrder->id_orders),
            ['action_status' => 'dikirim']
        );
        $resPicked->assertStatus(422)->assertJsonPath('status', 'error');
        $this->assertSame('picked_up', $pickedShipment->fresh()->status);

        // 2. Sudah delivered lalu kirim 'dikirim' dan 'sampai'
        [$doneOrder, $doneShipment] = $this->createDummyOrderWithShipment($pembeli, $kurir, 'DUP-DONE-06', 'delivered');

        $resBack = $this->actingAs($kurirUser)->postJson(
            route('kurir.tugas.update-status', $doneOrder->id_orders),
            ['action_status' => 'dikirim']
        );
        $resBack->assertStatus(422)->assertJsonPath('status', 'error');

        $resAgain = $this->actingAs($kurirUser)->postJson(
            route('kurir.tugas.update-status', $doneOrder->id_orders),
            [
                'action_status' => 'sampai',
                'pod_photo' => UploadedFile::fake()->image('pod-dup.jpg'),
            ]
        );
        $resAgain->assertStatus(422)->assertJsonPath('status', 'error');
        $this->assertSame('delivered', $doneShipment->fresh()->status);
    }

    /**
     * TC-07 (Negatif):
     * Validasi input: menolak action_status tidak valid, menolak konfirmasi 'sampai' tanpa foto PoD,
     * dan menolak file pod_photo non-gambar.
     */
    public function test_tc07_reject_invalid_action_status_missing_pod_and_non_image_pod_photo(): void
    {
        [$kurirUser, $kurir] = $this->createDummyCourier('busy', '07');
        $pembeli = $this->createDummyBuyer('07');
        [$order, $shipment] = $this->createDummyOrderWithShipment($pembeli, $kurir, 'VAL-07', 'picked_up');

        // 1. action_status tidak valid
        $resAction = $this->actingAs($kurirUser)
            ->from(route('kurir.tugas.show', $order->id_orders))
            ->post(route('kurir.tugas.update-status', $order->id_orders), [
                'action_status' => 'dibatalkan',
            ]);
        $resAction->assertSessionHasErrors('action_status');

        // 2. konfirmasi 'sampai' tanpa melampirkan foto PoD (wajib)
        $resMissingPod = $this->actingAs($kurirUser)
            ->from(route('kurir.tugas.show', $order->id_orders))
            ->post(route('kurir.tugas.update-status', $order->id_orders), [
                'action_status' => 'sampai',
            ]);
        $resMissingPod->assertSessionHasErrors('pod_photo');

        // 3. pod_photo bukan gambar (PDF)
        $fakePdf = UploadedFile::fake()->create('dokumen.pdf', 100, 'application/pdf');
        $resFile = $this->actingAs($kurirUser)
            ->from(route('kurir.tugas.show', $order->id_orders))
            ->post(route('kurir.tugas.update-status', $order->id_orders), [
                'action_status' => 'sampai',
                'pod_photo' => $fakePdf,
            ]);
        $resFile->assertSessionHasErrors('pod_photo');

        $this->assertSame('picked_up', $shipment->fresh()->status);
    }

    /**
     * TC-08 (Negatif - Otorisasi):
     * Menolak pengguna non-kurir (pembeli) dan menolak kurir saat pesanan belum memiliki shipment (403).
     */
    public function test_tc08_reject_unauthorized_user_or_order_without_shipment(): void
    {
        [$kurirUser, $kurir] = $this->createDummyCourier('busy', '08');
        $pembeli = $this->createDummyBuyer('08');

        [$validOrder] = $this->createDummyOrderWithShipment($pembeli, $kurir, 'AUTH-VALID-08', 'assigned');
        [$noShipmentOrder] = $this->createDummyOrderWithShipment($pembeli, $kurir, 'AUTH-NOSHIP-08', 'assigned', 'COD', 'pending', false);

        // 1. Pembeli mencoba memanggil endpoint update status kurir -> 403
        $resBuyer = $this->actingAs($pembeli)->post(
            route('kurir.tugas.update-status', $validOrder->id_orders),
            ['action_status' => 'dikirim']
        );
        $resBuyer->assertForbidden();

        // 2. Kurir mencoba update status pesanan tanpa data shipment -> 403
        $resNoShipment = $this->actingAs($kurirUser)->postJson(
            route('kurir.tugas.update-status', $noShipmentOrder->id_orders),
            ['action_status' => 'dikirim']
        );
        $resNoShipment->assertForbidden();
    }
}
