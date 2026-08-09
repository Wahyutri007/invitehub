<?php

namespace App\Models;

class BillingOrder extends BaseModel
{
    public $timestamps = true;

    protected function casts(): array
    {
        return [
            'target_wedding_date' => 'date',
            'subscription_expires_at' => 'datetime',
            'gateway_paid_at' => 'datetime',
            'last_gateway_check_at' => 'datetime',
            'expires_at' => 'datetime',
            'paid_at' => 'datetime',
            'verified_at' => 'datetime',
        ];
    }
}
