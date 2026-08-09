<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\HasMany;

class Package extends BaseModel
{
    protected function casts(): array
    {
        return [
            'discount_start_at' => 'datetime',
            'discount_end_at' => 'datetime',
            'allow_music' => 'boolean',
            'allow_gift' => 'boolean',
            'allow_custom_slug' => 'boolean',
            'allow_premium_assets' => 'boolean',
        ];
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    public function billingOrders(): HasMany
    {
        return $this->hasMany(BillingOrder::class);
    }
}
