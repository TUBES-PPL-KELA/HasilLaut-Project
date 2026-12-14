<?php

namespace App\Http\Controllers;

use App\Models\KurirDetail;
use App\Models\Order;
use App\Models\Shipment;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Collection;

class KurirTaskController extends Controller
{
    private const MISSING_COURIER_MESSAGE = 'Profil kurir tidak ditemukan untuk akun ini.';

    private const SHIPMENT_RELATIONS = [
        'order.pembeliDetail',
        'order.user',
        'order.payment',
        'order.orderItems.product',
    ];

    /**
     * Daftar tugas pengiriman khusus kurir yang sedang login.
     */
    public function tasks(Request $request): JsonResponse
    {
        $kurirDetail = $request->user()->kurirDetail()->first();

        if (! $kurirDetail) {
            return $this->missingCourierResponse();
        }

        $status = $request->query('status');
        $query = $this->courierShipments($kurirDetail);

        if (in_array($status, ['assigned', 'picked_up', 'delivered'], true)) {
            $query->where('status', $status);
        }

        $tasks = $query->get()->map($this->mapTask(...));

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
    public function notifications(Request $request): JsonResponse
    {
        $user = $request->user();
        $notifications = $user->notifications()->get()->map($this->mapNotification(...));

        return response()->json([
            'status' => 'success',
            'unread_count' => $user->unreadNotifications()->count(),
            'data' => $notifications,
        ]);
    }

    /**
     * Menandai notifikasi kurir sudah dibaca.
     */
    public function markAsRead(Request $request, string $id): JsonResponse
    {
        $notification = $request->user()->notifications()->where('id', $id)->first();

        if (! $notification) {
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
    public function history(Request $request): JsonResponse|View
    {
        $user = $request->user();
        $kurirDetail = $user->kurirDetail()->with('user')->first();
        $filters = $this->historyFilters($request);

        if (! $kurirDetail) {
            return $this->emptyHistoryResponse($request, $filters);
        }

        $shipmentRows = $this->getShipmentRows($kurirDetail);
        $reassignedRows = $this->getReassignedRows($user);
        $summary = [
            'completed' => $shipmentRows->whereIn('status', ['delivered', 'completed'])->count(),
            'reassigned' => $reassignedRows->count(),
        ];
        $rows = $shipmentRows->concat($reassignedRows)->sortByDesc('sort_timestamp');
        $histories = $this->filterHistories($rows, $filters);

        if ($request->wantsJson()) {
            return response()->json([
                'status' => 'success',
                'kurir_detail_id' => $kurirDetail->id_kurir_detail,
                'summary' => $summary,
                'data' => $histories,
            ]);
        }

        return view('kurir.riwayat', compact('kurirDetail', 'histories', 'summary', 'filters') + [
            'errorMessage' => null,
        ]);
    }

    /**
     * Rincian satu riwayat penugasan milik kurir yang sedang login.
     */
    public function historyDetail(Request $request, $shipmentId): View
    {
        $user = $request->user();
        $kurirDetail = $user->kurirDetail()->with('user')->first();

        if (! $kurirDetail) {
            abort(403, self::MISSING_COURIER_MESSAGE);
        }

        $shipment = Shipment::with(self::SHIPMENT_RELATIONS)
            ->where('id_shipment', $shipmentId)
            ->firstOrFail();

        $isAssignedToCourier = (int) $shipment->kurir_detail_id === (int) $kurirDetail->id_kurir_detail;
        $isReassignedFromCourier = $this->wasReassignedFromCourier($user, $shipment);

        if (! $isAssignedToCourier && ! $isReassignedFromCourier) {
            abort(404);
        }

        return view('kurir.riwayat-detail', compact('kurirDetail', 'shipment', 'isReassignedFromCourier'));
    }

    private function missingCourierResponse(): JsonResponse
    {
        return response()->json([
            'status' => 'error',
            'message' => self::MISSING_COURIER_MESSAGE,
            'data' => [],
        ], 403);
    }

    private function courierShipments(KurirDetail $kurirDetail): HasMany
    {
        return $kurirDetail->shipments()
            ->with(self::SHIPMENT_RELATIONS)
            ->latest('id_shipment');
    }

    private function mapTask(Shipment $shipment): array
    {
        $order = $shipment->order;
        $orderId = $order?->id_orders;

        return [
            'shipment_id' => $shipment->id_shipment,
            'order_id' => $orderId,
            'order_number' => $order?->order_number ?: '#ORD-'.$orderId,
            'status' => $shipment->status,
            'assigned_at' => $shipment->assigned_at?->toDateTimeString(),
            'picked_up_at' => $shipment->picked_up_at?->toDateTimeString(),
            'delivered_at' => $shipment->delivered_at?->toDateTimeString(),
            ...$this->orderDetails($order),
            'detail_url' => $orderId ? url("/kurir/tugas-pengiriman/{$orderId}") : null,
        ];
    }

    private function mapNotification(DatabaseNotification $notification): array
    {
        $data = $notification->data;

        return [
            'id' => $notification->id,
            'action_type' => $data['action_type'] ?? null,
            'order_id' => $data['order_id'] ?? null,
            'order_number' => $data['order_number'] ?? null,
            'shipment_status' => $data['shipment_status'] ?? null,
            'title' => $data['title'] ?? 'Notifikasi Tugas',
            'message' => $data['message'] ?? '',
            'detail_url' => $data['detail_url'] ?? null,
            'is_read' => $notification->read_at !== null,
            'created_at' => $notification->created_at?->toDateTimeString(),
        ];
    }

    private function historyFilters(Request $request): array
    {
        return [
            'status' => $request->query('status', 'all'),
            'search' => trim((string) $request->query('search', '')),
            'from_date' => $request->query('from_date', ''),
            'to_date' => $request->query('to_date', ''),
        ];
    }

    private function emptyHistoryResponse(Request $request, array $filters): JsonResponse|View
    {
        if ($request->wantsJson()) {
            return $this->missingCourierResponse();
        }

        return view('kurir.riwayat', [
            'kurirDetail' => null,
            'histories' => collect(),
            'summary' => ['completed' => 0, 'reassigned' => 0],
            'filters' => $filters,
            'errorMessage' => self::MISSING_COURIER_MESSAGE,
        ]);
    }

    private function getShipmentRows(KurirDetail $kurirDetail): Collection
    {
        return $this->courierShipments($kurirDetail)->get()->map($this->mapHistoryRow(...));
    }

    private function mapHistoryRow(Shipment $shipment): array
    {
        $order = $shipment->order;
        $orderId = $order?->id_orders;
        $eventTimestamp = $shipment->delivered_at ?? $shipment->picked_up_at
            ?? $shipment->assigned_at ?? $shipment->created_at;

        return [
            'shipment_id' => $shipment->id_shipment,
            'order_id' => $orderId,
            'order_number' => $order?->order_number ?: '#ORD-'.$orderId,
            'status' => $shipment->status,
            ...$this->historyRowDetails($shipment, $order, $shipment->delivered_at, $eventTimestamp),
            'detail_url' => url("/kurir/riwayat-tugas/{$shipment->id_shipment}"),
        ];
    }

    private function getReassignedRows(User $user): Collection
    {
        $notifications = $this->reassignmentNotifications($user)->get();
        $orderIds = $notifications->pluck('data.order_id')->filter()->unique()->values();
        $orders = $orderIds->isEmpty()
            ? collect()
            : Order::with(['pembeliDetail', 'user', 'payment', 'shipment'])
                ->whereIn('id_orders', $orderIds)
                ->get()
                ->keyBy('id_orders');

        return $notifications->map(fn (DatabaseNotification $notification) => $this->mapReassignedRow(
            $notification,
            $orders
        ));
    }

    private function mapReassignedRow(DatabaseNotification $notification, Collection $orders): array
    {
        $data = $notification->data;
        $orderId = $data['order_id'] ?? null;
        $order = $orderId ? $orders->get((int) $orderId) : null;
        $shipment = $order?->shipment;
        $shipmentId = $shipment?->id_shipment ?? ($data['shipment_id'] ?? null);
        $notifiedAt = $notification->created_at;

        return [
            'shipment_id' => $shipmentId,
            'order_id' => $orderId,
            'order_number' => $data['order_number'] ?? $order?->order_number ?? ($orderId ? '#ORD-'.$orderId : '-'),
            'status' => 'reassigned',
            ...$this->historyRowDetails($shipment, $order, $notifiedAt, $notifiedAt),
            'detail_url' => $shipmentId ? url("/kurir/riwayat-tugas/{$shipmentId}") : null,
        ];
    }

    private function historyRowDetails(
        ?Shipment $shipment,
        ?Order $order,
        ?CarbonInterface $deliveredAt,
        ?CarbonInterface $eventTimestamp
    ): array {
        return [
            'assigned_at' => $shipment?->assigned_at?->format('d M Y H:i'),
            'picked_up_at' => $shipment?->picked_up_at?->format('d M Y H:i'),
            'delivered_at' => $deliveredAt?->format('d M Y H:i'),
            'event_date' => $eventTimestamp?->format('Y-m-d'),
            'sort_timestamp' => $eventTimestamp?->getTimestamp() ?? 0,
            'image' => $shipment?->image,
            ...$this->orderDetails($order),
            'payment_status' => $order?->payment?->status ?? '-',
        ];
    }

    private function orderDetails(?Order $order): array
    {
        return [
            'buyer_name' => $order?->pembeliDetail?->name ?? $order?->user?->name ?? 'Pembeli',
            'buyer_address' => $order?->pembeliDetail?->address ?? '-',
            'total_amount' => (float) ($order?->total_amount ?? 0),
            'payment_method' => $order?->payment?->payment_method ?? 'COD',
        ];
    }

    private function filterHistories(Collection $rows, array $filters): Collection
    {
        ['status' => $status, 'search' => $search, 'from_date' => $fromDate, 'to_date' => $toDate] = $filters;
        $needle = mb_strtolower($search);

        return $rows->filter(function (array $row) use ($status, $fromDate, $toDate, $needle) {
            if ($status && $status !== 'all' && $row['status'] !== $status) {
                return false;
            }

            $eventDate = $row['event_date'];

            if ($eventDate && (($fromDate && $eventDate < $fromDate) || ($toDate && $eventDate > $toDate))) {
                return false;
            }

            return $needle === ''
                || str_contains(mb_strtolower((string) $row['order_number']), $needle)
                || str_contains(mb_strtolower((string) $row['buyer_name']), $needle);
        })->values();
    }

    private function reassignmentNotifications(User $user): MorphMany
    {
        return $user->notifications()->where(function ($query) {
            $query->where('data->title', 'like', '%Penugasan Dialihkan%')
                ->orWhere('data->message', 'like', '%dialihkan%');
        });
    }

    private function wasReassignedFromCourier(User $user, Shipment $shipment): bool
    {
        return $shipment->orders_id_orders
            && $this->reassignmentNotifications($user)
                ->where('data->order_id', $shipment->orders_id_orders)
                ->exists();
    }
}
