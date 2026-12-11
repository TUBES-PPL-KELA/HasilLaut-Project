<?php

namespace Tests\Feature;

use App\Models\KurirDetail;
use App\Models\Order;
use App\Models\Shipment;
use App\Models\User;
use App\Notifications\CourierTaskNotification;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class KurirRiwayatPenugasanTest extends TestCase
{
    use DatabaseTransactions;

    protected User $kurirUser;
    protected KurirDetail $kurirDetail;

    protected function setUp(): void
    {
        parent::setUp();

        // Siapkan akun uji coba sesuai data test case: username kurir.test, password password123
        $this->kurirUser = User::firstOrCreate(
            ['username' => 'kurir.test'],
            [
                'name' => 'Kurir Uji Coba',
                'password' => Hash::make('password123'),
                'role' => 'kurir',
            ]
        );

        $this->kurirUser->update([
            'password' => Hash::make('password123'),
            'role' => 'kurir',
        ]);

        $this->kurirDetail = KurirDetail::firstOrCreate(
            ['users_id_users' => $this->kurirUser->id_users],
            [
                'vehicle_number' => 'Z 1234 XY',
                'phone_number' => '081234567890',
                'status' => 'available',
            ]
        );
    }

    /**
     * Helper simulasi langkah login POST /login sesuai skenario uji.
     */
    protected function loginAsKurirTest(): void
    {
        $response = $this->post('/login', [
            'username' => 'kurir.test',
            'password' => 'password123',
        ]);

        $response->assertStatus(302);
        $this->assertAuthenticatedAs($this->kurirUser);
    }

    /**
     * Helper membuat data Order + Shipment uji coba.
     */
    protected function createShipmentRecord(array $orderOverrides = [], array $shipmentOverrides = []): Shipment
    {
        $order = new Order();
        $order->order_number = $orderOverrides['order_number'] ?? '#ORD-' . random_int(10000, 99999);
        $order->status_pesanan = $orderOverrides['status_pesanan'] ?? 'Selesai';
        $order->total_amount = $orderOverrides['total_amount'] ?? 75000;
        $order->subtotal_amount = $orderOverrides['subtotal_amount'] ?? 65000;
        $order->shipping_cost = $orderOverrides['shipping_cost'] ?? 10000;
        $order->users_id_users = $orderOverrides['users_id_users'] ?? $this->kurirUser->id_users;
        $order->save();

        $shipment = new Shipment();
        $shipment->orders_id_orders = $order->id_orders;
        $shipment->kurir_detail_id = array_key_exists('kurir_detail_id', $shipmentOverrides)
            ? $shipmentOverrides['kurir_detail_id']
            : $this->kurirDetail->id_kurir_detail;
        $shipment->status = $shipmentOverrides['status'] ?? 'delivered';
        $shipment->assigned_at = $shipmentOverrides['assigned_at'] ?? now()->subHours(3);
        $shipment->picked_up_at = array_key_exists('picked_up_at', $shipmentOverrides)
            ? $shipmentOverrides['picked_up_at']
            : now()->subHours(2);
        $shipment->delivered_at = array_key_exists('delivered_at', $shipmentOverrides)
            ? $shipmentOverrides['delivered_at']
            : now()->subHour();
        $shipment->image = $shipmentOverrides['image'] ?? null;
        $shipment->save();

        return $shipment->fresh(['order']);
    }

    /**
     * TC-HP-01: Happy Path - Akses halaman riwayat & lihat ringkasan statistik
     */
    public function test_TC_HP_01_akses_halaman_riwayat_dan_lihat_ringkasan_statistik(): void
    {
        $this->createShipmentRecord(['order_number' => '#ORD-HP01-1'], ['status' => 'delivered']);

        // Step 1-2: Login dengan username kurir.test dan password password123
        $this->loginAsKurirTest();

        // Step 3: Akses /kurir/riwayat-tugas
        $response = $this->get('/kurir/riwayat-tugas');

        // Output yang diharapkan
        $response->assertStatus(200);
        $response->assertSee('Riwayat Penugasan Kurir');
        $response->assertSee('md:pl-64', false);
        $response->assertSee('Total Pengiriman Sudah Selesai');
        $response->assertSee('Total Pengiriman Dialihkan');
    }

    /**
     * TC-HP-02: Happy Path - Menampilkan daftar riwayat pengiriman selesai & dialihkan
     */
    public function test_TC_HP_02_menampilkan_daftar_riwayat_pengiriman_selesai_dan_dialihkan(): void
    {
        $deliveredShipment = $this->createShipmentRecord(
            ['order_number' => '#ORD-HP02-DEL', 'total_amount' => 120000],
            ['status' => 'delivered']
        );

        $otherKurir = KurirDetail::create([
            'users_id_users' => $this->kurirUser->id_users,
            'vehicle_number' => 'Z 9999 XX',
            'phone_number' => '081299998888',
            'status' => 'available',
        ]);

        $reassignedShipment = $this->createShipmentRecord(
            ['order_number' => '#ORD-HP02-REA', 'total_amount' => 95000],
            ['status' => 'assigned', 'kurir_detail_id' => $otherKurir->id_kurir_detail]
        );

        $this->kurirUser->notify(new CourierTaskNotification(
            order: $reassignedShipment->order,
            shipment: $reassignedShipment,
            actionType: 'cancelled',
            title: 'Penugasan Dialihkan (#ORD-HP02-REA)',
            message: 'Penugasan pengiriman untuk pesanan #ORD-HP02-REA dialihkan oleh Admin Hub.'
        ));

        // Step 1: Login
        $this->loginAsKurirTest();

        // Step 2-3: Buka /kurir/riwayat-tugas & periksa daftar tabel desktop & kartu mobile
        $response = $this->get('/kurir/riwayat-tugas');

        $response->assertStatus(200);
        $response->assertSee($deliveredShipment->order->order_number);
        $response->assertSee('#ORD-HP02-REA');
        $response->assertSee('120.000');
        $response->assertSee('DIALIHKAN');
        $response->assertSee('md:hidden', false);
        $response->assertSee('hidden md:block', false);
    }

    /**
     * TC-HP-03: Happy Path - Filter riwayat berdasarkan status pengiriman
     */
    public function test_TC_HP_03_filter_riwayat_berdasarkan_status_pengiriman(): void
    {
        $this->createShipmentRecord(['order_number' => '#ORD-HP03-DONE'], ['status' => 'delivered']);
        $this->createShipmentRecord(['order_number' => '#ORD-HP03-WORK'], ['status' => 'picked_up']);

        // Step 1: Login
        $this->loginAsKurirTest();

        // Step 2-4: Buka /kurir/riwayat-tugas dengan filter status=delivered
        $response = $this->get('/kurir/riwayat-tugas?status=delivered');

        $response->assertStatus(200);
        $response->assertSee('#ORD-HP03-DONE');
        $response->assertDontSee('#ORD-HP03-WORK');
    }

    /**
     * TC-HP-04: Happy Path - Pencarian berdasarkan nomor pesanan atau nama penerima
     */
    public function test_TC_HP_04_pencarian_berdasarkan_nomor_pesanan_atau_nama_penerima(): void
    {
        $this->createShipmentRecord(['order_number' => '#ORD-CARI-777'], ['status' => 'delivered']);
        $this->createShipmentRecord(['order_number' => '#ORD-LAIN-888'], ['status' => 'delivered']);

        // Step 1: Login
        $this->loginAsKurirTest();

        // Step 2-4: Cari kata kunci #ORD-CARI-777
        $response = $this->get('/kurir/riwayat-tugas?search=%23ORD-CARI-777');

        $response->assertStatus(200);
        $response->assertSee('#ORD-CARI-777');
        $response->assertDontSee('#ORD-LAIN-888');
    }

    /**
     * TC-HP-05: Happy Path - Filter riwayat berdasarkan rentang tanggal
     */
    public function test_TC_HP_05_filter_riwayat_berdasarkan_rentang_tanggal(): void
    {
        $inRange = $this->createShipmentRecord(
            ['order_number' => '#ORD-TGL-MASUK'],
            ['status' => 'delivered', 'delivered_at' => '2026-12-10 10:00:00']
        );
        $outRange = $this->createShipmentRecord(
            ['order_number' => '#ORD-TGL-LUAR'],
            ['status' => 'delivered', 'delivered_at' => '2026-11-01 10:00:00']
        );

        // Step 1: Login
        $this->loginAsKurirTest();

        // Step 2-4: Filter rentang tanggal 2026-12-09 s.d. 2026-12-11
        $response = $this->get('/kurir/riwayat-tugas?from_date=2026-12-09&to_date=2026-12-11');

        $response->assertStatus(200);
        $response->assertSee($inRange->order->order_number);
        $response->assertDontSee($outRange->order->order_number);
    }

    /**
     * TC-HP-06: Happy Path - Melihat halaman detail riwayat penugasan
     */
    public function test_TC_HP_06_melihat_halaman_detail_riwayat_penugasan(): void
    {
        $shipment = $this->createShipmentRecord(
            [
                'order_number' => '#ORD-HP06-DTL',
                'subtotal_amount' => 80000,
                'shipping_cost' => 15000,
                'total_amount' => 95000,
            ],
            ['status' => 'delivered']
        );

        // Step 1: Login
        $this->loginAsKurirTest();

        // Step 2-3: Buka halaman detail /kurir/riwayat-tugas/{shipmentId}
        $response = $this->get("/kurir/riwayat-tugas/{$shipment->id_shipment}");

        $response->assertStatus(200);
        $response->assertSee('Detail Riwayat #ORD-HP06-DTL');
        $response->assertSee('Informasi Penerima & Tujuan', false);
        $response->assertSee('Rincian Item Pesanan');
        $response->assertSee('Linimasa Pengiriman');
        $response->assertSee('95.000');
    }

    /**
     * TC-ALT-01: Alternative Scenario - Filter menghasilkan data kosong
     */
    public function test_TC_ALT_01_filter_menghasilkan_data_kosong(): void
    {
        // Step 1: Login
        $this->loginAsKurirTest();

        // Step 2-3: Cari kata kunci yang tidak ada
        $response = $this->get('/kurir/riwayat-tugas?search=TIDAK-ADA-99999');

        $response->assertStatus(200);
        $response->assertSee('Belum ada riwayat penugasan pengiriman yang sesuai dengan filter saat ini.');
    }

    /**
     * TC-ALT-02: Alternative Scenario - Akses detail riwayat milik kurir lain / ID tidak ada
     */
    public function test_TC_ALT_02_akses_detail_riwayat_milik_kurir_lain_atau_id_tidak_ada(): void
    {
        $otherUser = User::create([
            'name' => 'Kurir Lain',
            'username' => 'kurir.lain.' . random_int(100, 999),
            'password' => Hash::make('password123'),
            'role' => 'kurir',
        ]);

        $otherKurirDetail = KurirDetail::create([
            'users_id_users' => $otherUser->id_users,
            'vehicle_number' => 'B 5555 ZZ',
            'phone_number' => '081300001111',
            'status' => 'available',
        ]);

        $otherShipment = $this->createShipmentRecord(
            ['order_number' => '#ORD-OTHER-01'],
            ['status' => 'delivered', 'kurir_detail_id' => $otherKurirDetail->id_kurir_detail]
        );

        // Step 1: Login sebagai kurir.test
        $this->loginAsKurirTest();

        // Step 2: Akses detail shipment milik kurir lain & ID tidak terdaftar
        $this->get("/kurir/riwayat-tugas/{$otherShipment->id_shipment}")->assertStatus(404);
        $this->get('/kurir/riwayat-tugas/999999')->assertStatus(404);
    }

    /**
     * TC-ALT-03: Alternative Scenario - Pengiriman dialihkan oleh admin saat penugasan berlangsung
     */
    public function test_TC_ALT_03_pengiriman_dialihkan_oleh_admin_saat_penugasan_berlangsung(): void
    {
        $replacementKurir = KurirDetail::create([
            'users_id_users' => $this->kurirUser->id_users,
            'vehicle_number' => 'Z 4321 AB',
            'phone_number' => '081277776666',
            'status' => 'busy',
        ]);

        $shipment = $this->createShipmentRecord(
            ['order_number' => '#ORD-ALT03-SHIFT'],
            ['status' => 'assigned', 'kurir_detail_id' => $replacementKurir->id_kurir_detail]
        );

        $this->kurirUser->notify(new CourierTaskNotification(
            order: $shipment->order,
            shipment: $shipment,
            actionType: 'cancelled',
            title: 'Penugasan Dialihkan (#ORD-ALT03-SHIFT)',
            message: 'Penugasan pengiriman untuk pesanan #ORD-ALT03-SHIFT dialihkan oleh Admin Hub.'
        ));

        // Step 1: Login
        $this->loginAsKurirTest();

        // Step 2-3: Buka riwayat dan pastikan status dialihkan tampil
        $response = $this->get('/kurir/riwayat-tugas?status=reassigned');

        $response->assertStatus(200);
        $response->assertSee('Total Pengiriman Dialihkan');
        $response->assertSee('#ORD-ALT03-SHIFT');
        $response->assertSee('DIALIHKAN');
    }

    /**
     * TC-ALT-04: Alternative Scenario - Akses halaman riwayat melalui viewport handphone (mobile)
     */
    public function test_TC_ALT_04_akses_halaman_riwayat_melalui_viewport_handphone(): void
    {
        // Step 1: Login
        $this->loginAsKurirTest();

        // Step 2: Buka /kurir/riwayat-tugas & verifikasi komponen responsif mobile (kartu & bottom nav)
        $response = $this->get('/kurir/riwayat-tugas');

        $response->assertStatus(200);
        $response->assertSee('space-y-3 md:hidden', false);
        $response->assertSee('md:hidden fixed bottom-0 inset-x-0', false);
        $response->assertSee('Tugas');
        $response->assertSee('Riwayat');
    }

    /**
     * TC-ALT-05: Alternative Scenario - Data pesanan/pembeli/bukti foto tidak lengkap pada detail
     */
    public function test_TC_ALT_05_data_opsional_tidak_lengkap_pada_halaman_detail(): void
    {
        $shipment = $this->createShipmentRecord(
            ['order_number' => '#ORD-ALT05-NULL'],
            [
                'status' => 'assigned',
                'picked_up_at' => null,
                'delivered_at' => null,
                'image' => null,
            ]
        );

        // Step 1: Login
        $this->loginAsKurirTest();

        // Step 2: Buka halaman detail dengan data opsional null
        $response = $this->get("/kurir/riwayat-tugas/{$shipment->id_shipment}");

        $response->assertStatus(200);
        $response->assertSee('Belum ada foto bukti pengiriman yang tersimpan.');
        $response->assertSee('Tidak ada rincian item tercatat pada pesanan ini.');
    }

    /**
     * TC-ALT-06: Alternative Scenario - Akses langsung /kurir/riwayat-tugas sebelum login
     */
    public function test_TC_ALT_06_akses_langsung_riwayat_tugas_sebelum_login(): void
    {
        // Step 1-2: Tanpa sesi login, akses langsung /kurir/riwayat-tugas
        $response = $this->get('/kurir/riwayat-tugas');

        // Output yang diharapkan: redirect ke halaman /login
        $response->assertStatus(302);
        $response->assertRedirect('/login');
    }
}