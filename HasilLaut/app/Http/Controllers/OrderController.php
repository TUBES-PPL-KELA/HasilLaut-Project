<?php

namespace App\Http\Controllers;

use App\Http\Requests\AssignCourierRequest;
use App\Services\CourierAssignmentService;
use DomainException;
use Illuminate\Http\Request;

class OrderController extends Controller
{
    public function __construct(
        private CourierAssignmentService $assignmentService
    ) {}

    /**
     * PBI-06: Menampilkan antrean pesanan siap dikirim & penugasan kurir internal.
     */
    public function index(Request $request)
    {
        $selectedId = $request->query('selected');
        $queueData = $this->assignmentService->getOperationalQueueData(
            requestedTab: (string) $request->query('tab', 'ready'),
            selectedOrderId: is_numeric($selectedId) ? (int) $selectedId : null
        );

        if ($queueData['errorPopup']) {
            session()->flash('error_popup', $queueData['errorPopup']);
        }

        return view('admin.order.index', [
            'orders'                => $queueData['orders'],
            'counts'                => $queueData['counts'],
            'activeTab'             => $queueData['activeTab'],
            'selectedOrder'         => $queueData['selectedOrder'],
            'couriers'              => $queueData['couriers'],
            'availableCourierCount' => $queueData['availableCourierCount'],
        ]);
    }

    /**
     * PBI-06: Menugaskan atau mengganti kurir internal pada pesanan yang sudah siap dikirim.
     */
    public function updateOperational(AssignCourierRequest $request, $id)
    {
        if (! is_numeric($id) || (int) $id <= 0) {
            return redirect()
                ->route('admin.orders.index')
                ->with('error_popup', 'ID pesanan tidak valid.');
        }

        try {
            $result = $this->assignmentService->assignCourier(
                orderId: (int) $id,
                courierId: (int) $request->validated('kurir_detail_id')
            );

            return redirect()
                ->route('admin.orders.index', [
                    'tab'      => $request->input('tab', 'assigned'),
                    'selected' => $result['order']->id_orders,
                ])
                ->with('success_popup', "Kurir {$result['courier_name']} berhasil ditugaskan untuk pesanan {$result['order_number']}.");
        } catch (DomainException $e) {
            if ($e->getCode() === 404) {
                return redirect()
                    ->route('admin.orders.index')
                    ->with('error_popup', $e->getMessage());
            }

            return back()->with('error_popup', $e->getMessage());
        } catch (\Throwable $e) {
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
        if (! is_numeric($id) || (int) $id <= 0) {
            return redirect()
                ->route('admin.orders.index')
                ->with('error_popup', 'ID pesanan tidak valid.');
        }

        try {
            $order = $this->assignmentService->cancelAssignment((int) $id);

            return redirect()
                ->route('admin.orders.index', [
                    'tab'      => 'ready',
                    'selected' => $order->id_orders,
                ])
                ->with('success_popup', 'Penugasan kurir berhasil dibatalkan. Pesanan kembali ke antrean Siap Ditugaskan.');
        } catch (DomainException $e) {
            return back()->with('error_popup', $e->getMessage());
        } catch (\Throwable $e) {
            return back()->with('error_popup', 'Gagal membatalkan penugasan kurir. Silakan coba lagi.');
        }
    }
}