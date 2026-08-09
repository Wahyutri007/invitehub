<?php
/** Central package capability enforcement. */

function package_entitlements(array $user): array
{
    $isAdmin = (($user['role'] ?? '') === 'super_admin');
    return [
        'premium_assets' => $isAdmin || !empty($user['allow_premium_assets']),
        'music' => $isAdmin || !empty($user['allow_music']),
        'gift' => $isAdmin || !empty($user['allow_gift']),
        'custom_slug' => $isAdmin || !empty($user['allow_custom_slug']),
        'max_gallery' => $isAdmin ? PHP_INT_MAX : max(0, (int)($user['max_gallery'] ?? 5)),
        'max_weddings' => $isAdmin ? -1 : (int)($user['max_weddings'] ?? 1),
        'max_storage_mb' => $isAdmin ? PHP_INT_MAX : max(1, (int)($user['max_storage_mb'] ?? 25)),
        'max_upload_mb' => $isAdmin ? PHP_INT_MAX : max(1, (int)($user['max_upload_mb'] ?? 8)),
    ];
}

function user_can_access_theme(array $user, ?array $theme): bool
{
    if (!$theme || ($theme['status'] ?? 'inactive') !== 'active') return false;
    if (empty($theme['is_premium'])) return true;
    return package_entitlements($user)['premium_assets'];
}

function find_allowed_theme(int $themeId, array $user): ?array
{
    if ($themeId < 1) return null;
    $stmt = db()->prepare('SELECT * FROM themes WHERE id=? LIMIT 1');
    $stmt->execute([$themeId]);
    $theme = $stmt->fetch() ?: null;
    return user_can_access_theme($user, $theme) ? $theme : null;
}

function default_free_theme(): ?array
{
    $stmt = db()->query("SELECT * FROM themes WHERE status='active' AND is_premium=0 ORDER BY id ASC LIMIT 1");
    return $stmt->fetch() ?: null;
}

function enforce_theme_id_for_user(int $themeId, array $user, ?int $fallbackThemeId = null): ?int
{
    $allowed = find_allowed_theme($themeId, $user);
    if ($allowed) return (int)$allowed['id'];
    if ($fallbackThemeId) {
        $fallback = find_allowed_theme($fallbackThemeId, $user);
        if ($fallback) return (int)$fallback['id'];
    }
    $free = default_free_theme();
    return $free ? (int)$free['id'] : null;
}

function wedding_runtime_entitlements(array $wedding): array
{
    $owner = find_user_with_package((int)($wedding['user_id'] ?? 0));
    $caps = package_entitlements($owner ?: []);
    return ['owner' => $owner ?: [], 'caps' => $caps];
}

function package_feature_label(array $user, string $feature): string
{
    $caps = package_entitlements($user);
    return !empty($caps[$feature]) ? 'aktif' : 'tidak tersedia pada paket saat ini';
}
