<?php

namespace App\Models;

class PaymentSetting extends BaseModel
{
    protected function casts(): array
    {
        return [
            'midtrans_enabled' => 'boolean',
            'midtrans_last_test_at' => 'datetime',
        ];
    }
}
