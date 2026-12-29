<?php

use App\Models\Project;
use App\Models\Task;
use App\Models\TimesheetEntry;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;

uses(RefreshDatabase::class);

function entryWithRates(float $internalRate = 20.00, float $hourlyRate = 75.00): TimesheetEntry
{
    $user = User::factory()->create(['internal_rate' => $internalRate]);
    $project = Project::factory()->create(['hourly_rate' => $hourlyRate]);
    $task = Task::factory()->create(['project_id' => $project->id]);

    return TimesheetEntry::create([
        'task_id' => $task->id,
        'user_id' => $user->id,
        'date_worked' => now(),
        'hours' => 2,
        'description' => 'Worked',
    ]);
}

it('does not alter past entries when the project hourly rate changes', function () {
    $entry = entryWithRates();
    $project = $entry->task->project;

    $project->update(['hourly_rate' => 120.00]);

    expect($entry->refresh()->snapshot_billing_rate)->toBe('75.00')
        ->and($entry->snapshot_internal_rate)->toBe('20.00');
});

it('always derives snapshots from current rates, ignoring supplied values', function () {
    $user = User::factory()->create(['internal_rate' => 20.00]);
    $project = Project::factory()->create(['hourly_rate' => 75.00]);
    $task = Task::factory()->create(['project_id' => $project->id]);

    $entry = TimesheetEntry::create([
        'task_id' => $task->id,
        'user_id' => $user->id,
        'date_worked' => now(),
        'hours' => 1,
        'description' => 'Worked',
        'snapshot_internal_rate' => 999.00,
        'snapshot_billing_rate' => 888.00,
    ]);

    expect($entry->snapshot_internal_rate)->toBe('20.00')
        ->and($entry->snapshot_billing_rate)->toBe('75.00');
});

it('preserves an intentional zero internal rate snapshot', function () {
    $entry = entryWithRates(internalRate: 0.00);

    expect($entry->snapshot_internal_rate)->toBe('0.00');
});

it('rejects updates to snapshot values', function () {
    $entry = entryWithRates();

    $entry->snapshot_internal_rate = 999.00;
    $entry->save();
})->throws(ValidationException::class);

it('keeps snapshot values unchanged after a rejected update', function () {
    $entry = entryWithRates();

    try {
        $entry->update(['snapshot_billing_rate' => 999.00]);
    } catch (ValidationException) {
        // expected
    }

    expect($entry->refresh()->snapshot_billing_rate)->toBe('75.00');
});

it('rejects reassigning an entry to another user or task, but allows hour corrections', function () {
    $entry = entryWithRates();
    $otherUser = User::factory()->create();
    $otherTask = Task::factory()->create();

    try {
        $entry->update(['user_id' => $otherUser->id]);
        $this->fail('Expected ValidationException for user_id change');
    } catch (ValidationException) {
        // expected
    }
    $entry->refresh();

    try {
        $entry->update(['task_id' => $otherTask->id]);
        $this->fail('Expected ValidationException for task_id change');
    } catch (ValidationException) {
        // expected
    }
    $entry->refresh();

    $entry->update(['hours' => 3.5]);

    expect($entry->refresh()->hours)->toBe('3.50');
});
