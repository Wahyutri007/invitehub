<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Full Adana Wedding schema migrated from the original Adana Wedding package.
     *
     * This migration intentionally owns the custom users table, so Laravel's
     * default users/cache/jobs migrations are archived under database/archive.
     */
    public function up(): void
    {
        if (DB::getDriverName() !== 'mysql') {
            throw new RuntimeException('Adana Wedding schema requires MySQL or MariaDB. Set DB_CONNECTION=mysql before running migrate.');
        }

        Schema::disableForeignKeyConstraints();

        foreach ($this->sqlStatements(database_path('schema/adana.sql')) as $statement) {
            DB::unprepared($statement);
        }

        DB::unprepared("CREATE TABLE IF NOT EXISTS app_migrations (
            migration_key VARCHAR(120) PRIMARY KEY,
            applied_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

        DB::unprepared("CREATE TABLE IF NOT EXISTS app_upgrade_runs (
            id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            app_version VARCHAR(40) NOT NULL,
            started_by INT DEFAULT NULL,
            status ENUM('running','success','failed') NOT NULL DEFAULT 'running',
            applied_count INT NOT NULL DEFAULT 0,
            skipped_count INT NOT NULL DEFAULT 0,
            failed_key VARCHAR(120) DEFAULT NULL,
            details_json LONGTEXT DEFAULT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            finished_at DATETIME DEFAULT NULL,
            KEY idx_upgrade_status (status, created_at),
            KEY idx_upgrade_actor (started_by, created_at)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

        foreach ($this->upgradeKeys() as $key) {
            DB::table('app_migrations')->updateOrInsert(
                ['migration_key' => $key],
                ['applied_at' => DB::raw('CURRENT_TIMESTAMP')]
            );
        }

        Schema::enableForeignKeyConstraints();
    }

    public function down(): void
    {
        if (DB::getDriverName() !== 'mysql') {
            throw new RuntimeException('Adana Wedding schema requires MySQL or MariaDB.');
        }

        Schema::disableForeignKeyConstraints();

        foreach ($this->dropOrder() as $table) {
            DB::statement("DROP TABLE IF EXISTS `{$table}`");
        }

        Schema::enableForeignKeyConstraints();
    }

    /**
     * @return array<int, string>
     */
    private function sqlStatements(string $path): array
    {
        if (!is_file($path)) {
            throw new RuntimeException('Schema file not found: ' . $path);
        }

        $sql = file_get_contents($path);
        if ($sql === false) {
            throw new RuntimeException('Unable to read schema file: ' . $path);
        }

        $sql = preg_replace('/^\xEF\xBB\xBF/', '', $sql) ?? $sql;
        $sql = preg_replace('/^\s*--.*$/m', '', $sql) ?? $sql;

        return array_values(array_filter(array_map('trim', explode(';', $sql)), static fn (string $statement): bool => $statement !== ''));
    }

    /**
     * @return array<int, string>
     */
    private function upgradeKeys(): array
    {
        return [
            'v4.4-visual-builder',
            'v4.5-media-manager',
            'v4.6-guest-rsvp-pro',
            'v4.8-site-settings',
            'v4.9-template-library',
            'v5.0.1-package-discount',
            'v5.1-internal-ads',
            'v5.3-billing-foundation',
            'v5.4-flexible-duration',
            'v5.4.1-upgrade-center',
            'v5.5-notification-center',
            'v5.6-payment-gateway-foundation',
            'v5.7-share-center',
            'v5.8-production-security',
            'v5.9-account-verification-recovery',
        ];
    }

    /**
     * Child tables first, then parent tables, to keep rollback clean.
     *
     * @return array<int, string>
     */
    private function dropOrder(): array
    {
        return [
            'notifications',
            'wedding_share_events',
            'landing_ads',
            'site_settings',
            'wedding_templates',
            'payment_gateway_events',
            'billing_orders',
            'payment_settings',
            'wedding_comments',
            'wedding_rsvps',
            'wedding_guests',
            'wedding_gifts',
            'wedding_galleries',
            'wedding_events',
            'media_assets',
            'wedding_blocks',
            'wedding_sections',
            'weddings',
            'email_logs',
            'mail_settings',
            'account_tokens',
            'activity_logs',
            'security_rate_limits',
            'app_upgrade_runs',
            'app_migrations',
            'users',
            'themes',
            'packages',
        ];
    }
};