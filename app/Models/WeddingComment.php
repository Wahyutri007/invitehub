<?php

namespace App\Models;

class WeddingComment extends BaseModel
{
    protected function casts(): array
    {
        return ['is_visible' => 'boolean'];
    }
}
