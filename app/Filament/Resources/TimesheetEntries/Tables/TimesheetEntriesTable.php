<?php

namespace App\Filament\Resources\TimesheetEntries\Tables;

use App\Enums\UserRole;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Tables\Columns\Summarizers\Sum;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class TimesheetEntriesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('task.project.name')
                    ->sortable()
                    ->searchable(),
                TextColumn::make('task.title')
                    ->sortable()
                    ->searchable()
                    ->description(fn ($record) => str($record->description)->limit(40)),
                TextColumn::make('user.name')
                    ->sortable()
                    ->searchable()
                    ->visible(fn () => auth()->user()->role !== UserRole::Employee),
                TextColumn::make('date_worked')
                    ->date()
                    ->sortable(),
                TextColumn::make('hours')
                    ->numeric()
                    ->sortable()
                    ->summarize(Sum::make()),
                TextColumn::make('snapshot_internal_rate')
                    ->money()
                    ->sortable()
                    ->extraAttributes(['class' => 'money-value'])
                    ->visible(fn () => auth()->user()->role === UserRole::SuperAdmin),
                TextColumn::make('snapshot_billing_rate')
                    ->money()
                    ->sortable()
                    ->extraAttributes(['class' => 'money-value'])
                    ->visible(fn () => auth()->user()->role === UserRole::SuperAdmin),
                TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('updated_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('task.project')
                    ->relationship('task.project', 'name')
                    ->label('Project'),
                SelectFilter::make('user')
                    ->relationship('user', 'name')
                    ->visible(fn () => auth()->user()->role !== UserRole::Employee),
                Filter::make('date_worked')
                    ->form([
                        DatePicker::make('date_from'),
                        DatePicker::make('date_until'),
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        return $query
                            ->when(
                                $data['date_from'],
                                fn (Builder $query, $date): Builder => $query->whereDate('date_worked', '>=', $date),
                            )
                            ->when(
                                $data['date_until'],
                                fn (Builder $query, $date): Builder => $query->whereDate('date_worked', '<=', $date),
                            );
                    }),
            ])
            ->recordActions([
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
