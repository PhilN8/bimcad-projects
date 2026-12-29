<?php

namespace App\Exports;

use App\Models\Invoice;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;

class TimesheetExport implements FromCollection, WithHeadings, WithMapping
{
    public function __construct(protected Invoice $invoice) {}

    public function collection(): Collection
    {
        return collect($this->invoice->lines);
    }

    public function headings(): array
    {
        return [
            'Date',
            'Employee',
            'Task',
            'Description',
            'Hours',
            'Rate',
            'Total',
        ];
    }

    public function map($line): array
    {
        return [
            $line['date'] ?? '',
            $line['employee'] ?? '',
            $line['task'] ?? '',
            $line['description'] ?? '',
            $line['hours'] ?? 'N/A',
            isset($line['rate']) && $line['rate'] !== null ? '$'.number_format((float) $line['rate'], 2) : 'N/A',
            '$'.number_format((float) $line['amount'], 2),
        ];
    }
}
