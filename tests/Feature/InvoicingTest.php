<?php

use App\Enums\ProjectStatus;
use App\Exports\TimesheetExport;
use App\Filament\Resources\Projects\Pages\EditProject;
use App\Models\Invoice;
use App\Models\Project;
use App\Models\Task;
use App\Models\TimesheetEntry;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;

uses(RefreshDatabase::class);

function hourlyProjectWithEntries(): Project
{
    $project = Project::factory()->hourly()->create([
        'hourly_rate' => 75.00,
        'status' => ProjectStatus::Active,
    ]);
    $user = User::factory()->create(['internal_rate' => 20.00]);
    $task = Task::factory()->create(['project_id' => $project->id]);
    TimesheetEntry::factory()->create([
        'task_id' => $task->id,
        'user_id' => $user->id,
        'date_worked' => '2026-01-05',
        'hours' => 2,
    ]);
    TimesheetEntry::factory()->create([
        'task_id' => $task->id,
        'user_id' => $user->id,
        'date_worked' => '2026-01-06',
        'hours' => 0.5,
    ]);

    return $project;
}

it('creates no invoice before a project reaches for invoicing', function () {
    $project = hourlyProjectWithEntries();

    expect(Invoice::count())->toBe(0);
});

it('persists an invoice with snapshot lines and a footing total on entering for invoicing', function () {
    $project = hourlyProjectWithEntries();

    $project->update(['status' => ProjectStatus::ForInvoicing]);

    $invoice = Invoice::sole();
    expect($invoice->project_id)->toBe($project->id)
        ->and($invoice->version)->toBe(1)
        ->and($invoice->total)->toBe('187.50')
        ->and($invoice->lines)->toHaveCount(2)
        ->and((float) $invoice->lines[0]['amount'])->toBe(150.00)
        ->and((float) $invoice->lines[1]['amount'])->toBe(37.50);
});

it('bills a fixed price project at the agreed amount', function () {
    $project = Project::factory()->fixed()->create([
        'fixed_budget' => 4200.00,
        'hourly_rate' => null,
        'status' => ProjectStatus::Active,
    ]);

    $project->update(['status' => ProjectStatus::ForInvoicing]);

    $invoice = Invoice::sole();
    expect($invoice->total)->toBe('4200.00')
        ->and($invoice->lines)->toHaveCount(1)
        ->and((float) $invoice->lines[0]['amount'])->toBe(4200.00);
});

it('keeps issued invoices unchanged when rates or hours later change', function () {
    $project = hourlyProjectWithEntries();
    $project->update(['status' => ProjectStatus::ForInvoicing]);
    $invoice = Invoice::sole();

    $project->update(['hourly_rate' => 200.00]);
    TimesheetEntry::factory()->create([
        'task_id' => $project->tasks()->sole()->id,
        'user_id' => User::factory()->create()->id,
        'hours' => 10,
    ]);

    expect($invoice->refresh()->total)->toBe('187.50')
        ->and($invoice->lines)->toHaveCount(2);
});

it('rejects edits to a persisted invoice', function () {
    $project = hourlyProjectWithEntries();
    $project->update(['status' => ProjectStatus::ForInvoicing]);
    $invoice = Invoice::sole();

    $invoice->update(['total' => 1.00]);
})->throws(ValidationException::class);

it('rejects deletion of a persisted invoice', function () {
    $project = hourlyProjectWithEntries();
    $project->update(['status' => ProjectStatus::ForInvoicing]);
    $invoice = Invoice::sole();

    $invoice->delete();
})->throws(ValidationException::class);

it('creates an invoice when a project is created in for invoicing status', function () {
    $project = Project::factory()->hourly()->create([
        'status' => ProjectStatus::ForInvoicing,
        'hourly_rate' => 75.00,
    ]);

    expect(Invoice::where('project_id', $project->id)->count())->toBe(1);
});

it('exports fixed price timesheets as detailed entry rows', function () {
    $project = Project::factory()->fixed()->create([
        'fixed_budget' => 4200.00,
        'status' => ProjectStatus::ForInvoicing,
    ]);
    $task = Task::factory()->create(['project_id' => $project->id]);
    TimesheetEntry::factory()->create([
        'task_id' => $task->id,
        'user_id' => User::factory()->create(['internal_rate' => 20])->id,
        'hours' => 3,
    ]);

    $invoice = Invoice::generateFor($project);
    $rows = (new TimesheetExport($invoice))->collection();

    expect($rows)->toHaveCount(1)
        ->and((float) $rows->sole()->hours)->toBe(3.0);
});

it('creates a new invoice version when a project re-enters for invoicing', function () {
    $project = hourlyProjectWithEntries();
    $project->update(['status' => ProjectStatus::ForInvoicing]);
    $first = Invoice::sole();

    $project->update(['status' => ProjectStatus::Active]);
    TimesheetEntry::factory()->create([
        'task_id' => $project->tasks()->sole()->id,
        'user_id' => User::factory()->create()->id,
        'hours' => 1,
    ]);
    $project->update(['status' => ProjectStatus::ForInvoicing]);

    expect(Invoice::count())->toBe(2)
        ->and($first->refresh()->total)->toBe('187.50')
        ->and($project->currentInvoice->version)->toBe(2)
        ->and((float) $project->currentInvoice->total)->toBe(262.50);
});

it('renders the invoice document and excel rows from the persisted record', function () {
    $project = hourlyProjectWithEntries();
    $project->update(['status' => ProjectStatus::ForInvoicing]);
    $invoice = Invoice::sole();

    $html = view('exports.invoice', ['invoice' => $invoice])->render();
    expect($html)->toContain('187.50');

    $rows = (new TimesheetExport($invoice))->collection();
    expect($rows)->toHaveCount(2);
});

it('shows billing downloads only at for invoicing', function () {
    $project = hourlyProjectWithEntries();
    $this->actingAs(User::factory()->admin()->create());

    Livewire::test(EditProject::class, ['record' => $project->getRouteKey()])
        ->assertDontSee('Download PDF Invoice');

    $project->update(['status' => ProjectStatus::ForInvoicing]);

    Livewire::test(EditProject::class, ['record' => $project->getRouteKey()])
        ->assertSee('Download PDF Invoice');
});
