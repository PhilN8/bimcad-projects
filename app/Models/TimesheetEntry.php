<?php

namespace App\Models;

use Database\Factories\TimesheetEntryFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

#[Fillable([
    'task_id',
    'user_id',
    'date_worked',
    'hours',
    'description',
    'snapshot_internal_rate',
    'snapshot_billing_rate',
])]
class TimesheetEntry extends Model
{
    /** @use HasFactory<TimesheetEntryFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return [
            'date_worked' => 'date',
            'hours' => 'decimal:2',
            'snapshot_internal_rate' => 'decimal:2',
            'snapshot_billing_rate' => 'decimal:2',
        ];
    }

    public function task()
    {
        return $this->belongsTo(Task::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
