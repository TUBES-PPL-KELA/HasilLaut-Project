<?php

namespace App\Services;

use App\Models\FlashSaleItem;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Midtrans\Config;
use Midtrans\Snap;

class MidtransService
{
    /**
     * Mengonfigurasi kredensial Midtrans dan menghasilkan Snap Token.
     */
    public function createSnapToken(Order $order, User $user, object $pembeliDetail, string $method, float $totalAmount): string
    {
        Config::$serverKey    = config('midtrans.server_key');
        Config::$isProduction = config('midtrans.is_production', false);
        Config::$isSanitized  = config('midtrans.is_sanitized', true);
        Config::$is3ds        = config('midtrans.is_3ds', true);

        if (!config('midtrans.is_production')) {
            Config::$curlOptions = [
                CURLOPT_SSL_VERIFYPEER => false,
                CURLOPT_SSL_VERIFYHOST => 0,
                CURLOPT_HTTPHEADER     => ['Accept: application/json'],
            ];
        }

        $params = [
            'transaction_details' => [
                'order_id'     => $order->order_number,
                'gross_amount' => (int) round($totalAmount),
            ],
            'item_details' => [
                [
                    'id'       => 'PROD-TOTAL',
                    'price'    => (int) round($totalAmount),
                    'quantity' => 1,
                    'name'     => 'Total Belanja HasilLaut (' . $order->order_number . ')',
                ],
            ],
            'customer_details' => [
                'first_name' => $pembeliDetail->name ?? ($user->name ?? 'Pelanggan HasilLaut'),
                'email'      => $user->email ?? 'pembeli@hasillaut.test',
                'phone'      => $pembeliDetail->phone_number ?? '08123456789',
            ],
            'enabled_payments' => match ($method) {
                'qris'  => ['other_qris', 'gopay'],
                'va'    => ['bca_va', 'echannel', 'bri_va'],
                default => ['other_qris', 'bca_va'],
            },
        ];

        try {
            Log::info('SEBELUM snap');
            $snapToken = Snap::getSnapToken($params);
            Log::info('SESUDAH snap', ['token' => $snapToken]);

            return $snapToken;
        } catch (\Exception $snapEx) {
            if (app()->environment('testing')) {
                return 'DUSK-TEST-SNAP-' . Str::random(16);
            }
            throw $snapEx;
        }
    }

    /**
     * Memverifikasi tanda tangan SHA-512 pada notifikasi webhook Midtrans.
     */
    public function isSignatureValid(string $orderId, string $statusCode, string $grossAmount, string $reqSignature): bool
    {
        $candidateKeys = array_values(array_unique(array_filter([
            config('midtrans.signature_secret_key'),
            config('midtrans.server_key'),
        ])));

        foreach ($candidateKeys as $key) {
            $expectedSignature = hash('sha512', $orderId . $statusCode . $grossAmount . $key);
            if (hash_equals($expectedSignature, $reqSignature)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Memproses pembaruan status pembayaran, status pesanan, dan pengurangan stok dari webhook.
     */
    public function processWebhookNotification(object $notification): array
    {
        $orderId           = (string) $notification->order_id;
        $transactionStatus = $notification->transaction_status ?? '';
        $fraudStatus       = $notification->fraud_status ?? '';

        DB::beginTransaction();
        try {
            $cleanOrderId = preg_replace('/-\d+$/', '', $orderId);
            $order = Order::where('order_number', $orderId)
                ->orWhere('order_number', $cleanOrderId)
                ->first();

            if (!$order) {
                DB::rollBack();
                Log::warning('Midtrans webhook order not found', ['order_id' => $orderId]);
                return ['code' => 404, 'message' => 'Order not found'];
            }

            $payment = Payment::where('orders_id_orders', $order->id_orders)->first();
            if (!$payment) {
                DB::rollBack();
                Log::warning('Midtrans webhook payment not found', ['order_id' => $orderId]);
                return ['code' => 404, 'message' => 'Payment not found'];
            }

            $this->applyTransactionStatus($order, $payment, $notification, $transactionStatus, $fraudStatus);
            $payment->save();

            DB::commit();
            Log::info('Midtrans webhook processed successfully', [
                'order_id'       => $orderId,
                'payment_status' => $payment->status,
            ]);

            return ['code' => 200, 'message' => 'Webhook successfully processed'];
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Midtrans webhook processing error', [
                'order_id' => $orderId,
                'error'    => $e->getMessage(),
            ]);
            return ['code' => 500, 'message' => 'Error processing webhook: ' . $e->getMessage()];
        }
    }

    /**
     * Menentukan perubahan status Payment, Order, dan pemotongan stok berdasarkan status Midtrans.
     */
    protected function applyTransactionStatus(
        Order $order,
        Payment $payment,
        object $notification,
        string $transactionStatus,
        string $fraudStatus
    ): void {
        if ($transactionStatus === 'capture' || $transactionStatus === 'settlement') {
            if ($transactionStatus === 'capture' && $fraudStatus === 'challenge') {
                $payment->status = 'pending';
                return;
            }

            if ($payment->status !== 'paid') {
                $payment->status = 'paid';
                $payment->payment_gateway_inv_id = $notification->transaction_id ?? (string) $notification->order_id;
                $order->syncStatus('Dibayar', 'lunas');
                $this->deductOrderStock($order);
            }
        } elseif ($transactionStatus === 'expire') {
            $payment->status = 'expired';
            $order->syncStatus('Dibatalkan', 'dibatalkan');
        } elseif ($transactionStatus === 'cancel' || $transactionStatus === 'deny') {
            $payment->status = 'failed';
            $order->syncStatus('Dibatalkan', 'dibatalkan');
        } elseif ($transactionStatus === 'pending') {
            $payment->status = 'pending';
        }
    }

    /**
     * Mengurangi kuota Flash Sale atau stok FIFO saat pembayaran lunas.
     */
    protected function deductOrderStock(Order $order): void
    {
        $orderItems = OrderItem::where('orders_id_orders', $order->id_orders)->get();

        foreach ($orderItems as $item) {
            if ($item->flash_sale_item_id) {
                $flashSaleItem = FlashSaleItem::find($item->flash_sale_item_id);
                if ($flashSaleItem) {
                    $deduct = min($flashSaleItem->stock, $item->quantity);
                    $flashSaleItem->decrement('stock', $deduct);
                }
                continue;
            }

            StockService::deductFifo($item->product_id_product, $item->quantity);
        }
    }
}