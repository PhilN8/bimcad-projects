<?php

use App\Enums\TaskStatus;
use App\Filament\Resources\Projects\Pages\ListProjects;
use App\Filament\Resources\Tasks\Pages\EditTask;
use App\Filament\Resources\TimesheetEntries\Pages\CreateTimesheetEntry;
use App\Models\Project;
use App\Models\Task;
use App\Models\TimesheetEntry;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;

uses(RefreshDatabase::class);

it('shows employees only their assigned projects without money columns', function () {
    $employee = User::factory()->employee()->create();
    $assigned = Project::factory()->create();
    $assigned->users()->attach($employee);
    $unassigned = Project::factory()->create();

    $this->actingAs($employee);

    Livewire::test(ListProjects::class)
        ->assertCanSeeTableRecords([$assigned])
        ->assertCanNotSeeTableRecords([$unassigned])
        ->assertTableColumnHidden('fixed_budget')
        ->assertTableColumnHidden('hourly_rate');
});

it('lets employees change only the status of an assigned task', function () {
    $employee = User::factory()->employee()->create();
    $project = Project::factory()->create();
    $project->users()->attach($employee);
    $task = Task::factory()->create([
        'project_id' => $project->id,
        'title' => 'Original title',
        'description' => 'Original description',
        'status' => TaskStatus::Pending,
    ]);

    $this->actingAs($employee);

    Livewire::test(EditTask::class, ['record' => $task->getRouteKey()])
        ->fillForm([
            'project_id' => Project::factory()->create()->id,
            'title' => 'Tampered title',
            'description' => 'Tampered description',
            'status' => TaskStatus::Completed->value,
        ])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($task->refresh())
        ->title->toBe('Original title')
        ->description->toBe('Original description')
        ->status->toBe(TaskStatus::Completed);
});

it('forces employee timesheet entries to their own user even when the user is tampered', function () {
    $employee = User::factory()->employee()->create();
    $other = User::factory()->employee()->create();
    $project = Project::factory()->create();
    $project->users()->attach($employee);
    $task = Task::factory()->create(['project_id' => $project->id]);

    $this->actingAs($employee);

    Livewire::test(CreateTimesheetEntry::class)
        ->fillForm([
            'task_id' => $task->id,
            'user_id' => $other->id,
            'date_worked' => now()->format('Y-m-d'),
            'hours' => 2,
            'description' => 'Worked',
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    expect(TimesheetEntry::sole())->user_id->toBe($employee->id);
});

it('rejects employee timesheet entries for unassigned tasks', function () {
    $employee = User::factory()->employee()->create();
    $unassignedTask = Task::factory()->create();

    $this->actingAs($employee);

    Livewire::test(CreateTimesheetEntry::class)
        ->fillForm([
            'task_id' => $unassignedTask->id,
            'user_id' => $employee->id,
            'date_worked' => now()->format('Y-m-d'),
            'hours' => 2,
            'description' => 'Worked',
        ])
        ->call('create')
        ->assertHasFormErrors(['task_id']);

    expect(TimesheetEntry::count())->toBe(0);
});

it('rejects direct model changes to employee task fields', function () {
    $employee = User::factory()->employee()->create();
    $project = Project::factory()->create();
    $project->users()->attach($employee);
    $task = Task::factory()->create([
        'project_id' => $project->id,
        'title' => 'Original title',
        'status' => TaskStatus::Pending,
    ]);

    $this->actingAs($employee);

    expect(fn () => $task->update([
        'title' => 'Tampered title',
        'status' => TaskStatus::Completed,
    ]))->toThrow(ValidationException::class);

    expect($task->refresh()->title)->toBe('Original title');
});

it('rejects direct model timesheet creation for an unassigned project', function () {
    $employee = User::factory()->employee()->create();
    $task = Task::factory()->create();

    $this->actingAs($employee);

    expect(fn () => TimesheetEntry::create([
        'task_id' => $task->id,
        'date_worked' => now()->format('Y-m-d'),
        'hours' => 2,
        'description' => 'Worked',
    ]))->toThrow(ValidationException::class);

    expect(TimesheetEntry::count())->toBe(0);
});
