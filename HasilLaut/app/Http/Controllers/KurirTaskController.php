<?php

namespace App\Http\Controllers;

use App\Models\KurirDetail;
use App\Models\Shipment;
use Illuminate\Http\Request;

class KurirTaskController extends Controller
{
    /**
     * Daftar tugas pengiriman khusus kurir yang sedang login.
     */
    public function tasks(Request $request)
    {
        $user = $request->user();
        $kurirDetail = KurirDetail::where('users_id_users', $user->id_users)->first();

        if (!$kurirDetail) {
            return response()->json([
                'status' => 'error',
                'message' => 'Profil kurir tidak ditemukan untuk akun ini.',
                'data' => [],
            ], 403);
        }

        $statusFilter = $request->query('status'); // opsional: assigned, picked_up, delivered

        $query = Shipment::with([
            'order.pembeliDetail',
            'order.user',
            'order.payment',
            'order.orderItems.product',
        ])
            ->where('kurir_detail_id', $kurirDetail->id_kurir_detail)
            ->latest('id_shipment');

        if ($statusFilter && in_array($statusFilter, ['assigned', 'picked_up', 'delivered'], true)) {
            $query->where('status', $statusFilter);
        }

        $tasks = $query->get()->map(function (Shipment $shipment) {
            $order = $shipment->order;
            $orderId = optional($order)->id_orders;
            $orderNumber = optional($order)->order_number ?: '#ORD-' . $orderId;
            $buyerName = optional(optional($order)->pembeliDetail)->name
                ?? optional(optional($order)->user)->name
                ?? 'Pembeli';
            $buyerAddress = optional(optional($order)->pembeliDetail)->address ?? '-';

            return [
                'shipment_id' => $shipment->id_shipment,
                'order_id' => $orderId,
                'order_number' => $orderNumber,
                'status' => $shipment->status,
                'assigned_at' => optional($shipment->assigned_at)?->toDateTimeString(),
                'picked_up_at' => optional($shipment->picked_up_at)?->toDateTimeString(),
                'delivered_at' => optional($shipment->delivered_at)?->toDateTimeString(),
                'buyer_name' => $buyerName,
                'buyer_address' => $buyerAddress,
                'total_amount' => (float) (optional($order)->total_amount ?? 0),
                'payment_method' => optional(optional($order)->payment)->payment_method ?? 'COD',
                'detail_url' => $orderId ? url("/kurir/tugas-pengiriman/{$orderId}") : null,
            ];
        });

        return response()->json([
            'status' => 'success',
            'kurir_detail_id' => $kurirDetail->id_kurir_detail,
            'total_tasks' => $tasks->count(),
            'data' => $tasks,
        ]);
    }

    /**
     * Daftar notifikasi otomatis kurir (penugasan baru, perubahan, pembatalan).
     */
    public function notifications(Request $request)
    {
        $user = $request->user();

        $notifications = $user->notifications()
            ->latest()
            ->get()
            ->map(function ($notif) {
                return [
                    'id' => $notif->id,
                    'action_type' => $notif->data['action_type'] ?? null,
                    'order_id' => $notif->data['order_id'] ?? null,
                    'order_number' => $notif->data['order_number'] ?? null,
                    'shipment_status' => $notif->data['shipment_status'] ?? null,
                    'title' => $notif->data['title'] ?? 'Notifikasi Tugas',
                    'message' => $notif->data['message'] ?? '',
                    'detail_url' => $notif->data['detail_url'] ?? null,
                    'is_read' => !is_null($notif->read_at),
                    'created_at' => $notif->created_at?->toDateTimeString(),
                ];
            });

        return response()->json([
            'status' => 'success',
            'unread_count' => $user->unreadNotifications()->count(),
            'data' => $notifications,
        ]);
    }

    /**
     * Menandai notifikasi kurir sudah dibaca.
     */
    public function markAsRead(Request $request, string $id)
    {
        $notification = $request->user()->notifications()->where('id', $id)->first();

        if (!$notification) {
            return response()->json([
                'status' => 'error',
                'message' => 'Notifikasi tidak ditemukan.',
            ], 404);
        }

        $notification->markAsRead();

        return response()->json([
            'status' => 'success',
            'message' => 'Notifikasi ditandai telah dibaca.',
        ]);
    }
}