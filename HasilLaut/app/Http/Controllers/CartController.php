<?php

namespace App\Http\Controllers;

use App\DataTransferObjects\Coordinate;
use App\Models\Cart;
use App\Models\CartItem;
use App\Models\FlashSaleItem;
use App\Models\Product;
use App\Services\CartService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CartController extends Controller
{
    public function __construct(
        private readonly CartService $cartService,
    ) {}

    public function index(Request $request)
    {
        $userId = (int) Auth::id();
        $cart = Cart::where('users_id_users', $userId)->first();

        [$origin, $destination] = $this->resolveCoordinates($userId, $cart);

        $summary = $this->cartService->getCartSummary(
            $userId,
            $request->query('search'),
            $origin,
            $destination
        );

        $cartItems = $summary['items'];
        $isCartEmpty = $cartItems->isEmpty();
        $totalHarga = $summary['subtotal'];
        $totalBerat = $summary['total_weight_kg'];
        $estimasiOngkir = (int) ($summary['shipping']['cost'] ?? 0);
        $totalBelanja = $totalHarga + $estimasiOngkir;

        return view('pembeli.cart', compact(
            'cartItems',
            'isCartEmpty',
            'totalHarga',
            'totalBerat',
            'estimasiOngkir',
            'totalBelanja',
            'cart'
        ));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'product_id' => 'required|exists:product,id_product',
            'flash_sale_item_id' => 'nullable|exists:flash_sale_item,id_flash_sale_item',
            'quantity' => 'nullable|integer|min:1',
        ]);

        $userId = (int) Auth::id();
        $productId = (int) $validated['product_id'];
        $qty = (int) ($validated['quantity'] ?? 1);
        $flashSaleId = $validated['flash_sale_item_id'] ?? null;

        try {
            if ($flashSaleId) {
                $flashSale = FlashSaleItem::findOrFail($flashSaleId);
                if ($flashSale->stock < $qty) {
                    return back()->with('error', 'Maaf, stok promo produk ini sudah tidak mencukupi.');
                }

                $cart = Cart::firstOrCreate(['users_id_users' => $userId]);
                $existingItem = CartItem::where('carts_id_carts', $cart->id_carts)
                    ->where('product_id_product', $productId)
                    ->where('flash_sale_item_id', $flashSaleId)
                    ->first();

                $newQty = ($existingItem?->quantity ?? 0) + $qty;
                if ($newQty > $flashSale->stock) {
                    return back()->with('error', 'Jumlah di keranjang melebihi sisa stok Flash Sale (' . $flashSale->stock . ' kg).');
                }

                if ($existingItem) {
                    $existingItem->update(['quantity' => $newQty]);
                } else {
                    CartItem::create([
                        'carts_id_carts' => $cart->id_carts,
                        'product_id_product' => $productId,
                        'flash_sale_item_id' => $flashSaleId,
                        'quantity' => $qty,
                    ]);
                }
            } else {
                $this->cartService->addItem($userId, $productId, $qty);
            }
        } catch (ValidationException $e) {
            return back()->with('error', collect($e->errors())->flatten()->first() ?? 'Stok produk tidak mencukupi.');
        }

        if ($request->input('redirect_to') === 'checkout') {
            return redirect()->route('pembeli.checkout.index');
        }

        return back()->with('success', 'Produk berhasil ditambahkan ke keranjang!');
    }

    public function buyNow(Request $request)
    {
        $validated = $request->validate([
            'product_id' => 'required|exists:product,id_product',
            'flash_sale_item_id' => 'nullable|exists:flash_sale_item,id_flash_sale_item',
            'quantity' => 'nullable|numeric|min:1',
        ]);

        $userId = (int) Auth::id();
        $productId = (int) $validated['product_id'];
        $qty = (int) ($validated['quantity'] ?? 1);
        $flashSaleId = $validated['flash_sale_item_id'] ?? null;

        try {
            if ($flashSaleId) {
                $flashSale = FlashSaleItem::findOrFail($flashSaleId);
                if ($flashSale->stock < $qty) {
                    return back()->with('error', 'Maaf, stok promo produk ini sudah tidak mencukupi.');
                }
                $price = $flashSale->price ?? $flashSale->harga ?? 0;
            } else {
                $direct = $this->cartService->buyNow($userId, $productId, $qty);
                $price = $direct['product']->price ?? 0;
            }
        } catch (ValidationException $e) {
            return back()->with('error', collect($e->errors())->flatten()->first() ?? 'Stok produk tidak mencukupi.');
        }

        session()->put('direct_checkout', [
            'product_id' => $productId,
            'flash_sale_item_id' => $flashSaleId,
            'quantity' => $qty,
            'price' => $price,
        ]);

        return redirect('/pembeli/checkout');
    }

    public function update(Request $request, $id)
    {
        $validated = $request->validate([
            'quantity' => ['required', 'integer', 'min:0'],
        ]);

        $userId = (int) Auth::id();
        $quantity = (int) $validated['quantity'];

        $cartItem = CartItem::with(['flashSaleItem', 'product'])
            ->whereHas('cart', fn ($q) => $q->where('users_id_users', $userId))
            ->findOrFail($id);

        if ($quantity === 0) {
            $cartItem->delete();
            return redirect()->back()->with('success', 'Item dihapus dari keranjang.');
        }

        if ($cartItem->flashSaleItem && $quantity > $cartItem->flashSaleItem->stock) {
            return redirect()->back()->with('error', 'Maksimal pembelian promo ini adalah ' . $cartItem->flashSaleItem->stock . ' kg.');
        }

        try {
            $this->cartService->updateItemQuantity($userId, (int) $id, $quantity);
        } catch (ValidationException $e) {
            return redirect()->back()->with('error', collect($e->errors())->flatten()->first() ?? 'Kuantitas melebihi stok.');
        }

        return redirect()->back()->with('success', 'Kuantitas keranjang berhasil diperbarui!');
    }

    public function destroy($id)
    {
        $cartItem = CartItem::whereHas('cart', fn ($q) => $q->where('users_id_users', Auth::id()))
            ->findOrFail($id);
        $cartItem->delete();

        return redirect()->back()->with('success', 'Item berhasil dihapus dari keranjang!');
    }

    public function checkout(Request $request)
    {
        $userId = Auth::id();
        $cart = Cart::where('users_id_users', $userId)->first();

        $hasCartItems = $cart
            ? CartItem::where('carts_id_carts', $cart->id_carts)->exists()
            : false;

        $hasDirectCheckout = $request->session()->has('direct_checkout');

        if (!$hasCartItems && !$hasDirectCheckout) {
            return redirect('/pembeli/keranjang')
                ->with('error', 'Keranjang belanja Anda masih kosong. Silakan pilih produk terlebih dahulu sebelum melakukan checkout.');
        }

        if (class_exists(\App\Http\Controllers\CheckoutController::class)) {
            return app(\App\Http\Controllers\CheckoutController::class)->index($request);
        }

        return view('pembeli.checkout');
    }

    /**
     * @return array{0: ?Coordinate, 1: ?Coordinate}
     */
    private function resolveCoordinates(int $userId, ?Cart $cart): array
    {
        $pembeliDetail = DB::table('pembeli_detail')
            ->where('users_id_users', $userId)
            ->first();

        if (
            !$pembeliDetail
            || is_null($pembeliDetail->latitude)
            || is_null($pembeliDetail->longitude)
        ) {
            return [null, null];
        }

        $destination = new Coordinate(
            (float) $pembeliDetail->latitude,
            (float) $pembeliDetail->longitude
        );

        $hubCoords = [
            'pangandaran' => new Coordinate(-7.6889, 108.6506),
            'cirebon'     => new Coordinate(-6.7320, 108.5523),
        ];

        $firstProduct = $cart
            ? CartItem::with('product')->where('carts_id_carts', $cart->id_carts)->first()?->product
            : null;

        $hubNameLower = strtolower(trim((string) ($firstProduct->hub_name ?? '')));
        foreach ($hubCoords as $namaHub => $coord) {
            if ($hubNameLower !== '' && str_contains($hubNameLower, $namaHub)) {
                return [$coord, $destination];
            }
        }

        return [$hubCoords['pangandaran'], $destination];
    }
}