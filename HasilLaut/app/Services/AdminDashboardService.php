<?php

namespace App\Services;

use App\Models\FlashSaleItem;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class AdminDashboardService
{
    private const MONTH_NAMES = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
    private const CATEGORY_PALETTE = ['#013137', '#215E68', '#0ea5e9', '#10b981', '#f59e0b', '#6366f1'];

    /**
     * Pengelompokan status operasional pada tabel orders.
     */
    public function getOrderStatusGroups(): array
    {
        return [
            'cancelled' => ['Dibatalkan', 'dibatalkan', 'Batal', 'batal', 'Failed', 'Expired', 'Kadaluarsa'],
            'unpaid'    => ['Menunggu Pembayaran', 'menunggu pembayaran', 'Pending', 'pending', 'Belum Dibayar'],
            'completed' => ['Selesai', 'selesai', 'Terkirim', 'terkirim'],
        ];
    }

    /**
     * Mengumpulkan seluruh data yang dibutuhkan oleh halaman dashboard admin.
     */
    public function getDashboardData(): array
    {
        $now = Carbon::now();
        $currentYear = $now->year;
        $currentMonth = $now->month;

        $kpis = $this->getKpiMetrics($now);
        $dailyChart = $this->getDailySalesChart($now);
        $monthlyChart = $this->getMonthlySalesChart($currentYear, $currentMonth);

        return array_merge($kpis, $dailyChart, $monthlyChart, [
            'currentYear'           => $currentYear,
            'categoryRevenueMonth'  => $this->getCategoryRevenueData($currentYear, $currentMonth),
            'categoryRevenueYear'   => $this->getCategoryRevenueData($currentYear, null),
            'activeFlashSales'      => $this->getActiveFlashSales(),
            'topSellingProducts'    => $this->getTopSellingProducts($currentYear, $currentMonth),
            'criticalStockProducts' => $this->getCriticalStockProducts(5),
            'recentOrders'          => $this->getRecentUnpaidOrders(),
        ]);
    }

    /**
     * Query dasar pesanan yang sudah lunas (payments.status = 'paid').
     */
    private function paidOrders(): Builder
    {
        return Order::whereHas('payment', fn (Builder $q) => $q->where('status', 'paid'));
    }

    /**
     * Menghitung ringkasan KPI omzet, jumlah pesanan, dan volume ikan terjual.
     */
    private function getKpiMetrics(Carbon $now): array
    {
        $todayStr = $now->toDateString();
        $currentYear = $now->year;
        $currentMonth = $now->month;
        $prevDate = $now->copy()->subMonth();

        $statuses = $this->getOrderStatusGroups();
        $nonActiveStatuses = array_merge($statuses['cancelled'], $statuses['unpaid'], $statuses['completed']);

        $salesThisMonth = (float) $this->paidOrders()
            ->whereYear('created_at', $currentYear)
            ->whereMonth('created_at', $currentMonth)
            ->sum('total_amount');

        $salesLastMonth = (float) $this->paidOrders()
            ->whereYear('created_at', $prevDate->year)
            ->whereMonth('created_at', $prevDate->month)
            ->sum('total_amount');

        $salesToday = (float) $this->paidOrders()
            ->whereDate('created_at', $todayStr)
            ->sum('total_amount');

        $salesThisYear = (float) $this->paidOrders()
            ->whereYear('created_at', $currentYear)
            ->sum('total_amount');

        $salesGrowthPercent = $this->calculateGrowthPercent($salesThisMonth, $salesLastMonth);

        $pendingOrdersMonthCount = Order::whereYear('created_at', $currentYear)
            ->whereMonth('created_at', $currentMonth)
            ->whereIn('status_pesanan', $statuses['unpaid'])
            ->count();

        $completedOrdersThisMonth = Order::whereYear('created_at', $currentYear)
            ->whereMonth('created_at', $currentMonth)
            ->whereIn('status_pesanan', $statuses['completed'])
            ->count();

        $inProgressOrdersThisMonth = Order::whereYear('created_at', $currentYear)
            ->whereMonth('created_at', $currentMonth)
            ->whereNotIn('status_pesanan', $nonActiveStatuses)
            ->count();

        $ordersTodayCount = Order::whereDate('created_at', $todayStr)
            ->whereNotIn('status_pesanan', $statuses['cancelled'])
            ->count();

        $totalFishSoldKg = (float) OrderItem::whereHas('order', function (Builder $q) use ($currentYear, $currentMonth) {
            $q->whereYear('created_at', $currentYear)
                ->whereMonth('created_at', $currentMonth)
                ->whereHas('payment', fn (Builder $p) => $p->where('status', 'paid'));
        })->sum('quantity');

        $fishSoldTodayKg = (float) OrderItem::whereHas('order', function (Builder $q) use ($todayStr) {
            $q->whereDate('created_at', $todayStr)
                ->whereHas('payment', fn (Builder $p) => $p->where('status', 'paid'));
        })->sum('quantity');

        return compact(
            'salesThisMonth',
            'salesToday',
            'salesThisYear',
            'salesGrowthPercent',
            'pendingOrdersMonthCount',
            'completedOrdersThisMonth',
            'inProgressOrdersThisMonth',
            'ordersTodayCount',
            'totalFishSoldKg',
            'fishSoldTodayKg'
        );
    }

    private function calculateGrowthPercent(float $current, float $previous): float
    {
        if ($previous > 0) {
            return round((($current - $previous) / $previous) * 100, 1);
        }

        return $current > 0 ? 100.0 : 0.0;
    }

    /**
     * Grafik tren penjualan 7 hari terakhir.
     */
    private function getDailySalesChart(Carbon $now): array
    {
        $sevenDaysAgo = $now->copy()->subDays(6)->startOfDay();

        $dailyRaw = $this->paidOrders()
            ->select(
                DB::raw('DATE(created_at) as sale_date'),
                DB::raw('SUM(total_amount) as total'),
                DB::raw('COUNT(id_orders) as order_count')
            )
            ->where('created_at', '>=', $sevenDaysAgo)
            ->groupBy(DB::raw('DATE(created_at)'))
            ->get()
            ->keyBy('sale_date');

        $bars = [];
        $maxDailySales = 0.0;
        $totalSevenDaysSales = 0.0;
        $totalSevenDaysOrders = 0;

        for ($i = 6; $i >= 0; $i--) {
            $dateObj = $now->copy()->subDays($i);
            $dateKey = $dateObj->toDateString();
            $row = $dailyRaw->get($dateKey);

            $amount = (float) ($row->total ?? 0);
            $orderCount = (int) ($row->order_count ?? 0);

            $maxDailySales = max($maxDailySales, $amount);
            $totalSevenDaysSales += $amount;
            $totalSevenDaysOrders += $orderCount;

            $shortDate = $dateObj->format('d') . ' ' . self::MONTH_NAMES[$dateObj->month - 1];

            $bars[] = [
                'date_key'    => $dateKey,
                'label'       => $i === 0 ? 'Hari Ini' : $shortDate,
                'full_label'  => $shortDate . ' ' . $dateObj->year,
                'amount'      => $amount,
                'order_count' => $orderCount,
                'is_current'  => $i === 0,
            ];
        }

        return [
            'dailySalesChart'      => $this->applyBarHeights($bars, $maxDailySales),
            'dailyUnitLabel'       => $maxDailySales >= 1000000 ? 'Satuan: Juta Rupiah' : 'Satuan: Rupiah',
            'totalSevenDaysSales'  => $totalSevenDaysSales,
            'totalSevenDaysOrders' => $totalSevenDaysOrders,
        ];
    }

    /**
     * Grafik tren penjualan bulanan (Jan - Des tahun berjalan).
     */
    private function getMonthlySalesChart(int $currentYear, int $currentMonth): array
    {
        $monthlyRaw = $this->paidOrders()
            ->select(
                DB::raw('MONTH(created_at) as month'),
                DB::raw('SUM(total_amount) as total'),
                DB::raw('COUNT(id_orders) as order_count')
            )
            ->whereYear('created_at', $currentYear)
            ->groupBy(DB::raw('MONTH(created_at)'))
            ->get()
            ->keyBy('month');

        $bars = [];
        $maxMonthlySales = 0.0;
        $totalYearlyOrders = 0;

        foreach (self::MONTH_NAMES as $index => $label) {
            $monthNum = $index + 1;
            $row = $monthlyRaw->get($monthNum);

            $amount = (float) ($row->total ?? 0);
            $orderCount = (int) ($row->order_count ?? 0);

            $maxMonthlySales = max($maxMonthlySales, $amount);
            $totalYearlyOrders += $orderCount;

            $bars[] = [
                'month_num'   => $monthNum,
                'label'       => $label,
                'full_label'  => $label . ' ' . $currentYear,
                'amount'      => $amount,
                'order_count' => $orderCount,
                'in_million'  => round($amount / 1000000, 2),
                'is_current'  => $monthNum === $currentMonth,
            ];
        }

        return [
            'monthlySalesChart' => $this->applyBarHeights($bars, $maxMonthlySales),
            'totalYearlyOrders' => $totalYearlyOrders,
        ];
    }

    /**
     * Menghitung tinggi batang grafik secara proporsional.
     */
    private function applyBarHeights(array $bars, float $maxAmount): array
    {
        return array_map(function (array $bar) use ($maxAmount) {
            $bar['height_percent'] = ($maxAmount > 0 && $bar['amount'] > 0)
                ? max(12, round(($bar['amount'] / $maxAmount) * 100))
                : 6;

            return $bar;
        }, $bars);
    }

    /**
     * Perbandingan omzet produk & volume terjual per kategori.
     */
    private function getCategoryRevenueData(int $year, ?int $month): array
    {
        $query = DB::table('order_items')
            ->join('orders', 'order_items.orders_id_orders', '=', 'orders.id_orders')
            ->join('payments', 'orders.id_orders', '=', 'payments.orders_id_orders')
            ->join('product', 'order_items.product_id_product', '=', 'product.id_product')
            ->leftJoin('categories', 'product.categories_id_categories', '=', 'categories.id_categories')
            ->where('payments.status', 'paid')
            ->whereYear('orders.created_at', $year);

        if ($month !== null) {
            $query->whereMonth('orders.created_at', $month);
        }

        $rows = $query
            ->selectRaw("COALESCE(NULLIF(TRIM(categories.name), ''), 'Tanpa Kategori') as category_name")
            ->selectRaw('COALESCE(SUM(order_items.quantity * order_items.price), 0) as total_revenue')
            ->selectRaw('COALESCE(SUM(order_items.quantity), 0) as total_kg')
            ->groupBy('categories.id_categories', 'categories.name')
            ->orderByDesc('total_revenue')
            ->get();

        $totalRevenue = (float) $rows->sum('total_revenue');
        $totalKg = (float) $rows->sum('total_kg');
        $maxRevenue = (float) ($rows->max('total_revenue') ?? 0);

        $items = $rows->values()->map(function ($row, int $idx) use ($totalRevenue, $maxRevenue) {
            $rev = (float) $row->total_revenue;

            return [
                'name'          => $row->category_name,
                'revenue'       => $rev,
                'kg'            => (float) $row->total_kg,
                'share_percent' => $totalRevenue > 0 ? round(($rev / $totalRevenue) * 100, 1) : 0.0,
                'bar_width'     => ($maxRevenue > 0 && $rev > 0) ? max(8, round(($rev / $maxRevenue) * 100)) : 0,
                'color'         => self::CATEGORY_PALETTE[$idx % count(self::CATEGORY_PALETTE)],
            ];
        })->all();

        return [
            'items'         => $items,
            'total_revenue' => $totalRevenue,
            'total_kg'      => $totalKg,
        ];
    }

    private function getActiveFlashSales(): Collection
    {
        return FlashSaleItem::with(['inventoryBatch.product', 'discount'])
            ->where('stock', '>', 0)
            ->whereHas('inventoryBatch', function (Builder $q) {
                $q->where('stock', '>', 0)
                    ->where('is_flash_sale_excluded', 0);
            })
            ->latest('id_flash_sale_item')
            ->take(3)
            ->get();
    }

    private function getTopSellingProducts(int $year, int $month): Collection
    {
        return OrderItem::select('product_id_product', DB::raw('SUM(quantity) as total_sold'))
            ->whereHas('order', function (Builder $q) use ($year, $month) {
                $q->whereYear('created_at', $year)
                    ->whereMonth('created_at', $month)
                    ->whereHas('payment', fn (Builder $p) => $p->where('status', 'paid'));
            })
            ->with('product')
            ->groupBy('product_id_product')
            ->orderByDesc('total_sold')
            ->take(5)
            ->get();
    }

    /**
     * Mengambil daftar produk dengan stok krisis (<= 15 kg).
     * Digunakan bersama oleh halaman dashboard dan laporan ekspor.
     */
    public function getCriticalStockProducts(int $limit = 5): Collection
    {
        return Product::select('product.id_product', 'product.name')
            ->leftJoin('inventory_batches', 'product.id_product', '=', 'inventory_batches.product_id_product')
            ->groupBy('product.id_product', 'product.name')
            ->selectRaw('COALESCE(SUM(inventory_batches.stock), 0) as total_stock')
            ->havingRaw('COALESCE(SUM(inventory_batches.stock), 0) <= 15')
            ->orderBy('total_stock', 'asc')
            ->take($limit)
            ->get();
    }

    private function getRecentUnpaidOrders(): Collection
    {
        $unpaidStatuses = $this->getOrderStatusGroups()['unpaid'];

        return Order::with(['user', 'orderItems.product', 'payment'])
            ->whereIn('status_pesanan', $unpaidStatuses)
            ->latest('id_orders')
            ->take(5)
            ->get();
    }
}