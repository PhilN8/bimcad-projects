<?php

namespace App\Models;

use App\Enums\UserRole;
use Database\Factories\TimesheetEntryFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Validation\ValidationException;

#[Fillable([
    'task_id',
    'user_id',
    'date_worked',
    'hours',
    'description',
])]
class TimesheetEntry extends Model
{
    /** @use HasFactory<TimesheetEntryFactory> */
    use HasFactory;

    /**
     * Attributes that may never change after the entry is created.
     *
     * @var array<int, string>
     */
    protected array $lockedAttributes = [
        'task_id',
        'user_id',
        'snapshot_internal_rate',
        'snapshot_billing_rate',
    ];

    protected static function booted(): void
    {
        static::creating(function (TimesheetEntry $timesheetEntry) {
            $task = $timesheetEntry->task ?? Task::with('project')->find($timesheetEntry->task_id);

            if (auth()->user()?->role === UserRole::Employee) {
                $timesheetEntry->user_id = auth()->id();

                $assigned = $task?->project
                    ?->users()
                    ->where('users.id', auth()->id())
                    ->exists();

                if (! $assigned) {
                    throw ValidationException::withMessages([
                        'task_id' => 'Employees may log time only for tasks on assigned projects.',
                    ]);
                }
            } elseif (! $timesheetEntry->user_id && auth()->check()) {
                $timesheetEntry->user_id = auth()->id();
            }

            $user = $timesheetEntry->user ?? User::find($timesheetEntry->user_id);
            $timesheetEntry->snapshot_internal_rate = $user ? $user->internal_rate : 0;

            $project = $task?->project;
            $timesheetEntry->snapshot_billing_rate = $project?->hourly_rate;
        });

        static::updating(function (TimesheetEntry $timesheetEntry) {
            $errors = [];

            foreach ($timesheetEntry->lockedAttributes as $attribute) {
                if ($timesheetEntry->isDirty($attribute)) {
                    $errors[$attribute] = "The {$attribute} may not be changed after the entry is created.";
                }
            }

            if ($errors !== []) {
                throw ValidationException::withMessages($errors);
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

    public function task(): BelongsTo
    {
        return $this->belongsTo(Task::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
