<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Detail Riwayat Penugasan — HasilLaut</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
</head>
<body class="bg-slate-50 text-slate-800 antialiased pb-20 md:pb-0">
@php
    $order = $shipment->order;
    $orderNumber = optional($order)->order_number ?: '#ORD-' . optional($order)->id_orders;
    $buyerName = optional(optional($order)->pembeliDetail)->name
        ?? optional(optional($order)->user)->name
        ?? 'Pembeli';
    $buyerPhone = optional(optional($order)->pembeliDetail)->phone
        ?? optional(optional($order)->user)->phone
        ?? '-';
    $buyerAddress = optional(optional($order)->pembeliDetail)->address ?? '-';
    $paymentMethod = optional(optional($order)->payment)->payment_method ?? 'COD';
    $paymentStatus = optional(optional($order)->payment)->status ?? '-';
    $totalAmount = (float) (optional($order)->total_amount ?? 0);
    $shippingCost = (float) (optional($order)->shipping_cost ?? 0);
    $subtotalAmount = (float) (optional($order)->subtotal_amount ?? 0);
    $displayStatus = !empty($isReassignedFromCourier) ? 'DIALIHKAN' : strtoupper($shipment->status);
@endphp

<div class="min-h-screen flex">
    <!-- Sidebar Kurir (Desktop) -->
    @include('partials.sidebar-kurir')

    <!-- Wrapper Konten -->
    <div id="kurir-main-wrapper" class="flex-1 flex flex-col min-w-0">
        <!-- Navbar Kurir -->
        @include('partials.navbar-kurir')

        <main class="p-4 sm:p-6 space-y-5 max-w-6xl w-full mx-auto">
            <!-- Header Detail -->
            <div class="flex flex-wrap items-center justify-between gap-3 bg-white border border-slate-200 rounded-xl px-4 sm:px-6 py-4">
                <div>
                    <div class="flex flex-wrap items-center gap-2.5">
                        <h1 class="text-lg sm:text-xl font-bold text-slate-900">Detail Riwayat {{ $orderNumber }}</h1>
                        <span class="px-2.5 py-1 rounded-full text-xs font-semibold {{ !empty($isReassignedFromCourier) ? 'bg-rose-50 text-rose-700 border border-rose-200' : 'bg-teal-50 text-teal-800 border border-teal-200' }}">
                            {{ $displayStatus }}
                        </span>
                    </div>
                    <p class="text-xs text-slate-500 mt-1">
                        ID Pengiriman #{{ $shipment->id_shipment }} • Kurir: {{ optional($kurirDetail->user)->name ?? 'Kurir' }}
                    </p>
                </div>

                <a href="{{ route('kurir.riwayat') }}"
                   class="inline-flex items-center px-3.5 py-2 rounded-lg border border-slate-300 bg-white text-xs sm:text-sm font-semibold text-slate-700 hover:bg-slate-50 transition">
                    Kembali ke Riwayat
                </a>
            </div>

            @if(!empty($isReassignedFromCourier))
                <div class="rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-700">
                    Penugasan pengiriman untuk pesanan ini telah dialihkan ke kurir lain oleh Admin Hub.
                </div>
            @endif

            <div class="grid grid-cols-1 lg:grid-cols-3 gap-5">
                <!-- Kolom Kiri: Penerima & Item Pesanan -->
                <div class="lg:col-span-2 space-y-5">
                    <div class="bg-white border border-slate-200 rounded-xl p-4 sm:p-6 space-y-4">
                        <h2 class="text-xs font-bold uppercase tracking-wider text-slate-500">Informasi Penerima & Tujuan</h2>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-sm">
                            <div>
                                <p class="text-xs text-slate-400">Nama Penerima</p>
                                <p class="font-semibold text-slate-900 mt-0.5">{{ $buyerName }}</p>
                            </div>
                            <div>
                                <p class="text-xs text-slate-400">Nomor Telepon</p>
                                <p class="font-semibold text-slate-900 mt-0.5">{{ $buyerPhone }}</p>
                            </div>
                            <div class="sm:col-span-2">
                                <p class="text-xs text-slate-400">Alamat Pengiriman</p>
                                <p class="font-medium text-slate-800 mt-0.5">{{ $buyerAddress }}</p>
                            </div>
                        </div>
                    </div>

                    <div class="bg-white border border-slate-200 rounded-xl overflow-hidden">
                        <div class="px-4 sm:px-6 py-4 border-b border-slate-100">
                            <h2 class="text-xs font-bold uppercase tracking-wider text-slate-500">Rincian Item Pesanan</h2>
                        </div>

                        <div class="divide-y divide-slate-100 text-sm">
                            @forelse(optional($order)->orderItems ?? [] as $detailItem)
                                @php
                                    $productName = optional($detailItem->product)->name
                                        ?? optional($detailItem->product)->nama_produk
                                        ?? 'Produk #' . $detailItem->product_id_product;
                                    $qty = (float) ($detailItem->quantity ?? 0);
                                    $price = (float) ($detailItem->price ?? 0);
                                @endphp
                                <div class="px-4 sm:px-6 py-3.5 flex items-center justify-between gap-4">
                                    <div>
                                        <p class="font-semibold text-slate-800">{{ $productName }}</p>
                                        <p class="text-xs text-slate-500">
                                            {{ rtrim(rtrim(number_format($qty, 2, ',', '.'), '0'), ',') }} × Rp {{ number_format($price, 0, ',', '.') }}
                                        </p>
                                    </div>
                                    <p class="font-semibold text-slate-900 shrink-0">
                                        Rp {{ number_format($qty * $price, 0, ',', '.') }}
                                    </p>
                                </div>
                            @empty
                                <div class="px-4 sm:px-6 py-6 text-sm text-slate-500">
                                    Tidak ada rincian item tercatat pada pesanan ini.
                                </div>
                            @endforelse
                        </div>

                        <div class="bg-slate-50 px-4 sm:px-6 py-4 border-t border-slate-200 space-y-1.5 text-sm">
                            <div class="flex justify-between text-slate-600">
                                <span>Subtotal Produk</span>
                                <span>Rp {{ number_format($subtotalAmount, 0, ',', '.') }}</span>
                            </div>
                            <div class="flex justify-between text-slate-600">
                                <span>Ongkos Kirim</span>
                                <span>Rp {{ number_format($shippingCost, 0, ',', '.') }}</span>
                            </div>
                            <div class="flex justify-between font-bold text-slate-900 pt-2 border-t border-slate-200">
                                <span>Total ({{ strtoupper($paymentMethod) }} • {{ strtoupper($paymentStatus) }})</span>
                                <span>Rp {{ number_format($totalAmount, 0, ',', '.') }}</span>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Kolom Kanan: Linimasa & Bukti Pengiriman -->
                <div class="space-y-5">
                    <div class="bg-white border border-slate-200 rounded-xl p-4 sm:p-6 space-y-4">
                        <h2 class="text-xs font-bold uppercase tracking-wider text-slate-500">Linimasa Pengiriman</h2>
                        <div class="space-y-3 text-sm">
                            <div class="border-l-2 border-teal-600 pl-3">
                                <p class="text-xs text-slate-400">Waktu Penugasan</p>
                                <p class="font-semibold text-slate-800">
                                    {{ optional($shipment->assigned_at)?->format('d M Y, H:i') ?? '-' }}
                                </p>
                            </div>
                            <div class="border-l-2 border-sky-600 pl-3">
                                <p class="text-xs text-slate-400">Waktu Penjemputan</p>
                                <p class="font-semibold text-slate-800">
                                    {{ optional($shipment->picked_up_at)?->format('d M Y, H:i') ?? '-' }}
                                </p>
                            </div>
                            <div class="border-l-2 border-emerald-600 pl-3">
                                <p class="text-xs text-slate-400">Waktu Selesai / Diterima</p>
                                <p class="font-semibold text-slate-800">
                                    {{ optional($shipment->delivered_at)?->format('d M Y, H:i') ?? '-' }}
                                </p>
                            </div>
                        </div>
                    </div>

                    <div class="bg-white border border-slate-200 rounded-xl p-4 sm:p-6 space-y-3">
                        <h2 class="text-xs font-bold uppercase tracking-wider text-slate-500">Bukti Pengiriman</h2>
                        @if(!empty($shipment->image))
                            <img
                                src="{{ asset('storage/' . ltrim($shipment->image, '/')) }}"
                                alt="Bukti Pengiriman {{ $orderNumber }}"
                                class="w-full h-52 object-cover rounded-lg border border-slate-200"
                            >
                        @else
                            <p class="text-xs text-slate-500">Belum ada foto bukti pengiriman yang tersimpan.</p>
                        @endif
                    </div>
                </div>
            </div>
        </main>
    </div>
</div>

<!-- Bottom Navigation Bar (Khusus Handphone) -->
<nav class="md:hidden fixed bottom-0 inset-x-0 bg-white border-t border-slate-200 px-2 py-1.5 flex items-center justify-around z-40">
    <a href="{{ route('kurir.tugas') }}" class="flex flex-col items-center py-1 px-3 text-xs text-slate-500 hover:text-teal-800">
        <span>Tugas</span>
    </a>
    <a href="{{ route('kurir.riwayat') }}" class="flex flex-col items-center py-1 px-3 text-xs font-semibold text-teal-800">
        <span>Riwayat</span>
    </a>
</nav>
</body>
</html>