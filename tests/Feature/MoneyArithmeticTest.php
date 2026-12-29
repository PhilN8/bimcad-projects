<?php

use App\Enums\ProjectStatus;
use App\Filament\Widgets\FinancialSummary;
use App\Models\Project;
use App\Models\Task;
use App\Models\TimesheetEntry;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

function loggedEntry(Project $project, float $hours, float $internalRate): TimesheetEntry
{
    $user = User::factory()->create(['internal_rate' => $internalRate]);
    $task = Task::factory()->create(['project_id' => $project->id]);

    return TimesheetEntry::factory()->create([
        'task_id' => $task->id,
        'user_id' => $user->id,
        'hours' => $hours,
    ]);
}

it('computes fixed price revenue, internal cost, and profit from snapshots', function () {
    $project = Project::factory()->fixed()->create([
        'fixed_budget' => 10000,
        'hourly_rate' => null,
        'status' => ProjectStatus::Active,
    ]);
    loggedEntry($project, 2, 20.00);
    loggedEntry($project, 3, 10.00);

    expect((float) $project->fresh()->revenue)->toEqual(10000.00)
        ->and((float) $project->internal_cost)->toEqual(70.00)
        ->and((float) $project->profit)->toEqual(9930.00);
});

it('computes hourly revenue from snapshot billing rates', function () {
    $project = Project::factory()->hourly()->create([
        'hourly_rate' => 75.00,
        'status' => ProjectStatus::Active,
    ]);
    loggedEntry($project, 2, 20.00);
    loggedEntry($project, 0.5, 40.00);

    expect((float) $project->fresh()->revenue)->toEqual(187.50)
        ->and((float) $project->internal_cost)->toEqual(60.00)
        ->and((float) $project->profit)->toEqual(127.50);
});

it('counts only for-invoicing and completed projects in the global financial summary', function () {
    // Recognized: Completed Fixed 5000 + ForInvoicing Fixed 2000 = 7000 revenue.
    $completed = Project::factory()->fixed()->create([
        'fixed_budget' => 5000, 'hourly_rate' => null, 'status' => ProjectStatus::Completed,
    ]);
    loggedEntry($completed, 10, 20.00); // recognized internal cost 200

    $forInvoicing = Project::factory()->fixed()->create([
        'fixed_budget' => 2000, 'hourly_rate' => null, 'status' => ProjectStatus::ForInvoicing,
    ]);
    loggedEntry($forInvoicing, 5, 20.00); // recognized internal cost 100

    // Not recognized: Draft Fixed 10000 and Active Hourly must not count.
    $draft = Project::factory()->fixed()->create([
        'fixed_budget' => 10000, 'hourly_rate' => null, 'status' => ProjectStatus::Draft,
    ]);
    loggedEntry($draft, 10, 20.00);

    $activeHourly = Project::factory()->hourly()->create([
        'hourly_rate' => 100.00, 'status' => ProjectStatus::Active,
    ]);
    loggedEntry($activeHourly, 10, 20.00);

    $this->actingAs(User::factory()->superAdmin()->create());

    Livewire::test(FinancialSummary::class)
        ->assertSee('$7,000.00')
        ->assertSee('$300.00')
        ->assertSee('$6,700.00')
        ->assertDontSee('$17,000.00');
});
