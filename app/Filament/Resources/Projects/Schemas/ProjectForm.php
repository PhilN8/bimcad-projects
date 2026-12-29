<?php

namespace App\Filament\Resources\Projects\Schemas;

use App\Enums\BillingType;
use App\Enums\ProjectStatus;
use App\Enums\UserRole;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;

class ProjectForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('client_id')
                    ->relationship('client', 'name')
                    ->required(),
                TextInput::make('name')
                    ->required(),
                Textarea::make('description')
                    ->columnSpanFull(),
                Select::make('billing_type')
                    ->options(BillingType::class)
                    ->default(BillingType::Hourly)
                    ->required()
                    ->live(),
                TextInput::make('fixed_budget')
                    ->numeric()
                    ->prefix('$')
                    ->extraAttributes(['class' => 'money-value'])
                    ->visible(fn (Get $get) => self::isMoneyFieldVisible($get, BillingType::Fixed)),
                TextInput::make('hourly_rate')
                    ->numeric()
                    ->prefix('$')
                    ->extraAttributes(['class' => 'money-value'])
                    ->visible(fn (Get $get) => self::isMoneyFieldVisible($get, BillingType::Hourly)),
                Select::make('status')
                    ->options(ProjectStatus::class)
                    ->default(ProjectStatus::Draft)
                    ->required(),
                Select::make('users')
                    ->relationship('users', 'name')
                    ->multiple()
                    ->preload()
                    ->label('Assigned Employees'),
            ]);
    }

    protected static function isMoneyFieldVisible(Get $get, BillingType $type): bool
    {
        $billingType = $get('billing_type');
        $value = $billingType instanceof BillingType ? $billingType->value : $billingType;

        return auth()->user()?->role !== UserRole::Employee && $value === $type->value;
    }
}
