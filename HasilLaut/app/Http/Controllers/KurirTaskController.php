<?php

namespace App\Http\Controllers;

use App\Models\KurirDetail;
use App\Models\Shipment;
use App\Services\KurirHistoryService;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Notifications\DatabaseNotification;

class KurirTaskController extends Controller
{
    private const MISSING_COURIER_MESSAGE = 'Profil kurir tidak ditemukan untuk akun ini.';

    private const SHIPMENT_RELATIONS = [
        'order.pembeliDetail',
        'order.user',
        'order.payment',
        'order.orderItems.product',
    ];

    public function __construct(
        private readonly KurirHistoryService $historyService,
    ) {}

    /**
     * Daftar tugas pengiriman khusus kurir yang sedang login.
     */
    public function tasks(Request $request): JsonResponse
    {
        $kurirDetail = $request->user()->kurirDetail()->first();

        if (! $kurirDetail) {
            return $this->missingCourierResponse();
        }

        $status = $request->query('status');
        $query = $this->courierShipments($kurirDetail);

        if (in_array($status, ['assigned', 'picked_up', 'delivered'], true)) {
            $query->where('status', $status);
        }

        $tasks = $query->get()->map($this->mapTask(...));

        return response()->json([
            'status' => 'success',
            'kurir_detail_id' => $kurirDetail->id_kurir_detail,
            'total_tasks' => $tasks->count(),
            'data' => $tasks,
        ]);
    }

    /**
     * Daftar notifikasi otomatis kurir (penugasan baru, perubahan, pembatalan).
     */
    public function notifications(Request $request): JsonResponse
    {
        $user = $request->user();
        $notifications = $user->notifications()->get()->map($this->mapNotification(...));

        return response()->json([
            'status' => 'success',
            'unread_count' => $user->unreadNotifications()->count(),
            'data' => $notifications,
        ]);
    }

    /**
     * Menandai notifikasi kurir sudah dibaca.
     */
    public function markAsRead(Request $request, string $id): JsonResponse
    {
        $notification = $request->user()->notifications()->where('id', $id)->first();

        if (! $notification) {
            return response()->json([
                'status' => 'error',
                'message' => 'Notifikasi tidak ditemukan.',
            ], 404);
        }

        $notification->markAsRead();

        return response()->json([
            'status' => 'success',
            'message' => 'Notifikasi ditandai telah dibaca.',
        ]);
    }

    /**
     * Halaman dan data riwayat penugasan pengiriman khusus kurir yang sedang login.
     */
    public function history(Request $request): JsonResponse|View
    {
        $user = $request->user();
        $kurirDetail = $user->kurirDetail()->with('user')->first();
        $filters = $this->historyFilters($request);

        if (! $kurirDetail) {
            return $this->emptyHistoryResponse($request, $filters);
        }

        ['histories' => $histories, 'summary' => $summary] = $this->historyService->getHistory($user, $kurirDetail, $filters);

        if ($request->wantsJson()) {
            return response()->json([
                'status' => 'success',
                'kurir_detail_id' => $kurirDetail->id_kurir_detail,
                'summary' => $summary,
                'data' => $histories,
            ]);
        }

        return view('kurir.riwayat', compact('kurirDetail', 'histories', 'summary', 'filters') + [
            'errorMessage' => null,
        ]);
    }

    /**
     * Rincian satu riwayat penugasan milik kurir yang sedang login.
     */
    public function historyDetail(Request $request, $shipmentId): View
    {
        $user = $request->user();
        $kurirDetail = $user->kurirDetail()->with('user')->first();

        if (! $kurirDetail) {
            abort(403, self::MISSING_COURIER_MESSAGE);
        }

        $detail = $this->historyService->findDetail($user, $kurirDetail, $shipmentId);

        abort_if($detail === null, 404);

        return view('kurir.riwayat-detail', ['kurirDetail' => $kurirDetail] + $detail);
    }

    private function missingCourierResponse(): JsonResponse
    {
        return response()->json([
            'status' => 'error',
            'message' => self::MISSING_COURIER_MESSAGE,
            'data' => [],
        ], 403);
    }

    private function courierShipments(KurirDetail $kurirDetail): HasMany
    {
        return $kurirDetail->shipments()
            ->with(self::SHIPMENT_RELATIONS)
            ->latest('id_shipment');
    }

    private function mapTask(Shipment $shipment): array
    {
        $order = $shipment->order;
        $orderId = $order?->id_orders;

        return [
            'shipment_id' => $shipment->id_shipment,
            'order_id' => $orderId,
            'order_number' => $order?->order_number ?: '#ORD-'.$orderId,
            'status' => $shipment->status,
            'assigned_at' => $shipment->assigned_at?->toDateTimeString(),
            'picked_up_at' => $shipment->picked_up_at?->toDateTimeString(),
            'delivered_at' => $shipment->delivered_at?->toDateTimeString(),
            ...$this->historyService->orderDetails($order),
            'detail_url' => $orderId ? url("/kurir/tugas-pengiriman/{$orderId}") : null,
        ];
    }

    private function mapNotification(DatabaseNotification $notification): array
    {
        $data = $notification->data;

        return [
            'id' => $notification->id,
            'action_type' => $data['action_type'] ?? null,
            'order_id' => $data['order_id'] ?? null,
            'order_number' => $data['order_number'] ?? null,
            'shipment_status' => $data['shipment_status'] ?? null,
            'title' => $data['title'] ?? 'Notifikasi Tugas',
            'message' => $data['message'] ?? '',
            'detail_url' => $data['detail_url'] ?? null,
            'is_read' => $notification->read_at !== null,
            'created_at' => $notification->created_at?->toDateTimeString(),
        ];
    }

    private function historyFilters(Request $request): array
    {
        return [
            'status' => $request->query('status', 'all'),
            'search' => trim((string) $request->query('search', '')),
            'from_date' => $request->query('from_date', ''),
            'to_date' => $request->query('to_date', ''),
        ];
    }

    private function emptyHistoryResponse(Request $request, array $filters): JsonResponse|View
    {
        if ($request->wantsJson()) {
            return $this->missingCourierResponse();
        }

        return view('kurir.riwayat', [
            'kurirDetail' => null,
            'histories' => collect(),
            'summary' => ['completed' => 0, 'reassigned' => 0],
            'filters' => $filters,
            'errorMessage' => self::MISSING_COURIER_MESSAGE,
        ]);
    }
}
