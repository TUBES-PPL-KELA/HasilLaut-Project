@extends('layouts.admin')

@section('content')
<div class="p-4 sm:p-6 lg:p-8 max-w-7xl mx-auto space-y-6">

    <!-- Header Halaman -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-[24px] sm:text-[26px] font-extrabold text-[#013137] tracking-tight">
                Dasbor Analitik & Performa Hub
            </h1>
            <p class="text-sm text-gray-500 mt-1">
                Pantau data penjualan bulanan, tren tahunan, stok gudang, dan transaksi terbaru secara real-time.
            </p>
        </div>

        <div class="inline-flex items-center gap-2 self-start sm:self-auto px-3.5 py-2 rounded-xl bg-white border border-gray-200 text-xs font-semibold text-gray-600 shadow-xs">
            <span class="w-2 h-2 rounded-full bg-emerald-500 animate-pulse"></span>
            Hub Pangandaran &bull; {{ \Carbon\Carbon::now()->translatedFormat('d M Y') }}
        </div>
    </div>

    <!-- Baris 1: 3 Kartu KPI Utama -->
    <div class="grid grid-cols-1 md:grid-cols-3 gap-5">

        <!-- KPI 1: Penjualan Bulan Ini -->
        <div class="bg-white rounded-2xl border border-gray-200/80 p-5 shadow-xs flex items-start justify-between">
            <div>
                <p class="text-xs font-semibold text-gray-500">Penjualan Bulan Ini</p>
                <h2 class="text-2xl sm:text-[26px] font-extrabold text-[#013137] mt-1.5 tracking-tight">
                    Rp {{ number_format($salesThisMonth, 0, ',', '.') }}
                </h2>
                <div class="mt-2.5 flex items-center gap-1.5 text-xs font-semibold">
                    @if($salesGrowthPercent >= 0)
                        <span class="inline-flex items-center gap-1 text-emerald-600">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M13 7h8m0 0v8m0-8l-8 8-4-4-6 6"></path>
                            </svg>
                            +{{ number_format($salesGrowthPercent, 1) }}%
                        </span>
                    @else
                        <span class="inline-flex items-center gap-1 text-red-600">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M13 17h8m0 0V9m0 8l-8-8-4 4-6-6"></path>
                            </svg>
                            {{ number_format($salesGrowthPercent, 1) }}%
                        </span>
                    @endif
                    <span class="text-gray-400 font-normal">dari bulan lalu</span>
                </div>
            </div>

            <div class="w-11 h-11 rounded-xl bg-teal-50 border border-teal-100 flex items-center justify-center text-[#013137] flex-shrink-0">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z"></path>
                </svg>
            </div>
        </div>

        <!-- KPI 2: Total Pesanan Selesai -->
        <div class="bg-white rounded-2xl border border-gray-200/80 p-5 shadow-xs flex items-start justify-between">
            <div>
                <p class="text-xs font-semibold text-gray-500">Total Pesanan Selesai</p>
                <h2 class="text-2xl sm:text-[26px] font-extrabold text-[#013137] mt-1.5 tracking-tight">
                    {{ number_format($completedOrdersThisMonth, 0, ',', '.') }} Pesanan
                </h2>
                <div class="mt-2.5 flex items-center gap-1.5 text-xs text-gray-500">
                    <svg class="w-3.5 h-3.5 text-[#215E68]" fill="currentColor" viewBox="0 0 20 20">
                        <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"></path>
                    </svg>
                    <span>Terlaksana dalam bulan ini</span>
                </div>
            </div>

            <div class="w-11 h-11 rounded-xl bg-teal-50 border border-teal-100 flex items-center justify-center text-[#013137] flex-shrink-0">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 8h14M5 8a2 2 0 110-4h14a2 2 0 110 4M5 8v10a2 2 0 002 2h10a2 2 0 002-2V8m-9 4h4"></path>
                </svg>
            </div>
        </div>

        <!-- KPI 3: Total Ikan Terjual -->
        <div class="bg-white rounded-2xl border border-gray-200/80 p-5 shadow-xs flex items-start justify-between">
            <div>
                <p class="text-xs font-semibold text-gray-500">Total Ikan Terjual</p>
                <h2 class="text-2xl sm:text-[26px] font-extrabold text-[#013137] mt-1.5 tracking-tight">
                    {{ rtrim(rtrim(number_format($totalFishSoldKg, 2, ',', '.'), '0'), ',') ?: '0' }} kg
                </h2>
                <div class="mt-2.5 flex items-center gap-1.5 text-xs text-gray-500">
                    <span class="w-2 h-2 rounded-full bg-[#215E68]"></span>
                    <span>Fresh Tangkapan Pesisir</span>
                </div>
            </div>

            <div class="w-11 h-11 rounded-xl bg-teal-50 border border-teal-100 flex items-center justify-center text-[#013137] flex-shrink-0">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 6l3 1m0 0l-3 9a5.002 5.002 0 006.001 0M6 7l3 9M6 7l6-2m6 2l3-1m-3 1l-3 9a5.002 5.002 0 006.001 0M18 7l3 9m-3-9l-6-2m0-2v2m0 16V5m0 16H9m3 0h3"></path>
                </svg>
            </div>
        </div>
    </div>

    <!-- Baris 2: Grafik Tren Penjualan & Flash Sale Aktif -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-5">

        <!-- Grafik Tren Penjualan per Bulan (8 Kolom) -->
        <div class="lg:col-span-8 bg-white rounded-2xl border border-gray-200/80 p-5 sm:p-6 shadow-xs flex flex-col justify-between">
            <div class="flex items-center justify-between gap-2 mb-6">
                <div class="flex items-center gap-2">
                    <svg class="w-5 h-5 text-[#215E68]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"></path>
                    </svg>
                    <h3 class="text-sm sm:text-base font-extrabold text-[#013137]">
                        Grafik Tren Penjualan per Bulan ({{ $currentYear }})
                    </h3>
                </div>
                <span class="text-xs font-medium text-gray-400">Satuan: Juta Rupiah</span>
            </div>

            <!-- Area Bar Chart -->
            <div class="overflow-x-auto pb-2">
                <div class="min-w-[500px] h-56 flex items-end justify-between gap-2.5 sm:gap-3 pt-8 px-2 border-b border-gray-100">
                    @foreach($monthlySalesChart as $bar)
                        <div class="flex-1 flex flex-col items-center h-full justify-end group relative">
                            <!-- Tooltip Nominal saat Hover -->
                            <div class="opacity-0 group-hover:opacity-100 transition-opacity pointer-events-none absolute -top-7 bg-[#013137] text-white text-[10px] font-bold px-2 py-1 rounded-md whitespace-nowrap shadow-sm z-10">
                                Rp {{ number_format($bar['amount'], 0, ',', '.') }}
                            </div>

                            <!-- Batang Grafik -->
                            <div style="height: {{ $bar['height_percent'] }}%;"
                                class="w-full max-w-[28px] rounded-t-lg transition-all duration-300 {{ $bar['is_current'] ? 'bg-[#013137] ring-2 ring-[#013137]/20' : ($bar['amount'] > 0 ? 'bg-[#215E68] group-hover:bg-[#013137]' : 'bg-gray-100') }}">
                            </div>
                        </div>
                    @endforeach
                </div>

                <!-- Label Bulan -->
                <div class="min-w-[500px] flex items-center justify-between gap-2.5 sm:gap-3 pt-2.5 px-2">
                    @foreach($monthlySalesChart as $bar)
                        <div class="flex-1 text-center">
                            <span class="text-[11px] {{ $bar['is_current'] ? 'font-extrabold text-[#013137]' : 'font-medium text-gray-500' }}">
                                {{ $bar['label'] }}
                            </span>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>

        <!-- Flash Sale Aktif (4 Kolom) -->
        <div class="lg:col-span-4 bg-white rounded-2xl border border-gray-200/80 p-5 sm:p-6 shadow-xs flex flex-col justify-between">
            <div>
                <div class="flex items-center justify-between gap-2 mb-4">
                    <div class="flex items-center gap-2">
                        <svg class="w-4 h-4 text-amber-500" fill="currentColor" viewBox="0 0 20 20">
                            <path fill-rule="evenodd" d="M11.3 1.046A1 1 0 0112 2v5h4a1 1 0 01.82 1.573l-7 10A1 1 0 018 18v-5H4a1 1 0 01-.82-1.573l7-10a1 1 0 011.12-.38z" clip-rule="evenodd"></path>
                        </svg>
                        <h3 class="text-sm sm:text-base font-extrabold text-[#013137]">Flash Sale Aktif</h3>
                    </div>
                    <a href="{{ route('admin.flash_sale.index') }}" class="text-[11px] font-bold text-[#215E68] hover:underline">
                        Kelola &rarr;
                    </a>
                </div>

                <div class="space-y-3">
                    @forelse($activeFlashSales as $fs)
                        @php
                            $fsProduct = $fs->inventoryBatch->product ?? null;
                            $fsImage = $fsProduct && $fsProduct->image
                                ? (\Illuminate\Support\Str::startsWith($fsProduct->image, ['http://', 'https://']) ? $fsProduct->image : asset('storage/' . $fsProduct->image))
                                : 'https://placehold.co/80x80/e2e8f0/013137?text=Ikan';
                            $discountPercent = $fs->discount->percent ?? 0;
                        @endphp
                        <div class="flex items-center justify-between gap-3 p-2.5 rounded-xl bg-slate-50/80 border border-gray-100">
                            <div class="flex items-center gap-3 min-w-0">
                                <img src="{{ $fsImage }}" alt="{{ $fsProduct->name ?? 'Produk Promo' }}"
                                    class="w-11 h-11 rounded-xl object-cover border border-gray-200 flex-shrink-0">
                                <div class="min-w-0">
                                    <p class="text-xs font-bold text-gray-900 truncate">
                                        {{ $fsProduct->name ?? 'Produk Flash Sale' }}
                                    </p>
                                    <p class="text-[11px] font-semibold text-gray-500 mt-0.5">
                                        Rp {{ number_format($fs->flash_sale_price, 0, ',', '.') }} <span class="font-normal text-gray-400">/ kg</span>
                                    </p>
                                </div>
                            </div>

                            <span class="px-2 py-1 rounded-lg bg-red-500 text-white text-[11px] font-extrabold flex-shrink-0">
                                -{{ rtrim(rtrim(number_format($discountPercent, 1), '0'), '.') }}%
                            </span>
                        </div>
                    @empty
                        <div class="py-10 text-center">
                            <p class="text-xs font-medium text-gray-400">Belum ada item Flash Sale yang sedang aktif.</p>
                        </div>
                    @endforelse
                </div>
            </div>
        </div>
    </div>

    <!-- Baris 3: Top 5 Produk Paling Laris & Top 5 Stok Gudang Krisis -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-5">

        <!-- Top 5 Produk Paling Laris -->
        <div class="bg-white rounded-2xl border border-gray-200/80 p-5 sm:p-6 shadow-xs">
            <div class="flex items-center gap-2 mb-4">
                <svg class="w-4 h-4 text-amber-500" fill="currentColor" viewBox="0 0 20 20">
                    <path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z"></path>
                </svg>
                <h3 class="text-sm sm:text-base font-extrabold text-[#013137]">Top 5 Produk Paling Laris</h3>
            </div>

            <div class="space-y-2.5">
                @forelse($topSellingProducts as $idx => $item)
                    <div class="flex items-center justify-between gap-3 px-3.5 py-2.5 rounded-xl bg-slate-50/70 border border-gray-100">
                        <div class="flex items-center gap-3 min-w-0">
                            <span class="w-6 h-6 rounded-full bg-[#013137] text-white text-xs font-extrabold flex items-center justify-center flex-shrink-0">
                                {{ $idx + 1 }}
                            </span>
                            <span class="text-xs sm:text-sm font-bold text-gray-800 truncate">
                                {{ $item->product->name ?? 'Produk Dihapus' }}
                            </span>
                        </div>

                        <span class="px-2.5 py-1 rounded-lg bg-white border border-gray-200 text-xs font-bold text-[#013137] flex-shrink-0">
                            {{ rtrim(rtrim(number_format($item->total_sold, 2, ',', '.'), '0'), ',') }} kg Terjual
                        </span>
                    </div>
                @empty
                    <div class="py-8 text-center">
                        <p class="text-xs font-medium text-gray-400">Belum ada data penjualan produk yang tercatat.</p>
                    </div>
                @endforelse
            </div>
        </div>

        <!-- Top 5 Stok Gudang Krisis -->
        <div class="bg-white rounded-2xl border border-gray-200/80 p-5 sm:p-6 shadow-xs">
            <div class="flex items-center justify-between gap-2 mb-4">
                <div class="flex items-center gap-2">
                    <svg class="w-4 h-4 text-red-500" fill="currentColor" viewBox="0 0 20 20">
                        <path fill-rule="evenodd" d="M8.257 3.099c.765-1.36 2.722-1.36 3.486 0l5.58 9.92c.75 1.334-.213 2.98-1.742 2.98H4.42c-1.53 0-2.493-1.646-1.743-2.98l5.58-9.92zM11 13a1 1 0 11-2 0 1 1 0 012 0zm-1-8a1 1 0 00-1 1v3a1 1 0 002 0V6a1 1 0 00-1-1z" clip-rule="evenodd"></path>
                    </svg>
                    <h3 class="text-sm sm:text-base font-extrabold text-[#013137]">Top 5 Stok Gudang Krisis</h3>
                </div>
                <a href="{{ route('admin.product.index') }}" class="text-[11px] font-bold text-[#215E68] hover:underline">
                    Tambah Stok &rarr;
                </a>
            </div>

            <div class="space-y-2.5">
                @forelse($criticalStockProducts as $crit)
                    <div class="flex items-center justify-between gap-3 px-3.5 py-2.5 rounded-xl bg-slate-50/70 border border-gray-100">
                        <div class="flex items-center gap-3 min-w-0">
                            <span class="w-6 h-6 rounded-lg bg-red-50 text-red-600 border border-red-100 flex items-center justify-center flex-shrink-0">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"></path>
                                </svg>
                            </span>
                            <span class="text-xs sm:text-sm font-bold text-gray-800 truncate">
                                {{ $crit->name }}
                            </span>
                        </div>

                        <span class="px-2.5 py-1 rounded-lg bg-red-50 border border-red-200 text-xs font-extrabold text-red-600 flex-shrink-0">
                            Sisa {{ rtrim(rtrim(number_format($crit->total_stock, 2, ',', '.'), '0'), ',') ?: '0' }} kg
                        </span>
                    </div>
                @empty
                    <div class="py-8 text-center">
                        <p class="text-xs font-medium text-emerald-600">Semua stok produk gudang dalam batas aman (&gt; 15 kg).</p>
                    </div>
                @endforelse
            </div>
        </div>
    </div>

    <!-- Baris 4: Tabel Pesanan Masuk Terbaru -->
    <div class="bg-white rounded-2xl border border-gray-200/80 shadow-xs overflow-hidden">
        <div class="px-5 sm:px-6 py-4 border-b border-gray-100 flex items-center justify-between gap-3">
            <div class="flex items-center gap-2">
                <svg class="w-4 h-4 text-[#013137]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                </svg>
                <h3 class="text-sm sm:text-base font-extrabold text-[#013137]">Pesanan Masuk Terbaru</h3>
            </div>

            <a href="{{ route('admin.orders.index') }}" class="text-xs font-bold text-[#215E68] hover:text-[#013137] transition">
                Lihat Semua Pesanan &rarr;
            </a>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="border-b border-gray-100 bg-slate-50/70 text-[11px] font-bold text-gray-400 uppercase tracking-wider">
                        <th class="py-3.5 px-5">ID Order</th>
                        <th class="py-3.5 px-5">Nama Pembeli</th>
                        <th class="py-3.5 px-5">Produk Dipesan</th>
                        <th class="py-3.5 px-5">Total Bayar</th>
                        <th class="py-3.5 px-5">Metode</th>
                        <th class="py-3.5 px-5">Status Operasional</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 text-xs sm:text-sm">
                    @forelse($recentOrders as $order)
                        @php
                            $itemsSummary = $order->orderItems->map(function ($oi) {
                                $qtyText = rtrim(rtrim(number_format($oi->quantity, 2, ',', '.'), '0'), ',');
                                return ($oi->product->name ?? 'Produk') . ' (' . $qtyText . 'kg)';
                            })->implode(', ');

                            $statusText = $order->status_pesanan ?? 'Menunggu Pembayaran';
                            $badgeClass = match (strtolower($statusText)) {
                                'selesai', 'lunas', 'terkirim' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
                                'dijemput kurir', 'dikirim' => 'bg-sky-50 text-sky-700 border-sky-200',
                                'dibatalkan', 'batal' => 'bg-red-50 text-red-700 border-red-200',
                                default => 'bg-amber-50 text-amber-700 border-amber-200',
                            };
                        @endphp
                        <tr class="hover:bg-slate-50/60 transition">
                            <td class="py-3.5 px-5 font-extrabold text-[#013137] whitespace-nowrap">
                                #{{ $order->order_number ?? $order->id_orders }}
                            </td>
                            <td class="py-3.5 px-5 font-semibold text-gray-800 whitespace-nowrap">
                                {{ $order->user->name ?? 'Pelanggan' }}
                            </td>
                            <td class="py-3.5 px-5 text-gray-600 max-w-xs truncate" title="{{ $itemsSummary }}">
                                {{ $itemsSummary ?: '-' }}
                            </td>
                            <td class="py-3.5 px-5 font-extrabold text-gray-900 whitespace-nowrap">
                                Rp {{ number_format($order->total_amount, 0, ',', '.') }}
                            </td>
                            <td class="py-3.5 px-5 font-semibold text-gray-600 whitespace-nowrap">
                                {{ $order->payment->payment_method ?? '-' }}
                            </td>
                            <td class="py-3.5 px-5 whitespace-nowrap">
                                <span class="inline-flex items-center px-2.5 py-1 rounded-lg border text-[11px] font-bold {{ $badgeClass }}">
                                    {{ $statusText }}
                                </span>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="py-10 px-5 text-center text-xs font-medium text-gray-400">
                                Belum ada transaksi pesanan masuk. Dashboard akan otomatis terisi saat pembeli melakukan checkout.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

</div>
@endsection