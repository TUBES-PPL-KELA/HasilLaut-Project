<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Str;
use App\Models\Category;
use App\Models\FlashSaleItem;
use App\Models\Product;


class KatalogController extends Controller
{
    public function index(Request $request, PencarianIkanController $pencarianController)
    {
        $categoryId = $request->query('category');
        $selectedHub = $request->query('hub');
        $sort = $request->query('sort', 'latest');

        $categories = Category::all();
        $availableHubs = Product::query()
            ->whereNotNull('hub_name')
            ->where('hub_name', '!=', '')
            ->distinct()
            ->pluck('hub_name')
            ->values();

        // 1. Ambil daftar Flash Sale yang masih punya stok
        $flashSaleQuery = FlashSaleItem::with(['inventoryBatch.product.category', 'discount'])
            ->where('stock', '>', 0)
            ->whereHas('inventoryBatch', function ($q) {
                $q->where('stock', '>', 0);
            });

        if ($request->filled('search') || $request->filled('q')) {
            $flashSaleQuery->whereHas('inventoryBatch.product', function ($q) use ($pencarianController, $request) {
                $pencarianController->index($request, $q);
            });
        }

        if ($categoryId) {
            $flashSaleQuery->whereHas('inventoryBatch.product', function ($q) use ($categoryId) {
                $q->where('categories_id_categories', $categoryId);
            });
        }

        if ($selectedHub) {
            $flashSaleQuery->whereHas('inventoryBatch.product', function ($q) use ($selectedHub) {
                $q->whereRaw('LOWER(hub_name) LIKE ?', ['%' . Str::lower($selectedHub) . '%']);
            });
        }

        $flashSaleItems = $flashSaleQuery->get();

        // Data ringkasan untuk Banner Promo
        $maxDiscount = $flashSaleItems->max(fn($item) => $item->discount->percent ?? 0) ?? 0;
        $totalPromoStock = (float) $flashSaleItems->sum('stock');

        // 2. Ambil daftar Katalog Produk Reguler
        $productQuery = Product::with(['category', 'inventoryBatches']);

        if ($categoryId) {
            $productQuery->where('categories_id_categories', $categoryId);
        }

        if ($selectedHub) {
            $productQuery->whereRaw('LOWER(hub_name) LIKE ?', ['%' . Str::lower($selectedHub) . '%']);
        }

        // Suntikkan logika filter pencarian dari PencarianIkanController (PBI-11)
        $search = $pencarianController->index($request, $productQuery);

        $activeFlashSaleStockByBatch = FlashSaleItem::where('stock', '>', 0)
            ->pluck('stock', 'inventory_batches_id_inventory_batches');

        $products = $productQuery->latest()->get()->map(function ($product) use ($activeFlashSaleStockByBatch) {
            $totalBatchStock = (float) $product->inventoryBatches->sum('stock');
            $promoStock = (float) $product->inventoryBatches->sum(function ($batch) use ($activeFlashSaleStockByBatch) {
                return (float) ($activeFlashSaleStockByBatch[$batch->id_inventory_batches] ?? 0);
            });

            $product->available_stock = max(0, $totalBatchStock - $promoStock);
            return $product;
        });

        // Terapkan sorting fleksibel
        $products = match ($sort) {
            'price_asc' => $products->sortBy('price')->values(),
            'price_desc' => $products->sortByDesc('price')->values(),
            'stock_desc' => $products->sortByDesc('available_stock')->values(),
            default => $products,
        };

        return view('pembeli.katalog', compact(
            'categories',
            'availableHubs',
            'flashSaleItems',
            'maxDiscount',
            'totalPromoStock',
            'products',
            'search',
            'categoryId',
            'selectedHub',
            'sort'
        ));
    }

    public function show(Request $request, $id)
    {
        // Ambil detail produk beserta batch stok tersedia (urut FIFO berdasarkan received_date)
        $product = Product::with([
            'inventoryBatches' => function ($query) {
                $query->where('stock', '>', 0)
                    ->orderBy('received_date', 'asc')
                    ->orderBy('id_inventory_batches', 'asc');
            },
        ])->findOrFail($id);

        // Ambil item Flash Sale aktif jika diminta via query atau tersedia untuk batch produk ini
        $flashSaleItemId = $request->query('flash_sale_item_id');

        $flashSaleQuery = FlashSaleItem::with(['discount', 'inventoryBatch'])
            ->where('stock', '>', 0)
            ->whereHas('inventoryBatch', function ($q) use ($id) {
                $q->where('product_id_product', $id)
                    ->where('stock', '>', 0);
            });

        if (!empty($flashSaleItemId)) {
            $flashSaleItem = (clone $flashSaleQuery)
                ->where('id_flash_sale_item', $flashSaleItemId)
                ->first();
        } else {
            $flashSaleItem = $flashSaleQuery->first();
        }

        // Hitung total stok fisik & stok reguler tersedia
        $totalBatchStock = (float) $product->inventoryBatches->sum('stock');
        $promoStock = $flashSaleItem ? (float) $flashSaleItem->stock : 0;
        $availableStock = max(0, $totalBatchStock - $promoStock);

        // Tanggal masuk gudang terlama (FIFO)
        $oldestBatch = $product->inventoryBatches->first();
        $receivedDate = $oldestBatch->received_date ?? null;

        // Tentukan harga akhir dan harga coret
        $finalPrice = (float) ($product->price ?? 0);
        $originalPrice = null;
        $discountPercent = 0;

        if ($flashSaleItem) {
            $discountPercent = (int) ($flashSaleItem->discount->percent ?? 0);
            $originalPrice = (float) ($product->price ?? 0);
            $finalPrice = !is_null($flashSaleItem->flash_sale_price)
                ? (float) $flashSaleItem->flash_sale_price
                : round($originalPrice * (1 - ($discountPercent / 100)));
        }

        // Ambil ulasan produk secara dinamis dari tabel reviews
        $reviews = \App\Models\Review::with('user')
            ->where('product_id_product', $product->id_product)
            ->latest('id_reviews')
            ->get();

        $totalReviews = $reviews->count();
        $averageRating = $totalReviews > 0
            ? number_format((float) $reviews->avg('rating'), 1, '.', '')
            : '0.0';

        // Ambil rekomendasi produk lainnya secara aman (tanpa bergantung pada tabel categories)
        $relatedQuery = Product::with('inventoryBatches')
            ->where('id_product', '!=', $product->id_product);

        if (!empty($product->categories_id_categories)) {
            $relatedQuery->orderByRaw(
                'CASE WHEN categories_id_categories = ? THEN 0 ELSE 1 END',
                [$product->categories_id_categories]
            );
        }

        $relatedProducts = $relatedQuery->latest('id_product')
            ->take(4)
            ->get()
            ->map(function ($rel) {
                $rel->available_stock = (float) $rel->inventoryBatches->sum('stock');
                return $rel;
            });

        $viewName = view()->exists('pembeli.detail-produk') ? 'pembeli.detail-produk' : 'pembeli.detail';

        return view($viewName, compact(
            'product',
            'flashSaleItem',
            'availableStock',
            'receivedDate',
            'finalPrice',
            'originalPrice',
            'discountPercent',
            'reviews',
            'averageRating',
            'totalReviews',
            'relatedProducts'
        ));
    }
}
