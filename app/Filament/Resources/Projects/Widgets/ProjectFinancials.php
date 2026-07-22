<?php

namespace App\Filament\Resources\Projects\Widgets;

use App\Enums\BillingType;
use App\Enums\UserRole;
use App\Models\Project;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Database\Eloquent\Model;

class ProjectFinancials extends StatsOverviewWidget
{
    public ?Model $record = null;

    public static function canView(): bool
    {
        return auth()->user()->role === UserRole::SuperAdmin;
    }

    protected function getStats(): array
    {
        if (! $this->record instanceof Project) {
            return [];
        }

        $project = $this->record;

        return [
            Stat::make('Project Revenue', '$' . number_format((float) $project->revenue, 2))
                ->description($project->billing_type === BillingType::Fixed ? 'Fixed Budget' : 'Billed Hourly')
                ->color('success')
                ->extraAttributes(['class' => 'money-value']),

            Stat::make('Internal Cost', '$' . number_format((float) $project->internal_cost, 2))
                ->description('Total labor cost')
                ->color('danger')
                ->extraAttributes(['class' => 'money-value']),

            Stat::make('Net Profit', '$' . number_format((float) $project->profit, 2))
                ->description('Real-time profit margin')
                ->color('primary')
                ->extraAttributes(['class' => 'money-value']),
        ];
    }
}
