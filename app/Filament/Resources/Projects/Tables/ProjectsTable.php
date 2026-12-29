<?php

namespace App\Filament\Resources\Projects\Tables;

use App\Enums\ProjectStatus;
use App\Enums\UserRole;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class ProjectsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultGroup('status')
            ->columns([
                TextColumn::make('name')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('client.name')
                    ->sortable()
                    ->searchable(),
                TextColumn::make('billing_type')
                    ->badge()
                    ->searchable(),
                TextColumn::make('users.name')
                    ->badge()
                    ->label('Assigned'),
                TextColumn::make('fixed_budget')
                    ->money()
                    ->sortable()
                    ->visible(fn () => auth()->user()?->role !== UserRole::Employee)
                    ->extraAttributes(['class' => 'money-value']),
                TextColumn::make('hourly_rate')
                    ->money()
                    ->sortable()
                    ->visible(fn () => auth()->user()?->role !== UserRole::Employee)
                    ->extraAttributes(['class' => 'money-value']),
                TextColumn::make('status')
                    ->badge()
                    ->searchable(),
            ])
            ->filters([
                SelectFilter::make('client_id')
                    ->relationship('client', 'name'),
                SelectFilter::make('users')
                    ->relationship('users', 'name')
                    ->label('Project Lead / Employee'),
                SelectFilter::make('status')
                    ->options(ProjectStatus::class),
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
