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
                if (app()->environment('testing')) {
                    $snapToken = 'DUSK-TEST-SNAP-' . Str::random(16);
                } else {
                    throw $snapEx;
                }
            }

            $cart->cartItems()->delete();
            $cart->delete();

            $this->checkoutService->clearCart($cart);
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
            'transaction_status' => $notification->transaction_status ?? '',
            'fraud_status'       => $notification->fraud_status ?? '',
        ]);

        $response = $this->midtransService->processWebhookNotification($notification);

        return response()->json(['message' => $response['message']], $response['code']);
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

        return redirect()->route('buyer.orders.index');
    }
}