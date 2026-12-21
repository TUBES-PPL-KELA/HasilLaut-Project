<?php

namespace Tests\Browser;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

class CourierWhatsappAccessTest extends DuskTestCase
{
    private function resolveTable(array $candidates): ?string
    {
        foreach ($candidates as $table) {
            if (Schema::hasTable($table)) {
                return $table;
            }
        }

        return null;
    }

    private function resolveCourierDetailStatusValue(string $table): ?string
    {
        if (!Schema::hasColumn($table, 'status')) {
            return null;
        }

        $columns = DB::select("SHOW COLUMNS FROM `{$table}` LIKE 'status'");
        if (empty($columns)) {
            return 'aktif';
        }

        $type = (string) ($columns[0]->Type ?? '');

        if (preg_match('/^enum\((.+)\)$/i', $type, $matches)) {
            preg_match_all("/'((?:\\\\'|[^'])*)'/", $matches[1], $values);
            $options = array_map(
                fn ($v) => str_replace("\\'", "'", $v),
                $values[1] ?? []
            );

            foreach (['aktif', 'active', 'tersedia', 'available'] as $preferred) {
                foreach ($options as $opt) {
                    if (mb_strtolower($opt) === $preferred) {
                        return $opt;
                    }
                }
            }

            return $options[0] ?? null;
        }

        return 'aktif';
    }

    private function resolveCourierRoleValue(): string
    {
        if (!Schema::hasTable('users') || !Schema::hasColumn('users', 'role')) {
            return 'kurir';
        }

        $existingRole = DB::table('users')
            ->where(function ($q) {
                $q->whereRaw('LOWER(role) LIKE ?', ['%kurir%'])
                    ->orWhereRaw('LOWER(role) LIKE ?', ['%courier%']);
            })
            ->value('role');

        return $existingRole ?: 'kurir';
    }

    private function createCourierUser(): array
    {
        $userColumns = Schema::getColumnListing('users');
        $courierRole = $this->resolveCourierRoleValue();

        $existingUser = null;
        if (in_array('role', $userColumns, true)) {
            $existingUser = User::where('role', $courierRole)->first();
        }

        if ($existingUser) {
            $courier = $existingUser;
        } else {
            $unique = uniqid();
            $data = [];

            if (in_array('name', $userColumns, true)) {
                $data['name'] = 'Kurir Dusk ' . $unique;
            }
            if (in_array('username', $userColumns, true)) {
                $data['username'] = 'dusk_kurir_' . $unique;
            }
            if (in_array('email', $userColumns, true)) {
                $data['email'] = 'dusk_kurir_' . $unique . '@hasillaut.test';
            }
            if (in_array('phone', $userColumns, true)) {
                $data['phone'] = '0813' . random_int(10000000, 99999999);
            }
            if (in_array('password', $userColumns, true)) {
                $data['password'] = bcrypt('password123');
            }
            if (in_array('role', $userColumns, true)) {
                $data['role'] = $courierRole;
            }
            if (in_array('created_at', $userColumns, true)) {
                $data['created_at'] = now();
            }
            if (in_array('updated_at', $userColumns, true)) {
                $data['updated_at'] = now();
            }

            $id = DB::table('users')->insertGetId($data);
            $keyName = (new User())->getKeyName();
            $courier = User::where($keyName, $id)->firstOrFail();
        }

        $courierUserId = (int) ($courier->id_users ?? $courier->id);
        $kurirDetailId = null;
        $kdTable = $this->resolveTable(['kurir_detail', 'kurir_details']);

        if ($kdTable) {
            $kdCols = Schema::getColumnListing($kdTable);
            $existingKd = DB::table($kdTable)
                ->where('users_id_users', $courierUserId)
                ->first();

            if ($existingKd) {
                $kurirDetailId = (int) ($existingKd->id_kurir_detail ?? $existingKd->id);
            } else {
                $kdData = ['users_id_users' => $courierUserId];
                if (in_array('phone_number', $kdCols, true)) {
                    $kdData['phone_number'] = '081398765432';
                }
                if (in_array('vehicle_number', $kdCols, true)) {
                    $kdData['vehicle_number'] = 'Z 1234 KL';
                }
                if (in_array('status', $kdCols, true)) {
                    $statusVal = $this->resolveCourierDetailStatusValue($kdTable);
                    if ($statusVal !== null) {
                        $kdData['status'] = $statusVal;
                    }
                }
                if (in_array('created_at', $kdCols, true)) {
                    $kdData['created_at'] = now();
                }
                if (in_array('updated_at', $kdCols, true)) {
                    $kdData['updated_at'] = now();
                }

                $insertedKdId = DB::table($kdTable)->insertGetId($kdData);
                $kdPk = in_array('id_kurir_detail', $kdCols, true)
                    ? 'id_kurir_detail'
                    : (in_array('id', $kdCols, true) ? 'id' : $kdCols[0]);
                $kdRow = DB::table($kdTable)->where($kdPk, $insertedKdId)->first();
                $kurirDetailId = (int) ($kdRow->id_kurir_detail ?? $kdRow->id ?? $insertedKdId);
            }
        }

        return [
            'user' => $courier,
            'kurir_detail_id' => $kurirDetailId,
        ];
    }

    private function createDeliveryAssignment(
        array $courierBundle,
        ?string $buyerPhone = '0812-3456-7890',
        string $shipmentStatus = 'assigned'
    ): array {
        $kurirDetailId = $courierBundle['kurir_detail_id'];
        $now = now();
        $userColumns = Schema::getColumnListing('users');

        $unique = uniqid();
        $bData = [];
        if (in_array('name', $userColumns, true)) {
            $bData['name'] = 'Pembeli WA ' . $unique;
        }
        if (in_array('username', $userColumns, true)) {
            $bData['username'] = 'pembeli_wa_' . $unique;
        }
        if (in_array('email', $userColumns, true)) {
            $bData['email'] = 'pembeli_wa_' . $unique . '@hasillaut.test';
        }
        if (in_array('password', $userColumns, true)) {
            $bData['password'] = bcrypt('password123');
        }
        if (in_array('role', $userColumns, true)) {
            $bData['role'] = 'pembeli';
        }
        if (in_array('created_at', $userColumns, true)) {
            $bData['created_at'] = $now;
        }
        if (in_array('updated_at', $userColumns, true)) {
            $bData['updated_at'] = $now;
        }

        $bId = DB::table('users')->insertGetId($bData);
        $buyer = User::where((new User())->getKeyName(), $bId)->firstOrFail();

        $buyerId = (int) ($buyer->id_users ?? $buyer->id);
        $pdTable = $this->resolveTable(['pembeli_detail', 'pembeli_details']);

        if ($pdTable) {
            $pdCols = Schema::getColumnListing($pdTable);
            $pdData = ['users_id_users' => $buyerId];

            if (in_array('phone_number', $pdCols, true)) {
                $pdData['phone_number'] = $buyerPhone;
            }
            if (in_array('address', $pdCols, true)) {
                $pdData['address'] = 'Jl. Pantai Pangandaran No. 12';
            }
            if (in_array('created_at', $pdCols, true)) {
                $pdData['created_at'] = $now;
            }
            if (in_array('updated_at', $pdCols, true)) {
                $pdData['updated_at'] = $now;
            }

            DB::table($pdTable)->insert($pdData);
        }

        $orderNumber = 'ORD-WA-' . strtoupper($unique);
        $orderCols = Schema::getColumnListing('orders');
        $orderData = [];
        if (in_array('users_id_users', $orderCols, true)) {
            $orderData['users_id_users'] = $buyerId;
        }
        if (in_array('order_number', $orderCols, true)) {
            $orderData['order_number'] = $orderNumber;
        }
        if (in_array('status_pesanan', $orderCols, true)) {
            $orderData['status_pesanan'] = $shipmentStatus === 'delivered'
                ? 'Selesai'
                : ($shipmentStatus === 'picked_up' ? 'Sedang Dikirim' : 'Menunggu Kurir');
        }
        if (in_array('subtotal_amount', $orderCols, true)) {
            $orderData['subtotal_amount'] = 50000;
        }
        if (in_array('shipping_cost', $orderCols, true)) {
            $orderData['shipping_cost'] = 15000;
        }
        if (in_array('total_amount', $orderCols, true)) {
            $orderData['total_amount'] = 65000;
        }
        if (in_array('created_at', $orderCols, true)) {
            $orderData['created_at'] = $now;
        }
        if (in_array('updated_at', $orderCols, true)) {
            $orderData['updated_at'] = $now;
        }

        $insertedOrderId = DB::table('orders')->insertGetId($orderData);
        $orderPk = in_array('id_orders', $orderCols, true) ? 'id_orders' : 'id';
        $orderRow = DB::table('orders')->where($orderPk, $insertedOrderId)->first();
        $orderId = (int) ($orderRow->id_orders ?? $orderRow->id ?? $insertedOrderId);

        $shipmentTable = $this->resolveTable(['shipment', 'shipments']);
        if ($shipmentTable) {
            $sCols = Schema::getColumnListing($shipmentTable);
            $sData = [];

            foreach (['orders_id_orders', 'order_id'] as $col) {
                if (in_array($col, $sCols, true)) {
                    $sData[$col] = $orderId;
                    break;
                }
            }

            if ($kurirDetailId !== null) {
                foreach (['kurir_detail_id', 'kurir_id_kurir_detail'] as $kurirFk) {
                    if (in_array($kurirFk, $sCols, true)) {
                        $sData[$kurirFk] = $kurirDetailId;
                        break;
                    }
                }
            }

            if (in_array('status', $sCols, true)) {
                $sData['status'] = $shipmentStatus;
            }
            if (in_array('assigned_at', $sCols, true)) {
                $sData['assigned_at'] = $now;
            }
            if ($shipmentStatus === 'picked_up' && in_array('picked_up_at', $sCols, true)) {
                $sData['picked_up_at'] = $now;
            }
            if ($shipmentStatus === 'delivered' && in_array('delivered_at', $sCols, true)) {
                $sData['delivered_at'] = $now;
            }
            if (in_array('created_at', $sCols, true)) {
                $sData['created_at'] = $now;
            }
            if (in_array('updated_at', $sCols, true)) {
                $sData['updated_at'] = $now;
            }

            DB::table($shipmentTable)->insert($sData);
        }

        return [
            'order_id' => $orderId,
            'order_number' => $orderNumber,
        ];
    }

    private function visitDetailOrFail(Browser $browser, User $courier, int $orderId): Browser
    {
        $browser->loginAs($courier)
            ->visit('/kurir/tugas-pengiriman/' . $orderId);

        try {
            $browser->waitForText('Informasi Kontak & Catatan', 5);
        } catch (\Throwable $e) {
            $currentUrl = $browser->driver->getCurrentURL();
            $snippet = mb_substr(strip_tags((string) $browser->driver->getPageSource()), 0, 400);
            $this->fail("Gagal memuat halaman detail tugas. URL: {$currentUrl} | Cuplikan: {$snippet}");
        }

        return $browser;
    }

    // TC-PBI21-01
    public function test_wa_button_active_with_normalized_628_phone_when_assigned(): void
    {
        $courierBundle = $this->createCourierUser();
        $assignment = $this->createDeliveryAssignment($courierBundle, '0812-3456-7890', 'picked_up');
        $orderId = $assignment['order_id'];
        $orderNumber = $assignment['order_number'];

        $this->browse(function (Browser $browser) use ($courierBundle, $orderId, $orderNumber) {
            $this->visitDetailOrFail($browser, $courierBundle['user'], $orderId)
                ->assertPresent('#btn-contact-wa')
                ->assertAttributeContains('#btn-contact-wa', 'href', 'https://wa.me/6281234567890')
                ->assertAttributeContains('#btn-contact-wa', 'href', 'text=')
                ->assertAttributeContains('#btn-contact-wa', 'href', rawurlencode($orderNumber));
        });
    }

    // TC-PBI21-02 (Case kosong & format tidak valid)
    public function test_wa_button_disabled_when_phone_empty_or_invalid(): void
    {
        $courierBundle = $this->createCourierUser();
        $emptyPhoneAssignment = $this->createDeliveryAssignment($courierBundle, '', 'assigned');
        $invalidPhoneAssignment = $this->createDeliveryAssignment($courierBundle, '12345', 'picked_up');
        $emptyPhoneOrderId = $emptyPhoneAssignment['order_id'];
        $invalidPhoneOrderId = $invalidPhoneAssignment['order_id'];

        $this->browse(function (Browser $browser) use ($courierBundle, $emptyPhoneOrderId, $invalidPhoneOrderId) {
            $this->visitDetailOrFail($browser, $courierBundle['user'], $emptyPhoneOrderId)
                ->assertPresent('#btn-contact-wa-disabled')
                ->assertDontSee('081234567890')
                ->assertSee('Nomor WhatsApp pembeli belum diisi atau formatnya tidak valid.');

            $this->visitDetailOrFail($browser, $courierBundle['user'], $invalidPhoneOrderId)
                ->assertPresent('#btn-contact-wa-disabled')
                ->assertSee('Nomor WhatsApp pembeli belum diisi atau formatnya tidak valid.');
        });
    }

    // TC-PBI21-03
    public function test_wa_button_hidden_when_delivered(): void
    {
        $courierBundle = $this->createCourierUser();
        $assignment = $this->createDeliveryAssignment($courierBundle, '081234567890', 'delivered');
        $orderId = $assignment['order_id'];

        $this->browse(function (Browser $browser) use ($courierBundle, $orderId) {
            $this->visitDetailOrFail($browser, $courierBundle['user'], $orderId)
                ->assertMissing('#btn-contact-wa')
                ->assertMissing('#btn-contact-wa-disabled');
        });
    }

    // TC-PBI21-04 (Fallback panggilan seluler tel:)
    public function test_tel_fallback_option_available_for_active_delivery(): void
    {
        $courierBundle = $this->createCourierUser();
        $assignment = $this->createDeliveryAssignment($courierBundle, '12345', 'picked_up');
        $orderId = $assignment['order_id'];

        $this->browse(function (Browser $browser) use ($courierBundle, $orderId) {
            $this->visitDetailOrFail($browser, $courierBundle['user'], $orderId)
                ->assertPresent('#btn-call-phone')
                ->assertSourceHas('tel:12345');
        });
    }
}