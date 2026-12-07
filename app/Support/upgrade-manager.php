<?php
/**
 * Adana Wedding Builder database upgrade manager.
 *
 * Important: migration runners are idempotent and intentionally are not wrapped
 * in one database transaction because MySQL/MariaDB DDL performs implicit commits.
 */

function upgrade_manager_bootstrap(): void
{
    $pdo = db();
    if ($pdo->inTransaction()) {
        throw new RuntimeException('Upgrade tidak dapat dimulai saat transaksi database lain masih aktif.');
    }

    $pdo->exec("CREATE TABLE IF NOT EXISTS app_migrations (
        migration_key VARCHAR(120) PRIMARY KEY,
        applied_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

    $pdo->exec("CREATE TABLE IF NOT EXISTS app_upgrade_runs (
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
}

function upgrade_table_exists(string $table): bool
{
    $stmt = db()->prepare('SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=?');
    $stmt->execute([$table]);
    return (int)$stmt->fetchColumn() > 0;
}

function upgrade_column_exists(string $table, string $column): bool
{
    $stmt = db()->prepare('SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=? AND COLUMN_NAME=?');
    $stmt->execute([$table, $column]);
    return (int)$stmt->fetchColumn() > 0;
}

function upgrade_index_exists(string $table, string $index): bool
{
    $stmt = db()->prepare('SELECT COUNT(*) FROM information_schema.STATISTICS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=? AND INDEX_NAME=?');
    $stmt->execute([$table, $index]);
    return (int)$stmt->fetchColumn() > 0;
}

function upgrade_migration_registry(): array
{
    return [
        'v4.4-visual-builder' => [
            'version' => '4.4.0',
            'title' => 'Visual Builder & block storage',
            'description' => 'Menyiapkan struktur section dan block untuk True Visual Builder.',
            'runner' => static function (): void {
                ensure_builder_schema();
                ensure_visual_builder_schema();
            },
            'health' => static fn(): bool => upgrade_table_exists('wedding_blocks'),
        ],
        'v4.5-media-manager' => [
            'version' => '4.5.0',
            'title' => 'Media Manager & quota',
            'description' => 'Menyiapkan tabel media dan kuota penyimpanan paket.',
            'runner' => static function (): void { ensure_media_schema(); },
            'health' => static fn(): bool => upgrade_table_exists('media_assets')
                && upgrade_column_exists('packages', 'max_storage_mb')
                && upgrade_column_exists('packages', 'max_upload_mb'),
        ],
        'v4.6-guest-rsvp-pro' => [
            'version' => '4.6.0',
            'title' => 'Guest & RSVP Pro',
            'description' => 'Menambahkan tracking tamu, pax, moderasi ucapan, dan keamanan RSVP.',
            'runner' => static function (): void { ensure_guest_rsvp_schema(); },
            'health' => static fn(): bool => upgrade_column_exists('wedding_guests', 'max_pax')
                && upgrade_column_exists('wedding_guests', 'visit_count')
                && upgrade_column_exists('wedding_rsvps', 'updated_at'),
        ],
        'v4.8-site-settings' => [
            'version' => '4.8.0',
            'title' => 'Landing settings',
            'description' => 'Menyiapkan pengaturan landing page dan konten syar’i.',
            'runner' => static function (): void { ensure_site_settings_schema(); },
            'health' => static fn(): bool => upgrade_table_exists('site_settings'),
        ],
        'v4.9-template-library' => [
            'version' => '4.9.0',
            'title' => 'Template Library',
            'description' => 'Menyiapkan penyimpanan template layout dan starter template.',
            'runner' => static function (): void { ensure_template_library_schema(); },
            'health' => static fn(): bool => upgrade_table_exists('wedding_templates'),
        ],
        'v4.9.1-template-design-fidelity' => [
            'version' => '4.9.1',
            'title' => 'Template Design Fidelity',
            'description' => 'Menyimpan jejak template, warna desain, dan tipe acara agar hasil pakai template sama dengan preview admin.',
            'runner' => static function (): void {
                ensure_template_library_schema();
                ensure_wedding_template_design_schema();
            },
            'health' => static fn(): bool => upgrade_column_exists('wedding_templates', 'event_type')
                && upgrade_column_exists('weddings', 'selected_template_id')
                && upgrade_column_exists('weddings', 'design_primary_color')
                && upgrade_column_exists('weddings', 'design_secondary_color'),
        ],
        'v5.0.1-package-discount' => [
            'version' => '5.0.1',
            'title' => 'Diskon & promotional pricing',
            'description' => 'Menambahkan harga promo, badge, dan periode diskon paket.',
            'runner' => static function (): void { ensure_package_discount_schema(); },
            'health' => static fn(): bool => upgrade_column_exists('packages', 'discount_type')
                && upgrade_column_exists('packages', 'discount_value')
                && upgrade_column_exists('packages', 'discount_start_at')
                && upgrade_column_exists('packages', 'discount_end_at'),
        ],
        'v5.1-internal-ads' => [
            'version' => '5.1.0',
            'title' => 'Internal Ads Manager',
            'description' => 'Menyiapkan banner dan iklan promosi internal Adana.',
            'runner' => static function (): void { ensure_landing_ads_schema(); },
            'health' => static fn(): bool => upgrade_table_exists('landing_ads'),
        ],
        'v5.3-billing-foundation' => [
            'version' => '5.3.0',
            'title' => 'Billing & subscription foundation',
            'description' => 'Menyiapkan invoice, pengaturan pembayaran, dan masa aktif paket user.',
            'runner' => static function (): void { ensure_billing_schema(); },
            'health' => static fn(): bool => upgrade_table_exists('payment_settings')
                && upgrade_table_exists('billing_orders')
                && upgrade_column_exists('users', 'package_started_at')
                && upgrade_column_exists('users', 'package_expires_at'),
        ],
        'v5.4-flexible-duration' => [
            'version' => '5.4.0',
            'title' => 'Flexible package duration',
            'description' => 'Menambahkan paket fixed days, wedding date + grace period, dan lifetime.',
            'runner' => static function (): void { ensure_billing_schema(); },
            'health' => static fn(): bool => upgrade_column_exists('packages', 'duration_type')
                && upgrade_column_exists('packages', 'duration_days')
                && upgrade_column_exists('packages', 'grace_days')
                && upgrade_column_exists('billing_orders', 'target_wedding_id')
                && upgrade_column_exists('billing_orders', 'target_wedding_date')
                && upgrade_column_exists('billing_orders', 'subscription_expires_at'),
        ],
        'v5.4.1-upgrade-center' => [
            'version' => '5.4.1',
            'title' => 'Admin Database Upgrade Center',
            'description' => 'Menambahkan riwayat upgrade dan pemeriksaan kesehatan database satu klik.',
            'runner' => static function (): void { upgrade_manager_bootstrap(); },
            'health' => static fn(): bool => upgrade_table_exists('app_migrations')
                && upgrade_table_exists('app_upgrade_runs'),
        ],
        'v5.5-notification-center' => [
            'version' => '5.5.0',
            'title' => 'Notification Center & billing workflow',
            'description' => 'Menambahkan notifikasi invoice, pembayaran, persetujuan, penolakan, dan pengingat paket.',
            'runner' => static function (): void { ensure_notification_schema(); },
            'health' => static fn(): bool => upgrade_table_exists('notifications')
                && upgrade_column_exists('notifications', 'dedupe_key')
                && upgrade_index_exists('notifications', 'uq_notifications_dedupe'),
        ],
        'v5.6-payment-gateway-foundation' => [
            'version' => '5.6.0',
            'title' => 'Payment Gateway Foundation',
            'description' => 'Menambahkan konfigurasi Midtrans terenkripsi, transaksi gateway, webhook, dan sinkronisasi status pembayaran.',
            'runner' => static function (): void { ensure_billing_schema(); },
            'health' => static fn(): bool => upgrade_table_exists('payment_gateway_events')
                && upgrade_column_exists('payment_settings', 'payment_mode')
                && upgrade_column_exists('payment_settings', 'midtrans_server_key_enc')
                && upgrade_column_exists('billing_orders', 'payment_provider')
                && upgrade_column_exists('billing_orders', 'gateway_transaction_id')
                && upgrade_index_exists('payment_gateway_events', 'uq_gateway_event_hash'),
        ],
        'v5.7-share-center' => [
            'version' => '5.7.0',
            'title' => 'SEO, Publish & Share Center',
            'description' => 'Menambahkan metadata sosial, pesan share, publish checklist, dan statistik kanal berbagi.',
            'runner' => static function (): void { ensure_share_center_schema(); },
            'health' => static fn(): bool => upgrade_table_exists('wedding_share_events')
                && upgrade_column_exists('weddings', 'seo_title')
                && upgrade_column_exists('weddings', 'seo_description')
                && upgrade_column_exists('weddings', 'social_image')
                && upgrade_column_exists('weddings', 'share_message')
                && upgrade_column_exists('weddings', 'allow_indexing'),
        ],
        'v5.8-production-security' => [
            'version' => '5.8.0',
            'title' => 'Production Security & Privacy Foundation',
            'description' => 'Memusatkan entitlement, privasi undangan, rate limit database, audit log, URL cleanup, dan konfigurasi produksi.',
            'runner' => static function (): void { ensure_production_security_schema(); },
            'health' => static fn(): bool => upgrade_table_exists('security_rate_limits')
                && upgrade_column_exists('packages', 'allow_premium_assets')
                && upgrade_column_exists('weddings', 'access_mode')
                && upgrade_column_exists('weddings', 'access_pin_hash')
                && upgrade_column_exists('activity_logs', 'metadata_json'),
        ],
        'v5.9-account-verification-recovery' => [
            'version' => '5.9.0',
            'title' => 'Account Verification & Recovery',
            'description' => 'Menambahkan log pemulihan akun, token sekali pakai, dan reset password.',
            'runner' => static function (): void { ensure_account_recovery_schema(); },
            'health' => static fn(): bool => upgrade_table_exists('mail_settings')
                && upgrade_table_exists('email_logs')
                && upgrade_table_exists('account_tokens')
                && upgrade_column_exists('users', 'email_verified_at')
                && upgrade_column_exists('users', 'password_changed_at'),
        ],
        'v6.8-payout-disbursement' => [
            'version' => '6.8.0',
            'title' => 'Payout & Pencairan Dana (Midtrans Iris)',
            'description' => 'Menambahkan saldo user, buku besar saldo, rekening tujuan, pengajuan pencairan, disbursement Iris, dan log webhook payout.',
            'runner' => static function (): void { ensure_payout_schema(); },
            'health' => static fn(): bool => upgrade_table_exists('payout_settings')
                && upgrade_table_exists('payout_accounts')
                && upgrade_table_exists('payout_balances')
                && upgrade_table_exists('payout_ledger')
                && upgrade_table_exists('payout_requests')
                && upgrade_table_exists('payout_events')
                && upgrade_index_exists('payout_events', 'uq_payout_event_hash'),
        ],
    ];
}

function upgrade_applied_keys(): array
{
    upgrade_manager_bootstrap();
    $rows = db()->query('SELECT migration_key, applied_at FROM app_migrations ORDER BY applied_at ASC')->fetchAll();
    $result = [];
    foreach ($rows as $row) {
        $result[(string)$row['migration_key']] = (string)$row['applied_at'];
    }
    return $result;
}

function upgrade_migration_states(): array
{
    $applied = upgrade_applied_keys();
    $states = [];
    foreach (upgrade_migration_registry() as $key => $migration) {
        $healthy = false;
        $error = null;
        try {
            $healthy = (bool)($migration['health'])();
        } catch (Throwable $e) {
            $error = $e->getMessage();
        }
        $states[$key] = array_merge($migration, [
            'key' => $key,
            'recorded' => isset($applied[$key]),
            'applied_at' => $applied[$key] ?? null,
            'healthy' => $healthy,
            'error' => $error,
            'status' => $healthy ? 'ready' : (isset($applied[$key]) ? 'repair' : 'pending'),
        ]);
    }
    return $states;
}

function upgrade_mark_applied(string $key): void
{
    $stmt = db()->prepare('INSERT INTO app_migrations (migration_key, applied_at) VALUES (?, NOW()) ON DUPLICATE KEY UPDATE applied_at=VALUES(applied_at)');
    $stmt->execute([$key]);
}

function upgrade_database_health_report(): array
{
    $checks = [
        ['label' => 'Tabel users', 'ok' => upgrade_table_exists('users')],
        ['label' => 'Tabel weddings', 'ok' => upgrade_table_exists('weddings')],
        ['label' => 'Visual blocks', 'ok' => upgrade_table_exists('wedding_blocks')],
        ['label' => 'Media assets', 'ok' => upgrade_table_exists('media_assets')],
        ['label' => 'Guest tracking', 'ok' => upgrade_column_exists('wedding_guests', 'visit_count')],
        ['label' => 'Template library', 'ok' => upgrade_table_exists('wedding_templates')],
        ['label' => 'Template design fidelity', 'ok' => upgrade_column_exists('wedding_templates', 'event_type') && upgrade_column_exists('weddings', 'design_primary_color')],
        ['label' => 'Landing ads', 'ok' => upgrade_table_exists('landing_ads')],
        ['label' => 'Billing orders', 'ok' => upgrade_table_exists('billing_orders')],
        ['label' => 'Flexible duration', 'ok' => upgrade_column_exists('packages', 'duration_type')],
        ['label' => 'Target wedding billing', 'ok' => upgrade_column_exists('billing_orders', 'target_wedding_date')],
        ['label' => 'Upgrade history', 'ok' => upgrade_table_exists('app_upgrade_runs')],
        ['label' => 'Notification Center', 'ok' => upgrade_table_exists('notifications')],
        ['label' => 'Payment Gateway settings', 'ok' => upgrade_column_exists('payment_settings', 'midtrans_server_key_enc')],
        ['label' => 'Gateway transaction fields', 'ok' => upgrade_column_exists('billing_orders', 'gateway_transaction_id')],
        ['label' => 'Gateway event log', 'ok' => upgrade_table_exists('payment_gateway_events')],
        ['label' => 'SEO & Share Center', 'ok' => upgrade_table_exists('wedding_share_events') && upgrade_column_exists('weddings', 'seo_title')],
        ['label' => 'Package entitlement engine', 'ok' => upgrade_column_exists('packages', 'allow_premium_assets')],
        ['label' => 'Privacy & PIN mode', 'ok' => upgrade_column_exists('weddings', 'access_mode') && upgrade_column_exists('weddings', 'access_pin_hash')],
        ['label' => 'Database rate limit', 'ok' => upgrade_table_exists('security_rate_limits')],
        ['label' => 'Activity audit metadata', 'ok' => upgrade_column_exists('activity_logs', 'metadata_json')],
        ['label' => 'Account Verification & Recovery', 'ok' => upgrade_table_exists('account_tokens') && upgrade_column_exists('users', 'email_verified_at')],
        ['label' => 'Account Recovery Logs', 'ok' => upgrade_table_exists('mail_settings') && upgrade_table_exists('email_logs')],
    ];
    $passed = count(array_filter($checks, static fn($item) => $item['ok']));
    return [
        'checks' => $checks,
        'passed' => $passed,
        'total' => count($checks),
        'healthy' => $passed === count($checks),
    ];
}

function run_database_upgrades(int $actorId, bool $repairAll = false): array
{
    upgrade_manager_bootstrap();
    $pdo = db();
    $lockName = 'adana_wedding_builder_database_upgrade';
    $lockStmt = $pdo->prepare('SELECT GET_LOCK(?, 10)');
    $lockStmt->execute([$lockName]);
    if ((int)$lockStmt->fetchColumn() !== 1) {
        throw new RuntimeException('Upgrade lain sedang berjalan. Tunggu beberapa detik lalu coba lagi.');
    }

    $runStmt = $pdo->prepare("INSERT INTO app_upgrade_runs (app_version, started_by, status) VALUES (?, ?, 'running')");
    $runStmt->execute([APP_VERSION, $actorId ?: null]);
    $runId = (int)$pdo->lastInsertId();

    $appliedCount = 0;
    $skippedCount = 0;
    $details = [];
    $failedKey = null;

    set_schema_write_allowed(true);
    try {
        $states = upgrade_migration_states();
        foreach (upgrade_migration_registry() as $key => $migration) {
            $state = $states[$key] ?? null;
            $shouldRun = $repairAll || !$state || !$state['healthy'] || !$state['recorded'];
            if (!$shouldRun) {
                $skippedCount++;
                $details[] = ['key' => $key, 'status' => 'skipped'];
                continue;
            }

            $failedKey = $key;
            ($migration['runner'])();
            if (!(bool)($migration['health'])()) {
                throw new RuntimeException('Pemeriksaan pasca-upgrade gagal untuk ' . $migration['title'] . '.');
            }
            upgrade_mark_applied($key);
            $appliedCount++;
            $details[] = ['key' => $key, 'status' => 'applied'];
            $failedKey = null;
        }

        $health = upgrade_database_health_report();
        if (!$health['healthy']) {
            throw new RuntimeException('Sebagian pemeriksaan kesehatan database masih gagal setelah upgrade.');
        }

        $finish = $pdo->prepare("UPDATE app_upgrade_runs SET status='success', applied_count=?, skipped_count=?, details_json=?, finished_at=NOW() WHERE id=?");
        $finish->execute([$appliedCount, $skippedCount, json_encode($details, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), $runId]);

        return [
            'run_id' => $runId,
            'applied' => $appliedCount,
            'skipped' => $skippedCount,
            'health' => $health,
        ];
    } catch (Throwable $e) {
        $reference = log_private_error('database-upgrade', $e);
        $details[] = ['key' => $failedKey, 'status' => 'failed', 'reference' => $reference];
        $finish = $pdo->prepare("UPDATE app_upgrade_runs SET status='failed', applied_count=?, skipped_count=?, failed_key=?, details_json=?, finished_at=NOW() WHERE id=?");
        $finish->execute([$appliedCount, $skippedCount, $failedKey, json_encode($details, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), $runId]);
        throw new RuntimeException('Upgrade database gagal. Referensi log: ' . $reference);
    } finally {
        set_schema_write_allowed(false);
        try {
            $release = $pdo->prepare('SELECT RELEASE_LOCK(?)');
            $release->execute([$lockName]);
        } catch (Throwable $ignored) {
            // The connection will release the lock automatically when it closes.
        }
    }
}

function upgrade_recent_runs(int $limit = 10): array
{
    upgrade_manager_bootstrap();
    $limit = max(1, min(50, $limit));
    return db()->query('SELECT r.*, u.name AS actor_name FROM app_upgrade_runs r LEFT JOIN users u ON u.id=r.started_by ORDER BY r.id DESC LIMIT ' . $limit)->fetchAll();
}
