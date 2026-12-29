<?php

use App\Enums\ProjectStatus;
use App\Filament\Resources\Projects\Pages\ListProjects;
use App\Models\Client;
use App\Models\Project;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->actingAs(User::factory()->admin()->create());
});

it('filters projects by client', function () {
    $clientA = Client::factory()->create();
    $clientB = Client::factory()->create();
    $match = Project::factory()->create(['client_id' => $clientA->id]);
    $other = Project::factory()->create(['client_id' => $clientB->id]);

    Livewire::test(ListProjects::class)
        ->filterTable('client_id', $clientA->id)
        ->assertCanSeeTableRecords([$match])
        ->assertCanNotSeeTableRecords([$other])
        ->assertCountTableRecords(1);
});

it('filters projects by assigned project lead', function () {
    $lead = User::factory()->create();
    $match = Project::factory()->create();
    $match->users()->attach($lead);
    $other = Project::factory()->create();

    Livewire::test(ListProjects::class)
        ->filterTable('users', $lead->id)
        ->assertCanSeeTableRecords([$match])
        ->assertCanNotSeeTableRecords([$other])
        ->assertCountTableRecords(1);
});

it('filters projects by status', function () {
    $match = Project::factory()->create(['status' => ProjectStatus::Active]);
    $other = Project::factory()->create(['status' => ProjectStatus::Draft]);

    Livewire::test(ListProjects::class)
        ->filterTable('status', ProjectStatus::Active->value)
        ->assertCanSeeTableRecords([$match])
        ->assertCanNotSeeTableRecords([$other])
        ->assertCountTableRecords(1);
});

it('intersects combined filters', function () {
    $client = Client::factory()->create();
    $match = Project::factory()->create([
        'client_id' => $client->id,
        'status' => ProjectStatus::Completed,
    ]);
    Project::factory()->create([
        'client_id' => $client->id,
        'status' => ProjectStatus::Draft,
    ]);
    Project::factory()->create([
        'status' => ProjectStatus::Completed,
    ]);

    Livewire::test(ListProjects::class)
        ->filterTable('client_id', $client->id)
        ->filterTable('status', ProjectStatus::Completed->value)
        ->assertCanSeeTableRecords([$match])
        ->assertCountTableRecords(1);
});
