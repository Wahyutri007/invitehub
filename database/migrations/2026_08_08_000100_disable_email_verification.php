<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('mail_settings')) {
            DB::table('mail_settings')->updateOrInsert(
                ['id' => 1],
                [
                    'enabled' => 0,
                    'driver' => 'log',
                    'local_log_only' => 1,
                    'fallback_mail' => 0,
                    'verification_required' => 0,
                ],
            );
        }

        if (Schema::hasTable('users') && Schema::hasColumn('users', 'email_verified_at')) {
            DB::table('users')
                ->whereNull('email_verified_at')
                ->update(['email_verified_at' => DB::raw('CURRENT_TIMESTAMP')]);
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('mail_settings')) {
            DB::table('mail_settings')
                ->where('id', 1)
                ->update(['verification_required' => 1]);
        }
    }
};
