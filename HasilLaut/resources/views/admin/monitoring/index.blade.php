@extends('layouts.admin')

@section('title', 'Pemantauan Operasional Pesanan - HasilLaut')

@section('content')
<div class="p-6 lg:p-8 max-w-[1440px] mx-auto space-y-6">

    {{-- Header --}}
    <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-[#013137] tracking-tight">Pemantauan Operasional Pesanan</h1>
            <p class="text-sm text-slate-500 mt-1">Pantau status seluruh pesanan, cari berdasarkan Order ID, saring tanggal, dan cek timeline logistik.</p>
        </div>
        <span class="inline-flex items-center gap-2 px-3.5 py-2 rounded-xl bg-white border border-slate-200 text-xs font-semibold text-[#013137] shadow-sm self-start">
            <span class="w-2 h-2 rounded-full bg-[#297376]"></span>
            Live Status Hub
        </span>
    </div>

    @if(session('success'))
        <div class="rounded-2xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-xs font-semibold text-emerald-800">
            {{ session('success') }}
        </div>
    @endif

    @if(session('error'))
        <div class="rounded-2xl border border-rose-200 bg-rose-50 px-4 py-3 text-xs font-semibold text-rose-800">
            {{ session('error') }}
        </div>
    @endif

    {{-- Kartu Ringkasan --}}
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="bg-white rounded-2xl border border-slate-200/80 p-4 shadow-sm">
            <p class="text-xs font-medium text-slate-500">Total Pesanan Terfilter</p>
            <p class="text-2xl font-bold text-[#013137] mt-1">{{ $summary['total'] }}</p>
        </div>
        <div class="bg-white rounded-2xl border border-slate-200/80 p-4 shadow-sm">
            <p class="text-xs font-medium text-slate-500">Lunas / Tahap Disiapkan</p>
            <p class="text-2xl font-bold text-[#215E68] mt-1">{{ $summary['lunas_siap'] }}</p>
        </div>
        <div class="bg-white rounded-2xl border border-slate-200/80 p-4 shadow-sm">
            <p class="text-xs font-medium text-slate-500">Sedang Dikirim</p>
            <p class="text-2xl font-bold text-[#297376] mt-1">{{ $summary['dikirim'] }}</p>
        </div>
        <div class="bg-white rounded-2xl border border-slate-200/80 p-4 shadow-sm">
            <p class="text-xs font-medium text-slate-500">Selesai</p>
            <p class="text-2xl font-bold text-[#5C9396] mt-1">{{ $summary['selesai'] }}</p>
        </div>
    </div>

    {{-- Filter Pencarian Order ID, Status & Rentang Tanggal --}}
    <form method="GET" action="{{ route('admin.monitoring.index') }}"
          class="bg-white rounded-2xl border border-slate-200/80 p-4 shadow-sm grid grid-cols-1 md:grid-cols-12 gap-3 items-end">
        <div class="md:col-span-4">
            <label for="search" class="block text-xs font-semibold text-[#013137] mb-1">Cari Order ID</label>
            <input type="text" id="search" name="search" value="{{ $search }}"
                   placeholder="Contoh: ORD-20261201-01"
                   class="w-full rounded-xl border border-slate-200 px-3.5 py-2 text-xs text-[#013137] focus:outline-none focus:border-[#215E68]">
        </div>

        <div class="md:col-span-3">
            <label for="status" class="block text-xs font-semibold text-[#013137] mb-1">Status Operasional</label>
            <select id="status" name="status" onchange="this.form.submit()"
                    class="w-full rounded-xl border border-slate-200 px-3 py-2 text-xs text-[#013137] focus:outline-none focus:border-[#215E68]">
                <option value="all" {{ $statusFilter === 'all' ? 'selected' : '' }}>Semua Status</option>
                <option value="pending" {{ $statusFilter === 'pending' ? 'selected' : '' }}>Menunggu Pembayaran</option>
                <option value="dibayar" {{ $statusFilter === 'dibayar' ? 'selected' : '' }}>Dibayar</option>
                <option value="produk_disiapkan" {{ $statusFilter === 'produk_disiapkan' ? 'selected' : '' }}>Produk Disiapkan</option>
                <option value="sedang_dikirim" {{ $statusFilter === 'sedang_dikirim' ? 'selected' : '' }}>Sedang Dikirim</option>
                <option value="selesai" {{ $statusFilter === 'selesai' ? 'selected' : '' }}>Selesai</option>
            </select>
        </div>

        <div class="md:col-span-2">
            <label for="start_date" class="block text-xs font-semibold text-[#013137] mb-1">Dari Tanggal</label>
            <input type="date" id="start_date" name="start_date" value="{{ $startDate }}"
                   class="w-full rounded-xl border border-slate-200 px-3 py-2 text-xs text-[#013137] focus:outline-none focus:border-[#215E68]">
        </div>

        <div class="md:col-span-2">
            <label for="end_date" class="block text-xs font-semibold text-[#013137] mb-1">Sampai Tanggal</label>
            <input type="date" id="end_date" name="end_date" value="{{ $endDate }}"
                   class="w-full rounded-xl border border-slate-200 px-3 py-2 text-xs text-[#013137] focus:outline-none focus:border-[#215E68]">
        </div>

        <div class="md:col-span-1 flex gap-2">
            <button type="submit"
                    class="w-full py-2 px-3 rounded-xl bg-[#215E68] hover:bg-[#013137] text-white text-xs font-semibold transition">
                Filter
            </button>
        </div>
    </form>

    {{-- Grid Utama: Tabel Master (8 Kolom) & Timeline Logistik (4 Kolom) --}}
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">

        {{-- Tabel Master --}}
        <div class="lg:col-span-8 bg-white rounded-2xl border border-slate-200/80 shadow-sm overflow-hidden">
            <div class="px-6 py-4 border-b border-slate-100 flex items-center justify-between">
                <h2 class="text-sm font-bold text-[#013137]">Tabel Master Status Pesanan</h2>
                <a href="{{ route('admin.monitoring.index') }}" class="text-xs font-semibold text-[#297376] hover:underline">Reset Filter</a>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="bg-[#F8FAFC] border-b border-slate-200/80 text-[11px] font-bold uppercase tracking-wider text-slate-500">
                            <th class="py-3.5 px-5">Order ID & Tanggal</th>
                            <th class="py-3.5 px-4">Pembeli</th>
                            <th class="py-3.5 px-4">Total</th>
                            <th class="py-3.5 px-4">Status</th>
                            <th class="py-3.5 px-5 text-right">Timeline</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 text-xs">
                        @forelse($orders as $order)
                            @php
                                $isSelected = $selectedOrder && $selectedOrder->id_orders === $order->id_orders;
                            @endphp
                            <tr class="{{ $isSelected ? 'bg-[#215E68]/5' : 'hover:bg-[#F8FAFC]' }} transition">
                                <td class="py-3.5 px-5">
                                    <p class="font-bold text-[#013137]">{{ $order->order_number ?? '#ORD-' . $order->id_orders }}</p>
                                    <p class="text-[11px] text-slate-400">{{ $order->created_at?->format('d M Y, H:i') }}</p>
                                </td>
                                <td class="py-3.5 px-4 font-medium text-[#013137]">
                                    {{ $order->user->name ?? 'Pelanggan' }}
                                </td>
                                <td class="py-3.5 px-4 font-bold text-[#013137]">
                                    Rp {{ number_format($order->total_amount, 0, ',', '.') }}
                                </td>
                                <td class="py-3.5 px-4">
                                    <span class="inline-block px-2.5 py-1 rounded-full text-[11px] font-semibold bg-[#297376]/10 text-[#215E68]">
                                        {{ $order->computed_status }}
                                    </span>
                                </td>
                                <td class="py-3.5 px-5 text-right">
                                    <a href="{{ route('admin.monitoring.index', array_merge(request()->query(), ['order_id' => $order->id_orders])) }}"
                                       class="inline-block px-3 py-1.5 rounded-lg border border-slate-200 text-[#013137] font-semibold hover:bg-slate-50 transition">
                                        Lihat Alur
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="py-10 text-center text-slate-400">
                                    Tidak ada data pesanan yang cocok dengan filter saat ini.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        {{-- Panel Timeline Logistik & ACC Refund --}}
        <div class="lg:col-span-4 bg-white rounded-2xl border border-slate-200/80 p-6 shadow-sm">
            @if($selectedOrder)
                @php
                    $refundStatusUpper = strtoupper((string) ($selectedOrder->payment->status ?? $selectedOrder->status_pesanan ?? ''));
                    $isRefundRequestedAdmin = $refundStatusUpper === 'REFUND_REQUESTED';
                @endphp

                <div class="border-b border-slate-100 pb-4 mb-5">
                    <span class="text-[11px] font-bold uppercase tracking-wider text-[#297376]">Timeline Logistik</span>
                    <h2 class="text-base font-bold text-[#013137] mt-0.5">
                        {{ $selectedOrder->order_number ?? '#ORD-' . $selectedOrder->id_orders }}
                    </h2>
                    <p class="text-xs text-slate-500 mt-0.5">Status Saat Ini: <span class="font-semibold text-[#215E68]">{{ $selectedOrder->computed_status }}</span></p>
                </div>

                @if($isRefundRequestedAdmin)
                    <div id="admin-refund-approval-box" class="mb-5 rounded-xl border border-amber-200 bg-amber-50/80 p-3.5 space-y-2.5">
                        <div>
                            <span class="inline-block text-[10px] font-bold uppercase tracking-wide px-2 py-0.5 rounded-full bg-amber-200/80 text-amber-900">
                                Menunggu ACC Refund
                            </span>
                            <p class="text-xs font-bold text-[#013137] mt-1">
                                Pengajuan Refund Pembeli
                            </p>
                            <p class="text-[11px] text-slate-600">
                                Setujui untuk mengubah status menjadi Refunded atau tolak pengajuan ini.
                            </p>
                        </div>

                        <div class="flex items-center gap-2">
                            <form action="{{ route('admin.monitoring.refund.approve', $selectedOrder->id_orders) }}" method="POST" class="flex-1">
                                @csrf
                                <button type="submit"
                                        onclick="return confirm('ACC refund untuk pesanan #{{ $selectedOrder->order_number }}?')"
                                        class="w-full py-2 px-3 rounded-lg bg-[#215E68] hover:bg-[#013137] text-white text-xs font-semibold transition">
                                    ACC Refund
                                </button>
                            </form>

                            <form action="{{ route('admin.monitoring.refund.reject', $selectedOrder->id_orders) }}" method="POST">
                                @csrf
                                <button type="submit"
                                        onclick="return confirm('Tolak pengajuan refund untuk pesanan #{{ $selectedOrder->order_number }}?')"
                                        class="py-2 px-3 rounded-lg border border-rose-200 bg-white hover:bg-rose-50 text-rose-700 text-xs font-semibold transition">
                                    Tolak
                                </button>
                            </form>
                        </div>
                    </div>
                @endif

                <div class="space-y-4">
                    @foreach($selectedOrder->timeline as $item)
                        <div class="flex items-start gap-3">
                            <div class="mt-1 w-3 h-3 rounded-full flex-shrink-0 {{ $item['done'] ? 'bg-[#215E68]' : 'bg-slate-200 border border-slate-300' }}"></div>
                            <div class="flex-1 min-w-0">
                                <p class="text-xs font-bold {{ $item['done'] ? 'text-[#013137]' : 'text-slate-400' }}">
                                    {{ $item['step'] }}
                                </p>
                                <p class="text-[11px] text-slate-500">{{ $item['desc'] }}</p>
                                <p class="text-[11px] font-medium {{ $item['done'] ? 'text-[#297376]' : 'text-slate-400' }} mt-0.5">
                                    {{ $item['time'] }}
                                </p>
                            </div>
                        </div>
                    @endforeach
                </div>
            @else
                <p class="text-xs text-slate-400 text-center py-8">Pilih pesanan untuk menampilkan timeline logistik.</p>
            @endif
        </div>
    </div>
</div>
@endsection