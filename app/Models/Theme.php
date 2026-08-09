<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\HasMany;

class Theme extends BaseModel
{
    protected function casts(): array
    {
        return ['is_premium' => 'boolean'];
    }

    public function weddings(): HasMany
    {
        return $this->hasMany(Wedding::class);
    }
}
