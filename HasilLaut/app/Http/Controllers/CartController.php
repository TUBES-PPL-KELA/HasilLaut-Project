<?php

namespace App\Http\Controllers;

use App\DataTransferObjects\Coordinate;
use App\Services\CartService;
use App\Services\ShippingCostService;
use Illuminate\Http\Request;

class CartController extends Controller
{
    public function __construct(
        private readonly CartService $cartService,
        private readonly ShippingCostService $shippingCostService,
    ) {}

    public function index(Request $request)
    {
        $searchQuery = $request->string('q')->toString();
        $origin = $this->extractCoordinate($request, 'origin_lat', 'origin_lon');
        $destination = $this->extractCoordinate($request, 'dest_lat', 'dest_lon');

        $summary = $this->cartService->getCartSummary(
            userId: (int) $request->user()->id,
            query: $searchQuery,
            origin: $origin,
            destination: $destination,
        );

        return view('cart.index', $summary);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'product_id' => ['required', 'integer'],
            'quantity' => ['required', 'integer', 'min:1'],
        ]);

        $this->cartService->addItem(
            userId: (int) $request->user()->id,
            productId: (int) $validated['product_id'],
            quantity: (int) $validated['quantity'],
        );

        return back()->with('success', 'Produk berhasil ditambahkan ke keranjang.');
    }

    public function update(Request $request, int $itemId)
    {
        $validated = $request->validate([
            'quantity' => ['required', 'integer', 'min:0'],
        ]);

        $this->cartService->updateItemQuantity(
            userId: (int) $request->user()->id,
            itemId: $itemId,
            quantity: (int) $validated['quantity'],
        );

        return back()->with('success', 'Keranjang berhasil diperbarui.');
    }

    public function buyNow(Request $request)
    {
        $validated = $request->validate([
            'product_id' => ['required', 'integer'],
            'quantity' => ['required', 'integer', 'min:1'],
        ]);

        $checkoutData = $this->cartService->buyNow(
            userId: (int) $request->user()->id,
            productId: (int) $validated['product_id'],
            quantity: (int) $validated['quantity'],
        );

        return view('checkout.buy-now', $checkoutData);
    }

    public function hitungEstimasiOngkir(Request $request)
    {
        $validated = $request->validate([
            'origin_lat' => ['required', 'numeric'],
            'origin_lon' => ['required', 'numeric'],
            'dest_lat' => ['required', 'numeric'],
            'dest_lon' => ['required', 'numeric'],
            'weight_kg' => ['required', 'numeric', 'min:0.1'],
        ]);

        $origin = Coordinate::fromLatLng($validated['origin_lat'], $validated['origin_lon']);
        $destination = Coordinate::fromLatLng($validated['dest_lat'], $validated['dest_lon']);

        $estimate = $this->shippingCostService->hitungEstimasiOngkir(
            $origin,
            $destination,
            (float) $validated['weight_kg'],
        );

        return response()->json($estimate);
    }

    private function extractCoordinate(Request $request, string $latKey, string $lonKey): ?Coordinate
    {
        if (! $request->filled($latKey) || ! $request->filled($lonKey)) {
            return null;
        }

        return Coordinate::fromLatLng($request->input($latKey), $request->input($lonKey));
    }
}