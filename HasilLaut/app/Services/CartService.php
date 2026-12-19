<?php

namespace App\Services;

use App\DataTransferObjects\Coordinate;
use App\Models\Cart;
use App\Models\FlashSaleItem;
use App\Models\Product;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;

class CartService
{
    public function __construct(
        private readonly ShippingCostService $shippingCostService,
    ) {}

    public function getCartSummary(int $userId, ?string $query = null, ?Coordinate $origin = null, ?Coordinate $destination = null): array
    {
        $searchQuery = trim((string) $query);
        $items = $this->fetchCartItems($userId, $searchQuery);

        $subtotal = $this->calculateSubtotal($items);
        $totalWeightKg = $this->calculateTotalWeight($items);

        $shippingEstimate = null;
        if ($origin !== null && $destination !== null && $items->isNotEmpty()) {
            $shippingEstimate = $this->shippingCostService->hitungEstimasiOngkir(
                $origin,
                $destination,
                $totalWeightKg
            );
        }

        return [
            'items' => $items,
            'query' => $searchQuery,
            'subtotal' => $subtotal,
            'total_weight_kg' => $totalWeightKg,
            'shipping' => $shippingEstimate,
        ];
    }

    public function addItem(int $userId, int $productId, int $quantity): void
    {
        $product = Product::findOrFail($productId);
        $this->validateStock($product, $quantity);

        $existingQty = $this->getCurrentItemQuantity($userId, $productId);
        $this->validateStock($product, $existingQty + $quantity);

        $this->persistCartItem($userId, $productId, $existingQty + $quantity);
    }

    public function buyNow(int $userId, int $productId, int $quantity): array
    {
        $product = Product::findOrFail($productId);
        $this->validateStock($product, $quantity);

        $lineSubtotal = (int) $product->price * $quantity;
        $lineWeightKg = (float) ($product->weight ?? 0) * $quantity;

        return [
            'product' => $product,
            'quantity' => $quantity,
            'subtotal' => $lineSubtotal,
            'total_weight_kg' => $lineWeightKg,
        ];
    }

    public function updateItemQuantity(int $userId, int $itemId, int $quantity): void
    {
        if ($quantity <= 0) {
            $this->removeCartItem($userId, $itemId);
            return;
        }

        $item = $this->findUserCartItem($userId, $itemId);
        $this->validateStock($item->product, $quantity, $item->flashSaleItem);

        $item->update(['quantity' => $quantity]);
    }

    public function calculateSubtotal(Collection $items): int
    {
        return (int) $items->sum(function ($item) {
            $price = (int) ($item->product->price ?? $item->price ?? 0);
            $qty = (int) ($item->quantity ?? 0);

            return $price * $qty;
        });
    }

    public function calculateTotalWeight(Collection $items): float
    {
        return (float) $items->sum(function ($item) {
            $weight = (float) ($item->product->weight ?? $item->weight ?? 0);
            $qty = (int) ($item->quantity ?? 0);

            return $weight * $qty;
        });
    }

    private function validateStock(Product $product, int $requestedQuantity, ?FlashSaleItem $flashSale = null): void
    {
        $availableStock = $flashSale ? $flashSale->stock : $product->total_stock;

        if ($requestedQuantity > $availableStock) {
            $message = $flashSale
                ? "Maksimal pembelian promo ini adalah {$availableStock} kg."
                : "Kuantitas melebihi sisa stok gudang! Sisa stok: {$availableStock} kg.";

            throw ValidationException::withMessages(['quantity' => $message]);
        }
    }

    private function fetchCartItems(int $userId, string $query): Collection
    {
        $cart = Cart::where('users_id_users', $userId)->first();

        if (!$cart) {
            return collect();
        }

        return $cart->cartItems()
            ->with('product')
            ->when($query !== '', function ($q) use ($query) {
                $q->whereHas('product', fn ($pq) => $pq->where('name', 'like', "%{$query}%"));
            })
            ->get();
    }

    private function getCurrentItemQuantity(int $userId, int $productId): int
    {
        $cart = Cart::where('users_id_users', $userId)->first();

        if (!$cart) {
            return 0;
        }

        return (int) $cart->cartItems()
            ->where('product_id_product', $productId)
            ->whereNull('flash_sale_item_id')
            ->value('quantity');
    }

    private function persistCartItem(int $userId, int $productId, int $quantity): void
    {
        $cart = Cart::firstOrCreate([
            'users_id_users' => $userId,
        ]);

        $cart->cartItems()->updateOrCreate(
            ['product_id_product' => $productId, 'flash_sale_item_id' => null],
            ['quantity' => $quantity]
        );
    }

    private function findUserCartItem(int $userId, int $itemId): mixed
    {
        $cart = Cart::where('users_id_users', $userId)->firstOrFail();

        return $cart->cartItems()->with(['product', 'flashSaleItem'])->findOrFail($itemId);
    }

    private function removeCartItem(int $userId, int $itemId): void
    {
        $cart = Cart::where('users_id_users', $userId)->first();

        if ($cart) {
            $cart->cartItems()->whereKey($itemId)->delete();
        }
    }
}