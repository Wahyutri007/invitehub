<?php
/**
 * Security helpers for v5.8.0.
 * This file intentionally contains no schema mutation. Database tables are
 * created only from the Upgrade System migration runner.
 */

function request_is_https(): bool
{
    if (!empty($_SERVER['HTTPS']) && strtolower((string)$_SERVER['HTTPS']) !== 'off') {
        return true;
    }
    if (TRUSTED_PROXY_HEADERS) {
        $forwarded = strtolower(trim(explode(',', (string)($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? ''))[0] ?? ''));
        if ($forwarded === 'https') return true;
        if ((string)($_SERVER['HTTP_X_FORWARDED_SSL'] ?? '') === 'on') return true;
    }
    return false;
}

function client_ip_address(): string
{
    if (TRUSTED_PROXY_HEADERS) {
        $forwarded = trim(explode(',', (string)($_SERVER['HTTP_X_FORWARDED_FOR'] ?? ''))[0] ?? '');
        if ($forwarded !== '' && filter_var($forwarded, FILTER_VALIDATE_IP)) return $forwarded;
    }
    $ip = (string)($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0');
    return filter_var($ip, FILTER_VALIDATE_IP) ? $ip : '0.0.0.0';
}

function send_public_security_headers(bool $allowFrame = false): void
{
    if (headers_sent()) return;
    header('X-Content-Type-Options: nosniff');
    header('Referrer-Policy: strict-origin-when-cross-origin');
    header('Permissions-Policy: camera=(), microphone=(), geolocation=(), payment=()');
    header('Cross-Origin-Opener-Policy: same-origin-allow-popups');
    if (!$allowFrame) header('X-Frame-Options: SAMEORIGIN');
    if (FORCE_HTTPS && request_is_https()) {
        header('Strict-Transport-Security: max-age=31536000; includeSubDomains');
    }
}

function safe_public_url(?string $url, bool $allowRelative = true, bool $allowAnchor = false): string
{
    $url = trim((string)$url);
    if ($url === '') return '';
    if (preg_match('/[\x00-\x1F\x7F]/', $url)) return '';

    if ($allowAnchor && str_starts_with($url, '#')) {
        return preg_match('/^#[A-Za-z][A-Za-z0-9_\-:.]*$/', $url) ? $url : '';
    }

    if ($allowRelative && str_starts_with($url, '/')) {
        if (str_starts_with($url, '//')) return '';
        return $url;
    }

    $parts = parse_url($url);
    if ($parts === false) return '';
    $scheme = strtolower((string)($parts['scheme'] ?? ''));
    if (!in_array($scheme, ['http', 'https'], true)) return '';
    if (empty($parts['host'])) return '';
    if (!empty($_SERVER['HTTP_HOST']) && !isset($parts['user']) && !isset($parts['pass'])) {
        $configured = parse_url(BASE_URL);
        $configuredHost = strtolower((string) ($configured['host'] ?? ''));
        $localHosts = ['localhost', '127.0.0.1', '::1'];
        $applicationHosts = in_array($configuredHost, $localHosts, true) ? $localHosts : [$configuredHost];
        $configuredPort = $configured['port'] ?? (($configured['scheme'] ?? '') === 'https' ? 443 : 80);
        $urlPort = $parts['port'] ?? ($scheme === 'https' ? 443 : 80);
        $basePath = rtrim((string) ($configured['path'] ?? ''), '/');
        $assetPath = (string) ($parts['path'] ?? '');
        if (in_array(strtolower($parts['host']), $applicationHosts, true) && $urlPort === $configuredPort && str_starts_with($assetPath, $basePath . '/')) {
            $assetPath = substr($assetPath, strlen($basePath));
            if (preg_match('#^/(assets|uploads)/#', $assetPath)) {
                return base_url($assetPath) . (isset($parts['query']) ? '?' . $parts['query'] : '') . (isset($parts['fragment']) ? '#' . $parts['fragment'] : '');
            }
        }
    }
    return $url;
}

function safe_contact_url(?string $url, array $allowedSchemes = ['mailto', 'tel']): string
{
    $url = trim((string)$url);
    if ($url === '' || preg_match('/[\x00-\x1F\x7F]/', $url)) return '';
    $scheme = strtolower((string)(parse_url($url, PHP_URL_SCHEME) ?: ''));
    return in_array($scheme, $allowedSchemes, true) ? $url : '';
}

function normalize_public_url_input(?string $url, bool $allowRelative = true): ?string
{
    $url = trim((string)$url);
    if ($url === '') return null;
    $safe = safe_public_url($url, $allowRelative);
    return $safe !== '' ? $safe : null;
}

function password_policy_errors(string $password): array
{
    $errors = [];
    if (strlen($password) < 10) $errors[] = 'minimal 10 karakter';
    if (!preg_match('/[A-Z]/', $password)) $errors[] = 'minimal satu huruf besar';
    if (!preg_match('/[a-z]/', $password)) $errors[] = 'minimal satu huruf kecil';
    if (!preg_match('/\d/', $password)) $errors[] = 'minimal satu angka';
    return $errors;
}

function activity_log(string $action, string $description = '', ?int $userId = null, array $metadata = [], ?string $entityType = null, ?int $entityId = null): void
{
    try {
        $stmt = db()->prepare('INSERT INTO activity_logs (user_id, action, description, entity_type, entity_id, ip_address, user_agent, metadata_json) VALUES (?,?,?,?,?,?,?,?)');
        $stmt->execute([
            $userId,
            substr($action, 0, 160),
            $description !== '' ? $description : null,
            $entityType ? substr($entityType, 0, 80) : null,
            $entityId,
            client_ip_address(),
            substr((string)($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 500),
            $metadata ? json_encode($metadata, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) : null,
        ]);
    } catch (Throwable $ignored) {
        // Logging must never break the primary action.
    }
}

function rate_limit_identity(string $scope, string $subject = ''): string
{
    $base = $scope . '|' . client_ip_address() . '|' . strtolower(trim($subject));
    return hash('sha256', $base);
}

/**
 * Returns [allowed => bool, retry_after => int, remaining => int].
 */
function rate_limit_consume(string $scope, string $subject, int $limit, int $windowSeconds): array
{
    $limit = max(1, $limit);
    $windowSeconds = max(10, $windowSeconds);
    $keyHash = rate_limit_identity($scope, $subject);
    $now = time();

    try {
        $pdo = db();
        $pdo->beginTransaction();
        $insert = $pdo->prepare('INSERT IGNORE INTO security_rate_limits (key_hash, scope, hit_count, window_started_at, updated_at) VALUES (?,?,0,NOW(),NOW())');
        $insert->execute([$keyHash, substr($scope, 0, 80)]);
        $select = $pdo->prepare('SELECT * FROM security_rate_limits WHERE key_hash=? FOR UPDATE');
        $select->execute([$keyHash]);
        $row = $select->fetch() ?: [];
        $windowStart = strtotime((string)($row['window_started_at'] ?? 'now')) ?: $now;
        $hits = (int)($row['hit_count'] ?? 0);
        $blockedUntil = !empty($row['blocked_until']) ? (strtotime((string)$row['blocked_until']) ?: 0) : 0;

        if ($blockedUntil > $now) {
            $pdo->commit();
            return ['allowed' => false, 'retry_after' => $blockedUntil - $now, 'remaining' => 0];
        }

        if (($now - $windowStart) >= $windowSeconds) {
            $windowStart = $now;
            $hits = 0;
        }

        $hits++;
        $allowed = $hits <= $limit;
        $blockUntilValue = null;
        if (!$allowed) {
            $blockUntilValue = date('Y-m-d H:i:s', $windowStart + $windowSeconds);
        }
        $update = $pdo->prepare('UPDATE security_rate_limits SET hit_count=?, window_started_at=?, blocked_until=?, updated_at=NOW() WHERE key_hash=?');
        $update->execute([$hits, date('Y-m-d H:i:s', $windowStart), $blockUntilValue, $keyHash]);
        $pdo->commit();

        return [
            'allowed' => $allowed,
            'retry_after' => $allowed ? 0 : max(1, ($windowStart + $windowSeconds) - $now),
            'remaining' => max(0, $limit - $hits),
        ];
    } catch (Throwable $error) {
        if (isset($pdo) && $pdo instanceof PDO && $pdo->inTransaction()) $pdo->rollBack();
        // Safe session fallback if the upgrade has not yet created the table.
        $sessionKey = 'rl_' . substr($keyHash, 0, 24);
        $state = $_SESSION[$sessionKey] ?? ['start' => $now, 'hits' => 0];
        if (($now - (int)$state['start']) >= $windowSeconds) $state = ['start' => $now, 'hits' => 0];
        $state['hits']++;
        $_SESSION[$sessionKey] = $state;
        $allowed = (int)$state['hits'] <= $limit;
        return ['allowed' => $allowed, 'retry_after' => $allowed ? 0 : max(1, $windowSeconds - ($now - (int)$state['start'])), 'remaining' => max(0, $limit - (int)$state['hits'])];
    }
}

function rate_limit_cleanup(): void
{
    try {
        db()->exec("DELETE FROM security_rate_limits WHERE updated_at < DATE_SUB(NOW(), INTERVAL 2 DAY)");
    } catch (Throwable $ignored) {
    }
}

function timing_safe_dummy_password_check(string $password): void
{
    static $dummyHash = '$2y$10$wW1wGYcO8zIR3L/y5Q4wKeNA3NzoNcsAL8QzL1Enkm9CYH3zpi2jS';
    password_verify($password, $dummyHash);
}

function normalize_wedding_access_mode(?string $mode): string
{
    return in_array($mode, ['public', 'guest_only', 'pin'], true) ? (string)$mode : 'public';
}

function wedding_pin_session_key(int $weddingId): string
{
    return 'wedding_pin_unlocked_' . $weddingId;
}

function wedding_pin_is_unlocked(int $weddingId): bool
{
    return !empty($_SESSION[wedding_pin_session_key($weddingId)]);
}

function mark_wedding_pin_unlocked(int $weddingId): void
{
    $_SESSION[wedding_pin_session_key($weddingId)] = time();
}

function rate_limit_clear(string $scope, string $subject): void
{
    $keyHash = rate_limit_identity($scope, $subject);
    try {
        db()->prepare('DELETE FROM security_rate_limits WHERE key_hash=?')->execute([$keyHash]);
    } catch (Throwable $ignored) {
        unset($_SESSION['rl_' . substr($keyHash, 0, 24)]);
    }
}
