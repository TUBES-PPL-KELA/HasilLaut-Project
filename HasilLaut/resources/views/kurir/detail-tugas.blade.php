@extends('layouts.kurir')

@section('title', 'Detail Tugas #' . $order->order_number . ' - HasilLaut')

@section('breadcrumb')
    <a href="{{ route('kurir.tugas') }}" class="font-bold text-[#114b4f] hover:underline">Tugas Pengiriman</a>
    <span class="text-slate-400">&rsaquo;</span>
    <span class="text-slate-500 font-medium">Detail Tugas #{{ $order->order_number }}</span>
@endsection

@push('styles')
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
<style>
    #delivery-map {
        position: relative;
        z-index: 0;
        isolation: isolate;
    }
    #delivery-map .leaflet-pane,
    #delivery-map .leaflet-top,
    #delivery-map .leaflet-bottom {
        z-index: 1 !important;
    }
</style>
@endpush

@section('content')
@php
    $shipStatus = optional($shipment)->status;
    $statusLabel = match ($shipStatus) {
        'assigned'  => 'Menunggu Kurir (Siap Diambil)',
        'picked_up' => 'Dalam Perjalanan ke Lokasi',
        'delivered' => 'Pesanan Telah Sampai (Selesai)',
        default     => $order->status_pesanan ?? 'Menunggu Kurir',
    };

    $canContactWa = $canContactWa ?? (!empty($waPhone) && in_array($shipStatus, ['assigned', 'picked_up'], true));
    $waUrl = $waUrl ?? ($canContactWa
        ? 'https://wa.me/' . $waPhone . '?text=' . rawurlencode('Halo Kak ' . ($order->user->name ?? 'Pembeli') . ', saya kurir HasilLaut sedang mengantar pesanan #' . $order->order_number . ' ke lokasi Anda.')
        : null);
    $rawPhoneValue = $rawPhone ?? ($pembeliDetail->phone_number ?? optional($order->user)->phone_number ?? null);
    $telDigits = $rawPhoneValue ? preg_replace('/[^0-9+]/', '', trim($rawPhoneValue)) : '';
    $telUrl = $telUrl ?? ($telDigits !== '' ? 'tel:' . $telDigits : null);
@endphp

<div class="space-y-6 min-w-0">

    {{-- Notifikasi Sukses / Error --}}
    @if(session('success'))
        <div class="p-4 bg-emerald-50 border border-emerald-200 text-emerald-800 rounded-2xl text-sm font-medium">
            ✅ {{ session('success') }}
        </div>
    @endif

    @if(session('error'))
        <div class="p-4 bg-rose-50 border border-rose-200 text-rose-800 rounded-2xl text-sm font-medium">
            ⚠️ {{ session('error') }}
        </div>
    @endif

    @if ($errors->any())
        <div class="p-4 bg-rose-50 border border-rose-200 text-rose-800 rounded-2xl text-sm font-medium">
            <ul class="list-disc list-inside space-y-1">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    {{-- Grid Utama 2 Kolom sesuai Desain --}}
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">

        {{-- ================= KOLOM KIRI (7 Kolom) ================= --}}
        <div class="lg:col-span-7 space-y-6 min-w-0">

            {{-- 1. Kartu Navigasi Peta Rute --}}
            <div id="navigasi-peta" class="bg-white rounded-2xl border border-slate-200/80 p-6 shadow-sm scroll-mt-20 min-w-0">
                <div class="flex flex-wrap items-center justify-between gap-3 mb-4">
                    <div class="flex items-center gap-2">
                        <i class="bi bi-map text-[#114b4f] text-lg"></i>
                        <h2 class="font-bold text-slate-900 text-base">Navigasi Peta Rute</h2>
                    </div>

                    {{-- Tombol Pintasan Integrasi Google Maps --}}
                    <a href="{{ $googleMapsUrl }}"
                       target="_blank"
                       rel="noopener noreferrer"
                       id="btn-google-maps"
                       class="inline-flex items-center gap-2 px-3.5 py-2 bg-[#114b4f] hover:bg-[#0c373a] text-white text-xs font-semibold rounded-xl transition shadow-sm shrink-0">
                        <i class="bi bi-geo-alt-fill"></i>
                        Buka Rute di Google Maps
                    </a>
                </div>

                {{-- Peta Interaktif Leaflet --}}
                <div id="delivery-map" class="w-full h-72 rounded-xl border border-slate-200 overflow-hidden"></div>

                <div class="mt-3 flex flex-wrap items-center justify-between text-[11px] text-slate-500 gap-2">
                    <span>📍 Titik Asal: <strong>{{ $hubLocation['name'] }}</strong></span>
                    <span>🏁 Koordinat Tujuan: <strong>{{ number_format($destLat, 6) }}, {{ number_format($destLng, 6) }}</strong></span>
                </div>
            </div>

            {{-- 2. Kartu Informasi Kontak & Catatan --}}
            <div class="bg-white rounded-2xl border border-slate-200/80 p-6 shadow-sm space-y-4 min-w-0">
                <div class="flex items-center gap-2">
                    <i class="bi bi-person-lines-fill text-[#114b4f] text-lg"></i>
                    <h2 class="font-bold text-slate-900 text-base">Informasi Kontak & Catatan</h2>
                </div>

                <div class="bg-slate-50/90 border border-slate-200/70 rounded-2xl p-5 space-y-2.5">
                    <h3 class="font-bold text-slate-900 text-sm">
                        {{ $order->user->name ?? 'Pembeli' }}
                    </h3>

                    <p class="text-xs text-slate-600 leading-relaxed break-words">
                        <strong class="text-slate-800">Alamat Tujuan:</strong>
                        {{ $pembeliDetail->address ?? ($order->shipping_address ?? 'Alamat tujuan belum tersedia') }}
                    </p>

                    <p class="text-xs text-slate-600 break-words">
                        <strong class="text-slate-800">No. Telepon:</strong>
                        {{ $rawPhoneValue ?: 'Belum diisi' }}
                    </p>

                    {{-- Box Catatan dari Pembeli --}}
                    <div class="mt-3 bg-amber-50 border border-amber-200/90 rounded-xl p-3.5 flex items-start gap-2.5 text-xs text-amber-900">
                        <i class="bi bi-sticky-fill text-amber-600 mt-0.5 shrink-0"></i>
                        <p class="leading-relaxed break-words">
                            <strong>Catatan dari Pembeli:</strong>
                            {{ $order->notes ?? 'Tidak ada catatan tambahan dari pembeli.' }}
                        </p>
                    </div>
                </div>

                {{-- Akses Komunikasi WhatsApp Pembeli (PBI-21) --}}
                @if(in_array($shipStatus, ['assigned', 'picked_up'], true))
                    @if($canContactWa && $waUrl)
                        <a href="{{ $waUrl }}"
                           target="_blank"
                           rel="noopener noreferrer"
                           id="btn-contact-wa"
                           class="w-full py-3 px-4 bg-[#10b981] hover:bg-[#059669] text-white font-semibold text-xs sm:text-sm rounded-xl transition shadow-sm flex items-center justify-center gap-2">
                            <i class="bi bi-whatsapp text-base"></i>
                            Hubungi Pembeli via WhatsApp
                        </a>
                    @else
                        <div class="space-y-2.5">
                            <button type="button"
                                    disabled
                                    id="btn-contact-wa-disabled"
                                    class="w-full py-3 px-4 bg-slate-200 text-slate-500 font-semibold text-xs sm:text-sm rounded-xl flex items-center justify-center gap-2 cursor-not-allowed">
                                <i class="bi bi-whatsapp text-base"></i>
                                Hubungi Pembeli via WhatsApp
                            </button>

                            <div class="bg-amber-50 border border-amber-200 text-amber-900 rounded-xl p-3 text-xs space-y-2">
                                <p class="font-medium">
                                    ⚠️ Nomor WhatsApp pembeli belum diisi atau formatnya tidak valid.
                                </p>
                                @if($telUrl)
                                    <a href="{{ $telUrl }}"
                                       id="btn-call-phone"
                                       class="inline-flex items-center gap-1.5 px-3 py-1.5 bg-white hover:bg-amber-100 border border-amber-300 text-amber-900 font-semibold rounded-lg transition">
                                        <i class="bi bi-telephone-fill"></i>
                                        Panggilan Telepon Reguler ({{ $rawPhoneValue }})
                                    </a>
                                @endif
                            </div>
                        </div>
                    @endif
                @endif
            </div>

        </div>

        {{-- ================= KOLOM KANAN (5 Kolom) ================= --}}
        <div class="lg:col-span-5 space-y-6 min-w-0">

            {{-- 3. Kartu Perbarui Status Serah Terima (PBI-20) --}}
            <div id="konfirmasi-serah-terima" class="bg-white rounded-2xl border border-slate-200/80 p-6 shadow-sm space-y-4 scroll-mt-20 min-w-0">
                <div class="flex items-center justify-between gap-2">
                    <div class="flex items-center gap-2">
                        <i class="bi bi-clipboard-check text-[#114b4f] text-lg"></i>
                        <h2 class="font-bold text-slate-900 text-base">Perbarui Status Serah Terima</h2>
                    </div>
                </div>

                <div class="bg-[#edf6f5] border border-[#d6ebe9] rounded-2xl p-4 space-y-3">
                    <p class="text-xs font-bold text-[#114b4f]">
                        Status: {{ $statusLabel }}
                    </p>

                    {{-- Riwayat Waktu Perubahan Status --}}
                    <div class="bg-white/90 rounded-xl p-3 space-y-1.5 text-[11px] text-slate-600 border border-[#d6ebe9]">
                        <div class="flex justify-between gap-2">
                            <span>Ditugaskan Admin:</span>
                            <strong class="text-slate-800 text-right">
                                {{ optional($shipment->assigned_at)?->format('d M Y, H:i') ? $shipment->assigned_at->format('d M Y, H:i') . ' WIB' : '-' }}
                            </strong>
                        </div>
                        <div class="flex justify-between gap-2">
                            <span>Sedang Dikirim:</span>
                            <strong class="text-slate-800 text-right">
                                {{ optional($shipment->picked_up_at)?->format('d M Y, H:i') ? $shipment->picked_up_at->format('d M Y, H:i') . ' WIB' : 'Belum dikonfirmasi' }}
                            </strong>
                        </div>
                        <div class="flex justify-between gap-2">
                            <span>Pesanan Telah Sampai:</span>
                            <strong class="text-slate-800 text-right">
                                {{ optional($shipment->delivered_at)?->format('d M Y, H:i') ? $shipment->delivered_at->format('d M Y, H:i') . ' WIB' : 'Belum selesai' }}
                            </strong>
                        </div>
                    </div>

                    {{-- Tahap 1: Konfirmasi Sedang Dikirim --}}
                    @if($shipStatus === 'assigned')
                        <form action="{{ route('kurir.tugas.update-status', $order->id_orders) }}" method="POST">
                            @csrf
                            <input type="hidden" name="action_status" value="dikirim">
                            <button type="submit"
                                    class="w-full py-3 px-4 bg-[#1b4d4e] hover:bg-[#133839] text-white font-semibold text-xs sm:text-sm rounded-xl transition flex items-center justify-center gap-2 shadow-sm cursor-pointer">
                                <i class="bi bi-truck"></i>
                                1. Konfirmasi "Pesanan Dikirim"
                            </button>
                        </form>
                    @else
                        <div class="w-full py-2.5 px-4 bg-emerald-100/80 text-emerald-800 font-semibold text-xs rounded-xl flex items-center justify-center gap-2">
                            <i class="bi bi-check-circle-fill"></i>
                            1. Pesanan Dikirim (Terkonfirmasi)
                        </div>
                    @endif

                    {{-- Tahap 2: Unggah Foto PoD (Kamera HP / Galeri) & Konfirmasi Pesanan Telah Sampai --}}
                    @if($shipStatus === 'picked_up')
                        <form action="{{ route('kurir.tugas.update-status', $order->id_orders) }}" method="POST" enctype="multipart/form-data" class="space-y-3">
                            @csrf
                            <input type="hidden" name="action_status" value="sampai">

                            <label for="pod_photo"
                                   class="block w-full bg-white border-2 border-dashed border-slate-300 hover:border-[#114b4f] rounded-xl p-4 text-center cursor-pointer transition">
                                <i class="bi bi-camera text-slate-500 text-xl block mb-1"></i>
                                <span id="pod-filename" class="block text-xs font-bold text-slate-700">
                                    Unggah Foto Bukti Terima (PoD)
                                </span>
                                <span class="block text-[11px] text-slate-400 mt-0.5">
                                    Foto paket di lokasi sebelum diserahkan (JPG/PNG, maks 2 MB)
                                </span>
                                <input type="file"
                                       id="pod_photo"
                                       name="pod_photo"
                                       accept="image/*"
                                       capture="environment"
                                       class="hidden"
                                       onchange="previewPodPhoto(this)">
                            </label>

                            <div id="pod-preview-wrap" class="hidden">
                                <p class="text-[11px] font-semibold text-slate-600 mb-1">Pratinjau Foto Bukti Terima:</p>
                                <img id="pod-preview-img"
                                     src=""
                                     alt="Pratinjau PoD"
                                     class="w-full max-h-48 object-cover rounded-xl border border-slate-200">
                            </div>

                            <button type="submit"
                                    class="w-full py-3 px-4 bg-[#10b981] hover:bg-[#059669] text-white font-semibold text-xs sm:text-sm rounded-xl transition flex items-center justify-center gap-2 shadow-sm cursor-pointer">
                                <i class="bi bi-check2-square"></i>
                                2. Konfirmasi "Pesanan Sudah Sampai"
                            </button>
                        </form>
                    @elseif($shipStatus === 'assigned')
                        <button type="button"
                                disabled
                                class="w-full py-2.5 px-4 bg-slate-200 text-slate-500 font-semibold text-xs rounded-xl flex items-center justify-center gap-2 cursor-not-allowed">
                            <i class="bi bi-lock"></i>
                            2. Konfirmasi "Pesanan Sudah Sampai" (Selesaikan Tahap 1 dulu)
                        </button>
                    @else
                        <div class="w-full py-2.5 px-4 bg-emerald-600 text-white font-semibold text-xs rounded-xl flex items-center justify-center gap-2">
                            <i class="bi bi-patch-check-fill"></i>
                            2. Pesanan Sudah Sampai (Serah Terima Selesai)
                        </div>

                        @if($shipment->image)
                            <div class="pt-2">
                                <p class="text-[11px] font-semibold text-slate-600 mb-1.5">Foto Bukti Serah Terima (PoD):</p>
                                <img src="{{ asset('storage/' . $shipment->image) }}"
                                     alt="Bukti Serah Terima"
                                     class="w-full max-h-48 object-cover rounded-xl border border-slate-200">
                            </div>
                        @endif
                    @endif
                </div>
            </div>

            {{-- 4. Kartu Rincian Pesanan --}}
            <div class="bg-white rounded-2xl border border-slate-200/80 p-6 shadow-sm space-y-4 min-w-0">
                <div class="flex items-center gap-2">
                    <i class="bi bi-receipt text-[#114b4f] text-lg"></i>
                    <h2 class="font-bold text-slate-900 text-base">Rincian Pesanan #{{ $order->order_number }}</h2>
                </div>

                <div class="divide-y divide-slate-100 text-xs">
                    {{-- Daftar Produk yang Dipesan --}}
                    <div class="space-y-2.5 pb-3">
                        @foreach($order->orderItems as $item)
                            <div class="flex items-center justify-between gap-3 text-slate-600">
                                <span>
                                    {{ $item->product->name ?? 'Produk Hasil Laut' }}
                                    ({{ rtrim(rtrim(number_format($item->quantity, 2, ',', '.'), '0'), ',') }} kg)
                                </span>
                                <span class="font-medium text-slate-800 shrink-0">
                                    Rp {{ number_format($item->price * $item->quantity, 0, ',', '.') }}
                                </span>
                            </div>
                        @endforeach

                        <div class="flex items-center justify-between gap-3 text-slate-600">
                            <span>Ongkos Kirim Kurir Internal</span>
                            <span class="font-medium text-slate-800 shrink-0">
                                Rp {{ number_format($order->shipping_cost ?? 15000, 0, ',', '.') }}
                            </span>
                        </div>

                        @php
                            $serviceFee = max(0, ($order->total_amount ?? 0) - ($order->subtotal_amount ?? 0) - ($order->shipping_cost ?? 0));
                        @endphp
                        <div class="flex items-center justify-between gap-3 text-slate-600">
                            <span>Biaya Layanan & Penanganan</span>
                            <span class="font-medium text-slate-800 shrink-0">
                                Rp {{ number_format($serviceFee, 0, ',', '.') }}
                            </span>
                        </div>
                    </div>

                    {{-- Total Tagihan --}}
                    <div class="pt-3.5 flex items-center justify-between gap-3">
                        <span class="font-bold text-sm text-slate-900">
                            Total Tagihan ({{ $order->payment->payment_method ?? 'COD' }})
                        </span>
                        <span class="font-extrabold text-base text-[#114b4f] shrink-0">
                            Rp {{ number_format($order->total_amount, 0, ',', '.') }}
                        </span>
                    </div>
                </div>
            </div>

        </div>
    </div>
</div>
@endsection

@push('scripts')
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script>
    document.addEventListener("DOMContentLoaded", function () {
        const hubLat = {{ $hubLocation['lat'] }};
        const hubLng = {{ $hubLocation['lng'] }};
        const destLat = {{ $destLat }};
        const destLng = {{ $destLng }};
        const buyerName = @json($order->user->name ?? 'Pembeli');
        const buyerAddress = @json($pembeliDetail->address ?? ($order->shipping_address ?? 'Lokasi Tujuan'));

        const map = L.map('delivery-map');

        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            maxZoom: 19,
            attribution: '&copy; OpenStreetMap'
        }).addTo(map);

        L.marker([hubLat, hubLng])
            .addTo(map)
            .bindPopup(@json('<strong>' . $hubLocation['name'] . '</strong><br>Titik Keberangkatan Kurir'));

        L.marker([destLat, destLng])
            .addTo(map)
            .bindPopup('<strong>Tujuan: ' + buyerName + '</strong><br>' + buyerAddress)
            .openPopup();

        const routeLine = L.polyline([
            [hubLat, hubLng],
            [destLat, destLng]
        ], {
            color: '#114b4f',
            weight: 4,
            opacity: 0.85
        }).addTo(map);

        map.fitBounds(routeLine.getBounds(), { padding: [40, 40] });

        setTimeout(() => map.invalidateSize(), 200);
    });

    function previewPodPhoto(input) {
        const file = input.files && input.files[0];
        const label = document.getElementById('pod-filename');
        const wrap = document.getElementById('pod-preview-wrap');
        const img = document.getElementById('pod-preview-img');

        if (!file) return;
        if (label) label.innerText = file.name;

        if (wrap && img) {
            const reader = new FileReader();
            reader.onload = function (e) {
                img.src = e.target.result;
                wrap.classList.remove('hidden');
            };
            reader.readAsDataURL(file);
        }
    }
</script>
<script>
    document.addEventListener('DOMContentLoaded', () => {
        if (window.location.hash) {
            const target = document.querySelector(window.location.hash);
            if (target) {
                setTimeout(() => {
                    target.scrollIntoView({ behavior: 'smooth', block: 'start' });
                    target.classList.add('ring-2', 'ring-[#114b4f]/40');
                    setTimeout(() => target.classList.remove('ring-2', 'ring-[#114b4f]/40'), 2000);
                }, 150);
            }
        }
    });
</script>
@endpush