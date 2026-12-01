<?php

namespace App\Http\Controllers;

use App\Models\FlashSaleItem;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class AdminDashboardController extends Controller
{
    public function index()
    {
        $now = Carbon::now();
        $currentYear = $now->year;
        $currentMonth = $now->month;

        $prevDate = $now->copy()->subMonth();
        $prevYear = $prevDate->year;
        $prevMonth = $prevDate->month;

        // Status pesanan yang dianggap batal / tidak valid
        $excludedStatuses = ['Dibatalkan', 'dibatalkan', 'Batal', 'Failed', 'Expired'];

        // 1. Penjualan Bulan Ini & Perbandingan Bulan Lalu
        $salesThisMonth = (float) Order::whereYear('created_at', $currentYear)
            ->whereMonth('created_at', $currentMonth)
            ->whereNotIn('status_pesanan', $excludedStatuses)
            ->sum('total_amount');

        $salesLastMonth = (float) Order::whereYear('created_at', $prevYear)
            ->whereMonth('created_at', $prevMonth)
            ->whereNotIn('status_pesanan', $excludedStatuses)
            ->sum('total_amount');

        if ($salesLastMonth > 0) {
            $salesGrowthPercent = round((($salesThisMonth - $salesLastMonth) / $salesLastMonth) * 100, 1);
        } else {
            $salesGrowthPercent = $salesThisMonth > 0 ? 100.0 : 0.0;
        }

        // 2. Total Pesanan Selesai Bulan Ini
        // Menghitung pesanan yang berstatus Selesai / Lunas / Diproses (non-batal) di bulan ini
        $completedOrdersThisMonth = Order::whereYear('created_at', $currentYear)
            ->whereMonth('created_at', $currentMonth)
            ->whereIn('status_pesanan', ['Selesai', 'selesai', 'Lunas', 'lunas', 'Terkirim'])
            ->count();

        // Fallback: jika status pesanan masih tahap awal (belum ada yang 'Selesai'), tampilkan total pesanan valid bulan ini
        if ($completedOrdersThisMonth === 0) {
            $completedOrdersThisMonth = Order::whereYear('created_at', $currentYear)
                ->whereMonth('created_at', $currentMonth)
                ->whereNotIn('status_pesanan', $excludedStatuses)
                ->count();
        }

        // 3. Total Ikan Terjual (kg) Bulan Ini
        $totalFishSoldKg = (float) OrderItem::whereHas('order', function ($q) use ($currentYear, $currentMonth, $excludedStatuses) {
                $q->whereYear('created_at', $currentYear)
                  ->whereMonth('created_at', $currentMonth)
                  ->whereNotIn('status_pesanan', $excludedStatuses);
            })
            ->sum('quantity');

        // 4. Grafik Tren Penjualan per Bulan (Jan - Des Tahun Berjalan)
        $monthlyRaw = Order::select(
                DB::raw('MONTH(created_at) as month'),
                DB::raw('SUM(total_amount) as total')
            )
            ->whereYear('created_at', $currentYear)
            ->whereNotIn('status_pesanan', $excludedStatuses)
            ->groupBy(DB::raw('MONTH(created_at)'))
            ->pluck('total', 'month')
            ->toArray();

        $monthNames = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
        $monthlySalesChart = [];
        $maxMonthlySales = 0;

        foreach ($monthNames as $index => $label) {
            $m = $index + 1;
            $amount = (float) ($monthlyRaw[$m] ?? 0);
            if ($amount > $maxMonthlySales) {
                $maxMonthlySales = $amount;
            }
            $monthlySalesChart[] = [
                'month_num'  => $m,
                'label'      => $label,
                'amount'     => $amount,
                'in_million' => round($amount / 1000000, 2),
                'is_current' => $m === $currentMonth,
            ];
        }

        // Hitung persentase tinggi bar (minimal 8% agar tetap terlihat jika bernilai > 0)
        foreach ($monthlySalesChart as &$bar) {
            if ($maxMonthlySales > 0 && $bar['amount'] > 0) {
                $bar['height_percent'] = max(12, round(($bar['amount'] / $maxMonthlySales) * 100));
            } else {
                $bar['height_percent'] = 6;
            }
        }
        unset($bar);

        // 5. Flash Sale Aktif (Ambil 3 item terbaru dengan stok > 0)
        $activeFlashSales = FlashSaleItem::with(['inventoryBatch.product', 'discount'])
            ->where('stock', '>', 0)
            ->whereHas('inventoryBatch', function ($q) {
                $q->where('stock', '>', 0)
                  ->where('is_flash_sale_excluded', 0);
            })
            ->latest('id_flash_sale_item')
            ->take(3)
            ->get();

        // 6. Top 5 Produk Paling Laris
        $topSellingProducts = OrderItem::select(
                'product_id_product',
                DB::raw('SUM(quantity) as total_sold')
            )
            ->whereHas('order', function ($q) use ($excludedStatuses) {
                $q->whereNotIn('status_pesanan', $excludedStatuses);
            })
            ->with('product')
            ->groupBy('product_id_product')
            ->orderByDesc('total_sold')
            ->take(5)
            ->get();

        // 7. Top 5 Stok Gudang Krisis (Total sisa stok batch <= 15 kg, urutkan dari paling sedikit)
        $criticalStockProducts = Product::select('product.id_product', 'product.name')
            ->leftJoin('inventory_batches', 'product.id_product', '=', 'inventory_batches.product_id_product')
            ->groupBy('product.id_product', 'product.name')
            ->selectRaw('COALESCE(SUM(inventory_batches.stock), 0) as total_stock')
            ->havingRaw('COALESCE(SUM(inventory_batches.stock), 0) <= 15')
            ->orderBy('total_stock', 'asc')
            ->take(5)
            ->get();

        // 8. Pesanan Masuk Terbaru (5 transaksi terakhir)
        $recentOrders = Order::with(['user', 'orderItems.product', 'payment'])
            ->latest('id_orders')
            ->take(5)
            ->get();

        return view('admin.dashboard', compact(
            'currentYear',
            'salesThisMonth',
            'salesGrowthPercent',
            'completedOrdersThisMonth',
            'totalFishSoldKg',
            'monthlySalesChart',
            'activeFlashSales',
            'topSellingProducts',
            'criticalStockProducts',
            'recentOrders'
        ));
    }
}