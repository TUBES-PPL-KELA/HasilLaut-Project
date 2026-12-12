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

    private function resolveStatus(Order $order): string
    {
        if (Schema::hasColumn('orders', 'status_pesanan') && !empty($order->status_pesanan)) {
            return $order->status_pesanan;
        }

        if ($order->shipment) {
            return match ($order->shipment->status) {
                'delivered' => 'Selesai',
                'picked_up' => 'Sedang Dikirim',
                'assigned'  => 'Produk Disiapkan',
                default     => 'Produk Disiapkan',
            };
        }

        if ($order->payment && $order->payment->status === 'paid') {
            return 'Dibayar';
        }

        return 'Menunggu Pembayaran';
    }

    private function buildTimeline(Order $order, string $status): array
    {
        $isPaid = ($order->payment && $order->payment->status === 'paid')
            || in_array($order->status_pesanan ?? '', ['Dibayar', 'Produk Disiapkan', 'Menunggu Kurir', 'Sedang Dikirim', 'Selesai'])
            || in_array($status, ['Dibayar', 'Produk Disiapkan', 'Menunggu Kurir', 'Sedang Dikirim', 'Selesai']);

        $isPacked = in_array($order->status_pesanan ?? '', ['Produk Disiapkan', 'Menunggu Kurir', 'Sedang Dikirim', 'Selesai'])
            || in_array($status, ['Produk Disiapkan', 'Menunggu Kurir', 'Sedang Dikirim', 'Selesai'])
            || !is_null($order->shipment);

        $isPickedUp = in_array($order->status_pesanan ?? '', ['Sedang Dikirim', 'Selesai'])
            || in_array($status, ['Sedang Dikirim', 'Selesai'])
            || (!empty($order->shipment?->picked_up_at) && $order->shipment?->status === 'picked_up');

        $isDelivered = ($order->status_pesanan ?? '') === 'Selesai'
            || $status === 'Selesai'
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
        $statusFilter = (string) $request->query('status', 'all');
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
            $order->computed_status = $this->resolveStatus($order);
            $order->timeline = $this->buildTimeline($order, $order->computed_status);
            return $order;
        });

        if ($statusFilter !== 'all') {
            $orders = $orders->filter(fn (Order $o) => $o->computed_status === $statusFilter)->values();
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
            'lunas_siap' => $orders->whereIn('computed_status', ['Dibayar', 'Produk Disiapkan'])->count(),
            'dikirim'    => $orders->where('computed_status', 'Sedang Dikirim')->count(),
            'selesai'    => $orders->where('computed_status', 'Selesai')->count(),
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

        $order->computed_status = $this->resolveStatus($order);
        $order->timeline = $this->buildTimeline($order, $order->computed_status);

        return response()->json([
            'order_number' => $order->order_number ?? '#ORD-' . $order->id_orders,
            'status'       => $order->computed_status,
            'timeline'     => $order->timeline,
        ]);
    }
}