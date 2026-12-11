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

        // Cek apakah halaman dibuka dari kartu Flash Sale (?flash_sale_item_id=...)
        $flashSaleItem = null;
        if ($request->filled('flash_sale_item_id')) {
            $flashSaleItem = FlashSaleItem::with(['inventoryBatch', 'discount'])
                ->where('id_flash_sale_item', $request->query('flash_sale_item_id'))
                ->where('stock', '>', 0)
                ->whereHas('inventoryBatch', function ($q) use ($product) {
                    $q->where('product_id_product', $product->id_product)
                      ->where('stock', '>', 0);
                })
                ->first();
        }

        // Hitung stok tersedia dan tanggal masuk gudang (FIFO / Batch Flash Sale)
        if ($flashSaleItem) {
            $availableStock = (float) $flashSaleItem->stock;
            $receivedDate = $flashSaleItem->inventoryBatch->received_date ?? null;
        } else {
            $activeFlashSaleStockByBatch = FlashSaleItem::whereIn(
                'inventory_batches_id_inventory_batches',
                $product->inventoryBatches->pluck('id_inventory_batches')
            )->where('stock', '>', 0)->pluck('stock', 'inventory_batches_id_inventory_batches');

            $availableStock = (float) $product->inventoryBatches->sum(function ($batch) use ($activeFlashSaleStockByBatch) {
                $promoQty = (float) ($activeFlashSaleStockByBatch[$batch->id_inventory_batches] ?? 0);
                return max(0, (float) $batch->stock - $promoQty);
            });

            $regularBatch = $product->inventoryBatches->first(function ($batch) use ($activeFlashSaleStockByBatch) {
                $promoQty = (float) ($activeFlashSaleStockByBatch[$batch->id_inventory_batches] ?? 0);
                return ((float) $batch->stock - $promoQty) > 0;
            });
            $receivedDate = $regularBatch ? $regularBatch->received_date : null;
        }

        // Tentukan harga akhir, harga coret, dan persentase diskon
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

        // Ambil rekomendasi produk lainnya (prioritaskan kategori yang sama)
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
