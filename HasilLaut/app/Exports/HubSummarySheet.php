<?php

namespace App\Exports;

use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class HubSummarySheet implements FromCollection, WithTitle, ShouldAutoSize, WithStyles
{
    public function __construct(private array $data)
    {
    }

    public function title(): string
    {
        return 'Ikhtisar & Tren';
    }

    public function collection(): Collection
    {
        $rows = [
            ['LAPORAN ANALITIK & OPERASIONAL HUB — HASILLAUT'],
            ['Unit Operasional', $this->data['hubName']],
            ['Periode Laporan', $this->data['periodLabel']],
            ['Dicetak Oleh', $this->data['adminName'] . ' (' . $this->data['printedAt'] . ')'],
            [''],
            ['RINGKASAN KINERJA UTAMA', 'NILAI'],
            ['Omzet Terbayar (Paid)', (float) $this->data['confirmedRevenue']],
            ['Rata-Rata Nilai Transaksi (Rp)', (float) ($this->data['averageOrderValue'] ?? 0)],
            ['Total Pesanan Lunas', (int) $this->data['confirmedCount']],
            ['Pesanan Selesai', (int) $this->data['completedCount']],
            ['Pesanan Sedang Diproses / Dikirim', (int) $this->data['inProgressCount']],
            ['Total Volume Ikan Terjual (kg)', (float) $this->data['totalFishSoldKg']],
            ['Total Stok Rusak / Defect (kg)', (float) $this->data['defectWeightKg']],
            [''],
            ['REKAP PENJUALAN HARIAN (LUNAS)'],
            ['Tanggal', 'Jumlah Pesanan', 'Volume Terjual (kg)', 'Total Omzet (Rp)'],
        ];

        foreach ($this->data['dailyTrendRows'] as $trend) {
            $rows[] = [
                $trend['date_formatted'],
                (int) $trend['order_count'],
                (float) $trend['fish_kg'],
                (float) $trend['revenue'],
            ];
        }

        if ($this->data['dailyTrendRows']->isEmpty()) {
            $rows[] = ['Belum ada transaksi lunas pada periode ini', 0, 0, 0];
        }

        return collect($rows);
    }

    public function styles(Worksheet $sheet): array
    {
        return [
            1  => ['font' => ['bold' => true, 'size' => 13]],
            6  => ['font' => ['bold' => true]],
            15 => ['font' => ['bold' => true]],
            16 => ['font' => ['bold' => true]],
        ];
    }
}