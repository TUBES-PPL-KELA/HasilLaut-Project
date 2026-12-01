<?php

namespace App\Http\Controllers;

use App\Models\KurirDetail;
use App\Models\Order;
use App\Models\Shipment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class OrderController extends Controller
{
    /**
     * Menampilkan halaman Manajemen Pesanan Masuk & Operasional Hub.
     */
    public function index(Request $request)
    {
        $activeTab = $request->query('tab', 'all');
        $allowedTabs = ['all', 'preparing', 'shipping', 'completed'];
        if (!in_array($activeTab, $allowedTabs, true)) {
            $activeTab = 'all';
        }

        $ordersQuery = Order::with([
            'user',
            'pembeliDetail',
            'payment',
            'shipment.kurirDetail.user', // <-- tambah relasi kurir agar nama kurir bisa tampil
            'orderItems.product',
        ])
        ->whereHas('payment', function ($q) {
            // Hanya tampilkan pesanan digital yang sudah Lunas, ATAU metode COD
            $q->whereIn('status', ['paid', 'settlement', 'capture', 'lunas'])
            ->orWhere('payment_method', 'COD');
        })
        ->latest('id_orders');

        $allOrdersForCount = (clone $ordersQuery)->get();

        $counts = [
            'all' => $allOrdersForCount->count(),
            'preparing' => $allOrdersForCount->filter(function ($order) {
                $status = optional($order->shipment)->status;
                return is_null($status) || ($status === 'assigned' && is_null(optional($order->shipment)->assigned_at));
            })->count(),
            'shipping' => $allOrdersForCount->filter(function ($order) {
                $status = optional($order->shipment)->status;
                return $status === 'picked_up' || ($status === 'assigned' && !is_null(optional($order->shipment)->assigned_at));
            })->count(),
            'completed' => $allOrdersForCount->filter(function ($order) {
                return optional($order->shipment)->status === 'delivered';
            })->count(),
        ];

        $orders = match ($activeTab) {
            'preparing' => $allOrdersForCount->filter(function ($order) {
                $status = optional($order->shipment)->status;
                return is_null($status) || ($status === 'assigned' && is_null(optional($order->shipment)->assigned_at));
            })->values(),
            'shipping' => $allOrdersForCount->filter(function ($order) {
                $status = optional($order->shipment)->status;
                return $status === 'picked_up' || ($status === 'assigned' && !is_null(optional($order->shipment)->assigned_at));
            })->values(),
            'completed' => $allOrdersForCount->filter(function ($order) {
                return optional($order->shipment)->status === 'delivered';
            })->values(),
            default => $allOrdersForCount->values(),
        };

        $selectedOrderId = $request->query('selected');
        $selectedOrder = null;

        if ($selectedOrderId) {
            $selectedOrder = $allOrdersForCount->firstWhere('id_orders', (int) $selectedOrderId);
            if (!$selectedOrder) {
                session()->flash(
                    'error_popup',
                    "Pesanan dengan ID #{$selectedOrderId} tidak ditemukan. Menampilkan pesanan aktif default."
                );
            }
        }

        if (!$selectedOrder) {
            $selectedOrder = $orders->first() ?? $allOrdersForCount->first();
        }

        // Ambil hanya kurir yang sedang available (Ready)
        $availableCouriers = KurirDetail::with('user')
            ->available()
            ->orderBy('id_kurir_detail')
            ->get();

        $availableCourierCount = $availableCouriers->count();
        $couriers = $availableCouriers;

        // Jika pesanan yang sedang dipilih sudah punya kurir (status busy), tetap tampilkan kurir itu di dropdown
        $assignedCourier = optional(optional($selectedOrder)->shipment)->kurirDetail;
        if ($assignedCourier && !$couriers->contains('id_kurir_detail', $assignedCourier->id_kurir_detail)) {
            $assignedCourier->load('user');
            $couriers = $couriers->prepend($assignedCourier);
        }

        return view('admin.order.index', compact(
            'orders',
            'counts',
            'activeTab',
            'selectedOrder',
            'couriers',
            'availableCourierCount'
        ));
    }

    /**
     * Memperbarui status operasional / shipment dan menetapkan kurir internal.
     * Menyiapkan skenario alternatif jika input tidak valid atau data bermasalah.
     */
    public function updateOperational(Request $request, $id)
    {
        if (!is_numeric($id) || (int) $id <= 0) {
            return redirect()
                ->route('admin.orders.index')
                ->with('error_popup', 'ID pesanan tidak valid. Silakan pilih pesanan dari daftar terlebih dahulu.');
        }

        $order = Order::with(['shipment', 'payment'])->find($id);
        if (!$order) {
            return redirect()
                ->route('admin.orders.index')
                ->with('error_popup', "Data pesanan dengan ID #{$id} tidak ditemukan di sistem.");
        }

        $validator = Validator::make(
            $request->all(),
            [
                'operational_stage' => [
                    'required',
                    Rule::in(['ready_for_pickup', 'assigned', 'picked_up', 'delivered']),
                ],
                'kurir_detail_id' => [
                    'nullable',
                    'integer',
                    'exists:kurir_detail,id_kurir_detail',
                ],
            ],
            [
                'operational_stage.required' => 'Status operasional internal hub wajib dipilih sebelum menyimpan.',
                'operational_stage.in' => 'Pilihan status operasional tidak valid. Silakan pilih status yang tersedia.',
                'kurir_detail_id.integer' => 'Format data kurir tidak valid.',
                'kurir_detail_id.exists' => 'Kurir internal yang dipilih tidak ditemukan dalam data sistem.',
            ]
        );

        // Skenario alternatif: jika status diserahkan/dikirim/selesai, kurir wajib dipilih
        $validator->after(function ($validator) use ($request) {
            $stage = $request->input('operational_stage');
            $courierId = $request->input('kurir_detail_id');

            if (in_array($stage, ['assigned', 'picked_up', 'delivered'], true) && empty($courierId)) {
                $validator->errors()->add(
                    'kurir_detail_id',
                    'Silakan pilih kurir internal terlebih dahulu sebelum menyerahkan atau memperbarui status pengiriman pesanan.'
                );
            }
        });

        if ($validator->fails()) {
            $firstMessage = $validator->errors()->first()
                ?: 'Input yang Anda masukkan belum valid. Periksa kembali form sebelum menyimpan.';

            return back()
                ->withErrors($validator)
                ->withInput()
                ->with('error_popup', $firstMessage);
        }

        $validated = $validator->validated();
        $stage = $validated['operational_stage'];
        $courierId = $validated['kurir_detail_id'] ?? null;

        $currentCourierId = optional($order->shipment)->kurir_detail_id;

        // 1. Cek pembayaran: pesanan non-COD wajib sudah Lunas
        $isCod = strtoupper((string) optional($order->payment)->payment_method) === 'COD';
        $isPaid = in_array(strtolower((string) optional($order->payment)->status), ['paid', 'settlement', 'capture', 'lunas'], true);
        if (!$isCod && !$isPaid) {
            return back()
                ->withInput()
                ->with('error_popup', 'Pesanan pembayaran digital belum lunas dan tidak dapat ditugaskan ke kurir.');
        }

        // 2. Cek ketersediaan kurir (tolak jika offline atau sedang busy di pesanan lain)
        $courier = null;
        if ($courierId) {
            $courier = KurirDetail::with('user')->find($courierId);
            if (!$courier) {
                return back()
                    ->withInput()
                    ->with('error_popup', 'Data kurir tidak ditemukan. Silakan muat ulang halaman dan pilih kurir lain.');
            }

            $courierName = optional($courier->user)->name ?? "Kurir #{$courier->id_kurir_detail}";

            if ($courier->status === 'offline') {
                return back()
                    ->withInput()
                    ->with('error_popup', "{$courierName} sedang berstatus Offline dan tidak dapat ditugaskan saat ini.");
            }

            if ($courier->status === 'busy' && (int) $courier->id_kurir_detail !== (int) $currentCourierId) {
                return back()
                    ->withInput()
                    ->with('error_popup', "{$courierName} sedang mengantar pesanan lain (Busy). Silakan pilih kurir yang tersedia.");
            }
        }

        try {
            DB::beginTransaction();

            $now = now();
            $shipment = $order->shipment ?? new Shipment([
                'orders_id_orders' => $order->id_orders,
            ]);

            $previousCourierId = $shipment->kurir_detail_id;
            $shipment->orders_id_orders = $order->id_orders;

            // 3. Simpan status shipment, kurir_detail_id, dan sinkronkan status_pesanan
            if ($stage === 'ready_for_pickup') {
                $shipment->status = 'assigned';
                $shipment->assigned_at = null;
                $shipment->kurir_detail_id = null;
                $order->status_pesanan = 'Produk Disiapkan';
            } elseif ($stage === 'assigned') {
                $shipment->status = 'assigned';
                $shipment->assigned_at = $shipment->assigned_at ?? $now;
                $shipment->kurir_detail_id = $courier->id_kurir_detail;
                $order->status_pesanan = 'Menunggu Kurir';
            } elseif ($stage === 'picked_up') {
                $shipment->status = 'picked_up';
                $shipment->assigned_at = $shipment->assigned_at ?? $now;
                $shipment->picked_up_at = $shipment->picked_up_at ?? $now;
                $shipment->kurir_detail_id = $courier->id_kurir_detail;
                $order->status_pesanan = 'Dalam Pengiriman';
            } elseif ($stage === 'delivered') {
                $shipment->status = 'delivered';
                $shipment->assigned_at = $shipment->assigned_at ?? $now;
                $shipment->picked_up_at = $shipment->picked_up_at ?? $now;
                $shipment->delivered_at = $shipment->delivered_at ?? $now;
                $shipment->kurir_detail_id = $courier->id_kurir_detail;
                $order->status_pesanan = 'Selesai';

                // Jika COD dan sudah diterima, pembayaran otomatis jadi paid
                if ($isCod && $order->payment) {
                    $order->payment->status = 'paid';
                    $order->payment->save();
                }
            }

            $shipment->save();
            $order->save();

            // 4. Jika kurir diganti/dibatalkan, bebaskan kurir lama jadi available lagi
            if ($previousCourierId && (int) $previousCourierId !== (int) $shipment->kurir_detail_id) {
                KurirDetail::where('id_kurir_detail', $previousCourierId)->update(['status' => 'available']);
            }

            // 5. Kunci kurir baru jadi busy, atau buka jadi available jika sudah delivered
            if ($courier) {
                if ($stage === 'delivered') {
                    $courier->status = 'available';
                } elseif (in_array($stage, ['assigned', 'picked_up'], true)) {
                    $courier->status = 'busy';
                }
                $courier->save();
            }

            DB::commit();

            $orderLabel = $order->order_number ?: "#{$order->id_orders}";
            $courierLabel = $courier
                ? (optional($courier->user)->name ?? "Kurir #{$courier->id_kurir_detail}")
                : 'belum ditetapkan';

            return redirect()
                ->route('admin.orders.index', [
                    'tab' => $request->input('tab', 'all'),
                    'selected' => $order->id_orders,
                ])
                ->with('success_popup', "Operasional pesanan {$orderLabel} berhasil diperbarui (Kurir: {$courierLabel}).");
        } catch (\Throwable $e) {
            DB::rollBack();

            return back()
                ->withInput()
                ->with('error_popup', 'Terjadi kendala saat menyimpan perubahan operasional pesanan. Silakan coba beberapa saat lagi.');
        }
    }
}