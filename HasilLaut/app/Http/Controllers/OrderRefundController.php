<?php

namespace App\Http\Controllers;

use App\Models\Order;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class OrderRefundController extends Controller
{
    public function requestRefund(Request $request, $id_orders)
    {
        $request->validate([
            'refund_reason' => ['nullable', 'string', 'max:500'],
        ]);

        $user = $request->user();
        $userKey = $user->id_users;

        $order = Order::with(['payment'])
            ->where('id_orders', $id_orders)
            ->where('users_id_users', $userKey)
            ->firstOrFail();

        $payment = $order->payment;
        $paymentStatus = strtoupper((string) ($payment->status ?? $order->status_pesanan ?? ''));
        $method = strtoupper((string) (
            $payment->payment_method
            ?? $payment->method
            ?? $order->payment_method
            ?? ''
        ));

        if (str_contains($method, 'COD')) {
            return back()->with('error', 'Pesanan COD tidak menggunakan alur refund pembayaran.');
        }

        if (!in_array($paymentStatus, ['PAID', 'SETTLEMENT'], true)) {
            return back()->with('error', 'Refund hanya dapat diajukan untuk pesanan non-COD yang berstatus Lunas.');
        }

        DB::transaction(function () use ($order, $payment, $request) {
            if ($payment) {
                $payment->status = 'refund_requested';
                if (!empty($request->refund_reason) && $payment->isFillable('notes')) {
                    $payment->notes = $request->refund_reason;
                }
                $payment->save();
            }

            if ($order->isFillable('status_pesanan')) {
                $order->status_pesanan = 'refund_requested';
                $order->save();
            }
        });

        return back()->with('success', 'Pengajuan refund untuk pesanan #' . $order->order_number . ' berhasil dikirim.');
    }
}