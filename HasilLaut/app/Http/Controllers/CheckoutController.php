<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\User;
use App\Notifications\AdminOrderNotification;
use App\Services\CheckoutService;
use App\Services\MidtransService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;
use RuntimeException;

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

            Notification::send(
                User::where('role', 'admin')->get(),
                new AdminOrderNotification($order, 'new_order')
            );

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

            $snapToken = $this->midtransService->createSnapToken(
                $order,
                $user,
                $result['pembeliDetail'],
                $method,
                $result['totalAmount']
            );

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
            return redirect()
                ->route('buyer.orders.show', $order->id_orders)
                ->with('success', 'Pesanan ' . ($order->order_number ?? '') . ' berhasil dibuat!');
        }

        return redirect()->route('buyer.orders.index');
    }
}
