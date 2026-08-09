<?php

namespace App\Models;

class AppMigration extends BaseModel
{
    protected $primaryKey = 'migration_key';

    public $incrementing = false;

    protected $keyType = 'string';
}
