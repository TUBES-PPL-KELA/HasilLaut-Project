@extends('layouts.admin')

@section('title', 'Manajemen Penyiapan & Pengemasan - HasilLaut')

@section('content')
<div class="p-6 lg:p-8 max-w-[1440px] mx-auto space-y-6">

    {{-- Header Halaman --}}
    <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-[#013137] tracking-tight">Manajemen Penyiapan & Pengemasan Pesanan</h1>
            <p class="text-sm text-slate-500 mt-1">Pilih pesanan berstatus <span class="font-semibold text-[#215E68]">Dibayar</span> untuk memeriksa rincian item, melengkapi checklist rantai dingin, dan menandai produk disiapkan.</p>
        </div>
        <span class="inline-flex items-center gap-2 px-3.5 py-2 rounded-xl bg-white border border-slate-200 text-xs font-semibold text-[#013137] shadow-sm self-start">
            <span class="w-2 h-2 rounded-full bg-[#215E68]"></span>
            Hub Pangandaran • Aktif
        </span>
    </div>

    {{-- Tab Filter Status (Termasuk status "Dibayar" & "Pending") --}}
    <div class="flex flex-wrap items-center gap-2.5">
        <a href="{{ route('admin.packing.index', ['status' => 'all']) }}"
           class="px-4 py-2 rounded-full text-xs font-semibold transition flex items-center gap-2 {{ $statusFilter === 'all' ? 'bg-[#013137] text-white shadow-sm' : 'bg-white text-[#013137] border border-slate-200 hover:bg-slate-50' }}">
            Semua Pesanan
            <span class="px-2 py-0.5 rounded-full text-[11px] {{ $statusFilter === 'all' ? 'bg-white/20 text-white' : 'bg-slate-100 text-slate-700' }}">{{ $counts['all'] }}</span>
        </a>

        <a href="{{ route('admin.packing.index', ['status' => 'dibayar']) }}"
           class="px-4 py-2 rounded-full text-xs font-semibold transition flex items-center gap-2 {{ $statusFilter === 'dibayar' ? 'bg-[#215E68] text-white shadow-sm' : 'bg-white text-[#013137] border border-slate-200 hover:bg-slate-50' }}">
            Dibayar
            <span class="px-2 py-0.5 rounded-full text-[11px] {{ $statusFilter === 'dibayar' ? 'bg-white/20 text-white' : 'bg-emerald-100 text-emerald-800' }}">{{ $counts['dibayar'] }}</span>
        </a>

        <a href="{{ route('admin.packing.index', ['status' => 'disiapkan']) }}"
           class="px-4 py-2 rounded-full text-xs font-semibold transition flex items-center gap-2 {{ $statusFilter === 'disiapkan' ? 'bg-[#297376] text-white shadow-sm' : 'bg-white text-[#013137] border border-slate-200 hover:bg-slate-50' }}">
            produk_disiapkan
            <span class="px-2 py-0.5 rounded-full text-[11px] {{ $statusFilter === 'disiapkan' ? 'bg-white/20 text-white' : 'bg-[#297376]/15 text-[#215E68]' }}">{{ $counts['disiapkan'] }}</span>
        </a>

        <a href="{{ route('admin.packing.index', ['status' => 'pending']) }}"
           class="px-4 py-2 rounded-full text-xs font-semibold transition flex items-center gap-2 {{ $statusFilter === 'pending' ? 'bg-[#5C9396] text-white shadow-sm' : 'bg-white text-[#013137] border border-slate-200 hover:bg-slate-50' }}">
            Pending
            <span class="px-2 py-0.5 rounded-full text-[11px] {{ $statusFilter === 'pending' ? 'bg-white/20 text-white' : 'bg-amber-100 text-amber-800' }}">{{ $counts['pending'] }}</span>
        </a>
    </div>

    {{-- Tabel Pesanan --}}
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm overflow-hidden">
        <div class="px-6 py-4 border-b border-slate-100 flex items-center justify-between">
            <h2 class="text-sm font-bold text-[#013137]">Daftar Pesanan Masuk</h2>
            <span class="text-xs text-slate-500">Klik ikon detail / tombol buka untuk rincian item & pengemasan</span>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="bg-[#F8FAFC] border-b border-slate-200/80 text-[11px] font-bold uppercase tracking-wider text-slate-500">
                        <th class="py-3.5 px-6">Order ID & Waktu</th>
                        <th class="py-3.5 px-4">Pembeli</th>
                        <th class="py-3.5 px-4">Produk & Berat</th>
                        <th class="py-3.5 px-4">Total Bayar</th>
                        <th class="py-3.5 px-4">Status Pesanan</th>
                        <th class="py-3.5 px-6 text-right">Detail</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-sm">
                    @forelse($orders as $order)
                        <tr class="hover:bg-[#F8FAFC]/80 transition">
                            <td class="py-4 px-6">
                                <p class="font-bold text-[#013137]">{{ $order->order_number ?? '#ORD-' . $order->id_orders }}</p>
                                <p class="text-xs text-slate-400 mt-0.5">{{ \Carbon\Carbon::parse($order->created_at)->format('d M Y, H:i') }} WIB</p>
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
                                <span class="text-[11px] text-slate-500">{{ strtoupper($order->payment->payment_method ?? 'Digital') }}</span>
                            </td>
                            <td class="py-4 px-4">
                                @if($order->is_packed_flag)
                                    <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-semibold bg-[#215E68]/10 text-[#215E68]">
                                        <span class="w-1.5 h-1.5 rounded-full bg-[#215E68]"></span>
                                        {{ $order->computed_status }}
                                    </span>
                                @elseif($order->computed_status === 'Dibayar')
                                    <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-600"></span>
                                        Dibayar
                                    </span>
                                @else
                                    <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-semibold bg-amber-50 text-amber-800 border border-amber-200">
                                        <span class="w-1.5 h-1.5 rounded-full bg-amber-500"></span>
                                        {{ $order->computed_status }}
                                    </span>
                                @endif
                            </td>
                            <td class="py-4 px-6 text-right">
                                <a href="{{ route('admin.packing.show', $order->id_orders) }}"
                                   title="Lihat Rincian & Pengemasan"
                                   class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl text-xs font-semibold transition {{ $order->computed_status === 'Dibayar' ? 'bg-[#215E68] text-white hover:bg-[#013137]' : 'bg-white text-[#013137] border border-slate-200 hover:bg-slate-50' }}">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path>
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"></path>
                                    </svg>
                                    Detail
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
<!-- faebhseb -->
