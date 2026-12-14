<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Services\CheckoutService;
use App\Services\MidtransService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Midtrans\Config;
use Midtrans\Snap;
use App\Services\StockService;

class CheckoutController extends Controller
{
    public function __construct(
        protected CheckoutService $checkoutService,
        protected MidtransService $midtransService
    ) {}

    public function index()
    {
        $summary = $this->checkoutService->getCheckoutSummary(Auth::id());

        return view('pembeli.checkout.index', $summary);
    }

    public function store(Request $request)
    {
        $user = Auth::user();
        $method = $request->input('payment_method', 'qris');

        DB::beginTransaction();
        try {
            $result = $this->checkoutService->createOrderFromCart($user, $method);
            $order = $result['order'];
            $cart = $result['cart'];

            if ($method === 'cod') {
                $this->checkoutService->clearCart($cart);
                DB::commit();

                return response()->json([
                    'status'       => 'success',
                    'cod'          => true,
                    'order_number' => $order->order_number,
                    'order_id'     => $order->id_orders,
                    'redirect'     => route('buyer.orders.show', $order->id_orders),
                ]);
            }

            Config::$serverKey = config('midtrans.server_key');
            Config::$isProduction = config('midtrans.is_production', false);
            Config::$isSanitized = config('midtrans.is_sanitized', true);
            Config::$is3ds = config('midtrans.is_3ds', true);

            $params = [
                'transaction_details' => [
                    // === [PERBAIKAN #2 - BARIS 127]: Hapus . '-' . time() agar order_id cocok saat webhook masuk ===
                    'order_id'     => $order->order_number,
                    'gross_amount' => (int) round($totalAmount),
                ],
                'item_details' => [
                    [
                        'id'       => 'PROD-TOTAL',
                        'price'    => (int) round($totalAmount),
                        'quantity' => 1,
                        'name'     => 'Total Belanja HasilLaut (' . $order->order_number . ')',
                    ]
                ],
                'customer_details' => [
                    'first_name' => $pembeliDetail->name ?? ($user->name ?? 'Pelanggan HasilLaut'),
                    'email'      => $user->email ?? 'pembeli@hasillaut.test',
                    'phone'      => $pembeliDetail->phone_number ?? '08123456789',
                ]
            ];

            $params['enabled_payments'] = match ($method) {
                'qris'  => ['other_qris', 'gopay'],
                'va'    => ['bca_va', 'echannel', 'bri_va'],
                default => ['other_qris', 'bca_va'],
            };

            if (!config('midtrans.is_production')) {
                Config::$curlOptions = [
                    CURLOPT_SSL_VERIFYPEER => false,
                    CURLOPT_SSL_VERIFYHOST => 0,
                    CURLOPT_HTTPHEADER     => ['Accept: application/json'],
                ];
            }

            try {
                \Log::info('SEBELUM snap');
                $snapToken = Snap::getSnapToken($params);
                \Log::info('SESUDAH snap', ['token' => $snapToken]);
            } catch (\Exception $snapEx) {
                // === [PERBAIKAN #3 - BARIS 164]: Hanya pakai dummy token di 'testing', jangan di 'local' ===
                if (app()->environment('testing')) {
                    $snapToken = 'DUSK-TEST-SNAP-' . Str::random(16);
                } else {
                    throw $snapEx;
                }
            }

            $cart->cartItems()->delete();
            $cart->delete();

            DB::commit();

            return response()->json([
                'status'       => 'success',
                'snap_token'   => $snapToken,
                'order_number' => $order->order_number,
                'order_id'     => $order->id_orders,
                'redirect'     => route('buyer.orders.show', $order->id_orders),
            ]);
        } catch (RuntimeException $e) {
            DB::rollBack();
            return response()->json(['error' => $e->getMessage()], 422);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['error' => 'Terjadi kesalahan sistem: ' . $e->getMessage()], 500);
        }
    }

    public function webhook(Request $request)
    {
        $payload = $request->getContent();
        $notification = json_decode($payload);

        if (
            !$notification ||
            empty($notification->order_id) ||
            empty($notification->status_code) ||
            !isset($notification->gross_amount) ||
            empty($notification->signature_key)
        ) {
            Log::warning('Midtrans webhook invalid payload', ['payload' => $payload]);
            return response()->json(['message' => 'Invalid payload'], 400);
        }

        $orderId = (string) $notification->order_id;
        $statusCode = (string) $notification->status_code;
        $grossAmount = (string) $notification->gross_amount;
        $reqSignature = (string) $notification->signature_key;

        if (!$this->midtransService->isSignatureValid($orderId, $statusCode, $grossAmount, $reqSignature)) {
            Log::warning('Midtrans webhook invalid signature', [
                'order_id'               => $orderId,
                'status_code'            => $statusCode,
                'gross_amount'           => $grossAmount,
                'using_separate_sig_key' => config('midtrans.signature_secret_key') !== config('midtrans.server_key'),
            ]);
            return response()->json(['message' => 'Invalid signature'], 403);
        }

        Log::info('Midtrans webhook received', [
            'order_id'           => $orderId,
            'transaction_status' => $transactionStatus,
            'fraud_status'       => $fraudStatus,
        ]);

        DB::beginTransaction();
        try {
            $cleanOrderId = preg_replace('/-\d+$/', '', $orderId);
            $order = Order::where('order_number', $orderId)
                ->orWhere('order_number', $cleanOrderId)
                ->first();

            if (!$order) {
                DB::rollBack();
                \Log::warning('Midtrans webhook order not found', ['order_id' => $orderId]);
                return response()->json(['message' => 'Order not found'], 404);
            }

            $payment = Payment::where('orders_id_orders', $order->id_orders)->first();
            if (!$payment) {
                DB::rollBack();
                \Log::warning('Midtrans webhook payment not found', ['order_id' => $orderId]);
                return response()->json(['message' => 'Payment not found'], 404);
            }

            if ($transactionStatus == 'capture' || $transactionStatus == 'settlement') {
                if ($transactionStatus == 'capture' && $fraudStatus == 'challenge') {
                    $payment->status = 'pending';
                } else {
                    if ($payment->status !== 'paid') {
                        $payment->status = 'paid';
                        $payment->payment_gateway_inv_id = $notification->transaction_id ?? $orderId;

                        $orderUpdates = [];
                        if (Schema::hasColumn('orders', 'status_pesanan')) {
                            $orderUpdates['status_pesanan'] = 'Lunas';
                        }
                        if (Schema::hasColumn('orders', 'status')) {
                            $orderUpdates['status'] = 'lunas';
                        }
                        if (!empty($orderUpdates)) {
                            DB::table('orders')
                                ->where('id_orders', $order->id_orders)
                                ->update($orderUpdates);
                        }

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
            } else if ($transactionStatus == 'expire') {
                $payment->status = 'expired';

                $orderUpdates = [];
                if (Schema::hasColumn('orders', 'status_pesanan')) {
                    $orderUpdates['status_pesanan'] = 'Dibatalkan';
                }
                if (Schema::hasColumn('orders', 'status')) {
                    $orderUpdates['status'] = 'dibatalkan';
                }
                if (!empty($orderUpdates)) {
                    DB::table('orders')
                        ->where('id_orders', $order->id_orders)
                        ->update($orderUpdates);
                }
            } else if ($transactionStatus == 'cancel' || $transactionStatus == 'deny') {
                $payment->status = 'failed';

                $orderUpdates = [];
                if (Schema::hasColumn('orders', 'status_pesanan')) {
                    $orderUpdates['status_pesanan'] = 'Dibatalkan';
                }
                if (Schema::hasColumn('orders', 'status')) {
                    $orderUpdates['status'] = 'dibatalkan';
                }
                if (!empty($orderUpdates)) {
                    DB::table('orders')
                        ->where('id_orders', $order->id_orders)
                        ->update($orderUpdates);
                }
            } else if ($transactionStatus == 'pending') {
                $payment->status = 'pending';
            }

            $payment->save();

            DB::commit();
            \Log::info('Midtrans webhook processed successfully', [
                'order_id'       => $orderId,
                'payment_status' => $payment->status,
            ]);
            return response()->json(['message' => 'Webhook successfully processed']);

        } catch (\Exception $e) {
            DB::rollBack();
            \Log::error('Midtrans webhook processing error', [
                'order_id' => $orderId,
                'error'    => $e->getMessage(),
            ]);
            return response()->json(['message' => 'Error processing webhook: ' . $e->getMessage()], 500);
        }
    }

    public function status(Request $request)
    {
        $userId = Auth::id();
        $orderId = $request->query('order_id') ?? $request->query('id');

        $order = $orderId
            ? Order::where('users_id_users', $userId)->where('id_orders', $orderId)->first()
            : Order::where('users_id_users', $userId)->latest('id_orders')->first();

        if ($order) {
            return redirect()->route('buyer.orders.show', $order->id_orders);
        }

        return redirect()->route('pembeli.katalog')
            ->with('success', 'Pesanan ' . ($order->order_number ?? '') . ' berhasil dibuat!');
    }
}