@extends('layouts.admin')

@section('title', 'Manajemen Penyiapan & Pengemasan - HasilLaut')

@section('content')
<div class="p-6 lg:p-8 max-w-[1440px] mx-auto space-y-6">

    {{-- Header Halaman --}}
    <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-[#013137] tracking-tight">Manajemen Penyiapan & Pengemasan Pesanan</h1>
            <p class="text-sm text-slate-500 mt-1">Periksa rincian komoditas pesanan lunas, lengkapi standar pengemasan rantai dingin, dan siapkan untuk kurir Hub.</p>
        </div>
        <span class="inline-flex items-center gap-2 px-3.5 py-2 rounded-xl bg-white border border-slate-200 text-xs font-semibold text-[#013137] shadow-sm self-start">
            <span class="w-2 h-2 rounded-full bg-[#215E68]"></span>
            Hub Pangandaran • Aktif
        </span>
    </div>

    {{-- Tab Filter Status --}}
    <div class="flex flex-wrap items-center gap-2.5">
        <a href="{{ route('admin.packing.index', ['status' => 'all']) }}"
           class="px-4 py-2 rounded-full text-xs font-semibold transition flex items-center gap-2 {{ $statusFilter === 'all' ? 'bg-[#013137] text-white shadow-sm' : 'bg-white text-[#013137] border border-slate-200 hover:bg-slate-50' }}">
            Semua Pesanan
            <span class="px-2 py-0.5 rounded-full text-[11px] {{ $statusFilter === 'all' ? 'bg-white/20 text-white' : 'bg-slate-100 text-slate-700' }}">{{ $counts['all'] }}</span>
        </a>

        <a href="{{ route('admin.packing.index', ['status' => 'perlu_dikemas']) }}"
           class="px-4 py-2 rounded-full text-xs font-semibold transition flex items-center gap-2 {{ $statusFilter === 'perlu_dikemas' ? 'bg-[#215E68] text-white shadow-sm' : 'bg-white text-[#013137] border border-slate-200 hover:bg-slate-50' }}">
            1. Perlu Disiapkan (Lunas)
            <span class="px-2 py-0.5 rounded-full text-[11px] {{ $statusFilter === 'perlu_dikemas' ? 'bg-white/20 text-white' : 'bg-amber-100 text-amber-800' }}">{{ $counts['perlu_dikemas'] }}</span>
        </a>

        <a href="{{ route('admin.packing.index', ['status' => 'siap_kirim']) }}"
           class="px-4 py-2 rounded-full text-xs font-semibold transition flex items-center gap-2 {{ $statusFilter === 'siap_kirim' ? 'bg-[#297376] text-white shadow-sm' : 'bg-white text-[#013137] border border-slate-200 hover:bg-slate-50' }}">
            2. Produk Disiapkan
            <span class="px-2 py-0.5 rounded-full text-[11px] {{ $statusFilter === 'siap_kirim' ? 'bg-white/20 text-white' : 'bg-emerald-100 text-emerald-800' }}">{{ $counts['siap_kirim'] }}</span>
        </a>

        <a href="{{ route('admin.packing.index', ['status' => 'belum_bayar']) }}"
           class="px-4 py-2 rounded-full text-xs font-semibold transition flex items-center gap-2 {{ $statusFilter === 'belum_bayar' ? 'bg-[#5C9396] text-white shadow-sm' : 'bg-white text-[#013137] border border-slate-200 hover:bg-slate-50' }}">
            Menunggu Pembayaran
            <span class="px-2 py-0.5 rounded-full text-[11px] {{ $statusFilter === 'belum_bayar' ? 'bg-white/20 text-white' : 'bg-rose-100 text-rose-700' }}">{{ $counts['belum_bayar'] }}</span>
        </a>
    </div>

    {{-- Tabel Pesanan --}}
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm overflow-hidden">
        <div class="px-6 py-4 border-b border-slate-100 flex items-center justify-between">
            <h2 class="text-sm font-bold text-[#013137]">Daftar Antrean Penyiapan & Pengemasan</h2>
            <span class="text-xs text-slate-500">Klik "Detail & Kemas" untuk memeriksa rincian item</span>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="bg-[#F8FAFC] border-b border-slate-200/80 text-[11px] font-bold uppercase tracking-wider text-slate-500">
                        <th class="py-3.5 px-6">Order ID & Waktu</th>
                        <th class="py-3.5 px-4">Pembeli & Alamat</th>
                        <th class="py-3.5 px-4">Ringkasan Komoditas</th>
                        <th class="py-3.5 px-4">Pembayaran</th>
                        <th class="py-3.5 px-4">Status Operasional</th>
                        <th class="py-3.5 px-6 text-right">Aksi Admin</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-sm">
                    @forelse($orders as $order)
                        @php
                            $isPaid = ($order->payment && $order->payment->status === 'paid') || in_array($order->status_pesanan, ['Dibayar', 'Produk Disiapkan']);
                        @endphp
                        <tr class="hover:bg-[#F8FAFC]/80 transition">
                            <td class="py-4 px-6">
                                <p class="font-bold text-[#013137]">{{ $order->order_number ?? '#ORD-' . $order->id_orders }}</p>
                                <p class="text-xs text-slate-400 mt-0.5">{{ $order->created_at?->format('d M Y, H:i') }} WIB</p>
                            </td>
                            <td class="py-4 px-4">
                                <p class="font-semibold text-[#013137]">{{ $order->user->name ?? 'Pelanggan' }}</p>
                                <p class="text-xs text-slate-500 truncate max-w-[220px]">{{ $order->pembeliDetail->address ?? 'Area Pangandaran' }}</p>
                            </td>
                            <td class="py-4 px-4">
                                <p class="text-xs font-medium text-slate-700">
                                    @foreach($order->orderItems as $item)
                                        {{ $item->product->name ?? 'Produk' }} ({{ number_format($item->quantity, 1) }} kg)@if(!$loop->last), @endif
                                    @endforeach
                                </p>
                                <p class="text-[11px] text-[#297376] font-semibold mt-0.5">
                                    Total Berat: {{ number_format($order->orderItems->sum('quantity'), 1) }} kg
                                </p>
                            </td>
                            <td class="py-4 px-4">
                                <p class="font-bold text-[#013137]">Rp {{ number_format($order->total_amount, 0, ',', '.') }}</p>
                                <span class="inline-block mt-0.5 text-[11px] font-semibold px-2 py-0.5 rounded-md {{ $isPaid ? 'bg-emerald-50 text-emerald-700' : 'bg-amber-50 text-amber-700' }}">
                                    {{ strtoupper($order->payment->payment_method ?? 'Digital') }} • {{ $isPaid ? 'Lunas' : 'Belum Bayar' }}
                                </span>
                            </td>
                            <td class="py-4 px-4">
                                @if($order->status_pesanan === 'Produk Disiapkan')
                                    <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-semibold bg-[#215E68]/10 text-[#215E68]">
                                        <span class="w-1.5 h-1.5 rounded-full bg-[#215E68]"></span>
                                        Produk Disiapkan
                                    </span>
                                @elseif($isPaid)
                                    <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-semibold bg-amber-50 text-amber-700 border border-amber-200">
                                        <span class="w-1.5 h-1.5 rounded-full bg-amber-500"></span>
                                        Siap Dikemas
                                    </span>
                                @else
                                    <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-semibold bg-slate-100 text-slate-600">
                                        {{ $order->status_pesanan ?? 'Menunggu Pembayaran' }}
                                    </span>
                                @endif
                            </td>
                            <td class="py-4 px-6 text-right">
                                <a href="{{ route('admin.packing.show', $order->id_orders) }}"
                                   class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl text-xs font-semibold transition {{ $isPaid ? 'bg-[#215E68] text-white hover:bg-[#013137]' : 'bg-white text-slate-600 border border-slate-200 hover:bg-slate-50' }}">
                                    Detail & Kemas
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="py-12 text-center text-sm text-slate-400">
                                Belum ada pesanan yang masuk untuk disiapkan.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection