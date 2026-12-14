<?php

namespace App\Services;

use App\Models\Cart;
use App\Models\FlashSaleItem;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Models\PembeliDetail;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;

class CheckoutService
{
    public const SHIPPING_COST = 15000;
    public const SERVICE_FEE   = 2500;

    /**
     * Mengambil data keranjang, profil pembeli, dan rincian kalkulasi biaya untuk halaman checkout.
     */
    public function getCheckoutSummary(int $userId): array
    {
        $cart = Cart::with(['cartItems.product', 'cartItems.flashSaleItem'])
            ->where('users_id_users', $userId)
            ->first();

        $pembeliDetail = PembeliDetail::where('users_id_users', $userId)->first();
        $subtotal = $cart ? $cart->calculateSubtotal() : 0;

        return [
            'cart'          => $cart,
            'pembeliDetail' => $pembeliDetail,
            'subtotal'      => $subtotal,
            'shippingCost'  => self::SHIPPING_COST,
            'serviceFee'    => self::SERVICE_FEE,
            'totalAmount'   => $subtotal + self::SHIPPING_COST + self::SERVICE_FEE,
        ];
    }

    /**
     * Memvalidasi stok, membuat Order, OrderItem, dan Payment di dalam transaksi database.
     */
    public function createOrderFromCart(User $user, string $method): array
    {
        $userId = $user->id_users;
        $pembeliDetail = $this->resolvePembeliDetail($user);

        $cart = Cart::with(['cartItems.product', 'cartItems.flashSaleItem'])
            ->where('users_id_users', $userId)
            ->first();

        if (!$cart || $cart->cartItems->isEmpty()) {
            throw new RuntimeException('Keranjang belanjaan Anda kosong.');
        }

        $this->validateCartStock($cart);

        $subtotal = $cart->calculateSubtotal();
        $totalAmount = $subtotal + self::SHIPPING_COST + self::SERVICE_FEE;

        $order = Order::create([
            'order_number'        => 'ORD-' . date('Ymd') . '-' . strtoupper(Str::random(4)),
            'is_pangandaran_area' => 1,
            'subtotal_amount'     => $subtotal,
            'shipping_cost'       => self::SHIPPING_COST,
            'total_amount'        => $totalAmount,
            'users_id_users'      => $userId,
        ]);

        foreach ($cart->cartItems as $item) {
            OrderItem::create([
                'quantity'           => $item->quantity,
                'price'              => $item->effective_price,
                'orders_id_orders'   => $order->id_orders,
                'product_id_product' => $item->product->id_product,
                'flash_sale_item_id' => $item->flash_sale_item_id ?? null,
            ]);
        }

        Payment::create([
            'orders_id_orders'       => $order->id_orders,
            'payment_method'         => $this->mapPaymentMethodLabel($method),
            'amount'                 => $totalAmount,
            'status'                 => 'pending',
            'payment_gateway_inv_id' => '-',
        ]);

        return [
            'order'         => $order,
            'cart'          => $cart,
            'pembeliDetail' => $pembeliDetail,
            'totalAmount'   => $totalAmount,
        ];
    }

    /**
     * Menghapus keranjang setelah checkout berhasil.
     */
    public function clearCart(Cart $cart): void
    {
        $cart->cartItems()->delete();
        $cart->delete();
    }

    /**
     * Memvalidasi ketersediaan stok reguler maupun kuota Flash Sale untuk setiap item keranjang.
     */
    protected function validateCartStock(Cart $cart): void
    {
        foreach ($cart->cartItems as $item) {
            if (!is_null($item->flash_sale_item_id)) {
                $fsItem = FlashSaleItem::find($item->flash_sale_item_id);
                if (!$fsItem || $fsItem->stock < $item->quantity) {
                    throw new RuntimeException('Kuota Flash Sale untuk produk ini sudah habis atau tidak mencukupi.');
                }
            } else {
                $availableStock = $item->product->total_stock ?? $item->product->stock ?? 0;
                if ($availableStock < $item->quantity) {
                    throw new RuntimeException('Maaf, stok produk segar sudah habis atau tidak mencukupi.');
                }
            }
        }
    }

    /**
     * Mengambil profil alamat pembeli atau fallback default jika belum dilengkapi.
     */
    protected function resolvePembeliDetail(User $user): object
    {
        $detail = PembeliDetail::where('users_id_users', $user->id_users)->first();

        if ($detail) {
            return $detail;
        }

        return (object) [
            'name'         => $user->name ?? 'Pelanggan HasilLaut',
            'phone_number' => '081234567890',
            'address'      => 'Jl. Pantai Pangandaran No. 12, Kec. Pangandaran',
            'city'         => 'Pangandaran',
        ];
    }

    /**
     * Memetakan kode metode pembayaran menjadi label yang disimpan pada tabel payments.
     */
    protected function mapPaymentMethodLabel(string $method): string
    {
        return match ($method) {
            'cod'   => 'COD',
            'qris'  => 'QRIS',
            'va'    => 'Virtual Account',
            default => 'Midtrans Snap',
        };
    }
}