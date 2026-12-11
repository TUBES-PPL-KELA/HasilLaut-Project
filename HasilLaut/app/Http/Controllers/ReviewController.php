<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\Product;
use App\Models\Review;
use Illuminate\Http\Request;

class ReviewController extends Controller
{
    /**
     * Halaman Pusat Ulasan Produk (PBI-17) - daftar pesanan menunggu ulasan & katalog rating produk.
     */
    public function landingReview(Request $request)
    {
        $search = trim((string) $request->query('q', ''));

        $productsQuery = Product::with('category')
            ->withCount('reviews')
            ->withAvg('reviews', 'rating');

        if ($search !== '') {
            $like = '%' . mb_strtolower($search) . '%';
            $productsQuery->where(function ($q) use ($like) {
                $q->whereRaw('LOWER(name) LIKE ?', [$like])
                  ->orWhereRaw('LOWER(hub_name) LIKE ?', [$like]);
            });
        }

        $products = $productsQuery
            ->orderByDesc('reviews_count')
            ->orderBy('id_product')
            ->get();

        $pendingReviewItems = collect();
        if (auth()->check()) {
            $completedOrders = Order::with(['orderItems.product.category', 'reviews'])
                ->where('users_id_users', auth()->id())
                ->whereIn('status_pesanan', ['Selesai', 'selesai', 'Delivered', 'delivered'])
                ->latest('id_orders')
                ->get();

            foreach ($completedOrders as $order) {
                foreach ($order->orderItems as $item) {
                    if (!$item->product) {
                        continue;
                    }
                    $alreadyReviewed = $order->reviews
                        ->where('product_id_product', $item->product_id_product)
                        ->isNotEmpty();

                    if (!$alreadyReviewed) {
                        $pendingReviewItems->push([
                            'order' => $order,
                            'product' => $item->product,
                        ]);
                    }
                }
            }
        }

        return view('pembeli.reviews.hub', compact('products', 'pendingReviewItems', 'search'));
    }

    public function index(Request $request, $id)
    {
        // Penanganan URL ramah pengguna jika mengakses literal {id} atau bukan angka
        if ($id === '{id}' || $id === '%7Bid%7D' || !is_numeric($id)) {
            $firstProduct = Product::first();
            if ($firstProduct) {
                return redirect()->route('pembeli.produk.reviews', $firstProduct->id_product);
            }
        }

        $product = Product::with(['category', 'inventoryBatches'])->findOrFail($id);

        $starFilter = $request->query('rating');
        $sort = $request->query('sort', 'latest');

        // Query ulasan produk
        $baseQuery = Review::with('user')
            ->where(function ($q) use ($id) {
                $q->where('product_id_product', $id)
                  ->orWhereHas('order.orderItems', function ($itemQuery) use ($id) {
                      $itemQuery->where('product_id_product', $id);
                  });
            });

        // Hitung statistik ulasan
        $totalReviews = (clone $baseQuery)->count();
        $count5 = (clone $baseQuery)->where('rating', 5)->count();
        $count4 = (clone $baseQuery)->where('rating', 4)->count();
        $count3 = (clone $baseQuery)->where('rating', 3)->count();
        $count2 = (clone $baseQuery)->where('rating', 2)->count();
        $count1 = (clone $baseQuery)->where('rating', 1)->count();

        $averageRating = $totalReviews > 0 ? round((clone $baseQuery)->avg('rating'), 1) : 0.0;
        $highRatingCount = $count5 + $count4;
        $percentHighRating = $totalReviews > 0 ? round(($highRatingCount / $totalReviews) * 100) : 0;

        // Terapkan filter bintang dan pengurutan
        $reviewsQuery = clone $baseQuery;

        if ($starFilter && in_array((int) $starFilter, [1, 2, 3, 4, 5])) {
            $reviewsQuery->where('rating', (int) $starFilter);
        }

        match ($sort) {
            'highest' => $reviewsQuery->orderByDesc('rating')->orderByDesc('created_at'),
            'lowest' => $reviewsQuery->orderBy('rating')->orderByDesc('created_at'),
            default => $reviewsQuery->orderByDesc('created_at')->orderByDesc('id_reviews'),
        };

        $reviews = $reviewsQuery->paginate(3)->withQueryString();

        // Pengecekan eligibility pembeli saat ini (harus login & memiliki pesanan berstatus Selesai / Delivered)
        $currentUser = auth()->user();
        $eligibleOrder = null;
        $alreadyReviewedOrder = null;

        if ($currentUser) {
            $eligibleOrder = Order::where('users_id_users', $currentUser->id_users)
                ->whereIn('status_pesanan', ['Selesai', 'selesai', 'Delivered', 'delivered'])
                ->whereHas('orderItems', fn ($q) => $q->where('product_id_product', $id))
                ->whereDoesntHave('reviews', fn ($q) => $q->where('product_id_product', $id))
                ->latest('id_orders')
                ->first();

            $alreadyReviewedOrder = Order::where('users_id_users', $currentUser->id_users)
                ->whereHas('orderItems', fn ($q) => $q->where('product_id_product', $id))
                ->whereHas('reviews', fn ($q) => $q->where('product_id_product', $id))
                ->latest('id_orders')
                ->first();
        }

        $availableStock = $product->inventoryBatches->sum('stock');

        return view('pembeli.reviews.index', compact(
            'product',
            'reviews',
            'totalReviews',
            'averageRating',
            'count5',
            'count4',
            'count3',
            'count2',
            'count1',
            'percentHighRating',
            'starFilter',
            'sort',
            'eligibleOrder',
            'alreadyReviewedOrder',
            'availableStock'
        ));
    }

    public function store(Request $request, $id)
    {
        if ($id === '{id}' || $id === '%7Bid%7D' || !is_numeric($id)) {
            $firstProduct = Product::first();
            $id = $firstProduct ? $firstProduct->id_product : 1;
        }

        Product::findOrFail($id);

        if (!auth()->check()) {
            if ($request->expectsJson()) {
                return response()->json(['message' => 'Silakan login terlebih dahulu untuk memberikan ulasan.'], 401);
            }

            return redirect()->route('login')->with('error', 'Silakan login terlebih dahulu untuk memberikan ulasan.');
        }

        $user = auth()->user();

        $validated = $request->validate([
            'rating' => ['required', 'integer', 'min:1', 'max:5'],
            'comment' => ['nullable', 'string', 'max:500'],
            'order_id' => ['nullable', 'integer'],
        ], [
            'rating.required' => 'Rating bintang wajib dipilih.',
            'rating.integer' => 'Harap pilih rating bintang antara 1 hingga 5.',
            'rating.min' => 'Harap pilih rating bintang antara 1 hingga 5.',
            'rating.max' => 'Harap pilih rating bintang antara 1 hingga 5.',
            'comment.max' => 'Komentar ulasan maksimal 500 karakter.',
        ]);

        $orderId = $validated['order_id'] ?? null;
        $eligibleOrder = null;

        if ($orderId) {
            $eligibleOrder = Order::where('id_orders', $orderId)
                ->where('users_id_users', $user->id_users)
                ->whereIn('status_pesanan', ['Selesai', 'selesai', 'Delivered', 'delivered'])
                ->whereHas('orderItems', fn ($q) => $q->where('product_id_product', $id))
                ->first();

            if (!$eligibleOrder) {
                abort(403, 'Anda hanya dapat memberikan ulasan untuk produk dari pesanan yang telah berstatus Selesai.');
            }
        } else {
            $eligibleOrder = Order::where('users_id_users', $user->id_users)
                ->whereIn('status_pesanan', ['Selesai', 'selesai', 'Delivered', 'delivered'])
                ->whereHas('orderItems', fn ($q) => $q->where('product_id_product', $id))
                ->whereDoesntHave('reviews', fn ($q) => $q->where('product_id_product', $id))
                ->latest('id_orders')
                ->first();

            if (!$eligibleOrder) {
                $hasReviewedCompletedOrder = Order::where('users_id_users', $user->id_users)
                    ->whereIn('status_pesanan', ['Selesai', 'selesai', 'Delivered', 'delivered'])
                    ->whereHas('orderItems', fn ($q) => $q->where('product_id_product', $id))
                    ->whereHas('reviews', fn ($q) => $q->where('product_id_product', $id))
                    ->exists();

                if ($hasReviewedCompletedOrder) {
                    return redirect()->back()->with('error', 'Anda telah memberikan penilaian untuk pesanan ini.');
                }

                abort(403, 'Anda hanya dapat memberikan ulasan untuk produk dari pesanan yang telah berstatus Selesai.');
            }
        }

        $existingReview = Review::where('orders_id_orders', $eligibleOrder->id_orders)
            ->where('product_id_product', $id)
            ->first();

        if ($existingReview) {
            return redirect()->back()->with('error', 'Anda telah memberikan penilaian untuk pesanan ini.');
        }

        Review::create([
            'product_id_product' => $id,
            'orders_id_orders' => $eligibleOrder->id_orders,
            'users_id_users' => $user->id_users,
            'rating' => $validated['rating'],
            'comment' => filled($validated['comment'] ?? null) ? trim($validated['comment']) : null,
        ]);

        return redirect()->back()->with('success', 'Ulasan Anda berhasil dikirimkan!');
    }
}
