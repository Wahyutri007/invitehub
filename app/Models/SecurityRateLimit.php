<?php

namespace App\Models;

class SecurityRateLimit extends BaseModel
{
    protected $primaryKey = 'key_hash';

    public $incrementing = false;

    protected $keyType = 'string';
}
