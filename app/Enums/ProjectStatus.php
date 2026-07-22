<?php

namespace App\Enums;

use App\Enums\Traits\UseValueAsLabel;
use Filament\Support\Contracts\HasLabel;

enum ProjectStatus: string implements HasLabel
{
    use UseValueAsLabel;

    case Draft = 'draft';
    case Active = 'active';
    case ForInvoicing = 'for_invoicing';
    case Completed = 'completed';
}
