@extends('layouts.kurir')

@section('title', 'Detail Tugas #' . $order->order_number . ' - HasilLaut')

@section('breadcrumb')
    <a href="{{ route('kurir.tugas') }}" class="font-bold text-[#114b4f] hover:underline">Tugas Pengiriman</a>
    <span class="text-slate-400">&rsaquo;</span>
    <span class="text-slate-500 font-medium">Detail Tugas #{{ $order->order_number }}</span>
@endsection

@push('styles')
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
@endpush

@section('content')
<div class="space-y-6">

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

    {{-- Grid Utama 2 Kolom sesuai Desain Figma --}}
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">

        {{-- ================= KOLOM KIRI (7 Kolom) ================= --}}
        <div class="lg:col-span-7 space-y-6">

            {{-- 1. Kartu Navigasi Peta Rute --}}
             <div id="navigasi-peta" class="bg-white rounded-2xl border border-slate-200/80 p-6 shadow-sm scroll-mt-20">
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
                       class="inline-flex items-center gap-2 px-3.5 py-2 bg-[#114b4f] hover:bg-[#0c373a] text-white text-xs font-semibold rounded-xl transition shadow-sm">
                        <i class="bi bi-geo-alt-fill"></i>
                        Buka Rute di Google Maps
                    </a>
                </div>

                {{-- Peta Interaktif Leaflet --}}
                <div id="delivery-map" class="w-full h-72 rounded-xl border border-slate-200 z-10"></div>

                <div class="mt-3 flex flex-wrap items-center justify-between text-[11px] text-slate-500 gap-2">
                    <span>📍 Titik Asal: <strong>{{ $hubLocation['name'] }}</strong></span>
                    <span>🏁 Koordinat Tujuan: <strong>{{ number_format($destLat, 6) }}, {{ number_format($destLng, 6) }}</strong></span>
                </div>
            </div>

            {{-- 2. Kartu Informasi Kontak & Catatan --}}
            <div class="bg-white rounded-2xl border border-slate-200/80 p-6 shadow-sm space-y-4">
                <div class="flex items-center gap-2">
                    <i class="bi bi-person-lines-fill text-[#114b4f] text-lg"></i>
                    <h2 class="font-bold text-slate-900 text-base">Informasi Kontak & Catatan</h2>
                </div>

                <div class="bg-slate-50/80 border border-slate-100 rounded-2xl p-5 space-y-2.5">
                    <h3 class="font-bold text-slate-900 text-sm">
                        {{ $order->user->name ?? 'Hilya Shafwa Najla Abadi' }}
                    </h3>

                    <p class="text-xs text-slate-600 leading-relaxed">
                        <strong class="text-slate-800">Alamat Tujuan:</strong>
                        {{ $pembeliDetail->address ?? 'Jl. Pantai Pangandaran No. 12, RT 02 / RW 05, Pangandaran' }}
                    </p>

                    <p class="text-xs text-slate-600">
                        <strong class="text-slate-800">No. Telepon:</strong>
                        {{ $pembeliDetail->phone_number ?? '+62 812-3456-7890' }}
                    </p>

                    {{-- Box Catatan dari Pembeli --}}
                    <div class="mt-3 bg-amber-50 border border-amber-200 rounded-xl p-3.5 flex items-start gap-2.5 text-xs text-amber-900">
                        <i class="bi bi-sticky-fill text-amber-600 mt-0.5"></i>
                        <p class="leading-relaxed">
                            <strong>Catatan dari Pembeli:</strong>
                            {{ $order->notes ?? 'Tolong letakkan paket di dekat pagar / bel rumah ditekan dua kali ya kak. Terima kasih!' }}
                        </p>
                    </div>
                </div>

                {{-- Tombol Hubungi Pembeli via WhatsApp --}}
                <a href="https://wa.me/{{ $waPhone }}?text={{ urlencode('Halo Kak ' . ($order->user->name ?? 'Pembeli') . ', saya kurir HasilLaut sedang mengantar pesanan #' . $order->order_number . ' ke lokasi Anda.') }}"
                   target="_blank"
                   rel="noopener noreferrer"
                   class="w-full py-3 px-4 bg-[#10b981] hover:bg-[#059669] text-white font-semibold text-xs sm:text-sm rounded-xl transition shadow-sm flex items-center justify-center gap-2">
                    <i class="bi bi-whatsapp text-base"></i>
                    Hubungi Pembeli via WhatsApp
                </a>
            </div>

        </div>

        {{-- ================= KOLOM KANAN (5 Kolom) ================= --}}
        <div class="lg:col-span-5 space-y-6">

                        {{-- 3. Kartu Perbarui Status Serah Terima (PBI-20) --}}
            @php
                $shipStatus = optional($shipment)->status;
                $statusLabel = match ($shipStatus) {
                    'assigned'  => 'Menunggu Kurir (Siap Diambil)',
                    'picked_up' => 'Sedang Dikirim',
                    'delivered' => 'Pesanan Telah Sampai (Selesai)',
                    default     => $order->status_pesanan ?? 'Menunggu Kurir',
                };
            @endphp
           <div id="konfirmasi-serah-terima" class="bg-white rounded-2xl border border-slate-200/80 p-6 shadow-sm space-y-4 scroll-mt-20">
                <div class="flex items-center justify-between gap-2">
                    <div class="flex items-center gap-2">
                        <i class="bi bi-clipboard-check text-[#114b4f] text-lg"></i>
                        <h2 class="font-bold text-slate-900 text-base">Perbarui Status Serah Terima</h2>
                    </div>
                </div>

                <div class="bg-[#edf6f5] border border-[#d6ebe9] rounded-2xl p-4 space-y-3">
                    <p class="text-xs font-bold text-[#114b4f]">
                        Status Saat Ini: {{ $statusLabel }}
                    </p>

                    {{-- Riwayat Waktu Perubahan Status --}}
                    <div class="bg-white/80 rounded-xl p-3 space-y-1.5 text-[11px] text-slate-600 border border-[#d6ebe9]">
                        <div class="flex justify-between">
                            <span>Ditugaskan Admin:</span>
                            <strong class="text-slate-800">
                                {{ optional($shipment->assigned_at)?->format('d M Y, H:i') ? $shipment->assigned_at->format('d M Y, H:i') . ' WIB' : '-' }}
                            </strong>
                        </div>
                        <div class="flex justify-between">
                            <span>Sedang Dikirim:</span>
                            <strong class="text-slate-800">
                                {{ optional($shipment->picked_up_at)?->format('d M Y, H:i') ? $shipment->picked_up_at->format('d M Y, H:i') . ' WIB' : 'Belum dikonfirmasi' }}
                            </strong>
                        </div>
                        <div class="flex justify-between">
                            <span>Pesanan Telah Sampai:</span>
                            <strong class="text-slate-800">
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
                                1. Konfirmasi "Sedang Dikirim"
                            </button>
                        </form>
                    @else
                        <div class="w-full py-2.5 px-4 bg-emerald-100/70 text-emerald-800 font-semibold text-xs rounded-xl flex items-center justify-center gap-2">
                            <i class="bi bi-check-circle-fill"></i>
                            1. Sedang Dikirim (Terkonfirmasi)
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
                                    Ambil / Unggah Foto Bukti Terima (PoD)
                                </span>
                                <span class="block text-[11px] text-slate-400 mt-0.5">
                                    Wajib dilampirkan • Buka kamera belakang di HP (JPG/PNG, maks 2 MB)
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
                                2. Konfirmasi "Pesanan Telah Sampai"
                            </button>
                        </form>
                    @elseif($shipStatus === 'assigned')
                        <button type="button"
                                disabled
                                class="w-full py-2.5 px-4 bg-slate-200 text-slate-500 font-semibold text-xs rounded-xl flex items-center justify-center gap-2 cursor-not-allowed">
                            <i class="bi bi-lock"></i>
                            2. Konfirmasi "Pesanan Telah Sampai" (Selesaikan Tahap 1 dulu)
                        </button>
                    @else
                        <div class="w-full py-2.5 px-4 bg-emerald-600 text-white font-semibold text-xs rounded-xl flex items-center justify-center gap-2">
                            <i class="bi bi-patch-check-fill"></i>
                            2. Pesanan Telah Sampai (Serah Terima Selesai)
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
            <div class="bg-white rounded-2xl border border-slate-200/80 p-6 shadow-sm space-y-4">
                <div class="flex items-center gap-2">
                    <i class="bi bi-receipt text-[#114b4f] text-lg"></i>
                    <h2 class="font-bold text-slate-900 text-base">Rincian Pesanan #{{ $order->order_number }}</h2>
                </div>

                <div class="divide-y divide-slate-100 text-xs">
                    {{-- Daftar Produk yang Dipesan --}}
                    <div class="space-y-2.5 pb-3">
                        @foreach($order->orderItems as $item)
                            <div class="flex items-center justify-between text-slate-600">
                                <span>
                                    {{ $item->product->name ?? 'Produk Hasil Laut' }}
                                    ({{ rtrim(rtrim(number_format($item->quantity, 2, ',', '.'), '0'), ',') }} kg)
                                </span>
                                <span class="font-medium text-slate-800">
                                    Rp {{ number_format($item->price * $item->quantity, 0, ',', '.') }}
                                </span>
                            </div>
                        @endforeach

                        <div class="flex items-center justify-between text-slate-600">
                            <span>Ongkos Kirim Kurir Internal</span>
                            <span class="font-medium text-slate-800">
                                Rp {{ number_format($order->shipping_cost ?? 15000, 0, ',', '.') }}
                            </span>
                        </div>

                        @php
                            $serviceFee = max(0, ($order->total_amount ?? 0) - ($order->subtotal_amount ?? 0) - ($order->shipping_cost ?? 0));
                        @endphp
                        <div class="flex items-center justify-between text-slate-600">
                            <span>Biaya Layanan & Penanganan</span>
                            <span class="font-medium text-slate-800">
                                Rp {{ number_format($serviceFee, 0, ',', '.') }}
                            </span>
                        </div>
                    </div>

                    {{-- Total Tagihan --}}
                    <div class="pt-3.5 flex items-center justify-between">
                        <span class="font-bold text-sm text-slate-900">
                            Total Tagihan ({{ $order->payment->payment_method ?? 'COD' }})
                        </span>
                        <span class="font-extrabold text-base text-[#114b4f]">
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

        // Inisialisasi Peta Leaflet
        const map = L.map('delivery-map');

        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            maxZoom: 19,
            attribution: '&copy; OpenStreetMap'
        }).addTo(map);

        // Marker 1: HasilLaut Hub Pangandaran
        L.marker([hubLat, hubLng])
            .addTo(map)
            .bindPopup('<strong>{{ $hubLocation['name'] }}</strong><br>Titik Keberangkatan Kurir');

        // Marker 2: Lokasi Tujuan Pembeli
        L.marker([destLat, destLng])
            .addTo(map)
            .bindPopup('<strong>Tujuan: {{ $order->user->name ?? "Pembeli" }}</strong><br>{{ addslashes($pembeliDetail->address ?? "Pangandaran") }}')
            .openPopup();

        // Garis Rute antara Hub dan Lokasi Pembeli
        const routeLine = L.polyline([
            [hubLat, hubLng],
            [destLat, destLng]
        ], {
            color: '#114b4f',
            weight: 4,
            opacity: 0.85
        }).addTo(map);

        // Otomatis sesuaikan zoom agar kedua pin terlihat proporsional
        map.fitBounds(routeLine.getBounds(), { padding: [40, 40] });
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