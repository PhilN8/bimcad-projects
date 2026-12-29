<?php

use App\Enums\BillingType;
use App\Enums\ProjectStatus;
use App\Enums\UserRole;
use App\Models\Client;
use App\Models\Project;
use App\Models\Task;
use App\Models\TimesheetEntry;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('creates every domain model from its factory with no attributes', function () {
    expect(Client::factory()->create())->toBeInstanceOf(Client::class)
        ->and(Project::factory()->create())->toBeInstanceOf(Project::class)
        ->and(Task::factory()->create())->toBeInstanceOf(Task::class)
        ->and(TimesheetEntry::factory()->create())->toBeInstanceOf(TimesheetEntry::class)
        ->and(User::factory()->create())->toBeInstanceOf(User::class);
});

it('creates users in each role via factory states', function (UserRole $role, string $state) {
    $user = User::factory()->{$state}()->create();

    expect($user->role)->toBe($role);
})->with([
    'super admin' => [UserRole::SuperAdmin, 'superAdmin'],
    'admin' => [UserRole::Admin, 'admin'],
    'employee' => [UserRole::Employee, 'employee'],
]);

it('creates projects in each billing type and status via factory states', function () {
    expect(Project::factory()->hourly()->create()->billing_type)->toBe(BillingType::Hourly)
        ->and(Project::factory()->fixed()->create()->billing_type)->toBe(BillingType::Fixed)
        ->and(Project::factory()->forInvoicing()->create()->status)->toBe(ProjectStatus::ForInvoicing);
});

it('creates a timesheet entry linked to a task and user from its factory', function () {
    $entry = TimesheetEntry::factory()->create();

    expect($entry->task)->not->toBeNull()
        ->and($entry->user)->not->toBeNull()
        ->and($entry->task->project)->not->toBeNull();
});
