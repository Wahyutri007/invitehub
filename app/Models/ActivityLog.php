<?php

namespace App\Models;

class ActivityLog extends BaseModel
{
    protected function casts(): array
    {
        return ['metadata_json' => 'array'];
    }
}
