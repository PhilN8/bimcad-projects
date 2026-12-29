<?php

namespace App\Models;

use App\Enums\BillingType;
use Database\Factories\InvoiceFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\ValidationException;

#[Fillable([
    'project_id',
    'version',
    'lines',
    'total',
    'generated_by',
])]
class Invoice extends Model
{
    /** @use HasFactory<InvoiceFactory> */
    use HasFactory;

    protected static function booted(): void
    {
        static::updating(function (Invoice $invoice) {
            throw ValidationException::withMessages([
                'invoice' => 'Persisted invoices are immutable and cannot be edited.',
            ]);
        });
    }

    /**
     * Generate and persist the next invoice version for a project from its
     * current snapshot-rated billable lines.
     */
    public static function generateFor(Project $project, ?int $generatedBy = null): Invoice
    {
        $lines = $project->billing_type === BillingType::Fixed
            ? [[
                'description' => "Fixed Price Project - {$project->name}",
                'date' => null,
                'employee' => null,
                'task' => $project->name,
                'hours' => null,
                'rate' => null,
                'amount' => round((float) $project->fixed_budget, 2),
            ]]
            : $project->timesheetEntries()
                ->with(['task', 'user'])
                ->orderBy('date_worked')
                ->orderBy('id')
                ->get()
                ->map(fn (TimesheetEntry $entry) => [
                    'description' => trim("{$entry->date_worked->format('Y-m-d')} — {$entry->task->title}"),
                    'date' => $entry->date_worked->format('Y-m-d'),
                    'employee' => $entry->user?->name,
                    'task' => $entry->task?->title,
                    'hours' => (float) $entry->hours,
                    'rate' => $entry->snapshot_billing_rate !== null ? (float) $entry->snapshot_billing_rate : null,
                    'amount' => round((float) $entry->hours * (float) $entry->snapshot_billing_rate, 2),
                ])
                ->all();

        $total = round(array_sum(array_column($lines, 'amount')), 2);

        return static::create([
            'project_id' => $project->id,
            'version' => ((int) static::where('project_id', $project->id)->max('version')) + 1,
            'lines' => $lines,
            'total' => $total,
            'generated_by' => $generatedBy,
        ]);
    }

    protected function casts(): array
    {
        return [
            'version' => 'integer',
            'lines' => 'array',
            'total' => 'decimal:2',
        ];
    }

    public function project()
    {
        return $this->belongsTo(Project::class);
    }

    public function generatedBy()
    {
        return $this->belongsTo(User::class, 'generated_by');
    }
}
