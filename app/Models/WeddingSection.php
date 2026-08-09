<?php

namespace App\Models;

class WeddingSection extends BaseModel
{
    public $timestamps = true;

    protected function casts(): array
    {
        return ['is_visible' => 'boolean', 'is_locked' => 'boolean', 'settings_json' => 'array'];
    }
}
