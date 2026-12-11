<?php

namespace App\Http\Controllers;

use App\Models\KurirDetail;
use App\Models\Order;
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

    /**
     * Halaman dan data riwayat penugasan pengiriman khusus kurir yang sedang login.
     */
    public function history(Request $request)
    {
        $user = $request->user();
        $kurirDetail = KurirDetail::with('user')
            ->where('users_id_users', $user->id_users)
            ->first();

        if (!$kurirDetail) {
            if ($request->wantsJson()) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Profil kurir tidak ditemukan untuk akun ini.',
                    'data' => [],
                ], 403);
            }

            return view('kurir.riwayat', [
                'kurirDetail' => null,
                'histories' => collect(),
                'summary' => [
                    'completed' => 0,
                    'reassigned' => 0,
                ],
                'filters' => [
                    'status' => $request->query('status', 'all'),
                    'search' => trim((string) $request->query('search', '')),
                    'from_date' => $request->query('from_date', ''),
                    'to_date' => $request->query('to_date', ''),
                ],
                'errorMessage' => 'Profil kurir tidak ditemukan untuk akun ini.',
            ]);
        }

        $statusFilter = $request->query('status', 'all');
        $search = trim((string) $request->query('search', ''));
        $fromDate = $request->query('from_date');
        $toDate = $request->query('to_date');

        $shipments = Shipment::with([
            'order.pembeliDetail',
            'order.user',
            'order.payment',
            'order.orderItems.product',
        ])
            ->where('kurir_detail_id', $kurirDetail->id_kurir_detail)
            ->latest('id_shipment')
            ->get();

        $shipmentRows = $shipments->map(function (Shipment $shipment) {
            $order = $shipment->order;
            $orderId = optional($order)->id_orders;
            $orderNumber = optional($order)->order_number ?: '#ORD-' . $orderId;
            $buyerName = optional(optional($order)->pembeliDetail)->name
                ?? optional(optional($order)->user)->name
                ?? 'Pembeli';
            $buyerAddress = optional(optional($order)->pembeliDetail)->address ?? '-';
            $eventTimestamp = $shipment->delivered_at ?? $shipment->picked_up_at ?? $shipment->assigned_at ?? $shipment->created_at;

            return [
                'shipment_id' => $shipment->id_shipment,
                'order_id' => $orderId,
                'order_number' => $orderNumber,
                'status' => $shipment->status,
                'assigned_at' => optional($shipment->assigned_at)?->format('d M Y H:i'),
                'picked_up_at' => optional($shipment->picked_up_at)?->format('d M Y H:i'),
                'delivered_at' => optional($shipment->delivered_at)?->format('d M Y H:i'),
                'event_date' => optional($eventTimestamp)?->format('Y-m-d'),
                'sort_timestamp' => optional($eventTimestamp)?->getTimestamp() ?? 0,
                'image' => $shipment->image,
                'buyer_name' => $buyerName,
                'buyer_address' => $buyerAddress,
                'total_amount' => (float) (optional($order)->total_amount ?? 0),
                'payment_method' => optional(optional($order)->payment)->payment_method ?? 'COD',
                'payment_status' => optional(optional($order)->payment)->status ?? '-',
                'detail_url' => url("/kurir/riwayat-tugas/{$shipment->id_shipment}"),
            ];
        });

        $reassignedNotifications = $user->notifications()
            ->where(function ($q) {
                $q->where('data->title', 'like', '%Penugasan Dialihkan%')
                    ->orWhere('data->message', 'like', '%dialihkan%');
            })
            ->latest()
            ->get();

        $orderIdsFromNotif = $reassignedNotifications
            ->map(fn ($notif) => $notif->data['order_id'] ?? null)
            ->filter()
            ->unique()
            ->values();

        $ordersMap = $orderIdsFromNotif->isNotEmpty()
            ? Order::with(['pembeliDetail', 'user', 'payment', 'shipment'])
                ->whereIn('id_orders', $orderIdsFromNotif)
                ->get()
                ->keyBy('id_orders')
            : collect();

        $reassignedRows = $reassignedNotifications->map(function ($notif) use ($ordersMap) {
            $orderId = $notif->data['order_id'] ?? null;
            $order = $orderId ? $ordersMap->get((int) $orderId) : null;
            $shipmentId = optional(optional($order)->shipment)->id_shipment ?? ($notif->data['shipment_id'] ?? null);
            $orderNumber = $notif->data['order_number']
                ?? optional($order)->order_number
                ?? ($orderId ? '#ORD-' . $orderId : '-');
            $buyerName = optional(optional($order)->pembeliDetail)->name
                ?? optional(optional($order)->user)->name
                ?? 'Pembeli';
            $buyerAddress = optional(optional($order)->pembeliDetail)->address ?? '-';
            $notifiedAt = $notif->created_at;

            return [
                'shipment_id' => $shipmentId,
                'order_id' => $orderId,
                'order_number' => $orderNumber,
                'status' => 'reassigned',
                'assigned_at' => optional(optional($order)->shipment)->assigned_at?->format('d M Y H:i'),
                'picked_up_at' => optional(optional($order)->shipment)->picked_up_at?->format('d M Y H:i'),
                'delivered_at' => optional($notifiedAt)?->format('d M Y H:i'),
                'event_date' => optional($notifiedAt)?->format('Y-m-d'),
                'sort_timestamp' => optional($notifiedAt)?->getTimestamp() ?? 0,
                'image' => optional(optional($order)->shipment)->image,
                'buyer_name' => $buyerName,
                'buyer_address' => $buyerAddress,
                'total_amount' => (float) (optional($order)->total_amount ?? 0),
                'payment_method' => optional(optional($order)->payment)->payment_method ?? 'COD',
                'payment_status' => optional(optional($order)->payment)->status ?? '-',
                'detail_url' => $shipmentId ? url("/kurir/riwayat-tugas/{$shipmentId}") : null,
            ];
        });

        $allHistories = $shipmentRows
            ->concat($reassignedRows)
            ->sortByDesc('sort_timestamp')
            ->values();

        $summary = [
            'completed' => $shipmentRows->whereIn('status', ['delivered', 'completed'])->count(),
            'reassigned' => $reassignedRows->count(),
        ];

        $histories = $allHistories->filter(function (array $item) use ($statusFilter, $search, $fromDate, $toDate) {
            if ($statusFilter && $statusFilter !== 'all') {
                if (($item['status'] ?? '') !== $statusFilter) {
                    return false;
                }
            }

            if (!empty($fromDate) && !empty($item['event_date']) && $item['event_date'] < $fromDate) {
                return false;
            }

            if (!empty($toDate) && !empty($item['event_date']) && $item['event_date'] > $toDate) {
                return false;
            }

            if ($search !== '') {
                $needle = mb_strtolower($search);
                $haystackOrder = mb_strtolower((string) ($item['order_number'] ?? ''));
                $haystackBuyer = mb_strtolower((string) ($item['buyer_name'] ?? ''));

                if (!str_contains($haystackOrder, $needle) && !str_contains($haystackBuyer, $needle)) {
                    return false;
                }
            }

            return true;
        })->values();

        if ($request->wantsJson()) {
            return response()->json([
                'status' => 'success',
                'kurir_detail_id' => $kurirDetail->id_kurir_detail,
                'summary' => $summary,
                'data' => $histories,
            ]);
        }

        return view('kurir.riwayat', [
            'kurirDetail' => $kurirDetail,
            'histories' => $histories,
            'summary' => $summary,
            'filters' => [
                'status' => $statusFilter,
                'search' => $search,
                'from_date' => $fromDate ?? '',
                'to_date' => $toDate ?? '',
            ],
            'errorMessage' => null,
        ]);
    }

    /**
     * Rincian satu riwayat penugasan milik kurir yang sedang login.
     */
    public function historyDetail(Request $request, $shipmentId)
    {
        $user = $request->user();
        $kurirDetail = KurirDetail::with('user')
            ->where('users_id_users', $user->id_users)
            ->first();

        if (!$kurirDetail) {
            abort(403, 'Profil kurir tidak ditemukan untuk akun ini.');
        }

        $shipment = Shipment::with([
            'order.pembeliDetail',
            'order.user',
            'order.payment',
            'order.orderItems.product',
        ])
            ->where('id_shipment', $shipmentId)
            ->firstOrFail();

        $isAssignedToCourier = (int) $shipment->kurir_detail_id === (int) $kurirDetail->id_kurir_detail;
        $isReassignedFromCourier = $shipment->orders_id_orders
            ? $user->notifications()
                ->where('data->order_id', $shipment->orders_id_orders)
                ->where(function ($q) {
                    $q->where('data->title', 'like', '%Penugasan Dialihkan%')
                        ->orWhere('data->message', 'like', '%dialihkan%');
                })
                ->exists()
            : false;

        if (!$isAssignedToCourier && !$isReassignedFromCourier) {
            abort(404);
        }

        return view('kurir.riwayat-detail', compact('kurirDetail', 'shipment', 'isReassignedFromCourier'));
    }
}