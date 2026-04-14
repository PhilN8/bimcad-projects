<?php

namespace App\Models;

use App\Enums\BillingType;
use App\Enums\ProjectStatus;
use Database\Factories\ProjectFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

#[Fillable([
    'client_id',
    'name',
    'description',
    'billing_type',
    'fixed_budget',
    'hourly_rate',
    'status',
])]
class Project extends Model
{
    /** @use HasFactory<ProjectFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return [
            'billing_type' => BillingType::class,
            'status' => ProjectStatus::class,
            'fixed_budget' => 'decimal:2',
            'hourly_rate' => 'decimal:2',
        ];
    }

    public function client()
    {
        return $this->belongsTo(Client::class);
    }

    public function users()
    {
        return $this->belongsToMany(User::class);
    }

    public function tasks()
    {
        return $this->hasMany(Task::class);
    }

    public function timesheetEntries()
    {
        return $this->hasManyThrough(TimesheetEntry::class, Task::class);
    }
}
