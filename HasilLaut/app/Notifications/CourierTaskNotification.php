<?php

namespace App\Notifications;

use App\Models\Order;
use App\Models\Shipment;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class CourierTaskNotification extends Notification
{
    use Queueable;

    public function __construct(
        protected Order $order,
        protected ?Shipment $shipment,
        protected string $actionType, // 'assigned' | 'updated' | 'cancelled'
        protected string $title,
        protected string $message
    ) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toDatabase(object $notifiable): array
    {
        $orderNumber = $this->order->order_number ?: '#ORD-' . $this->order->id_orders;

        return [
            'action_type' => $this->actionType,
            'order_id' => $this->order->id_orders,
            'order_number' => $orderNumber,
            'shipment_id' => optional($this->shipment)->id_shipment,
            'shipment_status' => optional($this->shipment)->status ?? 'cancelled',
            'title' => $this->title,
            'message' => $this->message,
            'detail_url' => url("/kurir/tugas-pengiriman/{$this->order->id_orders}"),
        ];
    }
}