<?php

namespace App\Models;

use App\Enums\TaskStatus;
use App\Enums\UserRole;
use Database\Factories\TaskFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Validation\ValidationException;

#[Fillable(['project_id', 'title', 'description', 'status'])]
class Task extends Model
{
    /** @use HasFactory<TaskFactory> */
    use HasFactory;

    protected static function booted(): void
    {
        static::updating(function (Task $task) {
            if (auth()->user()?->role === UserRole::Employee) {
                $lockedAttributes = array_diff(array_keys($task->getDirty()), ['status', 'updated_at']);

                if ($lockedAttributes !== []) {
                    throw ValidationException::withMessages([
                        'status' => 'Employees may change only the status of assigned tasks.',
                    ]);
                }
            }
        });
    }

    protected function casts(): array
    {
        return [
            'status' => TaskStatus::class,
        ];
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function timesheetEntries(): HasMany
    {
        return $this->hasMany(TimesheetEntry::class);
    }
}
