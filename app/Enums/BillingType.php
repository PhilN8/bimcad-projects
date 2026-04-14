<?php

namespace App\Enums;

enum BillingType: string
{
    case Hourly = 'hourly';
    case Fixed = 'fixed';
}
