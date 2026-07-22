<?php

namespace App\Enums;

use App\Enums\Traits\UseValueAsLabel;
use Filament\Support\Contracts\HasLabel;

enum UserRole: string implements HasLabel
{
    use UseValueAsLabel;

    case SuperAdmin = 'super_admin';
    case Admin = 'admin';
    case Employee = 'employee';
}
