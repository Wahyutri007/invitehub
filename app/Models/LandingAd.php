<?php

namespace App\Models;

class LandingAd extends BaseModel
{
    public $timestamps = true;

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'is_dismissible' => 'boolean',
            'start_at' => 'datetime',
            'end_at' => 'datetime',
        ];
    }
}
