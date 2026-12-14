@extends('layouts.pembeli')

@section('title', 'Pengaturan Profil & Alamat GPS | HasilLaut')

@section('content')
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />

@php
    $user = $user ?? auth()->user();
    $detail = $pembeliDetail ?? $detail ?? ($user ? $user->pembeliDetail : null);
    $initLat = old('latitude', $detail->latitude ?? -7.685134);
    $initLng = old('longitude', $detail->longitude ?? 108.654099);
@endphp

<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6">
    {{-- Alert Notifikasi Sukses --}}
    @if (session('success'))
        <div class="mb-4 p-4 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-sm font-medium">
            {{ session('success') }}
        </div>
    @endif

    {{-- Alert Notifikasi Error / Warning dari Controller --}}
    @if (session('error') || session('warning'))
        <div class="mb-4 p-4 rounded-xl bg-rose-50 border border-rose-300 text-rose-800 text-sm font-semibold">
            ⚠️ {{ session('error') ?? session('warning') }}
        </div>
    @endif

    {{-- Alert Error Validasi Laravel --}}
    @if ($errors->any())
        <div class="mb-4 p-4 rounded-xl bg-rose-50 border border-rose-300 text-rose-800 text-sm">
            <ul class="list-disc list-inside space-y-1 font-medium">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    {{-- Tab Navigasi Atas --}}
    <div class="flex flex-wrap items-center gap-3 mb-6">
        <a href="#profile-section"
           class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-[#134E4A] text-white text-sm font-semibold shadow-sm">
            <span>👤 Edit Profil & Alamat GPS</span>
        </a>
        <a href="#faq-section"
           class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-white border border-slate-200 text-slate-700 hover:bg-slate-50 text-sm font-semibold">
            <span>❓ Pusat Bantuan & FAQ</span>
        </a>
    </div>

    {{-- Form Utama Profil & Alamat Pengiriman --}}
    <form id="profile-section" action="{{ route('pembeli.profile.update') }}" method="POST">
        @csrf
        @method('PUT')

        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
            {{-- KARTU KIRI: Informasi Data Diri Pembeli --}}
            <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm p-6">
                <div class="flex items-center gap-2.5 mb-5">
                    <span class="text-slate-700 text-lg">🪪</span>
                    <h2 class="text-base font-bold text-slate-800">Informasi Data Diri Pembeli</h2>
                </div>

                <div class="space-y-4">
                    <div>
                        <label class="block text-[11px] font-bold uppercase tracking-wider text-slate-500 mb-1.5">
                            Nama Lengkap
                        </label>
                        <input type="text" name="name" value="{{ old('name', $user->name ?? '') }}" required
                               class="w-full px-4 py-2.5 rounded-xl bg-slate-50 border border-slate-200 text-sm text-slate-800 focus:bg-white focus:border-[#134E4A] focus:ring-2 focus:ring-[#134E4A]/20 outline-none">
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-[11px] font-bold uppercase tracking-wider text-slate-500 mb-1.5">
                                Email
                            </label>
                            <input type="email" name="email" value="{{ old('email', $user->email ?? '') }}" readonly
                                   class="w-full px-4 py-2.5 rounded-xl bg-slate-100 border border-slate-200 text-sm text-slate-500 cursor-not-allowed">
                        </div>

                        <div>
                            <label class="block text-[11px] font-bold uppercase tracking-wider text-slate-500 mb-1.5">
                                Nomor Telepon
                            </label>
                            <input type="text" name="phone_number" value="{{ old('phone_number', $detail->phone_number ?? '') }}"
                                   placeholder="081234567890" required
                                   class="w-full px-4 py-2.5 rounded-xl bg-slate-50 border border-slate-200 text-sm text-slate-800 focus:bg-white focus:border-[#134E4A] focus:ring-2 focus:ring-[#134E4A]/20 outline-none">
                        </div>
                    </div>

                    <div>
                        <label class="block text-[11px] font-bold uppercase tracking-wider text-slate-500 mb-1.5">
                            Alamat Lengkap Rumah
                        </label>
                        <textarea name="address" rows="4" required
                                  placeholder="Masukkan nama jalan, nomor rumah, RT/RW, Kecamatan, Kabupaten Pangandaran"
                                  class="w-full px-4 py-2.5 rounded-xl bg-slate-50 border border-slate-200 text-sm text-slate-800 focus:bg-white focus:border-[#134E4A] focus:ring-2 focus:ring-[#134E4A]/20 outline-none">{{ old('address', $detail->address ?? '') }}</textarea>
                    </div>
                </div>
            </div>

            {{-- KARTU KANAN: Titik Koordinat Alamat Pengiriman --}}
            <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm p-6 flex flex-col justify-between">
                <div>
                    <div class="flex flex-wrap items-center justify-between gap-2 mb-2">
                        <div class="flex items-center gap-2">
                            <span class="text-slate-700 text-lg">🗺️</span>
                            <h2 class="text-base font-bold text-slate-800">Titik Koordinat Alamat Pengiriman</h2>
                        </div>

                        {{-- Tombol Deteksi GPS Lokasi Saat Ini --}}
                        <button type="button" id="btn-current-location"
                                class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-[#0F766E] hover:bg-[#115E59] text-white text-xs font-semibold transition shadow-sm">
                            <span>📍 Gunakan Lokasi Anda Saat Ini</span>
                        </button>
                    </div>

                    <p class="text-xs text-slate-500 mb-3">
                        Geser pin (marker) pada peta atau klik <strong>Gunakan Lokasi Anda Saat Ini</strong> untuk menentukan titik lokasi rumah secara presisi (khusus wilayah Kabupaten Pangandaran).
                    </p>

                    <p id="location-status" class="text-xs font-medium text-teal-700 mb-2 hidden"></p>

                    {{-- Peringatan Geofencing Real-time jika di luar wilayah Pangandaran --}}
                    <div id="geofence-alert" class="hidden mb-3 p-3 rounded-xl bg-rose-50 border border-rose-300 text-rose-800 text-xs font-semibold">
                        ⚠️ Lokasi di luar wilayah layanan Kabupaten Pangandaran! Pengiriman HasilLaut hanya menjangkau area Kabupaten Pangandaran.
                    </div>

                    {{-- Container Peta Leaflet --}}
                    <div id="profile-map" class="w-full h-56 rounded-xl border border-slate-200 z-10"></div>

                    {{-- Input Hidden + Display Koordinat --}}
                    <input type="hidden" name="latitude" id="latitude" value="{{ $initLat }}">
                    <input type="hidden" name="longitude" id="longitude" value="{{ $initLng }}">

                    <div class="grid grid-cols-2 gap-4 mt-3 pt-3 border-t border-slate-100">
                        <div>
                            <span class="block text-[10px] font-bold uppercase tracking-wider text-slate-400">Latitude:</span>
                            <span id="lat-display" class="text-xs font-semibold text-slate-700">{{ $initLat }}</span>
                        </div>
                        <div>
                            <span class="block text-[10px] font-bold uppercase tracking-wider text-slate-400">Longitude:</span>
                            <span id="lng-display" class="text-xs font-semibold text-slate-700">{{ $initLng }}</span>
                        </div>
                    </div>
                </div>

                <div class="mt-5">
                    <button type="submit" id="btn-save-profile"
                            class="w-full py-3 px-4 rounded-xl bg-[#134E4A] hover:bg-[#0F3D3A] text-white text-sm font-bold transition shadow-sm flex items-center justify-center gap-2">
                        <span>💾 Simpan Profil & Alamat</span>
                    </button>
                </div>
            </div>
        </div>
    </form>

    {{-- Bagian FAQ Bawah --}}
    <div id="faq-section" class="mt-8 bg-white rounded-2xl border border-slate-200/80 shadow-sm p-6">
        <h3 class="text-base font-bold text-slate-800 mb-4">Pusat Bantuan & Pertanyaan Umum (FAQ)</h3>
        <div class="grid grid-cols-1 md:grid-cols-3 gap-4 text-xs text-slate-600">
            <div class="p-4 rounded-xl bg-slate-50 border border-slate-100">
                <p class="font-bold text-slate-800 mb-1">❄️ Bagaimana menjaga kesegaran ikan saat dikirim?</p>
                <p>Semua produk dikirim menggunakan kotak pendingin bersuhu rendah oleh kurir lokal khusus wilayah Pangandaran.</p>
            </div>
            <div class="p-4 rounded-xl bg-slate-50 border border-slate-100">
                <p class="font-bold text-slate-800 mb-1">💳 Apa saja metode pembayaran yang tersedia?</p>
                <p>Tersedia pembayaran transfer/QRIS melalui Midtrans serta Bayar di Tempat (COD) untuk area terjangkau.</p>
            </div>
            <div class="p-4 rounded-xl bg-slate-50 border border-slate-100">
                <p class="font-bold text-slate-800 mb-1">🛡️ Bagaimana sistem garansi jika ikan rusak?</p>
                <p>Pembeli dapat mengajukan klaim disertai foto saat serah terima dengan kurir.</p>
            </div>
        </div>
    </div>
</div>

<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    const profileForm = document.getElementById('profile-section');
    const latInput = document.getElementById('latitude');
    const lngInput = document.getElementById('longitude');
    const latDisplay = document.getElementById('lat-display');
    const lngDisplay = document.getElementById('lng-display');
    const statusEl = document.getElementById('location-status');
    const geofenceAlert = document.getElementById('geofence-alert');

    const startLat = parseFloat(latInput.value) || -7.685134;
    const startLng = parseFloat(lngInput.value) || 108.654099;

    // Cek apakah koordinat berada dalam batas wilayah Kabupaten Pangandaran
    function isInsidePangandaran(lat, lng) {
        return lat >= -7.85 && lat <= -7.40 && lng >= 108.25 && lng <= 108.85;
    }

    function checkGeofenceWarning(lat, lng) {
        if (!isInsidePangandaran(lat, lng)) {
            geofenceAlert.classList.remove('hidden');
            return false;
        } else {
            geofenceAlert.classList.add('hidden');
            return true;
        }
    }

    // 1. Inisialisasi Peta Leaflet ke window agar bisa diakses global
    window.hasillautMap = L.map('profile-map').setView([startLat, startLng], 15);

    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        maxZoom: 19,
        attribution: '&copy; OpenStreetMap'
    }).addTo(window.hasillautMap);

    window.hasillautMarker = L.marker([startLat, startLng], { draggable: true }).addTo(window.hasillautMap);

    // Validasi awal saat halaman dimuat
    checkGeofenceWarning(startLat, startLng);

    // Fungsi pembaruan koordinat + pindahkan kamera & pin peta
    function updateCoordinates(lat, lng, moveMap = true) {
        const numLat = parseFloat(lat);
        const numLng = parseFloat(lng);
        const fixedLat = numLat.toFixed(6);
        const fixedLng = numLng.toFixed(6);

        latInput.value = fixedLat;
        lngInput.value = fixedLng;
        if (latDisplay) latDisplay.innerText = fixedLat;
        if (lngDisplay) lngDisplay.innerText = fixedLng;

        window.hasillautMarker.setLatLng([fixedLat, fixedLng]);
        if (moveMap) {
            window.hasillautMap.flyTo([fixedLat, fixedLng], 16, { animate: true, duration: 0.8 });
        }

        checkGeofenceWarning(numLat, numLng);
    }

    // Event saat pin digeser manual oleh user
    window.hasillautMarker.on('dragend', function () {
        const pos = window.hasillautMarker.getLatLng();
        updateCoordinates(pos.lat, pos.lng, false);
    });

    // Event saat peta diklik
    window.hasillautMap.on('click', function (e) {
        updateCoordinates(e.latlng.lat, e.latlng.lng, true);
    });

    // Cegah submit jika koordinat di luar Pangandaran & tampilkan peringatan merah
    profileForm.addEventListener('submit', function (e) {
        const curLat = parseFloat(latInput.value);
        const curLng = parseFloat(lngInput.value);
        if (!checkGeofenceWarning(curLat, curLng)) {
            e.preventDefault();
            geofenceAlert.scrollIntoView({ behavior: 'smooth', block: 'center' });
        }
    });

    // 2. Event Tombol "Gunakan Lokasi Anda Saat Ini"
    const btnCurrentLoc = document.getElementById('btn-current-location');
    if (btnCurrentLoc) {
        btnCurrentLoc.addEventListener('click', function () {
            statusEl.classList.remove('hidden', 'text-rose-600');
            statusEl.classList.add('text-teal-700');

            if (!navigator.geolocation) {
                statusEl.classList.replace('text-teal-700', 'text-rose-600');
                statusEl.innerText = 'Browser tidak mendukung deteksi lokasi GPS.';
                return;
            }

            statusEl.innerText = 'Mendeteksi koordinat lokasi saat ini...';

            navigator.geolocation.getCurrentPosition(
                function (position) {
                    const lat = position.coords.latitude;
                    const lng = position.coords.longitude;

                    updateCoordinates(lat, lng, true);
                    statusEl.innerText = `Lokasi berhasil dideteksi (${lat.toFixed(6)}, ${lng.toFixed(6)}).`;
                },
                function () {
                    statusEl.classList.replace('text-teal-700', 'text-rose-600');
                    statusEl.innerText = 'Gagal mengambil lokasi: Pastikan izin lokasi (GPS) aktif.';
                },
                { enableHighAccuracy: true, timeout: 10000 }
            );
        });
    }
});
</script>
@endsection 