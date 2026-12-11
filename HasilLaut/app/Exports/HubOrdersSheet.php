<?php

namespace App\Exports;

use Carbon\Carbon;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class HubOrdersSheet implements FromCollection, WithTitle, ShouldAutoSize, WithStyles
{
    public function __construct(private array $data)
    {
    }

    public function title(): string
    {
        return 'Rincian Pesanan';
    }

    public function collection(): Collection
    {
        $rows = [
            ['DAFTAR RINCIAN TRANSAKSI PESANAN — ' . strtoupper($this->data['periodLabel'])],
            ['No', 'ID Order', 'Tanggal Transaksi', 'Nama Pembeli', 'Produk Dipesan', 'Metode Bayar', 'Status Bayar', 'Status Pesanan', 'Total Bayar (Rp)'],
        ];

        $grandTotalPaid = 0;

        foreach ($this->data['periodOrders']->values() as $idx => $order) {
            $itemsSummary = $order->orderItems->map(function ($oi) {
                $qtyText = rtrim(rtrim(number_format($oi->quantity, 2, ',', '.'), '0'), ',');
                return ($oi->product->name ?? 'Produk') . ' (' . $qtyText . 'kg)';
            })->implode(', ');

            $payStatus = $order->payment->status ?? 'pending';
            if ($payStatus === 'paid') {
                $grandTotalPaid += (float) $order->total_amount;
            }

            $rows[] = [
                $idx + 1,
                $order->order_number ?? '#' . $order->id_orders,
                Carbon::parse($order->created_at)->format('d/m/Y H:i'),
                $order->user->name ?? 'Pelanggan',
                $itemsSummary ?: '-',
                $order->payment->payment_method ?? '-',
                strtoupper($payStatus),
                $order->status_pesanan ?? '-',
                (float) $order->total_amount,
            ];
        }

        if ($this->data['periodOrders']->isEmpty()) {
            $rows[] = ['-', 'Tidak ada pesanan pada periode ini', '-', '-', '-', '-', '-', '-', 0];
        }

        $rows[] = [''];
        $rows[] = ['', '', '', '', '', '', '', 'GRAND TOTAL OMZET TERBAYAR (PAID)', (float) $grandTotalPaid];

        return collect($rows);
    }

    public function styles(Worksheet $sheet): array
    {
        $lastRow = $sheet->getHighestRow();

        return [
            1        => ['font' => ['bold' => true, 'size' => 12]],
            2        => ['font' => ['bold' => true]],
            $lastRow => ['font' => ['bold' => true]],
        ];
    }
}