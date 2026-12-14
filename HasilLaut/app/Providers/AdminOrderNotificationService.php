<?php

namespace App\Services;

use App\Models\Order;
use App\Models\User;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Schema;

class AdminOrderNotificationService
{
    public function notifyNewOrder(Order $order): void
    {
        $orderNumber = $order->order_number ?: "#{$order->id_orders}";
        $buyerName = $this->resolveBuyerName($order);
        $totalFormatted = 'Rp ' . number_format((float) ($order->total_amount ?? 0), 0, ',', '.');

        $this->sendToAdmins(
            eventType: 'new_order',
            title: "Pesanan Baru Masuk ({$orderNumber})",
            message: "Pesanan {$orderNumber} dari {$buyerName} senilai {$totalFormatted} telah masuk ke Hub.",
            order: $order
        );
    }

    /**
     * Kirim notifikasi ke seluruh user admin saat pembayaran / transaksi baru diterima.
     */
    public function notifyPaymentReceived(Order $order): void
    {
        $order->loadMissing(['payment', 'pembeliDetail', 'user']);

        $orderNumber = $order->order_number ?: "#{$order->id_orders}";
        $buyerName = $this->resolveBuyerName($order);
        $amount = $order->payment?->amount ?? $order->total_amount ?? 0;
        $method = $order->payment?->payment_method ?? 'Non-COD';
        $amountFormatted = 'Rp ' . number_format((float) $amount, 0, ',', '.');

        $this->sendToAdmins(
            eventType: 'payment_received',
            title: "Pembayaran Diterima ({$orderNumber})",
            message: "Pembayaran {$amountFormatted} ({$method}) untuk pesanan {$orderNumber} dari {$buyerName} telah tercatat.",
            order: $order
        );
    }

    /**
     * Kirim notifikasi ke seluruh user admin saat pesanan dibatalkan.
     */
    public function notifyOrderCancelled(Order $order, ?string $reason = null): void
    {
        $orderNumber = $order->order_number ?: "#{$order->id_orders}";
        $detailReason = $reason ? " Alasan: {$reason}" : '';

        $this->sendToAdmins(
            eventType: 'order_cancelled',
            title: "Pesanan Dibatalkan ({$orderNumber})",
            message: "Pesanan {$orderNumber} telah dibatalkan.{$detailReason}",
            order: $order
        );
    }

    /**
     * Ambil daftar penerima ber-role admin.
     *
     * @return Collection<int, User>
     */
    protected function getAdminRecipients(): Collection
    {
        $query = User::query();

        if (Schema::hasColumn('users', 'role')) {
            $query->where('role', 'admin');
        }

        return $query->get();
    }

    protected function sendToAdmins(string $eventType, string $title, string $message, Order $order): void
    {
        $admins = $this->getAdminRecipients();

        if ($admins->isEmpty()) {
            return;
        }

        $orderId = $order->getKey();
        $url = url("/admin/pesanan-masuk?selected={$orderId}");
        $orderNumber = $order->order_number ?: "#{$orderId}";

        $payload = [
            'event' => $eventType,
            'title' => $title,
            'message' => $message,
            'order_id' => $orderId,
            'order_number' => $orderNumber,
            'url' => $url,
        ];

        $notification = new class($payload) extends Notification {
            /**
             * @param array<string, mixed> $payload
             */
            public function __construct(private readonly array $payload) {}

            /**
             * @return array<int, string>
             */
            public function via(object $notifiable): array
            {
                return ['database'];
            }

            /**
             * @return array<string, mixed>
             */
            public function toArray(object $notifiable): array
            {
                return $this->payload;
            }
        };

        foreach ($admins as $admin) {
            if (method_exists($admin, 'notify')) {
                $admin->notify($notification);
            }
        }
    }

    protected function resolveBuyerName(Order $order): string
    {
        $order->loadMissing(['pembeliDetail', 'user']);

        return $order->pembeliDetail?->name
            ?? $order->user?->name
            ?? 'Pembeli';
    }
}