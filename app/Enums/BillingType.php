<?php

namespace App\Enums;

use App\Enums\Traits\UseValueAsLabel;
use Filament\Support\Contracts\HasLabel;

enum BillingType: string implements HasLabel
{
    use UseValueAsLabel;

    case Hourly = 'hourly';
    case Fixed = 'fixed';
}
