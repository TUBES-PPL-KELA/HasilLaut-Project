<?php

namespace Tests\Browser;

use App\Models\PembeliDetail;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

class Pbi13ProfileGeofencingTest extends DuskTestCase
{
    /**
     * Route asli PBI-13 sesuai routes/web.php proyek HasilLaut.
     */
    protected string $profileUrl = '/pembeli/profile/edit';

    /**
     * Memastikan akun Pembeli (andreaja / pembeli123) tersedia di database sesuai ERD v9.
     */
    protected function ensurePembeliAccount(): User
    {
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

        return $pembeli;
    }

    /**
     * Helper melakukan login nyata melalui UI /login menggunakan username & password.
     */
    protected function loginAsPembeli(Browser $browser): User
    {
        $pembeli = $this->ensurePembeliAccount();

        $browser->logout()
            ->visit('/login')
            ->pause(1000)
            ->type('username', 'andreaja')
            ->type('password', 'pembeli123')
            ->pause(600)
            ->press('button[type="submit"]')
            ->pause(1500);

        return $pembeli;
    }

    /**
     * Helper mengisi input form profil/alamat secara aman & menekan submit pada form alamat (bukan form logout).
     */
    protected function fillAndSubmitProfileForm(Browser $browser, array $fields): void
    {
        foreach ($fields as $name => $value) {
            $escapedVal = addslashes((string) $value);
            $browser->script("
                const el = document.querySelector('[name=\"{$name}\"], #{$name}');
                if (el) {
                    el.removeAttribute('readonly');
                    el.value = '{$escapedVal}';
                    el.dispatchEvent(new Event('input', { bubbles: true }));
                    el.dispatchEvent(new Event('change', { bubbles: true }));
                }
            ");
        }

        $browser->pause(600);

        // Submit form yang berisi input address / phone_number agar tidak salah klik tombol Logout di navbar
        $browser->script("
            const targetInput = document.querySelector('[name=\"address\"], [name=\"phone_number\"]');
            const targetForm = targetInput ? targetInput.closest('form') : document.querySelector('main form, form:not([action*=\"logout\"])');
            if (targetForm) {
                const submitBtn = targetForm.querySelector('button[type=\"submit\"], input[type=\"submit\"]');
                if (submitBtn) {
                    submitBtn.click();
                } else {
                    targetForm.submit();
                }
            }
        ");
    }

    // =========================================================================
    // SKENARIO UTAMA (TC-SHP-001 s.d. TC-SHP-004)
    // =========================================================================

    /**
     * TC-SHP-001: Input data alamat lengkap dan titik koordinat peta secara valid.
     */
    public function test_tc_shp_001_input_alamat_lengkap_dan_koordinat_valid(): void
    {
        $pembeli = $this->ensurePembeliAccount();
        $userId = $pembeli->id_users ?? $pembeli->id;
        PembeliDetail::where('users_id_users', $userId)->delete();

        $this->browse(function (Browser $browser) {
            $this->loginAsPembeli($browser);

            $browser->visit($this->profileUrl)
                ->pause(1200);

            $this->fillAndSubmitProfileForm($browser, [
                'name'         => 'Budi Santoso',
                'phone_number' => '081234567890',
                'address'      => 'Jl. Merdeka No. 10, Kec. Pangandaran, Kab. Pangandaran',
                'kabupaten'    => 'Kabupaten Pangandaran',
                'kecamatan'    => 'Pangandaran',
                'postal_code'  => '46396',
                'latitude'     => '-7.685134',
                'longitude'    => '108.654099',
            ]);

            $browser->pause(1500)
                ->assertSee('Jl. Merdeka No. 10')
                ->pause(1200);
        });
    }

    /**
     * TC-SHP-002: Pengujian validasi sukses wilayah dalam Kabupaten Pangandaran.
     */
    public function test_tc_shp_002_validasi_sukses_wilayah_dalam_pangandaran(): void
    {
        $this->browse(function (Browser $browser) {
            $this->loginAsPembeli($browser);

            $browser->visit($this->profileUrl)
                ->pause(1200);

            $this->fillAndSubmitProfileForm($browser, [
                'name'         => 'Budi Santoso',
                'phone_number' => '081234567890',
                'address'      => 'Jl. Pantai Barat No. 25, Kec. Pangandaran, Kab. Pangandaran 46396',
                'kabupaten'    => 'Kabupaten Pangandaran',
                'kecamatan'    => 'Pangandaran',
                'postal_code'  => '46396',
                'latitude'     => '-7.685134',
                'longitude'    => '108.654099',
            ]);

            $browser->pause(1500)
                ->assertDontSee('wilayah tidak dijangkau')
                ->pause(1200);
        });
    }

    /**
     * TC-SHP-003: Pengujian pembatasan/blokir wilayah di luar Pangandaran.
     */
    public function test_tc_shp_003_blokir_wilayah_di_luar_pangandaran(): void
    {
        $this->browse(function (Browser $browser) {
            $this->loginAsPembeli($browser);

            $browser->visit($this->profileUrl)
                ->pause(1200);

            $this->fillAndSubmitProfileForm($browser, [
                'name'         => 'Budi Santoso',
                'phone_number' => '081234567890',
                'address'      => 'Jl. Dago No. 15, Coblong, Kota Bandung 40132',
                'kabupaten'    => 'Kota Bandung',
                'kecamatan'    => 'Coblong',
                'postal_code'  => '40132',
                'latitude'     => '-6.891480',
                'longitude'    => '107.610659',
            ]);

            $browser->pause(1500)
                ->assertSee('Pangandaran')
                ->pause(1200);
        });
    }

    /**
     * TC-SHP-004: Pengujian validasi format nomor telepon tidak valid (< 10 digit).
     */
    public function test_tc_shp_004_validasi_format_nomor_telepon_tidak_valid(): void
    {
        $this->browse(function (Browser $browser) {
            $this->loginAsPembeli($browser);

            $browser->visit($this->profileUrl)
                ->pause(1200);

            $this->fillAndSubmitProfileForm($browser, [
                'name'         => 'Budi Santoso',
                'phone_number' => '08123',
                'address'      => 'Jl. Pantai Barat No. 5, Pangandaran',
                'latitude'     => '-7.685134',
                'longitude'    => '108.654099',
            ]);

            $browser->pause(1500)
                ->assertPathIs($this->profileUrl)
                ->pause(1200);
        });
    }

    // =========================================================================
    // SKENARIO ALTERNATIF & NEGATIF (TC-SHP-005 s.d. TC-SHP-009)
    // =========================================================================

    /**
     * TC-SHP-005: Pengujian simpan alamat saat pin koordinat peta berada di luar batas wilayah Pangandaran.
     */
    public function test_tc_shp_005_pin_koordinat_di_luar_batas_wilayah_pangandaran(): void
    {
        $this->browse(function (Browser $browser) {
            $this->loginAsPembeli($browser);

            $browser->visit($this->profileUrl)
                ->pause(1200);

            $this->fillAndSubmitProfileForm($browser, [
                'name'         => 'Budi Santoso',
                'phone_number' => '081234567890',
                'address'      => 'Jl. Perbatasan Cilacap No. 9, Kabupaten Pangandaran',
                'latitude'     => '-7.451200',
                'longitude'    => '108.902100',
            ]);

            $browser->pause(1500)
                ->assertPathIs($this->profileUrl)
                ->pause(1200);
        });
    }

    /**
     * TC-SHP-006: Pengujian simpan alamat dengan mengosongkan kolom wajib (detail jalan/patokan).
     */
    public function test_tc_shp_006_simpan_alamat_kolom_wajib_kosong(): void
    {
        $this->browse(function (Browser $browser) {
            $this->loginAsPembeli($browser);

            $browser->visit($this->profileUrl)
                ->pause(1200);

            $this->fillAndSubmitProfileForm($browser, [
                'name'         => 'Siti Aminah',
                'phone_number' => '081234567890',
                'address'      => '',
                'latitude'     => '-7.685134',
                'longitude'    => '108.654099',
            ]);

            $browser->pause(1500)
                ->assertPathIs($this->profileUrl)
                ->pause(1200);
        });
    }

    /**
     * TC-SHP-007: Pengujian mengubah alamat pengiriman yang sudah tersimpan (Edit Alamat).
     */
    public function test_tc_shp_007_mengubah_alamat_pengiriman_tersimpan(): void
    {
        $pembeli = $this->ensurePembeliAccount();
        $userId = $pembeli->id_users ?? $pembeli->id;

        PembeliDetail::updateOrCreate(
            ['users_id_users' => $userId],
            [
                'phone_number' => '081234567890',
                'address'      => 'Jl. Alamat Lama No. 1, Pangandaran',
                'latitude'     => -7.685134,
                'longitude'    => 108.654099,
            ]
        );

        $this->browse(function (Browser $browser) {
            $this->loginAsPembeli($browser);

            $browser->visit($this->profileUrl)
                ->pause(1200);

            $this->fillAndSubmitProfileForm($browser, [
                'phone_number' => '081234567890',
                'address'      => 'Jl. Kidang Pananjung No. 45, Pangandaran',
                'latitude'     => '-7.691250',
                'longitude'    => '108.659810',
            ]);

            $browser->pause(1500)
                ->assertSee('Jl. Kidang Pananjung No. 45, Pangandaran')
                ->pause(1200);
        });
    }

    /**
     * TC-SHP-008: Pengujian input kode pos yang tidak sesuai dengan wilayah Pangandaran.
     */
    public function test_tc_shp_008_validasi_kode_pos_tidak_valid(): void
    {
        $this->browse(function (Browser $browser) {
            $this->loginAsPembeli($browser);

            $browser->visit($this->profileUrl)
                ->pause(1200);

            $this->fillAndSubmitProfileForm($browser, [
                'name'         => 'Budi Santoso',
                'phone_number' => '081234567890',
                'address'      => 'Jl. Raya Cijulang No. 22, Pangandaran 99999',
                'postal_code'  => '99999',
                'latitude'     => '-7.685134',
                'longitude'    => '108.654099',
            ]);

            $browser->pause(1500)
                ->assertPathIs($this->profileUrl)
                ->pause(1200);
        });
    }

    /**
     * TC-SHP-009: Pengujian akses halaman pengaturan alamat saat belum login (unauthenticated).
     */
    public function test_tc_shp_009_akses_halaman_alamat_tanpa_login(): void
    {
        $this->browse(function (Browser $browser) {
            $browser->logout()
                ->visit($this->profileUrl)
                ->pause(1500)
                ->assertPathIs('/login')
                ->pause(1200);
        });
    }
}