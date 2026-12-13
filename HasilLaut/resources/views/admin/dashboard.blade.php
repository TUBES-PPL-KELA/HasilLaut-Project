@extends('layouts.admin')

@section('content')
<div class="p-4 sm:p-6 lg:p-8 max-w-7xl mx-auto space-y-6">

    <!-- Header Halaman -->
    <div class="flex flex-col xl:flex-row xl:items-center xl:justify-between gap-4">
        <div class="min-w-0">
            <h1 class="text-[24px] sm:text-[26px] font-extrabold text-[#013137] tracking-tight">
                Dasbor Analitik & Performa Hub
            </h1>
            <p class="text-sm text-gray-500 mt-1">
                Pantau data penjualan harian, bulanan, stok gudang, dan transaksi terbaru secara real-time.
            </p>
        </div>

        <div class="flex items-center gap-2.5 self-start xl:self-auto shrink-0">
            <div class="inline-flex items-center gap-2 px-3.5 py-2 rounded-xl bg-white border border-gray-200 text-xs font-semibold text-gray-600 shadow-xs whitespace-nowrap">
                <span class="w-2 h-2 rounded-full bg-emerald-500 animate-pulse"></span>
                Hub Pangandaran &bull; {{ \Carbon\Carbon::now()->translatedFormat('d M Y') }}
            </div>

            @php
                $notifUser = auth()->user();
                $adminNotifications = ($notifUser && method_exists($notifUser, 'unreadNotifications'))
                    ? $notifUser->unreadNotifications()->latest()->take(6)->get()
                    : collect();

                if ($adminNotifications->isEmpty() && \Illuminate\Support\Facades\Schema::hasTable('notifications') && $notifUser) {
                    $adminNotifications = \Illuminate\Support\Facades\DB::table('notifications')
                        ->where('notifiable_id', $notifUser->getKey())
                        ->orderByDesc('created_at')
                        ->limit(6)
                        ->get();
                }

                $unreadNotifCount = ($notifUser && method_exists($notifUser, 'unreadNotifications'))
                    ? $notifUser->unreadNotifications()->count()
                    : $adminNotifications->count();
            @endphp

            <!-- Tombol & Dropdown Notifikasi (Logo Bel) -->
            <div class="relative" id="adminNotifWrapper">
                <button type="button"
                        id="btnAdminNotifBell"
                        onclick="toggleAdminNotifDropdown(event)"
                        aria-label="Notifikasi Pesanan"
                        title="Notifikasi Pesanan"
                        class="relative inline-flex items-center justify-center w-9 h-9 rounded-xl bg-white hover:bg-gray-50 border border-gray-200 text-[#013137] shadow-xs transition cursor-pointer">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                              d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V4a2 2 0 10-4 0v1.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"></path>
                    </svg>

                    @if($unreadNotifCount > 0)
                        <span id="adminNotifBadge"
                              class="absolute -top-1.5 -right-1.5 min-w-[18px] h-[18px] px-1 rounded-full bg-red-600 text-white text-[10px] font-extrabold flex items-center justify-center leading-none">
                            {{ $unreadNotifCount > 99 ? '99+' : $unreadNotifCount }}
                        </span>
                    @endif
                </button>

                <!-- Dropdown Daftar Notifikasi -->
                <div id="adminNotifDropdown"
                     class="hidden absolute right-0 mt-2 w-80 sm:w-96 bg-white rounded-2xl border border-gray-200 shadow-xl z-50 overflow-hidden">
                    <div class="px-4 py-3 border-b border-gray-100 bg-slate-50/70 flex items-center justify-between">
                        <div class="flex items-center gap-2">
                            <span class="text-xs font-extrabold text-[#013137]">Notifikasi Pesanan</span>
                            <span class="px-2 py-0.5 rounded-md bg-teal-50 border border-teal-100 text-[10px] font-bold text-[#215E68]">
                                {{ $unreadNotifCount }} belum dibaca
                            </span>
                        </div>
                        <a href="{{ route('admin.packing.index') }}"
                           class="text-[11px] font-bold text-[#215E68] hover:underline">
                            Semua &rarr;
                        </a>
                    </div>

                    <div class="divide-y divide-gray-100 max-h-80 overflow-y-auto">
                        @forelse($adminNotifications as $notif)
                            @php
                                $rawData = $notif->data ?? [];
                                $payload = is_array($rawData) ? $rawData : (json_decode($rawData, true) ?? []);
                                $orderId = $payload['order_id'] ?? null;
                                $orderNumber = $payload['order_number'] ?? null;
                                $targetUrl = $orderId
                                    ? route('admin.packing.index', ['selected' => $orderId])
                                    : route('admin.packing.index');
                            @endphp
                            <a href="{{ $targetUrl }}"
                               class="block px-4 py-3 hover:bg-slate-50 transition">
                                <div class="flex items-start justify-between gap-2">
                                    <p class="text-xs font-extrabold text-[#013137]">
                                        {{ $payload['title'] ?? 'Notifikasi Pesanan' }}
                                    </p>
                                    @if($orderNumber)
                                        <span class="px-1.5 py-0.5 rounded bg-slate-100 text-[10px] font-bold text-gray-600 shrink-0">
                                            {{ $orderNumber }}
                                        </span>
                                    @endif
                                </div>
                                <p class="text-[11px] text-gray-600 mt-1 leading-relaxed">
                                    {{ $payload['message'] ?? 'Terdapat pembaruan transaksi/pesanan terbaru.' }}
                                </p>
                            </a>
                        @empty
                            <div class="px-4 py-8 text-center">
                                <p class="text-xs font-medium text-gray-400">Belum ada notifikasi baru.</p>
                            </div>
                        @endforelse
                    </div>
                </div>
            </div>

            <!-- Tombol Buka Modal Ekspor Laporan -->
            <button type="button"
                    onclick="openExportModal()"
                    class="inline-flex items-center gap-2 px-4 py-2 rounded-xl bg-[#0F2F36] hover:bg-[#013137] text-white text-xs font-bold shadow-xs transition cursor-pointer whitespace-nowrap">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
                </svg>
                <span>Ekspor Laporan</span>
            </button>
        </div>
    </div>

    <!-- Baris 1: 3 Kartu KPI Utama -->
    <div class="grid grid-cols-1 md:grid-cols-3 gap-5">

        <!-- KPI 1: Penjualan Lunas Bulan Ini -->
        <div class="bg-white rounded-2xl border border-gray-200/80 p-5 shadow-xs flex flex-col justify-between">
            <div class="flex items-start justify-between">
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

            <div class="mt-4 pt-3 border-t border-gray-100 flex items-center justify-between text-[11px] text-gray-500">
                <span>Hari Ini: <strong class="text-[#013137]">Rp {{ number_format($salesToday, 0, ',', '.') }}</strong></span>
                <span>{{ $currentYear }}: <strong class="text-[#215E68]">Rp {{ number_format($salesThisYear, 0, ',', '.') }}</strong></span>
            </div>
        </div>

        <!-- KPI 2: Total Pesanan Selesai -->
        <div class="bg-white rounded-2xl border border-gray-200/80 p-5 shadow-xs flex flex-col justify-between">
            <div class="flex items-start justify-between">
                <div>
                    <p class="text-xs font-semibold text-gray-500">Total Pesanan Selesai</p>
                    <h2 class="text-2xl sm:text-[26px] font-extrabold text-[#013137] mt-1.5 tracking-tight">
                        {{ number_format($completedOrdersThisMonth, 0, ',', '.') }} Pesanan
                    </h2>
                    <div class="mt-2.5 flex items-center gap-1.5 text-xs text-gray-500">
                        <svg class="w-3.5 h-3.5 text-[#215E68]" fill="currentColor" viewBox="0 0 20 20">
                            <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"></path>
                        </svg>
                        <span>Diproses: <strong class="text-gray-700">{{ $inProgressOrdersThisMonth }}</strong> &bull; Belum bayar: <strong class="text-amber-600">{{ $pendingOrdersMonthCount }}</strong></span>
                    </div>
                </div>

                <div class="w-11 h-11 rounded-xl bg-teal-50 border border-teal-100 flex items-center justify-center text-[#013137] flex-shrink-0">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 8h14M5 8a2 2 0 110-4h14a2 2 0 110 4M5 8v10a2 2 0 002 2h10a2 2 0 002-2V8m-9 4h4"></path>
                    </svg>
                </div>
            </div>

            <div class="mt-4 pt-3 border-t border-gray-100 flex items-center justify-between text-[11px] text-gray-500">
                <span>Masuk Hari Ini: <strong class="text-[#013137]">{{ number_format($ordersTodayCount, 0, ',', '.') }} Pesanan</strong></span>
                <span class="text-emerald-600 font-semibold">Bulan Ini</span>
            </div>
        </div>

        <!-- KPI 3: Total Ikan Terjual -->
        <div class="bg-white rounded-2xl border border-gray-200/80 p-5 shadow-xs flex flex-col justify-between">
            <div class="flex items-start justify-between">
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

            <div class="mt-4 pt-3 border-t border-gray-100 flex items-center justify-between text-[11px] text-gray-500">
                <span>Terjual Hari Ini: <strong class="text-[#013137]">{{ rtrim(rtrim(number_format($fishSoldTodayKg, 2, ',', '.'), '0'), ',') ?: '0' }} kg</strong></span>
                <span class="text-[#215E68] font-semibold">Cold Chain</span>
            </div>
        </div>
    </div>

    <!-- Baris 2: Grafik Tren Penjualan (Toggle 7 Hari vs Bulanan) & Flash Sale Aktif -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-5">

        <!-- Grafik Tren Penjualan (8 Kolom) -->
        <div class="lg:col-span-8 bg-white rounded-2xl border border-gray-200/80 p-5 sm:p-6 shadow-xs flex flex-col justify-between">
            <div>
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 mb-4">
                    <div>
                        <div class="flex items-center gap-2">
                            <svg class="w-5 h-5 text-[#215E68]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"></path>
                            </svg>
                            <h3 id="salesChartTitle" class="text-sm sm:text-base font-extrabold text-[#013137]">
                                Grafik Tren Penjualan 7 Hari Terakhir
                            </h3>
                        </div>
                        <p id="salesChartUnit" class="text-[11px] font-medium text-gray-400 mt-0.5 ml-7">
                            {{ $dailyUnitLabel }}
                        </p>
                    </div>

                    <!-- Switch Toggle 7 Hari vs Bulanan -->
                    <div class="inline-flex items-center p-1 rounded-xl bg-slate-100 border border-gray-200/80 self-start sm:self-auto" role="tablist" aria-label="Pilih Rentang Grafik">
                        <button type="button"
                                id="btnChartDaily"
                                onclick="switchSalesChart('daily')"
                                class="px-3 py-1.5 rounded-lg text-xs font-bold transition cursor-pointer bg-[#013137] text-white shadow-xs">
                            7 Hari Terakhir
                        </button>
                        <button type="button"
                                id="btnChartMonthly"
                                onclick="switchSalesChart('monthly')"
                                class="px-3 py-1.5 rounded-lg text-xs font-bold transition cursor-pointer text-gray-600 hover:text-[#013137]">
                            Bulanan ({{ $currentYear }})
                        </button>
                    </div>
                </div>

                <!-- Strip Ringkasan Periode Grafik -->
                <div id="summaryDaily" class="flex flex-wrap items-center gap-4 px-3.5 py-2.5 mb-2 rounded-xl bg-slate-50/90 border border-gray-100 text-xs">
                    <span class="text-gray-500">Total 7 Hari: <strong class="text-[#013137]">Rp {{ number_format($totalSevenDaysSales, 0, ',', '.') }}</strong></span>
                    <span class="text-gray-300">&bull;</span>
                    <span class="text-gray-500">Transaksi Lunas: <strong class="text-[#215E68]">{{ number_format($totalSevenDaysOrders, 0, ',', '.') }} Pesanan</strong></span>
                </div>

                <div id="summaryMonthly" class="hidden flex-wrap items-center gap-4 px-3.5 py-2.5 mb-2 rounded-xl bg-slate-50/90 border border-gray-100 text-xs">
                    <span class="text-gray-500">Total {{ $currentYear }}: <strong class="text-[#013137]">Rp {{ number_format($salesThisYear, 0, ',', '.') }}</strong></span>
                    <span class="text-gray-300">&bull;</span>
                    <span class="text-gray-500">Transaksi Lunas: <strong class="text-[#215E68]">{{ number_format($totalYearlyOrders, 0, ',', '.') }} Pesanan</strong></span>
                </div>
            </div>

            <!-- KONTEN GRAFIK 1: 7 HARI TERAKHIR (Default Aktif) -->
            <div id="chartDailyContainer" class="overflow-x-auto pb-2">
                <div class="min-w-[440px] h-52 flex items-end justify-between gap-3 sm:gap-4 pt-10 px-3 border-b border-gray-100">
                    @foreach($dailySalesChart as $dayBar)
                        <div class="flex-1 flex flex-col items-center h-full justify-end group relative">
                            <div class="opacity-0 group-hover:opacity-100 transition-opacity pointer-events-none absolute -top-9 bg-[#013137] text-white text-[10px] font-bold px-2.5 py-1 rounded-lg whitespace-nowrap shadow-md z-10 text-center">
                                <div>Rp {{ number_format($dayBar['amount'], 0, ',', '.') }}</div>
                                <div class="text-[9px] font-normal text-teal-200">{{ $dayBar['order_count'] }} pesanan ({{ $dayBar['full_label'] }})</div>
                            </div>

                            <div style="height: {{ $dayBar['height_percent'] }}%;"
                                class="w-full max-w-[36px] rounded-t-lg transition-all duration-300 {{ $dayBar['is_current'] ? 'bg-[#013137] ring-2 ring-[#013137]/20' : ($dayBar['amount'] > 0 ? 'bg-[#215E68] group-hover:bg-[#013137]' : 'bg-gray-100') }}">
                            </div>
                        </div>
                    @endforeach
                </div>

                <div class="min-w-[440px] flex items-center justify-between gap-3 sm:gap-4 pt-2.5 px-3">
                    @foreach($dailySalesChart as $dayBar)
                        <div class="flex-1 text-center">
                            <span class="text-[11px] {{ $dayBar['is_current'] ? 'font-extrabold text-[#013137]' : 'font-medium text-gray-500' }}">
                                {{ $dayBar['label'] }}
                            </span>
                        </div>
                    @endforeach
                </div>
            </div>

            <!-- KONTEN GRAFIK 2: BULANAN (JAN - DES) -->
            <div id="chartMonthlyContainer" class="hidden overflow-x-auto pb-2">
                <div class="min-w-[500px] h-52 flex items-end justify-between gap-2.5 sm:gap-3 pt-10 px-2 border-b border-gray-100">
                    @foreach($monthlySalesChart as $bar)
                        <div class="flex-1 flex flex-col items-center h-full justify-end group relative">
                            <div class="opacity-0 group-hover:opacity-100 transition-opacity pointer-events-none absolute -top-9 bg-[#013137] text-white text-[10px] font-bold px-2.5 py-1 rounded-lg whitespace-nowrap shadow-md z-10 text-center">
                                <div>Rp {{ number_format($bar['amount'], 0, ',', '.') }}</div>
                                <div class="text-[9px] font-normal text-teal-200">{{ $bar['order_count'] }} pesanan ({{ $bar['full_label'] }})</div>
                            </div>

                            <div style="height: {{ $bar['height_percent'] }}%;"
                                class="w-full max-w-[28px] rounded-t-lg transition-all duration-300 {{ $bar['is_current'] ? 'bg-[#013137] ring-2 ring-[#013137]/20' : ($bar['amount'] > 0 ? 'bg-[#215E68] group-hover:bg-[#013137]' : 'bg-gray-100') }}">
                            </div>
                        </div>
                    @endforeach
                </div>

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

    <!-- Baris 3: Grafik Pendapatan per Kategori Produk -->
    <div class="bg-white rounded-2xl border border-gray-200/80 p-5 sm:p-6 shadow-xs">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 mb-5">
            <div>
                <div class="flex items-center gap-2">
                    <svg class="w-5 h-5 text-[#215E68]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 12l3-3 3 3 4-4M8 21l4-4 4 4M3 4h18M4 4h16v12a1 1 0 01-1 1H5a1 1 0 01-1-1V4z"></path>
                    </svg>
                    <h3 class="text-sm sm:text-base font-extrabold text-[#013137]">
                        Grafik Pendapatan per Kategori Produk
                    </h3>
                </div>
                <p class="text-[11px] font-medium text-gray-400 mt-0.5 ml-7">
                    Perbandingan kontribusi omzet produk terbayar dan volume terjual tiap kategori komoditas hasil laut.
                </p>
            </div>

            <!-- Switch Toggle Bulan Ini vs Tahun Ini -->
            <div class="inline-flex items-center p-1 rounded-xl bg-slate-100 border border-gray-200/80 self-start sm:self-auto" role="tablist" aria-label="Pilih Periode Kategori">
                <button type="button"
                        id="btnCatMonth"
                        onclick="switchCategoryChart('month')"
                        class="px-3 py-1.5 rounded-lg text-xs font-bold transition cursor-pointer bg-[#013137] text-white shadow-xs">
                    Bulan Ini
                </button>
                <button type="button"
                        id="btnCatYear"
                        onclick="switchCategoryChart('year')"
                        class="px-3 py-1.5 rounded-lg text-xs font-bold transition cursor-pointer text-gray-600 hover:text-[#013137]">
                    Tahun {{ $currentYear }}
                </button>
            </div>
        </div>

        @foreach(['month' => $categoryRevenueMonth, 'year' => $categoryRevenueYear] as $catMode => $catData)
            <div id="categoryChart_{{ $catMode }}" class="{{ $catMode === 'month' ? 'block' : 'hidden' }}">
                @if(count($catData['items']) > 0)
                    <div class="space-y-3.5">
                        @foreach($catData['items'] as $cat)
                            <div class="p-3.5 rounded-xl bg-slate-50/80 border border-gray-100 hover:border-gray-200 transition">
                                <div class="flex flex-wrap items-center justify-between gap-2 mb-2">
                                    <div class="flex items-center gap-2.5">
                                        <span class="w-3 h-3 rounded-full flex-shrink-0" style="background-color: {{ $cat['color'] }};"></span>
                                        <span class="text-xs sm:text-sm font-extrabold text-[#013137]">{{ $cat['name'] }}</span>
                                        <span class="px-2 py-0.5 rounded-md bg-white border border-gray-200 text-[10px] font-bold text-gray-600">
                                            {{ number_format($cat['share_percent'], 1, ',', '.') }}%
                                        </span>
                                    </div>

                                    <div class="flex items-center gap-3 text-xs">
                                        <span class="font-medium text-gray-500">
                                            {{ rtrim(rtrim(number_format($cat['kg'], 2, ',', '.'), '0'), ',') ?: '0' }} kg
                                        </span>
                                        <span class="text-gray-300">|</span>
                                        <span class="font-extrabold text-[#013137]">
                                            Rp {{ number_format($cat['revenue'], 0, ',', '.') }}
                                        </span>
                                    </div>
                                </div>

                                <!-- Horizontal Bar -->
                                <div class="w-full h-2.5 rounded-full bg-gray-200/70 overflow-hidden">
                                    <div class="h-full rounded-full transition-all duration-500"
                                         style="width: {{ $cat['bar_width'] }}%; background-color: {{ $cat['color'] }};"></div>
                                </div>
                            </div>
                        @endforeach
                    </div>

                    <div class="mt-4 pt-3 border-t border-gray-100 flex flex-wrap items-center justify-between gap-2 text-xs text-gray-500">
                        <span>Total Volume Terjual: <strong class="text-gray-800">{{ rtrim(rtrim(number_format($catData['total_kg'], 2, ',', '.'), '0'), ',') ?: '0' }} kg</strong></span>
                        <span>Total Omzet Produk (di luar ongkir): <strong class="text-[#013137]">Rp {{ number_format($catData['total_revenue'], 0, ',', '.') }}</strong></span>
                    </div>
                @else
                    <div class="py-10 text-center rounded-xl bg-slate-50/70 border border-dashed border-gray-200">
                        <p class="text-xs font-medium text-gray-400">
                            Belum ada transaksi lunas per kategori produk pada periode ini.
                        </p>
                    </div>
                @endif
            </div>
        @endforeach
    </div>

    <!-- Baris 4: Top 5 Produk Paling Laris & Top 5 Stok Gudang Krisis -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-5">

        <!-- Top 5 Produk Paling Laris (Bulan Ini) -->
        <div class="bg-white rounded-2xl border border-gray-200/80 p-5 sm:p-6 shadow-xs">
            <div class="flex items-center justify-between gap-2 mb-4">
                <div class="flex items-center gap-2">
                    <svg class="w-4 h-4 text-amber-500" fill="currentColor" viewBox="0 0 20 20">
                        <path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z"></path>
                    </svg>
                    <h3 class="text-sm sm:text-base font-extrabold text-[#013137]">Top 5 Produk Paling Laris</h3>
                </div>
                <span class="text-[11px] font-semibold text-gray-400">Bulan Ini</span>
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
                        <p class="text-xs font-medium text-gray-400">Belum ada data penjualan produk lunas bulan ini.</p>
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

    <!-- Baris 5: Tabel Pesanan Baru Masuk (Khusus Menunggu Pembayaran) -->
    <div class="bg-white rounded-2xl border border-gray-200/80 shadow-xs overflow-hidden">
        <div class="px-5 sm:px-6 py-4 border-b border-gray-100 flex flex-wrap items-center justify-between gap-3">
            <div class="flex items-center gap-2.5">
                <svg class="w-4 h-4 text-[#013137]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                </svg>
                <h3 class="text-sm sm:text-base font-extrabold text-[#013137]">Pesanan Masuk Terbaru</h3>
                <span class="px-2 py-0.5 rounded-md bg-amber-50 border border-amber-200 text-[10px] font-bold text-amber-700">
                    Menunggu Pembayaran
                </span>
            </div>

            <a href="{{ route('admin.packing.index') }}" class="text-xs font-bold text-[#215E68] hover:text-[#013137] transition">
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
                                <span class="inline-flex items-center px-2.5 py-1 rounded-lg border text-[11px] font-bold bg-amber-50 text-amber-700 border-amber-200">
                                    {{ $order->status_pesanan ?? 'Menunggu Pembayaran' }}
                                </span>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="py-10 px-5 text-center text-xs font-medium text-gray-400">
                                Tidak ada pesanan baru yang sedang menunggu pembayaran saat ini.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

</div>

<!-- MODAL PENGATURAN EKSPOR LAPORAN -->
<div id="exportReportModal" class="fixed inset-0 z-50 hidden items-center justify-center p-4 bg-[#013137]/50 backdrop-blur-[1px]">
    <div class="bg-white rounded-2xl border border-gray-200 shadow-xl w-full max-w-lg overflow-hidden">
        <div class="px-6 py-4 border-b border-gray-100 flex items-center justify-between">
            <div>
                <h3 class="text-base font-extrabold text-[#013137]">Pengaturan Ekspor Laporan</h3>
                <p class="text-xs text-gray-500 mt-0.5">Sesuaikan periode, format dokumen, dan bagian laporan yang diunduh.</p>
            </div>
            <button type="button" onclick="closeExportModal()" class="w-8 h-8 rounded-lg text-gray-400 hover:bg-gray-100 hover:text-gray-700 flex items-center justify-center transition cursor-pointer">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                </svg>
            </button>
        </div>

        <form id="exportReportForm" action="{{ route('admin.dashboard.export') }}" method="GET" target="_self" class="p-6 space-y-5">
            <!-- 1. Rentang Waktu -->
            <div>
                <label class="block text-xs font-extrabold text-[#013137] uppercase tracking-wider mb-2">
                    1. Rentang Waktu Laporan
                </label>
                <div class="grid grid-cols-2 sm:grid-cols-3 gap-2">
                    <label class="cursor-pointer">
                        <input type="radio" name="period" value="today" class="peer sr-only" onchange="toggleCustomDateRange(this.value)">
                        <div class="px-3 py-2 rounded-xl border border-gray-200 text-xs font-semibold text-gray-600 text-center peer-checked:border-[#013137] peer-checked:bg-[#013137] peer-checked:text-white transition">
                            Hari Ini
                        </div>
                    </label>
                    <label class="cursor-pointer">
                        <input type="radio" name="period" value="7_days" class="peer sr-only" onchange="toggleCustomDateRange(this.value)">
                        <div class="px-3 py-2 rounded-xl border border-gray-200 text-xs font-semibold text-gray-600 text-center peer-checked:border-[#013137] peer-checked:bg-[#013137] peer-checked:text-white transition">
                            7 Hari Terakhir
                        </div>
                    </label>
                    <label class="cursor-pointer">
                        <input type="radio" name="period" value="this_month" checked class="peer sr-only" onchange="toggleCustomDateRange(this.value)">
                        <div class="px-3 py-2 rounded-xl border border-gray-200 text-xs font-semibold text-gray-600 text-center peer-checked:border-[#013137] peer-checked:bg-[#013137] peer-checked:text-white transition">
                            Bulan Ini
                        </div>
                    </label>
                    <label class="cursor-pointer">
                        <input type="radio" name="period" value="this_year" class="peer sr-only" onchange="toggleCustomDateRange(this.value)">
                        <div class="px-3 py-2 rounded-xl border border-gray-200 text-xs font-semibold text-gray-600 text-center peer-checked:border-[#013137] peer-checked:bg-[#013137] peer-checked:text-white transition">
                            Tahun Ini ({{ $currentYear }})
                        </div>
                    </label>
                    <label class="cursor-pointer col-span-2">
                        <input type="radio" name="period" value="custom" class="peer sr-only" onchange="toggleCustomDateRange(this.value)">
                        <div class="px-3 py-2 rounded-xl border border-gray-200 text-xs font-semibold text-gray-600 text-center peer-checked:border-[#013137] peer-checked:bg-[#013137] peer-checked:text-white transition">
                            Rentang Tanggal Kustom
                        </div>
                    </label>
                </div>

                <div id="customDateRangeBox" class="hidden grid-cols-2 gap-3 mt-3 p-3 rounded-xl bg-slate-50 border border-gray-200/80">
                    <div>
                        <label class="block text-[11px] font-semibold text-gray-500 mb-1">Dari Tanggal</label>
                        <input type="date" name="start_date" value="{{ \Carbon\Carbon::now()->startOfMonth()->toDateString() }}"
                               class="w-full rounded-lg border-gray-200 text-xs font-semibold text-gray-700 focus:border-[#013137] focus:ring-[#013137]">
                    </div>
                    <div>
                        <label class="block text-[11px] font-semibold text-gray-500 mb-1">Sampai Tanggal</label>
                        <input type="date" name="end_date" value="{{ \Carbon\Carbon::now()->toDateString() }}"
                               class="w-full rounded-lg border-gray-200 text-xs font-semibold text-gray-700 focus:border-[#013137] focus:ring-[#013137]">
                    </div>
                </div>
            </div>

            <!-- 2. Format Dokumen -->
            <div>
                <label class="block text-xs font-extrabold text-[#013137] uppercase tracking-wider mb-2">
                    2. Format Dokumen
                </label>
                <div class="grid grid-cols-2 gap-3">
                    <label class="cursor-pointer">
                        <input type="radio" name="format" value="pdf" checked class="peer sr-only" onchange="updateExportTarget(this.value)">
                        <div class="p-3 rounded-xl border border-gray-200 peer-checked:border-[#013137] peer-checked:bg-teal-50/50 transition">
                            <div class="flex items-center gap-2">
                                <span class="w-7 h-7 rounded-lg bg-red-50 text-red-600 font-extrabold text-[10px] flex items-center justify-center border border-red-100">PDF</span>
                                <div>
                                    <p class="text-xs font-extrabold text-[#013137]">Dokumen PDF</p>
                                    <p class="text-[10px] text-gray-500">Siap cetak A4 &amp; arsip resmi</p>
                                </div>
                            </div>
                        </div>
                    </label>
                    <label class="cursor-pointer">
                        <input type="radio" name="format" value="excel" class="peer sr-only" onchange="updateExportTarget(this.value)">
                        <div class="p-3 rounded-xl border border-gray-200 peer-checked:border-[#013137] peer-checked:bg-teal-50/50 transition">
                            <div class="flex items-center gap-2">
                                <span class="w-7 h-7 rounded-lg bg-emerald-50 text-emerald-700 font-extrabold text-[10px] flex items-center justify-center border border-emerald-100">XLSX</span>
                                <div>
                                    <p class="text-xs font-extrabold text-[#013137]">Spreadsheet Excel</p>
                                    <p class="text-[10px] text-gray-500">Tabel siap olah &amp; filter data</p>
                                </div>
                            </div>
                        </div>
                    </label>
                </div>
            </div>

            <!-- 3. Bagian Laporan yang Disertakan -->
            <div>
                <label class="block text-xs font-extrabold text-[#013137] uppercase tracking-wider mb-2">
                    3. Bagian yang Disertakan
                </label>
                <div class="space-y-2">
                    <label class="flex items-center gap-2.5 p-2.5 rounded-xl border border-gray-100 bg-slate-50/70 hover:bg-slate-50 cursor-pointer">
                        <input type="checkbox" name="include_summary" value="1" checked class="rounded border-gray-300 text-[#013137] focus:ring-[#013137]">
                        <span class="text-xs font-semibold text-gray-700">Ikhtisar Kinerja &amp; Rekap Tren Penjualan</span>
                    </label>
                    <label class="flex items-center gap-2.5 p-2.5 rounded-xl border border-gray-100 bg-slate-50/70 hover:bg-slate-50 cursor-pointer">
                        <input type="checkbox" name="include_products" value="1" checked class="rounded border-gray-300 text-[#013137] focus:ring-[#013137]">
                        <span class="text-xs font-semibold text-gray-700">Evaluasi Produk Terlaris &amp; Stok Gudang Krisis</span>
                    </label>
                    <label class="flex items-center gap-2.5 p-2.5 rounded-xl border border-gray-100 bg-slate-50/70 hover:bg-slate-50 cursor-pointer">
                        <input type="checkbox" name="include_orders" value="1" checked class="rounded border-gray-300 text-[#013137] focus:ring-[#013137]">
                        <span class="text-xs font-semibold text-gray-700">Daftar Rincian Transaksi Pesanan &amp; Grand Total</span>
                    </label>
                </div>
            </div>

            <!-- Tombol Aksi Modal -->
            <div class="pt-2 flex items-center justify-end gap-2.5 border-t border-gray-100">
                <button type="button" onclick="closeExportModal()"
                        class="px-4 py-2.5 rounded-xl border border-gray-200 text-xs font-bold text-gray-600 hover:bg-gray-50 transition cursor-pointer">
                    Batal
                </button>
                <button type="submit" onclick="setTimeout(closeExportModal, 250)"
                        class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl bg-[#013137] hover:bg-[#215E68] text-white text-xs font-bold shadow-xs transition cursor-pointer">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"></path>
                    </svg>
                    <span>Unduh Laporan</span>
                </button>
            </div>
        </form>
    </div>
</div>

<script>
    function toggleAdminNotifDropdown(event) {
        if (event) {
            event.stopPropagation();
        }
        const dropdown = document.getElementById('adminNotifDropdown');
        if (dropdown) {
            dropdown.classList.toggle('hidden');
        }
    }

    document.addEventListener('click', function (event) {
        const wrapper = document.getElementById('adminNotifWrapper');
        const dropdown = document.getElementById('adminNotifDropdown');
        if (wrapper && dropdown && !wrapper.contains(event.target)) {
            dropdown.classList.add('hidden');
        }
    });

    function switchSalesChart(mode) {
        const titleEl = document.getElementById('salesChartTitle');
        const unitEl = document.getElementById('salesChartUnit');
        const btnDaily = document.getElementById('btnChartDaily');
        const btnMonthly = document.getElementById('btnChartMonthly');
        const chartDaily = document.getElementById('chartDailyContainer');
        const chartMonthly = document.getElementById('chartMonthlyContainer');
        const summaryDaily = document.getElementById('summaryDaily');
        const summaryMonthly = document.getElementById('summaryMonthly');

        const activeClasses = ['bg-[#013137]', 'text-white', 'shadow-xs'];
        const inactiveClasses = ['text-gray-600', 'hover:text-[#013137]'];

        if (mode === 'daily') {
            titleEl.textContent = 'Grafik Tren Penjualan 7 Hari Terakhir';
            unitEl.textContent = @json($dailyUnitLabel);
            chartDaily.classList.remove('hidden');
            chartMonthly.classList.add('hidden');
            summaryDaily.classList.remove('hidden');
            summaryDaily.classList.add('flex');
            summaryMonthly.classList.add('hidden');
            summaryMonthly.classList.remove('flex');
            btnDaily.classList.add(...activeClasses);
            btnDaily.classList.remove(...inactiveClasses);
            btnMonthly.classList.remove(...activeClasses);
            btnMonthly.classList.add(...inactiveClasses);
        } else {
            titleEl.textContent = 'Grafik Tren Penjualan per Bulan ({{ $currentYear }})';
            unitEl.textContent = 'Satuan: Juta Rupiah';
            chartMonthly.classList.remove('hidden');
            chartDaily.classList.add('hidden');
            summaryMonthly.classList.remove('hidden');
            summaryMonthly.classList.add('flex');
            summaryDaily.classList.add('hidden');
            summaryDaily.classList.remove('flex');
            btnMonthly.classList.add(...activeClasses);
            btnMonthly.classList.remove(...inactiveClasses);
            btnDaily.classList.remove(...activeClasses);
            btnDaily.classList.add(...inactiveClasses);
        }
    }

    function switchCategoryChart(mode) {
        const btnMonth = document.getElementById('btnCatMonth');
        const btnYear = document.getElementById('btnCatYear');
        const boxMonth = document.getElementById('categoryChart_month');
        const boxYear = document.getElementById('categoryChart_year');

        const activeClasses = ['bg-[#013137]', 'text-white', 'shadow-xs'];
        const inactiveClasses = ['text-gray-600', 'hover:text-[#013137]'];

        if (mode === 'month') {
            boxMonth.classList.remove('hidden');
            boxYear.classList.add('hidden');
            btnMonth.classList.add(...activeClasses);
            btnMonth.classList.remove(...inactiveClasses);
            btnYear.classList.remove(...activeClasses);
            btnYear.classList.add(...inactiveClasses);
        } else {
            boxYear.classList.remove('hidden');
            boxMonth.classList.add('hidden');
            btnYear.classList.add(...activeClasses);
            btnYear.classList.remove(...inactiveClasses);
            btnMonth.classList.remove(...activeClasses);
            btnMonth.classList.add(...inactiveClasses);
        }
    }

    function openExportModal() {
        const modal = document.getElementById('exportReportModal');
        modal.classList.remove('hidden');
        modal.classList.add('flex');
    }

    function closeExportModal() {
        const modal = document.getElementById('exportReportModal');
        modal.classList.add('hidden');
        modal.classList.remove('flex');
    }

    function toggleCustomDateRange(periodValue) {
        const box = document.getElementById('customDateRangeBox');
        if (periodValue === 'custom') {
            box.classList.remove('hidden');
            box.classList.add('grid');
        } else {
            box.classList.add('hidden');
            box.classList.remove('grid');
        }
    }

    function updateExportTarget(formatValue) {
        document.getElementById('exportReportForm').target = '_self';
    }
</script>
@endsection