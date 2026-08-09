<?php

namespace App\Models;

class AppUpgradeRun extends BaseModel
{
    protected function casts(): array
    {
        return ['details_json' => 'array', 'finished_at' => 'datetime'];
    }
}
