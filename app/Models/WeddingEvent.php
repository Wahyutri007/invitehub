<?php

namespace App\Models;

class WeddingEvent extends BaseModel
{
    protected function casts(): array
    {
        return ['event_date' => 'date'];
    }
}
