<?php

namespace App\Http\Controllers;

use App\Models\Order;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;

class OrderMonitoringController extends Controller
{
    private function formatDateTime(mixed $value, string $fallback = '-'): string
    {
        if (empty($value)) {
            return $fallback;
        }

        try {
            return Carbon::parse($value)->format('d M Y, H:i') . ' WIB';
        } catch (\Throwable) {
            return is_string($value) ? $value : $fallback;
        }
    }

    /**
     * Menyamakan variasi penulisan status di DB/model menjadi key filter standar
     */
    private function normalizeStatusKey(string $raw): string
    {
        $key = strtolower(trim($raw));

        return match ($key) {
            'menunggu pembayaran', 'pending', 'pending pembayaran' => 'pending',
            'dibayar', 'paid'                                      => 'dibayar',
            'produk_disiapkan', 'produk disiapkan', 'menunggu kurir' => 'produk_disiapkan',
            'sedang dikirim', 'sedang_dikirim', 'picked_up'        => 'sedang_dikirim',
            'selesai', 'delivered'                                 => 'selesai',
            default                                                => $key,
        };
    }

    private function formatStatusLabel(string $normalizedKey): string
    {
        return match ($normalizedKey) {
            'pending'          => 'Menunggu Pembayaran',
            'dibayar'          => 'Dibayar',
            'produk_disiapkan' => 'Produk Disiapkan',
            'sedang_dikirim'   => 'Sedang Dikirim',
            'selesai'          => 'Selesai',
            default            => ucfirst(str_replace('_', ' ', $normalizedKey)),
        };
    }

    private function resolveStatusKey(Order $order): string
    {
        if (Schema::hasColumn('orders', 'status_pesanan') && !empty($order->status_pesanan)) {
            return $this->normalizeStatusKey((string) $order->status_pesanan);
        }

        if ($order->shipment) {
            return match ($order->shipment->status) {
                'delivered' => 'selesai',
                'picked_up' => 'sedang_dikirim',
                'assigned'  => 'produk_disiapkan',
                default     => 'produk_disiapkan',
            };
        }

        if ($order->payment && $order->payment->status === 'paid') {
            return 'dibayar';
        }

        return 'pending';
    }

    private function buildTimeline(Order $order, string $statusKey): array
    {
        $isPaid = ($order->payment && $order->payment->status === 'paid')
            || in_array($statusKey, ['dibayar', 'produk_disiapkan', 'sedang_dikirim', 'selesai'], true);

        $isPacked = in_array($statusKey, ['produk_disiapkan', 'sedang_dikirim', 'selesai'], true)
            || !is_null($order->shipment);

        $isPickedUp = in_array($statusKey, ['sedang_dikirim', 'selesai'], true)
            || (!empty($order->shipment?->picked_up_at) && $order->shipment?->status === 'picked_up');

        $isDelivered = $statusKey === 'selesai'
            || $order->shipment?->status === 'delivered';

        return [
            [
                'step' => 'Pesanan Dibuat',
                'desc' => 'Order masuk ke sistem Hub Pangandaran',
                'time' => $this->formatDateTime($order->created_at),
                'done' => true,
            ],
            [
                'step' => 'Pembayaran Terverifikasi',
                'desc' => 'Metode: ' . strtoupper($order->payment->payment_method ?? 'Payment Gateway'),
                'time' => $isPaid ? $this->formatDateTime($order->payment?->updated_at ?? $order->updated_at, 'Terverifikasi') : 'Menunggu pelunasan',
                'done' => $isPaid,
            ],
            [
                'step' => 'Penyiapan & Cold Chain Packing',
                'desc' => 'Komoditas disiapkan & dikemas rantai dingin',
                'time' => $isPacked ? $this->formatDateTime($order->shipment?->assigned_at ?? $order->updated_at, 'Sudah dikemas') : 'Belum diproses',
                'done' => $isPacked,
            ],
            [
                'step' => 'Pengiriman Kurir Internal',
                'desc' => 'Paket dibawa kurir ke alamat pembeli',
                'time' => $isPickedUp ? $this->formatDateTime($order->shipment?->picked_up_at, 'Dalam pengiriman') : 'Menunggu penjemputan',
                'done' => $isPickedUp,
            ],
            [
                'step' => 'Pesanan Diterima',
                'desc' => 'Konfirmasi pengiriman selesai di tujuan',
                'time' => $isDelivered ? $this->formatDateTime($order->shipment?->delivered_at, 'Selesai diterima') : 'Belum diterima',
                'done' => $isDelivered,
            ],
        ];
    }

    public function index(Request $request)
    {
        $search = trim((string) $request->query('search', ''));
        $rawStatusFilter = trim((string) $request->query('status', 'all'));
        $statusFilter = ($rawStatusFilter === '' || strtolower($rawStatusFilter) === 'all')
            ? 'all'
            : $this->normalizeStatusKey($rawStatusFilter);

        $startDate = $request->query('start_date');
        $endDate = $request->query('end_date');

        $query = Order::with(['user', 'pembeliDetail', 'payment', 'shipment', 'orderItems.product'])
            ->orderByDesc('created_at');

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('order_number', 'like', '%' . $search . '%')
                    ->orWhere('id_orders', $search);
            });
        }

        if (!empty($startDate)) {
            $query->whereDate('created_at', '>=', $startDate);
        }

        if (!empty($endDate)) {
            $query->whereDate('created_at', '<=', $endDate);
        }

        $orders = $query->get()->map(function (Order $order) {
            $key = $this->resolveStatusKey($order);
            $order->status_key = $key;
            $order->computed_status = $this->formatStatusLabel($key);
            $order->timeline = $this->buildTimeline($order, $key);
            return $order;
        });

        if ($statusFilter !== 'all') {
            $orders = $orders->filter(fn (Order $o) => $o->status_key === $statusFilter)->values();
        }

        $selectedOrder = null;
        $selectedId = $request->query('order_id');
        if ($selectedId) {
            $selectedOrder = $orders->firstWhere('id_orders', (int) $selectedId);
        }
        if (!$selectedOrder && $orders->isNotEmpty()) {
            $selectedOrder = $orders->first();
        }

        $summary = [
            'total'      => $orders->count(),
            'lunas_siap' => $orders->whereIn('status_key', ['dibayar', 'produk_disiapkan'])->count(),
            'dikirim'    => $orders->where('status_key', 'sedang_dikirim')->count(),
            'selesai'    => $orders->where('status_key', 'selesai')->count(),
        ];

        return view('admin.monitoring.index', compact(
            'orders',
            'summary',
            'selectedOrder',
            'search',
            'statusFilter',
            'startDate',
            'endDate'
        ));
    }

    public function show($id)
    {
        $order = Order::with(['user', 'pembeliDetail', 'payment', 'shipment', 'orderItems.product'])
            ->findOrFail($id);

        $key = $this->resolveStatusKey($order);
        $order->status_key = $key;
        $order->computed_status = $this->formatStatusLabel($key);
        $order->timeline = $this->buildTimeline($order, $key);

        return response()->json([
            'order_number' => $order->order_number ?? '#ORD-' . $order->id_orders,
            'status'       => $order->computed_status,
            'timeline'     => $order->timeline,
        ]);
    }
}