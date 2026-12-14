@extends('layouts.pembeli')

@section('content')
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />

<div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 py-6">
    <div class="mb-4">
        <a href="{{ route('buyer.orders.index') }}" class="text-sm text-blue-600 hover:underline">&larr; Kembali ke Pesanan Saya</a>
        <h4 class="text-xl font-bold text-gray-900 mt-2">Detail Pesanan #{{ $order->order_number }}</h4>
        <p class="text-sm text-gray-600">
            Status Pembayaran:
            <strong id="badge-payment">{{ strtoupper($order->payment->status ?? $order->status_pesanan ?? 'UNPAID') }}</strong>
        </p>
    </div>

    @php
        $status = $order->shipment->status ?? 'pending';
        $isTrackable = in_array($status, ['assigned', 'picked_up']);
    @endphp

    {{-- 1. Linimasa (Timeline) Pengiriman --}}
    <div class="bg-white border border-gray-200 rounded-xl p-4 mb-4 shadow-sm" id="shipment-timeline">
        <h5 class="font-bold text-gray-900 mb-3">Linimasa Pengiriman</h5>
        <ul class="space-y-2 text-sm">
            <li class="flex justify-between border-b pb-2">
                <span><strong>Pending / Packed:</strong> Pesanan diproses di Hub</span>
                <span class="text-gray-500">Selesai / Diproses</span>
            </li>
            <li class="flex justify-between border-b pb-2">
                <span><strong>Assigned:</strong> Kurir ditugaskan</span>
                <span class="text-gray-500">{{ $order->shipment?->assigned_at?->format('d M Y H:i') ?? '-' }}</span>
            </li>
            <li class="flex justify-between border-b pb-2">
                <span><strong>Picked Up:</strong> Pesanan dibawa kurir dari Hub</span>
                <span class="text-gray-500">{{ $order->shipment?->picked_up_at?->format('d M Y H:i') ?? '-' }}</span>
            </li>
            <li class="flex justify-between">
                <span><strong>Delivered:</strong> Pesanan tiba di tujuan</span>
                <span class="text-gray-500">{{ $order->shipment?->delivered_at?->format('d M Y H:i') ?? '-' }}</span>
            </li>
        </ul>
    </div>

    {{-- 2. Logika Tampilan Berdasarkan Status --}}
    @if(in_array($status, ['pending', 'packed']))
        <div class="bg-blue-50 border border-blue-200 text-blue-800 rounded-xl p-4 mb-4" id="hub-preparation-info">
            <h6 class="font-bold mb-1">Estimasi Persiapan di Hub</h6>
            <p class="text-sm">Komoditas segar Anda sedang disortir dan dikemas di Hub Pangandaran. Peta pelacakan dan info kurir akan muncul otomatis setelah kurir ditugaskan.</p>
        </div>
    @else
        {{-- Profil Kurir Internal --}}
        @if($order->shipment && $order->shipment->kurirDetail)
        <div class="bg-white border border-gray-200 rounded-xl p-4 mb-4 shadow-sm" id="courier-profile-card">
            <h5 class="font-bold text-gray-900 mb-2">Informasi Kurir Internal Hub</h5>
            <p class="text-sm text-gray-700"><strong>Nama Kurir:</strong> <span id="courier-name">{{ $order->shipment->kurirDetail->user->name ?? 'Kurir Hub' }}</span></p>
            <p class="text-sm text-gray-700"><strong>No. Telepon:</strong> <span id="courier-phone">{{ $order->shipment->kurirDetail->phone_number }}</span></p>
            <p class="text-sm text-gray-700"><strong>Plat Nomor Kendaraan:</strong> <span id="courier-vehicle">{{ $order->shipment->kurirDetail->vehicle_number }}</span></p>
        </div>
        @endif

        {{-- Peta Pelacakan Real-Time --}}
        @if($isTrackable)
        <div class="bg-white border border-gray-200 rounded-xl overflow-hidden mb-4 shadow-sm" id="live-map-container">
            <div class="px-4 py-3 border-b font-bold text-gray-900">Peta Pelacakan Kurir (Live)</div>
            <div id="tracking-map" style="height: 380px; width: 100%; z-index: 1;"></div>
        </div>
        @endif

        {{-- Foto Bukti Serah Terima --}}
        @if($status === 'delivered')
        <div class="bg-white border border-emerald-200 rounded-xl overflow-hidden mb-4 shadow-sm" id="proof-of-delivery-card">
            <div class="px-4 py-3 bg-emerald-600 text-white font-bold">Bukti Serah Terima Barang</div>
            <div class="p-4 text-center">
                @if($order->shipment?->image)
                    <img src="{{ asset('storage/' . $order->shipment->image) }}" alt="Bukti Serah Terima" id="proof-image" class="mx-auto rounded-lg max-h-72">
                @else
                    <p class="text-sm text-gray-500">Foto bukti serah terima belum tersedia.</p>
                @endif
            </div>
        </div>
        @endif
    @endif
</div>

@if($isTrackable)
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script>
    document.addEventListener('DOMContentLoaded', function () {
        const buyerLat = {{ $order->pembeliDetail->latitude ?? -7.6845 }};
        const buyerLng = {{ $order->pembeliDetail->longitude ?? 108.6500 }};
        const kurirLat = {{ $order->kurir_latitude ?? -7.6900 }};
        const kurirLng = {{ $order->kurir_longitude ?? 108.6550 }};

        const map = L.map('tracking-map').setView([kurirLat, kurirLng], 14);
        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            attribution: '&copy; OpenStreetMap contributors'
        }).addTo(map);

        L.marker([buyerLat, buyerLng]).addTo(map).bindPopup('Lokasi Tujuan Pembeli');
        const kurirMarker = L.marker([kurirLat, kurirLng]).addTo(map).bindPopup('Posisi Kurir Saat Ini').openPopup();

        setInterval(async () => {
            try {
                const res = await fetch("{{ route('buyer.orders.live', $order->id_orders) }}");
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
    });
</script>
@endif
@endsection