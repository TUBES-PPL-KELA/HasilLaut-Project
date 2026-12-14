<?php

namespace App\Http\Controllers;

use App\Models\Order;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class BuyerOrderTrackingController extends Controller
{
    public function index(Request $request)
    {
        $query = Order::with(['shipment', 'orderItems', 'payment'])
            ->where('users_id_users', Auth::id());

        if ($request->filled('payment_status')) {
            $status = $request->payment_status;
            $query->where(function ($q) use ($status) {
                $q->where('status_pesanan', $status)
                    ->orWhereHas('payment', fn ($pq) => $pq->where('status', $status));
            });
        }

        if ($request->filled('shipment_status')) {
            $query->whereHas('shipment', function ($q) use ($request) {
                $q->where('status', $request->shipment_status);
            });
        }

        $orders = $query->orderBy('created_at', 'desc')->get();

        return view('pembeli.pesanan-saya', compact('orders'));
    }

    public function show($id_orders)
    {
        $order = Order::with(['orderItems.product', 'shipment.kurirDetail.user', 'payment', 'pembeliDetail'])
            ->where('users_id_users', Auth::id())
            ->findOrFail($id_orders);

        return view('pembeli.detail-pesanan', compact('order'));
    }

    public function getLiveLocation($id_orders)
    {
        $order = Order::with(['shipment', 'pembeliDetail'])
            ->where('users_id_users', Auth::id())
            ->findOrFail($id_orders);

        $shipment = $order->shipment;

        return response()->json([
            'status'             => $shipment?->status ?? 'pending',
            'kurir_latitude'     => (float) $order->kurir_latitude,
            'kurir_longitude'    => (float) $order->kurir_longitude,
            'delivery_latitude'  => (float) ($order->pembeliDetail->latitude ?? -7.6845),
            'delivery_longitude' => (float) ($order->pembeliDetail->longitude ?? 108.6500),
            'delivered_at'       => $shipment?->delivered_at?->format('d M Y, H:i'),
            'proof_image'        => $shipment?->image ? asset('storage/' . $shipment->image) : null,
        ]);
    }
}