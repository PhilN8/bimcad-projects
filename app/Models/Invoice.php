<?php

namespace App\Models;

use App\Enums\BillingType;
use Database\Factories\InvoiceFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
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

    public static function formatAmount(float|int|string|null $amount): string
    {
        return '$'.number_format((float) $amount, 2);
    }

    protected static function booted(): void
    {
        static::updating(function (Invoice $invoice) {
            throw ValidationException::withMessages([
                'invoice' => 'Persisted invoices are immutable and cannot be edited.',
            ]);
        });

        static::deleting(function (Invoice $invoice) {
            throw ValidationException::withMessages([
                'invoice' => 'Persisted invoices are immutable and cannot be deleted.',
            ]);
        });
    }

    /**
     * Generate and persist the next invoice version for a project from its
     * current snapshot-rated billable lines.
     */
    public static function generateFor(Project $project, ?int $generatedBy = null): Invoice
    {
        /** @var array<int, array{description: string, date: ?string, employee: ?string, task: ?string, hours: ?float, rate: ?float, amount: float}> $lines */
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

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function generatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'generated_by');
    }
}
