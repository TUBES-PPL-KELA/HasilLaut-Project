<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\User;
use App\Models\Category;
use App\Models\Product;
use App\Models\InventoryBatch;
use App\Models\PembeliDetail;
use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Review;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Buat User Admin
        $admin = User::updateOrCreate(
            ['username' => 'admin_pangandaran'],
            [
                'name' => 'Andi M. (Admin)',
                'password' => Hash::make('password123'),
                'role' => 'admin',
            ]
        );

        // 2. Buat User Pembeli (Hilya Shafwa)
        $pembeli = User::updateOrCreate(
            ['username' => 'hilya'],
            [
                'name' => 'Hilya Shafwa Najla Abadi',
                'password' => Hash::make('password123'),
                'role' => 'pembeli',
            ]
        );

        PembeliDetail::updateOrCreate(
            ['users_id_users' => $pembeli->id_users],
            [
                'name' => 'Hilya Shafwa Najla Abadi',
                'phone_number' => '081234567890',
                'address' => 'Jl. Pantai Pangandaran No. 12, Kec. Pangandaran',
            ]
        );

        // 3. Buat Kategori Komoditas Laut
        $kategoriIkan = Category::firstOrCreate(['name' => 'Ikan Segar']);
        $kategoriUdang = Category::firstOrCreate(['name' => 'Udang & Kepiting']);
        $kategoriCumi = Category::firstOrCreate(['name' => 'Cumi-Cumi']);

        // 4. Buat 6 Produk Utama (Kakap Merah, Udang Vaname, Kepiting Bakau, Tuna, Salmon, Cumi-Cumi)
        // Gambar menggunakan file riil lokal yang ada di storage/app/public/products
        $produk1 = Product::create([
            'name' => 'Ikan Kakap Merah Segar (Loin)',
            'description' => 'Ikan kakap merah segar kualitas ekspor tangkapan nelayan pesisir Pangandaran, terjaga suhu dingin 0-4°C.',
            'price' => 85000,
            'image' => 'products/689vTLCChn9Q1ndSIVzHFS77avzPAj7hjId0ZkWl.jpg',
            'max_storage_days' => 5,
            'hub_name' => 'Hub Pangandaran',
            'is_top_tren' => true,
            'categories_id_categories' => $kategoriIkan->id_categories,
        ]);

        $produk2 = Product::create([
            'name' => 'Udang Vaname Laut Segar',
            'description' => 'Udang vaname segar berukuran seragam, daging manis, kenyal, dan padat hasil budidaya tambak pesisir ramah lingkungan.',
            'price' => 95000,
            'image' => 'products/35vvWApwauPIcKK4WEIcMYtgP40h9OX2qyx3W5kV.jpg',
            'max_storage_days' => 4,
            'hub_name' => 'Hub Pangandaran',
            'is_top_tren' => true,
            'categories_id_categories' => $kategoriUdang->id_categories,
        ]);

        $produk3 = Product::create([
            'name' => 'Kepiting Bakau Segar',
            'description' => 'Kepiting bakau hidup berkualitas super dengan capit padat berisi daging manis dan gurih alami.',
            'price' => 120000,
            'image' => 'products/cvlzoE6Fnhm3Cc44CyDgYu0JnLxto89H8I0MwjuT.jpg',
            'max_storage_days' => 3,
            'hub_name' => 'Hub Pangandaran',
            'is_top_tren' => true,
            'categories_id_categories' => $kategoriUdang->id_categories,
        ]);

        $produk4 = Product::create([
            'name' => 'Ikan Tuna Segar',
            'description' => 'Ikan tuna segar tangkapan laut dalam nelayan tradisional, kaya protein tinggi dan omega-3 tanpa bahan pengawet.',
            'price' => 75000,
            'image' => 'products/xu4x0kk0h1GkCefYeFKUI8i97HpVokMDzS6tHybV.jpg',
            'max_storage_days' => 5,
            'hub_name' => 'Hub Pangandaran',
            'is_top_tren' => true,
            'categories_id_categories' => $kategoriIkan->id_categories,
        ]);

        $produk5 = Product::create([
            'name' => 'Ikan Salmon Segar',
            'description' => 'Ikan salmon segar pilihan dengan daging lembut, juicy, segar beku terjaga standar rantai dingin terpercaya.',
            'price' => 200000,
            'image' => 'products/4Lbr7G68kdEvgRnUrAOIW4f1dUifzmWeXv6yDHIl.jpg',
            'max_storage_days' => 5,
            'hub_name' => 'Hub Pangandaran',
            'is_top_tren' => true,
            'categories_id_categories' => $kategoriIkan->id_categories,
        ]);

        $produk6 = Product::create([
            'name' => 'Cumi-Cumi Segar',
            'description' => 'Cumi-cumi sero segar pilihan dengan tekstur kenyal dan empuk, cocok digoreng tepung atau ditumis bumbu pedas.',
            'price' => 60000,
            'image' => 'products/g5ESn8c1hDbIKx0TpxVAHj8AjIfhKLpXsWJPE7Ao.jpg',
            'max_storage_days' => 4,
            'hub_name' => 'Hub Pangandaran',
            'is_top_tren' => true,
            'categories_id_categories' => $kategoriCumi->id_categories,
        ]);

        // 5. Buat Batch Inventaris Fisik (Semua Produk Memiliki Stok Aktif > 0 kg)
        InventoryBatch::create([
            'received_date' => now()->subDay()->toDateString(),
            'stock' => 45.0,
            'purchase_price' => 60000,
            'users_id_users' => $admin->id_users,
            'product_id_product' => $produk1->id_product,
        ]);

        InventoryBatch::create([
            'received_date' => now()->subDay()->toDateString(),
            'stock' => 35.0,
            'purchase_price' => 70000,
            'users_id_users' => $admin->id_users,
            'product_id_product' => $produk2->id_product,
        ]);

        InventoryBatch::create([
            'received_date' => now()->toDateString(),
            'stock' => 25.0,
            'purchase_price' => 90000,
            'users_id_users' => $admin->id_users,
            'product_id_product' => $produk3->id_product,
        ]);

        InventoryBatch::create([
            'received_date' => now()->toDateString(),
            'stock' => 30.0,
            'purchase_price' => 55000,
            'users_id_users' => $admin->id_users,
            'product_id_product' => $produk4->id_product,
        ]);

        InventoryBatch::create([
            'received_date' => now()->toDateString(),
            'stock' => 50.0,
            'purchase_price' => 150000,
            'users_id_users' => $admin->id_users,
            'product_id_product' => $produk5->id_product,
        ]);

        InventoryBatch::create([
            'received_date' => now()->toDateString(),
            'stock' => 60.0,
            'purchase_price' => 45000,
            'users_id_users' => $admin->id_users,
            'product_id_product' => $produk6->id_product,
        ]);

        // 6. Buat Keranjang & Item Keranjang untuk Pengujian
        $cart = Cart::create([
            'users_id_users' => $pembeli->id_users,
        ]);

        CartItem::create([
            'carts_id_carts' => $cart->id_carts,
            'product_id_product' => $produk1->id_product,
            'quantity' => 2,
        ]);

        CartItem::create([
            'carts_id_carts' => $cart->id_carts,
            'product_id_product' => $produk2->id_product,
            'quantity' => 1,
        ]);

        // 7. Data Pesanan & Ulasan Produk (PBI-17) Sesuai Desain Figma
        $buyerSiti = User::updateOrCreate(
            ['username' => 'siti_rahmawati'],
            [
                'name' => 'Siti Rahmawati',
                'password' => Hash::make('password123'),
                'role' => 'pembeli',
            ]
        );

        $buyerBudi = User::updateOrCreate(
            ['username' => 'budi_santoso'],
            [
                'name' => 'Budi Santoso',
                'password' => Hash::make('password123'),
                'role' => 'pembeli',
            ]
        );

        $buyerDewi = User::updateOrCreate(
            ['username' => 'dewi_lestari'],
            [
                'name' => 'Dewi Lestari',
                'password' => Hash::make('password123'),
                'role' => 'pembeli',
            ]
        );

        // Pesanan Selesai untuk Siti (Produk 1)
        $orderSiti = Order::create([
            'order_number' => 'HSL-261014-012',
            'status_pesanan' => 'Selesai',
            'subtotal_amount' => 85000,
            'shipping_cost' => 15000,
            'total_amount' => 100000,
            'users_id_users' => $buyerSiti->id_users,
        ]);
        OrderItem::create([
            'orders_id_orders' => $orderSiti->id_orders,
            'product_id_product' => $produk1->id_product,
            'quantity' => 1,
            'price' => 85000,
        ]);
        Review::create([
            'product_id_product' => $produk1->id_product,
            'orders_id_orders' => $orderSiti->id_orders,
            'users_id_users' => $buyerSiti->id_users,
            'rating' => 5,
            'comment' => 'Ikannya bener-bener masih segar banget kayak baru ditangkap dari laut! Pengemasan es batunya juga rapi, daging ikannya manis waktu dimasak kuah kuning. Mantap HasilLaut!',
            'created_at' => \Carbon\Carbon::create(2026, 10, 14, 15, 0, 0),
        ]);

        // Pesanan Selesai untuk Budi (Produk 1)
        $orderBudi = Order::create([
            'order_number' => 'HSL-261012-088',
            'status_pesanan' => 'Selesai',
            'subtotal_amount' => 85000,
            'shipping_cost' => 15000,
            'total_amount' => 100000,
            'users_id_users' => $buyerBudi->id_users,
            'created_at' => \Carbon\Carbon::create(2026, 10, 12, 11, 20, 0),
        ]);
        OrderItem::create([
            'orders_id_orders' => $orderBudi->id_orders,
            'product_id_product' => $produk1->id_product,
            'quantity' => 1,
            'price' => 85000,
        ]);
        Review::create([
            'product_id_product' => $produk1->id_product,
            'orders_id_orders' => $orderBudi->id_orders,
            'users_id_users' => $buyerBudi->id_users,
            'rating' => 4,
            'comment' => 'Pengiriman cepat pakai kurir khusus Hub, sampai rumah masih dingin dan segar. Next pasti order lagi buat stok mingguan.',
            'created_at' => \Carbon\Carbon::create(2026, 10, 12, 11, 20, 0),
        ]);

        // Pesanan Selesai untuk Dewi (Produk 1)
        $orderDewi = Order::create([
            'order_number' => 'HSL-261010-034',
            'status_pesanan' => 'Selesai',
            'subtotal_amount' => 85000,
            'shipping_cost' => 15000,
            'total_amount' => 100000,
            'users_id_users' => $buyerDewi->id_users,
            'created_at' => \Carbon\Carbon::create(2026, 10, 10, 9, 45, 0),
        ]);
        OrderItem::create([
            'orders_id_orders' => $orderDewi->id_orders,
            'product_id_product' => $produk1->id_product,
            'quantity' => 1,
            'price' => 85000,
        ]);
        Review::create([
            'product_id_product' => $produk1->id_product,
            'orders_id_orders' => $orderDewi->id_orders,
            'users_id_users' => $buyerDewi->id_users,
            'rating' => 5,
            'comment' => 'Daging kakapnya padat dan tidak berbau amis. Ice box masih dingin saat diterima, segel kemasan juga utuh. Cocok untuk stok masak keluarga.',
            'created_at' => \Carbon\Carbon::create(2026, 10, 10, 9, 45, 0),
        ]);

        // Pesanan Selesai Milik Hilya (Belum Diulas - Siap Uji Kirim Ulasan pada Produk 1)
        $orderHilya1 = Order::create([
            'order_number' => 'HSL-261018-082',
            'status_pesanan' => 'Selesai',
            'subtotal_amount' => 85000,
            'shipping_cost' => 15000,
            'total_amount' => 100000,
            'users_id_users' => $pembeli->id_users,
            'created_at' => \Carbon\Carbon::create(2026, 10, 20, 14, 30, 0),
        ]);
        OrderItem::create([
            'orders_id_orders' => $orderHilya1->id_orders,
            'product_id_product' => $produk1->id_product,
            'quantity' => 1,
            'price' => 85000,
        ]);

        // Pesanan Selesai Milik Hilya (Sudah Diulas - Siap Uji Status "Sudah Mengulas" Sesuai Mockup)
        $orderHilya2 = Order::create([
            'order_number' => 'HSL-251017-041',
            'status_pesanan' => 'Selesai',
            'subtotal_amount' => 95000,
            'shipping_cost' => 15000,
            'total_amount' => 110000,
            'users_id_users' => $pembeli->id_users,
            'created_at' => \Carbon\Carbon::create(2026, 10, 17, 10, 15, 0),
        ]);
        OrderItem::create([
            'orders_id_orders' => $orderHilya2->id_orders,
            'product_id_product' => $produk2->id_product,
            'quantity' => 1,
            'price' => 95000,
        ]);
        Review::create([
            'product_id_product' => $produk2->id_product,
            'orders_id_orders' => $orderHilya2->id_orders,
            'users_id_users' => $pembeli->id_users,
            'rating' => 5,
            'comment' => 'Pesanan tiba dalam kondisi sangat beku dan packing styrofoam rapat sekali. Udang vaname segar.',
            'created_at' => \Carbon\Carbon::create(2026, 10, 17, 11, 0, 0),
        ]);

        // 121 Ulasan Terverifikasi Tambahan untuk Mencapai Total 124 Sesuai Mockup Figma (104 bintang 5, 16 bintang 4, 3 bintang 3, 1 bintang 2, 0 bintang 1)
        // Saat ini sudah ada 2 ulasan bintang 5 (Siti, Dewi) dan 1 bintang 4 (Budi).
        // Kita tambahkan 102 bintang 5, 15 bintang 4, 3 bintang 3, 1 bintang 2 = 121 ulasan.
        $dummyRatings = array_merge(
            array_fill(0, 102, 5),
            array_fill(0, 15, 4),
            array_fill(0, 3, 3),
            array_fill(0, 1, 2)
        );

        foreach ($dummyRatings as $idx => $r) {
            $randomBuyer = ($idx % 2 === 0) ? $buyerBudi : $buyerDewi;
            $orderDummy = Order::create([
                'order_number' => 'HSL-2609' . str_pad($idx + 10, 3, '0', STR_PAD_LEFT),
                'status_pesanan' => 'Selesai',
                'subtotal_amount' => 85000,
                'shipping_cost' => 15000,
                'total_amount' => 100000,
                'users_id_users' => $randomBuyer->id_users,
                'created_at' => \Carbon\Carbon::create(2026, 9, 1 + ($idx % 28), 10, 0, 0),
            ]);
            OrderItem::create([
                'orders_id_orders' => $orderDummy->id_orders,
                'product_id_product' => $produk1->id_product,
                'quantity' => 1,
                'price' => 85000,
            ]);
            Review::create([
                'product_id_product' => $produk1->id_product,
                'orders_id_orders' => $orderDummy->id_orders,
                'users_id_users' => $randomBuyer->id_users,
                'rating' => $r,
                'comment' => $r >= 4 ? 'Kualitas tangkapan nelayan sangat memuaskan, ikan segar dan pengiriman tepat waktu.' : 'Kondisi ikan baik, waktu pengiriman agak mepet.',
                'created_at' => \Carbon\Carbon::create(2026, 9, 1 + ($idx % 28), 10, 0, 0),
            ]);
        }
    }
}
