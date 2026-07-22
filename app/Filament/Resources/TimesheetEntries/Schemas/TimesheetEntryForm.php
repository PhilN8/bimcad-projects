<?php

namespace App\Filament\Resources\TimesheetEntries\Schemas;

use App\Enums\UserRole;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Builder;

class TimesheetEntryForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('task_id')
                    ->relationship(
                        name: 'task',
                        titleAttribute: 'title',
                        modifyQueryUsing: fn(Builder $query) => auth()->user()->role === UserRole::Employee
                            ? $query->whereHas('project.users', fn(Builder $q) => $q->where('users.id', auth()->id()))
                            : $query
                    )
                    ->required()
                    ->searchable()
                    ->preload(),
                Select::make('user_id')
                    ->relationship('user', 'name')
                    ->default(fn() => auth()->id())
                    ->disabled(fn() => auth()->user()->role === UserRole::Employee)
                    ->dehydrated()
                    ->required(),
                DatePicker::make('date_worked')
                    ->required()
                    ->default(now()),
                TextInput::make('hours')
                    ->required()
                    ->numeric()
                    ->minValue(0.1)
                    ->step(0.1),
                Textarea::make('description')
                    ->columnSpanFull()
                    ->required(),
            ]);
    }
}
