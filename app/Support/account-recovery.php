<?php
/**
 * Account recovery helpers — v5.9.0.
 * Token mentah hanya dikirim melalui email; database menyimpan SHA-256 hash.
 */

function account_schema_column_exists(string $table, string $column): bool
{
    $stmt = db()->prepare('SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=? AND COLUMN_NAME=?');
    $stmt->execute([$table, $column]);
    return (int)$stmt->fetchColumn() > 0;
}

function ensure_account_recovery_schema(): void
{
    if (!schema_write_allowed()) {
        throw new RuntimeException('Schema Account Recovery hanya boleh diperbarui melalui migration Laravel.');
    }
    $pdo = db();
    $hadVerifiedColumn = account_schema_column_exists('users', 'email_verified_at');

    if (!$hadVerifiedColumn) {
        $pdo->exec('ALTER TABLE users ADD COLUMN email_verified_at DATETIME DEFAULT NULL AFTER email');
    }
    if (!account_schema_column_exists('users', 'email_verification_sent_at')) {
        $pdo->exec('ALTER TABLE users ADD COLUMN email_verification_sent_at DATETIME DEFAULT NULL AFTER email_verified_at');
    }
    if (!account_schema_column_exists('users', 'password_changed_at')) {
        $pdo->exec('ALTER TABLE users ADD COLUMN password_changed_at DATETIME DEFAULT NULL AFTER password');
    }

    $pdo->exec("CREATE TABLE IF NOT EXISTS account_tokens (
        id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL,
        purpose VARCHAR(40) NOT NULL,
        token_hash CHAR(64) NOT NULL,
        expires_at DATETIME NOT NULL,
        used_at DATETIME DEFAULT NULL,
        request_ip VARCHAR(64) DEFAULT NULL,
        user_agent VARCHAR(500) DEFAULT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        UNIQUE KEY uq_account_token_hash (token_hash),
        KEY idx_account_tokens_lookup (purpose, token_hash, expires_at, used_at),
        KEY idx_account_tokens_user (user_id, purpose, created_at),
        CONSTRAINT fk_account_tokens_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

    $pdo->exec("CREATE TABLE IF NOT EXISTS mail_settings (
        id TINYINT UNSIGNED PRIMARY KEY,
        enabled TINYINT(1) NOT NULL DEFAULT 0,
        driver VARCHAR(20) NOT NULL DEFAULT 'log',
        local_log_only TINYINT(1) NOT NULL DEFAULT 1,
        from_email VARCHAR(190) DEFAULT NULL,
        from_name VARCHAR(160) DEFAULT NULL,
        reply_to VARCHAR(190) DEFAULT NULL,
        brand_name VARCHAR(160) DEFAULT 'Adana Wedding',
        product_name VARCHAR(160) DEFAULT 'Adana Wedding',
        smtp_host VARCHAR(190) DEFAULT NULL,
        smtp_port INT NOT NULL DEFAULT 587,
        smtp_secure VARCHAR(20) NOT NULL DEFAULT 'tls',
        smtp_user VARCHAR(190) DEFAULT NULL,
        smtp_pass_enc LONGTEXT DEFAULT NULL,
        smtp_auth TINYINT(1) NOT NULL DEFAULT 1,
        smtp_timeout INT NOT NULL DEFAULT 20,
        fallback_mail TINYINT(1) NOT NULL DEFAULT 0,
        verification_required TINYINT(1) NOT NULL DEFAULT 0,
        verification_ttl_hours INT NOT NULL DEFAULT 24,
        reset_ttl_minutes INT NOT NULL DEFAULT 30,
        updated_by INT DEFAULT NULL,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        CONSTRAINT fk_mail_settings_user FOREIGN KEY (updated_by) REFERENCES users(id) ON DELETE SET NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

    $pdo->exec("CREATE TABLE IF NOT EXISTS email_logs (
        id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        recipient_email VARCHAR(190) NOT NULL,
        recipient_name VARCHAR(160) DEFAULT NULL,
        subject VARCHAR(255) NOT NULL,
        template_key VARCHAR(80) NOT NULL DEFAULT 'general',
        driver VARCHAR(30) NOT NULL DEFAULT 'unknown',
        status VARCHAR(20) NOT NULL DEFAULT 'failed',
        error_message VARCHAR(1000) DEFAULT NULL,
        body_html LONGTEXT DEFAULT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        sent_at DATETIME DEFAULT NULL,
        KEY idx_email_logs_status (status, created_at),
        KEY idx_email_logs_recipient (recipient_email, created_at),
        KEY idx_email_logs_template (template_key, created_at)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

    $defaults = mail_default_settings();
    $stmt = $pdo->prepare("INSERT IGNORE INTO mail_settings
        (id,enabled,driver,local_log_only,from_email,from_name,reply_to,brand_name,product_name,smtp_host,smtp_port,smtp_secure,smtp_user,smtp_pass_enc,smtp_auth,smtp_timeout,fallback_mail,verification_required,verification_ttl_hours,reset_ttl_minutes)
        VALUES (1,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)");
    $smtpPassEnc = null;
    $stmt->execute([
        (int)$defaults['enabled'], $defaults['driver'], (int)$defaults['local_log_only'],
        $defaults['from_email'], $defaults['from_name'], $defaults['reply_to'],
        $defaults['brand_name'], $defaults['product_name'], $defaults['smtp_host'],
        (int)$defaults['smtp_port'], $defaults['smtp_secure'], $defaults['smtp_user'],
        $smtpPassEnc, (int)$defaults['smtp_auth'], (int)$defaults['smtp_timeout'],
        (int)$defaults['fallback_mail'], (int)$defaults['verification_required'],
        (int)$defaults['verification_ttl_hours'], (int)$defaults['reset_ttl_minutes'],
    ]);

    // Existing accounts predate email verification. Mark only those accounts once,
    // exactly when the column is first introduced, so repair runs never verify new users.
    if (!$hadVerifiedColumn) {
        $pdo->exec('UPDATE users SET email_verified_at=COALESCE(created_at,NOW()) WHERE email_verified_at IS NULL');
    }
}

function account_recovery_schema_ready(): bool
{
    return mail_schema_ready();
}


function account_token_hash(string $rawToken): string
{
    return hash('sha256', trim($rawToken));
}

function account_create_token(int $userId, string $purpose, int $ttlSeconds): string
{
    if ($purpose !== 'reset_password') {
        throw new InvalidArgumentException('Purpose token akun tidak didukung.');
    }
    $ttlSeconds = max(300, $ttlSeconds);
    $pdo = db();
    $pdo->beginTransaction();
    try {
        $expireOld = $pdo->prepare('UPDATE account_tokens SET used_at=NOW() WHERE user_id=? AND purpose=? AND used_at IS NULL');
        $expireOld->execute([$userId, $purpose]);
        $raw = bin2hex(random_bytes(32));
        $hash = account_token_hash($raw);
        $expires = date('Y-m-d H:i:s', time() + $ttlSeconds);
        $stmt = $pdo->prepare('INSERT INTO account_tokens (user_id,purpose,token_hash,expires_at,request_ip,user_agent) VALUES (?,?,?,?,?,?)');
        $stmt->execute([
            $userId,
            $purpose,
            $hash,
            $expires,
            client_ip_address(),
            substr((string)($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 500),
        ]);
        $pdo->commit();
        return $raw;
    } catch (Throwable $error) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        throw $error;
    }
}

function account_find_valid_token(string $rawToken, string $purpose): ?array
{
    $rawToken = trim($rawToken);
    if (!preg_match('/^[a-f0-9]{64}$/i', $rawToken)) return null;
    $stmt = db()->prepare("SELECT t.*, u.name, u.email, u.status, u.email_verified_at
        FROM account_tokens t JOIN users u ON u.id=t.user_id
        WHERE t.token_hash=? AND t.purpose=? AND t.used_at IS NULL AND t.expires_at>NOW()
        LIMIT 1");
    $stmt->execute([account_token_hash($rawToken), $purpose]);
    return $stmt->fetch() ?: null;
}

function account_mark_token_used(int $tokenId): void
{
    db()->prepare('UPDATE account_tokens SET used_at=NOW() WHERE id=? AND used_at IS NULL')->execute([$tokenId]);
}


function account_send_password_reset(array $user): array
{
    $ttlMinutes = max(5, (int)mail_setting('reset_ttl_minutes', 30));
    $token = account_create_token((int)$user['id'], 'reset_password', $ttlMinutes * 60);
    $url = base_url('auth/reset-password.php?token=' . rawurlencode($token));
    $html = build_reset_password_email_template((string)$user['name'], $url, $ttlMinutes . ' menit');
    $result = app_mail_send((string)$user['email'], (string)$user['name'], 'Reset password ' . brand_name(), $html, 'password_reset');
    activity_log('auth.password_reset.requested', 'Permintaan reset password dibuat.', (int)$user['id'], ['delivery_status' => $result['status'] ?? null]);
    return $result;
}

function account_reset_password(string $rawToken, string $password): ?array
{
    $token = account_find_valid_token($rawToken, 'reset_password');
    if (!$token) return null;
    $pdo = db();
    $pdo->beginTransaction();
    try {
        $stmt = $pdo->prepare('UPDATE users SET password=?, password_changed_at=NOW(), updated_at=NOW() WHERE id=?');
        $stmt->execute([password_hash($password, PASSWORD_DEFAULT), (int)$token['user_id']]);
        $pdo->prepare("UPDATE account_tokens SET used_at=NOW() WHERE user_id=? AND purpose='reset_password' AND used_at IS NULL")->execute([(int)$token['user_id']]);
        $pdo->commit();
    } catch (Throwable $error) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        throw $error;
    }
    rate_limit_clear('login', (string)$token['email']);
    rate_limit_clear('forgot_password', (string)$token['email']);
    activity_log('auth.password_reset.success', 'Password user berhasil direset.', (int)$token['user_id']);
    return $token;
}

function account_cleanup_tokens(): void
{
    try {
        db()->exec("DELETE FROM account_tokens WHERE expires_at < DATE_SUB(NOW(), INTERVAL 7 DAY) OR used_at < DATE_SUB(NOW(), INTERVAL 7 DAY)");
    } catch (Throwable $ignored) {}
}

function account_guard_public_auth_page(): void
{
    if (current_user()) app_redirect('dashboard/index.php');
}
