<?php

namespace App\Exports;

use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class HubProductsSheet implements FromCollection, WithTitle, ShouldAutoSize, WithStyles
{
    public function __construct(private array $data)
    {
    }

    public function title(): string
    {
        return 'Produk & Stok';
    }

    public function collection(): Collection
    {
        $rows = [
            ['TOP 5 PRODUK PALING LARIS (TRANSAKSI LUNAS)'],
            ['Peringkat', 'Nama Produk', 'Volume Terjual (kg)', 'Pendapatan Produk (Rp)'],
        ];

        foreach ($this->data['topProducts']->values() as $idx => $item) {
            $rows[] = [
                $idx + 1,
                $item->product->name ?? 'Produk Dihapus',
                (float) $item->total_sold,
                (float) $item->total_revenue,
            ];
        }

        if ($this->data['topProducts']->isEmpty()) {
            $rows[] = ['-', 'Belum ada data penjualan lunas pada periode ini', 0, 0];
        }

        $rows[] = [''];
        $rows[] = ['DAFTAR STOK GUDANG KRISIS (SISA <= 15 KG)'];
        $rows[] = ['No', 'Nama Produk', 'Sisa Stok Gudang (kg)', 'Status'];

        foreach ($this->data['criticalStocks']->values() as $idx => $crit) {
            $rows[] = [
                $idx + 1,
                $crit->name,
                (float) $crit->total_stock,
                (float) $crit->total_stock <= 0 ? 'Habis' : 'Menipis',
            ];
        }

        if ($this->data['criticalStocks']->isEmpty()) {
            $rows[] = ['-', 'Semua stok gudang dalam kondisi aman (> 15 kg)', '-', 'Aman'];
        }

        return collect($rows);
    }

    public function styles(Worksheet $sheet): array
    {
        $secondHeaderRow = $this->data['topProducts']->isEmpty() ? 6 : (5 + $this->data['topProducts']->count());

        return [
            1                    => ['font' => ['bold' => true, 'size' => 12]],
            2                    => ['font' => ['bold' => true]],
            $secondHeaderRow     => ['font' => ['bold' => true, 'size' => 12]],
            $secondHeaderRow + 1 => ['font' => ['bold' => true]],
        ];
    }
}