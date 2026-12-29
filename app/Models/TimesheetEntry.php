<?php

namespace App\Models;

use App\Enums\UserRole;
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

    protected static function booted(): void
    {
        static::creating(function (TimesheetEntry $timesheetEntry) {
            if (auth()->user()?->role === UserRole::Employee) {
                $timesheetEntry->user_id = auth()->id();
            } elseif (! $timesheetEntry->user_id && auth()->check()) {
                $timesheetEntry->user_id = auth()->id();
            }

            if (! $timesheetEntry->snapshot_internal_rate) {
                // Ensure user relation is loaded or load it
                $user = $timesheetEntry->user ?? User::find($timesheetEntry->user_id);
                $timesheetEntry->snapshot_internal_rate = $user ? $user->internal_rate : 0;
            }

            if ($timesheetEntry->snapshot_billing_rate === null) {
                $task = $timesheetEntry->task ?? Task::with('project')->find($timesheetEntry->task_id);
                $project = $task ? $task->project : null;
                $timesheetEntry->snapshot_billing_rate = $project ? $project->hourly_rate : null;
            }
        });
    }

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
