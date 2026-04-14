<?php

namespace App\Filament\Resources\TimesheetEntries;

use App\Enums\UserRole;
use App\Filament\Resources\TimesheetEntries\Pages\CreateTimesheetEntry;
use App\Filament\Resources\TimesheetEntries\Pages\EditTimesheetEntry;
use App\Filament\Resources\TimesheetEntries\Pages\ListTimesheetEntries;
use App\Filament\Resources\TimesheetEntries\Schemas\TimesheetEntryForm;
use App\Filament\Resources\TimesheetEntries\Tables\TimesheetEntriesTable;
use App\Models\TimesheetEntry;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class TimesheetEntryResource extends Resource
{
    protected static ?string $model = TimesheetEntry::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    public static function form(Schema $schema): Schema
    {
        return TimesheetEntryForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return TimesheetEntriesTable::configure($table);
    }

    public static function getEloquentQuery(): Builder
    {
        $query = parent::getEloquentQuery();
        $user = auth()->user();

        if ($user->role === UserRole::Employee) {
            $query->where('user_id', $user->id);
        }

        return $query;
    }

    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListTimesheetEntries::route('/'),
            'create' => CreateTimesheetEntry::route('/create'),
            'edit' => EditTimesheetEntry::route('/{record}/edit'),
        ];
    }
}
