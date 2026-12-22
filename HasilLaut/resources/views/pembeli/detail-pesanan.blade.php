@extends('layouts.pembeli')

@section('content')
@php
    $shipmentStatus = strtolower((string) ($order->shipment->status ?? 'packed'));
    $rawPaymentStatus = strtolower((string) ($order->payment->status ?? $order->status_pesanan ?? 'unpaid'));
    $paymentStatusUpper = strtoupper($rawPaymentStatus);
    $orderStatusUpper = strtoupper((string) ($order->status_pesanan ?? ''));

    $rawMethod = strtoupper((string) (
        $order->payment->payment_method
        ?? $order->payment->method
        ?? $order->payment_method
        ?? 'COD'
    ));
    $isCod = str_contains($rawMethod, 'COD');

    $cancelledTokens = ['CANCELLED', 'CANCELED', 'DIBATALKAN', 'BATAL'];
    $failedTokens = ['FAILED', 'GAGAL'];
    $isExpired = $paymentStatusUpper === 'EXPIRED' || $orderStatusUpper === 'EXPIRED';
    $isRefunded = $paymentStatusUpper === 'REFUNDED' || $orderStatusUpper === 'REFUNDED';
    $isRefundRequested = $paymentStatusUpper === 'REFUND_REQUESTED' || $orderStatusUpper === 'REFUND_REQUESTED';
    $isCancelledOrFailed = in_array($paymentStatusUpper, array_merge($cancelledTokens, $failedTokens), true)
        || in_array($orderStatusUpper, array_merge($cancelledTokens, $failedTokens), true);
    $isClosedOrCancelled = $isExpired || $isCancelledOrFailed || $isRefunded;

    // Pemetaan status pengiriman ke 5 tahap referensi
    $stageMap = [
        'pending' => [
            'step'  => 2,
            'badge' => 'Tahap 2 dari 4: Sedang Disiapkan di Hub',
            'icon'  => 'bi-box-seam',
            'desc'  => 'Pesanan kamu berhasil dibuat. Sekarang sedang dikemas supaya rapi dan aman, ditunggu ya!',
        ],
        'packed' => [
            'step'  => 2,
            'badge' => 'Tahap 2 dari 4: Sedang Disiapkan di Hub',
            'icon'  => 'bi-box-seam',
            'desc'  => 'Pesanan kamu berhasil dibuat. Sekarang sedang dikemas supaya rapi dan aman, ditunggu ya!',
        ],
        'assigned' => [
            'step'  => 3,
            'badge' => 'Tahap 3 dari 5: Penjemputan Kurir',
            'icon'  => 'bi-truck',
            'desc'  => 'Pesanan kamu sedang menunggu kurir untuk dijemput.',
        ],
        'picked_up' => [
            'step'  => 4,
            'badge' => 'Tahap 4 dari 5: Dalam Pengiriman',
            'icon'  => 'bi-send',
            'desc'  => 'pesanan kamu sedang dalam perjalanan. pastikan kamu siap menerima hasil laut segarmu ketika kurir sampai yaa',
        ],
        'in_transit' => [
            'step'  => 4,
            'badge' => 'Tahap 4 dari 5: Dalam Pengiriman',
            'icon'  => 'bi-send',
            'desc'  => 'pesanan kamu sedang dalam perjalanan. pastikan kamu siap menerima hasil laut segarmu ketika kurir sampai yaa',
        ],
        'delivered' => [
            'step'  => 5,
            'badge' => 'Tahap 5 dari 5: Pesanan Selesai',
            'icon'  => 'bi-check-lg',
            'desc'  => 'pesanan kamu sudah selesai diantar. terimakasih ya! senang bisa menyajikan hasil laut Indonesia dari nelayan Indonesia ke tangan kamu',
        ],
    ];

    $stage = $stageMap[$shipmentStatus] ?? $stageMap['packed'];
    if ($isExpired) {
        $stage = [
            'step'  => $stage['step'],
            'badge' => 'Status: Kedaluwarsa / Dibatalkan (EXPIRED)',
            'icon'  => 'bi-exclamation-circle',
            'desc'  => 'Batas waktu pembayaran pesanan ini telah berakhir sehingga pesanan dibatalkan otomatis.',
        ];
    } elseif ($isRefunded) {
        $stage = [
            'step'  => $stage['step'],
            'badge' => 'Status: Dana Dikembalikan (REFUNDED)',
            'icon'  => 'bi-arrow-counterclockwise',
            'desc'  => 'Pembayaran untuk pesanan ini telah dikembalikan (refunded).',
        ];
    } elseif ($isRefundRequested) {
        $stage = [
            'step'  => $stage['step'],
            'badge' => 'Status: Pengajuan Refund Diproses',
            'icon'  => 'bi-arrow-counterclockwise',
            'desc'  => 'Pengajuan refund untuk pesanan ini sudah diterima dan sedang diproses.',
        ];
    } elseif ($isCancelledOrFailed) {
        $stage = [
            'step'  => $stage['step'],
            'badge' => 'Status: Pesanan Dibatalkan / Gagal',
            'icon'  => 'bi-x-circle',
            'desc'  => 'Pesanan ini telah dibatalkan atau pembayarannya tidak berhasil diproses.',
        ];
    }

    $currentStep = $stage['step'];

    $isTrackable = !$isClosedOrCancelled && in_array($shipmentStatus, ['assigned', 'picked_up', 'in_transit'], true);
    $isDelivered = !$isClosedOrCancelled && $shipmentStatus === 'delivered';
    $isPreparing = !$isClosedOrCancelled && in_array($shipmentStatus, ['pending', 'packed'], true);
    $canRequestRefund = !$isCod
        && !$isClosedOrCancelled
        && !$isRefundRequested
        && in_array($paymentStatusUpper, ['PAID', 'SETTLEMENT'], true);

    $createdAtLabel = ($order->created_at?->format('d M, H:i') ?? '15 Okt, 06:20') . ' WIB';
    $step2Sub = $currentStep > 2 ? 'Selesai Dikemas' : 'Pesanan dikemas';
    $step3Sub = $order->shipment?->picked_up_at
        ? 'Telah Diterima Kurir'
        : ($currentStep > 3 ? 'Telah Diterima Kurir' : 'Menunggu Kurir Penjemput');
    $step4Sub = $currentStep > 4 ? 'Tiba di Tujuan' : 'Kurir Menuju Alamat';
    $step5Sub = $isDelivered ? 'Diterima oleh Pembeli' : 'Tiba di Dapur Anda';

    $steps = [
        [
            'num'    => 1,
            'title'  => 'Pesanan Dibuat',
            'sub'    => $createdAtLabel,
            'icon'   => 'bi-check-lg',
            'done'   => $currentStep > 1,
            'active' => $currentStep === 1,
        ],
        [
            'num'    => 2,
            'title'  => 'Pesanan Disiapkan',
            'sub'    => $step2Sub,
            'icon'   => 'bi-box-seam',
            'done'   => $currentStep > 2,
            'active' => $currentStep === 2,
        ],
        [
            'num'    => 3,
            'title'  => 'Dijemput Kurir',
            'sub'    => $step3Sub,
            'icon'   => 'bi-truck',
            'done'   => $currentStep > 3,
            'active' => $currentStep === 3,
        ],
        [
            'num'    => 4,
            'title'  => 'Dalam Pengiriman',
            'sub'    => $step4Sub,
            'icon'   => 'bi-truck',
            'done'   => $currentStep > 4,
            'active' => $currentStep === 4,
        ],
        [
            'num'    => 5,
            'title'  => 'Pesanan Selesai',
            'sub'    => $step5Sub,
            'icon'   => 'bi-house-door',
            'done'   => $currentStep > 5,
            'active' => $currentStep === 5,
        ],
    ];

    $subtotal = (float) ($order->subtotal_amount ?? 0);
    $shippingCost = (float) ($order->shipping_cost ?? 0);
    $serviceFee = (float) ($order->service_fee ?? 0);
    $totalAmount = (float) ($order->total_amount ?? ($subtotal + $shippingCost + $serviceFee));

    $paymentMethodLabel = $isCod
        ? 'Cash on Delivery (COD)'
        : ($order->payment->payment_method
            ?? $order->payment->method
            ?? $order->payment_method
            ?? 'Transfer / Digital');

   if ($isDelivered && !$isRefundRequested) {
        $paymentStatusLabel = 'Lunas Diterima Kurir';
    } elseif ($paymentStatusUpper === 'PAID' || $paymentStatusUpper === 'SETTLEMENT') {
        $paymentStatusLabel = 'Lunas';
    } elseif ($isExpired) {
        $paymentStatusLabel = 'Kedaluwarsa (Dibatalkan)';
    } elseif ($isRefunded) {
        $paymentStatusLabel = 'Refunded (Dana Dikembalikan)';
    } elseif ($isRefundRequested) {
        $paymentStatusLabel = 'Pengajuan Refund Diproses';
    } elseif ($isCancelledOrFailed) {
        $paymentStatusLabel = 'Gagal / Dibatalkan';
    } elseif ($isCod) {
        $paymentStatusLabel = $isTrackable ? 'Menunggu COD (Siapkan Uang Pas)' : 'Menunggu COD (Bayar ke Kurir)';
    } elseif ($paymentStatusUpper === 'PENDING') {
        $paymentStatusLabel = 'Menunggu Pembayaran (' . $paymentMethodLabel . ')';
    } else {
        $paymentStatusLabel = $paymentStatusUpper;
    }

    $katalogUrl = \Illuminate\Support\Facades\Route::has('pembeli.katalog') ? route('pembeli.katalog') : url('/pembeli/katalog');
    $pesananUrl = \Illuminate\Support\Facades\Route::has('buyer.orders.index') ? route('buyer.orders.index') : url('/pesanan-saya');
    $ulasanUrl  = \Illuminate\Support\Facades\Route::has('pembeli.ulasan.index') ? route('pembeli.ulasan.index') : url('/pembeli/ulasan');
    $profilUrl  = \Illuminate\Support\Facades\Route::has('pembeli.profile.edit') ? route('pembeli.profile.edit') : url('/pembeli/profile/edit');
@endphp

@if($isTrackable)
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
@endif

<style>
    .pbi16-shell {
        background-color: #f8fafb;
        min-height: 100vh;
    }
    .pbi16-card {
        background-color: #ffffff;
        border: 1px solid #e6eef0;
        border-radius: 16px;
        box-shadow: 0 2px 10px rgba(15, 42, 46, 0.03);
    }
    .pbi16-banner {
        background: linear-gradient(135deg, #0d4b52 0%, #09383e 100%);
        border-radius: 16px;
        color: #ffffff;
    }
    .pbi16-banner-pill {
        background-color: rgba(255, 255, 255, 0.14);
        color: #ffffff;
        border-radius: 6px;
        font-size: 11px;
        font-weight: 600;
        padding: 4px 10px;
        display: inline-flex;
        align-items: center;
        gap: 6px;
    }
    .pbi16-step-circle {
        width: 44px;
        height: 44px;
        border-radius: 9999px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 16px;
        flex-shrink: 0;
    }
    .pbi16-step-done {
        background-color: #10b981;
        color: #ffffff;
    }
    .pbi16-step-active {
        background-color: #0d4b52;
        color: #ffffff;
        box-shadow: 0 0 0 5px #d1fae5;
    }
    .pbi16-step-pending {
        background-color: #f1f5f9;
        color: #94a3b8;
        border: 1px solid #e2e8f0;
    }
    .pbi16-brand-teal {
        color: #0d4b52;
    }
    .pbi16-btn-teal {
        background-color: #0d4b52;
        color: #ffffff;
    }
    .pbi16-btn-teal:hover {
        background-color: #09383e;
        color: #ffffff;
    }
</style>

<div class="pbi16-shell">
    <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 pt-4 pb-10">

        {{-- Top Bar Breadcrumb & Notifikasi seperti Referensi --}}
        <div class="flex items-center justify-between gap-4 mb-6">
            <nav aria-label="Breadcrumb" class="flex items-center gap-2 text-xs text-slate-500">
                <a href="{{ $pesananUrl }}" class="hover:text-teal-800 transition">Pesanan Saya</a>
                <span class="text-slate-400">&gt;</span>
                <span class="text-slate-600 font-medium">Status Pesanan #{{ $order->order_number }}</span>
            </nav>

            <a href="{{ $pesananUrl }}"
               aria-label="Notifikasi Pesanan"
               class="w-9 h-9 rounded-full bg-white border border-slate-200 flex items-center justify-center text-slate-700 hover:bg-slate-50 transition shrink-0">
                <i class="bi bi-bell text-sm"></i>
            </a>
        </div>

        {{-- Judul Halaman --}}
        <div class="mb-5">
            <h1 class="text-2xl font-bold text-slate-900 tracking-tight mb-0">
                Status Pesanan &amp; Lacak Pengiriman
            </h1>
            <span id="badge-payment" class="sr-only">{{ $paymentStatusUpper }}</span>
        </div>

        @if(session('success'))
            <div class="bg-emerald-50 border border-emerald-200 text-emerald-800 rounded-2xl px-4 py-3 text-xs sm:text-sm mb-4">
                {{ session('success') }}
            </div>
        @endif

        @if(session('error'))
            <div class="bg-rose-50 border border-rose-200 text-rose-800 rounded-2xl px-4 py-3 text-xs sm:text-sm mb-4">
                {{ session('error') }}
            </div>
        @endif

        {{-- Banner Status Utama --}}
        <div class="pbi16-banner p-5 sm:p-6 mb-5">
            <div class="pbi16-banner-pill mb-3">
                <i class="bi {{ $stage['icon'] }} text-xs"></i>
                <span>{{ $stage['badge'] }}</span>
            </div>
            <p class="text-base sm:text-lg font-bold leading-snug mb-0 text-white">
                {{ $stage['desc'] }}
            </p>
        </div>

        @if($isClosedOrCancelled)
            <div id="order-cancelled-expired-alert" class="bg-rose-50 border border-rose-200 text-rose-800 rounded-2xl px-4 py-3.5 text-xs sm:text-sm mb-5">
                <span class="font-bold">{{ $paymentStatusLabel }}:</span>
                <span>
                    @if($isExpired)
                        Pesanan dibatalkan otomatis karena melewati batas waktu pembayaran (Expired) dan tidak dilanjutkan ke pengiriman.
                    @elseif($isRefunded)
                        Dana pembayaran pesanan ini telah dikembalikan (Refunded).
                    @else
                        Pesanan dibatalkan / tidak dilanjutkan ke proses pengiriman.
                    @endif
                </span>
            </div>
        @endif

        @if($canRequestRefund && \Illuminate\Support\Facades\Route::has('buyer.orders.refund'))
            <div id="refund-action-box" class="bg-amber-50 border border-amber-200 rounded-2xl p-4 mb-5 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                <div>
                    <p class="text-sm font-bold text-slate-900 mb-0.5">Pengajuan Refund Pembayaran</p>
                    <p class="text-xs text-slate-600 mb-0">Jika ada kendala pada pesanan non-COD yang sudah dibayar, kirim pengajuan refund langsung dari halaman ini.</p>
                </div>
                <form action="{{ route('buyer.orders.refund', $order->id_orders) }}" method="POST" class="shrink-0">
                    @csrf
                    <button type="submit"
                            onclick="return confirm('Yakin ingin mengajukan refund untuk pesanan #{{ $order->order_number }}?')"
                            class="inline-flex items-center justify-center gap-1.5 rounded-lg bg-amber-600 hover:bg-amber-700 text-white text-xs font-semibold px-4 py-2.5 transition">
                        <i class="bi bi-arrow-counterclockwise"></i>
                        <span>Ajukan Refund</span>
                    </button>
                </form>
            </div>
        @endif

        {{-- Stepper 5 Tahap Horizontal --}}
        <div class="pbi16-card p-5 sm:p-6 mb-5 overflow-x-auto">
            <div class="flex items-start justify-between gap-3 min-w-[560px] text-center">
                @foreach($steps as $st)
                    <div class="flex-1 flex flex-col items-center px-1">
                        @if($st['done'])
                            <div class="pbi16-step-circle pbi16-step-done">
                                <i class="bi bi-check-lg font-bold"></i>
                            </div>
                        @elseif($st['active'])
                            <div class="pbi16-step-circle pbi16-step-active">
                                <i class="bi {{ $st['icon'] }}"></i>
                            </div>
                        @else
                            <div class="pbi16-step-circle pbi16-step-pending">
                                <i class="bi {{ $st['icon'] }}"></i>
                            </div>
                        @endif

                        <p class="mt-2.5 text-xs sm:text-[13px] font-bold text-slate-900 leading-tight mb-0.5">
                            {{ $st['title'] }}
                        </p>
                        <p class="text-[11px] text-slate-400 leading-tight mb-0">
                            {{ $st['sub'] }}
                        </p>
                    </div>
                @endforeach
            </div>
        </div>

        {{-- Info Persiapan Hub (Saat pending / packed & belum dibatalkan/kedaluwarsa/refunded) --}}
        @if($isPreparing)
            <div id="hub-preparation-info" class="bg-sky-50/90 border border-sky-200/80 text-slate-700 rounded-2xl px-4 py-3.5 text-xs sm:text-sm mb-5">
                <span class="font-bold text-slate-900">Estimasi Persiapan di Hub:</span>
                <span>Komoditas segar Anda sedang disortir dan dikemas di Hub Pangandaran. Peta pelacakan dan info kurir akan muncul setelah kurir ditugaskan.</span>
            </div>
        @endif

        {{-- Peta Real-Time & Info Kurir (Saat assigned / picked_up / in_transit & belum dibatalkan/kedaluwarsa/refunded) --}}
        @if($isTrackable)
            <div id="live-map-container" class="pbi16-card p-5 sm:p-6 mb-5 space-y-4">
                <div class="flex items-center gap-2">
                    <i class="bi bi-geo-alt-fill pbi16-brand-teal text-base"></i>
                    <h2 class="text-base font-bold text-slate-900 mb-0">
                        Peta Pengiriman Real-Time (Hub Pangandaran &rarr; Rumah Anda)
                    </h2>
                </div>

                <div id="tracking-map"
                     class="w-full rounded-xl overflow-hidden border border-slate-200"
                     style="height: 360px; z-index: 1;"></div>

                @if($order->shipment && $order->shipment->kurirDetail)
                    <div id="courier-profile-card" class="pt-4 border-t border-slate-100 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                        <div class="flex items-center gap-3">
                            <div class="w-11 h-11 rounded-full pbi16-btn-teal flex items-center justify-center font-bold text-sm shrink-0">
                                {{ strtoupper(substr($order->shipment->kurirDetail->user->name ?? 'AK', 0, 2)) }}
                            </div>
                            <div>
                                <p class="text-sm font-bold text-slate-900 mb-0.5">
                                    <span id="courier-name">{{ $order->shipment->kurirDetail->user->name ?? 'Ahmad Kurir' }}</span>
                                </p>
                                <p class="text-xs text-slate-500 mb-0">
                                    Kendaraan: <span id="courier-vehicle">{{ $order->shipment->kurirDetail->vehicle_number ?? 'Motor Cold-Box' }}</span>
                                    &bull;
                                    Telepon: <span id="courier-phone">{{ $order->shipment->kurirDetail->phone_number ?? '-' }}</span>
                                </p>
                            </div>
                        </div>

                        @if(!empty($order->shipment->kurirDetail->phone_number))
                            <a href="tel:{{ preg_replace('/[^0-9+]/', '', $order->shipment->kurirDetail->phone_number) }}"
                               class="inline-flex items-center justify-center gap-2 rounded-lg pbi16-btn-teal text-xs font-semibold px-4 py-2.5 transition shrink-0">
                                <i class="bi bi-telephone-fill"></i>
                                <span>Hubungi Kurir</span>
                            </a>
                        @endif
                    </div>
                @endif
            </div>
        @endif

        {{-- Banner Bantuan & Bukti Serah Terima (Saat delivered) --}}
        @if($isDelivered)
            <div class="bg-white border border-emerald-300/90 rounded-2xl p-4 sm:px-5 mb-5 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                <div class="flex items-start sm:items-center gap-3">
                    <span class="w-9 h-9 rounded-full bg-emerald-50 text-emerald-600 flex items-center justify-center shrink-0">
                        <i class="bi bi-whatsapp text-base"></i>
                    </span>
                    <div>
                        <p class="text-sm font-bold text-slate-900 mb-0.5">Kamu merasa belum menerima pesanan?</p>
                        <p class="text-xs text-slate-500 mb-0">Tim Helpdesk HasilLaut siap membantu memverifikasi pengiriman pesanan kamu segera.</p>
                    </div>
                </div>
                <a href="https://wa.me/6281234567890"
                   target="_blank"
                   rel="noopener"
                   class="inline-flex items-center justify-center gap-1.5 rounded-lg bg-[#00c853] hover:bg-[#00b248] text-white text-xs font-semibold px-4 py-2.5 transition shrink-0">
                    <i class="bi bi-chat-dots-fill"></i>
                    <span>Hubungi Admin</span>
                </a>
            </div>
        @endif

        {{-- Dua Kolom Utama: Produk & Rincian Pembayaran --}}
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-5 mb-5">
            {{-- Kolom Kiri: Produk --}}
            <div class="lg:col-span-7 pbi16-card p-5 sm:p-6">
                <div class="flex items-center gap-2 mb-4">
                    <i class="bi bi-box-seam pbi16-brand-teal text-base"></i>
                    <h2 class="text-base font-bold text-slate-900 mb-0">
                        {{ $isDelivered ? 'Rincian Produk Diterima' : 'Produk dalam Pesanan Ini' }}
                    </h2>
                </div>

                <div class="flex flex-wrap items-center justify-between gap-2 bg-slate-50/90 border border-slate-100 rounded-xl px-3.5 py-2.5 text-xs text-slate-500 mb-4">
                    <span>No. Pesanan: <strong class="text-slate-800 font-semibold">#{{ $order->order_number }}</strong></span>
                    <span>Hub Asal: <strong class="text-slate-800 font-semibold">{{ $order->orderItems->first()?->product?->hub_name ?? 'HasilLaut Hub Pangandaran' }}</strong></span>
                </div>

                <div class="divide-y divide-slate-100">
                    @forelse($order->orderItems as $item)
                        @php
                            $rawImg = $item->product?->image ?? null;
                            $imgSrc = null;
                            if (!empty($rawImg)) {
                                $imgSrc = \Illuminate\Support\Str::startsWith($rawImg, ['http://', 'https://'])
                                    ? $rawImg
                                    : asset('storage/' . ltrim($rawImg, '/'));
                            }
                            $qtyLabel = rtrim(rtrim(number_format((float) ($item->quantity ?? 1), 2, ',', '.'), '0'), ',');
                            $lineSubtotal = (float) ($item->subtotal ?? (($item->price ?? 0) * ($item->quantity ?? 1)));
                        @endphp
                        <div class="py-3.5 flex items-center justify-between gap-4 first:pt-1 last:pb-1">
                            <div class="flex items-center gap-3.5 min-w-0">
                                @if($imgSrc)
                                    <img src="{{ $imgSrc }}"
                                         alt="{{ $item->product?->name ?? 'Produk Hasil Laut' }}"
                                         onerror="this.outerHTML='<div class=\'w-12 h-12 rounded-xl bg-slate-100 border border-slate-200 flex items-center justify-center text-slate-400 shrink-0\'><i class=\'bi bi-image text-lg\'></i></div>';"
                                         class="w-12 h-12 rounded-xl object-cover border border-slate-200 shrink-0">
                                @else
                                    <div class="w-12 h-12 rounded-xl bg-slate-100 border border-slate-200 flex items-center justify-center text-slate-400 shrink-0">
                                        <i class="bi bi-image text-lg"></i>
                                    </div>
                                @endif
                                <div class="min-w-0">
                                    <p class="text-sm font-bold text-slate-900 mb-0.5 truncate">
                                        {{ $item->product?->name ?? 'Produk Hasil Laut' }}
                                    </p>
                                    <p class="text-xs text-slate-400 mb-0">
                                        {{ $qtyLabel }} kg &bull; Fresh Cold Chain
                                    </p>
                                </div>
                            </div>
                            <p class="text-sm font-bold text-slate-900 whitespace-nowrap mb-0">
                                Rp {{ number_format($lineSubtotal, 0, ',', '.') }}
                            </p>
                        </div>
                    @empty
                        <p class="text-sm text-slate-400 py-2 mb-0">Rincian item pesanan tersedia pada ringkasan pembayaran.</p>
                    @endforelse
                </div>
            </div>

            {{-- Kolom Kanan: Rincian Pembayaran --}}
            <div class="lg:col-span-5 pbi16-card p-5 sm:p-6 h-fit">
                <div class="flex items-center gap-2 mb-4">
                    <i class="bi bi-receipt pbi16-brand-teal text-base"></i>
                    <h2 class="text-base font-bold text-slate-900 mb-0">
                        {{ $isDelivered ? 'Rincian Pembayaran (Lunas)' : 'Rincian Pembayaran & Metode' }}
                    </h2>
                </div>

                <dl class="space-y-3 text-xs sm:text-sm mb-0">
                    <div class="flex items-center justify-between gap-2">
                        <dt class="text-slate-400 font-normal">Metode Pembayaran</dt>
                        <dd class="font-bold text-slate-900 text-right mb-0">{{ $paymentMethodLabel }}</dd>
                    </div>
                    <div class="flex items-center justify-between gap-2">
                        <dt class="text-slate-400 font-normal">Status Pembayaran</dt>
                        <dd class="font-bold text-right mb-0 {{ $isDelivered ? 'text-emerald-600' : ($isClosedOrCancelled ? 'text-rose-600' : 'pbi16-brand-teal') }}">
                            @if($isDelivered)
                                <i class="bi bi-check-circle-fill mr-0.5"></i>
                            @endif
                            {{ $paymentStatusLabel }}
                        </dd>
                    </div>

                    <div class="border-t border-slate-100 pt-3 flex items-center justify-between">
                        <dt class="text-slate-400 font-normal">Subtotal Harga Barang</dt>
                        <dd class="text-slate-700 font-medium mb-0">Rp {{ number_format($subtotal, 0, ',', '.') }}</dd>
                    </div>
                    <div class="flex items-center justify-between">
                        <dt class="text-slate-400 font-normal">Ongkos Kirim Kurir Internal</dt>
                        <dd class="text-slate-700 font-medium mb-0">Rp {{ number_format($shippingCost, 0, ',', '.') }}</dd>
                    </div>
                    <div class="flex items-center justify-between">
                        <dt class="text-slate-400 font-normal">Biaya Layanan &amp; Penanganan</dt>
                        <dd class="text-slate-700 font-medium mb-0">Rp {{ number_format($serviceFee, 0, ',', '.') }}</dd>
                    </div>

                    <div class="border-t border-slate-200 pt-3.5 flex items-center justify-between">
                        <dt class="text-sm sm:text-base font-bold text-slate-900">Total Pembayaran</dt>
                        <dd class="text-base sm:text-lg font-extrabold mb-0" style="color: #0d4b52;">
                            Rp {{ number_format($totalAmount, 0, ',', '.') }}
                        </dd>
                    </div>
                </dl>
            </div>
        </div>

        {{-- Bukti Serah Terima (Saat delivered) --}}
        @if($isDelivered)
            <div id="proof-of-delivery-card" class="pbi16-card p-5 sm:p-6 mb-6">
                <h2 class="text-base font-bold text-slate-900 mb-3">Bukti Serah Terima Barang</h2>
                @if(!empty($order->shipment?->image))
                    @php
                        $proofSrc = \Illuminate\Support\Str::startsWith($order->shipment->image, ['http://', 'https://'])
                            ? $order->shipment->image
                            : asset('storage/' . ltrim($order->shipment->image, '/'));
                    @endphp
                    <img src="{{ $proofSrc }}"
                         alt="Bukti Serah Terima"
                         id="proof-image"
                         onerror="this.style.display='none';"
                         class="mx-auto rounded-xl max-h-72 object-cover border border-slate-200">
                @else
                    <p class="text-xs sm:text-sm text-slate-500 mb-0">Foto bukti serah terima telah tercatat pada pengiriman ini.</p>
                @endif
            </div>
        @endif

        {{-- Footer HASILLAUT seperti Referensi --}}
        <footer class="bg-white border-t border-slate-200/80 rounded-2xl px-6 sm:px-8 pt-10 pb-6 mt-8">
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-8 pb-8 border-b border-slate-100">
                <div class="lg:col-span-5 space-y-3">
                    <div class="flex items-center gap-2.5">
                        <img src="{{ asset('images/logo-hasillaut.png') }}"
                             alt="HASILLAUT"
                             onerror="this.style.display='none';"
                             class="h-8 w-auto object-contain">
                        <span class="text-lg font-extrabold tracking-tight text-slate-900">HASILLAUT</span>
                    </div>
                    <p class="text-xs text-slate-400 leading-relaxed max-w-xs mb-0">
                        Platform B2C penyedia hasil laut segar langsung dari nelayan pesisir Indonesia dengan jaminan kualitas rantai dingin dan harga yang adil.
                    </p>
                </div>

                <div class="lg:col-span-2 space-y-2.5">
                    <h3 class="text-xs font-bold text-slate-900 mb-3">Navigasi</h3>
                    <ul class="space-y-2 text-xs text-slate-400 list-none p-0 m-0">
                        <li><a href="{{ url('/') }}" class="hover:text-teal-800 transition">Tentang Kami</a></li>
                        <li><a href="{{ $katalogUrl }}" class="hover:text-teal-800 transition">Katalog Ikan</a></li>
                        <li><a href="{{ $katalogUrl }}" class="hover:text-teal-800 transition">Lokasi Hub</a></li>
                        <li><a href="{{ $ulasanUrl }}" class="hover:text-teal-800 transition">Kemitraan Nelayan</a></li>
                    </ul>
                </div>

                <div class="lg:col-span-3 space-y-2.5">
                    <h3 class="text-xs font-bold text-slate-900 mb-3">Layanan</h3>
                    <ul class="space-y-2 text-xs text-slate-400 list-none p-0 m-0">
                        <li><a href="{{ $pesananUrl }}" class="hover:text-teal-800 transition">Lacak Pengiriman</a></li>
                        <li><a href="{{ $pesananUrl }}" class="hover:text-teal-800 transition">Metode Pembayaran &amp; COD</a></li>
                        <li><a href="{{ $ulasanUrl }}" class="hover:text-teal-800 transition">Garansi Kesegaran</a></li>
                        <li><a href="{{ $profilUrl }}" class="hover:text-teal-800 transition">Bantuan &amp; FAQ</a></li>
                    </ul>
                </div>

                <div class="lg:col-span-2 space-y-2.5">
                    <h3 class="text-xs font-bold text-slate-900 mb-3">Legal</h3>
                    <ul class="space-y-2 text-xs text-slate-400 list-none p-0 m-0">
                        <li><a href="{{ url('/') }}" class="hover:text-teal-800 transition">Kebijakan Privasi</a></li>
                        <li><a href="{{ url('/') }}" class="hover:text-teal-800 transition">Syarat &amp; Ketentuan</a></li>
                        <li><a href="https://wa.me/6281234567890" target="_blank" rel="noopener" class="hover:text-teal-800 transition">Kontak Kami</a></li>
                    </ul>
                </div>
            </div>

            <div class="pt-5 flex flex-col sm:flex-row items-center justify-between gap-3 text-[11px] text-slate-400">
                <span>&copy; {{ date('Y') }} HASILLAUT. Seluruh hak cipta dilindungi.</span>
                <div class="flex flex-wrap items-center gap-4">
                    <span class="inline-flex items-center gap-1.5">
                        <i class="bi bi-envelope"></i> info@hasillaut.id
                    </span>
                    <span class="inline-flex items-center gap-1.5">
                        <i class="bi bi-telephone"></i> +62 812-3456-7890
                    </span>
                </div>
            </div>
        </footer>

    </div>
</div>

@if($isTrackable)
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const mapEl = document.getElementById('tracking-map');
            if (!mapEl || typeof L === 'undefined') return;

            const buyerLat = {{ (float) ($order->pembeliDetail->latitude ?? -7.6845) }};
            const buyerLng = {{ (float) ($order->pembeliDetail->longitude ?? 108.6500) }};
            const kurirLat = {{ (float) ($order->kurir_latitude ?? -7.6900) }};
            const kurirLng = {{ (float) ($order->kurir_longitude ?? 108.6550) }};

            const map = L.map('tracking-map').setView([kurirLat, kurirLng], 14);
            L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                attribution: '&copy; OpenStreetMap contributors'
            }).addTo(map);

            L.marker([buyerLat, buyerLng]).addTo(map).bindPopup('Lokasi Tujuan Pembeli');
            const kurirMarker = L.marker([kurirLat, kurirLng]).addTo(map)
                .bindPopup('Posisi Kurir Saat Ini')
                .openPopup();

            @if(\Illuminate\Support\Facades\Route::has('buyer.orders.live'))
            setInterval(async () => {
                try {
                    const res = await fetch("{{ route('buyer.orders.live', $order->id_orders) }}");
                    if (!res.ok) return;
                    const data = await res.json();

                    if (data.kurir_latitude && data.kurir_longitude) {
                        kurirMarker.setLatLng([data.kurir_latitude, data.kurir_longitude]);
                    }
                    if (data.status === 'delivered') {
                        window.location.reload();
                    }
                } catch (err) {
                    console.error('Gagal memperbarui lokasi kurir:', err);
                }
            }, 5000);
            @endif
        });
    </script>
@endif
@endsection