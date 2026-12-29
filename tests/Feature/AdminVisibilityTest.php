<?php

use App\Filament\Resources\Projects\Pages\EditProject;
use App\Filament\Resources\Projects\Pages\ListProjects;
use App\Filament\Resources\Projects\Widgets\ProjectFinancials;
use App\Filament\Resources\TimesheetEntries\Pages\ListTimesheetEntries;
use App\Filament\Widgets\FinancialSummary;
use App\Models\Project;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

it('allows only super admins to view financial widgets', function () {
    $this->actingAs(User::factory()->superAdmin()->create());
    expect(FinancialSummary::canView())->toBeTrue()
        ->and(ProjectFinancials::canView())->toBeTrue();

    $this->actingAs(User::factory()->admin()->create());
    expect(FinancialSummary::canView())->toBeFalse()
        ->and(ProjectFinancials::canView())->toBeFalse();

    $this->actingAs(User::factory()->employee()->create());
    expect(FinancialSummary::canView())->toBeFalse()
        ->and(ProjectFinancials::canView())->toBeFalse();
});

it('never serializes a users internal rate', function () {
    $user = User::factory()->create(['internal_rate' => 42.50]);

    expect($user->toArray())->not->toHaveKey('internal_rate');
});

it('shows internal costs to a super admin on the project page but not to an admin', function () {
    $project = Project::factory()->fixed()->create(['fixed_budget' => 10000]);

    $this->actingAs(User::factory()->superAdmin()->create());
    expect(Livewire::test(EditProject::class, ['record' => $project->getRouteKey()])
        ->instance()->getVisibleHeaderWidgets())
        ->toBe([ProjectFinancials::class]);
    Livewire::test(ProjectFinancials::class, ['record' => $project])
        ->assertSee('Internal Cost')
        ->assertSee('Net Profit');

    $this->actingAs(User::factory()->admin()->create());
    expect(Livewire::test(EditProject::class, ['record' => $project->getRouteKey()])
        ->instance()->getVisibleHeaderWidgets())
        ->toBe([]);
});

it('keeps client billing visible to admins while hiding internal rates', function () {
    $admin = User::factory()->admin()->create();
    $this->actingAs($admin);

    Livewire::test(ListProjects::class)
        ->assertTableColumnVisible('fixed_budget')
        ->assertTableColumnVisible('hourly_rate');

    Livewire::test(ListTimesheetEntries::class)
        ->assertTableColumnHidden('snapshot_internal_rate');
});
