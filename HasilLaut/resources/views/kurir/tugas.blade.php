@extends('layouts.kurir')

@section('title', 'Tugas Pengiriman Aktif | Kurir HasilLaut')

@section('breadcrumb')
    <span class="font-bold text-[#114b4f]">Tugas Pengiriman Aktif</span>
@endsection

@section('content')
@php
    $kurirStatus = strtolower((string) ($kurirDetail->status ?? 'available'));
    $statusBadge = match ($kurirStatus) {
        'busy' => [
            'label' => 'Status: Sedang Mengantar (Sibuk)',
            'bg'    => 'bg-amber-50 border-amber-200 text-amber-700',
            'dot'   => 'bg-amber-500',
        ],
        'offline' => [
            'label' => 'Status: Tidak Aktif (Offline)',
            'bg'    => 'bg-slate-100 border-slate-200 text-slate-600',
            'dot'   => 'bg-slate-400',
        ],
        default => [
            'label' => 'Status: Siap Mengantar (Online)',
            'bg'    => 'bg-emerald-50 border-emerald-200 text-emerald-700',
            'dot'   => 'bg-emerald-500',
        ],
    };
@endphp

<div class="space-y-5 min-w-0">

    {{-- Header Konten: Judul + Badge Status Kurir --}}
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div class="min-w-0">
            <h1 class="text-lg sm:text-xl font-bold text-[#013137]">Tugas Pengiriman Aktif</h1>
            <p class="text-xs text-slate-500 mt-0.5">Kelola antrian penjemputan dan pengiriman pesanan Anda hari ini.</p>
        </div>

        <span class="inline-flex items-center gap-2 self-start sm:self-auto px-3.5 py-1.5 rounded-full border text-xs font-semibold shrink-0 {{ $statusBadge['bg'] }}">
            <span class="w-2 h-2 rounded-full {{ $statusBadge['dot'] }}"></span>
            {{ $statusBadge['label'] }}
        </span>
    </div>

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

    {{-- 4 Kartu Ringkasan Statistik --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-3.5">
        <div class="bg-white rounded-xl border border-slate-200/80 p-4 shadow-sm min-w-0">
            <div class="w-8 h-8 rounded-lg bg-slate-100 text-[#114b4f] flex items-center justify-center mb-2.5">
                <i class="fas fa-box text-xs"></i>
            </div>
            <p class="text-xl font-bold text-[#013137]">{{ $stats['tugas_hari_ini'] }}</p>
            <p class="text-xs text-slate-500 mt-0.5">Tugas Hari Ini</p>
        </div>

        <div class="bg-white rounded-xl border border-slate-200/80 p-4 shadow-sm min-w-0">
            <div class="w-8 h-8 rounded-lg bg-teal-50 text-[#114b4f] flex items-center justify-center mb-2.5">
                <i class="fas fa-truck text-xs"></i>
            </div>
            <p class="text-xl font-bold text-[#013137]">{{ $stats['sedang_dikirim'] }}</p>
            <p class="text-xs text-slate-500 mt-0.5">Sedang Dikirim</p>
        </div>

        <a href="{{ route('kurir.riwayat', ['status' => 'delivered']) }}"
           class="block bg-white rounded-xl border border-slate-200/80 hover:border-emerald-300 p-4 shadow-sm transition min-w-0">
            <div class="w-8 h-8 rounded-lg bg-emerald-50 text-emerald-700 flex items-center justify-center mb-2.5">
                <i class="fas fa-check-circle text-xs"></i>
            </div>
            <p class="text-xl font-bold text-[#013137]">{{ $stats['tugas_selesai'] }}</p>
            <p class="text-xs text-slate-500 mt-0.5">Tugas Selesai &rarr;</p>
        </a>

        <div class="bg-white rounded-xl border border-slate-200/80 p-4 shadow-sm min-w-0">
            <div class="w-8 h-8 rounded-lg bg-teal-50 text-[#114b4f] flex items-center justify-center mb-2.5">
                <i class="fas fa-money-bill-wave text-xs"></i>
            </div>
            <p class="text-xl font-bold text-[#013137]">
                Rp {{ number_format($stats['tagihan_cod_aktif'], 0, ',', '.') }}
            </p>
            <p class="text-xs text-slate-500 mt-0.5">Tagihan COD Aktif</p>
        </div>
    </div>

    {{-- Section 1: Pengiriman Berjalan Saat Ini (picked_up) --}}
    <div class="bg-white rounded-xl border border-slate-200/80 p-4 sm:p-5 shadow-sm space-y-3.5 min-w-0">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <h2 class="text-sm sm:text-base font-bold text-[#013137]">Pengiriman Berjalan Saat Ini</h2>
            <span class="text-xs font-semibold text-[#114b4f]">Hub Asal: HasilLaut Hub Pangandaran</span>
        </div>

        @forelse($activeDeliveries as $shipment)
            @php
                $order = $shipment->order;
                $buyerName = optional(optional($order)->user)->name
                    ?? optional(optional($order)->pembeliDetail)->name
                    ?? 'Pembeli';
                $buyerPhone = optional(optional($order)->pembeliDetail)->phone_number ?? '-';
                $buyerAddress = optional(optional($order)->pembeliDetail)->address ?? '-';
                $paymentMethod = strtoupper((string) (optional(optional($order)->payment)->payment_method ?? 'COD'));
                $isCod = $paymentMethod === 'COD';
                $orderNum = $order->order_number ?? ('ORD-' . $order->id_orders);
            @endphp

            <div class="rounded-2xl border-2 border-[#114b4f]/70 bg-white p-4 sm:p-5 flex flex-col xl:flex-row xl:items-center justify-between gap-4 min-w-0">
                {{-- Info Pesanan & Penerima --}}
                <div class="space-y-1.5 flex-1 min-w-0">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="text-sm sm:text-base font-extrabold text-[#013137] break-all">
                            #{{ ltrim($orderNum, '#') }}
                        </span>
                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-md text-[11px] font-semibold bg-[#114b4f] text-white shrink-0">
                            Dalam Perjalanan
                        </span>
                    </div>
                    <p class="text-xs text-slate-600 break-words">
                        <strong class="text-slate-800">Penerima:</strong> {{ $buyerName }} ({{ $buyerPhone }})
                    </p>
                    <p class="text-xs text-slate-600 leading-relaxed break-words">
                        <strong class="text-slate-800">Alamat:</strong> {{ $buyerAddress }}
                    </p>
                </div>

                {{-- Box Metode Bayar & Nominal --}}
                <div class="rounded-xl px-4 py-3 xl:w-60 shrink-0 {{ $isCod ? 'bg-amber-50 border border-amber-200' : 'bg-teal-50 border border-teal-200' }}">
                    <p class="text-[11px] font-semibold {{ $isCod ? 'text-amber-800' : 'text-teal-800' }}">
                        Metode: {{ $isCod ? 'Cash on Delivery (COD)' : $paymentMethod }}
                    </p>
                    <p class="text-base font-extrabold mt-0.5 {{ $isCod ? 'text-amber-900' : 'text-[#013137]' }}">
                        Rp {{ number_format((float) ($order->total_amount ?? 0), 0, ',', '.') }}
                    </p>
                </div>

                {{-- Tombol Aksi --}}
                <div class="flex flex-col sm:flex-row xl:flex-col gap-2 xl:w-52 shrink-0">
                    <a href="{{ route('kurir.tugas.show', $order->id_orders) }}#konfirmasi-serah-terima"
                       class="w-full inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl bg-[#114b4f] hover:bg-[#0c373a] text-white text-xs font-semibold transition shadow-sm whitespace-nowrap">
                        <i class="fas fa-check-square"></i>
                        <span>{{ $isCod ? 'Konfirmasi Selesai & COD' : 'Konfirmasi Selesai' }}</span>
                    </a>

                    <a href="{{ route('kurir.tugas.show', $order->id_orders) }}#navigasi-peta"
                       class="w-full inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl border border-[#114b4f] bg-white hover:bg-teal-50 text-[#114b4f] text-xs font-semibold transition whitespace-nowrap">
                        <i class="fas fa-map"></i>
                        <span>Buka Navigasi Peta</span>
                    </a>
                </div>
            </div>
        @empty
            <div class="rounded-2xl border border-dashed border-slate-200 bg-slate-50/70 p-6 text-center">
                <p class="text-sm font-semibold text-slate-700">Belum ada pengiriman yang sedang berjalan.</p>
                <p class="text-xs text-slate-500 mt-1">Klik <strong>Ambil Barang (Pick Up)</strong> pada daftar antrian di bawah untuk memulai pengantaran.</p>
            </div>
        @endforelse
    </div>

    {{-- Section 2: Daftar Tugas Masuk Antrian Hub (assigned, picked_up/delivery, & delivered 3 hari terakhir) --}}
    <div class="bg-white rounded-xl border border-slate-200/80 p-4 sm:p-5 shadow-sm space-y-3.5 min-w-0">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <div>
                <div class="flex items-center gap-2">
                    <i class="fas fa-list-ul text-[#114b4f] text-sm"></i>
                    <h2 class="text-sm sm:text-base font-bold text-[#013137]">Daftar Tugas Masuk Antrian Hub</h2>
                </div>
                <p class="text-xs text-slate-500 mt-0.5">Menampilkan tugas aktif (Assigned &amp; Delivery) serta tugas selesai dalam 3 hari terakhir.</p>
            </div>

            <a href="{{ route('kurir.riwayat') }}"
               class="inline-flex items-center gap-1.5 text-xs font-semibold text-[#114b4f] hover:underline shrink-0">
                <span>Lihat semua riwayat</span>
                <i class="fas fa-arrow-right text-[10px]"></i>
            </a>
        </div>

        @if($hubQueueDeliveries->isEmpty())
            <div class="rounded-2xl border border-dashed border-slate-200 bg-slate-50/70 p-6 text-center">
                <p class="text-sm font-semibold text-slate-700">Tidak ada tugas di antrian Hub saat ini.</p>
                <p class="text-xs text-slate-500 mt-1">Tugas baru akan muncul otomatis di sini saat admin menugaskan pesanan kepada Anda.</p>
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse min-w-[740px]">
                    <thead>
                        <tr class="bg-slate-50 border-y border-slate-200/80 text-[11px] font-bold text-slate-600">
                            <th class="py-3 px-4">No. Pesanan</th>
                            <th class="py-3 px-4">Nama Penerima</th>
                            <th class="py-3 px-4">Alamat Tujuan</th>
                            <th class="py-3 px-4">Metode Bayar &amp; Total</th>
                            <th class="py-3 px-4">Status Pengiriman</th>
                            <th class="py-3 px-4 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 text-xs">
                        @foreach($hubQueueDeliveries as $shipment)
                            @php
                                $order = $shipment->order;
                                $buyerName = optional(optional($order)->user)->name
                                    ?? optional(optional($order)->pembeliDetail)->name
                                    ?? 'Pembeli';
                                $buyerAddress = optional(optional($order)->pembeliDetail)->address ?? '-';
                                $paymentMethod = strtoupper((string) (optional(optional($order)->payment)->payment_method ?? 'COD'));
                                $orderNum = $order->order_number ?? ('ORD-' . $order->id_orders);
                                $shipStatus = $shipment->status;
                            @endphp
                            <tr class="hover:bg-slate-50/60 transition">
                                <td class="py-4 px-4 font-bold text-[#013137] whitespace-nowrap">
                                    <a href="{{ route('kurir.tugas.show', $order->id_orders) }}" class="hover:underline">
                                        #{{ ltrim($orderNum, '#') }}
                                    </a>
                                </td>
                                <td class="py-4 px-4 text-slate-700 font-medium">
                                    {{ $buyerName }}
                                </td>
                                <td class="py-4 px-4 text-slate-600 max-w-xs">
                                    {{ $buyerAddress }}
                                </td>
                                <td class="py-4 px-4 text-slate-700 whitespace-nowrap">
                                    {{ $paymentMethod }} &bull; Rp {{ number_format((float) ($order->total_amount ?? 0), 0, ',', '.') }}
                                </td>
                                <td class="py-4 px-4 whitespace-nowrap">
                                    @if($shipStatus === 'assigned')
                                        <span class="inline-flex items-center px-3 py-1 rounded-full text-[11px] font-semibold bg-amber-50 text-amber-700 border border-amber-200">
                                            Ditugaskan (Assigned)
                                        </span>
                                    @elseif($shipStatus === 'picked_up')
                                        <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-[11px] font-semibold bg-teal-50 text-[#114b4f] border border-teal-200">
                                            <i class="fas fa-truck text-[10px]"></i>
                                            Delivery (Sedang Dikirim)
                                        </span>
                                    @else
                                        <div class="flex flex-wrap items-center gap-1.5">
                                            <span class="inline-flex items-center gap-1 px-3 py-1 rounded-full text-[11px] font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                                <i class="fas fa-check text-[10px]"></i>
                                                Selesai (Delivered)
                                            </span>
                                            @if($shipment->image)
                                                <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-[10px] font-medium bg-teal-50 text-[#114b4f] border border-teal-200">
                                                    <i class="fas fa-camera text-[9px]"></i>
                                                    PoD
                                                </span>
                                            @endif
                                        </div>
                                    @endif
                                </td>
                                <td class="py-4 px-4 text-right whitespace-nowrap">
                                    @if($shipStatus === 'assigned')
                                        <form action="{{ route('kurir.tugas.update-status', $order->id_orders) }}" method="POST" class="inline">
                                            @csrf
                                            <input type="hidden" name="action_status" value="dikirim">
                                            <input type="hidden" name="redirect_to" value="index">
                                            <button type="submit"
                                                    class="inline-flex items-center justify-center px-4 py-2 rounded-xl bg-[#114b4f] hover:bg-[#0c373a] text-white text-xs font-semibold transition shadow-sm cursor-pointer">
                                                Ambil Barang (Pick Up)
                                            </button>
                                        </form>
                                    @elseif($shipStatus === 'picked_up')
                                        <a href="{{ route('kurir.tugas.show', $order->id_orders) }}#konfirmasi-serah-terima"
                                           class="inline-flex items-center justify-center gap-1.5 px-3.5 py-2 rounded-xl bg-[#114b4f] hover:bg-[#0c373a] text-white text-xs font-semibold transition shadow-sm">
                                            <i class="fas fa-check-square text-[11px]"></i>
                                            <span>Konfirmasi Selesai</span>
                                        </a>
                                    @else
                                        <a href="{{ route('kurir.tugas.show', $order->id_orders) }}"
                                           class="inline-flex items-center justify-center gap-1.5 px-3.5 py-2 rounded-xl border border-[#114b4f] bg-white hover:bg-teal-50 text-[#114b4f] text-xs font-semibold transition">
                                            <i class="fas fa-eye text-[11px]"></i>
                                            <span>Detail &amp; PoD</span>
                                        </a>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>

</div>
@endsection
