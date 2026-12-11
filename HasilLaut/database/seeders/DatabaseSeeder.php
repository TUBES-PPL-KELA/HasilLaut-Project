<?php

namespace Database\Seeders;

use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Category;
use App\Models\InventoryBatch;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Models\PembeliDetail;
use App\Models\Product;
use App\Models\Review;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Buat User Admin
        $admin = User::updateOrCreate(
            ['username' => 'admin_pangandaran'],
            [
                'name'     => 'Andi M. (Admin)',
                'password' => Hash::make('password123'),
                'role'     => 'admin',
            ]
        );

        // 2. Buat User Pembeli (Hilya Shafwa)
        $pembeli = User::updateOrCreate(
            ['username' => 'hilya'],
            [
                'name'     => 'Hilya Shafwa Najla Abadi',
                'password' => Hash::make('password123'),
                'role'     => 'pembeli',
            ]
        );

        PembeliDetail::updateOrCreate(
            ['users_id_users' => $pembeli->id_users],
            [
                'name'         => 'Hilya Shafwa Najla Abadi',
                'phone_number' => '081234567890',
                'address'      => 'Jl. Pantai Pangandaran No. 12, Kec. Pangandaran',
            ]
        );

        // 3. Buat Kategori Komoditas Laut
        $kategoriIkan  = Category::firstOrCreate(['name' => 'Ikan Segar']);
        $kategoriUdang = Category::firstOrCreate(['name' => 'Udang & Kepiting']);
        $kategoriCumi  = Category::firstOrCreate(['name' => 'Cumi-Cumi']);

        // 4. Buat 6 Produk Utama
        $produk1 = Product::create([
            'name'                     => 'Ikan Kakap Merah Segar (Loin)',
            'description'              => 'Ikan kakap merah segar kualitas ekspor tangkapan nelayan pesisir Pangandaran, terjaga suhu dingin 0-4°C.',
            'price'                    => 85000,
            'image'                    => 'products/689vTLCChn9Q1ndSIVzHFS77avzPAj7hjId0ZkWl.jpg',
            'max_storage_days'         => 5,
            'hub_name'                 => 'Hub Pangandaran',
            'is_top_tren'              => true,
            'categories_id_categories' => $kategoriIkan->id_categories,
        ]);

        $produk2 = Product::create([
            'name'                     => 'Udang Vaname Laut Segar',
            'description'              => 'Udang vaname segar berukuran seragam, daging manis, kenyal, dan padat hasil budidaya tambak pesisir ramah lingkungan.',
            'price'                    => 95000,
            'image'                    => 'products/35vvWApwauPIcKK4WEIcMYtgP40h9OX2qyx3W5kV.jpg',
            'max_storage_days'         => 4,
            'hub_name'                 => 'Hub Pangandaran',
            'is_top_tren'              => true,
            'categories_id_categories' => $kategoriUdang->id_categories,
        ]);

        $produk3 = Product::create([
            'name'                     => 'Kepiting Bakau Segar',
            'description'              => 'Kepiting bakau hidup berkualitas super dengan capit padat berisi daging manis dan gurih alami.',
            'price'                    => 120000,
            'image'                    => 'products/cvlzoE6Fnhm3Cc44CyDgYu0JnLxto89H8I0MwjuT.jpg',
            'max_storage_days'         => 3,
            'hub_name'                 => 'Hub Pangandaran',
            'is_top_tren'              => true,
            'categories_id_categories' => $kategoriUdang->id_categories,
        ]);

        $produk4 = Product::create([
            'name'                     => 'Ikan Tuna Segar',
            'description'              => 'Ikan tuna segar tangkapan laut dalam nelayan tradisional, kaya protein tinggi dan omega-3 tanpa bahan pengawet.',
            'price'                    => 75000,
            'image'                    => 'products/xu4x0kk0h1GkCefYeFKUI8i97HpVokMDzS6tHybV.jpg',
            'max_storage_days'         => 5,
            'hub_name'                 => 'Hub Pangandaran',
            'is_top_tren'              => true,
            'categories_id_categories' => $kategoriIkan->id_categories,
        ]);

        $produk5 = Product::create([
            'name'                     => 'Ikan Salmon Segar',
            'description'              => 'Ikan salmon segar pilihan dengan daging lembut, juicy, segar beku terjaga standar rantai dingin terpercaya.',
            'price'                    => 200000,
            'image'                    => 'products/4Lbr7G68kdEvgRnUrAOIW4f1dUifzmWeXv6yDHIl.jpg',
            'max_storage_days'         => 5,
            'hub_name'                 => 'Hub Pangandaran',
            'is_top_tren'              => true,
            'categories_id_categories' => $kategoriIkan->id_categories,
        ]);

        $produk6 = Product::create([
            'name'                     => 'Cumi-Cumi Segar',
            'description'              => 'Cumi-cumi sero segar pilihan dengan tekstur kenyal dan empuk, cocok digoreng tepung atau ditumis bumbu pedas.',
            'price'                    => 60000,
            'image'                    => 'products/g5ESn8c1hDbIKx0TpxVAHj8AjIfhKLpXsWJPE7Ao.jpg',
            'max_storage_days'         => 4,
            'hub_name'                 => 'Hub Pangandaran',
            'is_top_tren'              => true,
            'categories_id_categories' => $kategoriCumi->id_categories,
        ]);

        // 5. Buat Batch Inventaris Fisik
        InventoryBatch::create([
            'received_date'      => now()->subDay()->toDateString(),
            'stock'              => 45.0,
            'purchase_price'     => 60000,
            'users_id_users'     => $admin->id_users,
            'product_id_product' => $produk1->id_product,
        ]);

        InventoryBatch::create([
            'received_date'      => now()->subDay()->toDateString(),
            'stock'              => 35.0,
            'purchase_price'     => 70000,
            'users_id_users'     => $admin->id_users,
            'product_id_product' => $produk2->id_product,
        ]);

        InventoryBatch::create([
            'received_date'      => now()->toDateString(),
            'stock'              => 25.0,
            'purchase_price'     => 90000,
            'users_id_users'     => $admin->id_users,
            'product_id_product' => $produk3->id_product,
        ]);

        InventoryBatch::create([
            'received_date'      => now()->toDateString(),
            'stock'              => 30.0,
            'purchase_price'     => 55000,
            'users_id_users'     => $admin->id_users,
            'product_id_product' => $produk4->id_product,
        ]);

        InventoryBatch::create([
            'received_date'      => now()->toDateString(),
            'stock'              => 50.0,
            'purchase_price'     => 150000,
            'users_id_users'     => $admin->id_users,
            'product_id_product' => $produk5->id_product,
        ]);

        InventoryBatch::create([
            'received_date'      => now()->toDateString(),
            'stock'              => 60.0,
            'purchase_price'     => 45000,
            'users_id_users'     => $admin->id_users,
            'product_id_product' => $produk6->id_product,
        ]);

        // 6. Buat Keranjang & Item Keranjang untuk Pengujian
        $cart = Cart::create([
            'users_id_users' => $pembeli->id_users,
        ]);

        CartItem::create([
            'carts_id_carts'     => $cart->id_carts,
            'product_id_product' => $produk1->id_product,
            'quantity'           => 2,
        ]);

        CartItem::create([
            'carts_id_carts'     => $cart->id_carts,
            'product_id_product' => $produk2->id_product,
            'quantity'           => 1,
        ]);

        // 7. Data Pembeli & Pesanan + Pembayaran (PBI-17 & Analitik Dashboard)
        $buyerSiti = User::updateOrCreate(
            ['username' => 'siti_rahmawati'],
            [
                'name'     => 'Siti Rahmawati',
                'password' => Hash::make('password123'),
                'role'     => 'pembeli',
            ]
        );

        $buyerBudi = User::updateOrCreate(
            ['username' => 'budi_santoso'],
            [
                'name'     => 'Budi Santoso',
                'password' => Hash::make('password123'),
                'role'     => 'pembeli',
            ]
        );

        $buyerDewi = User::updateOrCreate(
            ['username' => 'dewi_lestari'],
            [
                'name'     => 'Dewi Lestari',
                'password' => Hash::make('password123'),
                'role'     => 'pembeli',
            ]
        );

        // Helper pencatat pembayaran ke tabel payments
        $createPayment = function (Order $order, string $method, string $status, Carbon $timestamp) {
            Payment::forceCreate([
                'payment_gateway_inv_id' => $method === 'COD' ? '-' : 'INV-' . $order->order_number,
                'payment_method'         => $method,
                'amount'                 => $order->total_amount,
                'status'                 => $status,
                'orders_id_orders'       => $order->id_orders,
                'created_at'             => $timestamp,
                'updated_at'             => $timestamp,
            ]);
        };

        // Pesanan Selesai untuk Siti (Produk 1 - 14 Okt 2026)
        $tglSiti = Carbon::create(2026, 10, 14, 14, 0, 0);
        $orderSiti = Order::create([
            'order_number'    => 'HSL-261014-012',
            'status_pesanan'  => 'Selesai',
            'subtotal_amount' => 85000,
            'shipping_cost'   => 15000,
            'total_amount'    => 100000,
            'users_id_users'  => $buyerSiti->id_users,
            'created_at'      => $tglSiti,
            'updated_at'      => $tglSiti,
        ]);
        OrderItem::create([
            'orders_id_orders'   => $orderSiti->id_orders,
            'product_id_product' => $produk1->id_product,
            'quantity'           => 1,
            'price'              => 85000,
        ]);
        $createPayment($orderSiti, 'QRIS', 'paid', $tglSiti);
        Review::create([
            'product_id_product' => $produk1->id_product,
            'orders_id_orders'   => $orderSiti->id_orders,
            'users_id_users'     => $buyerSiti->id_users,
            'rating'             => 5,
            'comment'            => 'Ikannya bener-bener masih segar banget kayak baru ditangkap dari laut! Pengemasan es batunya juga rapi, daging ikannya manis waktu dimasak kuah kuning. Mantap HasilLaut!',
            'created_at'         => Carbon::create(2026, 10, 14, 15, 0, 0),
        ]);

        // Pesanan Selesai untuk Budi (Produk 1 - 12 Okt 2026)
        $tglBudi = Carbon::create(2026, 10, 12, 11, 20, 0);
        $orderBudi = Order::create([
            'order_number'    => 'HSL-261012-088',
            'status_pesanan'  => 'Selesai',
            'subtotal_amount' => 85000,
            'shipping_cost'   => 15000,
            'total_amount'    => 100000,
            'users_id_users'  => $buyerBudi->id_users,
            'created_at'      => $tglBudi,
            'updated_at'      => $tglBudi,
        ]);
        OrderItem::create([
            'orders_id_orders'   => $orderBudi->id_orders,
            'product_id_product' => $produk1->id_product,
            'quantity'           => 1,
            'price'              => 85000,
        ]);
        $createPayment($orderBudi, 'Virtual Account', 'paid', $tglBudi);
        Review::create([
            'product_id_product' => $produk1->id_product,
            'orders_id_orders'   => $orderBudi->id_orders,
            'users_id_users'     => $buyerBudi->id_users,
            'rating'             => 4,
            'comment'            => 'Pengiriman cepat pakai kurir khusus Hub, sampai rumah masih dingin dan segar. Next pasti order lagi buat stok mingguan.',
            'created_at'         => $tglBudi,
        ]);

        // Pesanan Selesai untuk Dewi (Produk 1 - 10 Okt 2026)
        $tglDewi = Carbon::create(2026, 10, 10, 9, 45, 0);
        $orderDewi = Order::create([
            'order_number'    => 'HSL-261010-034',
            'status_pesanan'  => 'Selesai',
            'subtotal_amount' => 85000,
            'shipping_cost'   => 15000,
            'total_amount'    => 100000,
            'users_id_users'  => $buyerDewi->id_users,
            'created_at'      => $tglDewi,
            'updated_at'      => $tglDewi,
        ]);
        OrderItem::create([
            'orders_id_orders'   => $orderDewi->id_orders,
            'product_id_product' => $produk1->id_product,
            'quantity'           => 1,
            'price'              => 85000,
        ]);
        $createPayment($orderDewi, 'COD', 'paid', $tglDewi);
        Review::create([
            'product_id_product' => $produk1->id_product,
            'orders_id_orders'   => $orderDewi->id_orders,
            'users_id_users'     => $buyerDewi->id_users,
            'rating'             => 5,
            'comment'            => 'Daging kakapnya padat dan tidak berbau amis. Ice box masih dingin saat diterima, segel kemasan juga utuh. Cocok untuk stok masak keluarga.',
            'created_at'         => $tglDewi,
        ]);

        // Pesanan Selesai Milik Hilya (Belum Diulas - Siap Uji Kirim Ulasan pada Produk 1)
        $tglHilya1 = Carbon::create(2026, 10, 20, 14, 30, 0);
        $orderHilya1 = Order::create([
            'order_number'    => 'HSL-261018-082',
            'status_pesanan'  => 'Selesai',
            'subtotal_amount' => 85000,
            'shipping_cost'   => 15000,
            'total_amount'    => 100000,
            'users_id_users'  => $pembeli->id_users,
            'created_at'      => $tglHilya1,
            'updated_at'      => $tglHilya1,
        ]);
        OrderItem::create([
            'orders_id_orders'   => $orderHilya1->id_orders,
            'product_id_product' => $produk1->id_product,
            'quantity'           => 1,
            'price'              => 85000,
        ]);
        $createPayment($orderHilya1, 'QRIS', 'paid', $tglHilya1);

        // Pesanan Selesai Milik Hilya (Sudah Diulas - Produk 2)
        $tglHilya2 = Carbon::create(2026, 10, 17, 10, 15, 0);
        $orderHilya2 = Order::create([
            'order_number'    => 'HSL-251017-041',
            'status_pesanan'  => 'Selesai',
            'subtotal_amount' => 95000,
            'shipping_cost'   => 15000,
            'total_amount'    => 110000,
            'users_id_users'  => $pembeli->id_users,
            'created_at'      => $tglHilya2,
            'updated_at'      => $tglHilya2,
        ]);
        OrderItem::create([
            'orders_id_orders'   => $orderHilya2->id_orders,
            'product_id_product' => $produk2->id_product,
            'quantity'           => 1,
            'price'              => 95000,
        ]);
        $createPayment($orderHilya2, 'QRIS', 'paid', $tglHilya2);
        Review::create([
            'product_id_product' => $produk2->id_product,
            'orders_id_orders'   => $orderHilya2->id_orders,
            'users_id_users'     => $pembeli->id_users,
            'rating'             => 5,
            'comment'            => 'Pesanan tiba dalam kondisi sangat beku dan packing styrofoam rapat sekali. Udang vaname segar.',
            'created_at'         => Carbon::create(2026, 10, 17, 11, 0, 0),
        ]);

        // 121 Ulasan Terverifikasi Tambahan untuk Produk 1 (Total 124 ulasan sesuai mockup Figma)
        $dummyRatings = array_merge(
            array_fill(0, 102, 5),
            array_fill(0, 15, 4),
            array_fill(0, 3, 3),
            array_fill(0, 1, 2)
        );
        $methods = ['QRIS', 'Virtual Account', 'COD'];

        foreach ($dummyRatings as $idx => $r) {
            $randomBuyer = ($idx % 2 === 0) ? $buyerBudi : $buyerDewi;
            $orderDate   = Carbon::create(2026, 9, 1 + ($idx % 28), 10, 0, 0);

            $orderDummy = Order::create([
                'order_number'    => 'HSL-2609' . str_pad($idx + 10, 3, '0', STR_PAD_LEFT),
                'status_pesanan'  => 'Selesai',
                'subtotal_amount' => 85000,
                'shipping_cost'   => 15000,
                'total_amount'    => 100000,
                'users_id_users'  => $randomBuyer->id_users,
                'created_at'      => $orderDate,
                'updated_at'      => $orderDate,
            ]);
            OrderItem::create([
                'orders_id_orders'   => $orderDummy->id_orders,
                'product_id_product' => $produk1->id_product,
                'quantity'           => 1,
                'price'              => 85000,
            ]);
            $createPayment($orderDummy, $methods[$idx % 3], 'paid', $orderDate);
            Review::create([
                'product_id_product' => $produk1->id_product,
                'orders_id_orders'   => $orderDummy->id_orders,
                'users_id_users'     => $randomBuyer->id_users,
                'rating'             => $r,
                'comment'            => $r >= 4 ? 'Kualitas tangkapan nelayan sangat memuaskan, ikan segar dan pengiriman tepat waktu.' : 'Kondisi ikan baik, waktu pengiriman agak mepet.',
                'created_at'         => $orderDate,
            ]);
        }

        // 8. Transaksi Lunas Bulan Berjalan & 7 Hari Terakhir (Lintas Kategori Produk)
        // A. 4 Hari Lalu - Kepiting Bakau (Kategori: Udang & Kepiting)
        $tglRecent1 = now()->subDays(4)->setTime(10, 30);
        $orderRecent1 = Order::create([
            'order_number'    => 'ORD-' . $tglRecent1->format('Ymd') . '-KPT1',
            'status_pesanan'  => 'Selesai',
            'subtotal_amount' => 240000,
            'shipping_cost'   => 15000,
            'total_amount'    => 255000,
            'users_id_users'  => $buyerSiti->id_users,
            'created_at'      => $tglRecent1,
            'updated_at'      => $tglRecent1,
        ]);
        OrderItem::create([
            'orders_id_orders'   => $orderRecent1->id_orders,
            'product_id_product' => $produk3->id_product,
            'quantity'           => 2,
            'price'              => 120000,
        ]);
        $createPayment($orderRecent1, 'QRIS', 'paid', $tglRecent1);

        // B. 2 Hari Lalu - Cumi-Cumi Segar (Kategori: Cumi-Cumi)
        $tglRecent2 = now()->subDays(2)->setTime(14, 15);
        $orderRecent2 = Order::create([
            'order_number'    => 'ORD-' . $tglRecent2->format('Ymd') . '-CMI2',
            'status_pesanan'  => 'Selesai',
            'subtotal_amount' => 180000,
            'shipping_cost'   => 15000,
            'total_amount'    => 195000,
            'users_id_users'  => $buyerBudi->id_users,
            'created_at'      => $tglRecent2,
            'updated_at'      => $tglRecent2,
        ]);
        OrderItem::create([
            'orders_id_orders'   => $orderRecent2->id_orders,
            'product_id_product' => $produk6->id_product,
            'quantity'           => 3,
            'price'              => 60000,
        ]);
        $createPayment($orderRecent2, 'Virtual Account', 'paid', $tglRecent2);

        // C. Hari Ini - Udang Vaname + Ikan Tuna (COD Paid)
        $tglRecent3 = now()->subHours(2);
        $orderRecent3 = Order::create([
            'order_number'    => 'ORD-' . $tglRecent3->format('Ymd') . '-MIX3',
            'status_pesanan'  => 'Diproses',
            'subtotal_amount' => 245000,
            'shipping_cost'   => 15000,
            'total_amount'    => 260000,
            'users_id_users'  => $pembeli->id_users,
            'created_at'      => $tglRecent3,
            'updated_at'      => $tglRecent3,
        ]);
        OrderItem::create([
            'orders_id_orders'   => $orderRecent3->id_orders,
            'product_id_product' => $produk2->id_product,
            'quantity'           => 1,
            'price'              => 95000,
        ]);
        OrderItem::create([
            'orders_id_orders'   => $orderRecent3->id_orders,
            'product_id_product' => $produk4->id_product,
            'quantity'           => 2,
            'price'              => 75000,
        ]);
        $createPayment($orderRecent3, 'COD', 'paid', $tglRecent3);

        // 9. Pesanan Baru Masuk (Status: Menunggu Pembayaran & Payment: pending)
        $tglPending1 = now()->subMinutes(45);
        $orderPending1 = Order::create([
            'order_number'    => 'ORD-' . $tglPending1->format('Ymd') . '-NEW1',
            'status_pesanan'  => 'Menunggu Pembayaran',
            'subtotal_amount' => 200000,
            'shipping_cost'   => 15000,
            'total_amount'    => 215000,
            'users_id_users'  => $buyerDewi->id_users,
            'created_at'      => $tglPending1,
            'updated_at'      => $tglPending1,
        ]);
        OrderItem::create([
            'orders_id_orders'   => $orderPending1->id_orders,
            'product_id_product' => $produk5->id_product,
            'quantity'           => 1,
            'price'              => 200000,
        ]);
        $createPayment($orderPending1, 'QRIS', 'pending', $tglPending1);

        $tglPending2 = now()->subMinutes(15);
        $orderPending2 = Order::create([
            'order_number'    => 'ORD-' . $tglPending2->format('Ymd') . '-NEW2',
            'status_pesanan'  => 'Menunggu Pembayaran',
            'subtotal_amount' => 170000,
            'shipping_cost'   => 15000,
            'total_amount'    => 185000,
            'users_id_users'  => $buyerSiti->id_users,
            'created_at'      => $tglPending2,
            'updated_at'      => $tglPending2,
        ]);
        OrderItem::create([
            'orders_id_orders'   => $orderPending2->id_orders,
            'product_id_product' => $produk1->id_product,
            'quantity'           => 2,
            'price'              => 85000,
        ]);
        $createPayment($orderPending2, 'Virtual Account', 'pending', $tglPending2);
    }
}