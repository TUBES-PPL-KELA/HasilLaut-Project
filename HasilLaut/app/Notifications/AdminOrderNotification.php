<?php

namespace App\Notifications;

use App\Models\Order;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class AdminOrderNotification extends Notification
{
    use Queueable;

    public function __construct(
        protected Order $order,
        protected string $eventType,
        protected ?string $buyerName = null,
        protected ?float $amount = null,
        protected ?string $paymentMethod = null
    ) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toDatabase(object $notifiable): array
    {
        $orderNumber = $this->order->order_number ?: '#ORD-' . $this->order->id_orders;
        $buyer = $this->buyerName
            ?? optional($this->order->pembeliDetail)->name
            ?? optional($this->order->user)->name
            ?? 'Pembeli';
        $total = $this->amount ?? (float) ($this->order->total_amount ?? optional($this->order->payment)->amount ?? 0);
        $method = strtoupper($this->paymentMethod ?? optional($this->order->payment)->payment_method ?? 'COD');
        $formattedTotal = 'Rp ' . number_format($total, 0, ',', '.');

        [$title, $message] = match ($this->eventType) {
            'paid' => [
                "Pembayaran Masuk ({$orderNumber})",
                "Pembayaran {$method} sebesar {$formattedTotal} dari {$buyer} untuk pesanan {$orderNumber} telah diterima.",
            ],
            'cancelled' => [
                "Pesanan Dibatalkan ({$orderNumber})",
                "Pesanan {$orderNumber} atas nama {$buyer} ({$formattedTotal}) telah dibatalkan.",
            ],
            default => [
                "Pesanan Baru Masuk ({$orderNumber})",
                "Pesanan baru {$orderNumber} dari {$buyer} sebesar {$formattedTotal} ({$method}) telah dibuat.",
            ],
        };

        return [
            'event_type' => $this->eventType,
            'order_id' => $this->order->id_orders,
            'order_number' => $orderNumber,
            'buyer_name' => $buyer,
            'amount' => $total,
            'payment_method' => $method,
            'title' => $title,
            'message' => $message,
            'detail_url' => route('admin.orders.index', ['selected' => $this->order->id_orders]),
        ];
    }
}