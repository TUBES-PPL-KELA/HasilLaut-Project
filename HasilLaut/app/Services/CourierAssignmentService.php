<?php

namespace App\Services;

use App\Models\KurirDetail;
use App\Models\Order;
use App\Models\Shipment;
use App\Notifications\CourierTaskNotification;
use DomainException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class CourierAssignmentService
{
    private const ALLOWED_TABS = ['ready', 'assigned', 'completed', 'all'];

    private const ORDER_RELATIONS = [
        'user',
        'pembeliDetail',
        'payment',
        'shipment.kurirDetail.user',
        'orderItems.product',
    ];

    /**
     * Menyiapkan data antrean pesanan, counter tab, pesanan terpilih, dan daftar kurir.
     */
    public function getOperationalQueueData(string $requestedTab, ?int $selectedOrderId): array
    {
        $activeTab = in_array($requestedTab, self::ALLOWED_TABS, true) ? $requestedTab : 'ready';

        $counts = [
            'ready'     => Order::filterOperational('ready')->count(),
            'assigned'  => Order::filterOperational('assigned')->count(),
            'completed' => Order::filterOperational('completed')->count(),
            'all'       => Order::filterOperational('all')->count(),
        ];

        $orders = Order::with(self::ORDER_RELATIONS)
            ->filterOperational($activeTab)
            ->latest('id_orders')
            ->get();

        [$selectedOrder, $errorPopup] = $this->resolveSelectedOrder($orders, $selectedOrderId);

        $availableCouriers = KurirDetail::with('user')
            ->available()
            ->orderBy('id_kurir_detail')
            ->get();

        $availableCourierCount = $availableCouriers->count();
        $couriers = $this->mergeAssignedCourier($availableCouriers, $selectedOrder);

        return [
            'orders'                => $orders,
            'counts'                => $counts,
            'activeTab'             => $activeTab,
            'selectedOrder'         => $selectedOrder,
            'couriers'              => $couriers,
            'availableCourierCount' => $availableCourierCount,
            'errorPopup'            => $errorPopup,
        ];
    }

    /**
     * Menugaskan atau mengganti kurir internal pada pesanan yang sudah siap dikirim.
     */
    public function assignCourier(int $orderId, int $courierId): array
    {
        return DB::transaction(function () use ($orderId, $courierId) {
            $order = Order::with(['shipment', 'payment'])
                ->where('id_orders', $orderId)
                ->lockForUpdate()
                ->first();

            if (! $order) {
                throw new DomainException("Data pesanan #{$orderId} tidak ditemukan.", 404);
            }

            $this->validateReadyForAssignment($order);

            $courier = $this->lockAndValidateCourier($courierId, $order);
            $shipment = $order->shipment ?? new Shipment(['orders_id_orders' => $order->id_orders]);
            $previousCourierId = $shipment->kurir_detail_id;

            $shipment->orders_id_orders = $order->id_orders;
            $shipment->kurir_detail_id = $courier->id_kurir_detail;
            $shipment->status = 'assigned';
            $shipment->assigned_at = now();
            $shipment->save();

            $order->status_pesanan = 'Menunggu Kurir';
            $order->save();

            $orderNumber = $order->order_number ?: "#{$order->id_orders}";
            $courierName = optional($courier->user)->name ?? "Kurir #{$courier->id_kurir_detail}";

            $this->releasePreviousCourier($previousCourierId, $courier->id_kurir_detail, $order, $shipment, $orderNumber);
            $this->assignCourierAndNotify($courier, $order, $shipment, $previousCourierId, $orderNumber);

            return [
                'order'        => $order,
                'order_number' => $orderNumber,
                'courier_name' => $courierName,
            ];
        });
    }

    /**
     * Membatalkan penugasan kurir (sebelum paket diambil kurir) & mengembalikan ke antrean siap kirim.
     */
    public function cancelAssignment(int $orderId): Order
    {
        return DB::transaction(function () use ($orderId) {
            $order = Order::with('shipment')
                ->where('id_orders', $orderId)
                ->lockForUpdate()
                ->first();

            if (! $order || ! $order->shipment || ! $order->shipment->kurir_detail_id) {
                throw new DomainException('Tidak ada penugasan kurir aktif yang dapat dibatalkan.');
            }

            if (
                in_array($order->shipment->status, ['picked_up', 'delivered'], true)
                || in_array($order->status_pesanan, ['Sedang Dikirim', 'Selesai'], true)
            ) {
                throw new DomainException('Penugasan tidak dapat dibatalkan karena pesanan sudah diambil kurir atau sudah selesai.');
            }

            $shipment = $order->shipment;
            $courier = KurirDetail::with('user')
                ->where('id_kurir_detail', $shipment->kurir_detail_id)
                ->lockForUpdate()
                ->first();

            $shipment->kurir_detail_id = null;
            $shipment->status = 'assigned';
            $shipment->assigned_at = null;
            $shipment->save();

            $order->status_pesanan = 'Produk Disiapkan';
            $order->save();

            if ($courier) {
                $this->releaseCourierStatus($courier);
                $this->notifyCourierCancelled($courier, $order, $shipment);
            }

            return $order;
        });
    }

    /**
     * Memastikan pesanan memenuhi syarat pembayaran, pengemasan (PBI-05), dan belum diambil kurir.
     */
    protected function validateReadyForAssignment(Order $order): void
    {
        $isCod = strtoupper((string) optional($order->payment)->payment_method) === 'COD';
        $isPaid = in_array(
            strtolower((string) optional($order->payment)->status),
            ['paid', 'settlement', 'capture', 'lunas'],
            true
        );

        if (! $isCod && ! $isPaid) {
            throw new DomainException('Pesanan digital belum lunas dan tidak dapat ditugaskan ke kurir.');
        }

        if (
            in_array($order->status_pesanan, ['Menunggu Pembayaran', 'Pending', 'Dibayar'], true)
            || empty($order->status_pesanan)
        ) {
            throw new DomainException('Pesanan belum selesai dikemas (PBI-05). Selesaikan SOP pengemasan di menu Pesanan Masuk terlebih dahulu.');
        }

        $currentShipmentStatus = optional($order->shipment)->status;
        if (
            in_array($order->status_pesanan, ['Sedang Dikirim', 'Selesai'], true)
            || in_array($currentShipmentStatus, ['picked_up', 'delivered'], true)
        ) {
            throw new DomainException('Pesanan sedang dikirim atau sudah selesai sehingga penugasan kurir tidak dapat diubah.');
        }
    }

    /**
     * Mengunci baris kurir dan memeriksa status ketersediaan untuk mencegah penugasan ganda.
     */
    protected function lockAndValidateCourier(int $courierId, Order $order): KurirDetail
    {
        $courier = KurirDetail::with('user')
            ->where('id_kurir_detail', $courierId)
            ->lockForUpdate()
            ->firstOrFail();

        $currentCourierId = optional($order->shipment)->kurir_detail_id;
        $courierName = optional($courier->user)->name ?? "Kurir #{$courier->id_kurir_detail}";

        if ($courier->status === 'offline') {
            throw new DomainException("{$courierName} sedang Offline dan tidak dapat ditugaskan.");
        }

        $hasOtherActiveShipment = Shipment::where('kurir_detail_id', $courier->id_kurir_detail)
            ->whereIn('status', ['assigned', 'picked_up'])
            ->where('orders_id_orders', '!=', $order->id_orders)
            ->exists();

        $isBusyForOtherOrder = $courier->status === 'busy'
            && (int) $courier->id_kurir_detail !== (int) $currentCourierId;

        if ($isBusyForOtherOrder || $hasOtherActiveShipment) {
            throw new DomainException("{$courierName} sedang bertugas mengantar pesanan lain (Busy). Pilih kurir lain yang tersedia.");
        }

        return $courier;
    }

    /**
     * Membebaskan kurir sebelumnya dan mengirim notifikasi pengalihan tugas (PBI-18).
     */
    protected function releasePreviousCourier(
        ?int $previousCourierId,
        int $newCourierId,
        Order $order,
        Shipment $shipment,
        string $orderNumber
    ): void {
        if (! $previousCourierId || (int) $previousCourierId === $newCourierId) {
            return;
        }

        $previousCourier = KurirDetail::with('user')->find($previousCourierId);
        if (! $previousCourier) {
            return;
        }

        $this->releaseCourierStatus($previousCourier);

        if ($previousCourier->user) {
            $previousCourier->user->notify(new CourierTaskNotification(
                order: $order,
                shipment: $shipment,
                actionType: 'cancelled',
                title: "Penugasan Dialihkan ({$orderNumber})",
                message: "Penugasan pengiriman untuk pesanan {$orderNumber} dialihkan oleh Admin Hub."
            ));
        }
    }

    /**
     * Mengubah status kurir terpilih menjadi busy dan mengirim notifikasi tugas baru/pembaruan (PBI-18).
     */
    protected function assignCourierAndNotify(
        KurirDetail $courier,
        Order $order,
        Shipment $shipment,
        ?int $previousCourierId,
        string $orderNumber
    ): void {
        $courier->status = 'busy';
        $courier->save();

        if (! $courier->user) {
            return;
        }

        $isNewAssignment = (int) $previousCourierId !== (int) $courier->id_kurir_detail;

        $courier->user->notify(new CourierTaskNotification(
            order: $order,
            shipment: $shipment,
            actionType: $isNewAssignment ? 'assigned' : 'updated',
            title: $isNewAssignment
                ? "Tugas Pengiriman Baru ({$orderNumber})"
                : "Pembaruan Tugas Pengiriman ({$orderNumber})",
            message: $isNewAssignment
                ? "Anda ditugaskan mengantar pesanan {$orderNumber}. Ketuk untuk melihat detail tujuan."
                : "Penugasan untuk pesanan {$orderNumber} telah diperbarui oleh Admin Hub."
        ));
    }

    private function releaseCourierStatus(KurirDetail $courier): void
    {
        if ($courier->status !== 'offline') {
            $courier->status = 'available';
            $courier->save();
        }
    }

    private function notifyCourierCancelled(KurirDetail $courier, Order $order, Shipment $shipment): void
    {
        if (! $courier->user) {
            return;
        }

        $orderNumber = $order->order_number ?: "#{$order->id_orders}";
        $courier->user->notify(new CourierTaskNotification(
            order: $order,
            shipment: $shipment,
            actionType: 'cancelled',
            title: "Penugasan Dibatalkan ({$orderNumber})",
            message: "Admin Hub membatalkan penugasan pengiriman untuk pesanan {$orderNumber}."
        ));
    }

    private function resolveSelectedOrder(Collection $orders, ?int $selectedOrderId): array
    {
        $selectedOrder = null;
        $errorPopup = null;

        if ($selectedOrderId) {
            $selectedOrder = $orders->firstWhere('id_orders', $selectedOrderId)
                ?? Order::with(self::ORDER_RELATIONS)
                    ->filterOperational('all')
                    ->where('id_orders', $selectedOrderId)
                    ->first();

            if (! $selectedOrder) {
                $errorPopup = "Pesanan #{$selectedOrderId} tidak ditemukan atau belum berstatus Produk Disiapkan.";
            }
        }

        if (! $selectedOrder) {
            $selectedOrder = $orders->first()
                ?? Order::with(self::ORDER_RELATIONS)->filterOperational('all')->latest('id_orders')->first();
        }

        return [$selectedOrder, $errorPopup];
    }

    private function mergeAssignedCourier(Collection $couriers, ?Order $selectedOrder): Collection
    {
        $assignedCourier = optional(optional($selectedOrder)->shipment)->kurirDetail;

        if ($assignedCourier && ! $couriers->contains('id_kurir_detail', $assignedCourier->id_kurir_detail)) {
            $assignedCourier->load('user');
            return $couriers->prepend($assignedCourier);
        }

        return $couriers;
    }
}