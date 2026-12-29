<?php

namespace App\Filament\Widgets;

use App\Enums\BillingType;
use App\Enums\ProjectStatus;
use App\Enums\UserRole;
use App\Models\Project;
use App\Models\TimesheetEntry;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Support\Facades\DB;

class FinancialSummary extends StatsOverviewWidget
{
    protected static ?int $sort = 1;

    public static function canView(): bool
    {
        return auth()->user()->role === UserRole::SuperAdmin;
    }

    protected function getStats(): array
    {
        $recognizedStatuses = [ProjectStatus::ForInvoicing->value, ProjectStatus::Completed->value];

        // Total Internal Costs across recognized projects only
        $totalCost = TimesheetEntry::whereHas('task.project', fn ($q) => $q->whereIn('status', $recognizedStatuses))
            ->sum(DB::raw('hours * snapshot_internal_rate'));

        // Total Revenue: recognized Fixed projects + recognized Hourly projects
        $fixedRevenue = Project::where('billing_type', BillingType::Fixed->value)
            ->whereIn('status', $recognizedStatuses)
            ->sum('fixed_budget');
        $hourlyRevenue = TimesheetEntry::whereHas('task.project', fn ($q) => $q->where('billing_type', BillingType::Hourly->value)->whereIn('status', $recognizedStatuses))
            ->sum(DB::raw('hours * snapshot_billing_rate'));

        $totalRevenue = $fixedRevenue + $hourlyRevenue;
        $totalProfit = $totalRevenue - $totalCost;

        return [
            Stat::make('Total Revenue', '$'.number_format((float) $totalRevenue, 2))
                ->description('Fixed budgets + billed hours')
                ->descriptionIcon('heroicon-m-arrow-trending-up')
                ->color('success')
                ->extraAttributes(['class' => 'money-value']),

            Stat::make('Internal Labor Cost', '$'.number_format((float) $totalCost, 2))
                ->description('Total hours logged × employee rates')
                ->descriptionIcon('heroicon-m-currency-dollar')
                ->color('danger')
                ->extraAttributes(['class' => 'money-value']),

            Stat::make('Total Net Profit', '$'.number_format((float) $totalProfit, 2))
                ->description('Revenue minus labor costs')
                ->descriptionIcon('heroicon-m-banknotes')
                ->color('primary')
                ->extraAttributes(['class' => 'money-value']),
        ];
    }
}
