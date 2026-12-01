<?php

namespace App\Http\Controllers;

use App\Models\Order;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class OrderPackingController extends Controller
{
    /**
     * Menampilkan daftar pesanan yang perlu disiapkan & dikemas (PBI-05)
     */
    public function index(Request $request)
    {
        $statusFilter = $request->query('status', 'all');

        $query = Order::with(['user', 'pembeliDetail', 'payment', 'orderItems.product'])
            ->orderByDesc('created_at');

        if ($statusFilter === 'perlu_dikemas') {
            $query->where('status_pesanan', 'Dibayar');
        } elseif ($statusFilter === 'siap_kirim') {
            $query->where('status_pesanan', 'Produk Disiapkan');
        } elseif ($statusFilter === 'belum_bayar') {
            $query->whereIn('status_pesanan', ['Menunggu Pembayaran', 'Pending']);
        }

        $orders = $query->get();

        $counts = [
            'all'           => Order::count(),
            'perlu_dikemas' => Order::where('status_pesanan', 'Dibayar')->count(),
            'siap_kirim'    => Order::where('status_pesanan', 'Produk Disiapkan')->count(),
            'belum_bayar'   => Order::whereIn('status_pesanan', ['Menunggu Pembayaran', 'Pending'])->count(),
        ];

        return view('admin.packing.index', compact('orders', 'counts', 'statusFilter'));
    }

    /**
     * Menampilkan halaman Detail Rincian Item & Cold Chain Packaging Checklist
     */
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

        $isPaid = ($order->payment && $order->payment->status === 'paid')
            || in_array($order->status_pesanan, ['Dibayar', 'Produk Disiapkan', 'Menunggu Kurir', 'Sedang Dikirim', 'Selesai']);

        $isAlreadyPacked = in_array($order->status_pesanan, ['Produk Disiapkan', 'Menunggu Kurir', 'Sedang Dikirim', 'Selesai']);

        $totalWeight = $order->orderItems->sum('quantity');

        return view('admin.packing.show', compact('order', 'isPaid', 'isAlreadyPacked', 'totalWeight'));
    }

    /**
     * Memperbarui status pesanan menjadi "Produk Disiapkan" (TC-PBI05-001, 003, 004)
     */
    public function markAsPacked(Request $request, $id)
    {
        $order = Order::with(['payment'])->findOrFail($id);

        // Proteksi TC-PBI05-003: Tolak jika pembayaran belum lunas
        $isPaid = ($order->payment && $order->payment->status === 'paid')
            || $order->status_pesanan === 'Dibayar';

        if (!$isPaid) {
            return redirect()
                ->route('admin.packing.show', $order->id_orders)
                ->with('error', 'Pesanan belum dibayar! Status pengemasan tidak dapat diperbarui sebelum pembayaran terkonfirmasi lunas.');
        }

        if ($order->status_pesanan === 'Produk Disiapkan') {
            return redirect()
                ->route('admin.packing.show', $order->id_orders)
                ->with('info', 'Pesanan ini sudah berstatus Produk Disiapkan dan masuk antrean kurir.');
        }

        $request->validate([
            'checklist'   => 'required|array|min:4',
            'packing_note'=> 'nullable|string|max:255',
        ], [
            'checklist.required' => 'Harap centang seluruh poin Cold Chain Packaging Checklist sebelum menandai produk disiapkan.',
            'checklist.min'      => 'Seluruh 4 standar pengemasan rantai dingin wajib dicentang.',
        ]);

        try {
            DB::beginTransaction();

            $order->status_pesanan = 'Produk Disiapkan';
            $order->save();

            DB::commit();

            return redirect()
                ->route('admin.packing.show', $order->id_orders)
                ->with('success', 'Status pesanan ' . $order->order_number . ' berhasil diperbarui menjadi "Produk Disiapkan" dan masuk ke antrean penugasan kurir.');
        } catch (\Throwable $e) {
            DB::rollBack();
            Log::error('Gagal memperbarui status pengemasan PBI-05: ' . $e->getMessage());

            return redirect()
                ->route('admin.packing.show', $order->id_orders)
                ->with('error', 'Terjadi gangguan sistem/koneksi saat menyimpan status pengemasan. Status belum berubah, silakan coba lagi.');
        }
    }
}