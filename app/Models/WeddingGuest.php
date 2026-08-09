<?php

namespace App\Models;

class WeddingGuest extends BaseModel
{
    public $timestamps = true;

    protected function casts(): array
    {
        return [
            'is_invited' => 'boolean',
            'sent_at' => 'datetime',
            'first_viewed_at' => 'datetime',
            'last_viewed_at' => 'datetime',
        ];
    }
}
