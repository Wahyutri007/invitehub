<?php

namespace App\Models;

class MailSetting extends BaseModel
{
    protected function casts(): array
    {
        return [
            'enabled' => 'boolean',
            'local_log_only' => 'boolean',
            'smtp_auth' => 'boolean',
            'fallback_mail' => 'boolean',
            'verification_required' => 'boolean',
        ];
    }
}
