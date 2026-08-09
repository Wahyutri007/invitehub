<?php

namespace App\Models;

class WeddingBlock extends BaseModel
{
    public $timestamps = true;

    protected function casts(): array
    {
        return ['content_json' => 'array', 'style_json' => 'array', 'is_visible' => 'boolean'];
    }
}
