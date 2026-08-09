<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Wedding extends BaseModel
{
    public $timestamps = true;

    protected function casts(): array
    {
        return [
            'allow_indexing' => 'boolean',
            'published_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function theme(): BelongsTo
    {
        return $this->belongsTo(Theme::class);
    }

    public function sections(): HasMany
    {
        return $this->hasMany(WeddingSection::class);
    }

    public function blocks(): HasMany
    {
        return $this->hasMany(WeddingBlock::class);
    }

    public function guests(): HasMany
    {
        return $this->hasMany(WeddingGuest::class);
    }
}
