<?php

namespace App\Services;

use App\Models\Order;
use App\Models\OrderItem;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class AdminReportExportService
{
    public function __construct(
        private AdminDashboardService $dashboardService
    ) {}

    /**
     * Menyusun seluruh payload data untuk kebutuhan ekspor PDF maupun Excel.
     */
    public function buildReportData(Request $request, string $adminName): array
    {
        $now = Carbon::now();
        [$startDate, $endDate, $periodLabel] = $this->resolvePeriodRange($request, $now);
        $sections = $this->resolveIncludedSections($request);

        $statuses = $this->dashboardService->getOrderStatusGroups();
        $nonConfirmedStatuses = array_merge($statuses['cancelled'], $statuses['unpaid']);

        $confirmedOrders = $this->getConfirmedOrdersInPeriod($startDate, $endDate);
        $confirmedOrderIds = $confirmedOrders->pluck('id_orders');

        $completedCount = $confirmedOrders->filter(fn ($o) => in_array($o->status_pesanan, $statuses['completed']))->count();
        $inProgressCount = $confirmedOrders->count() - $completedCount;

        $confirmedRevenue = (float) $confirmedOrders->sum('total_amount');
        $averageOrderValue = $confirmedOrders->isNotEmpty()
            ? round($confirmedRevenue / $confirmedOrders->count())
            : 0;

        return array_merge($sections, [
            'hubName'              => 'HasilLaut — Hub Pangandaran',
            'periodLabel'          => $periodLabel,
            'printedAt'            => $now->translatedFormat('d M Y, H:i') . ' WIB',
            'adminName'            => $adminName,
            'confirmedRevenue'     => $confirmedRevenue,
            'averageOrderValue'    => $averageOrderValue,
            'totalOrdersAll'       => $confirmedOrders->count(),
            'confirmedCount'       => $confirmedOrders->count(),
            'completedCount'       => $completedCount,
            'inProgressCount'      => $inProgressCount,
            'totalFishSoldKg'      => $this->sumSoldWeight($confirmedOrderIds),
            'defectWeightKg'       => $this->sumDefectWeight($startDate, $endDate),
            'dailyTrendRows'       => $this->buildDailyTrendRows($confirmedOrders),
            'topProducts'          => $this->getTopProducts($confirmedOrderIds),
            'criticalStocks'       => $this->dashboardService->getCriticalStockProducts(10),
            'periodOrders'         => $confirmedOrders,
            'nonConfirmedStatuses' => $nonConfirmedStatuses,
        ]);
    }

    private function resolveIncludedSections(Request $request): array
    {
        $includeSummary = $request->boolean('include_summary');
        $includeProducts = $request->boolean('include_products');
        $includeOrders = $request->boolean('include_orders');

        if (! $includeSummary && ! $includeProducts && ! $includeOrders) {
            $includeSummary = true;
        }

        return compact('includeSummary', 'includeProducts', 'includeOrders');
    }

    private function resolvePeriodRange(Request $request, Carbon $now): array
    {
        $period = $request->input('period', 'this_month');

        return match ($period) {
            'today' => [
                $now->copy()->startOfDay(),
                $now->copy()->endOfDay(),
                'Hari Ini (' . $now->translatedFormat('d M Y') . ')',
            ],
            '7_days' => $this->buildRangeWithLabel(
                $now->copy()->subDays(6)->startOfDay(),
                $now->copy()->endOfDay(),
                '7 Hari Terakhir'
            ),
            'this_year' => [
                $now->copy()->startOfYear(),
                $now->copy()->endOfDay(),
                'Tahun Berjalan ' . $now->year . ' (01 Jan – ' . $now->translatedFormat('d M Y') . ')',
            ],
            'custom' => $this->resolveCustomPeriod($request, $now),
            default => [
                $now->copy()->startOfMonth(),
                $now->copy()->endOfDay(),
                'Bulan Ini (' . $now->translatedFormat('F Y') . ')',
            ],
        };
    }

    private function resolveCustomPeriod(Request $request, Carbon $now): array
    {
        $rawStart = $request->input('start_date');
        $rawEnd = $request->input('end_date');

        $startDate = $rawStart ? Carbon::parse($rawStart)->startOfDay() : $now->copy()->startOfMonth();
        $endDate = $rawEnd ? Carbon::parse($rawEnd)->endOfDay() : $now->copy()->endOfDay();

        if ($startDate->gt($endDate)) {
            [$startDate, $endDate] = [$endDate->copy()->startOfDay(), $startDate->copy()->endOfDay()];
        }

        return $this->buildRangeWithLabel($startDate, $endDate, 'Periode Kustom');
    }

    private function buildRangeWithLabel(Carbon $startDate, Carbon $endDate, string $prefix): array
    {
        $label = $prefix . ' (' . $startDate->translatedFormat('d M Y') . ' – ' . $endDate->translatedFormat('d M Y') . ')';

        return [$startDate, $endDate, $label];
    }

    private function getConfirmedOrdersInPeriod(Carbon $startDate, Carbon $endDate): Collection
    {
        return Order::with(['user', 'orderItems.product', 'payment'])
            ->whereBetween('created_at', [$startDate, $endDate])
            ->orderBy('created_at', 'desc')
            ->get()
            ->filter(fn ($order) => $order->payment && $order->payment->status === 'paid')
            ->values();
    }

    private function sumSoldWeight(Collection $orderIds): float
    {
        if ($orderIds->isEmpty()) {
            return 0.0;
        }

        return (float) OrderItem::whereIn('orders_id_orders', $orderIds)->sum('quantity');
    }

    private function sumDefectWeight(Carbon $startDate, Carbon $endDate): float
    {
        if (! Schema::hasTable('stock_adjustments')) {
            return 0.0;
        }

        return (float) DB::table('stock_adjustments')
            ->whereBetween('created_at', [$startDate, $endDate])
            ->sum('adjusted_quantity');
    }

    private function buildDailyTrendRows(Collection $confirmedOrders): Collection
    {
        return $confirmedOrders
            ->groupBy(fn ($o) => Carbon::parse($o->created_at)->toDateString())
            ->sortKeys()
            ->map(function (Collection $ordersOnDate, string $dateStr) {
                $orderIds = $ordersOnDate->pluck('id_orders');

                return [
                    'date_formatted' => Carbon::parse($dateStr)->translatedFormat('d M Y'),
                    'order_count'    => $ordersOnDate->count(),
                    'fish_kg'        => $this->sumSoldWeight($orderIds),
                    'revenue'        => (float) $ordersOnDate->sum('total_amount'),
                ];
            })
            ->values();
    }

    private function getTopProducts(Collection $orderIds): Collection
    {
        if ($orderIds->isEmpty()) {
            return collect();
        }

        return OrderItem::select(
                'product_id_product',
                DB::raw('SUM(quantity) as total_sold'),
                DB::raw('SUM(quantity * price) as total_revenue')
            )
            ->whereIn('orders_id_orders', $orderIds)
            ->with('product')
            ->groupBy('product_id_product')
            ->orderByDesc('total_sold')
            ->take(5)
            ->get();
    }
}