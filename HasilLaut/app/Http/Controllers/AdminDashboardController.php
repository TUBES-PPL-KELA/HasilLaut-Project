<?php

namespace App\Http\Controllers;

use App\Exports\HubReportExport;
use App\Models\FlashSaleItem;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Maatwebsite\Excel\Facades\Excel;

class AdminDashboardController extends Controller
{
    /**
     * Pengelompokan status operasional pada tabel orders.
     */
    private function getOrderStatusGroups(): array
    {
        return [
            'cancelled' => ['Dibatalkan', 'dibatalkan', 'Batal', 'batal', 'Failed', 'Expired', 'Kadaluarsa'],
            'unpaid'    => ['Menunggu Pembayaran', 'menunggu pembayaran', 'Pending', 'pending', 'Belum Dibayar'],
            'completed' => ['Selesai', 'selesai', 'Terkirim', 'terkirim'],
        ];
    }

    /**
     * Menghitung perbandingan total omzet produk & volume terjual per kategori (payments.status = 'paid').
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
            $query->whereMonth('orders.created_at',$month);
        }

        $rows =$query
            ->selectRaw("COALESCE(NULLIF(TRIM(categories.name), ''), 'Tanpa Kategori') as category_name")
            ->selectRaw('COALESCE(SUM(order_items.quantity * order_items.price), 0) as total_revenue')
            ->selectRaw('COALESCE(SUM(order_items.quantity), 0) as total_kg')
            ->groupBy('categories.id_categories', 'categories.name')
            ->orderByDesc('total_revenue')
            ->get();

        $totalRevenue = (float)$rows->sum('total_revenue');
        $totalKg = (float)$rows->sum('total_kg');
        $maxRevenue = (float) ($rows->max('total_revenue') ?? 0);

        $palette = ['#013137', '#215E68', '#0ea5e9', '#10b981', '#f59e0b', '#6366f1'];

        $items = [];
        foreach ($rows->values() as $idx =>$row) {
            $rev = (float)$row->total_revenue;
            $kg = (float)$row->total_kg;
            $sharePercent =$totalRevenue > 0 ? round(($rev / $totalRevenue) * 100, 1) : 0.0;
            $barWidth = ($maxRevenue > 0 &&$rev > 0) ? max(8, round(($rev / $maxRevenue) * 100)) : 0;

            $items[] = [
                'name'          => $row->category_name,
                'revenue'       => $rev,
                'kg'            => $kg,
                'share_percent' => $sharePercent,
                'bar_width'     => $barWidth,
                'color'         => $palette[$idx % count($palette)],
            ];
        }

        return [
            'items'         => $items,
            'total_revenue' => $totalRevenue,
            'total_kg'      => $totalKg,
        ];
    }

    public function index()
    {
        $now = Carbon::now();
        $todayStr =$now->toDateString();
        $currentYear =$now->year;
        $currentMonth =$now->month;

        $prevDate =$now->copy()->subMonth();
        $prevYear =$prevDate->year;
        $prevMonth =$prevDate->month;

        $statuses =$this->getOrderStatusGroups();
        $nonActiveStatuses = array_merge($statuses['cancelled'], $statuses['unpaid'],$statuses['completed']);

        // 1. Omzet Terbayar (Berdasarkan payments.status = 'paid', termasuk COD)
        $salesThisMonth = (float) Order::whereYear('created_at',$currentYear)
            ->whereMonth('created_at', $currentMonth)
            ->whereHas('payment', fn($q) =>$q->where('status', 'paid'))
            ->sum('total_amount');

        $salesLastMonth = (float) Order::whereYear('created_at',$prevYear)
            ->whereMonth('created_at', $prevMonth)
            ->whereHas('payment', fn($q) =>$q->where('status', 'paid'))
            ->sum('total_amount');

        $salesToday = (float) Order::whereDate('created_at',$todayStr)
            ->whereHas('payment', fn($q) =>$q->where('status', 'paid'))
            ->sum('total_amount');

        $salesThisYear = (float) Order::whereYear('created_at',$currentYear)
            ->whereHas('payment', fn($q) =>$q->where('status', 'paid'))
            ->sum('total_amount');

        $pendingOrdersMonthCount = Order::whereYear('created_at',$currentYear)
            ->whereMonth('created_at', $currentMonth)
            ->whereIn('status_pesanan', $statuses['unpaid'])
            ->count();

        if ($salesLastMonth > 0) {
            $salesGrowthPercent = round((($salesThisMonth - $salesLastMonth) /$salesLastMonth) * 100, 1);
        } else {
            $salesGrowthPercent =$salesThisMonth > 0 ? 100.0 : 0.0;
        }

        // 2. Total Pesanan Selesai (Status operasional pada tabel orders)
        $completedOrdersThisMonth = Order::whereYear('created_at',$currentYear)
            ->whereMonth('created_at', $currentMonth)
            ->whereIn('status_pesanan', $statuses['completed'])
            ->count();

        $inProgressOrdersThisMonth = Order::whereYear('created_at',$currentYear)
            ->whereMonth('created_at', $currentMonth)
            ->whereNotIn('status_pesanan', $nonActiveStatuses)
            ->count();

        $ordersTodayCount = Order::whereDate('created_at',$todayStr)
            ->whereNotIn('status_pesanan', $statuses['cancelled'])
            ->count();

        // 3. Total Ikan Terjual (kg) dari Transaksi Lunas (payments.status = 'paid')
        $totalFishSoldKg = (float) OrderItem::whereHas('order', function ($q) use ($currentYear,$currentMonth) {
                $q->whereYear('created_at',$currentYear)
                  ->whereMonth('created_at', $currentMonth)
                  ->whereHas('payment', fn($p) =>$p->where('status', 'paid'));
            })
            ->sum('quantity');

        $fishSoldTodayKg = (float) OrderItem::whereHas('order', function ($q) use ($todayStr) {
                $q->whereDate('created_at',$todayStr)
                  ->whereHas('payment', fn($p) =>$p->where('status', 'paid'));
            })
            ->sum('quantity');

        $monthNames = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];

        // 4A. Grafik Tren Penjualan 7 Hari Terakhir (payments.status = 'paid')
        $sevenDaysAgo = $now->copy()->subDays(6)->startOfDay();$dailyRaw = Order::select(
                DB::raw('DATE(created_at) as sale_date'),
                DB::raw('SUM(total_amount) as total'),
                DB::raw('COUNT(id_orders) as order_count')
            )
            ->where('created_at', '>=', $sevenDaysAgo)
            ->whereHas('payment', fn($q) =>$q->where('status', 'paid'))
            ->groupBy(DB::raw('DATE(created_at)'))
            ->get()
            ->keyBy('sale_date');

        $dailySalesChart = [];$maxDailySales = 0;
        $totalSevenDaysSales = 0;
        $totalSevenDaysOrders = 0;

        for ($i = 6; $i >= 0; $i--) {
            $dateObj =$now->copy()->subDays($i);$dateKey = $dateObj->toDateString();$row = $dailyRaw->get($dateKey);

            $amount = (float) ($row->total ?? 0);
            $orderCount = (int) ($row->order_count ?? 0);

            if ($amount >$maxDailySales) {
                $maxDailySales =$amount;
            }

            $totalSevenDaysSales +=$amount;
            $totalSevenDaysOrders +=$orderCount;

            $shortDate =$dateObj->format('d') . ' ' . $monthNames[$dateObj->month - 1];

            $dailySalesChart[] = [
                'date_key'    => $dateKey,
                'label'       => $i === 0 ? 'Hari Ini' :$shortDate,
                'full_label'  => $shortDate . ' ' .$dateObj->year,
                'amount'      => $amount,
                'order_count' => $orderCount,
                'is_current'  => $i === 0,
            ];
        }

        foreach ($dailySalesChart as &$dayBar) {
            if ($maxDailySales > 0 &&$dayBar['amount'] > 0) {
                $dayBar['height_percent'] = max(12, round(($dayBar['amount'] / $maxDailySales) * 100)); } else {$dayBar['height_percent'] = 6;
            }
        }
        unset($dayBar);

        $dailyUnitLabel =$maxDailySales >= 1000000 ? 'Satuan: Juta Rupiah' : 'Satuan: Rupiah';

        // 4B. Grafik Tren Penjualan per Bulan (Jan - Des Tahun Berjalan, payments.status = 'paid')
        $monthlyRaw = Order::select(
                DB::raw('MONTH(created_at) as month'),
                DB::raw('SUM(total_amount) as total'),
                DB::raw('COUNT(id_orders) as order_count')
            )
            ->whereYear('created_at', $currentYear)
            ->whereHas('payment', fn($q) =>$q->where('status', 'paid'))
            ->groupBy(DB::raw('MONTH(created_at)'))
            ->get()
            ->keyBy('month');

        $monthlySalesChart = [];$maxMonthlySales = 0;
        $totalYearlyOrders = 0;

        foreach ($monthNames as $index =>$label) {
            $m =$index + 1;
            $row =$monthlyRaw->get($m);

            $amount = (float) ($row->total ?? 0);
            $orderCount = (int) ($row->order_count ?? 0);

            if ($amount >$maxMonthlySales) {
                $maxMonthlySales =$amount;
            }
            $totalYearlyOrders +=$orderCount;

            $monthlySalesChart[] = [
                'month_num'   => $m,
                'label'       => $label,
                'full_label'  => $label . ' ' .$currentYear,
                'amount'      => $amount,
                'order_count' => $orderCount,
                'in_million'  => round($amount / 1000000, 2),
                'is_current'  => $m ===$currentMonth,
            ];
        }

        foreach ($monthlySalesChart as &$bar) {
            if ($maxMonthlySales > 0 &&$bar['amount'] > 0) {
                $bar['height_percent'] = max(12, round(($bar['amount'] / $maxMonthlySales) * 100)); } else {$bar['height_percent'] = 6;
            }
        }
        unset($bar);

        // 4C. Grafik Pendapatan per Kategori Produk (Bulan Ini vs Tahun Ini)
        $categoryRevenueMonth = $this->getCategoryRevenueData($currentYear, $currentMonth);$categoryRevenueYear  = $this->getCategoryRevenueData($currentYear, null);

        // 5. Flash Sale Aktif (3 item terbaru dengan stok > 0)
        $activeFlashSales = FlashSaleItem::with(['inventoryBatch.product', 'discount'])
            ->where('stock', '>', 0)
            ->whereHas('inventoryBatch', function ($q) {$q->where('stock', '>', 0)
                  ->where('is_flash_sale_excluded', 0);
            })
            ->latest('id_flash_sale_item')
            ->take(3)
            ->get();

        // 6. Top 5 Produk Paling Laris (Bulan Ini, payments.status = 'paid')
        $topSellingProducts = OrderItem::select(
                'product_id_product',
                DB::raw('SUM(quantity) as total_sold')
            )
            ->whereHas('order', function ($q) use ($currentYear,$currentMonth) {
                $q->whereYear('created_at',$currentYear)
                  ->whereMonth('created_at', $currentMonth)
                  ->whereHas('payment', fn($p) =>$p->where('status', 'paid'));
            })
            ->with('product')
            ->groupBy('product_id_product')
            ->orderByDesc('total_sold')
            ->take(5)
            ->get();

        // 7. Top 5 Stok Gudang Krisis (Total sisa stok batch <= 15 kg)
        $criticalStockProducts = Product::select('product.id_product', 'product.name')
            ->leftJoin('inventory_batches', 'product.id_product', '=', 'inventory_batches.product_id_product')
            ->groupBy('product.id_product', 'product.name')
            ->selectRaw('COALESCE(SUM(inventory_batches.stock), 0) as total_stock')
            ->havingRaw('COALESCE(SUM(inventory_batches.stock), 0) <= 15')
            ->orderBy('total_stock', 'asc')
            ->take(5)
            ->get();

        // 8. Pesanan Baru Masuk (Khusus status Menunggu Pembayaran)
        $recentOrders = Order::with(['user', 'orderItems.product', 'payment'])
            ->whereIn('status_pesanan', $statuses['unpaid'])
            ->latest('id_orders')
            ->take(5)
            ->get();

        return view('admin.dashboard', compact(
            'currentYear',
            'salesThisMonth',
            'salesToday',
            'salesThisYear',
            'salesGrowthPercent',
            'pendingOrdersMonthCount',
            'completedOrdersThisMonth',
            'inProgressOrdersThisMonth',
            'ordersTodayCount',
            'totalFishSoldKg',
            'fishSoldTodayKg',
            'dailySalesChart',
            'dailyUnitLabel',
            'totalSevenDaysSales',
            'totalSevenDaysOrders',
            'monthlySalesChart',
            'totalYearlyOrders',
            'categoryRevenueMonth',
            'categoryRevenueYear',
            'activeFlashSales',
            'topSellingProducts',
            'criticalStockProducts',
            'recentOrders'
        ));
    }

    /**
     * Ekspor Laporan Analitik & Operasional Hub (PDF DomPDF / Excel Maatwebsite).
     * Hanya menyertakan pesanan dengan status pembayaran lunas (payments.status = 'paid').
     */
    public function export(Request $request)
    {
        $now = Carbon::now();
        $period = $request->input('period', 'this_month');
        $format = $request->input('format', 'pdf');

        $includeSummary = $request->boolean('include_summary');
        $includeProducts = $request->boolean('include_products');
        $includeOrders = $request->boolean('include_orders');

        if (! $includeSummary && ! $includeProducts && ! $includeOrders) {
            $includeSummary = true;
        }

        switch ($period) {
            case 'today':
                $startDate = $now->copy()->startOfDay();
                $endDate = $now->copy()->endOfDay();
                $periodLabel = 'Hari Ini (' . $now->translatedFormat('d M Y') . ')';
                break;

            case '7_days':
                $startDate = $now->copy()->subDays(6)->startOfDay();
                $endDate = $now->copy()->endOfDay();
                $periodLabel = '7 Hari Terakhir (' . $startDate->translatedFormat('d M Y') . ' – ' . $endDate->translatedFormat('d M Y') . ')';
                break;

            case 'this_year':
                $startDate = $now->copy()->startOfYear();
                $endDate = $now->copy()->endOfDay();
                $periodLabel = 'Tahun Berjalan ' . $now->year . ' (01 Jan – ' . $now->translatedFormat('d M Y') . ')';
                break;

            case 'custom':
                $rawStart = $request->input('start_date');
                $rawEnd = $request->input('end_date');
                $startDate = $rawStart ? Carbon::parse($rawStart)->startOfDay() : $now->copy()->startOfMonth();
                $endDate = $rawEnd ? Carbon::parse($rawEnd)->endOfDay() : $now->copy()->endOfDay();
                if ($startDate->gt($endDate)) {
                    [$startDate, $endDate] = [$endDate->copy()->startOfDay(), $startDate->copy()->endOfDay()];
                }
                $periodLabel = 'Periode Kustom (' . $startDate->translatedFormat('d M Y') . ' – ' . $endDate->translatedFormat('d M Y') . ')';
                break;

            case 'this_month':
            default:
                $startDate = $now->copy()->startOfMonth();
                $endDate = $now->copy()->endOfDay();
                $periodLabel = 'Bulan Ini (' . $now->translatedFormat('F Y') . ')';
                break;
        }

        $statuses = $this->getOrderStatusGroups();
        $nonConfirmedStatuses = array_merge($statuses['cancelled'], $statuses['unpaid']);

        $periodOrders = Order::with(['user', 'orderItems.product', 'payment'])
            ->whereBetween('created_at', [$startDate, $endDate])
            ->orderBy('created_at', 'desc')
            ->get();

        // Hanya ambil pesanan dengan pembayaran lunas (payments.status = 'paid')
        $confirmedOrders = $periodOrders
            ->filter(fn($o) => $o->payment && $o->payment->status === 'paid')
            ->values();

        $completedOrders  = $confirmedOrders->filter(fn($o) => in_array($o->status_pesanan, $statuses['completed']));
        $inProgressOrders = $confirmedOrders->filter(fn($o) => ! in_array($o->status_pesanan, $statuses['completed']));

        $confirmedRevenue  = (float) $confirmedOrders->sum('total_amount');
        $averageOrderValue = $confirmedOrders->count() > 0
            ? round($confirmedRevenue / $confirmedOrders->count())
            : 0;

        $confirmedOrderIds = $confirmedOrders->pluck('id_orders');
        $totalFishSoldKg = $confirmedOrderIds->isNotEmpty()
            ? (float) OrderItem::whereIn('orders_id_orders', $confirmedOrderIds)->sum('quantity')
            : 0.0;

        $defectWeightKg = 0.0;
        if (Schema::hasTable('stock_adjustments')) {
            $defectWeightKg = (float) DB::table('stock_adjustments')
                ->whereBetween('created_at', [$startDate, $endDate])
                ->sum('adjusted_quantity');
        }

        $dailyTrendRows = $confirmedOrders
            ->groupBy(fn($o) => Carbon::parse($o->created_at)->toDateString())
            ->sortKeys()
            ->map(function ($ordersOnDate, $dateStr) {
                $orderIds = $ordersOnDate->pluck('id_orders');
                $kgSold = (float) OrderItem::whereIn('orders_id_orders', $orderIds)->sum('quantity');
                return [
                    'date_formatted' => Carbon::parse($dateStr)->translatedFormat('d M Y'),
                    'order_count'    => $ordersOnDate->count(),
                    'fish_kg'        => $kgSold,
                    'revenue'        => (float) $ordersOnDate->sum('total_amount'),
                ];
            })
            ->values();

        $topProducts = $confirmedOrderIds->isNotEmpty()
            ? OrderItem::select(
                    'product_id_product',
                    DB::raw('SUM(quantity) as total_sold'),
                    DB::raw('SUM(quantity * price) as total_revenue')
                )
                ->whereIn('orders_id_orders', $confirmedOrderIds)
                ->with('product')
                ->groupBy('product_id_product')
                ->orderByDesc('total_sold')
                ->take(5)
                ->get()
            : collect();

        $criticalStocks = Product::select('product.id_product', 'product.name')
            ->leftJoin('inventory_batches', 'product.id_product', '=', 'inventory_batches.product_id_product')
            ->groupBy('product.id_product', 'product.name')
            ->selectRaw('COALESCE(SUM(inventory_batches.stock), 0) as total_stock')
            ->havingRaw('COALESCE(SUM(inventory_batches.stock), 0) <= 15')
            ->orderBy('total_stock', 'asc')
            ->take(10)
            ->get();

        $reportData = [
            'hubName'              => 'HasilLaut — Hub Pangandaran',
            'periodLabel'          => $periodLabel,
            'printedAt'            => $now->translatedFormat('d M Y, H:i') . ' WIB',
            'adminName'            => Auth::user()->name ?? 'Admin Hub',
            'includeSummary'       => $includeSummary,
            'includeProducts'      => $includeProducts,
            'includeOrders'        => $includeOrders,
            'confirmedRevenue'     => $confirmedRevenue,
            'averageOrderValue'    => $averageOrderValue,
            'totalOrdersAll'       => $confirmedOrders->count(),
            'confirmedCount'       => $confirmedOrders->count(),
            'completedCount'       => $completedOrders->count(),
            'inProgressCount'      => $inProgressOrders->count(),
            'totalFishSoldKg'      => $totalFishSoldKg,
            'defectWeightKg'       => $defectWeightKg,
            'dailyTrendRows'       => $dailyTrendRows,
            'topProducts'          => $topProducts,
            'criticalStocks'       => $criticalStocks,
            'periodOrders'         => $confirmedOrders,
            'nonConfirmedStatuses' => $nonConfirmedStatuses,
        ];

        if ($format === 'excel') {
            $fileName = 'Laporan-Hub-Pangandaran-' . $now->format('Ymd-His') . '.xlsx';

            return Excel::download(new HubReportExport($reportData), $fileName);
        }

        $pdfFileName = 'Laporan-Hub-Pangandaran-' . $now->format('Ymd-His') . '.pdf';
        $pdf = Pdf::loadView('admin.dashboard-export-pdf', $reportData)
            ->setPaper('a4', 'portrait');

        return $pdf->download($pdfFileName);
    }
}