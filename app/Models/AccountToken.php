<?php

namespace App\Models;

class AccountToken extends BaseModel
{
    protected function casts(): array
    {
        return ['expires_at' => 'datetime', 'used_at' => 'datetime'];
    }
}
