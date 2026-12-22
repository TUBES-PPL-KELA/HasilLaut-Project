<?php

namespace App\Http\Controllers;

use App\Models\KurirDetail;
use App\Models\Order;
use App\Models\PembeliDetail;
use App\Models\Shipment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class KurirDeliveryController extends Controller
{
    /**
     * Helper: pastikan akun yang login memiliki profil kurir & order memiliki data shipment.
     */
        private function authorizeAssignedCourier(Request $request, Order $order): ?KurirDetail
    {
        $user = $request->user();
        $kurirDetail = KurirDetail::where('users_id_users', $user->id_users)->first();

        if (!$kurirDetail || !$order->shipment) {
            return null;
        }

        if ((int) $order->shipment->kurir_detail_id !== (int) $kurirDetail->id_kurir_detail) {
            return null;
        }

        return $kurirDetail;
    }

    /**
     * Normalisasi nomor telepon ke format internasional WhatsApp (628xxx) tanpa karakter non-digit.
     * Mengembalikan null jika kosong atau tidak memenuhi format nomor seluler valid.
     */
    private function normalizeWhatsappPhone(?string $rawPhone): ?string
    {
        if ($rawPhone === null) {
            return null;
        }

        $digits = preg_replace('/[^0-9]/', '', trim($rawPhone));

        if ($digits === null || $digits === '') {
            return null;
        }

        if (str_starts_with($digits, '0')) {
            $digits = '62' . substr($digits, 1);
        } elseif (str_starts_with($digits, '8')) {
            $digits = '62' . $digits;
        }

        if (!preg_match('/^628[1-9][0-9]{7,11}$/', $digits)) {
            return null;
        }

        return $digits;
    }

    /**
     * HAS-20: Halaman Utama Tugas Pengiriman Aktif Kurir.
     */
    public function index(Request $request)
    {
        $user = $request->user();
        $kurirDetail = KurirDetail::where('users_id_users', $user->id_users)->first();

        if (!$kurirDetail) {
            abort(403, 'Profil kurir tidak ditemukan untuk akun ini.');
        }

        // Ambil daftar shipment beserta relasi order sesuai ERD v9
        $shipments = Shipment::with([
            'order.user',
            'order.pembeliDetail',
            'order.payment',
        ])
            ->where('kurir_detail_id', $kurirDetail->id_kurir_detail)
            ->whereHas('order', function ($q) {
                $q->whereIn('status_pesanan', [
                    'Produk Disiapkan',
                    'produk_disiapkan',
                    'Menunggu Kurir',
                    'Sedang Dikirim',
                    'Selesai',
                ]);
            })
            ->latest('id_shipment')
            ->get();

        // Daftar pengiriman yang sedang berjalan (picked_up) & antrian masuk (assigned)
        $activeDeliveries = $shipments->where('status', 'picked_up')->values();
        $queuedDeliveries = $shipments->where('status', 'assigned')->values();

        // Daftar untuk kontainer "Daftar Tugas Masuk Antrian Hub":
        // tetap menampilkan assigned, picked_up (status berubah ke Delivery),
        // dan delivered terbatas 3 hari terakhir agar rapi.
        $threeDaysAgo = now()->subDays(3)->startOfDay();
        $statusPriority = [
            'assigned'  => 1,
            'picked_up' => 2,
            'delivered' => 3,
        ];

        $hubQueueDeliveries = $shipments
            ->filter(function (Shipment $s) use ($threeDaysAgo) {
                if (in_array($s->status, ['assigned', 'picked_up'], true)) {
                    return true;
                }

                if ($s->status === 'delivered') {
                    $doneAt = $s->delivered_at ?? $s->updated_at ?? $s->created_at;
                    return $doneAt && $doneAt->greaterThanOrEqualTo($threeDaysAgo);
                }

                return false;
            })
            ->sortBy(function (Shipment $s) use ($statusPriority) {
                $prio = $statusPriority[$s->status] ?? 9;
                return sprintf('%d-%010d', $prio, 9999999999 - (int) $s->id_shipment);
            })
            ->values();

        // 4 Kartu Statistik
        $today = now()->toDateString();
        $stats = [
            'tugas_hari_ini' => $shipments->filter(function (Shipment $s) use ($today) {
                $date = $s->assigned_at ?? $s->created_at;
                return $date && $date->toDateString() === $today;
            })->count(),
            'sedang_dikirim' => $activeDeliveries->count(),
            'tugas_selesai'  => $shipments->where('status', 'delivered')->count(),
            'tagihan_cod_aktif' => $shipments
                ->whereIn('status', ['assigned', 'picked_up'])
                ->filter(function (Shipment $s) {
                    $payment = optional($s->order)->payment;
                    $isCod = strtoupper((string) optional($payment)->payment_method) === 'COD';
                    $isUnpaid = strtolower((string) optional($payment)->status) !== 'paid';
                    return $isCod && $isUnpaid;
                })
                ->sum(fn (Shipment $s) => (float) (optional($s->order)->total_amount ?? 0)),
        ];

        return view('kurir.tugas', compact(
            'kurirDetail',
            'activeDeliveries',
            'queuedDeliveries',
            'hubQueueDeliveries',
            'stats'
        ));
    }

    /**
     * PBI-19, PBI-20 & PBI-21: Menampilkan Detail Tujuan, Peta Navigasi, Akses WA & Kontrol Status.
     */
    public function show(Request $request, $id)
    {
        $order = Order::with([
            'user',
            'payment',
            'shipment',
            'orderItems.product',
        ])->findOrFail($id);

        // Proteksi otorisasi: pastikan akun kurir valid & pesanan sudah memiliki shipment
        $kurirDetail = $this->authorizeAssignedCourier($request, $order);
        if (!$kurirDetail) {
            abort(403, 'Anda tidak berwenang mengakses detail tugas pengiriman ini.');
        }

        $shipment = $order->shipment;
        $pembeliDetail = PembeliDetail::where('users_id_users', $order->users_id_users)->first();

        // Koordinat titik asal: HasilLaut Hub Pangandaran
        $hubLocation = [
            'name' => 'HasilLaut Hub Pangandaran',
            'lat'  => -7.667500,
            'lng'  => 108.647500,
        ];

        $destLat = (float) ($pembeliDetail->latitude ?? -7.685134);
        $destLng = (float) ($pembeliDetail->longitude ?? 108.654099);

        // Ambil nomor telepon pembeli tanpa fallback dummy
        $rawPhone = $pembeliDetail->phone_number
            ?? optional($order->user)->phone_number
            ?? null;

        $waPhone = $this->normalizeWhatsappPhone($rawPhone);
        $isPhoneValid = !is_null($waPhone);
        $canContactWa = $isPhoneValid && in_array($shipment->status, ['assigned', 'picked_up'], true);

        $waUrl = null;
        if ($canContactWa) {
            $courierName = optional($request->user())->name ?? 'Kurir HasilLaut';
            $orderNumber = $order->order_number ?? ('#' . $order->id_orders);
            $message = "Halo Kak, saya {$courierName} (Kurir HasilLaut) sedang mengantarkan pesanan {$orderNumber}.";
            $waUrl = 'https://wa.me/' . $waPhone . '?text=' . rawurlencode($message);
        }

        // Opsi panggilan telepon reguler bila nomor tidak valid di WA namun berisi digit
        $telDigits = $rawPhone ? preg_replace('/[^0-9+]/', '', trim($rawPhone)) : '';
        $telUrl = $telDigits !== '' ? 'tel:' . $telDigits : null;

        $googleMapsUrl = "https://www.google.com/maps/dir/?api=1&origin={$hubLocation['lat']},{$hubLocation['lng']}&destination={$destLat},{$destLng}&travelmode=driving";

        return view('kurir.detail-tugas', compact(
            'order',
            'shipment',
            'pembeliDetail',
            'hubLocation',
            'destLat',
            'destLng',
            'rawPhone',
            'waPhone',
            'isPhoneValid',
            'canContactWa',
            'waUrl',
            'telUrl',
            'googleMapsUrl'
        ));
    }

    /**
     * PBI-20: Memperbarui status pengiriman (Sedang Dikirim -> Pesanan Telah Sampai) & foto PoD.
     */
    public function updateStatus(Request $request, $id)
    {
        $request->validate([
            'action_status' => 'required|in:dikirim,sampai',
            'pod_photo'     => $request->input('action_status') === 'sampai'
                ? 'required|image|mimes:jpg,jpeg,png|max:2048'
                : 'nullable|image|mimes:jpg,jpeg,png|max:2048',
        ], [
            'action_status.required' => 'Aksi perubahan status wajib dipilih.',
            'action_status.in'       => 'Status pengiriman yang diminta tidak valid.',
            'pod_photo.required'     => 'Foto bukti serah terima (PoD) wajib dilampirkan saat konfirmasi pesanan telah sampai.',
            'pod_photo.image'        => 'Bukti serah terima harus berupa file gambar.',
            'pod_photo.mimes'        => 'Format foto bukti serah terima harus JPG, JPEG, atau PNG.',
            'pod_photo.max'          => 'Ukuran foto bukti serah terima maksimal 2 MB.',
        ]);

        $order = Order::with(['shipment', 'payment'])->findOrFail($id);

        // 1. Otorisasi
        $kurirDetail = $this->authorizeAssignedCourier($request, $order);
        if (!$kurirDetail) {
            if ($request->expectsJson()) {
                return response()->json([
                    'status'  => 'error',
                    'message' => 'Anda tidak berwenang memperbarui status pengiriman pesanan ini.',
                ], 403);
            }
            abort(403, 'Anda tidak berwenang memperbarui status pengiriman pesanan ini.');
        }

        $action = $request->input('action_status');

        try {
            DB::beginTransaction();

            // Kunci shipment agar tidak ada update ganda bersamaan
            $shipment = $order->shipment()->lockForUpdate()->first();
            $currentStatus = $shipment->status;

            // 2. Validasi urutan transisi status yang diizinkan
            if ($action === 'dikirim') {
                if ($currentStatus !== 'assigned') {
                    DB::rollBack();
                    $msg = $currentStatus === 'picked_up'
                        ? 'Pesanan ini sudah berstatus Sedang Dikirim.'
                        : 'Transisi tidak valid: pesanan sudah selesai dan tidak dapat diubah kembali menjadi Sedang Dikirim.';

                    return $this->errorResponse($request, $order->id_orders, $msg, 422);
                }

                $shipment->status = 'picked_up';
                $shipment->picked_up_at = now();
                $shipment->save();

                $order->status_pesanan = 'Sedang Dikirim';
                $order->save();

                $successMsg = 'Status diperbarui menjadi "Sedang Dikirim" pada ' . $shipment->picked_up_at->format('d M Y, H:i') . ' WIB.';
            } else {
                // $action === 'sampai'
                if ($currentStatus !== 'picked_up') {
                    DB::rollBack();
                    $msg = $currentStatus === 'assigned'
                        ? 'Transisi ditolak: konfirmasi "Sedang Dikirim" terlebih dahulu sebelum menandai pesanan telah sampai.'
                        : 'Pesanan ini sudah berstatus Pesanan Telah Sampai (Selesai).';

                    return $this->errorResponse($request, $order->id_orders, $msg, 422);
                }

                if ($request->hasFile('pod_photo')) {
                    $path = $request->file('pod_photo')->store('pod_photos', 'public');
                    $shipment->image = $path;
                }

                $shipment->status = 'delivered';
                $shipment->delivered_at = now();
                $shipment->save();

                $order->status_pesanan = 'Selesai';
                $order->save();

                // Jika metode COD, tandai pembayaran otomatis lunas saat serah terima
                $isCod = strtoupper((string) optional($order->payment)->payment_method) === 'COD';
                if ($isCod && $order->payment) {
                    $order->payment->status = 'paid';
                    $order->payment->save();
                }

                // Bebaskan kurir kembali menjadi available (jika tidak sedang offline)
                if ($kurirDetail->status !== 'offline') {
                    $kurirDetail->status = 'available';
                    $kurirDetail->save();
                }

                $successMsg = 'Serah terima dikonfirmasi! Pesanan selesai pada ' . $shipment->delivered_at->format('d M Y, H:i') . ' WIB.';
            }

            DB::commit();

            if ($request->expectsJson()) {
                return response()->json([
                    'status'  => 'success',
                    'message' => $successMsg,
                    'data'    => [
                        'order_id'        => $order->id_orders,
                        'order_status'    => $order->status_pesanan,
                        'shipment_status' => $shipment->status,
                        'assigned_at'     => optional($shipment->assigned_at)?->toDateTimeString(),
                        'picked_up_at'    => optional($shipment->picked_up_at)?->toDateTimeString(),
                        'delivered_at'    => optional($shipment->delivered_at)?->toDateTimeString(),
                        'proof_image'     => $shipment->image ? asset('storage/' . $shipment->image) : null,
                    ],
                ]);
            }

            if ($request->input('redirect_to') === 'index') {
                return redirect()
                    ->route('kurir.tugas')
                    ->with('success', $successMsg);
            }

            return redirect()
                ->route('kurir.tugas.show', $order->id_orders)
                ->with('success', $successMsg);
        } catch (\Throwable $e) {
            DB::rollBack();

            return $this->errorResponse(
                $request,
                $order->id_orders,
                'Terjadi kendala saat memperbarui status pengiriman. Silakan coba lagi.',
                500
            );
        }
    }

    private function errorResponse(Request $request, int $orderId, string $message, int $code)
    {
        if ($request->expectsJson()) {
            return response()->json([
                'status'  => 'error',
                'message' => $message,
            ], $code);
        }

        if ($request->input('redirect_to') === 'index') {
            return redirect()
                ->route('kurir.tugas')
                ->with('error', $message);
        }

        return redirect()
            ->route('kurir.tugas.show', $orderId)
            ->with('error', $message);
    }
}