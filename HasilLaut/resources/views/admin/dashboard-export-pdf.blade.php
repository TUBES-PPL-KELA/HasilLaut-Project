<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Laporan Hub Pangandaran - HasilLaut</title>
    <style>
        @page {
            margin: 18mm 15mm 18mm 15mm;
        }
        body {
            font-family: DejaVu Sans, sans-serif;
            font-size: 10px;
            color: #1f2937;
            line-height: 1.45;
        }
        .header-table {
            width: 100%;
            border-bottom: 2px solid #013137;
            padding-bottom: 10px;
            margin-bottom: 14px;
        }
        .brand-title {
            font-size: 17px;
            font-weight: bold;
            color: #013137;
            margin: 0;
        }
        .brand-sub {
            font-size: 10px;
            color: #4b5563;
            margin: 2px 0 0 0;
        }
        .meta-box {
            text-align: right;
            font-size: 9px;
            color: #374151;
        }
        .section-title {
            font-size: 11px;
            font-weight: bold;
            color: #013137;
            background-color: #f0fdfa;
            border-left: 4px solid #013137;
            padding: 6px 10px;
            margin: 16px 0 8px 0;
            text-transform: uppercase;
        }
        .kpi-table {
            width: 100%;
            border-collapse: separate;
            border-spacing: 6px 0;
            margin: 0 -6px 12px -6px;
        }
        .kpi-card {
            width: 25%;
            border: 1px solid #d1d5db;
            background-color: #f9fafb;
            padding: 8px 10px;
            vertical-align: top;
        }
        .kpi-label {
            font-size: 8.5px;
            color: #6b7280;
            text-transform: uppercase;
            margin-bottom: 3px;
        }
        .kpi-value {
            font-size: 12px;
            font-weight: bold;
            color: #013137;
        }
        .kpi-note {
            font-size: 8px;
            color: #4b5563;
            margin-top: 3px;
        }
        table.data-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 12px;
        }
        table.data-table th {
            background-color: #013137;
            color: #ffffff;
            font-weight: bold;
            font-size: 9px;
            text-align: left;
            padding: 6px 8px;
            border: 1px solid #013137;
        }
        table.data-table td {
            padding: 5px 8px;
            border: 1px solid #e5e7eb;
            font-size: 9px;
            vertical-align: top;
        }
        table.data-table tr:nth-child(even) td {
            background-color: #f9fafb;
        }
        .text-right {
            text-align: right;
        }
        .text-center {
            text-align: center;
        }
        .badge-paid {
            background-color: #d1fae5;
            color: #065f46;
            padding: 2px 5px;
            font-weight: bold;
            font-size: 8px;
        }
        .total-row td {
            background-color: #ecfdf5 !important;
            font-weight: bold;
            color: #013137;
            border-top: 2px solid #013137;
        }
        .footer-note {
            margin-top: 18px;
            padding-top: 8px;
            border-top: 1px solid #d1d5db;
            font-size: 8.5px;
            color: #6b7280;
            text-align: right;
        }
    </style>
</head>
<body>

    <!-- KOP LAPORAN -->
    <table class="header-table">
        <tr>
            <td style="width: 60%; vertical-align: top;">
                <p class="brand-title">{{ $hubName }}</p>
                <p class="brand-sub">Laporan Analitik Penjualan, Inventaris Gudang &amp; Operasional Pesanan</p>
            </td>
            <td class="meta-box" style="width: 40%; vertical-align: top;">
                <strong>Periode:</strong> {{ $periodLabel }}<br>
                <strong>Dicetak Oleh:</strong> {{ $adminName }}<br>
                <strong>Waktu Cetak:</strong> {{ $printedAt }}
            </td>
        </tr>
    </table>

    <!-- BAGIAN 1: IKHTISAR KINERJA & REKAP TREN -->
    @if($includeSummary)
        <div class="section-title">1. Ikhtisar Kinerja &amp; Rekap Penjualan</div>

        <table class="kpi-table">
            <tr>
                <td class="kpi-card">
                    <div class="kpi-label">Omzet Terbayar (Paid)</div>
                    <div class="kpi-value">Rp {{ number_format($confirmedRevenue, 0, ',', '.') }}</div>
                    <div class="kpi-note">{{ $confirmedCount }} pesanan lunas</div>
                </td>
                <td class="kpi-card">
                    <div class="kpi-label">Rata-Rata Transaksi</div>
                    <div class="kpi-value">Rp {{ number_format($averageOrderValue ?? 0, 0, ',', '.') }}</div>
                    <div class="kpi-note">Per pesanan lunas</div>
                </td>
                <td class="kpi-card">
                    <div class="kpi-label">Volume Ikan Terjual</div>
                    <div class="kpi-value">{{ rtrim(rtrim(number_format($totalFishSoldKg, 2, ',', '.'), '0'), ',') ?: '0' }} kg</div>
                    <div class="kpi-note">Dari transaksi lunas</div>
                </td>
                <td class="kpi-card">
                    <div class="kpi-label">Status Operasional</div>
                    <div class="kpi-value">{{ $completedCount }} Selesai</div>
                    <div class="kpi-note">Sedang diproses/dikirim: {{ $inProgressCount }}</div>
                </td>
            </tr>
        </table>

        <table class="data-table">
            <thead>
                <tr>
                    <th style="width: 30%;">Tanggal</th>
                    <th class="text-center" style="width: 20%;">Pesanan Lunas</th>
                    <th class="text-right" style="width: 22%;">Volume Terjual (kg)</th>
                    <th class="text-right" style="width: 28%;">Total Omzet (Rp)</th>
                </tr>
            </thead>
            <tbody>
                @forelse($dailyTrendRows as $trend)
                    <tr>
                        <td>{{ $trend['date_formatted'] }}</td>
                        <td class="text-center">{{ $trend['order_count'] }}</td>
                        <td class="text-right">{{ rtrim(rtrim(number_format($trend['fish_kg'], 2, ',', '.'), '0'), ',') ?: '0' }} kg</td>
                        <td class="text-right">Rp {{ number_format($trend['revenue'], 0, ',', '.') }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="4" class="text-center">Belum ada transaksi lunas pada periode ini.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    @endif

    <!-- BAGIAN 2: PRODUK TERLARIS & STOK KRITIS -->
    @if($includeProducts)
        <div class="section-title">2. Evaluasi Produk Terlaris &amp; Stok Gudang Krisis</div>

        <table style="width: 100%; border-collapse: collapse;">
            <tr>
                <td style="width: 52%; vertical-align: top; padding-right: 8px;">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th style="width: 12%;">No</th>
                                <th>Top 5 Produk Terlaris</th>
                                <th class="text-right" style="width: 24%;">Terjual</th>
                                <th class="text-right" style="width: 30%;">Omzet</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($topProducts as $idx => $item)
                                <tr>
                                    <td class="text-center">{{ $idx + 1 }}</td>
                                    <td>{{ $item->product->name ?? 'Produk Dihapus' }}</td>
                                    <td class="text-right">{{ rtrim(rtrim(number_format($item->total_sold, 2, ',', '.'), '0'), ',') }} kg</td>
                                    <td class="text-right">Rp {{ number_format($item->total_revenue, 0, ',', '.') }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4" class="text-center">Belum ada penjualan produk lunas.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </td>

                <td style="width: 48%; vertical-align: top; padding-left: 8px;">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th style="width: 12%;">No</th>
                                <th>Stok Gudang Krisis (&le; 15 kg)</th>
                                <th class="text-right" style="width: 32%;">Sisa Stok</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($criticalStocks as $idx => $crit)
                                <tr>
                                    <td class="text-center">{{ $idx + 1 }}</td>
                                    <td>{{ $crit->name }}</td>
                                    <td class="text-right" style="color: #b91c1c; font-weight: bold;">
                                        {{ rtrim(rtrim(number_format($crit->total_stock, 2, ',', '.'), '0'), ',') ?: '0' }} kg
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="3" class="text-center">Semua stok gudang aman (&gt; 15 kg).</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </td>
            </tr>
        </table>
    @endif

    <!-- BAGIAN 3: RINCIAN TRANSAKSI PESANAN LUNAS -->
    @if($includeOrders)
        <div class="section-title">3. Daftar Rincian Transaksi Pesanan Lunas</div>

        <table class="data-table">
            <thead>
                <tr>
                    <th style="width: 15%;">ID Order</th>
                    <th style="width: 13%;">Tanggal</th>
                    <th style="width: 16%;">Pembeli</th>
                    <th>Produk Dipesan</th>
                    <th style="width: 10%;">Metode</th>
                    <th class="text-center" style="width: 10%;">Bayar</th>
                    <th class="text-right" style="width: 15%;">Total Bayar</th>
                </tr>
            </thead>
            <tbody>
                @forelse($periodOrders as $order)
                    @php
                        $itemsSummary = $order->orderItems->map(function ($oi) {
                            $qtyText = rtrim(rtrim(number_format($oi->quantity, 2, ',', '.'), '0'), ',');
                            return ($oi->product->name ?? 'Produk') . ' (' . $qtyText . 'kg)';
                        })->implode(', ');
                    @endphp
                    <tr>
                        <td><strong>#{{ $order->order_number ?? $order->id_orders }}</strong></td>
                        <td>{{ \Carbon\Carbon::parse($order->created_at)->format('d/m/Y H:i') }}</td>
                        <td>{{ $order->user->name ?? 'Pelanggan' }}</td>
                        <td>{{ $itemsSummary ?: '-' }}</td>
                        <td>{{ $order->payment->payment_method ?? '-' }}</td>
                        <td class="text-center">
                            <span class="badge-paid">PAID</span>
                        </td>
                        <td class="text-right">Rp {{ number_format($order->total_amount, 0, ',', '.') }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="text-center">Tidak ada transaksi lunas pada periode ini.</td>
                    </tr>
                @endforelse

                <tr class="total-row">
                    <td colspan="6" class="text-right">GRAND TOTAL OMZET TERBAYAR (PAID)</td>
                    <td class="text-right">Rp {{ number_format($confirmedRevenue, 0, ',', '.') }}</td>
                </tr>
            </tbody>
        </table>
    @endif

    <div class="footer-note">
        Dokumen ini dihasilkan secara otomatis oleh Sistem Manajemen Hub HasilLaut &bull; {{ $printedAt }}
    </div>

</body>
</html>