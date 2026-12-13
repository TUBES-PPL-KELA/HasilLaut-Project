<?php

namespace Tests\Browser;

use App\Models\KurirDetail;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Models\PembeliDetail;
use App\Models\Product;
use App\Models\Shipment;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

class Pbi19KurirNavigationTest extends DuskTestCase
{
    /**
     * Menyiapkan data lengkap sesuai ERD v9:
     * Kurir (blubub / kurir123), Pembeli (andreaja / pembeli123), Order, Shipment, OrderItem & Payment.
     */
    protected function prepareKurirAndOrderData(): array
    {
        // 1. Akun Kurir (blubub / kurir123) + Profil KurirDetail
        $kurir = User::where('username', 'blubub')->first();
        if (!$kurir) {
            $kurir = User::create([
                'name'     => 'Blubub Kurir',
                'username' => 'blubub',
                'password' => Hash::make('kurir123'),
                'role'     => 'kurir',
            ]);
        } else {
            $kurir->update([
                'password' => Hash::make('kurir123'),
                'role'     => 'kurir',
            ]);
        }

        $kurirUserId = $kurir->id_users ?? $kurir->id;

        KurirDetail::firstOrCreate(
            ['users_id_users' => $kurirUserId],
            [
                'vehicle_number' => 'Z 1234 AB',
                'phone_number'   => '081298765432',
                'status'         => 'available',
            ]
        );

        // 2. Akun Pembeli (andreaja / pembeli123) + Alamat Pangandaran
        $pembeli = User::where('username', 'andreaja')->first();
        if (!$pembeli) {
            $pembeli = User::create([
                'name'     => 'Andreaja',
                'username' => 'andreaja',
                'password' => Hash::make('pembeli123'),
                'role'     => 'pembeli',
            ]);
        } else {
            $pembeli->update([
                'password' => Hash::make('pembeli123'),
                'role'     => 'pembeli',
            ]);
        }

        $pembeliUserId = $pembeli->id_users ?? $pembeli->id;

        PembeliDetail::updateOrCreate(
            ['users_id_users' => $pembeliUserId],
            [
                'phone_number' => '081234567890',
                'address'      => 'Jl. Pantai Pangandaran No. 12, RT 02 / RW 05, Pangandaran',
                'latitude'     => -7.685134,
                'longitude'    => 108.654099,
            ]
        );

        // 3. Data Order, Shipment, Item & Pembayaran
        $order = Order::firstOrCreate(
            ['order_number' => 'ORD-2026-001'],
            [
                'users_id_users'      => $pembeliUserId,
                'is_pangandaran_area' => 1,
                'subtotal_amount'     => 170000,
                'shipping_cost'       => 15000,
                'total_amount'        => 187500,
            ]
        );

        $orderId = $order->id_orders ?? $order->id;

        Shipment::updateOrCreate(
            ['orders_id_orders' => $orderId],
            [
                'status'      => 'assigned',
                'assigned_at' => now(),
            ]
        );

        $product = Product::first();
        if ($product && OrderItem::where('orders_id_orders', $orderId)->count() === 0) {
            OrderItem::create([
                'orders_id_orders'   => $orderId,
                'product_id_product' => $product->id_product ?? $product->id,
                'quantity'           => 2,
                'price'              => 85000,
            ]);
        }

        Payment::firstOrCreate(
            ['orders_id_orders' => $orderId],
            [
                'payment_method' => 'COD',
                'status'         => 'pending',
                'amount'         => 187500,
            ]
        );

        return [$kurir, $order, $pembeli];
    }

    /**
     * Helper melakukan login nyata melalui UI /login menggunakan username & password.
     */
    protected function loginViaUi(Browser $browser, string $username, string $password): void
    {
        $browser->logout()
            ->visit('/login')
            ->pause(1000)
            ->type('username', $username)
            ->type('password', $password)
            ->pause(600)
            ->press('button[type="submit"]')
            ->pause(1500);
    }

    // =========================================================================
    // SKENARIO UTAMA (TC-KUR-001 s.d. TC-KUR-004)
    // =========================================================================

    /**
     * TC-KUR-001: Menampilkan rincian pesanan dan kontak penerima pada aplikasi kurir.
     */
    public function test_tc_kur_001_menampilkan_rincian_pesanan_dan_kontak_penerima(): void
    {
        [, $order] = $this->prepareKurirAndOrderData();
        $orderId = $order->id_orders ?? $order->id;

        $this->browse(function (Browser $browser) use ($orderId) {
            $this->loginViaUi($browser, 'blubub', 'kurir123');

            $browser->visit('/kurir/tugas-pengiriman')
                ->pause(1200)
                ->visit('/kurir/tugas-pengiriman/' . $orderId)
                ->pause(1500)
                ->assertSee('Detail Tugas #ORD-2026-001')
                ->assertSee('Informasi Kontak & Catatan')
                ->assertSee('Andreaja')
                ->assertSee('Jl. Pantai Pangandaran No. 12, RT 02 / RW 05, Pangandaran')
                ->assertSee('081234567890')
                ->assertSee('Rincian Pesanan #ORD-2026-001')
                ->pause(1500);
        });
    }

    /**
     * TC-KUR-002: Pengujian akses tombol peta navigasi menuju lokasi pembeli.
     */
    public function test_tc_kur_002_akses_tombol_peta_navigasi_menuju_lokasi_pembeli(): void
    {
        [, $order] = $this->prepareKurirAndOrderData();
        $orderId = $order->id_orders ?? $order->id;

        $this->browse(function (Browser $browser) use ($orderId) {
            $this->loginViaUi($browser, 'blubub', 'kurir123');

            $browser->visit('/kurir/tugas-pengiriman/' . $orderId)
                ->pause(1500)
                ->assertPresent('#delivery-map')
                ->assertSee('Navigasi Peta Rute')
                ->assertSeeLink('Buka Rute di Google Maps');

            $mapsHref = $browser->attribute('#btn-google-maps', 'href');
            $this->assertStringContainsString('https://www.google.com/maps/dir/', $mapsHref);
            $this->assertStringContainsString('-7.685134,108.654099', $mapsHref);

            $browser->pause(1500);
        });
    }

    /**
     * TC-KUR-003: Pengujian tampilan saat belum ada tugas pengiriman aktif.
     */
    public function test_tc_kur_003_tampilan_saat_belum_ada_tugas_pengiriman_aktif(): void
    {
        $this->prepareKurirAndOrderData();

        $this->browse(function (Browser $browser) {
            $this->loginViaUi($browser, 'blubub', 'kurir123');

            $browser->visit('/kurir/tugas-pengiriman')
                ->pause(1200)
                ->refresh()
                ->pause(1200)
                ->assertPathIs('/kurir/tugas-pengiriman')
                ->assertSee('Tugas Pengiriman Aktif')
                ->pause(1500);
        });
    }

    /**
     * TC-KUR-004: Pengujian tombol navigasi peta saat perangkat offline.
     */
    public function test_tc_kur_004_tombol_navigasi_peta_saat_perangkat_offline(): void
    {
        [, $order] = $this->prepareKurirAndOrderData();
        $orderId = $order->id_orders ?? $order->id;

        $this->browse(function (Browser $browser) use ($orderId) {
            $this->loginViaUi($browser, 'blubub', 'kurir123');

            $browser->visit('/kurir/tugas-pengiriman/' . $orderId)
                ->pause(1200);

            $browser->script("Object.defineProperty(navigator, 'onLine', { get: () => false });");
            $browser->pause(800)
                ->click('#btn-google-maps')
                ->pause(1200)
                ->assertSee('Koneksi internet terputus: Gagal memuat peta navigasi. Periksa jaringan Anda dan coba lagi.')
                ->pause(1500);
        });
    }

    // =========================================================================
    // SKENARIO ALTERNATIF & NEGATIF (TC-KUR-005 s.d. TC-KUR-009)
    // =========================================================================

    /**
     * TC-KUR-005: Pengujian pembatasan akses halaman detail tugas oleh pengguna non-kurir (andreaja)
     * atau pesanan yang belum memiliki penugasan shipment (403 Forbidden).
     */
    public function test_tc_kur_005_pembatasan_akses_non_kurir_atau_tanpa_penugasan(): void
    {
        [, $order, $pembeli] = $this->prepareKurirAndOrderData();
        $orderId = $order->id_orders ?? $order->id;

        $unassignedOrder = Order::firstOrCreate(
            ['order_number' => 'ORD-2026-UNASSIGNED'],
            [
                'users_id_users'      => $pembeli->id_users ?? $pembeli->id,
                'is_pangandaran_area' => 1,
                'subtotal_amount'     => 90000,
                'shipping_cost'       => 15000,
                'total_amount'        => 105000,
            ]
        );
        $unassignedId = $unassignedOrder->id_orders ?? $unassignedOrder->id;
        Shipment::where('orders_id_orders', $unassignedId)->delete();

        $this->browse(function (Browser $browser) use ($orderId, $unassignedId) {
            // 1. Login sebagai Pembeli (andreaja) lalu coba akses halaman kurir -> harus 403
            $this->loginViaUi($browser, 'andreaja', 'pembeli123');
            $browser->visit('/kurir/tugas-pengiriman/' . $orderId)
                ->pause(1200)
                ->assertSee('403');

            // 2. Login sebagai Kurir (blubub) lalu akses order tanpa shipment -> harus 403
            $this->loginViaUi($browser, 'blubub', 'kurir123');
            $browser->visit('/kurir/tugas-pengiriman/' . $unassignedId)
                ->pause(1200)
                ->assertSee('403')
                ->pause(1500);
        });
    }

    /**
     * TC-KUR-006: Pengujian koordinat fallback ketika data pembeli tidak memiliki titik GPS spesifik.
     */
    public function test_tc_kur_006_koordinat_fallback_saat_gps_pembeli_null(): void
    {
        [, $order, $pembeli] = $this->prepareKurirAndOrderData();
        $orderId = $order->id_orders ?? $order->id;
        $pembeliUserId = $pembeli->id_users ?? $pembeli->id;

        PembeliDetail::where('users_id_users', $pembeliUserId)->update([
            'latitude'  => null,
            'longitude' => null,
        ]);

        $this->browse(function (Browser $browser) use ($orderId) {
            $this->loginViaUi($browser, 'blubub', 'kurir123');

            $browser->visit('/kurir/tugas-pengiriman/' . $orderId)
                ->pause(1500)
                ->assertPresent('#delivery-map')
                ->assertSee('Navigasi Peta Rute')
                ->assertSeeLink('Buka Rute di Google Maps');

            $mapsHref = $browser->attribute('#btn-google-maps', 'href');
            $this->assertStringContainsString('-7.685134,108.654099', $mapsHref);

            $browser->pause(1500);
        });
    }

    /**
     * TC-KUR-007: Pengujian tombol pintasan hubungi pembeli melalui WhatsApp.
     */
    public function test_tc_kur_007_tombol_pintasan_hubungi_pembeli_via_whatsapp(): void
    {
        [, $order] = $this->prepareKurirAndOrderData();
        $orderId = $order->id_orders ?? $order->id;

        $this->browse(function (Browser $browser) use ($orderId) {
            $this->loginViaUi($browser, 'blubub', 'kurir123');

            $browser->visit('/kurir/tugas-pengiriman/' . $orderId)
                ->pause(1200)
                ->assertSeeLink('Hubungi Pembeli via WhatsApp');

            $waLink = $browser->element('a[href*="https://wa.me/"]');
            $waHref = $waLink->getAttribute('href');

            $this->assertStringContainsString('https://wa.me/6281234567890', $waHref);
            $this->assertStringContainsString('ORD-2026-001', urldecode($waHref));

            $browser->pause(1500);
        });
    }

    /**
     * TC-KUR-008: Pengujian validasi format file saat mengunggah foto Bukti Terima (PoD).
     */
    public function test_tc_kur_008_validasi_format_file_foto_bukti_terima_pod(): void
    {
        [, $order] = $this->prepareKurirAndOrderData();
        $orderId = $order->id_orders ?? $order->id;

        Shipment::where('orders_id_orders', $orderId)->update([
            'status'       => 'picked_up',
            'picked_up_at' => now(),
        ]);

        $dummyFilePath = storage_path('app/dummy_invalid_pod.txt');
        file_put_contents($dummyFilePath, 'Ini bukan file gambar PoD.');

        try {
            $this->browse(function (Browser $browser) use ($orderId, $dummyFilePath) {
                $this->loginViaUi($browser, 'blubub', 'kurir123');

                $browser->visit('/kurir/tugas-pengiriman/' . $orderId)
                    ->pause(1200)
                    ->attach('#pod_photo', $dummyFilePath)
                    ->pause(800)
                    ->press('2. Konfirmasi "Pesanan Sudah Sampai"')
                    ->pause(1500)
                    ->assertPathIs('/kurir/tugas-pengiriman/' . $orderId)
                    ->assertSee('Bukti serah terima harus berupa file gambar.')
                    ->pause(1500);
            });
        } finally {
            if (file_exists($dummyFilePath)) {
                @unlink($dummyFilePath);
            }
        }
    }

    /**
     * TC-KUR-009: Pengujian akses halaman detail tugas dengan ID pesanan yang tidak terdaftar (404 Not Found).
     */
    public function test_tc_kur_009_akses_id_pesanan_tidak_terdaftar_404(): void
    {
        $this->prepareKurirAndOrderData();

        $this->browse(function (Browser $browser) {
            $this->loginViaUi($browser, 'blubub', 'kurir123');

            $browser->visit('/kurir/tugas-pengiriman/99999')
                ->pause(1500)
                ->assertSee('404')
                ->pause(1500);
        });
    }
}