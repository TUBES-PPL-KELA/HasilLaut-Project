<?php

namespace Tests\Browser;

use App\Models\KurirDetail;
use App\Models\Order;
use App\Models\Payment;
use App\Models\PembeliDetail;
use App\Models\Shipment;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

/**
 * Strategi Pengujian E2E (Black-Box) — PBI-20: Pembaruan Status Pengiriman & Serah Terima (Kurir)
 *
 * Equivalence Partitioning & Kondisi Batas:
 * 1. Partisi Valid (Tahap 1 dari Daftar Tugas): Pick Up ('assigned' -> 'picked_up') dari /kurir/tugas-pengiriman -> picked_up_at terisi, orders.status_pesanan = 'Sedang Dikirim'.
 * 2. Partisi Valid (Tahap 2 + Wajib PoD + COD): Serah terima ('picked_up' -> 'delivered') dengan foto PoD JPG -> delivered_at & image terisi, orders.status_pesanan = 'Selesai', COD otomatis 'paid', kurir kembali 'available'.
 * 3. Kondisi Batas (Urutan Transisi): Saat status 'assigned', tombol Tahap 2 terkunci (disabled); terbuka setelah Tahap 1 dikonfirmasi di halaman detail.
 * 4. Partisi Tidak Valid (Format File PoD): Unggah file non-gambar (PDF) -> ditolak dengan pesan validasi gambar.
 * 5. Partisi Tidak Valid (PoD Kosong / Wajib): Konfirmasi 'Pesanan Telah Sampai' tanpa melampirkan foto PoD -> ditolak dengan pesan wajib lampirkan foto PoD.
 */
class Pbi20PembaruanStatusPengirimanTest extends DuskTestCase
{
    private const PREFIX = 'DUSK-PBI20-';

    /**
     * Jeda antar tahap (ms) agar alur pengujian di browser mudah diamati saat demo/audit.
     */
    private const STEP_PAUSE_MS = 2500;

    /**
     * Jeda di akhir tampilan hasil (ms) sebelum browser ditutup.
     */
    private const RESULT_PAUSE_MS = 6000;

    /**
     * Set false agar data hasil testing & foto PoD tetap tersimpan di database (tidak dihapus otomatis).
     */
    private const CLEANUP_TEST_DATA = false;

    private string $runId = '';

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
        $this->runId = date('His');

        if (self::CLEANUP_TEST_DATA) {
            $this->cleanupTestData();
        }
    }

    protected function tearDown(): void
    {
        if (self::CLEANUP_TEST_DATA) {
            $this->cleanupTestData();
        }

        parent::tearDown();
    }

    /**
     * Membersihkan seluruh data dummy ber-prefix DUSK-PBI20- beserta file foto PoD hasil uji.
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

        // Hapus file foto PoD yang terunggah selama pengujian Dusk
        if (!empty($orderIds)) {
            $podImages = DB::table('shipment')
                ->whereIn('orders_id_orders', $orderIds)
                ->whereNotNull('image')
                ->pluck('image')
                ->all();

            foreach ($podImages as $imgPath) {
                if (is_string($imgPath) && $imgPath !== '' && Storage::disk('public')->exists($imgPath)) {
                    Storage::disk('public')->delete($imgPath);
                }
            }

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

    private function createDummyUser(string $role, string $suffix, string $plainPassword = 'password123'): User
    {
        $uniqueSuffix = $suffix . '-' . $this->runId;

        $user = new User();
        $user->name = self::PREFIX . strtoupper($role) . '-' . $uniqueSuffix;
        $user->username = self::PREFIX . $role . '-' . $uniqueSuffix;
        $user->password = Hash::make($plainPassword);
        $user->role = $role;
        $user->save();

        $this->createdUserIds[] = $user->id_users;

        return $user;
    }

    private function createDummyCourier(string $status, string $suffix, string $plainPassword = 'password123'): array
    {
        $user = $this->createDummyUser('kurir', $suffix, $plainPassword);

        $kurir = new KurirDetail();
        $kurir->vehicle_number = 'Z ' . rand(1000, 9999) . ' D20';
        $kurir->phone_number = '08130020' . rand(1000, 9999);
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
        $detail->address = 'Jl. Pantai Timur Pangandaran No. ' . rand(1, 99);
        $detail->latitude = -7.685134;
        $detail->longitude = 108.654099;
        $detail->save();

        $this->createdPembeliDetailIds[] = $detail->id_pembeli_detail;

        return $pembeli;
    }

    private function createDummyOrderWithShipment(
        User $pembeli,
        KurirDetail $kurir,
        string $suffix,
        string $shipmentStatus = 'assigned',
        string $paymentMethod = 'COD',
        string $paymentStatus = 'pending'
    ): array {
        $uniqueSuffix = $suffix . '-' . $this->runId;

        $order = new Order();
        $order->order_number = self::PREFIX . 'ORD-' . $uniqueSuffix;
        $order->is_pangandaran_area = 1;
        $order->subtotal_amount = 90000;
        $order->shipping_cost = 15000;
        $order->total_amount = 105000;
        $order->users_id_users = $pembeli->id_users;
        $order->status_pesanan = match ($shipmentStatus) {
            'picked_up' => 'Sedang Dikirim',
            'delivered' => 'Selesai',
            default => 'Menunggu Kurir',
        };
        $order->save();

        $this->createdOrderIds[] = $order->id_orders;

        $payment = new Payment();
        $payment->payment_gateway_inv_id = self::PREFIX . 'INV-' . $uniqueSuffix;
        $payment->payment_method = $paymentMethod;
        $payment->amount = 105000;
        $payment->status = $paymentStatus;
        $payment->orders_id_orders = $order->id_orders;
        $payment->save();

        $this->createdPaymentIds[] = $payment->id_payments;

        $shipment = new Shipment();
        $shipment->orders_id_orders = $order->id_orders;
        $shipment->kurir_detail_id = $kurir->id_kurir_detail;
        $shipment->status = $shipmentStatus;
        $shipment->assigned_at = now()->subMinutes(10);
        if (in_array($shipmentStatus, ['picked_up', 'delivered'], true)) {
            $shipment->picked_up_at = now()->subMinutes(5);
        }
        if ($shipmentStatus === 'delivered') {
            $shipment->delivered_at = now();
        }
        $shipment->save();

        $this->createdShipmentIds[] = $shipment->id_shipment;

        return [$order, $shipment, $payment];
    }

    private function loginAsCourier(Browser $browser, User $kurirUser, string $plainPassword): void
    {
        $browser->driver->manage()->deleteAllCookies();

        $browser->visit('/login')
            ->waitFor('input[name="username"]', 5)
            ->pause(800)
            ->type('username', $kurirUser->username)
            ->type('password', $plainPassword)
            ->pause(1000)
            ->press('button[type="submit"]')
            ->waitForLocation('/kurir/tugas-pengiriman', 10)
            ->pause(1200);
    }

    /**
     * TC-01 (Positif):
     * Kurir melakukan Pick Up ("Ambil Barang (Pick Up)") dari halaman daftar tugas aktif,
     * pesanan berpindah ke "Pengiriman Berjalan Saat Ini" dengan status picked_up.
     */
    public function testTc01CourierPicksUpOrderFromTugasIndexPage(): void
    {
        $plainPassword = 'password123';
        [$kurirUser, $kurir] = $this->createDummyCourier('busy', '01', $plainPassword);
        $pembeli = $this->createDummyBuyer('01');
        [$order, $shipment] = $this->createDummyOrderWithShipment($pembeli, $kurir, 'PICKUP-01', 'assigned', 'COD', 'pending');

        $this->browse(function (Browser $browser) use ($kurirUser, $plainPassword, $order) {
            $this->loginAsCourier($browser, $kurirUser, $plainPassword);

            $pickupBtnSelector = 'form[action$="/kurir/tugas-pengiriman/' . $order->id_orders . '/status"] button[type="submit"]';

            $browser->assertSee('Tugas Pengiriman Aktif')
                ->assertSee($order->order_number)
                ->waitFor($pickupBtnSelector, 5)
                ->pause(self::STEP_PAUSE_MS)
                ->click($pickupBtnSelector)
                ->waitForText('Status diperbarui menjadi "Sedang Dikirim"', 10)
                ->assertPathIs('/kurir/tugas-pengiriman')
                ->assertSee('Dalam Perjalanan')
                ->assertSee('Konfirmasi Selesai & COD')
                ->pause(self::RESULT_PAUSE_MS);
        });

        $shipment->refresh();
        $order->refresh();
        $this->assertSame('picked_up', $shipment->status);
        $this->assertSame('Sedang Dikirim', $order->status_pesanan);
        $this->assertNotNull($shipment->picked_up_at);
    }

    /**
     * TC-02 (Positif):
     * Kurir mengonfirmasi serah terima "Pesanan Telah Sampai" dengan mengunggah foto PoD
     * pada pesanan COD -> status delivered, foto PoD tampil, pembayaran COD jadi paid,
     * dan status kurir kembali available.
     */
    public function testTc02CourierCompletesDeliveryWithPodPhotoAndCodAutoPaid(): void
    {
        $plainPassword = 'password123';
        [$kurirUser, $kurir] = $this->createDummyCourier('busy', '02', $plainPassword);
        $pembeli = $this->createDummyBuyer('02');
        [$order, $shipment, $payment] = $this->createDummyOrderWithShipment($pembeli, $kurir, 'DELIVER-02', 'picked_up', 'COD', 'pending');

        $podFixturePath = base_path('tests/Browser/fixtures/kakap.jpg');
        $this->assertFileExists($podFixturePath);

        $this->browse(function (Browser $browser) use ($kurirUser, $plainPassword, $order, $podFixturePath) {
            $this->loginAsCourier($browser, $kurirUser, $plainPassword);

            $browser->visit('/kurir/tugas-pengiriman/' . $order->id_orders)
                ->waitFor('#konfirmasi-serah-terima', 5)
                ->assertSee('Status: Dalam Perjalanan ke Lokasi')
                ->assertSee('1. Pesanan Dikirim (Terkonfirmasi)')
                ->pause(self::STEP_PAUSE_MS)
                ->attach('#pod_photo', $podFixturePath)
                ->pause(self::STEP_PAUSE_MS)
                ->press('2. Konfirmasi "Pesanan Sudah Sampai"')
                ->waitForText('Serah terima dikonfirmasi! Pesanan selesai', 10)
                ->assertSee('Status: Pesanan Telah Sampai (Selesai)')
                ->assertSee('2. Pesanan Sudah Sampai (Serah Terima Selesai)')
                ->assertSee('Foto Bukti Serah Terima (PoD):')
                ->pause(self::RESULT_PAUSE_MS);
        });

        $shipment->refresh();
        $payment->refresh();
        $kurir->refresh();
        $order->refresh();

        $this->assertSame('delivered', $shipment->status);
        $this->assertSame('Selesai', $order->status_pesanan);
        $this->assertNotNull($shipment->delivered_at);
        $this->assertNotNull($shipment->image);
        $this->assertSame('paid', $payment->status);
        $this->assertSame('available', $kurir->status);
    }

    /**
     * TC-03 (Positif - Urutan Tahap):
     * Saat status masih 'assigned', tombol Tahap 2 terkunci (disabled).
     * Setelah klik Tahap 1 ("1. Konfirmasi Sedang Dikirim"), Tahap 2 terbuka.
     */
    public function testTc03StageTwoLockedUntilStageOneConfirmedOnDetailPage(): void
    {
        $plainPassword = 'password123';
        [$kurirUser, $kurir] = $this->createDummyCourier('busy', '03', $plainPassword);
        $pembeli = $this->createDummyBuyer('03');
        [$order, $shipment] = $this->createDummyOrderWithShipment($pembeli, $kurir, 'SEQ-03', 'assigned', 'QRIS', 'paid');

        $this->browse(function (Browser $browser) use ($kurirUser, $plainPassword, $order) {
            $this->loginAsCourier($browser, $kurirUser, $plainPassword);

            $browser->visit('/kurir/tugas-pengiriman/' . $order->id_orders)
                ->waitFor('#konfirmasi-serah-terima', 5)
                ->assertSee('Status: Menunggu Kurir (Siap Diambil)')
                ->assertSee('2. Konfirmasi "Pesanan Sudah Sampai" (Selesaikan Tahap 1 dulu)')
                ->assertDisabled('#konfirmasi-serah-terima button[type="button"]')
                ->pause(self::STEP_PAUSE_MS)
                ->press('1. Konfirmasi "Pesanan Dikirim"')
                ->waitForText('Status diperbarui menjadi "Sedang Dikirim"', 10)
                ->assertSee('Status: Dalam Perjalanan ke Lokasi')
                ->assertPresent('#pod_photo')
                ->assertSee('2. Konfirmasi "Pesanan Sudah Sampai"')
                ->pause(self::RESULT_PAUSE_MS);
        });

        $shipment->refresh();
        $order->refresh();
        $this->assertSame('picked_up', $shipment->status);
        $this->assertSame('Sedang Dikirim', $order->status_pesanan);
        $this->assertNotNull($shipment->picked_up_at);
    }

    /**
     * TC-04 (Negatif - Validasi File PoD):
     * Mengunggah file non-gambar (PDF) sebagai foto PoD ditolak dan menampilkan pesan validasi.
     */
    public function testTc04InvalidPodFileFormatShowsValidationError(): void
    {
        $plainPassword = 'password123';
        [$kurirUser, $kurir] = $this->createDummyCourier('busy', '04', $plainPassword);
        $pembeli = $this->createDummyBuyer('04');
        [$order, $shipment] = $this->createDummyOrderWithShipment($pembeli, $kurir, 'BADPOD-04', 'picked_up', 'COD', 'pending');

        $invalidFilePath = base_path('tests/Browser/fixtures/sertifikat.pdf');
        $this->assertFileExists($invalidFilePath);

        $this->browse(function (Browser $browser) use ($kurirUser, $plainPassword, $order, $invalidFilePath) {
            $this->loginAsCourier($browser, $kurirUser, $plainPassword);

            $browser->visit('/kurir/tugas-pengiriman/' . $order->id_orders)
                ->waitFor('#konfirmasi-serah-terima', 5)
                ->pause(self::STEP_PAUSE_MS)
                ->attach('#pod_photo', $invalidFilePath)
                ->pause(self::STEP_PAUSE_MS)
                ->press('2. Konfirmasi "Pesanan Sudah Sampai"')
                ->waitForText('Bukti serah terima harus berupa file gambar.', 10)
                ->assertPathIs('/kurir/tugas-pengiriman/' . $order->id_orders)
                ->pause(self::RESULT_PAUSE_MS);
        });

        $shipment->refresh();
        $this->assertSame('picked_up', $shipment->status);
        $this->assertNull($shipment->delivered_at);
    }

    /**
     * TC-05 (Negatif - Wajib Foto PoD):
     * Menekan "2. Konfirmasi Pesanan Telah Sampai" tanpa melampirkan foto PoD
     * ditolak dan menampilkan pesan validasi wajib foto PoD.
     */
    public function testTc05MissingPodPhotoShowsValidationError(): void
    {
        $plainPassword = 'password123';
        [$kurirUser, $kurir] = $this->createDummyCourier('busy', '05', $plainPassword);
        $pembeli = $this->createDummyBuyer('05');
        [$order, $shipment] = $this->createDummyOrderWithShipment($pembeli, $kurir, 'NOPOD-05', 'picked_up', 'COD', 'pending');

        $this->browse(function (Browser $browser) use ($kurirUser, $plainPassword, $order) {
            $this->loginAsCourier($browser, $kurirUser, $plainPassword);

            $browser->visit('/kurir/tugas-pengiriman/' . $order->id_orders)
                ->waitFor('#konfirmasi-serah-terima', 5)
                ->pause(self::STEP_PAUSE_MS)
                ->press('2. Konfirmasi "Pesanan Sudah Sampai"')
                ->waitForText('Foto bukti serah terima (PoD) wajib dilampirkan', 10)
                ->assertPathIs('/kurir/tugas-pengiriman/' . $order->id_orders)
                ->pause(self::RESULT_PAUSE_MS);
        });

        $shipment->refresh();
        $this->assertSame('picked_up', $shipment->status);
        $this->assertNull($shipment->delivered_at);
    }
}
