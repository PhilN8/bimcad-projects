<?php

namespace App\Filament\Resources\TimesheetEntries\Pages;

use App\Enums\UserRole;
use App\Filament\Resources\TimesheetEntries\TimesheetEntryResource;
use Filament\Resources\Pages\CreateRecord;

class CreateTimesheetEntry extends CreateRecord
{
    protected static string $resource = TimesheetEntryResource::class;

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeCreate(array $data): array
    {
        if (auth()->user()?->role === UserRole::Employee) {
            $data['user_id'] = auth()->id();
        }

        return $data;
    }
}
