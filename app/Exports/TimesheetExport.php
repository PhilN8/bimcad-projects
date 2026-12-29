<?php

namespace App\Exports;

use App\Enums\BillingType;
use App\Models\Invoice;
use App\Models\TimesheetEntry;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;

class TimesheetExport implements FromCollection, WithHeadings, WithMapping
{
    public function __construct(protected Invoice $invoice) {}

    public function collection(): Collection
    {
        if ($this->invoice->project->billing_type === BillingType::Fixed) {
            return $this->invoice->project
                ->timesheetEntries()
                ->with(['task', 'user'])
                ->orderBy('date_worked')
                ->orderBy('id')
                ->get();
        }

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

    public function map(mixed $line): array
    {
        if ($line instanceof TimesheetEntry) {
            return [
                $line->date_worked->format('Y-m-d'),
                $line->user?->name ?? '',
                $line->task?->title ?? '',
                $line->description,
                (float) $line->hours,
                '$'.number_format((float) $line->snapshot_internal_rate, 2),
                '$'.number_format((float) $line->hours * (float) $line->snapshot_internal_rate, 2),
            ];
        }

        return [
            $line['date'] ?? '',
            $line['employee'] ?? '',
            $line['task'] ?? '',
            $line['description'] ?? '',
            $line['hours'] ?? 'N/A',
            isset($line['rate']) && $line['rate'] !== null ? Invoice::formatAmount($line['rate']) : 'N/A',
            Invoice::formatAmount($line['amount']),
        ];
    }
}
