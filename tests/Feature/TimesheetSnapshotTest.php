<?php

use App\Models\Client;
use App\Models\Project;
use App\Models\Task;
use App\Models\TimesheetEntry;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('snapshots user internal rate and project hourly rate on creation', function () {
    $user = User::factory()->create(['internal_rate' => 20.00]);
    $client = Client::factory()->create();
    $project = Project::factory()->create([
        'client_id' => $client->id,
        'hourly_rate' => 75.00,
    ]);
    $project->users()->attach($user);
    $task = Task::factory()->create(['project_id' => $project->id]);

    $this->actingAs($user);

    $timesheet = TimesheetEntry::create([
        'task_id' => $task->id,
        'user_id' => $user->id,
        'date_worked' => now(),
        'hours' => 2.5,
        'description' => 'Test work',
    ]);

    expect((float) $timesheet->snapshot_internal_rate)->toEqual(20.00)
        ->and((float) $timesheet->snapshot_billing_rate)->toEqual(75.00);
});

it('does not alter past timesheet entries when user rate changes', function () {
    $user = User::factory()->create(['internal_rate' => 20.00]);
    $client = Client::factory()->create();
    $project = Project::factory()->create([
        'client_id' => $client->id,
        'hourly_rate' => 75.00,
    ]);
    $project->users()->attach($user);
    $task = Task::factory()->create(['project_id' => $project->id]);

    $this->actingAs($user);

    $timesheet = TimesheetEntry::create([
        'task_id' => $task->id,
        'user_id' => $user->id,
        'date_worked' => now(),
        'hours' => 2.5,
        'description' => 'Initial work',
    ]);

    $user->update(['internal_rate' => 30.00]);
    $timesheet->refresh();

    expect((float) $timesheet->snapshot_internal_rate)->toEqual(20.00);
});
