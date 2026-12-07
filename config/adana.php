<?php

$baseUrl = rtrim((string) env('BASE_URL', env('APP_URL', 'http://127.0.0.1:8000')), '/');
$environment = (string) env('APP_ENV', 'production');
$demoAdminEmail = strtolower(trim((string) env('DEMO_ADMIN_EMAIL', 'admin.demo@example.com')));
$demoUserEmail = strtolower(trim((string) env('DEMO_USER_EMAIL', 'user.demo@example.com')));
$demoAdminPassword = (string) env('DEMO_ADMIN_PASSWORD', '');
$demoUserPassword = (string) env('DEMO_USER_PASSWORD', '');
$unsafeDemoPassword = static function (string $password): bool {
    if (strlen($password) < 10) {
        return true;
    }
    foreach (['CHANGE_THIS', 'DEMO_PASSWORD', 'PASSWORD_HERE'] as $placeholder) {
        if (str_contains(strtoupper($password), $placeholder)) {
            return true;
        }
    }
    return false;
};
$demoConfigReady = filter_var($demoAdminEmail, FILTER_VALIDATE_EMAIL)
    && filter_var($demoUserEmail, FILTER_VALIDATE_EMAIL)
    && !hash_equals($demoAdminEmail, $demoUserEmail)
    && !str_ends_with($demoAdminEmail, '@example.com')
    && !str_ends_with($demoUserEmail, '@example.com')
    && !$unsafeDemoPassword($demoAdminPassword)
    && !$unsafeDemoPassword($demoUserPassword)
    && !hash_equals($demoAdminPassword, $demoUserPassword);

return [
    'version' => '6.9.0',
    'constants' => [
        'APP_NAME' => (string) env('APP_NAME', 'Adana Wedding'),
        'APP_VERSION' => '7.4.0',
        'APP_BRAND_NAME' => (string) env('APP_BRAND_NAME', 'Adana Wedding'),
        'APP_BRAND_TAGLINE' => (string) env('APP_BRAND_TAGLINE', 'Invitations That Begin Your Forever'),
        'APP_BRAND_LOGO' => ltrim((string) env('APP_BRAND_LOGO', 'assets/images/adana-wedding-logo.webp'), '/'),
        'APP_BRAND_MARK' => ltrim((string) env('APP_BRAND_MARK', 'assets/images/adana-wedding-mark.webp'), '/'),
        'APP_BRAND_SOCIAL_IMAGE' => ltrim((string) env('APP_BRAND_SOCIAL_IMAGE', 'assets/images/brand-social-card.jpg'), '/'),
        'APP_EMAIL_LOGO' => ltrim((string) env('APP_EMAIL_LOGO', 'assets/images/adana-wedding-email-mark.png'), '/'),
        'APP_THEME_COLOR' => (string) env('APP_THEME_COLOR', '#b88a32'),
        'APP_ENV' => $environment,
        'APP_DEBUG' => (bool) env('APP_DEBUG', false),
        'BASE_URL' => $baseUrl,
        'APP_ENCRYPTION_KEY' => (string) env('APP_ENCRYPTION_KEY', env('APP_KEY', '')),
        'APP_TIMEZONE' => (string) env('APP_TIMEZONE', 'Asia/Makassar'),
        'DB_HOST' => (string) env('DB_HOST', '127.0.0.1'),
        'DB_PORT' => (int) env('DB_PORT', 3306),
        'DB_NAME' => (string) env('DB_NAME', env('DB_DATABASE', 'wedding_builder')),
        'DB_USER' => (string) env('DB_USER', env('DB_USERNAME', 'root')),
        'DB_PASS' => (string) env('DB_PASS', env('DB_PASSWORD', '')),
        'DB_CHARSET' => (string) env('DB_CHARSET', 'utf8mb4'),
        'TRUSTED_PROXY_HEADERS' => (bool) env('TRUSTED_PROXY_HEADERS', false),
        'FORCE_HTTPS' => (bool) env('FORCE_HTTPS', false),
        'SESSION_COOKIE_DOMAIN' => (string) env('SESSION_COOKIE_DOMAIN', ''),
        'SESSION_COOKIE_NAME' => (string) env('SESSION_COOKIE_NAME', 'ADANA_WEDDING_SESSID'),
        'SESSION_COOKIE_PATH' => (string) env('SESSION_COOKIE_PATH', '/'),
        'INSTALLER_ENABLED' => (bool) env('INSTALLER_ENABLED', $environment !== 'production'),
        'DEMO_MODE' => (bool) env('DEMO_MODE', false),
        'DEMO_ADMIN_EMAIL' => $demoAdminEmail,
        'DEMO_ADMIN_PASSWORD' => $demoAdminPassword,
        'DEMO_USER_EMAIL' => $demoUserEmail,
        'DEMO_USER_PASSWORD' => $demoUserPassword,
        'DEMO_CONFIG_READY' => $demoConfigReady,
        'MAIL_FROM_EMAIL' => (string) env('MAIL_FROM_EMAIL', 'noreply@example.com'),
        'MAIL_FROM_NAME' => (string) env('MAIL_FROM_NAME', 'Adana Wedding'),
        'MAIL_REPLY_TO' => (string) env('MAIL_REPLY_TO', env('MAIL_FROM_EMAIL', 'noreply@example.com')),
        'PASSWORD_RESET_TTL_MINUTES' => (int) env('PASSWORD_RESET_TTL_MINUTES', 30),
    ],
];
