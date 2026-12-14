<?php

namespace App\Http\Controllers;

use App\Models\KurirDetail;
use App\Models\Order;
use App\Models\Shipment;
use App\Notifications\CourierTaskNotification;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class OrderController extends Controller
{
    /**
     * PBI-06: Menampilkan antrean pesanan siap dikirim & penugasan kurir internal.
     */
    public function index(Request $request)
    {
        $activeTab = $request->query('tab', 'ready');
        $allowedTabs = ['ready', 'assigned', 'completed', 'all'];
        if (!in_array($activeTab, $allowedTabs, true)) {
            $activeTab = 'ready';
        }

        // Hanya ambil pesanan yang sudah selesai dikemas di PBI-05 atau sedang/sudah dikirim
        $ordersQuery = Order::with([
            'user',
            'pembeliDetail',
            'payment',
            'shipment.kurirDetail.user',
            'orderItems.product',
        ])
                        ->whereIn('status_pesanan', ['Produk Disiapkan', 'produk_disiapkan', 'Menunggu Kurir', 'Sedang Dikirim', 'Selesai'])
            ->latest('id_orders');

        $allOrders = $ordersQuery->get();

        // Hitung jumlah pesanan per tab
        $counts = [
            'ready' => $allOrders->filter(fn ($o) =>
                in_array(strtolower((string) $o->status_pesanan), ['produk disiapkan', 'produk_disiapkan'], true)
                && empty(optional($o->shipment)->kurir_detail_id)
            )->count(),
            'assigned' => $allOrders->filter(fn ($o) =>
                in_array($o->status_pesanan, ['Menunggu Kurir', 'Sedang Dikirim'], true)
                || (optional($o->shipment)->status === 'picked_up')
                || (optional($o->shipment)->status === 'assigned' && !empty(optional($o->shipment)->kurir_detail_id))
            )->count(),
            'completed' => $allOrders->filter(fn ($o) =>
                $o->status_pesanan === 'Selesai' || optional($o->shipment)->status === 'delivered'
            )->count(),
            'all' => $allOrders->count(),
        ];

        $orders = match ($activeTab) {
            'ready' => $allOrders->filter(fn ($o) =>
                in_array(strtolower((string) $o->status_pesanan), ['produk disiapkan', 'produk_disiapkan'], true)
                && empty(optional($o->shipment)->kurir_detail_id)
            )->values(),
            'assigned' => $allOrders->filter(fn ($o) =>
                in_array($o->status_pesanan, ['Menunggu Kurir', 'Sedang Dikirim'], true)
                || (optional($o->shipment)->status === 'picked_up')
                || (optional($o->shipment)->status === 'assigned' && !empty(optional($o->shipment)->kurir_detail_id))
            )->values(),
            'completed' => $allOrders->filter(fn ($o) =>
                $o->status_pesanan === 'Selesai' || optional($o->shipment)->status === 'delivered'
            )->values(),
            default => $allOrders->values(),
        };

        // Tentukan pesanan yang sedang dipilih di panel bawah
        $selectedOrderId = $request->query('selected');
        $selectedOrder = null;

        if ($selectedOrderId) {
            $selectedOrder = $allOrders->firstWhere('id_orders', (int) $selectedOrderId);
            if (!$selectedOrder) {
                session()->flash(
                    'error_popup',
                    "Pesanan #{$selectedOrderId} tidak ditemukan atau belum berstatus Produk Disiapkan."
                );
            }
        }

        if (!$selectedOrder) {
            $selectedOrder = $orders->first() ?? $allOrders->first();
        }

        // Ambil hanya kurir yang berstatus available (Ready)
        $availableCouriers = KurirDetail::with('user')
            ->available()
            ->orderBy('id_kurir_detail')
            ->get();

        $availableCourierCount = $availableCouriers->count();
        $couriers = $availableCouriers;

        // Jika pesanan terpilih sudah punya kurir, tetap tampilkan kurir tsb di dropdown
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
     * PBI-06: Menugaskan atau mengganti kurir internal pada pesanan yang sudah siap dikirim.
     */
    public function updateOperational(Request $request, $id)
    {
        if (!is_numeric($id) || (int) $id <= 0) {
            return redirect()
                ->route('admin.orders.index')
                ->with('error_popup', 'ID pesanan tidak valid.');
        }

        $validator = Validator::make(
            $request->all(),
            [
                'kurir_detail_id' => ['required', 'integer', 'exists:kurir_detail,id_kurir_detail'],
            ],
            [
                'kurir_detail_id.required' => 'Silakan pilih kurir internal yang tersedia terlebih dahulu.',
                'kurir_detail_id.integer'  => 'Format data kurir tidak valid.',
                'kurir_detail_id.exists'   => 'Kurir internal yang dipilih tidak ditemukan.',
            ]
        );

        if ($validator->fails()) {
            return back()
                ->withErrors($validator)
                ->withInput()
                ->with('error_popup', $validator->errors()->first());
        }

        $courierId = (int) $validator->validated()['kurir_detail_id'];

        try {
            DB::beginTransaction();

            // Kunci baris pesanan agar tidak terjadi penugasan ganda bersamaan
            $order = Order::with(['shipment', 'payment'])
                ->where('id_orders', (int) $id)
                ->lockForUpdate()
                ->first();

            if (!$order) {
                DB::rollBack();
                return redirect()
                    ->route('admin.orders.index')
                    ->with('error_popup', "Data pesanan #{$id} tidak ditemukan.");
            }

            // 1. Cek pembayaran (non-COD wajib lunas)
            $isCod = strtoupper((string) optional($order->payment)->payment_method) === 'COD';
            $isPaid = in_array(strtolower((string) optional($order->payment)->status), ['paid', 'settlement', 'capture', 'lunas'], true);
            if (!$isCod && !$isPaid) {
                DB::rollBack();
                return back()->with('error_popup', 'Pesanan digital belum lunas dan tidak dapat ditugaskan ke kurir.');
            }

            // 2. Validasi prasyarat PBI-05: pesanan WAJIB sudah selesai dikemas ("Produk Disiapkan" / "Menunggu Kurir")
            if (in_array($order->status_pesanan, ['Menunggu Pembayaran', 'Pending', 'Dibayar'], true) || empty($order->status_pesanan)) {
                DB::rollBack();
                return back()->with('error_popup', 'Pesanan belum selesai dikemas (PBI-05). Selesaikan SOP pengemasan di menu Pesanan Masuk terlebih dahulu.');
            }

            // 3. Tolak jika pesanan sudah diambil kurir atau sudah selesai (ranah PBI-20)
            $currentShipmentStatus = optional($order->shipment)->status;
            if (in_array($order->status_pesanan, ['Sedang Dikirim', 'Selesai'], true)
                || in_array($currentShipmentStatus, ['picked_up', 'delivered'], true)) {
                DB::rollBack();
                return back()->with('error_popup', 'Pesanan sedang dikirim atau sudah selesai sehingga penugasan kurir tidak dapat diubah.');
            }

            // 4. Kunci & cek ketersediaan kurir (cegah race condition / penugasan ganda)
            $courier = KurirDetail::with('user')
                ->where('id_kurir_detail', $courierId)
                ->lockForUpdate()
                ->first();

            $currentCourierId = optional($order->shipment)->kurir_detail_id;
            $courierName = optional($courier->user)->name ?? "Kurir #{$courier->id_kurir_detail}";

            if ($courier->status === 'offline') {
                DB::rollBack();
                return back()->with('error_popup', "{$courierName} sedang Offline dan tidak dapat ditugaskan.");
            }

            $hasOtherActiveShipment = Shipment::where('kurir_detail_id', $courier->id_kurir_detail)
                ->whereIn('status', ['assigned', 'picked_up'])
                ->where('orders_id_orders', '!=', $order->id_orders)
                ->exists();

            if (($courier->status === 'busy' && (int) $courier->id_kurir_detail !== (int) $currentCourierId) || $hasOtherActiveShipment) {
                DB::rollBack();
                return back()->with('error_popup', "{$courierName} sedang bertugas mengantar pesanan lain (Busy). Pilih kurir lain yang tersedia.");
            }

            // 5. Simpan penugasan ke tabel shipment & update status_pesanan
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

            // 6. Jika mengganti kurir: bebaskan kurir lama & kirim notifikasi pembatalan (PBI-18)
            if ($previousCourierId && (int) $previousCourierId !== (int) $courier->id_kurir_detail) {
                $previousCourier = KurirDetail::with('user')->find($previousCourierId);
                if ($previousCourier) {
                    if ($previousCourier->status !== 'offline') {
                        $previousCourier->status = 'available';
                        $previousCourier->save();
                    }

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
            }

            // 7. Kunci kurir terpilih menjadi busy & kirim notifikasi tugas baru (PBI-18)
            $courier->status = 'busy';
            $courier->save();

            if ($courier->user) {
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

            DB::commit();

            return redirect()
                ->route('admin.orders.index', [
                    'tab' => $request->input('tab', 'assigned'),
                    'selected' => $order->id_orders,
                ])
                ->with('success_popup', "Kurir {$courierName} berhasil ditugaskan untuk pesanan {$orderNumber}.");
        } catch (\Throwable $e) {
            DB::rollBack();

            return back()
                ->withInput()
                ->with('error_popup', 'Terjadi kendala saat menyimpan penugasan kurir. Silakan coba lagi.');
        }
    }

    /**
     * PBI-06: Membatalkan penugasan kurir (hanya sebelum paket diambil kurir) & kembalikan ke antrean siap kirim.
     */
    public function cancelAssignment($id)
    {
        if (!is_numeric($id) || (int) $id <= 0) {
            return redirect()->route('admin.orders.index')->with('error_popup', 'ID pesanan tidak valid.');
        }

        try {
            DB::beginTransaction();

            $order = Order::with('shipment')->where('id_orders', (int) $id)->lockForUpdate()->first();
            if (!$order || !$order->shipment || !$order->shipment->kurir_detail_id) {
                DB::rollBack();
                return back()->with('error_popup', 'Tidak ada penugasan kurir aktif yang dapat dibatalkan.');
            }

            if (in_array($order->shipment->status, ['picked_up', 'delivered'], true)
                || in_array($order->status_pesanan, ['Sedang Dikirim', 'Selesai'], true)) {
                DB::rollBack();
                return back()->with('error_popup', 'Penugasan tidak dapat dibatalkan karena pesanan sudah diambil kurir atau sudah selesai.');
            }

            $shipment = $order->shipment;
            $courier = KurirDetail::with('user')->where('id_kurir_detail', $shipment->kurir_detail_id)->lockForUpdate()->first();

            // Lepaskan kurir dari shipment & kembalikan order ke "Produk Disiapkan"
            $shipment->kurir_detail_id = null;
            $shipment->status = 'assigned';
            $shipment->assigned_at = null;
            $shipment->save();

            $order->status_pesanan = 'Produk Disiapkan';
            $order->save();

            if ($courier) {
                if ($courier->status !== 'offline') {
                    $courier->status = 'available';
                    $courier->save();
                }

                if ($courier->user) {
                    $orderNumber = $order->order_number ?: "#{$order->id_orders}";
                    $courier->user->notify(new CourierTaskNotification(
                        order: $order,
                        shipment: $shipment,
                        actionType: 'cancelled',
                        title: "Penugasan Dibatalkan ({$orderNumber})",
                        message: "Admin Hub membatalkan penugasan pengiriman untuk pesanan {$orderNumber}."
                    ));
                }
            }

            DB::commit();

            return redirect()
                ->route('admin.orders.index', ['tab' => 'ready', 'selected' => $order->id_orders])
                ->with('success_popup', 'Penugasan kurir berhasil dibatalkan. Pesanan kembali ke antrean Siap Ditugaskan.');
        } catch (\Throwable $e) {
            DB::rollBack();
            return back()->with('error_popup', 'Gagal membatalkan penugasan kurir. Silakan coba lagi.');
        }
    }
}