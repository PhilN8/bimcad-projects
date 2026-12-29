<?php

namespace App\Filament\Resources\Tasks\Schemas;

use App\Enums\TaskStatus;
use App\Enums\UserRole;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class TaskForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('project_id')
                    ->relationship('project', 'name')
                    ->disabled(fn () => auth()->user()?->role === UserRole::Employee)
                    ->required(),
                TextInput::make('title')
                    ->disabled(fn () => auth()->user()?->role === UserRole::Employee)
                    ->required(),
                Textarea::make('description')
                    ->disabled(fn () => auth()->user()?->role === UserRole::Employee)
                    ->columnSpanFull(),
                Select::make('status')
                    ->options(TaskStatus::class)
                    ->default(TaskStatus::Pending)
                    ->required(),
            ]);
    }
}
