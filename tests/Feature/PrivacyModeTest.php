<?php

use App\Filament\Resources\Projects\Pages\EditProject;
use App\Filament\Resources\Projects\Pages\ListProjects;
use App\Filament\Resources\Projects\Widgets\ProjectFinancials;
use App\Filament\Resources\TimesheetEntries\Pages\ListTimesheetEntries;
use App\Filament\Widgets\FinancialSummary;
use App\Models\Project;
use App\Models\TimesheetEntry;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

it('loads the global privacy toggle and blur styles on panel pages', function () {
    $this->actingAs(User::factory()->admin()->create());

    $this->get('/admin/projects')
        ->assertSuccessful()
        ->assertSee('privacy_mode')
        ->assertSee('body.privacy-mode .money-value', false);
});

it('tags project table money columns for privacy mode', function () {
    $project = Project::factory()->create();
    $this->actingAs(User::factory()->admin()->create());

    Livewire::test(ListProjects::class)
        ->assertTableColumnHasExtraAttributes('fixed_budget', ['class' => 'money-value'], $project)
        ->assertTableColumnHasExtraAttributes('hourly_rate', ['class' => 'money-value'], $project);
});

it('tags project form money inputs for privacy mode', function () {
    $project = Project::factory()->fixed()->create();
    $this->actingAs(User::factory()->admin()->create());

    Livewire::test(EditProject::class, ['record' => $project->getRouteKey()])
        ->assertFormFieldVisible('fixed_budget')
        ->assertSee('money-value');
});

it('tags timesheet snapshot rate columns for privacy mode', function () {
    $entry = TimesheetEntry::factory()->create();
    $this->actingAs(User::factory()->superAdmin()->create());

    Livewire::test(ListTimesheetEntries::class)
        ->assertTableColumnHasExtraAttributes('snapshot_internal_rate', ['class' => 'money-value'], $entry)
        ->assertTableColumnHasExtraAttributes('snapshot_billing_rate', ['class' => 'money-value'], $entry);
});

it('tags financial widget figures for privacy mode', function () {
    $project = Project::factory()->fixed()->create(['fixed_budget' => 5000]);
    $this->actingAs(User::factory()->superAdmin()->create());

    Livewire::test(FinancialSummary::class)->assertSee('money-value');
    Livewire::test(ProjectFinancials::class, ['record' => $project])->assertSee('money-value');
});
