<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\Shipment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

class OrderPackingController extends Controller
{
    private function hasStatusPesananColumn(): bool
    {
        return Schema::hasColumn('orders', 'status_pesanan');
    }

    private function isPackedStatus(string $status): bool
    {
        return in_array(strtolower($status), [
            'produk_disiapkan',
            'produk disiapkan',
            'menunggu kurir',
            'sedang dikirim',
            'selesai',
        ], true);
    }

    private function isPaidOrder(Order $order): bool
    {
        if ($order->payment && $order->payment->status === 'paid') {
            return true;
        }

        $rawStatus = strtolower((string) ($order->status_pesanan ?? ''));
        return in_array($rawStatus, [
            'dibayar',
            'paid',
            'produk_disiapkan',
            'produk disiapkan',
            'menunggu kurir',
            'sedang dikirim',
            'selesai',
        ], true);
    }

    private function isCodOrder(Order $order): bool
    {
        return strtoupper((string) optional($order->payment)->payment_method) === 'COD';
    }

    private function resolveOrderStatus(Order $order): string
    {
        if ($this->hasStatusPesananColumn() && !empty($order->status_pesanan)) {
            $val = (string) $order->status_pesanan;
            if (strtolower($val) === 'menunggu pembayaran') {
                return 'Pending';
            }
            return $val;
        }

        if ($order->shipment) {
            return match ($order->shipment->status) {
                'delivered' => 'Selesai',
                'picked_up' => 'Sedang Dikirim',
                'assigned'  => 'produk_disiapkan',
                default     => 'produk_disiapkan',
            };
        }

        if ($order->payment && $order->payment->status === 'paid') {
            return 'Dibayar';
        }

        return 'Pending';
    }

    private function extractBuyerNote(Order $order): ?string
    {
        foreach (['catatan_pembeli', 'notes', 'note', 'catatan'] as $field) {
            if (!empty($order->{$field})) {
                return (string) $order->{$field};
            }
            if ($order->pembeliDetail && !empty($order->pembeliDetail->{$field})) {
                return (string) $order->pembeliDetail->{$field};
            }
        }

        return null;
    }

    public function index(Request $request)
    {
        $statusFilter = $request->query('status', 'all');

        $allOrders = Order::with(['user', 'pembeliDetail', 'payment', 'shipment', 'orderItems.product'])
            ->orderByDesc('created_at')
            ->get()
            ->map(function (Order $order) {
                $order->computed_status = $this->resolveOrderStatus($order);
                $order->is_paid_flag = $this->isPaidOrder($order);
                $order->is_packed_flag = $this->isPackedStatus($order->computed_status);
                return $order;
            });

        $counts = [
            'all'           => $allOrders->count(),
            'dibayar'       => $allOrders->where('computed_status', 'Dibayar')->count(),
            'disiapkan'     => $allOrders->filter(fn (Order $o) => $o->is_packed_flag)->count(),
            'pending'       => $allOrders->whereIn('computed_status', ['Pending', 'Menunggu Pembayaran'])->count(),
        ];

        $orders = match ($statusFilter) {
            'dibayar'   => $allOrders->where('computed_status', 'Dibayar')->values(),
            'disiapkan' => $allOrders->filter(fn (Order $o) => $o->is_packed_flag)->values(),
            'pending'   => $allOrders->whereIn('computed_status', ['Pending', 'Menunggu Pembayaran'])->values(),
            default     => $allOrders,
        };

        return view('admin.packing.index', compact('orders', 'counts', 'statusFilter'));
    }

    public function show($id)
    {
        $order = Order::with([
            'user',
            'pembeliDetail',
            'payment',
            'shipment',
            'orderItems.product.category',
            'orderItems.flashSaleItem.discount',
        ])->findOrFail($id);

        $order->computed_status = $this->resolveOrderStatus($order);
        $isPaid = $this->isPaidOrder($order);
        $isCod = $this->isCodOrder($order);
        $isAlreadyPacked = $this->isPackedStatus($order->computed_status);
        $canPrepare = $isPaid || $isCod;
        $totalWeight = $order->orderItems->sum('quantity');
        $buyerNote = $this->extractBuyerNote($order);

        return view('admin.packing.show', compact(
            'order',
            'isPaid',
            'isCod',
            'isAlreadyPacked',
            'canPrepare',
            'totalWeight',
            'buyerNote'
        ));
    }

    public function markAsPacked(Request $request, $id)
    {
        $order = Order::with(['payment', 'shipment'])->findOrFail($id);
        $currentStatus = $this->resolveOrderStatus($order);
        $isPaid = $this->isPaidOrder($order);
        $isCod = $this->isCodOrder($order);
        $canPrepare = $isPaid || $isCod;

        // TC-PBI05-003: Tolak jika pesanan non-COD belum dibayar / Pending
        if (!$canPrepare) {
            return redirect()
                ->route('admin.packing.show', $order->id_orders)
                ->with('error', 'Pesanan masih berstatus Pending / belum dibayar. Status pengemasan tidak dapat diperbarui.');
        }

        if ($this->isPackedStatus($currentStatus)) {
            return redirect()
                ->route('admin.packing.show', $order->id_orders)
                ->with('info', 'Pesanan ini sudah berstatus produk_disiapkan dan masuk antrean kurir.');
        }

        $request->validate([
            'checklist'    => 'required|array|min:4',
            'packing_note' => 'nullable|string|max:255',
        ], [
            'checklist.required' => 'Harap centang seluruh poin Cold Chain Packaging Checklist sebelum menandai produk disiapkan.',
            'checklist.min'      => 'Seluruh 4 standar pengemasan rantai dingin wajib dicentang.',
        ]);

        try {
            DB::beginTransaction();

            if ($this->hasStatusPesananColumn()) {
                $order->status_pesanan = 'produk_disiapkan';
                $order->save();
            }

            if (!$order->shipment) {
                Shipment::create([
                    'orders_id_orders' => $order->id_orders,
                    'status'           => 'assigned',
                    'assigned_at'      => now(),
                    'picked_up_at'     => now(),
                    'delivered_at'     => now(),
                ]);
            }

            DB::commit();

            return redirect()
                ->route('admin.packing.show', $order->id_orders)
                ->with('success', 'Status pesanan ' . ($order->order_number ?? '#ORD-' . $order->id_orders) . ' berhasil diperbarui menjadi produk_disiapkan dan masuk antrean kurir.');
        } catch (\Throwable $e) {
            DB::rollBack();
            Log::error('Gagal memperbarui status pesanan PBI-05: ' . $e->getMessage());

            return redirect()
                ->route('admin.packing.show', $order->id_orders)
                ->with('error', 'Gagal memperbarui status pesanan');
        }
    }
}