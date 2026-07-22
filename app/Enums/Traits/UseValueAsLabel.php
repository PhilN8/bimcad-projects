<?php

namespace App\Enums\Traits;

trait UseValueAsLabel
{
    public function getLabel(): string
    {
        return ucwords(str_replace('_', ' ', $this->value));
    }
}
