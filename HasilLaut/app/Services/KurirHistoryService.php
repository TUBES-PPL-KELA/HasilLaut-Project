<?php

namespace App\Services;

use App\Models\KurirDetail;
use App\Models\Order;
use App\Models\Shipment;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Collection;

class KurirHistoryService
{
    private const ORDER_RELATIONS = [
        'order.pembeliDetail',
        'order.user',
        'order.payment',
    ];

    /**
     * @return array{histories: Collection, summary: array{completed: int, reassigned: int}}
     */
    public function getHistory(User $user, KurirDetail $kurirDetail, array $filters): array
    {
        $shipmentRows = $this->getShipmentRows($kurirDetail);
        $reassignedRows = $this->getReassignedRows($user);
        $summary = [
            'completed' => $shipmentRows->whereIn('status', ['delivered', 'completed'])->count(),
            'reassigned' => $reassignedRows->count(),
        ];
        $rows = $shipmentRows->concat($reassignedRows)->sortByDesc('sort_timestamp');

        return [
            'histories' => $this->filterHistories($rows, $filters),
            'summary' => $summary,
        ];
    }

    /**
     * @return array{shipment: Shipment, isReassignedFromCourier: bool}|null
     */
    public function findDetail(User $user, KurirDetail $kurirDetail, int|string $shipmentId): ?array
    {
        $shipment = Shipment::with([...self::ORDER_RELATIONS, 'order.orderItems.product'])
            ->where('id_shipment', $shipmentId)
            ->firstOrFail();

        $isAssignedToCourier = (int) $shipment->kurir_detail_id === (int) $kurirDetail->id_kurir_detail;
        $isReassignedFromCourier = $this->wasReassignedFromCourier($user, $shipment);

        if (! $isAssignedToCourier && ! $isReassignedFromCourier) {
            return null;
        }

        return compact('shipment', 'isReassignedFromCourier');
    }

    public function orderDetails(?Order $order): array
    {
        return [
            'buyer_name' => $order?->pembeliDetail?->name ?? $order?->user?->name ?? 'Pembeli',
            'buyer_address' => $order?->pembeliDetail?->address ?? '-',
            'total_amount' => (float) ($order?->total_amount ?? 0),
            'payment_method' => $order?->payment?->payment_method ?? 'COD',
        ];
    }

    private function getShipmentRows(KurirDetail $kurirDetail): Collection
    {
        return $kurirDetail->shipments()
            ->with(self::ORDER_RELATIONS)
            ->latest('id_shipment')
            ->get()
            ->map($this->mapHistoryRow(...));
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
