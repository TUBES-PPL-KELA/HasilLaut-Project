<?php

namespace Tests\Browser;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

class BuyerOrderTrackingTest extends DuskTestCase
{
    private function createBuyerUser(): User
    {
        $userColumns = Schema::getColumnListing('users');

        // Gunakan user pembeli yang sudah ada bila tersedia di database
        $query = User::query();
        if (in_array('role', $userColumns, true)) {
            $query->where('role', 'pembeli');
        }
        $existingUser = $query->first();
        if ($existingUser) {
            return $existingUser;
        }

        // Jika belum ada, insert manual hanya menggunakan kolom yang ada di tabel `users`
        $unique = uniqid();
        $data = [];

        if (in_array('name', $userColumns, true)) {
            $data['name'] = 'Pembeli Dusk ' . $unique;
        }
        if (in_array('username', $userColumns, true)) {
            $data['username'] = 'dusk_pembeli_' . $unique;
        }
        if (in_array('email', $userColumns, true)) {
            $data['email'] = 'dusk_pembeli_' . $unique . '@hasillaut.test';
        }
        if (in_array('phone', $userColumns, true)) {
            $data['phone'] = '0812' . random_int(10000000, 99999999);
        }
        if (in_array('password', $userColumns, true)) {
            $data['password'] = bcrypt('password123');
        }
        if (in_array('role', $userColumns, true)) {
            $data['role'] = 'pembeli';
        }
        if (in_array('created_at', $userColumns, true)) {
            $data['created_at'] = now();
        }
        if (in_array('updated_at', $userColumns, true)) {
            $data['updated_at'] = now();
        }

        $id = DB::table('users')->insertGetId($data);
        $keyName = (new User())->getKeyName();

        return User::where($keyName, $id)->firstOrFail();
    }

    private function resolveProductId(): ?int
    {
        if (!Schema::hasTable('products')) {
            return null;
        }

        $productColumns = Schema::getColumnListing('products');
        $pkColumn = in_array('id_product', $productColumns, true)
            ? 'id_product'
            : (in_array('id', $productColumns, true) ? 'id' : null);

        if (!$pkColumn) {
            return null;
        }

        $existingId = DB::table('products')->value($pkColumn);
        if ($existingId !== null) {
            return (int) $existingId;
        }

        $now = now();
        $productData = [];

        if (in_array('name', $productColumns, true)) {
            $productData['name'] = 'Ikan Kakap Merah Segar';
        }
        if (in_array('price', $productColumns, true)) {
            $productData['price'] = 68000;
        }
        if (in_array('stock', $productColumns, true)) {
            $productData['stock'] = 50;
        }
        if (in_array('hub_name', $productColumns, true)) {
            $productData['hub_name'] = 'HasilLaut Hub Pangandaran';
        }
        if (in_array('created_at', $productColumns, true)) {
            $productData['created_at'] = $now;
        }
        if (in_array('updated_at', $productColumns, true)) {
            $productData['updated_at'] = $now;
        }

        if (empty($productData)) {
            return null;
        }

        return (int) DB::table('products')->insertGetId($productData);
    }

    private function createSampleOrderForBuyer(User $buyer, string $shipmentStatus = 'packed'): array
    {
        $orderNumber = 'ORD-DUSK-' . strtoupper(uniqid());
        $now = now();
        $orderColumns = Schema::getColumnListing('orders');
        $buyerId = $buyer->id_users ?? $buyer->id;

        $orderData = [];
        if (in_array('users_id_users', $orderColumns, true)) {
            $orderData['users_id_users'] = $buyerId;
        } elseif (in_array('user_id', $orderColumns, true)) {
            $orderData['user_id'] = $buyer->id;
        }

        if (in_array('order_number', $orderColumns, true)) {
            $orderData['order_number'] = $orderNumber;
        }
        if (in_array('status_pesanan', $orderColumns, true)) {
            $orderData['status_pesanan'] = $shipmentStatus === 'delivered' ? 'PAID' : 'UNPAID';
        }
        if (in_array('payment_method', $orderColumns, true)) {
            $orderData['payment_method'] = 'COD';
        }
        if (in_array('subtotal_amount', $orderColumns, true)) {
            $orderData['subtotal_amount'] = 68000;
        }
        if (in_array('shipping_cost', $orderColumns, true)) {
            $orderData['shipping_cost'] = 15000;
        }
        if (in_array('service_fee', $orderColumns, true)) {
            $orderData['service_fee'] = 0;
        }
        if (in_array('total_amount', $orderColumns, true)) {
            $orderData['total_amount'] = 83000;
        }
        if (in_array('created_at', $orderColumns, true)) {
            $orderData['created_at'] = $now;
        }
        if (in_array('updated_at', $orderColumns, true)) {
            $orderData['updated_at'] = $now;
        }

        $orderId = DB::table('orders')->insertGetId($orderData);

        if (Schema::hasTable('shipments')) {
            $shipmentColumns = Schema::getColumnListing('shipments');
            $shipmentData = [];

            if (in_array('orders_id_orders', $shipmentColumns, true)) {
                $shipmentData['orders_id_orders'] = $orderId;
            } elseif (in_array('order_id', $shipmentColumns, true)) {
                $shipmentData['order_id'] = $orderId;
            }

            if (in_array('status', $shipmentColumns, true)) {
                $shipmentData['status'] = $shipmentStatus;
            }
            if ($shipmentStatus === 'delivered' && in_array('image', $shipmentColumns, true)) {
                $shipmentData['image'] = 'bukti-serah-terima/sample.jpg';
            }
            if (in_array('created_at', $shipmentColumns, true)) {
                $shipmentData['created_at'] = $now;
            }
            if (in_array('updated_at', $shipmentColumns, true)) {
                $shipmentData['updated_at'] = $now;
            }

            if (!empty($shipmentData)) {
                DB::table('shipments')->insert($shipmentData);
            }
        }

        if (Schema::hasTable('order_items')) {
            $itemColumns = Schema::getColumnListing('order_items');
            $itemData = [];
            $productId = $this->resolveProductId();

            if (in_array('orders_id_orders', $itemColumns, true)) {
                $itemData['orders_id_orders'] = $orderId;
            } elseif (in_array('order_id', $itemColumns, true)) {
                $itemData['order_id'] = $orderId;
            }

            if ($productId !== null) {
                if (in_array('product_id_product', $itemColumns, true)) {
                    $itemData['product_id_product'] = $productId;
                } elseif (in_array('product_id', $itemColumns, true)) {
                    $itemData['product_id'] = $productId;
                }
            }

            if (in_array('quantity', $itemColumns, true)) {
                $itemData['quantity'] = 1;
            }
            if (in_array('price', $itemColumns, true)) {
                $itemData['price'] = 68000;
            }
            if (in_array('subtotal', $itemColumns, true)) {
                $itemData['subtotal'] = 68000;
            }
            if (in_array('created_at', $itemColumns, true)) {
                $itemData['created_at'] = $now;
            }
            if (in_array('updated_at', $itemColumns, true)) {
                $itemData['updated_at'] = $now;
            }

            if (!empty($itemData)) {
                DB::table('order_items')->insert($itemData);
            }
        }

        return [
            'id' => $orderId,
            'order_number' => $orderNumber,
        ];
    }

    public function test_sidebar_pesanan_saya_navigates_to_orders_not_cart(): void
    {
        $buyer = $this->createBuyerUser();

        $this->browse(function (Browser $browser) use ($buyer) {
            $browser->loginAs($buyer)
                ->visit('/pembeli/keranjang')
                ->assertPathIs('/pembeli/keranjang')
                ->clickLink('Pesanan Saya')
                ->waitForLocation('/pesanan-saya')
                ->assertPathIs('/pesanan-saya')
                ->assertDontSee('Keranjang belanja kamu masih kosong');
        });
    }

    public function test_tracking_page_shows_preparation_stage_properly(): void
    {
        $buyer = $this->createBuyerUser();
        $order = $this->createSampleOrderForBuyer($buyer, 'packed');

        $this->browse(function (Browser $browser) use ($buyer, $order) {
            $browser->loginAs($buyer)
                ->visit('/pesanan-saya/' . $order['id'])
                ->assertSee('Status Pesanan & Lacak Pengiriman')
                ->assertSee('Tahap 2 dari 4: Sedang Disiapkan di Hub')
                ->assertSee('Pesanan Dibuat')
                ->assertSee('Pesanan Disiapkan')
                ->assertSee('Dijemput Kurir')
                ->assertSee('Dalam Pengiriman')
                ->assertSee('Pesanan Selesai')
                ->assertPresent('#hub-preparation-info')
                ->assertSee('#' . $order['order_number'])
                ->assertSee('Cash on Delivery (COD)')
                ->assertSee('Rp 83.000');
        });
    }

    public function test_tracking_page_shows_live_map_when_in_transit(): void
    {
        $buyer = $this->createBuyerUser();
        $order = $this->createSampleOrderForBuyer($buyer, 'in_transit');

        $this->browse(function (Browser $browser) use ($buyer, $order) {
            $browser->loginAs($buyer)
                ->visit('/pesanan-saya/' . $order['id'])
                ->assertSee('Tahap 4 dari 5: Dalam Pengiriman')
                ->assertMissing('#hub-preparation-info')
                ->assertPresent('#live-map-container')
                ->assertPresent('#tracking-map');
        });
    }

    public function test_tracking_page_shows_delivered_summary_and_proof(): void
    {
        $buyer = $this->createBuyerUser();
        $order = $this->createSampleOrderForBuyer($buyer, 'delivered');

        $this->browse(function (Browser $browser) use ($buyer, $order) {
            $browser->loginAs($buyer)
                ->visit('/pesanan-saya/' . $order['id'])
                ->assertSee('Tahap 5 dari 5: Pesanan Selesai')
                ->assertSee('Rincian Produk Diterima')
                ->assertSee('Rincian Pembayaran (Lunas)')
                ->assertSee('Lunas Diterima Kurir')
                ->assertPresent('#proof-of-delivery-card');
        });
    }
}