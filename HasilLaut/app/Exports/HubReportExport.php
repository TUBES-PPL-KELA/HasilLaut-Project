<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\WithMultipleSheets;

class HubReportExport implements WithMultipleSheets
{
    public function __construct(private array $data)
    {
    }

    public function sheets(): array
    {
        $sheets = [];

        if ($this->data['includeSummary']) {
            $sheets[] = new HubSummarySheet($this->data);
        }

        if ($this->data['includeProducts']) {
            $sheets[] = new HubProductsSheet($this->data);
        }

        if ($this->data['includeOrders']) {
            $sheets[] = new HubOrdersSheet($this->data);
        }

        return $sheets;
    }
}