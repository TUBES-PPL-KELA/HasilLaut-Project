<?php

namespace Tests\Browser;

use App\Models\Order;
use App\Models\Payment;
use App\Models\User;
use Facebook\WebDriver\WebDriverBy;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

class PBI18RiwayatPenugasanKurirTest extends DuskTestCase
{
    protected const KURIR_USER_ID = 95;
    protected const KURIR_USERNAME = 'kurir.test';
    protected const KURIR_PASSWORD = 'password123';

    protected const ORDER_DELIVERED = 'ORD-20261213-SELESAI01';
    protected const ORDER_REASSIGNED = 'ORD-20261213-ALIH01';
    protected const ORDER_PICKED_UP = 'ORD-20261213-PICKUP01';
    protected const ORDER_ASSIGNED = 'ORD-20261213-ASSIGN01';
    protected const ORDER_CANCELLED = 'ORD-20261213-BATAL01';

    protected User $kurir;

    protected function setUp(): void
    {
        parent::setUp();

        $this->kurir = $this->resolveKurirUser();
        $this->ensureShipmentEnumSupportsAllDropdownStatuses();
        $this->seedAllDropdownCategories();
    }

    protected function resolveKurirUser(): User
    {
        $user = User::where('id_users', self::KURIR_USER_ID)->first()
            ?? (Schema::hasColumn('users', 'username')
                ? User::where('username', self::KURIR_USERNAME)->first()
                : null);

        if (!$user) {
            $this->fail('Akun kurir.test (id_users = 95) tidak ditemukan di tabel users.');
        }

        return $user;
    }

    protected function getKurirDetailId(): ?int
    {
        if (!Schema::hasTable('kurir_detail')) {
            return null;
        }

        $cols = Schema::getColumnListing('kurir_detail');
        $pk = in_array('id_kurir_detail', $cols, true) ? 'id_kurir_detail' : 'id';
        $fkUser = in_array('users_id_users', $cols, true) ? 'users_id_users' : 'user_id';

        $id = DB::table('kurir_detail')
            ->where($fkUser, $this->kurir->getKey())
            ->value($pk);

        return $id !== null ? (int) $id : null;
    }

    protected function ensureShipmentEnumSupportsAllDropdownStatuses(): void
    {
        if (!Schema::hasTable('shipment')) {
            return;
        }

        try {
            DB::statement(
                "ALTER TABLE shipment MODIFY COLUMN status ENUM('assigned','picked_up','delivered','reassigned','cancelled') NULL"
            );
        } catch (\Throwable $e) {
            // Abaikan jika user DB tidak memiliki hak ALTER atau struktur enum sudah sesuai
        }
    }

    protected function upsertOrderWithShipment(
        string $orderNumber,
        string $orderStatus,
        string $shipmentStatus,
        int $subtotal,
        int $shippingCost,
        string $paymentStatus = 'pending'
    ): Order {
        $pembeliId = User::query()
            ->when(Schema::hasColumn('users', 'role'), fn ($q) => $q->where('role', 'pembeli'))
            ->value('id_users') ?? $this->kurir->getKey();

        $orderCols = Schema::getColumnListing('orders');
        $orderPayload = [
            'is_pangandaran_area' => 1,
            'subtotal_amount' => $subtotal,
            'shipping_cost' => $shippingCost,
            'total_amount' => $subtotal + $shippingCost,
            'users_id_users' => $pembeliId,
            'status_pesanan' => $orderStatus,
        ];
        if (in_array('updated_at', $orderCols, true)) {
            $orderPayload['updated_at'] = now();
        }

        $order = Order::where('order_number', $orderNumber)->first();
        if ($order) {
            $order->update($orderPayload);
        } else {
            $insertOrder = array_merge($orderPayload, [
                'order_number' => $orderNumber,
                'kurir_latitude' => -7.6900000,
                'kurir_longitude' => 108.6500000,
            ]);
            if (in_array('created_at', $orderCols, true)) {
                $insertOrder['created_at'] = now();
            }
            $id = DB::table('orders')->insertGetId($insertOrder);
            $order = Order::findOrFail($id);
        }

        if (Schema::hasTable('payments')) {
            Payment::updateOrCreate(
                ['orders_id_orders' => $order->getKey()],
                [
                    'payment_method' => 'COD',
                    'amount' => $subtotal + $shippingCost,
                    'status' => $paymentStatus,
                    'payment_gateway_inv_id' => '-',
                ]
            );
        }

        if (Schema::hasTable('shipment')) {
            $kurirDetailId = $this->getKurirDetailId();
            $shipCols = Schema::getColumnListing('shipment');
            $shipPayload = [
                'status' => $shipmentStatus,
            ];

            if ($kurirDetailId !== null && in_array('kurir_detail_id', $shipCols, true)) {
                $shipPayload['kurir_detail_id'] = $kurirDetailId;
            }
            if (in_array('assigned_at', $shipCols, true)) {
                $shipPayload['assigned_at'] = now();
            }
            if (in_array($shipmentStatus, ['picked_up', 'delivered'], true) && in_array('picked_up_at', $shipCols, true)) {
                $shipPayload['picked_up_at'] = now();
            }
            if ($shipmentStatus === 'delivered' && in_array('delivered_at', $shipCols, true)) {
                $shipPayload['delivered_at'] = now();
            }
            if (in_array('updated_at', $shipCols, true)) {
                $shipPayload['updated_at'] = now();
            }

            $existingShip = DB::table('shipment')
                ->where('orders_id_orders', $order->getKey())
                ->first();

            if ($existingShip) {
                DB::table('shipment')
                    ->where('orders_id_orders', $order->getKey())
                    ->update($shipPayload);
            } else {
                $insertShip = array_merge($shipPayload, [
                    'orders_id_orders' => $order->getKey(),
                ]);
                if (in_array('created_at', $shipCols, true)) {
                    $insertShip['created_at'] = now();
                }
                DB::table('shipment')->insert($insertShip);
            }
        }

        return $order->fresh();
    }

    protected function seedAllDropdownCategories(): void
    {
        $this->upsertOrderWithShipment(self::ORDER_DELIVERED, 'selesai', 'delivered', 150000, 15000, 'paid');
        $this->upsertOrderWithShipment(self::ORDER_REASSIGNED, 'sedang_pengiriman', 'reassigned', 140000, 15000, 'pending');
        $this->upsertOrderWithShipment(self::ORDER_PICKED_UP, 'sedang_pengiriman', 'picked_up', 130000, 15000, 'pending');
        $this->upsertOrderWithShipment(self::ORDER_ASSIGNED, 'sedang_pengiriman', 'assigned', 110000, 15000, 'pending');
        $this->upsertOrderWithShipment(self::ORDER_CANCELLED, 'dibatalkan', 'cancelled', 95000, 15000, 'pending');
    }

    protected function loginAsKurir(Browser $browser): Browser
    {
        $browser->loginAs($this->kurir)
            ->visit('/kurir/riwayat-tugas');

        if ($browser->driver->findElements(WebDriverBy::cssSelector('input[name="password"]'))) {
            $loginInputName = Schema::hasColumn('users', 'username') ? 'username' : 'email';
            $loginValue = Schema::hasColumn('users', 'username')
                ? self::KURIR_USERNAME
                : ($this->kurir->email ?? self::KURIR_USERNAME);

            $browser->visit('/login')
                ->type($loginInputName, $loginValue)
                ->type('password', self::KURIR_PASSWORD)
                ->press('Masuk')
                ->visit('/kurir/riwayat-tugas');
        }

        return $browser;
    }

    /**
     * TC-RIWAYAT-001: Memantau halaman riwayat penugasan kurir dan ringkasan statistik pengiriman
     */
    public function test_tc_riwayat_001_memantau_halaman_riwayat_penugasan_kurir(): void
    {
        $this->browse(function (Browser $browser) {
            $this->loginAsKurir($browser)
                ->assertPathIs('/kurir/riwayat-tugas')
                ->assertSee('Riwayat Penugasan Kurir')
                ->assertSee('Total Pengiriman Sudah Selesai')
                ->assertSee('Total Pengiriman Dialihkan')
                ->assertSee('Daftar Riwayat Penugasan')
                ->pause(5000);
        });
    }

    /**
     * TC-RIWAYAT-002: Memfilter riwayat penugasan berdasarkan nomor pesanan
     */
    public function test_tc_riwayat_002_filter_berdasarkan_nomor_pesanan(): void
    {
        $this->browse(function (Browser $browser) {
            $this->loginAsKurir($browser)
                ->type('input[name="search"]', self::ORDER_DELIVERED)
                ->press('Filter')
                ->assertPathIs('/kurir/riwayat-tugas')
                ->assertQueryStringHas('search', self::ORDER_DELIVERED)
                ->assertSee(self::ORDER_DELIVERED)
                ->pause(5000);
        });
    }

    /**
     * TC-RIWAYAT-003: Filter dropdown Status Pengiriman -> Semua Status
     */
    public function test_tc_riwayat_003_filter_dropdown_semua_status(): void
    {
        $this->browse(function (Browser $browser) {
            $this->loginAsKurir($browser)
                ->select('select[name="status"]', '')
                ->press('Filter')
                ->assertPathIs('/kurir/riwayat-tugas')
                ->assertSee('Daftar Riwayat Penugasan')
                ->pause(5000);
        });
    }

    /**
     * TC-RIWAYAT-004: Filter dropdown Status Pengiriman -> Selesai (Delivered)
     */
    public function test_tc_riwayat_004_filter_dropdown_selesai_delivered(): void
    {
        $this->browse(function (Browser $browser) {
            $this->loginAsKurir($browser)
                ->select('select[name="status"]', 'delivered')
                ->press('Filter')
                ->assertPathIs('/kurir/riwayat-tugas')
                ->assertQueryStringHas('status', 'delivered')
                ->assertSee(self::ORDER_DELIVERED)
                ->assertSee('DELIVERED')
                ->pause(5000);
        });
    }

    /**
     * TC-RIWAYAT-005: Filter dropdown Status Pengiriman -> Dialihkan (Reassigned)
     */
    public function test_tc_riwayat_005_filter_dropdown_dialihkan_reassigned(): void
    {
        $this->browse(function (Browser $browser) {
            $this->loginAsKurir($browser)
                ->select('select[name="status"]', 'reassigned')
                ->press('Filter')
                ->assertPathIs('/kurir/riwayat-tugas')
                ->assertQueryStringHas('status', 'reassigned')
                ->assertSee(self::ORDER_REASSIGNED)
                ->pause(5000);
        });
    }

    /**
     * TC-RIWAYAT-006: Filter dropdown Status Pengiriman -> Dalam Pengiriman (Picked Up)
     */
    public function test_tc_riwayat_006_filter_dropdown_dalam_pengiriman_picked_up(): void
    {
        $this->browse(function (Browser $browser) {
            $this->loginAsKurir($browser)
                ->select('select[name="status"]', 'picked_up')
                ->press('Filter')
                ->assertPathIs('/kurir/riwayat-tugas')
                ->assertQueryStringHas('status', 'picked_up')
                ->assertSee(self::ORDER_PICKED_UP)
                ->pause(5000);
        });
    }

    /**
     * TC-RIWAYAT-007: Filter dropdown Status Pengiriman -> Ditugaskan (Assigned)
     */
    public function test_tc_riwayat_007_filter_dropdown_ditugaskan_assigned(): void
    {
        $this->browse(function (Browser $browser) {
            $this->loginAsKurir($browser)
                ->select('select[name="status"]', 'assigned')
                ->press('Filter')
                ->assertPathIs('/kurir/riwayat-tugas')
                ->assertQueryStringHas('status', 'assigned')
                ->assertSee(self::ORDER_ASSIGNED)
                ->pause(5000);
        });
    }

    /**
     * TC-RIWAYAT-008: Filter dropdown Status Pengiriman -> Dibatalkan (Cancelled)
     */
    public function test_tc_riwayat_008_filter_dropdown_dibatalkan_cancelled(): void
    {
        $this->browse(function (Browser $browser) {
            $this->loginAsKurir($browser)
                ->select('select[name="status"]', 'cancelled')
                ->press('Filter')
                ->assertPathIs('/kurir/riwayat-tugas')
                ->assertQueryStringHas('status', 'cancelled')
                ->assertSee(self::ORDER_CANCELLED)
                ->pause(5000);
        });
    }

    /**
     * TC-RIWAYAT-009: Memfilter riwayat penugasan berdasarkan rentang tanggal (Dari Tanggal & Sampai Tanggal)
     */
    public function test_tc_riwayat_009_filter_berdasarkan_rentang_tanggal(): void
    {
        $targetDate = '2026-12-13';

        $this->browse(function (Browser $browser) use ($targetDate) {
            $this->loginAsKurir($browser)
                ->script([
                    "document.querySelector('input[name=\"from_date\"]').value = '{$targetDate}';",
                    "document.querySelector('input[name=\"to_date\"]').value = '{$targetDate}';",
                ]);

            $browser->press('Filter')
                ->assertPathIs('/kurir/riwayat-tugas')
                ->assertQueryStringHas('from_date', $targetDate)
                ->assertQueryStringHas('to_date', $targetDate)
                ->assertSee('Daftar Riwayat Penugasan')
                ->pause(5000);
        });
    }

    /**
     * TC-RIWAYAT-010: Memeriksa detail pengiriman dengan mengklik tombol Lihat Detail pada salah satu riwayat
     */
    public function test_tc_riwayat_010_memeriksa_detail_pengiriman_dengan_tombol_lihat_detail(): void
    {
        $this->browse(function (Browser $browser) {
            $this->loginAsKurir($browser)
                ->select('select[name="status"]', 'delivered')
                ->press('Filter')
                ->assertSee(self::ORDER_DELIVERED);

            $detailBtn = $browser->driver->findElement(
                WebDriverBy::xpath("//tr[contains(., '" . self::ORDER_DELIVERED . "')]//*[self::a or self::button][contains(normalize-space(.), 'Lihat Detail')]")
            );
            $detailBtn->click();

            $browser->pause(600)
                ->assertSee(self::ORDER_DELIVERED)
                ->assertSee('Hilya Shafwa Najla Abadi')
                ->assertSee('Rp 165.000')
                ->pause(5000);
        });
    }

    /**
     * TC-RIWAYAT-011: Memantau riwayat penugasan saat belum ada riwayat pengiriman yang sesuai filter
     */
    public function test_tc_riwayat_011_riwayat_kosong_saat_filter_tidak_cocok(): void
    {
        $this->browse(function (Browser $browser) {
            $this->loginAsKurir($browser)
                ->type('input[name="search"]', 'ORD-TIDAK-ADA-999')
                ->press('Filter')
                ->assertPathIs('/kurir/riwayat-tugas')
                ->assertSee('Menampilkan 0 data')
                ->assertSee('Belum ada riwayat penugasan pengiriman yang sesuai dengan filter saat ini.')
                ->pause(5000);
        });
    }

    /**
     * TC-RIWAYAT-012: Filter dengan rentang tanggal terbalik (Dari Tanggal lebih besar dari Sampai Tanggal)
     */
    public function test_tc_riwayat_012_filter_rentang_tanggal_terbalik(): void
    {
        $this->browse(function (Browser $browser) {
            $this->loginAsKurir($browser)
                ->script([
                    "document.querySelector('input[name=\"from_date\"]').value = '2026-12-20';",
                    "document.querySelector('input[name=\"to_date\"]').value = '2026-12-01';",
                ]);

            $browser->press('Filter')
                ->assertPathIs('/kurir/riwayat-tugas')
                ->assertSee('Riwayat Penugasan Kurir')
                ->pause(5000);
        });
    }
}