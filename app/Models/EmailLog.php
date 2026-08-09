<?php

namespace App\Models;

class EmailLog extends BaseModel
{
    protected function casts(): array
    {
        return ['sent_at' => 'datetime'];
    }
}
