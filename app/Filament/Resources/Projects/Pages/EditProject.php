<?php

namespace App\Filament\Resources\Projects\Pages;

use App\Enums\ProjectStatus;
use App\Exports\TimesheetExport;
use App\Filament\Resources\Projects\ProjectResource;
use App\Filament\Resources\Projects\Widgets\ProjectFinancials;
use Barryvdh\DomPDF\Facade\Pdf;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use Maatwebsite\Excel\Facades\Excel;

class EditProject extends EditRecord
{
    protected static string $resource = ProjectResource::class;

    protected function getHeaderActions(): array
    {
        return [
            ActionGroup::make([
                Action::make('download_invoice')
                    ->label('Download PDF Invoice')
                    ->icon('heroicon-o-document-arrow-down')
                    ->color('success')
                    ->visible(fn () => $this->record->status === ProjectStatus::ForInvoicing && $this->record->currentInvoice !== null)
                    ->action(function () {
                        $invoice = $this->record->currentInvoice;
                        $pdf = Pdf::loadView('exports.invoice', ['invoice' => $invoice->load(['project.client'])]);

                        return response()->streamDownload(fn () => print ($pdf->output()), "invoice-{$this->record->id}-v{$invoice->version}.pdf");
                    }),
                Action::make('export_timesheet')
                    ->label('Export Timesheet (Excel)')
                    ->icon('heroicon-o-table-cells')
                    ->color('info')
                    ->visible(fn () => $this->record->status === ProjectStatus::ForInvoicing && $this->record->currentInvoice !== null)
                    ->action(function () {
                        return Excel::download(new TimesheetExport($this->record->currentInvoice), "timesheet-{$this->record->id}.xlsx");
                    }),
            ])
                ->label('Billing Actions')
                ->icon('heroicon-m-currency-dollar')
                ->color('primary')
                ->visible(fn () => $this->record->status === ProjectStatus::ForInvoicing && $this->record->currentInvoice !== null),
            DeleteAction::make(),
        ];
    }

    protected function getHeaderWidgets(): array
    {
        return [
            ProjectFinancials::class,
        ];
    }
}
