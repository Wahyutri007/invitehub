<?php

namespace App\Models;

class PaymentGatewayEvent extends BaseModel
{
    protected function casts(): array
    {
        return ['signature_valid' => 'boolean', 'processed' => 'boolean', 'payload_json' => 'array'];
    }
}
