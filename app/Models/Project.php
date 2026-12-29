<?php

namespace App\Models;

use App\Enums\BillingType;
use App\Enums\ProjectStatus;
use Database\Factories\ProjectFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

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

    protected static function booted(): void
    {
        static::updated(function (Project $project) {
            if ($project->wasChanged('status') && $project->status === ProjectStatus::ForInvoicing) {
                Invoice::generateFor($project, auth()->id());
            }
        });
    }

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

    public function invoices()
    {
        return $this->hasMany(Invoice::class);
    }

    public function currentInvoice()
    {
        return $this->hasOne(Invoice::class)->latestOfMany('version');
    }

    protected function internalCost(): Attribute
    {
        return Attribute::make(
            get: fn () => $this->timesheetEntries()->sum(DB::raw('hours * snapshot_internal_rate')),
        );
    }

    protected function revenue(): Attribute
    {
        return Attribute::make(
            get: function () {
                if ($this->billing_type === BillingType::Fixed) {
                    return $this->fixed_budget ?? 0;
                }

                return $this->timesheetEntries()->sum(DB::raw('hours * snapshot_billing_rate'));
            }
        );
    }

    protected function profit(): Attribute
    {
        return Attribute::make(
            get: fn () => $this->revenue - $this->internal_cost,
        );
    }
}
