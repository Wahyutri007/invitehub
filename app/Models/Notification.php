<?php

namespace App\Models;

class Notification extends BaseModel
{
    protected function casts(): array
    {
        return ['is_read' => 'boolean', 'read_at' => 'datetime'];
    }
}
