<?php

namespace App\Models;

class WeddingTemplate extends BaseModel
{
    public $timestamps = true;

    protected function casts(): array
    {
        return ['blocks_json' => 'array', 'is_premium' => 'boolean'];
    }
}
