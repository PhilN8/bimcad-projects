<?php

namespace App\Enums;

use App\Enums\Traits\UseValueAsLabel;
use Filament\Support\Contracts\HasLabel;

enum TaskStatus: string implements HasLabel
{
    use UseValueAsLabel;

    case Pending = 'pending';
    case InProgress = 'in_progress';
    case Completed = 'completed';
    case Cancelled = 'cancelled';
}
