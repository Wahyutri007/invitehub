<?php
/**
 * Local account-recovery log helper.
 * Tidak membuka koneksi SMTP atau memakai fungsi mail().
 */

function mail_schema_ready(): bool
{
    try {
        $stmt = db()->query("SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME IN ('mail_settings','email_logs','account_tokens')");
        return (int)$stmt->fetchColumn() === 3
            && runtime_column_exists('users', 'email_verified_at')
            && runtime_column_exists('users', 'password_changed_at');
    } catch (Throwable $ignored) {
        return false;
    }
}

function mail_default_settings(): array
{
    return [
        'enabled' => 0,
        'driver' => 'log',
        'local_log_only' => 1,
        'from_email' => MAIL_FROM_EMAIL,
        'from_name' => MAIL_FROM_NAME,
        'reply_to' => MAIL_REPLY_TO,
        'brand_name' => APP_BRAND_NAME,
        'product_name' => APP_BRAND_NAME,
        'smtp_host' => '',
        'smtp_port' => 587,
        'smtp_secure' => 'none',
        'smtp_user' => '',
        'smtp_pass' => '',
        'smtp_auth' => 0,
        'smtp_timeout' => 5,
        'fallback_mail' => 0,
        'verification_required' => 0,
        'verification_ttl_hours' => 24,
        'reset_ttl_minutes' => max(5, PASSWORD_RESET_TTL_MINUTES),
    ];
}
function mail_settings(bool $fresh = false): array
{
    static $cache = null;
    if (!$fresh && is_array($cache)) return $cache;

    $settings = mail_default_settings();
    try {
        if (!mail_schema_ready()) return $cache = $settings;
        $row = db()->query('SELECT * FROM mail_settings WHERE id=1 LIMIT 1')->fetch();
        if (!$row) return $cache = $settings;
        foreach ($settings as $key => $value) {
            if (array_key_exists($key, $row) && $row[$key] !== null) $settings[$key] = $row[$key];
        }
    } catch (Throwable $ignored) {
        // Pemulihan akun tetap tersedia dengan konfigurasi lokal bawaan.
    }

    $settings['enabled'] = 0;
    $settings['driver'] = 'log';
    $settings['local_log_only'] = 1;
    $settings['fallback_mail'] = 0;
    $settings['verification_required'] = 0;
    return $cache = $settings;
}
function mail_setting(string $key, $default = null)
{
    $mail = mail_settings();
    return array_key_exists($key, $mail) ? $mail[$key] : $default;
}


function mail_local_log_only(): bool
{
    return true;
}

function mail_from_email(): string
{
    return (string)mail_setting('from_email', MAIL_FROM_EMAIL);
}

function mail_from_name(): string
{
    return (string)mail_setting('from_name', MAIL_FROM_NAME);
}

function mail_reply_to(): string
{
    return (string)mail_setting('reply_to', mail_from_email());
}


function mail_log_delivery(string $toEmail, string $toName, string $subject, string $htmlBody, string $templateKey, array $result): ?int
{
    try {
        if (!mail_schema_ready()) return null;
        $stmt = db()->prepare('INSERT INTO email_logs (recipient_email,recipient_name,subject,template_key,driver,status,error_message,body_html,created_at,sent_at) VALUES (?,?,?,?,?,?,?,?,NOW(),?)');
        $status = (string)($result['status'] ?? (($result['ok'] ?? false) ? 'sent' : 'failed'));
        $stmt->execute([
            strtolower(trim($toEmail)),
            $toName !== '' ? substr($toName, 0, 160) : null,
            substr($subject, 0, 255),
            substr($templateKey ?: 'general', 0, 80),
            substr((string)($result['driver'] ?? 'unknown'), 0, 30),
            in_array($status, ['sent', 'failed', 'logged'], true) ? $status : 'failed',
            !empty($result['error']) ? substr((string)$result['error'], 0, 1000) : null,
            $htmlBody,
            in_array($status, ['sent', 'logged'], true) ? date('Y-m-d H:i:s') : null,
        ]);
        return (int)db()->lastInsertId();
    } catch (Throwable $error) {
        error_log('Email log failed: ' . $error->getMessage());
        return null;
    }
}

function app_mail_send(string $toEmail, string $toName, string $subject, string $htmlBody, string $templateKey = 'general'): array
{
    $toEmail = strtolower(trim($toEmail));
    if (!filter_var($toEmail, FILTER_VALIDATE_EMAIL)) {
        $result = ['ok' => false, 'driver' => 'log', 'status' => 'failed', 'error' => 'Alamat email tujuan tidak valid.'];
        $result['log_id'] = mail_log_delivery($toEmail, $toName, $subject, $htmlBody, $templateKey, $result);
        return $result;
    }

    $result = ['ok' => true, 'driver' => 'log', 'status' => 'logged', 'error' => null, 'local_log_only' => true];
    $result['log_id'] = mail_log_delivery($toEmail, $toName, $subject, $htmlBody, $templateKey, $result);
    return $result;
}
function email_base_template(string $title, string $subtitle, string $contentHtml, string $buttonText = '', string $buttonUrl = '', string $badge = ''): string
{
    // Gunakan identitas resmi aplikasi secara konsisten. Nilai lama seperti
    // "Wedding Builder" yang mungkin tersimpan di database tidak lagi dipakai
    // pada footer atau header email transactional.
    $brandName = brand_name();
    $productName = brand_name();
    if ($badge === '') $badge = $brandName;
    $brandLogo = brand_email_logo_url();
    $appUrl = rtrim(BASE_URL, '/');
    $year = date('Y');
    $button = '';
    if ($buttonText !== '' && $buttonUrl !== '') {
        $safeUrl = safe_public_url($buttonUrl, true);
        if ($safeUrl !== '') {
            $button = '<tr><td align="center" style="padding:18px 0 22px;">'
                . '<a href="' . e($safeUrl) . '" style="display:inline-block;padding:13px 24px;background:#9a681f;color:#ffffff;font-size:14px;font-weight:700;text-decoration:none;border-radius:10px;">' . e($buttonText) . '</a>'
                . '</td></tr>';
        }
    }

    return '<!doctype html><html lang="id"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1.0"><title>' . e($title) . '</title></head>'
        . '<body style="margin:0;padding:0;background:#f8f3eb;font-family:Arial,Helvetica,sans-serif;color:#2e241c;">'
        . '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="width:100%;background:#f8f3eb;padding:32px 14px;"><tr><td align="center">'
        . '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="width:100%;max-width:580px;">'
        . '<tr><td style="padding:0 0 16px;">'
        . '<table role="presentation" cellpadding="0" cellspacing="0" border="0"><tr>'
        . '<td width="60" valign="middle" style="width:60px;padding-right:12px;">'
        . '<img src="' . e($brandLogo) . '" width="56" height="56" alt="' . e($brandName) . '" border="0" style="display:block;width:56px;height:56px;border:0;outline:none;text-decoration:none;object-fit:contain;">'
        . '</td><td valign="middle">'
        . '<div style="font-size:18px;font-weight:800;color:#2b1b12;line-height:1.25;">' . e($brandName) . '</div>'
        . '<div style="font-size:12px;color:#806b55;line-height:1.5;margin-top:3px;">' . e(brand_tagline()) . '</div>'
        . '</td></tr></table></td></tr>'
        . '<tr><td style="background:#ffffff;border:1px solid #ead8bd;border-radius:18px;overflow:hidden;box-shadow:0 10px 28px rgba(68,38,11,.08);">'
        . '<div style="height:5px;background:#9a681f;"></div>'
        . '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="width:100%;padding:30px 32px 26px;">'
        . '<tr><td style="padding-bottom:6px;"><div style="font-size:11px;font-weight:800;color:#9a681f;letter-spacing:.08em;text-transform:uppercase;">' . e($badge) . '</div></td></tr>'
        . '<tr><td style="padding-bottom:10px;"><h1 style="font-size:24px;line-height:1.25;margin:0;color:#2b1b12;">' . e($title) . '</h1></td></tr>'
        . '<tr><td style="padding-bottom:18px;"><p style="font-size:14px;color:#806b55;line-height:1.7;margin:0;">' . e($subtitle) . '</p></td></tr>'
        . '<tr><td style="font-size:14px;color:#4f4032;line-height:1.75;">' . $contentHtml . '</td></tr>'
        . $button
        . '<tr><td style="border-top:1px solid #ead8bd;padding-top:16px;"><p style="font-size:12px;color:#806b55;line-height:1.7;margin:0;">Email ini dikirim otomatis oleh ' . e($brandName) . '. Jika kamu tidak melakukan permintaan ini, abaikan email ini. Bantuan: <a style="color:#9a681f;text-decoration:none;" href="mailto:' . e(mail_reply_to()) . '">' . e(mail_reply_to()) . '</a>.</p></td></tr>'
        . '</table></td></tr>'
        . '<tr><td style="padding-top:16px;"><p style="font-size:11px;color:#806b55;line-height:1.6;margin:0;">&copy; ' . $year . ' ' . e($productName) . ' &middot; <a href="' . e($appUrl) . '" style="color:#806b55;text-decoration:none;">' . e($appUrl) . '</a></p></td></tr>'
        . '</table></td></tr></table></body></html>';
}


function build_reset_password_email_template(string $name, string $resetUrl, string $tokenExpiry = '30 menit'): string
{
    $brand = brand_name();
    $content = '<p>Halo <strong>' . e($name) . '</strong>, kami menerima permintaan reset password untuk akun ' . e($brand) . '.</p>'
        . '<p>Klik tombol di bawah untuk membuat password baru. Jangan bagikan link ini kepada siapa pun.</p>'
        . '<div style="background:#fff7ed;border:1px solid #fed7aa;border-radius:12px;padding:12px 14px;margin:18px 0;color:#9a3412;font-size:13px;">Link reset berlaku selama <strong>' . e($tokenExpiry) . '</strong> dan hanya dapat dipakai satu kali.</div>'
        . '<div style="background:#fffaf3;border:1px solid #ead8bd;border-radius:12px;padding:12px 14px;margin:18px 0;">'
        . '<div style="font-size:12px;color:#806b55;font-weight:700;margin-bottom:6px;">Tombol tidak berfungsi? Salin link ini:</div>'
        . '<div style="font-size:12px;color:#9a681f;word-break:break-all;font-family:monospace;">' . e($resetUrl) . '</div></div>';
    return email_base_template('Reset password ' . $brand, 'Gunakan link berikut untuk membuat password baru.', $content, 'Reset Password', $resetUrl, 'Pemulihan Akun');
}

