<?php
function send_private_page_headers(): void
{
    if (headers_sent()) return;
    header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
    header('Pragma: no-cache');
    header('X-Robots-Tag: noindex, nofollow, noarchive');
    send_public_security_headers(false);
    header('Referrer-Policy: same-origin');
}

function log_private_error(string $context, Throwable $error): string
{
    $reference = strtoupper(substr(preg_replace('/[^A-Z0-9]/i', '', $context), 0, 8)) . '-' . date('Ymd-His') . '-' . substr(bin2hex(random_bytes(4)), 0, 8);
    error_log($reference . ' ' . $context . ': ' . $error->getMessage() . ' in ' . $error->getFile() . ':' . $error->getLine());
    return $reference;
}

if (!function_exists('e')) {
    function e($value): string
    {
        return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
    }
}

function adana_public_path(string $path = ''): string
{
    $path = ltrim(str_replace('\\', '/', $path), '/');
    $root = function_exists('public_path') ? public_path() : dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . 'public';
    return rtrim($root, DIRECTORY_SEPARATOR . '/') . ($path === '' ? '' : DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $path));
}
function base_url(string $path = ''): string
{
    $base = rtrim(BASE_URL, '/');
    if (!empty($_SERVER['HTTP_HOST']) && app()->bound('request')) {
        $request = app('request');
        $scheme = $request->getScheme();
        $proxyIsTrusted = TRUSTED_PROXY_HEADERS || in_array($request->server->get('REMOTE_ADDR'), ['127.0.0.1', '::1'], true);
        $forwardedScheme = strtolower(trim(explode(',', (string) $request->header('X-Forwarded-Proto', ''))[0]));
        if ($proxyIsTrusted && $forwardedScheme === 'https') $scheme = 'https';
        $base = $scheme . '://' . $request->getHttpHost() . rtrim((string) parse_url(BASE_URL, PHP_URL_PATH), '/');
    }
    return $base . '/' . ltrim($path, '/');
}

function brand_name(): string
{
    $settings = runtime_brand_settings();
    return $settings['brand_name'] !== '' ? $settings['brand_name'] : (APP_BRAND_NAME !== '' ? APP_BRAND_NAME : APP_NAME);
}

function brand_tagline(): string
{
    return runtime_brand_settings()['brand_tagline'] ?: APP_BRAND_TAGLINE;
}

function brand_logo_url(): string
{
    return base_url(runtime_brand_settings()['brand_logo'] ?: APP_BRAND_LOGO);
}

function brand_mark_url(): string
{
    return base_url(runtime_brand_settings()['brand_mark'] ?: APP_BRAND_MARK);
}

function brand_social_image_url(): string
{
    return base_url(runtime_brand_settings()['brand_social_image'] ?: APP_BRAND_SOCIAL_IMAGE);
}

function brand_email_logo_url(): string
{
    return base_url(runtime_brand_settings()['brand_email_logo'] ?: APP_EMAIL_LOGO);
}

function brand_theme_color(): string
{
    return runtime_brand_settings()['brand_theme_color'] ?: APP_THEME_COLOR;
}

function runtime_brand_settings(): array
{
    static $settings = null;
    if (is_array($settings)) return $settings;
    $settings = [
        'brand_name' => APP_BRAND_NAME,
        'brand_tagline' => APP_BRAND_TAGLINE,
        'brand_theme_color' => APP_THEME_COLOR,
        'brand_logo' => APP_BRAND_LOGO,
        'brand_mark' => APP_BRAND_MARK,
        'brand_social_image' => APP_BRAND_SOCIAL_IMAGE,
        'brand_email_logo' => APP_EMAIL_LOGO,
        'brand_support_whatsapp' => '',
        'brand_footer_text' => '',
    ];
    try {
        $keys = array_keys($settings);
        $placeholders = implode(',', array_fill(0, count($keys), '?'));
        $stmt = db()->prepare("SELECT setting_key,setting_value FROM site_settings WHERE setting_key IN ($placeholders)");
        $stmt->execute($keys);
        foreach ($stmt->fetchAll() as $row) $settings[(string)$row['setting_key']] = trim((string)($row['setting_value'] ?? ''));
    } catch (Throwable $ignored) {}
    return $settings;
}

function brand_asset_exists(string $relativePath): bool
{
    $relativePath = ltrim(str_replace('\\', '/', $relativePath), '/');
    if ($relativePath === '' || str_contains($relativePath, '..')) return false;
    return is_file(adana_public_path($relativePath));
}

function deployment_profile(): array
{
    $brand = runtime_brand_settings();
    $baseHost = (string)(parse_url(BASE_URL, PHP_URL_HOST) ?: '');
    $basePath = (string)(parse_url(BASE_URL, PHP_URL_PATH) ?: '/');
    $isHttps = strtolower((string)(parse_url(BASE_URL, PHP_URL_SCHEME) ?: '')) === 'https';
    $isLocal = in_array($baseHost, ['localhost', '127.0.0.1', '::1'], true);
    return [
        'environment' => APP_ENV,
        'base_url' => BASE_URL,
        'host' => $baseHost,
        'path' => $basePath === '' ? '/' : $basePath,
        'https' => $isHttps,
        'local' => $isLocal,
        'logo_ready' => brand_asset_exists($brand['brand_logo']),
        'mark_ready' => brand_asset_exists($brand['brand_mark']),
        'social_ready' => brand_asset_exists($brand['brand_social_image']),
        'email_logo_ready' => brand_asset_exists($brand['brand_email_logo']),
        'production_target' => BASE_URL,
    ];
}

function app_redirect(string $path): void
{
    throw new \Illuminate\Http\Exceptions\HttpResponseException(
        redirect()->away(base_url($path))
    );
}

function flash(string $type, string $message): void
{
    $_SESSION['flash'][] = ['type' => $type, 'message' => $message];
}

function get_flashes(): array
{
    $items = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $items;
}

function app_csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function app_csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(app_csrf_token()) . '">';
}

function verify_csrf(): void
{
    $token = $_POST['csrf_token'] ?? '';
    if (!$token || !hash_equals($_SESSION['csrf_token'] ?? '', $token)) {
        http_response_code(419);
        finish_response('CSRF token tidak valid. Silakan refresh halaman lalu coba lagi.');
    }
    demo_guard_protected_mutation();
}

function demo_account_role(?array $user = null): ?string
{
    if (!DEMO_MODE) return null;
    $user = $user ?: current_user();
    $email = strtolower(trim((string)($user['email'] ?? '')));
    if ($email !== '' && hash_equals(DEMO_ADMIN_EMAIL, $email)) return 'admin';
    if ($email !== '' && hash_equals(DEMO_USER_EMAIL, $email)) return 'user';
    return null;
}

function demo_guard_protected_mutation(): void
{
    if (!DEMO_MODE || empty($_SESSION['user_id']) || demo_account_role() !== 'admin') return;
    $path = str_replace('\\', '/', (string)(parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH) ?: ''));
    $protected = [
        '/dashboard/admin/', '/auth/reset-password.php', '/auth/forgot-password.php',
    ];
    foreach ($protected as $needle) {
        if (str_contains($path, $needle)) {
            http_response_code(403);
            finish_response('Mode demo: perubahan pengaturan Super Admin dinonaktifkan untuk melindungi situs demo.');
        }
    }
}

function post(string $key, $default = '')
{
    return $_POST[$key] ?? $default;
}

function getv(string $key, $default = '')
{
    return $_GET[$key] ?? $default;
}

function schema_write_allowed(): bool
{
    return !empty($GLOBALS['APP_SCHEMA_WRITE_ALLOWED']);
}

function set_schema_write_allowed(bool $allowed): void
{
    $GLOBALS['APP_SCHEMA_WRITE_ALLOWED'] = $allowed;
}


function slugify(string $text): string
{
    $text = strtolower(trim($text));
    $text = preg_replace('/[^a-z0-9]+/i', '-', $text);
    $text = trim($text, '-');
    return $text ?: 'undangan-' . date('YmdHis');
}

function make_unique_slug(string $table, string $slug, ?int $ignoreId = null): string
{
    $base = slugify($slug);
    $candidate = $base;
    $i = 2;
    while (true) {
        $sql = "SELECT id FROM {$table} WHERE slug = ?";
        $params = [$candidate];
        if ($ignoreId) {
            $sql .= ' AND id != ?';
            $params[] = $ignoreId;
        }
        $stmt = db()->prepare($sql . ' LIMIT 1');
        $stmt->execute($params);
        if (!$stmt->fetch()) {
            return $candidate;
        }
        $candidate = $base . '-' . $i;
        $i++;
    }
}


function runtime_column_exists(string $table, string $column): bool
{
    static $cache = [];
    $key = $table . '.' . $column;
    if (array_key_exists($key, $cache)) return $cache[$key];
    try {
        $stmt = db()->prepare('SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=? AND COLUMN_NAME=?');
        $stmt->execute([$table, $column]);
        return $cache[$key] = ((int)$stmt->fetchColumn() > 0);
    } catch (Throwable $e) {
        return $cache[$key] = false;
    }
}

function user_package_select_sql(): string
{
    $premium = runtime_column_exists('packages', 'allow_premium_assets')
        ? 'p.allow_premium_assets'
        : "CASE WHEN COALESCE(p.price,0)>0 THEN 1 ELSE 0 END AS allow_premium_assets";
    return 'SELECT u.*, p.name AS package_name, p.slug AS package_slug, p.price AS package_price, p.duration_type AS package_duration_type, p.duration_days AS package_duration_days, p.grace_days AS package_grace_days, p.max_weddings, p.max_gallery, p.allow_music, p.allow_gift, p.allow_custom_slug, ' . $premium . ', p.max_storage_mb, p.max_upload_mb FROM users u LEFT JOIN packages p ON p.id = u.package_id WHERE u.id = ? LIMIT 1';
}

function current_user(): ?array
{
    if (empty($_SESSION['user_id'])) {
        return null;
    }
    $stmt = db()->prepare(user_package_select_sql());
    $stmt->execute([$_SESSION['user_id']]);
    $user = $stmt->fetch();
    if (!$user) {
        unset($_SESSION['user_id'], $_SESSION['auth_password_version']);
        return null;
    }
    $passwordVersion = (string)($user['password_changed_at'] ?? '');
    if ($passwordVersion !== '') {
        $sessionVersion = (string)($_SESSION['auth_password_version'] ?? '');
        if ($sessionVersion === '' || !hash_equals($passwordVersion, $sessionVersion)) {
            unset($_SESSION['user_id'], $_SESSION['auth_password_version']);
            return null;
        }
    }
    if (billing_downgrade_if_expired($user)) {
        $stmt->execute([$_SESSION['user_id']]);
        $user = $stmt->fetch() ?: $user;
    }
    return $user;
}


function find_user_with_package(int $userId): ?array
{
    if ($userId < 1) return null;
    $stmt = db()->prepare(user_package_select_sql());
    $stmt->execute([$userId]);
    $user = $stmt->fetch() ?: null;
    if ($user && billing_downgrade_if_expired($user)) {
        $stmt->execute([$userId]);
        $user = $stmt->fetch() ?: $user;
    }
    return $user;
}

function wedding_policy_user(array $wedding, ?array $actor = null): array
{
    $actor = $actor ?: current_user();
    if ($actor && (int)($wedding['user_id'] ?? 0) === (int)$actor['id']) {
        return $actor;
    }
    $owner = find_user_with_package((int)($wedding['user_id'] ?? 0));
    return $owner ?: ($actor ?: []);
}

function admin_is_assisting_wedding(array $wedding, ?array $actor = null): bool
{
    $actor = $actor ?: current_user();
    return is_super_admin($actor) && $actor && (int)($wedding['user_id'] ?? 0) !== (int)$actor['id'];
}

function render_admin_assist_notice(array $wedding, ?array $actor = null): void
{
    if (!admin_is_assisting_wedding($wedding, $actor)) return;
    ?>
    <section class="privacy-scope-banner admin-assist-banner" role="status">
      <div>
        <strong>Mode Bantuan Super Admin</strong>
        <p>Anda sedang mengelola undangan milik <b><?= e($wedding['owner_name'] ?? 'user lain') ?></b>. Data dan kuota media tetap dicatat atas nama pemilik undangan.</p>
      </div>
      <a class="btn btn-outline" href="<?= e(base_url('dashboard/weddings/index.php?scope=all')) ?>">Kembali ke Semua Undangan</a>
    </section>
    <?php
}

function require_login(): void
{
    $user = current_user();
    if (!$user) {
        app_redirect('auth/login.php');
    }
    if (($user['status'] ?? '') !== 'active') {
        $message = ($user['status'] ?? '') === 'pending'
            ? 'Akun Anda masih menunggu aktivasi Super Admin.'
            : 'Akun Anda sedang dinonaktifkan oleh Super Admin.';
        unset($_SESSION['user_id']);
        session_regenerate_id(true);
        flash('danger', $message);
        app_redirect('auth/login.php');
    }

}

function is_super_admin(?array $user = null): bool
{
    $user = $user ?: current_user();
    return $user && $user['role'] === 'super_admin';
}

function require_super_admin(): void
{
    require_login();
    if (!is_super_admin()) {
        http_response_code(403);
        finish_response('Akses ditolak. Halaman ini hanya untuk Super Admin.');
    }
}

function public_wedding_url(string $slug, ?string $guestSlug = null): string
{
    $url = base_url('u/' . rawurlencode($slug));
    if ($guestSlug) {
        $url .= '?to=' . rawurlencode($guestSlug);
    }
    return $url;
}

function preview_wedding_url(string $slug, ?string $guestSlug = null): string
{
    $params = ['preview' => '1'];
    if ($guestSlug) {
        $params['to'] = $guestSlug;
    }
    return base_url('u/' . rawurlencode($slug)) . '?' . http_build_query($params);
}

function can_preview_wedding(array $wedding, ?array $user = null): bool
{
    $user = $user ?: current_user();
    if (!$user || ($user['status'] ?? '') !== 'active') {
        return false;
    }
    return is_super_admin($user) || (int)$wedding['user_id'] === (int)$user['id'];
}

function user_wedding_count(int $userId): int
{
    $stmt = db()->prepare('SELECT COUNT(*) FROM weddings WHERE user_id = ?');
    $stmt->execute([$userId]);
    return (int)$stmt->fetchColumn();
}

function can_create_wedding(array $user): bool
{
    if (is_super_admin($user)) {
        return true;
    }
    $max = (int)($user['max_weddings'] ?? 1);
    if ($max < 0) {
        return true;
    }
    return user_wedding_count((int)$user['id']) < $max;
}

function find_wedding_for_current_user(int $id): ?array
{
    $user = current_user();
    if (!$user) return null;
    if (is_super_admin($user)) {
        $stmt = db()->prepare('SELECT w.*, u.name AS owner_name, u.email AS owner_email, t.name AS theme_name, t.slug AS theme_slug FROM weddings w LEFT JOIN users u ON u.id = w.user_id LEFT JOIN themes t ON t.id = w.theme_id WHERE w.id = ? LIMIT 1');
        $stmt->execute([$id]);
    } else {
        $stmt = db()->prepare('SELECT w.*, u.name AS owner_name, u.email AS owner_email, t.name AS theme_name, t.slug AS theme_slug FROM weddings w LEFT JOIN users u ON u.id = w.user_id LEFT JOIN themes t ON t.id = w.theme_id WHERE w.id = ? AND w.user_id = ? LIMIT 1');
        $stmt->execute([$id, $user['id']]);
    }
    return $stmt->fetch() ?: null;
}


function find_wedding_owned_by_current_user(int $id): ?array
{
    $user = current_user();
    if (!$user) return null;
    $stmt = db()->prepare('SELECT w.*, u.name AS owner_name, u.email AS owner_email, t.name AS theme_name, t.slug AS theme_slug FROM weddings w LEFT JOIN users u ON u.id = w.user_id LEFT JOIN themes t ON t.id = w.theme_id WHERE w.id = ? AND w.user_id = ? LIMIT 1');
    $stmt->execute([$id, $user['id']]);
    return $stmt->fetch() ?: null;
}

function is_wedding_owner(array $wedding, ?array $user = null): bool
{
    $user = $user ?: current_user();
    return $user && (int)($wedding['user_id'] ?? 0) === (int)$user['id'];
}

function requested_wedding_scope(?array $user = null): string
{
    $user = $user ?: current_user();
    $scope = strtolower(trim((string)($_GET['scope'] ?? 'mine')));
    if ($scope === 'all' && !is_super_admin($user)) {
        return 'forbidden';
    }
    return $scope === 'all' ? 'all' : 'mine';
}


function invitation_type_catalog(): array
{
    $types = config('invitation-builder.types', []);
    return is_array($types) && $types ? $types : ['general' => ['label' => 'Undangan Umum', 'uses_secondary' => false]];
}

function normalize_invitation_type(string $value): string
{
    $value = slugify($value);
    return isset(invitation_type_catalog()[$value]) ? $value : 'general';
}

function invitation_profile(array $invitation): array
{
    $type = normalize_invitation_type((string)($invitation['invitation_type'] ?? 'wedding'));
    $config = invitation_type_catalog()[$type];
    $meta = decode_builder_json($invitation['invitation_meta'] ?? '');
    $primaryName = trim((string)($meta['primary_name'] ?? $invitation['bride_name'] ?? ''));
    $secondaryName = trim((string)($meta['secondary_name'] ?? ''));
    if ($secondaryName === '' && !array_key_exists('secondary_name', $meta)) {
        $legacySecondary = trim((string)($invitation['groom_name'] ?? ''));
        if ($legacySecondary !== $primaryName) $secondaryName = $legacySecondary;
    }
    $primaryDisplay = trim((string)($invitation['bride_nickname'] ?? '')) ?: $primaryName;
    $secondaryDisplay = trim((string)($invitation['groom_nickname'] ?? '')) ?: $secondaryName;
    if ($secondaryDisplay === $primaryDisplay) $secondaryDisplay = '';
    $displayNames = $primaryDisplay;
    if ($secondaryDisplay !== '') $displayNames .= ' & ' . $secondaryDisplay;
    return array_merge($config, [
        'key' => $type,
        'primary_name' => $primaryName,
        'secondary_name' => $secondaryName,
        'primary_display' => $primaryDisplay,
        'secondary_display' => $secondaryDisplay,
        'display_names' => $displayNames,
    ]);
}

function template_sample_invitation(array $template): array
{
    $eventType = normalize_invitation_type((string)($template['event_type'] ?? 'general'));
    $typeConfig = invitation_type_catalog()[$eventType];
    $samplePrimary = trim((string)($typeConfig['sample_primary'] ?? 'Nama Acara')) ?: 'Nama Acara';
    $sampleSecondary = trim((string)($typeConfig['sample_secondary'] ?? ''));
    $defaultTitle = trim((string)($typeConfig['default_title'] ?? ''));
    if ($defaultTitle === '') $defaultTitle = trim((string)($template['name'] ?? 'Undangan Acara')) ?: 'Undangan Acara';

    return [
        'title' => $defaultTitle,
        'invitation_type' => $eventType,
        'invitation_meta' => json_encode([
            'primary_name' => $samplePrimary,
            'secondary_name' => $sampleSecondary,
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
        'bride_name' => $samplePrimary,
        'groom_name' => $sampleSecondary,
        'bride_nickname' => $samplePrimary,
        'groom_nickname' => $sampleSecondary,
        'quote' => trim((string)($typeConfig['cover_subtitle'] ?? '')),
    ];
}

function wedding_template_design_color(?string $color): ?string
{
    $color = trim((string)$color);
    return preg_match('/^#[0-9a-fA-F]{6}$/', $color) ? $color : null;
}

function wedding_template_design_columns_ready(): bool
{
    try {
        $stmt = db()->prepare("SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='weddings' AND COLUMN_NAME IN ('selected_template_id','design_primary_color','design_secondary_color')");
        $stmt->execute();
        return (int)$stmt->fetchColumn() === 3;
    } catch (Throwable $error) {
        return false;
    }
}

function ensure_wedding_template_design_schema(): void
{
    if (!schema_write_allowed()) return;
    static $done = false;
    if ($done) return;
    $pdo = db();
    if ($pdo->inTransaction()) return;

    $columns = [
        'selected_template_id' => "ALTER TABLE weddings ADD COLUMN selected_template_id INT DEFAULT NULL AFTER theme_id",
        'design_primary_color' => "ALTER TABLE weddings ADD COLUMN design_primary_color VARCHAR(20) DEFAULT NULL AFTER selected_template_id",
        'design_secondary_color' => "ALTER TABLE weddings ADD COLUMN design_secondary_color VARCHAR(20) DEFAULT NULL AFTER design_primary_color",
    ];
    foreach ($columns as $column => $sql) {
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='weddings' AND COLUMN_NAME=?");
        $stmt->execute([$column]);
        if ((int)$stmt->fetchColumn() === 0) $pdo->exec($sql);
    }

    if (wedding_template_design_columns_ready()) {
        $idx = $pdo->prepare("SELECT COUNT(*) FROM information_schema.STATISTICS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='weddings' AND INDEX_NAME='idx_weddings_selected_template'");
        $idx->execute();
        if ((int)$idx->fetchColumn() === 0) $pdo->exec('ALTER TABLE weddings ADD KEY idx_weddings_selected_template (selected_template_id)');
    }
    $done = true;
}

function wedding_template_cover_image(array $template, array $blocks = []): string
{
    $blocks = $blocks ?: normalize_visual_blocks(is_array($template['blocks'] ?? null) ? $template['blocks'] : decode_builder_json($template['blocks_json'] ?? '[]'));
    foreach ($blocks as $block) {
        if (($block['type'] ?? '') !== 'cover') continue;
        $style = is_array($block['style'] ?? null) ? $block['style'] : [];
        $cover = safe_public_url((string)($style['backgroundImage'] ?? ''), true);
        if ($cover !== '') return $cover;
    }
    return safe_public_url((string)($template['preview_image'] ?? ''), true);
}

function wedding_apply_block_palette(array $wedding, array $blocks): array
{
    $designPrimary = wedding_template_design_color((string)($wedding['design_primary_color'] ?? ''));
    $designSecondary = wedding_template_design_color((string)($wedding['design_secondary_color'] ?? ''));
    $blockPrimary = null;
    $blockSecondary = null;

    foreach ($blocks as $block) {
        $style = is_array($block['style'] ?? null) ? $block['style'] : [];
        if ($blockPrimary === null) $blockPrimary = wedding_template_design_color((string)($style['accentColor'] ?? ''));
        if ($blockSecondary === null && ($block['block_type'] ?? $block['type'] ?? '') !== 'cover') {
            $blockSecondary = wedding_template_design_color((string)($style['backgroundColor'] ?? ''));
        }
        if ($blockPrimary !== null && $blockSecondary !== null) break;
    }

    if ($designPrimary !== null) $wedding['primary_color'] = $designPrimary;
    elseif ($blockPrimary !== null) $wedding['primary_color'] = $blockPrimary;

    if ($designSecondary !== null) $wedding['secondary_color'] = $designSecondary;
    elseif ($blockSecondary !== null) $wedding['secondary_color'] = $blockSecondary;

    return $wedding;
}
function builder_decoration_catalog(): array
{
    $catalog = [];
    foreach ((array)config('invitation-builder.decoration_assets', []) as $key => $asset) {
        if (!is_array($asset) || empty($asset['asset'])) continue;
        $catalog[] = [
            'id' => preg_replace('/[^a-z0-9_-]/i', '', (string)$key),
            'name' => trim((string)($asset['name'] ?? 'Ornamen')) ?: 'Ornamen',
            'category_label' => trim((string)($asset['category_label'] ?? 'Dekorasi')) ?: 'Dekorasi',
            'url' => base_url(ltrim((string)$asset['asset'], '/')),
            'defaults' => ['x' => 50, 'y' => 50, 'width' => 42, 'opacity' => 1, 'rotation' => 0, 'animation' => 'none', 'effect' => 'none', 'zIndex' => 2],
        ];
    }
    return array_slice($catalog, 0, 50);
}
function builder_frame_catalog(): array
{
    $families = [
        ['Floral', 'Bunga', '#b76e79'],
        ['Batik', 'Nusantara', '#8a5a2b'],
        ['Geometris', 'Modern', '#315f72'],
        ['Art Deco', 'Klasik', '#a97822'],
        ['Keraton', 'Klasik', '#795548'],
        ['Garis', 'Minimal', '#4f5963'],
        ['Arabesque', 'Islami', '#3f765f'],
        ['Tenun', 'Nusantara', '#a1493f'],
        ['Konfeti', 'Perayaan', '#b33f70'],
        ['Kontemporer', 'Modern', '#365d85'],
    ];
    $variants = ['Embun', 'Pagi', 'Senja', 'Malam', 'Emas', 'Mutiara', 'Perak', 'Zamrud', 'Safir', 'Kristal'];
    $catalog = [];
    foreach ($families as $familyIndex => [$family, $category, $color]) {
        foreach ($variants as $variantIndex => $variant) {
            $number = ($familyIndex * count($variants)) + $variantIndex + 1;
            $catalog[] = [
                'id' => 'frame-' . str_pad((string)$number, 2, '0', STR_PAD_LEFT),
                'name' => $family . ' ' . $variant,
                'category_label' => $category,
                'color' => $color,
                'number' => $number,
            ];
        }
    }
    return $catalog;
}

function builder_opening_catalog(): array
{
    $families = [
        ['Naik Lembut', 'Fade'],
        ['Turun Anggun', 'Fade'],
        ['Masuk Kiri', 'Slide'],
        ['Masuk Kanan', 'Slide'],
        ['Zoom Fokus', 'Zoom'],
        ['Putar Halus', 'Rotate'],
        ['Kabut Terbuka', 'Blur'],
        ['Lipat Perspektif', 'Flip'],
        ['Tirai Terbuka', 'Reveal'],
        ['Pantul Ceria', 'Bounce'],
    ];
    $variants = ['Satu', 'Dua', 'Tiga', 'Empat', 'Lima', 'Enam', 'Tujuh', 'Delapan', 'Sembilan', 'Sepuluh'];
    $catalog = [];
    foreach ($families as $familyIndex => [$family, $category]) {
        foreach ($variants as $variantIndex => $variant) {
            $number = ($familyIndex * count($variants)) + $variantIndex + 1;
            $catalog[] = [
                'id' => 'opening-' . str_pad((string)$number, 2, '0', STR_PAD_LEFT),
                'name' => $family . ' ' . $variant,
                'category_label' => $category,
                'duration' => round(0.8 + ($variantIndex * 0.22) + ($familyIndex * 0.04), 2),
                'number' => $number,
            ];
        }
    }
    return $catalog;
}

function builder_section_motion_catalog(): array
{
    $families = [
        ['Fade Naik', 'Lembut', 'fade-up'], ['Fade Turun', 'Lembut', 'fade-down'],
        ['Masuk Kiri', 'Arah', 'slide-left'], ['Masuk Kanan', 'Arah', 'slide-right'],
        ['Zoom Fokus', 'Fokus', 'zoom'], ['Blur Reveal', 'Fokus', 'blur'],
        ['Flip Elegan', '3D', 'flip'], ['Tirai Terbuka', 'Reveal', 'curtain'],
        ['Melayang', 'Ambient', 'float'], ['Scale Sinematik', 'Sinematik', 'scale'],
    ];
    $variants = ['Halus', 'Natural', 'Tegas', 'Dramatis', 'Sinematik'];
    $catalog = [];
    foreach ($families as $familyIndex => [$label, $category, $family]) {
        foreach ($variants as $variantIndex => $variant) {
            $number = ($familyIndex * count($variants)) + $variantIndex + 1;
            $catalog[] = [
                'id' => 'section-motion-' . str_pad((string)$number, 3, '0', STR_PAD_LEFT),
                'name' => $label . ' ' . $variant,
                'category_label' => $category,
                'family' => $family,
                'intensity' => $variantIndex + 1,
                'duration' => round(.58 + ($variantIndex * .16) + (($familyIndex % 3) * .08), 2),
                'number' => $number,
            ];
        }
    }
    return $catalog;
}

function normalize_builder_section_motion(array $style): array
{
    $catalog = [];
    foreach (builder_section_motion_catalog() as $motion) $catalog[(string)$motion['id']] = $motion;
    $preset = (string)($style['cinematicMotion'] ?? 'section-motion-002');
    if ($preset === 'none') {
        return ['cinematicMotion' => 'none', 'cinematicFamily' => 'none', 'cinematicIntensity' => 1,
            'cinematicDuration' => .25, 'cinematicDelay' => 0, 'cinematicParallax' => 0];
    }
    $motion = $catalog[$preset] ?? reset($catalog);
    return [
        'cinematicMotion' => (string)$motion['id'],
        'cinematicFamily' => (string)$motion['family'],
        'cinematicIntensity' => (int)$motion['intensity'],
        'cinematicDuration' => (float)max(.25, min(4, (float)($style['cinematicDuration'] ?? $motion['duration']))),
        'cinematicDelay' => (float)max(0, min(4, (float)($style['cinematicDelay'] ?? 0))),
        'cinematicParallax' => (float)max(0, min(40, (float)($style['cinematicParallax'] ?? 0))),
    ];
}

function builder_slide_transition_catalog(): array
{
    $families = [
        ['Rumah Gadang', 'Nusantara', 'rumah-gadang'],
        ['Awan', 'Lembut', 'awan'],
        ['Batik Kawung', 'Batik', 'batik-kawung'],
        ['Batik Parang', 'Batik', 'batik-parang'],
        ['Gunungan', 'Tradisi', 'gunungan'],
        ['Tirai', 'Elegan', 'tirai'],
        ['Gelombang', 'Alam', 'gelombang'],
        ['Kelopak', 'Floral', 'kelopak'],
        ['Geometris', 'Modern', 'geometris'],
        ['Cahaya', 'Sinematik', 'cahaya'],
    ];
    $variants = [
        ['Halus', 'center', 1.18], ['Ringkas', 'left', .94], ['Tenang', 'right', 1.48],
        ['Dari Kiri', 'left', 1.22], ['Dari Kanan', 'right', 1.22],
        ['Dari Atas', 'up', 1.28], ['Dari Bawah', 'down', 1.28],
        ['Mendekat', 'in', 1.34], ['Menjauh', 'out', 1.34], ['Dramatis', 'center', 1.68],
    ];
    $catalog = [];
    foreach ($families as $familyIndex => [$label, $category, $family]) {
        foreach ($variants as $variantIndex => [$variant, $direction, $duration]) {
            $number = ($familyIndex * count($variants)) + $variantIndex + 1;
            $catalog[] = [
                'id' => 'slide-transition-' . str_pad((string)$number, 3, '0', STR_PAD_LEFT),
                'name' => $label . ' ' . $variant,
                'family_label' => $label,
                'category_label' => $category,
                'family' => $family,
                'variant' => $variantIndex + 1,
                'direction' => $direction,
                'duration' => round($duration + (($familyIndex % 3) * .04), 2),
                'number' => $number,
            ];
        }
    }
    return $catalog;
}

function normalize_builder_slide_transition(array $style): array
{
    $catalog = [];
    foreach (builder_slide_transition_catalog() as $transition) $catalog[(string)$transition['id']] = $transition;
    $preset = (string)($style['slideTransition'] ?? 'none');
    if ($preset === 'none' || !isset($catalog[$preset])) {
        return [
            'slideTransition' => 'none',
            'slideTransitionFamily' => 'none',
            'slideTransitionVariant' => 0,
            'slideTransitionDirection' => 'center',
            'slideTransitionDuration' => 1.18,
        ];
    }
    $transition = $catalog[$preset];
    $duration = array_key_exists('slideTransitionDuration', $style) ? max(.7, min(2.4, (float)$style['slideTransitionDuration'])) : (float)$transition['duration'];
    return [
        'slideTransition' => (string)$transition['id'],
        'slideTransitionFamily' => (string)$transition['family'],
        'slideTransitionVariant' => (int)$transition['variant'],
        'slideTransitionDirection' => (string)$transition['direction'],
        'slideTransitionDuration' => $duration,
    ];
}

/**
 * Ambient particle layers. Every entry is pure CSS — no image or GIF asset is
 * loaded — so adding motion never costs the guest extra bandwidth.
 *
 * 'rise' effects float upward instead of falling; the runtime reads this to
 * pick the right keyframe.
 */
function builder_ambient_effects(): array
{
    return [
        'none' => ['label' => 'Tanpa efek', 'direction' => 'fall'],
        'petals' => ['label' => 'Kelopak bunga', 'direction' => 'fall'],
        'sparkles' => ['label' => 'Kilau', 'direction' => 'fall'],
        'stars' => ['label' => 'Bintang', 'direction' => 'fall'],
        'confetti' => ['label' => 'Konfeti', 'direction' => 'fall'],
        'leaves' => ['label' => 'Daun gugur', 'direction' => 'fall'],
        'snow' => ['label' => 'Butiran salju', 'direction' => 'fall'],
        'dust' => ['label' => 'Debu emas', 'direction' => 'fall'],
        'bokeh' => ['label' => 'Bokeh cahaya', 'direction' => 'rise'],
        'fireflies' => ['label' => 'Kunang-kunang', 'direction' => 'rise'],
    ];
}

function builder_ambient_effect_keys(): array
{
    return array_keys(builder_ambient_effects());
}

/**
 * One-click motion packages. Each preset is a coherent set of experience and
 * per-section motion values tuned to a template category, so an editor does not
 * have to tune eight fields across a dozen blocks by hand.
 *
 * 'decoration' is applied to every ornament already placed in the invitation.
 */
function builder_motion_presets(): array
{
    return [
        'botanical' => [
            'label' => 'Botanical Lembut', 'hint' => 'Kelopak jatuh pelan, gerak halus. Cocok untuk tema bunga & taman.',
            'ambientEffect' => 'petals', 'loaderStyle' => 'petals', 'navigationStyle' => 'dock', 'musicStyle' => 'disc',
            'cinematicMotion' => 'section-motion-002', 'cinematicParallax' => 12, 'decoration' => 'float',
        ],
        'nusantara' => [
            'label' => 'Nusantara Anggun', 'hint' => 'Daun gugur dan geser menyamping, nuansa batik & tradisi.',
            'ambientEffect' => 'leaves', 'loaderStyle' => 'monogram', 'navigationStyle' => 'dock', 'musicStyle' => 'disc',
            'cinematicMotion' => 'section-motion-017', 'cinematicParallax' => 10, 'decoration' => 'sway',
        ],
        'editorial' => [
            'label' => 'Editorial Sinematik', 'hint' => 'Tirai terbuka dan bokeh naik, terasa seperti majalah bergerak.',
            'ambientEffect' => 'bokeh', 'loaderStyle' => 'shimmer', 'navigationStyle' => 'minimal', 'musicStyle' => 'minimal',
            'cinematicMotion' => 'section-motion-040', 'cinematicParallax' => 16, 'decoration' => 'drift',
        ],
        'celestial' => [
            'label' => 'Celestial Malam', 'hint' => 'Kunang-kunang naik dan zoom dramatis, untuk tema langit malam.',
            'ambientEffect' => 'fireflies', 'loaderStyle' => 'ring', 'navigationStyle' => 'dock', 'musicStyle' => 'disc',
            'cinematicMotion' => 'section-motion-024', 'cinematicParallax' => 18, 'decoration' => 'shimmer',
        ],
        'modern' => [
            'label' => 'Modern Bersih', 'hint' => 'Geser tegas, bokeh tipis. Untuk tema minimal & geometris.',
            'ambientEffect' => 'bokeh', 'loaderStyle' => 'curtain', 'navigationStyle' => 'minimal', 'musicStyle' => 'pill',
            'cinematicMotion' => 'section-motion-012', 'cinematicParallax' => 14, 'decoration' => 'drift',
        ],
        'festive' => [
            'label' => 'Festive Meriah', 'hint' => 'Konfeti dan flip ceria, untuk ulang tahun & perayaan.',
            'ambientEffect' => 'confetti', 'loaderStyle' => 'shimmer', 'navigationStyle' => 'dock', 'musicStyle' => 'pill',
            'cinematicMotion' => 'section-motion-033', 'cinematicParallax' => 8, 'decoration' => 'pulse',
        ],
        'sacred' => [
            'label' => 'Sakral Tenang', 'hint' => 'Bintang lembut dan blur reveal, untuk tema islami & syukuran.',
            'ambientEffect' => 'stars', 'loaderStyle' => 'curtain', 'navigationStyle' => 'dock', 'musicStyle' => 'minimal',
            'cinematicMotion' => 'section-motion-027', 'cinematicParallax' => 12, 'decoration' => 'shimmer',
        ],
        'watercolor' => [
            'label' => 'Watercolor Lembut', 'hint' => 'Butiran halus dan blur sinematik, kesan cat air.',
            'ambientEffect' => 'snow', 'loaderStyle' => 'shimmer', 'navigationStyle' => 'dock', 'musicStyle' => 'disc',
            'cinematicMotion' => 'section-motion-030', 'cinematicParallax' => 14, 'decoration' => 'drift',
        ],
        'academic' => [
            'label' => 'Akademik Hangat', 'hint' => 'Debu emas dan fade halus, untuk wisuda & kelulusan.',
            'ambientEffect' => 'dust', 'loaderStyle' => 'monogram', 'navigationStyle' => 'dock', 'musicStyle' => 'disc',
            'cinematicMotion' => 'section-motion-001', 'cinematicParallax' => 10, 'decoration' => 'float',
        ],
        'corporate' => [
            'label' => 'Korporat Tegas', 'hint' => 'Gerak singkat dan rapi, parallax minim. Untuk acara resmi.',
            'ambientEffect' => 'dust', 'loaderStyle' => 'ring', 'navigationStyle' => 'minimal', 'musicStyle' => 'minimal',
            'cinematicMotion' => 'section-motion-003', 'cinematicParallax' => 6, 'decoration' => 'none',
        ],
        'still' => [
            'label' => 'Tanpa Gerak', 'hint' => 'Matikan seluruh animasi. Berguna untuk mencetak atau uji banding.',
            'ambientEffect' => 'none', 'loaderStyle' => 'none', 'navigationStyle' => 'none', 'musicStyle' => 'minimal',
            'cinematicMotion' => 'section-motion-001', 'cinematicParallax' => 0, 'decoration' => 'none',
        ],
        'general' => [
            'label' => 'Serbaguna Elegan', 'hint' => 'Kilau lembut dan gerak halus yang pas untuk berbagai jenis acara.',
            'ambientEffect' => 'sparkles', 'loaderStyle' => 'monogram', 'navigationStyle' => 'dock', 'musicStyle' => 'disc',
            'cinematicMotion' => 'section-motion-002', 'cinematicParallax' => 12, 'decoration' => 'float',
        ],
    ];
}

function normalize_builder_experience(array $style): array
{
    $loaderStyle = (string)($style['loaderStyle'] ?? 'monogram');
    if (!in_array($loaderStyle, ['none', 'monogram', 'ring', 'curtain', 'shimmer', 'petals'], true)) $loaderStyle = 'monogram';
    $navigationStyle = (string)($style['navigationStyle'] ?? 'dock');
    if (!in_array($navigationStyle, ['none', 'dock', 'minimal'], true)) $navigationStyle = 'dock';
    $musicStyle = (string)($style['musicStyle'] ?? 'disc');
    if (!in_array($musicStyle, ['disc', 'pill', 'minimal'], true)) $musicStyle = 'disc';
    $ambientEffect = (string)($style['ambientEffect'] ?? 'none');
    if (!in_array($ambientEffect, builder_ambient_effect_keys(), true)) $ambientEffect = 'none';
    return [
        'loaderStyle' => $loaderStyle,
        'loaderText' => limit_text(trim((string)($style['loaderText'] ?? 'Membuka undangan')), 80),
        'loaderDuration' => (float)max(.3, min(8, (float)($style['loaderDuration'] ?? 1.2))),
        'navigationStyle' => $navigationStyle,
        'musicStyle' => $musicStyle,
        'ambientEffect' => $ambientEffect,
    ];
}

function builder_photo_frame_catalog(): array
{
    $families = [
        ['Minimal', 'Clean', 'minimal'], ['Hairline', 'Clean', 'hairline'], ['Double Line', 'Klasik', 'double'],
        ['Gallery Mat', 'Editorial', 'mat'], ['Polaroid', 'Editorial', 'polaroid'], ['Film', 'Retro', 'film'],
        ['Instant', 'Retro', 'instant'], ['Arch', 'Arsitektur', 'arch'], ['Cathedral', 'Arsitektur', 'cathedral'],
        ['Oval', 'Organik', 'oval'], ['Circle', 'Organik', 'circle'], ['Hexagon', 'Geometris', 'hexagon'],
        ['Diamond', 'Geometris', 'diamond'], ['Scallop', 'Dekoratif', 'scallop'], ['Floral', 'Botanical', 'floral'],
        ['Batik', 'Nusantara', 'batik'], ['Art Deco', 'Mewah', 'art-deco'], ['Royal', 'Mewah', 'royal'],
        ['Glass', 'Modern', 'glass'], ['Convex 3D', '3D', 'convex'],
    ];
    $variants = ['Ivory', 'Sage', 'Rose', 'Azure', 'Onyx'];
    $catalog = [];
    foreach ($families as $familyIndex => [$label, $category, $family]) {
        foreach ($variants as $variantIndex => $variant) {
            $number = ($familyIndex * count($variants)) + $variantIndex + 1;
            $catalog[] = [
                'id' => 'photo-frame-' . str_pad((string)$number, 3, '0', STR_PAD_LEFT),
                'name' => $label . ' ' . $variant,
                'category_label' => $category,
                'family' => $family,
                'variant' => $variantIndex + 1,
                'number' => $number,
            ];
        }
    }
    return $catalog;
}

function builder_photo_animation_catalog(): array
{
    $families = [
        ['Diam', 'Dasar', 'none'], ['Fade Lembut', 'Fade', 'fade'], ['Melayang', 'Gerak Halus', 'float'],
        ['Berayun', 'Gerak Halus', 'sway'], ['Pulse', 'Fokus', 'pulse'], ['Zoom Bernapas', 'Fokus', 'zoom'],
        ['Auto Scroll Kiri', 'Scroll', 'slide-left'], ['Auto Scroll Kanan', 'Scroll', 'slide-right'],
        ['Maju dari Depan', '3D', 'depth'], ['Mundur ke Belakang', '3D', 'depth-out'],
        ['Cembung Kiri Kanan', '3D', 'convex'], ['Cekung Atas Bawah', '3D', 'concave'],
        ['Orbit', '3D', 'orbit'], ['Tilt Perspektif', '3D', 'tilt'], ['Flip Galeri', '3D', 'flip'],
        ['Reveal Tirai', 'Reveal', 'reveal'], ['Blur Fokus', 'Reveal', 'blur'], ['Bounce Elegan', 'Gerak', 'bounce'],
        ['Kilau Cahaya', 'Cahaya', 'shimmer'], ['Drift Diagonal', 'Gerak', 'drift'],
    ];
    $variants = ['Natural', 'Lembut', 'Sedang', 'Dramatis', 'Sinematik'];
    $catalog = [];
    foreach ($families as $familyIndex => [$label, $category, $family]) {
        foreach ($variants as $variantIndex => $variant) {
            $number = ($familyIndex * count($variants)) + $variantIndex + 1;
            $catalog[] = [
                'id' => 'photo-animation-' . str_pad((string)$number, 3, '0', STR_PAD_LEFT),
                'name' => $label . ' ' . $variant,
                'category_label' => $category,
                'family' => $family,
                'duration' => round(max(.8, 4.4 + ($variantIndex * 1.35) + (($familyIndex % 4) * .35)), 2),
                'number' => $number,
            ];
        }
    }
    return $catalog;
}

function normalize_builder_media_items(mixed $items): array
{
    if (!is_array($items)) return [];
    $frames = [];
    foreach (builder_photo_frame_catalog() as $frame) $frames[(string)$frame['id']] = $frame;
    $animations = [];
    foreach (builder_photo_animation_catalog() as $animation) $animations[(string)$animation['id']] = $animation;
    $normalized = [];
    $seen = [];
    foreach (array_slice($items, 0, 40) as $item) {
        if (!is_array($item)) continue;
        $id = preg_replace('/[^a-zA-Z0-9_-]/', '', (string)($item['id'] ?? ''));
        if ($id === '' || isset($seen[$id])) $id = 'photo-' . bin2hex(random_bytes(6));
        $seen[$id] = true;
        $framePreset = (string)($item['framePreset'] ?? 'photo-frame-001');
        $frame = $frames[$framePreset] ?? reset($frames);
        $animationPreset = (string)($item['animation'] ?? 'photo-animation-001');
        $animation = $animations[$animationPreset] ?? reset($animations);
        $borderColor = (string)($item['borderColor'] ?? '#ffffff');
        if (!preg_match('/^#[0-9a-f]{6}$/i', $borderColor)) $borderColor = '#ffffff';
        $normalized[] = [
            'id' => $id,
            'name' => limit_text(trim((string)($item['name'] ?? 'Foto')) ?: 'Foto', 120),
            'src' => safe_public_url(trim((string)($item['src'] ?? '')), true),
            'caption' => limit_text(trim((string)($item['caption'] ?? '')), 240),
            'x' => (float)max(-20, min(120, (float)($item['x'] ?? 50))),
            'y' => (float)max(-20, min(120, (float)($item['y'] ?? 50))),
            'width' => (float)max(8, min(140, (float)($item['width'] ?? 38))),
            'height' => (float)max(8, min(140, (float)($item['height'] ?? 46))),
            'rotation' => (float)max(-180, min(180, (float)($item['rotation'] ?? 0))),
            'opacity' => (float)max(.1, min(1, (float)($item['opacity'] ?? 1))),
            'zIndex' => (int)max(1, min(30, (int)($item['zIndex'] ?? 4))),
            'framePreset' => (string)$frame['id'],
            'frameFamily' => (string)$frame['family'],
            'frameVariant' => (int)$frame['variant'],
            'animation' => (string)$animation['id'],
            'animationFamily' => (string)$animation['family'],
            'duration' => (float)max(.6, min(30, (float)($item['duration'] ?? $animation['duration']))),
            'delay' => (float)max(0, min(12, (float)($item['delay'] ?? 0))),
            'objectFit' => ($item['objectFit'] ?? '') === 'contain' ? 'contain' : 'cover',
            'objectPositionX' => (float)max(0, min(100, (float)($item['objectPositionX'] ?? 50))),
            'objectPositionY' => (float)max(0, min(100, (float)($item['objectPositionY'] ?? 50))),
            'borderColor' => $borderColor,
            'borderWidth' => (float)max(0, min(20, (float)($item['borderWidth'] ?? 0))),
            'radius' => (float)max(0, min(100, (float)($item['radius'] ?? 0))),
            'shadow' => (float)max(0, min(50, (float)($item['shadow'] ?? 18))),
        ];
    }
    return $normalized;
}

function normalize_builder_media_layout(mixed $layout): string
{
    $layout = (string)$layout;
    return in_array($layout, ['free', 'grid', 'masonry', 'scroll-left', 'scroll-right', 'depth', 'convex', 'filmstrip', 'stack'], true) ? $layout : 'free';
}

function builder_media_stage_html(array $style, array $fallbackMedia = [], bool $builder = false): string
{
    $items = normalize_builder_media_items($style['mediaItems'] ?? []);
    if (!$items && $fallbackMedia) {
        $fallbackItems = [];
        foreach (array_slice($fallbackMedia, 0, 40) as $index => $media) {
            if (!is_array($media)) continue;
            $src = safe_public_url((string)($media['src'] ?? $media['image_url'] ?? $media['url'] ?? ''), true);
            if ($src === '') continue;
            $fallbackItems[] = [
                'id' => 'photo-fallback-' . ($index + 1), 'name' => 'Foto ' . ($index + 1), 'src' => $src,
                'caption' => (string)($media['caption'] ?? ''), 'x' => 24 + (($index % 3) * 26),
                'y' => 32 + ((int)floor($index / 3) * 34), 'width' => 27, 'height' => 38,
                'framePreset' => 'photo-frame-' . str_pad((string)(($index % 20) * 5 + (($index % 5) + 1)), 3, '0', STR_PAD_LEFT),
                'animation' => 'photo-animation-' . str_pad((string)(($index % 19) * 5 + 6), 3, '0', STR_PAD_LEFT),
            ];
        }
        $items = normalize_builder_media_items($fallbackItems);
    }
    if (!$items && !$builder) return '';
    $layout = normalize_builder_media_layout($style['mediaLayout'] ?? 'free');
    $height = (int)max(240, min(1200, (int)($style['mediaHeight'] ?? 560)));
    $json = json_encode($items, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    $html = '<div class="builder-photo-stage" data-photo-stage="1" data-media-layout="' . e($layout) . '" data-media-height="' . $height . '" data-media-items-json="' . e((string)$json) . '" style="--photo-stage-height:' . $height . 'px">';
    foreach ($items as $item) {
        $styleText = '--photo-x:' . $item['x'] . '%;--photo-y:' . $item['y'] . '%;--photo-width:' . $item['width'] . '%;--photo-height:' . $item['height'] . '%;--photo-rotation:' . $item['rotation'] . 'deg;--photo-opacity:' . $item['opacity'] . ';--photo-z:' . $item['zIndex'] . ';--photo-fit:' . $item['objectFit'] . ';--photo-crop-x:' . $item['objectPositionX'] . '%;--photo-crop-y:' . $item['objectPositionY'] . '%;--photo-border-color:' . $item['borderColor'] . ';--photo-border-width:' . $item['borderWidth'] . 'px;--photo-radius:' . $item['radius'] . 'px;--photo-shadow:' . $item['shadow'] . ';--photo-duration:' . $item['duration'] . 's;--photo-delay:' . $item['delay'] . 's';
        $html .= '<figure class="builder-photo-item" data-photo-item-id="' . e($item['id']) . '" data-photo-x="' . e($item['x']) . '" data-photo-y="' . e($item['y']) . '" data-photo-width="' . e($item['width']) . '" data-photo-height="' . e($item['height']) . '" data-photo-rotation="' . e($item['rotation']) . '" style="' . e($styleText) . '">';
        $html .= '<div class="builder-photo-motion photo-animation-' . e($item['animationFamily']) . '" style="animation-delay:' . e($item['delay']) . 's"><div class="builder-photo-frame photo-frame-' . e($item['frameFamily']) . ' frame-variant-' . e($item['frameVariant']) . '">';
        if ($item['src'] !== '') $html .= '<img src="' . e($item['src']) . '" alt="' . e($item['caption'] ?: $item['name']) . '" loading="lazy" draggable="false">';
        else $html .= '<div class="builder-photo-placeholder"><div><strong>Jatuhkan foto di sini</strong><small>Pilih gambar dari Media Library</small></div></div>';
        $html .= '</div></div>';
        if ($item['caption'] !== '') $html .= '<figcaption>' . e($item['caption']) . '</figcaption>';
        $html .= '</figure>';
    }
    if (!$items && $builder) $html .= '<div class="builder-photo-stage-empty"><div><strong>Area foto masih kosong</strong><small>Pilih Frame Foto, lalu jatuhkan gambar dari Media.</small></div></div>';
    return $html . '</div>';
}
function normalize_builder_frame(mixed $value): array
{
    $source = is_array($value) ? $value : [];
    $preset = (string)($source['preset'] ?? 'none');
    $allowed = array_merge(['none', 'custom'], array_column(builder_frame_catalog(), 'id'));
    if (!in_array($preset, $allowed, true)) $preset = 'none';
    $assetUrl = safe_public_url(trim((string)($source['assetUrl'] ?? '')), true);
    if ($preset === 'custom' && $assetUrl === '') $preset = 'none';
    $color = (string)($source['color'] ?? '#b68b2d');
    if (!preg_match('/^#[0-9a-f]{6}$/i', $color)) $color = '#b68b2d';
    $animation = (string)($source['animation'] ?? 'none');
    if (!in_array($animation, ['none', 'pulse', 'glow', 'trace', 'breathe', 'float', 'shimmer'], true)) $animation = 'none';
    return [
        'preset' => $preset,
        'assetUrl' => $assetUrl,
        'assetName' => limit_text(trim((string)($source['assetName'] ?? '')), 160),
        'color' => $color,
        'width' => (float)max(1, min(18, (float)($source['width'] ?? 4))),
        'inset' => (float)max(0, min(80, (float)($source['inset'] ?? 12))),
        'radius' => (float)max(0, min(120, (float)($source['radius'] ?? 18))),
        'opacity' => (float)max(.1, min(1, (float)($source['opacity'] ?? 1))),
        'animation' => $animation,
    ];
}

function normalize_builder_opening(mixed $value): array
{
    $source = is_array($value) ? $value : [];
    $preset = (string)($source['preset'] ?? 'none');
    $allowed = array_merge(['none', 'custom'], array_column(builder_opening_catalog(), 'id'));
    if (!in_array($preset, $allowed, true)) $preset = 'none';
    $assetUrl = safe_public_url(trim((string)($source['assetUrl'] ?? '')), true);
    if ($preset === 'custom' && $assetUrl === '') $preset = 'none';
    return [
        'preset' => $preset,
        'assetUrl' => $assetUrl,
        'assetName' => limit_text(trim((string)($source['assetName'] ?? '')), 160),
        'assetType' => ($source['assetType'] ?? '') === 'video' ? 'video' : 'image',
        'duration' => (float)max(.4, min(12, (float)($source['duration'] ?? 1.6))),
        'opacity' => (float)max(.1, min(1, (float)($source['opacity'] ?? 1))),
        'fit' => ($source['fit'] ?? '') === 'contain' ? 'contain' : 'cover',
    ];
}
function normalize_builder_decorations(mixed $items): array
{
    if (!is_array($items)) return [];
    $animations = array_keys((array)config('invitation-builder.decoration_animations', []));
    $effects = array_keys((array)config('invitation-builder.decoration_effects', []));
    $blendModes = array_keys((array)config('invitation-builder.decoration_blend_modes', []));
    $normalized = [];
    $seen = [];
    foreach (array_slice($items, 0, 24) as $item) {
        if (!is_array($item)) continue;
        $src = safe_public_url(trim((string)($item['src'] ?? '')), true);
        if ($src === '') continue;
        $id = preg_replace('/[^a-zA-Z0-9_-]/', '', (string)($item['id'] ?? ''));
        if ($id === '' || isset($seen[$id])) $id = 'decor-' . bin2hex(random_bytes(6));
        $seen[$id] = true;
        $animation = (string)($item['animation'] ?? 'none');
        if (!in_array($animation, $animations, true)) $animation = 'none';
        $effect = (string)($item['effect'] ?? 'none');
        if (!in_array($effect, $effects, true)) $effect = 'none';
        $blendMode = (string)($item['blendMode'] ?? 'normal');
        if (!in_array($blendMode, $blendModes, true)) $blendMode = 'normal';
        $normalized[] = [
            'id' => $id,
            'name' => limit_text(trim((string)($item['name'] ?? 'Ornamen')) ?: 'Ornamen', 120),
            'src' => $src,
            'x' => max(-20, min(120, (float)($item['x'] ?? 50))),
            'y' => max(-20, min(120, (float)($item['y'] ?? 50))),
            'width' => max(8, min(180, (float)($item['width'] ?? 42))),
            'opacity' => max(0.05, min(1, (float)($item['opacity'] ?? 1))),
            'rotation' => max(-180, min(180, (float)($item['rotation'] ?? 0))),
            'flipX' => !empty($item['flipX']),
            'flipY' => !empty($item['flipY']),
            'animation' => $animation,
            'duration' => max(1, min(20, (float)($item['duration'] ?? 6))),
            'zIndex' => (int)($item['zIndex'] ?? 2) >= 6 ? 6 : 2,
            'effect' => $effect,
            'blendMode' => $blendMode,
            'blur' => max(0, min(12, (float)($item['blur'] ?? 0))),
            'brightness' => max(.3, min(2, (float)($item['brightness'] ?? 1))),
            'saturation' => max(0, min(2, (float)($item['saturation'] ?? 1))),
            'hue' => max(-180, min(180, (float)($item['hue'] ?? 0))),
            'shadow' => max(0, min(30, (float)($item['shadow'] ?? 0))),
        ];
    }
    return $normalized;
}

function normalize_builder_elements(mixed $items): array
{
    if (!is_array($items)) return [];
    $allowedFields = ['title', 'subtitle', 'body', 'button_label', 'headline', 'date', 'guest'];
    $fonts = array_merge(['inherit'], array_keys((array)config('invitation-builder.font_families', [])));
    $normalized = [];
    foreach ($allowedFields as $field) {
        $item = $items[$field] ?? null;
        if (!is_array($item)) continue;
        $font = (string)($item['fontFamily'] ?? 'inherit');
        if (!in_array($font, $fonts, true)) $font = 'inherit';
        $alignment = (string)($item['alignment'] ?? 'inherit');
        if (!in_array($alignment, ['inherit', 'left', 'center', 'right'], true)) $alignment = 'inherit';
        $normalized[$field] = [
            'x' => max(-100, min(100, (float)($item['x'] ?? 0))),
            'y' => max(-100, min(100, (float)($item['y'] ?? 0))),
            'width' => max(10, min(140, (float)($item['width'] ?? 100))),
            'fontSize' => max(0, min(180, (float)($item['fontSize'] ?? 0))),
            'rotation' => max(-180, min(180, (float)($item['rotation'] ?? 0))),
            'opacity' => max(.1, min(1, (float)($item['opacity'] ?? 1))),
            'zIndex' => (int)($item['zIndex'] ?? 5) >= 8 ? 8 : 5,
            'fontFamily' => $font,
            'alignment' => $alignment,
        ];
    }
    return $normalized;
}
function builder_components_schema_ready(): bool
{
    try {
        $stmt = db()->prepare("SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='builder_components'");
        $stmt->execute();
        return (int)$stmt->fetchColumn() > 0;
    } catch (Throwable $error) {
        return false;
    }
}

function get_builder_components(bool $activeOnly = false): array
{
    if (!builder_components_schema_ready()) return [];
    $sql = 'SELECT bc.*, u.name AS creator_name FROM builder_components bc LEFT JOIN users u ON u.id=bc.created_by';
    if ($activeOnly) $sql .= " WHERE bc.status='active'";
    $sql .= ' ORDER BY bc.sort_order ASC, bc.id ASC';
    $rows = db()->query($sql)->fetchAll();
    foreach ($rows as &$row) {
        $row['content'] = decode_builder_json($row['default_content_json'] ?? '');
        $row['style'] = decode_builder_json($row['default_style_json'] ?? '');
        $row['is_premium'] = (bool)$row['is_premium'];
    }
    unset($row);
    return $rows;
}

function find_builder_component(int $id): ?array
{
    foreach (get_builder_components(false) as $component) {
        if ((int)$component['id'] === $id) return $component;
    }
    return null;
}

function builder_component_make_key(string $name): string
{
    $base = 'custom-' . substr(slugify($name), 0, 46);
    if ($base === 'custom-') $base = 'custom-component';
    $candidate = $base;
    $suffix = 2;
    while (true) {
        $stmt = db()->prepare('SELECT id FROM builder_components WHERE component_key=? LIMIT 1');
        $stmt->execute([$candidate]);
        if (!$stmt->fetchColumn()) return $candidate;
        $candidate = substr($base, 0, 52) . '-' . $suffix;
        $suffix++;
    }
}

function custom_builder_sections(): array
{
    $sections = [];
    foreach (get_builder_components(false) as $component) {
        $key = (string)$component['component_key'];
        $sections[$key] = [
            'label' => (string)$component['name'],
            'title' => trim((string)($component['content']['title'] ?? '')) ?: (string)$component['name'],
            'description' => (string)($component['description'] ?? ''),
            'locked' => false,
            'source' => 'custom',
            'status' => (string)$component['status'],
            'category' => normalize_invitation_type((string)$component['category']),
            'renderer' => (string)$component['renderer'],
            'icon' => (string)$component['icon'],
            'content' => $component['content'],
            'style' => $component['style'],
            'is_premium' => (bool)$component['is_premium'],
        ];
    }
    return $sections;
}

function default_wedding_sections(): array
{
    $sections = [
        'cover' => ['label' => 'Cover Pembuka', 'title' => 'Anda Diundang', 'description' => 'Section pembuka dengan foto, nama acara, dan nama tamu.', 'locked' => true],
        'intro' => ['label' => 'Salam Pembuka', 'title' => 'Salam Pembuka', 'description' => 'Salam dan pengantar undangan.', 'locked' => false],
        'adab' => ['label' => 'Etika & Catatan', 'title' => 'Catatan Acara', 'description' => 'Catatan santun, ketentuan, privasi, atau informasi khusus acara.', 'locked' => false],
        'couple' => ['label' => 'Profil Utama', 'title' => 'Profil', 'description' => 'Profil orang, keluarga, penyelenggara, atau pembicara.', 'locked' => false],
        'quote' => ['label' => 'Pesan / Kutipan', 'title' => 'Pesan Istimewa', 'description' => 'Kutipan, ayat, doa, atau kalimat pembuka.', 'locked' => false],
        'countdown' => ['label' => 'Countdown', 'title' => 'Menuju Hari Acara', 'description' => 'Hitung mundur otomatis menuju tanggal acara.', 'locked' => false],
        'events' => ['label' => 'Detail Acara', 'title' => 'Waktu & Tempat', 'description' => 'Jadwal, alamat, dan tombol Google Maps.', 'locked' => false],
        'gallery' => ['label' => 'Galeri Media', 'title' => 'Galeri', 'description' => 'Foto dan momen pilihan untuk undangan.', 'locked' => false],
        'photo-showcase' => ['label' => 'Foto Sorotan', 'title' => 'Momen Utama', 'description' => 'Satu atau beberapa foto besar dengan frame bebas.', 'locked' => false, 'renderer' => 'gallery'],
        'photo-collage' => ['label' => 'Kolase Foto', 'title' => 'Cerita dalam Foto', 'description' => 'Kolase editorial yang dapat disusun bebas.', 'locked' => false, 'renderer' => 'gallery'],
        'photo-carousel' => ['label' => 'Carousel Foto', 'title' => 'Galeri Bergerak', 'description' => 'Foto bergerak otomatis ke kiri atau kanan.', 'locked' => false, 'renderer' => 'gallery'],
        'photo-stack' => ['label' => 'Tumpukan Foto 3D', 'title' => 'Momen Pilihan', 'description' => 'Tumpukan foto dengan perspektif depan dan belakang.', 'locked' => false, 'renderer' => 'gallery'],
        'schedule' => ['label' => 'Rundown Acara', 'title' => 'Susunan Acara', 'description' => 'Agenda terstruktur untuk berbagai jenis acara.', 'locked' => false, 'renderer' => 'agenda'],
        'dresscode' => ['label' => 'Dress Code', 'title' => 'Panduan Busana', 'description' => 'Warna dan arahan pakaian tamu.', 'locked' => false, 'renderer' => 'badges'],
        'accommodation' => ['label' => 'Akomodasi', 'title' => 'Informasi Perjalanan', 'description' => 'Hotel, transportasi, dan kontak pendamping.', 'locked' => false, 'renderer' => 'contacts'],
        'faq' => ['label' => 'FAQ Acara', 'title' => 'Pertanyaan Umum', 'description' => 'Jawaban ringkas untuk kebutuhan tamu.', 'locked' => false, 'renderer' => 'agenda'],
        'story' => ['label' => 'Cerita / Perjalanan', 'title' => 'Perjalanan Kami', 'description' => 'Cerita atau milestone dalam bentuk timeline.', 'locked' => false],
        'map' => ['label' => 'Google Maps', 'title' => 'Lokasi Acara', 'description' => 'Lokasi acara dan tombol menuju Google Maps.', 'locked' => false],
        'rsvp' => ['label' => 'RSVP Online', 'title' => 'Konfirmasi Kehadiran', 'description' => 'Form konfirmasi kehadiran tamu.', 'locked' => false],
        'gifts' => ['label' => 'Hadiah Digital', 'title' => 'Kirim Hadiah', 'description' => 'Rekening bank, e-wallet, atau informasi hadiah.', 'locked' => false],
        'comments' => ['label' => 'Ucapan Tamu', 'title' => 'Kirim Doa & Ucapan', 'description' => 'Form ucapan dan daftar pesan dari tamu.', 'locked' => false],
        'livestream' => ['label' => 'Live Streaming', 'title' => 'Saksikan Secara Online', 'description' => 'Tombol menuju YouTube, Zoom, atau platform streaming.', 'locked' => false],
        'save-date' => ['label' => 'Simpan Kalender', 'title' => 'Simpan Tanggal', 'description' => 'Tombol kalender Google dan file kalender perangkat.', 'locked' => false, 'renderer' => 'calendar'],
        'guest-qr' => ['label' => 'QR Tamu', 'title' => 'QR Check-in', 'description' => 'QR personal untuk proses check-in tamu.', 'locked' => false, 'renderer' => 'qr'],
        'protocol' => ['label' => 'Protokol Acara', 'title' => 'Panduan Kehadiran', 'description' => 'Aturan, fasilitas, dan panduan untuk tamu.', 'locked' => false, 'renderer' => 'badges'],
        'event-video' => ['label' => 'Video Acara', 'title' => 'Video & Live Moment', 'description' => 'Video teaser, dokumentasi, atau link live.', 'locked' => false, 'renderer' => 'video'],
        'parking-guide' => ['label' => 'Parkir & Transportasi', 'title' => 'Panduan Perjalanan', 'description' => 'Parkir, shuttle, dan akses menuju lokasi.', 'locked' => false, 'renderer' => 'agenda'],
        'host-contact' => ['label' => 'Kontak Keluarga', 'title' => 'Butuh Bantuan?', 'description' => 'Kontak keluarga atau panitia yang dapat dihubungi.', 'locked' => false, 'renderer' => 'contacts'],
        'social-hashtag' => ['label' => 'Hashtag & Sosial', 'title' => 'Bagikan Momen', 'description' => 'Hashtag, akun sosial, dan ajakan membagikan foto.', 'locked' => false, 'renderer' => 'callout'],
        'menu-highlight' => ['label' => 'Menu & Fasilitas', 'title' => 'Yang Tersedia', 'description' => 'Informasi menu, fasilitas, atau layanan acara.', 'locked' => false, 'renderer' => 'badges'],
        'sponsor-wall' => ['label' => 'Partner & Sponsor', 'title' => 'Didukung Oleh', 'description' => 'Daftar sponsor, vendor, atau partner acara.', 'locked' => false, 'renderer' => 'badges'],
        'prayer' => ['label' => 'Doa & Harapan', 'title' => 'Doa Terbaik', 'description' => 'Doa, ayat, atau harapan sesuai jenis acara.', 'locked' => false, 'renderer' => 'callout'],
        'footer' => ['label' => 'Footer Penutup', 'title' => 'Terima Kasih', 'description' => 'Penutup undangan.', 'locked' => false],
    ];
    foreach ($sections as &$section) {
        $section += ['source' => 'builtin', 'status' => 'active', 'category' => 'general', 'renderer' => 'content', 'is_premium' => false];
    }
    unset($section);
    return array_merge($sections, custom_builder_sections());
}

function invitation_sections_for_type(string $type, bool $activeOnly = true): array
{
    $type = normalize_invitation_type($type);
    $profile = invitation_type_catalog()[$type];
    $sections = default_wedding_sections();
    foreach ($sections as $key => $section) {
        if (($section['source'] ?? 'builtin') === 'custom') {
            if ($activeOnly && ($section['status'] ?? '') !== 'active') {
                unset($sections[$key]);
                continue;
            }
            if (!in_array((string)($section['category'] ?? 'general'), ['general', $type], true)) {
                unset($sections[$key]);
            }
        }
    }
    $sections['cover']['title'] = (string)($profile['cover_title'] ?? $sections['cover']['title']);
    $sections['couple']['title'] = (string)($profile['profile_title'] ?? $sections['couple']['title']);
    $sections['couple']['label'] = (string)($profile['profile_title'] ?? $sections['couple']['label']);
    return $sections;
}

function ensure_builder_schema(): void
{
    if (!schema_write_allowed()) return;
    db()->exec("CREATE TABLE IF NOT EXISTS wedding_sections (
        id INT AUTO_INCREMENT PRIMARY KEY,
        wedding_id INT NOT NULL,
        section_key VARCHAR(60) NOT NULL,
        section_label VARCHAR(120) NOT NULL,
        custom_title VARCHAR(160) DEFAULT NULL,
        is_visible TINYINT(1) NOT NULL DEFAULT 1,
        is_locked TINYINT(1) NOT NULL DEFAULT 0,
        sort_order INT NOT NULL DEFAULT 0,
        settings_json LONGTEXT DEFAULT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        UNIQUE KEY unique_wedding_section (wedding_id, section_key),
        CONSTRAINT fk_sections_wedding FOREIGN KEY (wedding_id) REFERENCES weddings(id) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
}

function ensure_wedding_sections(int $weddingId): void
{
    ensure_builder_schema();
    $defaults = default_wedding_sections();
    $stmt = db()->prepare('SELECT section_key FROM wedding_sections WHERE wedding_id=?');
    $stmt->execute([$weddingId]);
    $existing = array_flip($stmt->fetchAll(PDO::FETCH_COLUMN));
    $sort = 10;
    foreach ($defaults as $key => $section) {
        if (!isset($existing[$key])) {
            $insert = db()->prepare('INSERT INTO wedding_sections (wedding_id, section_key, section_label, custom_title, is_visible, is_locked, sort_order) VALUES (?,?,?,?,?,?,?)');
            $insert->execute([$weddingId, $key, $section['label'], $section['title'], !empty($section['locked']) ? 1 : 0, !empty($section['locked']) ? 1 : 0, $sort]);
        }
        $sort += 10;
    }
}

function get_wedding_sections(int $weddingId, bool $onlyVisible = false): array
{
    ensure_wedding_sections($weddingId);
    $sql = 'SELECT * FROM wedding_sections WHERE wedding_id=?';
    if ($onlyVisible) {
        $sql .= ' AND is_visible=1';
    }
    $sql .= ' ORDER BY sort_order ASC, id ASC';
    $stmt = db()->prepare($sql);
    $stmt->execute([$weddingId]);
    return $stmt->fetchAll();
}

function update_wedding_sections(int $weddingId, array $items): void
{
    ensure_wedding_sections($weddingId);
    $defaults = default_wedding_sections();
    $sort = 10;
    $stmt = db()->prepare('UPDATE wedding_sections SET custom_title=?, is_visible=?, sort_order=? WHERE wedding_id=? AND section_key=?');
    foreach ($items as $item) {
        $key = (string)($item['key'] ?? $item['section_key'] ?? '');
        if (!isset($defaults[$key])) {
            continue;
        }
        $title = trim((string)($item['title'] ?? $item['custom_title'] ?? $defaults[$key]['title']));
        $visible = !empty($item['visible']) || !empty($item['is_visible']) ? 1 : 0;
        if (!empty($defaults[$key]['locked'])) {
            $visible = 1;
        }
        $stmt->execute([$title ?: $defaults[$key]['title'], $visible, $sort, $weddingId, $key]);
        $sort += 10;
    }
}



function default_wedding_blocks(): array
{
    $sections = default_wedding_sections();
    $fields = [
        'cover' => ['title', 'subtitle', 'button_label'],
        'intro' => ['title', 'subtitle', 'body'],
        'adab' => ['title', 'subtitle', 'body'],
        'couple' => ['title', 'subtitle'],
        'quote' => ['title', 'body'],
        'countdown' => ['title', 'subtitle'],
        'events' => ['title', 'subtitle'],
        'gallery' => ['title', 'subtitle'],
        'photo-showcase' => ['title', 'subtitle'],
        'photo-collage' => ['title', 'subtitle'],
        'photo-carousel' => ['title', 'subtitle'],
        'photo-stack' => ['title', 'subtitle'],
        'schedule' => ['title', 'subtitle', 'body'],
        'dresscode' => ['title', 'subtitle', 'body'],
        'accommodation' => ['title', 'subtitle', 'body', 'button_label', 'button_url'],
        'faq' => ['title', 'subtitle', 'body'],
        'story' => ['title', 'subtitle', 'body'],
        'map' => ['title', 'subtitle', 'button_label', 'button_url'],
        'rsvp' => ['title', 'subtitle', 'button_label'],
        'gifts' => ['title', 'subtitle'],
        'comments' => ['title', 'subtitle', 'button_label'],
        'livestream' => ['title', 'subtitle', 'body', 'button_label', 'button_url'],
        'save-date' => ['title', 'subtitle', 'button_label'],
        'guest-qr' => ['title', 'subtitle', 'body', 'button_label'],
        'protocol' => ['title', 'subtitle', 'body'],
        'event-video' => ['title', 'subtitle', 'body', 'button_label', 'button_url'],
        'parking-guide' => ['title', 'subtitle', 'body', 'button_label', 'button_url'],
        'host-contact' => ['title', 'subtitle', 'body', 'button_label', 'button_url'],
        'social-hashtag' => ['title', 'subtitle', 'body', 'button_label', 'button_url'],
        'menu-highlight' => ['title', 'subtitle', 'body'],
        'sponsor-wall' => ['title', 'subtitle', 'body'],
        'prayer' => ['title', 'subtitle', 'body'],
        'footer' => ['title', 'subtitle', 'body'],
    ];
    $icons = [
        'cover' => 'CV', 'intro' => 'IN', 'adab' => 'AD', 'couple' => 'CP', 'quote' => 'QT',
        'countdown' => 'CD', 'events' => 'EV', 'gallery' => 'GL', 'photo-showcase' => 'PH', 'photo-collage' => 'CL', 'photo-carousel' => 'CR', 'photo-stack' => '3D', 'schedule' => 'SC', 'dresscode' => 'DC', 'accommodation' => 'AC', 'faq' => 'FQ', 'story' => 'ST',
        'map' => 'MP', 'rsvp' => 'RS', 'gifts' => 'GF', 'comments' => 'UC',
        'livestream' => 'LS', 'save-date' => 'CAL', 'guest-qr' => 'QR', 'protocol' => 'PR', 'event-video' => 'VD',
        'parking-guide' => 'PK', 'host-contact' => 'CT', 'social-hashtag' => '#', 'menu-highlight' => 'MN', 'sponsor-wall' => 'SP', 'prayer' => 'DO', 'footer' => 'FT',
    ];
    $defaults = [];
    foreach ($sections as $key => $section) {
        $content = [
            'title' => $section['title'],
            'subtitle' => '',
            'body' => '',
            'button_label' => '',
            'button_url' => '',
        ];
        if ($key === 'cover') {
            $content['subtitle'] = 'Kami mengundang Anda untuk hadir di hari bahagia kami';
            $content['button_label'] = 'Buka Undangan';
        } elseif ($key === 'intro') {
            $content['subtitle'] = 'Dengan memohon rahmat dan ridho Allah SWT';
            $content['body'] = 'Merupakan suatu kehormatan dan kebahagiaan bagi kami apabila Bapak/Ibu/Saudara/i berkenan hadir.';
        } elseif ($key === 'adab') {
            $content['subtitle'] = 'Sampaikan kabar bahagia dengan bahasa yang santun dan tidak berlebihan';
            $content['body'] = 'Semoga undangan ini menjadi sarana silaturahmi, doa, dan kebaikan. Mohon menjaga adab, menghormati privasi keluarga, serta menyesuaikan kehadiran dengan ketentuan acara.';
        } elseif ($key === 'story') {
            $content['body'] = "Awal Mula|Gagasan dan persiapan acara dimulai.\nPerjalanan|Kami menyiapkan setiap detail bersama.\nHari Acara|Saatnya merayakan momen istimewa bersama.";
        } elseif ($key === 'schedule') {
            $content['subtitle'] = 'Rangkaian kegiatan agar tamu dapat mengikuti acara dengan nyaman.';
            $content['body'] = "09:00|Registrasi dan penyambutan tamu\n10:00|Acara utama dimulai\n12:00|Ramah tamah dan penutup";
        } elseif ($key === 'dresscode') {
            $content['subtitle'] = 'Pilihan warna dan busana untuk suasana acara yang selaras.';
            $content['body'] = "Warna utama|Ivory, sage, dan charcoal\nFormal rapi|Gunakan busana yang nyaman dan sopan\nCatatan|Hindari warna yang ditandai oleh penyelenggara";
        } elseif ($key === 'accommodation') {
            $content['subtitle'] = 'Informasi perjalanan dan pendamping tamu.';
            $content['body'] = "Hotel terdekat|Lima menit dari lokasi acara\nTransportasi|Area parkir dan titik penjemputan tersedia\nKontak|Hubungi pendamping acara untuk bantuan";
            $content['button_label'] = 'Hubungi Pendamping';
        } elseif ($key === 'faq') {
            $content['subtitle'] = 'Informasi ringkas sebelum menghadiri acara.';
            $content['body'] = "Apakah perlu konfirmasi?|Silakan isi RSVP sebelum batas waktu\nApakah tersedia parkir?|Informasi parkir tersedia pada bagian lokasi\nBolehkah membawa pendamping?|Ikuti jumlah tamu pada undangan";
        } elseif ($key === 'map') {
            $content['button_label'] = 'Buka Google Maps';
        } elseif ($key === 'rsvp') {
            $content['button_label'] = 'Kirim RSVP';
        } elseif ($key === 'comments') {
            $content['button_label'] = 'Kirim Ucapan';
        } elseif ($key === 'livestream') {
            $content['button_label'] = 'Tonton Live Streaming';
            $content['body'] = 'Bagi keluarga dan sahabat yang belum dapat hadir, silakan menyaksikan acara secara online.';
        } elseif ($key === 'save-date') {
            $content['subtitle'] = 'Tambahkan jadwal ke kalender agar momen ini tidak terlewat.';
            $content['button_label'] = 'Simpan di Kalender';
        } elseif ($key === 'guest-qr') {
            $content['subtitle'] = 'Tunjukkan QR personal ini saat tiba di lokasi acara.';
            $content['body'] = 'QR terhubung dengan link undangan tamu dan dapat dipindai di meja penerima.';
            $content['button_label'] = 'Download QR';
        } elseif ($key === 'protocol') {
            $content['subtitle'] = 'Panduan singkat agar acara berjalan nyaman.';
            $content['body'] = "Datang tepat waktu|Mohon hadir sesuai jadwal undangan\nKonfirmasi kehadiran|Isi RSVP sebelum batas waktu\nJaga kenyamanan|Ikuti arahan keluarga dan panitia";
        } elseif ($key === 'event-video') {
            $content['subtitle'] = 'Saksikan teaser atau siaran momen istimewa.';
            $content['body'] = 'Tambahkan tautan YouTube, Vimeo, atau platform video lainnya.';
            $content['button_label'] = 'Putar Video';
        } elseif ($key === 'parking-guide') {
            $content['body'] = "Parkir utama|Ikuti penanda di pintu masuk lokasi\nShuttle|Tersedia dari titik penjemputan\nTransportasi online|Gunakan titik turun yang disediakan";
            $content['button_label'] = 'Buka Rute';
        } elseif ($key === 'host-contact') {
            $content['body'] = "Keluarga|0812 0000 0000\nPanitia|0813 0000 0000";
            $content['button_label'] = 'Hubungi';
        } elseif ($key === 'social-hashtag') {
            $content['subtitle'] = 'Bagikan foto dan cerita terbaik Anda.';
            $content['body'] = '#MomenIstimewa';
            $content['button_label'] = 'Bagikan Momen';
        } elseif ($key === 'menu-highlight') {
            $content['body'] = "Hidangan utama|Pilihan menu untuk seluruh tamu\nDessert|Sajian penutup dan minuman\nFasilitas|Area keluarga, ibadah, dan kebutuhan khusus";
        } elseif ($key === 'sponsor-wall') {
            $content['body'] = "Partner Utama\nVenue & Dekorasi\nDokumentasi\nCatering";
        } elseif ($key === 'prayer') {
            $content['subtitle'] = 'Kehadiran dan doa baik Anda sangat berarti.';
            $content['body'] = 'Semoga setiap langkah, niat, dan pertemuan pada hari ini dipenuhi kebaikan dan keberkahan.';
        } elseif ($key === 'footer') {
            $content['body'] = 'Atas kehadiran dan doa restunya, kami mengucapkan terima kasih.';
        }
        $defaults[$key] = [
            'label' => $section['label'],
            'title' => $section['title'],
            'description' => $section['description'],
            'icon' => $icons[$key] ?? strtoupper(substr($section['label'], 0, 2)),
            'locked' => !empty($section['locked']),
            'fields' => $fields[$key] ?? ['title', 'subtitle', 'body', 'button_label', 'button_url'],
            'content' => array_merge($content, is_array($section['content'] ?? null) ? $section['content'] : []),
            'renderer' => (string)($section['renderer'] ?? 'content'),
            'category' => (string)($section['category'] ?? 'general'),
            'source' => (string)($section['source'] ?? 'builtin'),
            'status' => (string)($section['status'] ?? 'active'),
            'is_premium' => !empty($section['is_premium']),
            'style' => array_merge([
                'backgroundColor' => match ($key) {
                    'cover' => '#253633',
                    'footer' => '#202a2f',
                    'adab' => '#f1f5ef',
                    default => '#ffffff',
                },
                'textColor' => in_array($key, ['cover', 'footer'], true) ? '#ffffff' : '#263238',
                'accentColor' => $key === 'adab' ? '#71866f' : '#2f756c',
                'alignment' => 'center',
                'titleAlignment' => 'center',
                'subtitleAlignment' => 'center',
                'bodyAlignment' => 'center',
                'titleMaxWidth' => $key === 'cover' ? 980 : 900,
                'subtitleMaxWidth' => $key === 'cover' ? 720 : ($key === 'intro' ? 680 : 720),
                'bodyMaxWidth' => $key === 'intro' ? 760 : 760,
                'paddingTop' => 72,
                'paddingBottom' => 72,
                'minHeight' => $key === 'cover' ? 880 : 0,
                'fontFamily' => 'inherit',
                'titleFontFamily' => 'inherit',
                'subtitleFontFamily' => 'inherit',
                'bodyFontFamily' => 'inherit',
                'titleSize' => $key === 'cover' ? 72 : ($key === 'intro' ? 34 : ($key === 'adab' ? 38 : ($key === 'footer' ? 36 : 42))),
                'subtitleSize' => $key === 'cover' ? 16 : ($key === 'intro' ? 24 : ($key === 'adab' ? 18 : 18)),
                'bodySize' => 16,
                'titleWeight' => 700,
                'subtitleWeight' => 600,
                'bodyWeight' => 400,
                'titleLineHeight' => 1.12,
                'subtitleLineHeight' => 1.45,
                'bodyLineHeight' => 1.75,
                'titleLetterSpacing' => 0,
                'subtitleLetterSpacing' => 0,
                'bodyLetterSpacing' => 0,
                'titleTransform' => 'none',
                'animation' => 'fade-up',
                'backgroundImage' => '',
                'backgroundPositionX' => 50,
                'backgroundPositionY' => 50,
                'backgroundScale' => 100,
                'coverMediaMode' => 'full',
                'overlay' => 0.35,
                'borderStyle' => 'none',
                'borderColor' => '#b68b2d',
                'borderWidth' => 2,
                'borderRadius' => 0,
                'borderAnimation' => 'none',
                'borderInset' => 18,
                'decorations' => [],
                'elements' => [],
                'mediaItems' => [],
                'mediaLayout' => in_array($key, ['photo-carousel'], true) ? 'scroll-left' : (in_array($key, ['photo-collage'], true) ? 'masonry' : (in_array($key, ['photo-stack'], true) ? 'stack' : 'free')),
                'mediaHeight' => in_array($key, ['gallery', 'photo-showcase', 'photo-collage', 'photo-carousel', 'photo-stack'], true) ? 560 : 0,
                'frame' => [],
                'opening' => [],
                'cinematicMotion' => 'section-motion-002',
                'cinematicFamily' => 'fade-up',
                'cinematicIntensity' => 2,
                'cinematicDuration' => .82,
                'cinematicDelay' => 0,
                'cinematicParallax' => 0,
                'slideTransition' => 'none',
                'slideTransitionFamily' => 'none',
                'slideTransitionVariant' => 0,
                'slideTransitionDirection' => 'center',
                'slideTransitionDuration' => 1.18,
                'loaderStyle' => $key === 'cover' ? 'monogram' : 'none',
                'loaderText' => 'Membuka undangan',
                'loaderDuration' => 1.2,
                'navigationStyle' => $key === 'cover' ? 'dock' : 'none',
                'musicStyle' => 'disc',
                'ambientEffect' => 'none',
            ], is_array($section['style'] ?? null) ? $section['style'] : []),
        ];
    }
    return $defaults;
}

function ensure_visual_builder_schema(): void
{
    if (!schema_write_allowed()) return;
    $pdo = db();
    // DDL MySQL melakukan implicit COMMIT. Jangan jalankan CREATE TABLE
    // ketika autosave sedang berada di dalam transaksi aktif.
    if ($pdo->inTransaction()) {
        return;
    }
    $pdo->exec("CREATE TABLE IF NOT EXISTS wedding_blocks (
        id BIGINT AUTO_INCREMENT PRIMARY KEY,
        wedding_id INT NOT NULL,
        block_uid VARCHAR(80) NOT NULL,
        block_type VARCHAR(60) NOT NULL,
        position INT NOT NULL DEFAULT 0,
        content_json LONGTEXT DEFAULT NULL,
        style_json LONGTEXT DEFAULT NULL,
        is_visible TINYINT(1) NOT NULL DEFAULT 1,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        UNIQUE KEY unique_wedding_block_uid (wedding_id, block_uid),
        KEY idx_wedding_blocks_order (wedding_id, position),
        CONSTRAINT fk_visual_blocks_wedding FOREIGN KEY (wedding_id) REFERENCES weddings(id) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
}

function visual_block_uid(): string
{
    return 'block-' . bin2hex(random_bytes(7));
}

function decode_builder_json($value): array
{
    if (is_array($value)) return $value;
    if (!is_string($value) || trim($value) === '') return [];
    $decoded = json_decode($value, true);
    return is_array($decoded) ? $decoded : [];
}

function sanitize_builder_map(array $input, array $allowedKeys, int $maxLength = 4000): array
{
    $output = [];
    foreach ($allowedKeys as $key) {
        if (!array_key_exists($key, $input)) continue;
        $value = $input[$key];
        if (is_bool($value) || is_int($value) || is_float($value)) {
            $output[$key] = $value;
            continue;
        }
        $value = trim((string)$value);
        if (in_array($key, ['button_url', 'backgroundImage'], true)) {
            $value = safe_public_url($value, true);
        }
        if (function_exists('mb_substr')) $value = mb_substr($value, 0, $maxLength);
        else $value = substr($value, 0, $maxLength);
        $output[$key] = $value;
    }
    return $output;
}

function ensure_visual_wedding_blocks(int $weddingId): void
{
    ensure_visual_builder_schema();
    $stmt = db()->prepare('SELECT COUNT(*) FROM wedding_blocks WHERE wedding_id=?');
    $stmt->execute([$weddingId]);
    if ((int)$stmt->fetchColumn() > 0) return;

    ensure_wedding_sections($weddingId);
    $sections = get_wedding_sections($weddingId);
    $definitions = default_wedding_blocks();
    $insert = db()->prepare('INSERT INTO wedding_blocks (wedding_id, block_uid, block_type, position, content_json, style_json, is_visible) VALUES (?,?,?,?,?,?,?)');
    $position = 10;
    foreach ($sections as $section) {
        $type = (string)$section['section_key'];
        if (!isset($definitions[$type])) continue;
        $content = $definitions[$type]['content'];
        $content['title'] = trim((string)($section['custom_title'] ?: $definitions[$type]['title']));
        $insert->execute([
            $weddingId,
            visual_block_uid(),
            $type,
            $position,
            json_encode($content, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            json_encode($definitions[$type]['style'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            !empty($section['is_visible']) ? 1 : 0,
        ]);
        $position += 10;
    }

    $stmt = db()->prepare('SELECT COUNT(*) FROM wedding_blocks WHERE wedding_id=?');
    $stmt->execute([$weddingId]);
    if ((int)$stmt->fetchColumn() === 0) {
        foreach (['cover', 'intro', 'events', 'rsvp', 'footer'] as $type) {
            $definition = $definitions[$type];
            $insert->execute([
                $weddingId, visual_block_uid(), $type, $position,
                json_encode($definition['content'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                json_encode($definition['style'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), 1,
            ]);
            $position += 10;
        }
    }
}

function get_wedding_blocks(int $weddingId, bool $onlyVisible = false): array
{
    ensure_visual_wedding_blocks($weddingId);
    $sql = 'SELECT * FROM wedding_blocks WHERE wedding_id=?';
    if ($onlyVisible) $sql .= ' AND is_visible=1';
    $sql .= ' ORDER BY position ASC, id ASC';
    $stmt = db()->prepare($sql);
    $stmt->execute([$weddingId]);
    $rows = $stmt->fetchAll();
    $definitions = default_wedding_blocks();
    foreach ($rows as &$row) {
        $type = (string)($row['block_type'] ?? '');
        $definition = $definitions[$type] ?? ['content' => [], 'style' => []];
        $row['content'] = array_merge($definition['content'], decode_builder_json($row['content_json'] ?? ''));
        $row['style'] = array_merge($definition['style'], decode_builder_json($row['style_json'] ?? ''));
        $row['is_visible'] = (bool)$row['is_visible'];
    }
    unset($row);
    return $rows;
}

function normalize_builder_cover_media(array $style): array
{
    $mode = (string)($style['coverMediaMode'] ?? 'full');
    $allowed = ['full', 'split-left', 'split-right', 'card-left', 'card-right'];
    if (!in_array($mode, $allowed, true)) $mode = 'full';
    return [
        'coverMediaMode' => $mode,
        'backgroundPositionX' => (float)max(0, min(100, (float)($style['backgroundPositionX'] ?? 50))),
        'backgroundPositionY' => (float)max(0, min(100, (float)($style['backgroundPositionY'] ?? 50))),
        'backgroundScale' => (float)max(100, min(180, (float)($style['backgroundScale'] ?? 100))),
    ];
}

function normalize_visual_blocks(array $items): array
{
    $definitions = default_wedding_blocks();
    $normalized = [];
    $seenUids = [];
    $hasCover = false;
    foreach (array_slice($items, 0, 80) as $index => $item) {
        if (!is_array($item)) continue;
        $type = (string)($item['type'] ?? $item['block_type'] ?? '');
        if (!isset($definitions[$type])) continue;
        $uid = preg_replace('/[^a-zA-Z0-9_-]/', '', (string)($item['uid'] ?? $item['block_uid'] ?? ''));
        if (!$uid || isset($seenUids[$uid])) $uid = visual_block_uid();
        $seenUids[$uid] = true;
        $definition = $definitions[$type];
        $content = array_merge($definition['content'], sanitize_builder_map(
            is_array($item['content'] ?? null) ? $item['content'] : [],
            ['title', 'subtitle', 'body', 'button_label', 'button_url', 'image_url', 'map_url'],
            6000
        ));
        $styleInput = is_array($item['style'] ?? null) ? $item['style'] : [];
        $style = array_merge($definition['style'], sanitize_builder_map(
            $styleInput,
            ['regionalScene', 'regionalMotion', 'backgroundColor', 'textColor', 'accentColor', 'headingColor', 'canvasWidth', 'alignment', 'titleAlignment', 'subtitleAlignment', 'bodyAlignment', 'titleMaxWidth', 'subtitleMaxWidth', 'bodyMaxWidth', 'paddingTop', 'paddingBottom', 'minHeight', 'fontFamily', 'titleFontFamily', 'subtitleFontFamily', 'bodyFontFamily', 'titleSize', 'subtitleSize', 'bodySize', 'titleWeight', 'subtitleWeight', 'bodyWeight', 'titleLineHeight', 'subtitleLineHeight', 'bodyLineHeight', 'titleLetterSpacing', 'subtitleLetterSpacing', 'bodyLetterSpacing', 'titleTransform', 'animation', 'backgroundImage', 'backgroundPositionX', 'backgroundPositionY', 'backgroundScale', 'coverMediaMode', 'overlay', 'borderStyle', 'borderColor', 'borderWidth', 'borderRadius', 'borderAnimation', 'borderInset', 'mediaLayout', 'mediaHeight', 'cinematicMotion', 'cinematicDuration', 'cinematicDelay', 'cinematicParallax', 'slideTransition', 'slideTransitionDuration', 'loaderStyle', 'loaderText', 'loaderDuration', 'navigationStyle', 'musicStyle', 'ambientEffect'],
            1000
        ));
        $style = array_merge($style, \App\Support\InvitationSectionEditor::metadata($styleInput));
        if (($styleInput['backgroundFallback'] ?? '') === 'none') {
            $style['backgroundFallback'] = 'none';
        }
        if ((int) ($styleInput['sourceTemplate'] ?? 0) > 0) {
            $style['sourceTemplate'] = (int) $styleInput['sourceTemplate'];
            if (in_array($styleInput['sourceProvider'] ?? '', \App\Support\ImportedTemplateCatalog::PROVIDERS, true)) {
                $style['sourceProvider'] = $styleInput['sourceProvider'];
            }
        }
        if ((int) ($styleInput['importedSource'] ?? 0) > 0 && is_array($styleInput['sourceComposition'] ?? null)) {
            $style['importedSource'] = (int) $styleInput['importedSource'];
            $style['sourceComposition'] = \App\Support\ImportedTemplateCatalog::normalizeComposition($styleInput['sourceComposition']);
        }
        $fallbackColors = $type === 'cover'
            ? ['backgroundColor' => '#253633', 'textColor' => '#ffffff', 'accentColor' => '#2f756c']
            : ($type === 'footer'
                ? ['backgroundColor' => '#202a2f', 'textColor' => '#ffffff', 'accentColor' => '#63a59a']
                : ['backgroundColor' => '#ffffff', 'textColor' => '#263238', 'accentColor' => '#2f756c']);
        foreach ($fallbackColors as $colorField => $fallbackColor) {
            if (!preg_match('/^#[0-9a-f]{6}$/i', trim((string)($style[$colorField] ?? '')))) {
                $style[$colorField] = $fallbackColor;
            }
        }
        if ($type === 'cover' && (float)($style['minHeight'] ?? 0) < 520) $style['minHeight'] = 880;
        $style = array_merge($style, normalize_builder_cover_media($styleInput + $style));
        $style['decorations'] = normalize_builder_decorations($styleInput['decorations'] ?? ($definition['style']['decorations'] ?? []));
        $style['elements'] = normalize_builder_elements($styleInput['elements'] ?? ($definition['style']['elements'] ?? []));
        $style['mediaItems'] = normalize_builder_media_items($styleInput['mediaItems'] ?? ($definition['style']['mediaItems'] ?? []));
        $style['mediaLayout'] = normalize_builder_media_layout($styleInput['mediaLayout'] ?? ($definition['style']['mediaLayout'] ?? 'free'));
        $style['mediaHeight'] = (int)max(240, min(1200, (int)($styleInput['mediaHeight'] ?? ($definition['style']['mediaHeight'] ?? 560))));
        $style['frame'] = normalize_builder_frame($styleInput['frame'] ?? ($definition['style']['frame'] ?? []));
        $style['opening'] = $type === 'cover'
            ? normalize_builder_opening($styleInput['opening'] ?? ($definition['style']['opening'] ?? []))
            : normalize_builder_opening([]);
        $style = array_merge($style, normalize_builder_section_motion($styleInput + $style));
        $style = array_merge($style, normalize_builder_slide_transition($styleInput + $style));
        $style = array_merge($style, $type === 'cover' ? normalize_builder_experience($styleInput + $style) : normalize_builder_experience(['loaderStyle' => 'none', 'navigationStyle' => 'none']));
        $visible = array_key_exists('visible', $item) ? (bool)$item['visible'] : true;
        if ($type === 'cover') {
            if ($hasCover) continue;
            $hasCover = true;
            $visible = true;
        }
        $normalized[] = [
            'uid' => $uid,
            'type' => $type,
            'position' => ($index + 1) * 10,
            'content' => $content,
            'style' => $style,
            'visible' => $visible,
        ];
    }
    if (!$hasCover) {
        $definition = $definitions['cover'];
        array_unshift($normalized, [
            'uid' => visual_block_uid(), 'type' => 'cover', 'position' => 0,
            'content' => $definition['content'], 'style' => $definition['style'], 'visible' => true,
        ]);
    } else {
        foreach ($normalized as $index => $item) {
            if (($item['type'] ?? '') !== 'cover') continue;
            if ($index > 0) {
                $cover = $item;
                array_splice($normalized, $index, 1);
                array_unshift($normalized, $cover);
            }
            break;
        }
    }
    foreach ($normalized as $index => &$item) $item['position'] = ($index + 1) * 10;
    unset($item);
    return $normalized;
}

function save_wedding_blocks(int $weddingId, array $items): array
{
    $pdo = db();
    // Pastikan schema sebelum memulai transaksi. Bila fungsi ini dipanggil
    // dari transaksi autosave, endpoint sudah memastikan schema lebih dulu.
    if (!$pdo->inTransaction()) {
        ensure_visual_builder_schema();
    }
    $normalized = normalize_visual_blocks($items);
    $ownsTransaction = !$pdo->inTransaction();
    if ($ownsTransaction) $pdo->beginTransaction();
    try {
        $pdo->prepare('DELETE FROM wedding_blocks WHERE wedding_id=?')->execute([$weddingId]);
        $insert = $pdo->prepare('INSERT INTO wedding_blocks (wedding_id, block_uid, block_type, position, content_json, style_json, is_visible) VALUES (?,?,?,?,?,?,?)');
        foreach ($normalized as $item) {
            $insert->execute([
                $weddingId, $item['uid'], $item['type'], $item['position'],
                json_encode($item['content'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                json_encode($item['style'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                $item['visible'] ? 1 : 0,
            ]);
        }
        if ($ownsTransaction) $pdo->commit();
    } catch (Throwable $error) {
        if ($ownsTransaction && $pdo->inTransaction()) $pdo->rollBack();
        throw $error;
    }
    return $normalized;
}

function wedding_block_inline_style(array $style): string
{
    $declarations = [];
    $colorKeys = ['backgroundColor' => 'background-color', 'textColor' => 'color', 'accentColor' => '--block-accent', 'headingColor' => '--block-heading-color'];
    if (!empty($style['canvasWidth'])) {
        $declarations[] = 'max-width:' . max(320, min(960, (int)$style['canvasWidth'])) . 'px;width:100%;margin-inline:auto';
    }
    foreach ($colorKeys as $key => $cssName) {
        $value = trim((string)($style[$key] ?? ''));
        if ($value && preg_match('/^(#[0-9a-fA-F]{3,8}|rgba?\([0-9., %]+\)|hsla?\([0-9., %]+\))$/', $value)) {
            $declarations[] = $cssName . ':' . $value;
        }
    }
    $alignment = (string)($style['alignment'] ?? 'center');
    if (!in_array($alignment, ['left', 'center', 'right'], true)) $alignment = 'center';
    $declarations[] = 'text-align:' . $alignment;
    $declarations[] = '--block-align:' . $alignment;
    foreach (['titleAlignment' => '--block-title-align', 'subtitleAlignment' => '--block-subtitle-align', 'bodyAlignment' => '--block-body-align'] as $key => $cssVar) {
        $value = (string)($style[$key] ?? $alignment);
        if (!in_array($value, ['left', 'center', 'right'], true)) $value = $alignment;
        $declarations[] = $cssVar . ':' . $value;
    }
    $titleMaxWidth = max(240, min(1600, (int)($style['titleMaxWidth'] ?? 900)));
    $subtitleMaxWidth = max(240, min(1600, (int)($style['subtitleMaxWidth'] ?? 720)));
    $bodyMaxWidth = max(240, min(1600, (int)($style['bodyMaxWidth'] ?? 760)));
    $declarations[] = '--block-title-max-width:' . $titleMaxWidth . 'px';
    $declarations[] = '--block-subtitle-max-width:' . $subtitleMaxWidth . 'px';
    $declarations[] = '--block-body-max-width:' . $bodyMaxWidth . 'px';
    $paddingTop = max(0, min(240, (int)($style['paddingTop'] ?? 72)));
    $paddingBottom = max(0, min(240, (int)($style['paddingBottom'] ?? 72)));
    $minHeight = max(0, min(1600, (int)($style['minHeight'] ?? 0)));
    $titleSize = max(18, min(120, (int)($style['titleSize'] ?? 42)));
    $subtitleSize = max(10, min(72, (int)($style['subtitleSize'] ?? 18)));
    $bodySize = max(10, min(40, (int)($style['bodySize'] ?? 16)));
    $titleWeight = max(100, min(900, (int)($style['titleWeight'] ?? 700)));
    $subtitleWeight = max(100, min(900, (int)($style['subtitleWeight'] ?? 600)));
    $bodyWeight = max(100, min(900, (int)($style['bodyWeight'] ?? 400)));
    $titleLineHeight = max(0.8, min(2.4, (float)($style['titleLineHeight'] ?? 1.12)));
    $subtitleLineHeight = max(0.8, min(2.4, (float)($style['subtitleLineHeight'] ?? 1.45)));
    $bodyLineHeight = max(0.8, min(2.6, (float)($style['bodyLineHeight'] ?? 1.75)));
    $titleLetterSpacing = max(-4, min(20, (float)($style['titleLetterSpacing'] ?? 0)));
    $subtitleLetterSpacing = max(-4, min(20, (float)($style['subtitleLetterSpacing'] ?? 0)));
    $bodyLetterSpacing = max(-2, min(12, (float)($style['bodyLetterSpacing'] ?? 0)));
    $declarations[] = '--block-padding-top:' . $paddingTop . 'px';
    $declarations[] = '--block-padding-bottom:' . $paddingBottom . 'px';
    if ($minHeight > 0) $declarations[] = 'min-height:' . $minHeight . 'px';
    $declarations[] = '--block-title-size:' . $titleSize . 'px';
    $declarations[] = '--block-subtitle-size:' . $subtitleSize . 'px';
    $declarations[] = '--block-body-size:' . $bodySize . 'px';
    $declarations[] = '--block-title-weight:' . $titleWeight;
    $declarations[] = '--block-subtitle-weight:' . $subtitleWeight;
    $declarations[] = '--block-body-weight:' . $bodyWeight;
    $declarations[] = '--block-title-line-height:' . rtrim(rtrim(number_format($titleLineHeight, 2, '.', ''), '0'), '.');
    $declarations[] = '--block-subtitle-line-height:' . rtrim(rtrim(number_format($subtitleLineHeight, 2, '.', ''), '0'), '.');
    $declarations[] = '--block-body-line-height:' . rtrim(rtrim(number_format($bodyLineHeight, 2, '.', ''), '0'), '.');
    $declarations[] = '--block-title-letter-spacing:' . $titleLetterSpacing . 'px';
    $declarations[] = '--block-subtitle-letter-spacing:' . $subtitleLetterSpacing . 'px';
    $declarations[] = '--block-body-letter-spacing:' . $bodyLetterSpacing . 'px';
    $transform = (string)($style['titleTransform'] ?? 'none');
    if (!in_array($transform, ['none', 'uppercase', 'lowercase', 'capitalize'], true)) $transform = 'none';
    $declarations[] = '--block-title-transform:' . $transform;
    $borderColor = trim((string)($style['borderColor'] ?? '#b68b2d'));
    if (!preg_match('/^(#[0-9a-fA-F]{3,8}|rgba?\([0-9., %]+\)|hsla?\([0-9., %]+\))$/', $borderColor)) $borderColor = '#b68b2d';
    $declarations[] = '--block-border-color:' . $borderColor;
    $declarations[] = '--block-border-width:' . max(1, min(12, (int)($style['borderWidth'] ?? 2))) . 'px';
    $declarations[] = '--block-border-radius:' . max(0, min(80, (int)($style['borderRadius'] ?? 0))) . 'px';
    $declarations[] = '--block-border-inset:' . max(0, min(60, (int)($style['borderInset'] ?? 18))) . 'px';
    $fonts = ['inherit' => 'inherit'];
    foreach ((array)config('invitation-builder.font_families', []) as $fontKey => $font) {
        if (is_array($font) && !empty($font['stack'])) $fonts[(string)$fontKey] = (string)$font['stack'];
    }
    $baseFont = (string)($style['fontFamily'] ?? 'inherit');
    $titleFont = (string)($style['titleFontFamily'] ?? 'inherit');
    $subtitleFont = (string)($style['subtitleFontFamily'] ?? 'inherit');
    $bodyFont = (string)($style['bodyFontFamily'] ?? 'inherit');
    $declarations[] = '--block-font:' . ($fonts[$baseFont] ?? 'inherit');
    $declarations[] = '--block-title-font:' . ($titleFont === 'inherit' ? 'var(--block-font,inherit)' : ($fonts[$titleFont] ?? 'var(--block-font,inherit)'));
    $declarations[] = '--block-subtitle-font:' . ($subtitleFont === 'inherit' ? 'var(--block-font,inherit)' : ($fonts[$subtitleFont] ?? 'var(--block-font,inherit)'));
    $declarations[] = '--block-body-font:' . ($bodyFont === 'inherit' ? 'var(--block-font,inherit)' : ($fonts[$bodyFont] ?? 'var(--block-font,inherit)'));
    $coverMedia = normalize_builder_cover_media($style);
    $declarations[] = '--cover-photo-x:' . $coverMedia['backgroundPositionX'] . '%';
    $declarations[] = '--cover-photo-y:' . $coverMedia['backgroundPositionY'] . '%';
    $declarations[] = '--cover-photo-scale:' . ($coverMedia['backgroundScale'] / 100);
    $backgroundImage = safe_public_url(trim((string)($style['backgroundImage'] ?? '')), true);
    if ($backgroundImage !== '') {
        $safeUrl = str_replace(["'", '"', ')', '('], '', $backgroundImage);
        $overlay = max(0, min(0.9, (float)($style['overlay'] ?? 0.35)));
        $declarations[] = "background-image:linear-gradient(rgba(0,0,0,{$overlay}),rgba(0,0,0,{$overlay})),url('{$safeUrl}')";
        $declarations[] = $coverMedia['backgroundScale'] > 100 ? 'background-size:' . $coverMedia['backgroundScale'] . '% auto' : 'background-size:cover';
        $declarations[] = 'background-position:' . $coverMedia['backgroundPositionX'] . '% ' . $coverMedia['backgroundPositionY'] . '%';
    } elseif (($style['backgroundFallback'] ?? '') === 'none') {
        $declarations[] = 'background-image:none';
    }
    return implode(';', $declarations);
}

function wedding_block_border_classes(array $style): string
{
    $borderStyle = (string)($style['borderStyle'] ?? 'none');
    $borderAnimation = (string)($style['borderAnimation'] ?? 'none');
    $styles = array_keys((array)config('invitation-builder.border_styles', []));
    $animations = array_keys((array)config('invitation-builder.border_animations', []));
    if (!in_array($borderStyle, $styles, true)) $borderStyle = 'none';
    if (!in_array($borderAnimation, $animations, true)) $borderAnimation = 'none';
    return ' block-border-' . $borderStyle . ' block-border-animation-' . $borderAnimation;
}

function apply_invitation_type_defaults(int $weddingId, string $type): array
{
    $type = normalize_invitation_type($type);
    $profile = invitation_type_catalog()[$type];
    $blocks = [];
    foreach (get_wedding_blocks($weddingId) as $block) {
        $content = $block['content'];
        if ($block['block_type'] === 'cover') {
            $content['title'] = (string)$profile['cover_title'];
            $content['subtitle'] = (string)$profile['cover_subtitle'];
        } elseif ($block['block_type'] === 'couple') {
            $content['title'] = (string)$profile['profile_title'];
        } elseif ($block['block_type'] === 'intro' && $type !== 'wedding') {
            $content['title'] = 'Selamat Datang';
            $content['subtitle'] = 'Kehadiran Anda sangat berarti bagi kami.';
            $content['body'] = 'Silakan lihat detail acara dan konfirmasikan kehadiran melalui undangan ini.';
        } elseif ($block['block_type'] === 'story' && $type !== 'wedding') {
            $content['title'] = 'Perjalanan & Pencapaian';
            $content['body'] = "Awal|Cerita dimulai dari sini.\nPerjalanan|Tulis milestone penting acara.\nHari Acara|Mari merayakan bersama.";
        } elseif ($block['block_type'] === 'footer') {
            $content['body'] = 'Terima kasih atas perhatian, doa, dan kehadiran Anda.';
        }
        $blocks[] = [
            'uid' => $block['block_uid'], 'type' => $block['block_type'], 'visible' => (bool)$block['is_visible'],
            'content' => $content, 'style' => $block['style'],
        ];
    }
    return save_wedding_blocks($weddingId, $blocks);
}
function wedding_block_animation_class(array $style): string
{
    $animation = (string)($style['animation'] ?? 'fade-up');
    return in_array($animation, ['none', 'fade-up', 'fade-down', 'fade-left', 'fade-right', 'fade-in', 'zoom-in', 'zoom-out', 'slide-left', 'slide-right', 'flip-up', 'rotate-in', 'blur-in', 'bounce-in'], true) ? ' block-animation-' . $animation : ' block-animation-fade-up';
}


function ensure_media_schema(): void
{
    if (!schema_write_allowed()) return;
    static $done = false;
    if ($done) return;
    $pdo = db();
    if ($pdo->inTransaction()) return;
    $pdo->exec("CREATE TABLE IF NOT EXISTS media_assets (
        id BIGINT AUTO_INCREMENT PRIMARY KEY,
        wedding_id INT NOT NULL,
        user_id INT NOT NULL,
        asset_type ENUM('image','audio','video') NOT NULL,
        original_name VARCHAR(255) NOT NULL,
        stored_name VARCHAR(255) NOT NULL,
        relative_path VARCHAR(600) NOT NULL,
        mime_type VARCHAR(120) NOT NULL,
        file_size BIGINT NOT NULL DEFAULT 0,
        width INT DEFAULT NULL,
        height INT DEFAULT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        KEY idx_media_wedding (wedding_id, asset_type),
        KEY idx_media_user (user_id),
        UNIQUE KEY unique_media_path (relative_path),
        CONSTRAINT fk_media_wedding FOREIGN KEY (wedding_id) REFERENCES weddings(id) ON DELETE CASCADE,
        CONSTRAINT fk_media_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

    $columns = [
        'max_storage_mb' => "ALTER TABLE packages ADD COLUMN max_storage_mb INT NOT NULL DEFAULT 25 AFTER max_gallery",
        'max_upload_mb' => "ALTER TABLE packages ADD COLUMN max_upload_mb INT NOT NULL DEFAULT 8 AFTER max_storage_mb",
    ];
    $schemaUpgraded = false;
    foreach ($columns as $name => $sql) {
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='packages' AND COLUMN_NAME=?");
        $stmt->execute([$name]);
        if ((int)$stmt->fetchColumn() === 0) {
            $pdo->exec($sql);
            $schemaUpgraded = true;
        }
    }
    if ($schemaUpgraded) {
        $pdo->exec("UPDATE packages SET max_storage_mb=25,max_upload_mb=8 WHERE slug='free'");
        $pdo->exec("UPDATE packages SET max_storage_mb=200,max_upload_mb=12 WHERE slug='basic'");
        $pdo->exec("UPDATE packages SET max_storage_mb=1024,max_upload_mb=20 WHERE slug='premium'");
    }

    // v4.9.2: repair assets uploaded by a Super Admin on behalf of another tenant.
    $pdo->exec("CREATE TABLE IF NOT EXISTS app_migrations (
        migration_key VARCHAR(120) PRIMARY KEY,
        applied_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    $migrationKey = 'v4.9.2-media-owner-consistency';
    $migrationCheck = $pdo->prepare('SELECT migration_key FROM app_migrations WHERE migration_key=? LIMIT 1');
    $migrationCheck->execute([$migrationKey]);
    if (!$migrationCheck->fetchColumn()) {
        $pdo->exec('UPDATE media_assets m JOIN weddings w ON w.id=m.wedding_id SET m.user_id=w.user_id WHERE m.user_id<>w.user_id');
        $migrationInsert = $pdo->prepare('INSERT IGNORE INTO app_migrations (migration_key) VALUES (?)');
        $migrationInsert->execute([$migrationKey]);
    }
    $done = true;
}


function ensure_template_media_schema(): void
{
    if (!schema_write_allowed()) return;
    static $done = false;
    if ($done || db()->inTransaction()) return;
    db()->exec("CREATE TABLE IF NOT EXISTS template_media_assets (
        id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        template_id INT NOT NULL,
        user_id INT NOT NULL,
        asset_type VARCHAR(20) NOT NULL DEFAULT 'image',
        original_name VARCHAR(255) NOT NULL,
        stored_name VARCHAR(255) NOT NULL,
        relative_path VARCHAR(600) NOT NULL,
        mime_type VARCHAR(120) NOT NULL,
        file_size BIGINT UNSIGNED NOT NULL DEFAULT 0,
        width INT UNSIGNED DEFAULT NULL,
        height INT UNSIGNED DEFAULT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        UNIQUE KEY unique_template_media_path (relative_path),
        KEY idx_template_media_type (template_id,asset_type),
        KEY idx_template_media_user (user_id,created_at),
        CONSTRAINT fk_template_media_template FOREIGN KEY (template_id) REFERENCES wedding_templates(id) ON DELETE CASCADE,
        CONSTRAINT fk_template_media_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    $done = true;
}

function get_template_media(int $templateId, ?string $type = null): array
{
    ensure_template_media_schema();
    $sql = 'SELECT * FROM template_media_assets WHERE template_id=?';
    $params = [$templateId];
    if (in_array($type, ['image', 'audio', 'video'], true)) {
        $sql .= ' AND asset_type=?';
        $params[] = $type;
    }
    $sql .= ' ORDER BY created_at DESC,id DESC';
    $stmt = db()->prepare($sql);
    $stmt->execute($params);
    $rows = $stmt->fetchAll();
    foreach ($rows as &$row) $row['url'] = base_url((string)$row['relative_path']);
    unset($row);
    return $rows;
}

function upload_template_media(array $template, array $user, array $file, string $type = 'image'): array
{
    ensure_template_media_schema();
    if (!is_super_admin($user)) throw new RuntimeException('Akses upload template ditolak.');
    if (!in_array($type, ['image', 'video'], true)) throw new InvalidArgumentException('Jenis media template tidak didukung.');
    $error = (int)($file['error'] ?? UPLOAD_ERR_NO_FILE);
    if ($error !== UPLOAD_ERR_OK) {
        $messages = [UPLOAD_ERR_INI_SIZE => 'File melebihi batas upload server.', UPLOAD_ERR_FORM_SIZE => 'File terlalu besar.', UPLOAD_ERR_PARTIAL => 'Upload tidak selesai.', UPLOAD_ERR_NO_FILE => 'Pilih file terlebih dahulu.'];
        throw new RuntimeException($messages[$error] ?? 'Upload gagal dengan kode ' . $error . '.');
    }
    $tmp = (string)($file['tmp_name'] ?? '');
    if (!is_uploaded_file($tmp)) throw new RuntimeException('Sumber upload tidak valid.');
    $size = (int)($file['size'] ?? 0);
    if ($size <= 0 || $size > media_upload_limit($user)) throw new RuntimeException('Ukuran file melewati batas ' . format_bytes(media_upload_limit($user)) . '.');
    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = (string)$finfo->file($tmp);
    $map = media_mime_map($type);
    if (!isset($map[$mime])) throw new RuntimeException($type === 'video' ? 'Opening harus GIF, MP4, atau WebM.' : 'Format gambar harus JPG, PNG, atau WebP.');
    $templateId = (int)$template['id'];
    $relativeDir = 'uploads/templates/' . $templateId . '/' . ($type === 'video' ? 'openings' : 'images');
    $absoluteDir = adana_public_path($relativeDir);
    if (!is_dir($absoluteDir) && !mkdir($absoluteDir, 0755, true) && !is_dir($absoluteDir)) throw new RuntimeException('Folder upload template tidak dapat dibuat.');
    $extension = $map[$mime];
    $stored = date('YmdHis') . '-' . bin2hex(random_bytes(8)) . '.' . $extension;
    $absolute = $absoluteDir . DIRECTORY_SEPARATOR . $stored;
    $width = null;
    $height = null;
    if ($type === 'image') {
        [$width, $height] = optimize_uploaded_image($tmp, $absolute, $mime);
    } else {
        $info = $mime === 'image/gif' ? @getimagesize($tmp) : false;
        if (is_array($info)) [$width, $height] = [(int)$info[0], (int)$info[1]];
        if (!move_uploaded_file($tmp, $absolute)) throw new RuntimeException('Gagal memindahkan file opening.');
    }
    $actualSize = (int)@filesize($absolute);
    if ($actualSize <= 0) {
        @unlink($absolute);
        throw new RuntimeException('File hasil upload tidak valid.');
    }
    $relativePath = $relativeDir . '/' . $stored;
    $original = preg_replace('/[^\pL\pN._ -]+/u', '-', trim((string)($file['name'] ?? 'media'))) ?: 'media.' . $extension;
    $original = limit_text($original, 255);
    try {
        $stmt = db()->prepare('INSERT INTO template_media_assets (template_id,user_id,asset_type,original_name,stored_name,relative_path,mime_type,file_size,width,height) VALUES (?,?,?,?,?,?,?,?,?,?)');
        $stmt->execute([$templateId, (int)$user['id'], $type, $original, $stored, $relativePath, $mime, $actualSize, $width, $height]);
    } catch (Throwable $error) {
        @unlink($absolute);
        throw $error;
    }
    $id = (int)db()->lastInsertId();
    $stmt = db()->prepare('SELECT * FROM template_media_assets WHERE id=?');
    $stmt->execute([$id]);
    $asset = $stmt->fetch();
    $asset['url'] = base_url((string)$asset['relative_path']);
    return $asset;
}

function ensure_package_discount_schema(): void
{
    if (!schema_write_allowed()) return;
    static $done = false;
    if ($done) return;
    $pdo = db();
    if ($pdo->inTransaction()) return;

    $columns = [
        'discount_type' => "ALTER TABLE packages ADD COLUMN discount_type ENUM('none','percent','fixed') NOT NULL DEFAULT 'none' AFTER price",
        'discount_value' => "ALTER TABLE packages ADD COLUMN discount_value INT NOT NULL DEFAULT 0 AFTER discount_type",
        'discount_label' => "ALTER TABLE packages ADD COLUMN discount_label VARCHAR(80) DEFAULT NULL AFTER discount_value",
        'discount_start_at' => "ALTER TABLE packages ADD COLUMN discount_start_at DATETIME DEFAULT NULL AFTER discount_label",
        'discount_end_at' => "ALTER TABLE packages ADD COLUMN discount_end_at DATETIME DEFAULT NULL AFTER discount_start_at",
    ];

    foreach ($columns as $name => $sql) {
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='packages' AND COLUMN_NAME=?");
        $stmt->execute([$name]);
        if ((int)$stmt->fetchColumn() === 0) {
            $pdo->exec($sql);
        }
    }
    $done = true;
}

function normalize_package_discount_input(array $source): array
{
    $type = (string)($source['discount_type'] ?? 'none');
    if (!in_array($type, ['none', 'percent', 'fixed'], true)) {
        $type = 'none';
    }
    $value = max(0, (int)($source['discount_value'] ?? 0));
    if ($type === 'percent') {
        $value = min(100, $value);
    }
    if ($type === 'none' || $value < 1) {
        $type = 'none';
        $value = 0;
    }

    $label = trim((string)($source['discount_label'] ?? ''));
    $label = function_exists('mb_substr') ? mb_substr($label, 0, 80) : substr($label, 0, 80);
    $start = trim((string)($source['discount_start_at'] ?? ''));
    $end = trim((string)($source['discount_end_at'] ?? ''));
    $start = $start !== '' ? str_replace('T', ' ', $start) . (strlen($start) === 16 ? ':00' : '') : null;
    $end = $end !== '' ? str_replace('T', ' ', $end) . (strlen($end) === 16 ? ':00' : '') : null;
    if ($start && strtotime($start) === false) $start = null;
    if ($end && strtotime($end) === false) $end = null;

    if ($start && $end && strtotime($end) < strtotime($start)) {
        [$start, $end] = [$end, $start];
    }

    return [
        'discount_type' => $type,
        'discount_value' => $value,
        'discount_label' => $label !== '' ? $label : null,
        'discount_start_at' => $start,
        'discount_end_at' => $end,
    ];
}

function package_discount_details(array $package, ?int $timestamp = null): array
{
    $timestamp = $timestamp ?? time();
    $normalPrice = max(0, (int)($package['price'] ?? 0));
    $type = (string)($package['discount_type'] ?? 'none');
    $value = max(0, (int)($package['discount_value'] ?? 0));
    $startAt = !empty($package['discount_start_at']) ? strtotime((string)$package['discount_start_at']) : null;
    $endAt = !empty($package['discount_end_at']) ? strtotime((string)$package['discount_end_at']) : null;

    $withinPeriod = (!$startAt || $timestamp >= $startAt) && (!$endAt || $timestamp <= $endAt);
    $configured = in_array($type, ['percent', 'fixed'], true) && $value > 0 && $normalPrice > 0;
    $active = $configured && $withinPeriod;

    $discountAmount = 0;
    if ($active) {
        if ($type === 'percent') {
            $discountAmount = (int)round($normalPrice * min(100, $value) / 100);
        } else {
            $discountAmount = min($normalPrice, $value);
        }
    }
    $finalPrice = max(0, $normalPrice - $discountAmount);

    $status = 'none';
    if ($configured && !$withinPeriod) {
        $status = ($startAt && $timestamp < $startAt) ? 'scheduled' : 'expired';
    } elseif ($active) {
        $status = 'active';
    }

    $badge = trim((string)($package['discount_label'] ?? ''));
    if ($badge === '' && $active) {
        $badge = $type === 'percent' ? 'Diskon ' . min(100, $value) . '%' : 'Promo ' . format_rupiah($discountAmount);
    }

    return [
        'active' => $active,
        'configured' => $configured,
        'status' => $status,
        'type' => $type,
        'value' => $value,
        'normal_price' => $normalPrice,
        'discount_amount' => $discountAmount,
        'final_price' => $finalPrice,
        'badge' => $badge,
        'start_at' => $package['discount_start_at'] ?? null,
        'end_at' => $package['discount_end_at'] ?? null,
    ];
}

function package_discount_period_label(array $discount): string
{
    $start = !empty($discount['start_at']) ? date('d M Y H:i', strtotime((string)$discount['start_at'])) : null;
    $end = !empty($discount['end_at']) ? date('d M Y H:i', strtotime((string)$discount['end_at'])) : null;
    if ($start && $end) return $start . ' – ' . $end;
    if ($start) return 'Mulai ' . $start;
    if ($end) return 'Sampai ' . $end;
    return 'Tanpa batas periode';
}

function media_upload_root(): string
{
    return adana_public_path('uploads');
}

function media_asset_url(array $asset): string
{
    return base_url((string)$asset['relative_path']);
}

function format_bytes(int $bytes): string
{
    if ($bytes < 1024) return $bytes . ' B';
    $units = ['KB', 'MB', 'GB', 'TB'];
    $value = $bytes / 1024;
    foreach ($units as $unit) {
        if ($value < 1024 || $unit === 'TB') return number_format($value, $value >= 100 ? 0 : 1, ',', '.') . ' ' . $unit;
        $value /= 1024;
    }
    return $bytes . ' B';
}

function media_storage_usage(int $userId): int
{
    ensure_media_schema();
    $stmt = db()->prepare('SELECT COALESCE(SUM(file_size),0) FROM media_assets WHERE user_id=?');
    $stmt->execute([$userId]);
    return (int)$stmt->fetchColumn();
}

function media_storage_limit(array $user): int
{
    if (is_super_admin($user)) return PHP_INT_MAX;
    return max(1, (int)($user['max_storage_mb'] ?? 25)) * 1024 * 1024;
}

function media_upload_limit(array $user): int
{
    if (is_super_admin($user)) return 50 * 1024 * 1024;
    return max(1, (int)($user['max_upload_mb'] ?? 8)) * 1024 * 1024;
}

function get_wedding_media(int $weddingId, ?string $type = null): array
{
    ensure_media_schema();
    $sql = 'SELECT * FROM media_assets WHERE wedding_id=?';
    $params = [$weddingId];
    if (in_array($type, ['image', 'audio', 'video'], true)) {
        $sql .= ' AND asset_type=?';
        $params[] = $type;
    }
    $sql .= ' ORDER BY created_at DESC, id DESC';
    $stmt = db()->prepare($sql);
    $stmt->execute($params);
    $rows = $stmt->fetchAll();
    foreach ($rows as &$row) $row['url'] = media_asset_url($row);
    unset($row);
    return $rows;
}

function create_media_directory(int $weddingId, string $type): array
{
    $folder = $type === 'audio' ? 'audio' : ($type === 'video' ? 'openings' : 'images');
    $relative = 'uploads/weddings/' . $weddingId . '/' . $folder;
    $absolute = adana_public_path($relative);
    if (!is_dir($absolute) && !mkdir($absolute, 0755, true) && !is_dir($absolute)) {
        throw new RuntimeException('Folder upload tidak dapat dibuat. Periksa permission folder uploads.');
    }
    $protect = $absolute . DIRECTORY_SEPARATOR . '.htaccess';
    if (!is_file($protect)) {
        @file_put_contents($protect, "Options -Indexes\n<FilesMatch \"\\.(php|phtml|phar|cgi|pl|py|sh)$\">\nRequire all denied\n</FilesMatch>\n");
    }
    return [$relative, $absolute];
}

function media_mime_map(string $type): array
{
    if ($type === 'audio') {
        return [
            'audio/mpeg' => 'mp3',
            'audio/mp3' => 'mp3',
            'audio/mp4' => 'm4a',
            'audio/x-m4a' => 'm4a',
            'audio/ogg' => 'ogg',
        ];
    }
    if ($type === 'video') {
        return [
            'image/gif' => 'gif',
            'video/mp4' => 'mp4',
            'video/webm' => 'webm',
        ];
    }
    return [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
    ];
}

function optimize_uploaded_image(string $source, string $destination, string $mime): array
{
    $info = @getimagesize($source);
    if (!$info) throw new RuntimeException('File gambar tidak valid atau rusak.');
    [$width, $height] = $info;
    if ((int)$width * (int)$height > 40000000) throw new RuntimeException('Resolusi gambar terlalu besar. Maksimal 40 megapixel.');
    $maxSide = 2200;
    $ratio = min(1, $maxSide / max($width, $height));
    $newWidth = max(1, (int)round($width * $ratio));
    $newHeight = max(1, (int)round($height * $ratio));

    $create = ['image/jpeg' => 'imagecreatefromjpeg', 'image/png' => 'imagecreatefrompng', 'image/webp' => 'imagecreatefromwebp'];
    $save = ['image/jpeg' => 'imagejpeg', 'image/png' => 'imagepng', 'image/webp' => 'imagewebp'];
    if (!extension_loaded('gd') || !isset($create[$mime], $save[$mime]) || !function_exists($create[$mime]) || !function_exists($save[$mime])) {
        if (!move_uploaded_file($source, $destination)) throw new RuntimeException('Gagal memindahkan gambar ke penyimpanan.');
        return [$width, $height];
    }

    $src = @$create[$mime]($source);
    if (!$src) throw new RuntimeException('Gambar tidak dapat diproses.');
    $dst = imagecreatetruecolor($newWidth, $newHeight);
    if ($mime !== 'image/jpeg') {
        imagealphablending($dst, false);
        imagesavealpha($dst, true);
        $transparent = imagecolorallocatealpha($dst, 0, 0, 0, 127);
        imagefilledrectangle($dst, 0, 0, $newWidth, $newHeight, $transparent);
    }
    imagecopyresampled($dst, $src, 0, 0, 0, 0, $newWidth, $newHeight, $width, $height);
    $ok = $mime === 'image/png' ? imagepng($dst, $destination, 7) : ($mime === 'image/webp' ? imagewebp($dst, $destination, 82) : imagejpeg($dst, $destination, 84));
    imagedestroy($src);
    imagedestroy($dst);
    if (!$ok) throw new RuntimeException('Gagal menyimpan hasil optimasi gambar.');
    return [$newWidth, $newHeight];
}

function upload_wedding_media(array $wedding, array $user, array $file, string $type): array
{
    ensure_media_schema();
    if (!in_array($type, ['image', 'audio', 'video'], true)) throw new InvalidArgumentException('Jenis media tidak didukung.');
    if ($type === 'audio' && !is_super_admin($user) && empty($user['allow_music'])) {
        throw new RuntimeException('Upload musik tidak tersedia pada paket akun ini.');
    }
    $error = (int)($file['error'] ?? UPLOAD_ERR_NO_FILE);
    if ($error !== UPLOAD_ERR_OK) {
        $messages = [UPLOAD_ERR_INI_SIZE => 'File melebihi batas upload server.', UPLOAD_ERR_FORM_SIZE => 'File terlalu besar.', UPLOAD_ERR_PARTIAL => 'Upload file tidak selesai.', UPLOAD_ERR_NO_FILE => 'Pilih file terlebih dahulu.'];
        throw new RuntimeException($messages[$error] ?? 'Upload gagal dengan kode ' . $error . '.');
    }
    $tmp = (string)($file['tmp_name'] ?? '');
    if (!is_uploaded_file($tmp)) throw new RuntimeException('Sumber upload tidak valid.');
    $size = (int)($file['size'] ?? 0);
    if ($size <= 0 || $size > media_upload_limit($user)) {
        throw new RuntimeException('Ukuran file melewati batas ' . format_bytes(media_upload_limit($user)) . '.');
    }
    if (media_storage_usage((int)$user['id']) + $size > media_storage_limit($user)) {
        throw new RuntimeException('Kapasitas penyimpanan paket telah tercapai. Hapus media lama atau upgrade paket.');
    }
    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = (string)$finfo->file($tmp);
    $map = media_mime_map($type);
    if (!isset($map[$mime])) {
        throw new RuntimeException($type === 'image' ? 'Format gambar harus JPG, PNG, atau WebP.' : ($type === 'video' ? 'Opening harus GIF, MP4, atau WebM.' : 'Format musik harus MP3, M4A, atau OGG.')); 
    }
    [$relativeDir, $absoluteDir] = create_media_directory((int)$wedding['id'], $type);
    $extension = $map[$mime];
    $stored = date('YmdHis') . '-' . bin2hex(random_bytes(8)) . '.' . $extension;
    $absolute = $absoluteDir . DIRECTORY_SEPARATOR . $stored;
    $width = null;
    $height = null;
    if ($type === 'image') {
        [$width, $height] = optimize_uploaded_image($tmp, $absolute, $mime);
    } else {
        $info = $type === 'video' && $mime === 'image/gif' ? @getimagesize($tmp) : false;
        if (is_array($info)) [$width, $height] = [(int)$info[0], (int)$info[1]];
        if (!move_uploaded_file($tmp, $absolute)) {
            throw new RuntimeException($type === 'video' ? 'Gagal memindahkan file opening.' : 'Gagal memindahkan file musik ke penyimpanan.');
        }
    }
    $actualSize = (int)@filesize($absolute);
    if ($actualSize <= 0) {
        @unlink($absolute);
        throw new RuntimeException('File hasil upload tidak valid.');
    }
    $relativePath = $relativeDir . '/' . $stored;
    $original = trim((string)($file['name'] ?? 'media'));
    $original = preg_replace('/[^\pL\pN._ -]+/u', '-', $original) ?: 'media.' . $extension;
    $stmt = db()->prepare('INSERT INTO media_assets (wedding_id,user_id,asset_type,original_name,stored_name,relative_path,mime_type,file_size,width,height) VALUES (?,?,?,?,?,?,?,?,?,?)');
    $safeOriginal = function_exists('mb_substr') ? mb_substr($original, 0, 255) : substr($original, 0, 255);
    try {
        $stmt->execute([(int)$wedding['id'], (int)$user['id'], $type, $safeOriginal, $stored, $relativePath, $mime, $actualSize, $width, $height]);
    } catch (Throwable $error) {
        @unlink($absolute);
        throw $error;
    }
    $id = (int)db()->lastInsertId();
    $stmt = db()->prepare('SELECT * FROM media_assets WHERE id=?');
    $stmt->execute([$id]);
    $asset = $stmt->fetch();
    $asset['url'] = media_asset_url($asset);
    return $asset;
}

function media_asset_references(array $asset): array
{
    ensure_visual_builder_schema();
    $url = media_asset_url($asset);
    $refs = [];
    $stmt = db()->prepare('SELECT id FROM weddings WHERE id=? AND (cover_photo=? OR music_url=?)');
    $stmt->execute([$asset['wedding_id'], $url, $url]);
    if ($stmt->fetch()) $refs[] = 'cover atau musik undangan';
    $stmt = db()->prepare('SELECT COUNT(*) FROM wedding_galleries WHERE wedding_id=? AND image_url=?');
    $stmt->execute([$asset['wedding_id'], $url]);
    if ((int)$stmt->fetchColumn() > 0) $refs[] = 'galeri undangan';
    $stmt = db()->prepare('SELECT style_json FROM wedding_blocks WHERE wedding_id=?');
    $stmt->execute([$asset['wedding_id']]);
    foreach ($stmt->fetchAll(PDO::FETCH_COLUMN) as $json) {
        $style = decode_builder_json($json);
        $found = false;
        array_walk_recursive($style, function (mixed $value) use ($url, &$found): void {
            if (is_string($value) && hash_equals($url, $value)) $found = true;
        });
        if ($found) { $refs[] = 'aset visual block builder'; break; }
    }
    return array_values(array_unique($refs));
}

function delete_media_asset(array $asset): void
{
    $references = media_asset_references($asset);
    if ($references) throw new RuntimeException('Media masih dipakai sebagai ' . implode(', ', $references) . '. Lepaskan penggunaannya terlebih dahulu.');
    $absolute = adana_public_path((string)$asset['relative_path']);
    if (is_file($absolute)) @unlink($absolute);
    db()->prepare('DELETE FROM media_assets WHERE id=? AND wedding_id=?')->execute([(int)$asset['id'], (int)$asset['wedding_id']]);
}


/**
 * v4.6.0 — Guest & RSVP Pro schema and helpers.
 * Schema upgrades are idempotent so existing installations can be updated
 * without rerunning the installer.
 */
function ensure_guest_rsvp_schema(): void
{
    if (!schema_write_allowed()) return;
    static $done = false;
    if ($done) return;
    $pdo = db();
    if ($pdo->inTransaction()) return;

    $guestColumns = [
        'guest_email' => "ALTER TABLE wedding_guests ADD COLUMN guest_email VARCHAR(160) DEFAULT NULL AFTER guest_phone",
        'max_pax' => "ALTER TABLE wedding_guests ADD COLUMN max_pax INT NOT NULL DEFAULT 2 AFTER guest_group",
        'notes' => "ALTER TABLE wedding_guests ADD COLUMN notes TEXT DEFAULT NULL AFTER max_pax",
        'sent_at' => "ALTER TABLE wedding_guests ADD COLUMN sent_at DATETIME DEFAULT NULL AFTER is_invited",
        'first_viewed_at' => "ALTER TABLE wedding_guests ADD COLUMN first_viewed_at DATETIME DEFAULT NULL AFTER sent_at",
        'last_viewed_at' => "ALTER TABLE wedding_guests ADD COLUMN last_viewed_at DATETIME DEFAULT NULL AFTER first_viewed_at",
        'visit_count' => "ALTER TABLE wedding_guests ADD COLUMN visit_count INT NOT NULL DEFAULT 0 AFTER last_viewed_at",
        'updated_at' => "ALTER TABLE wedding_guests ADD COLUMN updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP AFTER created_at",
    ];
    foreach ($guestColumns as $column => $sql) {
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='wedding_guests' AND COLUMN_NAME=?");
        $stmt->execute([$column]);
        if ((int)$stmt->fetchColumn() === 0) $pdo->exec($sql);
    }

    $rsvpColumns = [
        'ip_address' => "ALTER TABLE wedding_rsvps ADD COLUMN ip_address VARCHAR(60) DEFAULT NULL AFTER message",
        'user_agent' => "ALTER TABLE wedding_rsvps ADD COLUMN user_agent VARCHAR(255) DEFAULT NULL AFTER ip_address",
        'updated_at' => "ALTER TABLE wedding_rsvps ADD COLUMN updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP AFTER created_at",
    ];
    foreach ($rsvpColumns as $column => $sql) {
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='wedding_rsvps' AND COLUMN_NAME=?");
        $stmt->execute([$column]);
        if ((int)$stmt->fetchColumn() === 0) $pdo->exec($sql);
    }

    $indexes = [
        ['wedding_guests', 'idx_guest_group', 'ALTER TABLE wedding_guests ADD INDEX idx_guest_group (wedding_id, guest_group)'],
        ['wedding_guests', 'idx_guest_tracking', 'ALTER TABLE wedding_guests ADD INDEX idx_guest_tracking (wedding_id, first_viewed_at, sent_at)'],
        ['wedding_rsvps', 'idx_rsvp_guest_latest', 'ALTER TABLE wedding_rsvps ADD INDEX idx_rsvp_guest_latest (wedding_id, guest_id, updated_at)'],
    ];
    foreach ($indexes as [$table, $index, $sql]) {
        $stmt = $pdo->prepare('SELECT COUNT(*) FROM information_schema.STATISTICS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=? AND INDEX_NAME=?');
        $stmt->execute([$table, $index]);
        if ((int)$stmt->fetchColumn() === 0) $pdo->exec($sql);
    }

    $done = true;
}

/**
 * Gift destinations and confirmations are kept separate: owners manage the
 * destination, while guests submit an auditable confirmation record.
 */
function ensure_gift_confirmation_schema(): void
{
    if (!schema_write_allowed()) return;
    static $done = false;
    if ($done) return;
    $pdo = db();
    if ($pdo->inTransaction()) return;

    $giftColumns = [
        'gift_type' => "ALTER TABLE wedding_gifts ADD COLUMN gift_type VARCHAR(24) NOT NULL DEFAULT 'bank' AFTER wedding_id",
        'instructions' => 'ALTER TABLE wedding_gifts ADD COLUMN instructions TEXT DEFAULT NULL AFTER account_name',
        'qr_image' => 'ALTER TABLE wedding_gifts ADD COLUMN qr_image TEXT DEFAULT NULL AFTER instructions',
        'delivery_address' => 'ALTER TABLE wedding_gifts ADD COLUMN delivery_address TEXT DEFAULT NULL AFTER qr_image',
        'is_active' => 'ALTER TABLE wedding_gifts ADD COLUMN is_active TINYINT(1) NOT NULL DEFAULT 1 AFTER sort_order',
    ];
    foreach ($giftColumns as $column => $sql) {
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='wedding_gifts' AND COLUMN_NAME=?");
        $stmt->execute([$column]);
        if ((int)$stmt->fetchColumn() === 0) $pdo->exec($sql);
    }

    $pdo->exec("CREATE TABLE IF NOT EXISTS gift_confirmations (
        id BIGINT AUTO_INCREMENT PRIMARY KEY,
        wedding_id INT NOT NULL,
        guest_id INT DEFAULT NULL,
        wedding_gift_id INT DEFAULT NULL,
        guest_name VARCHAR(160) NOT NULL,
        confirmation_type VARCHAR(24) NOT NULL DEFAULT 'transfer',
        amount DECIMAL(14,2) DEFAULT NULL,
        sender_name VARCHAR(160) DEFAULT NULL,
        sender_account VARCHAR(100) DEFAULT NULL,
        delivery_service VARCHAR(100) DEFAULT NULL,
        gift_description TEXT DEFAULT NULL,
        proof_url TEXT DEFAULT NULL,
        notes TEXT DEFAULT NULL,
        status VARCHAR(24) NOT NULL DEFAULT 'pending',
        ip_address VARCHAR(60) DEFAULT NULL,
        user_agent VARCHAR(255) DEFAULT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        KEY idx_gift_confirmations_wedding (wedding_id, created_at),
        KEY idx_gift_confirmations_status (wedding_id, status),
        CONSTRAINT fk_gift_confirmation_wedding FOREIGN KEY (wedding_id) REFERENCES weddings(id) ON DELETE CASCADE,
        CONSTRAINT fk_gift_confirmation_guest FOREIGN KEY (guest_id) REFERENCES wedding_guests(id) ON DELETE SET NULL,
        CONSTRAINT fk_gift_confirmation_target FOREIGN KEY (wedding_gift_id) REFERENCES wedding_gifts(id) ON DELETE SET NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

    $done = true;
}

function gift_confirmation_status_label(string $status): string
{
    return match ($status) {
        'verified' => 'Terverifikasi',
        'rejected' => 'Ditolak',
        default => 'Menunggu',
    };
}

function normalize_indonesian_phone(string $phone): string
{
    $phone = preg_replace('/\\D+/', '', $phone) ?: '';
    if ($phone === '') return '';
    if (str_starts_with($phone, '0')) $phone = '62' . substr($phone, 1);
    if (!str_starts_with($phone, '62')) $phone = '62' . $phone;
    return $phone;
}

function whatsapp_send_url(string $phone, string $message): string
{
    $phone = normalize_indonesian_phone($phone);
    if ($phone === '') return '';
    return 'https://wa.me/' . rawurlencode($phone) . '?text=' . rawurlencode($message);
}

function default_site_settings(): array
{
    return [
        'brand_name' => APP_BRAND_NAME,
        'brand_tagline' => APP_BRAND_TAGLINE,
        'brand_theme_color' => APP_THEME_COLOR,
        'brand_logo' => APP_BRAND_LOGO,
        'brand_mark' => APP_BRAND_MARK,
        'brand_social_image' => APP_BRAND_SOCIAL_IMAGE,
        'brand_email_logo' => APP_EMAIL_LOGO,
        'brand_support_whatsapp' => '',
        'brand_footer_text' => '',
        'landing_syari_enabled' => '1',
        'landing_syari_eyebrow' => 'Undangan yang Menjaga Adab',
        'landing_syari_title' => 'Buat undangan digital yang santun, rapi, dan sesuai karakter acara.',
        'landing_syari_description' => 'Sampaikan kabar bahagia dengan bahasa yang baik, tidak berlebihan, serta tetap menghormati privasi keluarga dan tamu. Platform ini membantu Anda membuat undangan yang elegan tanpa meninggalkan nilai-nilai yang ingin dijaga.',
        'landing_syari_note' => 'Catatan: fitur dan contoh redaksi di platform ini merupakan alat bantu desain, bukan fatwa atau pengganti konsultasi dengan ustaz maupun ahli agama yang Anda percaya.',
        'landing_syari_cta' => 'Mulai Buat Undangan Syar’i',
    ];
}

function ensure_site_settings_schema(): void
{
    if (!schema_write_allowed()) return;
    $pdo = db();
    if ($pdo->inTransaction()) return;
    $pdo->exec("CREATE TABLE IF NOT EXISTS site_settings (
        id INT AUTO_INCREMENT PRIMARY KEY,
        setting_key VARCHAR(120) NOT NULL,
        setting_value LONGTEXT DEFAULT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        UNIQUE KEY unique_site_setting_key (setting_key)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
}

function ensure_default_site_settings(): void
{
    ensure_site_settings_schema();
    $stmt = db()->prepare('INSERT IGNORE INTO site_settings (setting_key, setting_value) VALUES (?, ?)');
    foreach (default_site_settings() as $key => $value) $stmt->execute([$key, $value]);
}

function site_settings(array $keys = []): array
{
    $defaults = default_site_settings();
    try {
        ensure_default_site_settings();
        $rows = db()->query('SELECT setting_key, setting_value FROM site_settings')->fetchAll();
        foreach ($rows as $row) $defaults[(string)$row['setting_key']] = (string)($row['setting_value'] ?? '');
    } catch (Throwable $error) {
        // Landing page tetap dapat memakai nilai bawaan ketika database belum terpasang.
    }
    if (!$keys) return $defaults;
    $result = [];
    foreach ($keys as $key) if (array_key_exists($key, $defaults)) $result[$key] = $defaults[$key];
    return $result;
}

function update_site_settings(array $settings): void
{
    ensure_default_site_settings();
    $allowed = array_keys(default_site_settings());
    $stmt = db()->prepare('INSERT INTO site_settings (setting_key, setting_value) VALUES (?, ?) ON DUPLICATE KEY UPDATE setting_value=VALUES(setting_value)');
    foreach ($settings as $key => $value) {
        if (!in_array($key, $allowed, true)) continue;
        $value = trim((string)$value);
        $value = limit_text($value, $key === 'landing_syari_description' || $key === 'landing_syari_note' ? 2500 : 300);
        $stmt->execute([$key, $value]);
    }
}

function upload_brand_asset(array $file, string $slot): string
{
    $allowedSlots = ['brand_logo','brand_mark','brand_social_image','brand_email_logo'];
    if (!in_array($slot, $allowedSlots, true)) throw new RuntimeException('Slot aset tidak valid.');
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK || !is_uploaded_file((string)($file['tmp_name'] ?? ''))) throw new RuntimeException('File upload tidak valid.');
    if ((int)($file['size'] ?? 0) < 1 || (int)$file['size'] > 3 * 1024 * 1024) throw new RuntimeException('Ukuran gambar maksimal 3 MB.');
    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = (string)$finfo->file((string)$file['tmp_name']);
    $extensions = ['image/png'=>'png','image/jpeg'=>'jpg','image/webp'=>'webp'];
    if (!isset($extensions[$mime])) throw new RuntimeException('Format harus PNG, JPG, atau WebP.');
    if (@getimagesize((string)$file['tmp_name']) === false) throw new RuntimeException('Isi file bukan gambar yang valid.');
    $directory = adana_public_path('uploads/branding');
    if (!is_dir($directory) && !mkdir($directory, 0755, true) && !is_dir($directory)) throw new RuntimeException('Folder branding tidak dapat dibuat.');
    $filename = $slot . '-' . bin2hex(random_bytes(6)) . '.' . $extensions[$mime];
    if (!move_uploaded_file((string)$file['tmp_name'], $directory . '/' . $filename)) throw new RuntimeException('Gambar gagal disimpan.');
    return 'uploads/branding/' . $filename;
}

function landing_syari_settings(): array
{
    $settings = site_settings([
        'landing_syari_enabled', 'landing_syari_eyebrow', 'landing_syari_title',
        'landing_syari_description', 'landing_syari_note', 'landing_syari_cta',
    ]);
    $settings['enabled'] = ($settings['landing_syari_enabled'] ?? '1') === '1';
    return $settings;
}



function ensure_landing_ads_schema(): void
{
    if (!schema_write_allowed()) return;
    $pdo = db();
    if ($pdo->inTransaction()) return;
    $pdo->exec("CREATE TABLE IF NOT EXISTS landing_ads (
        id INT AUTO_INCREMENT PRIMARY KEY,
        placement VARCHAR(40) NOT NULL DEFAULT 'after_hero',
        badge VARCHAR(100) DEFAULT NULL,
        title VARCHAR(220) NOT NULL,
        description TEXT DEFAULT NULL,
        button_text VARCHAR(100) DEFAULT NULL,
        target_url TEXT DEFAULT NULL,
        image_url TEXT DEFAULT NULL,
        background_color VARCHAR(20) NOT NULL DEFAULT '#2b1b12',
        text_color VARCHAR(20) NOT NULL DEFAULT '#ffffff',
        is_active TINYINT(1) NOT NULL DEFAULT 1,
        is_dismissible TINYINT(1) NOT NULL DEFAULT 0,
        start_at DATETIME DEFAULT NULL,
        end_at DATETIME DEFAULT NULL,
        sort_order INT NOT NULL DEFAULT 0,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        KEY idx_landing_ads_active (is_active, placement, sort_order),
        KEY idx_landing_ads_period (start_at, end_at)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
}

function landing_ad_placements(): array
{
    return [
        'top_bar' => 'Top Bar — di atas navbar',
        'after_hero' => 'Banner Besar — setelah hero',
        'after_features' => 'Banner Konten — setelah fitur',
        'before_pricing' => 'Banner Promo — sebelum harga',
        'floating' => 'Floating Card — pojok layar',
    ];
}

function normalize_landing_ad_placement(string $placement): string
{
    return array_key_exists($placement, landing_ad_placements()) ? $placement : 'after_hero';
}

function landing_ad_safe_color(string $value, string $fallback): string
{
    $value = trim($value);
    return preg_match('/^#[0-9a-fA-F]{6}$/', $value) ? strtolower($value) : $fallback;
}

function landing_ad_safe_url(string $url, bool $image = false): string
{
    $url = trim($url);
    if ($url === '') return '';
    if (preg_match('#^https?://#i', $url)) return $url;
    if (str_starts_with($url, '/')) return $url;
    if (!preg_match('#^[a-z][a-z0-9+.-]*:#i', $url)) return base_url(ltrim($url, '/'));
    return '';
}

function landing_ads(string $placement = '', bool $activeOnly = true): array
{
    try {
        ensure_landing_ads_schema();
        $where = [];
        $params = [];
        if ($placement !== '') {
            $where[] = 'placement = ?';
            $params[] = normalize_landing_ad_placement($placement);
        }
        if ($activeOnly) {
            $where[] = 'is_active = 1';
            $where[] = '(start_at IS NULL OR start_at <= NOW())';
            $where[] = '(end_at IS NULL OR end_at >= NOW())';
        }
        $sql = 'SELECT * FROM landing_ads';
        if ($where) $sql .= ' WHERE ' . implode(' AND ', $where);
        $sql .= ' ORDER BY sort_order ASC, id DESC';
        $stmt = db()->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    } catch (Throwable $error) {
        return [];
    }
}

function landing_ad_status(array $ad): array
{
    if (empty($ad['is_active'])) return ['inactive', 'Nonaktif'];
    $now = time();
    $start = !empty($ad['start_at']) ? strtotime((string)$ad['start_at']) : null;
    $end = !empty($ad['end_at']) ? strtotime((string)$ad['end_at']) : null;
    if ($start && $start > $now) return ['scheduled', 'Terjadwal'];
    if ($end && $end < $now) return ['expired', 'Berakhir'];
    return ['active', 'Aktif'];
}

function render_landing_ads(string $placement, int $limit = 0): void
{
    $ads = landing_ads($placement, true);
    if ($limit > 0) $ads = array_slice($ads, 0, $limit);
    if (!$ads) return;
    $isTop = $placement === 'top_bar';
    $isFloating = $placement === 'floating';
    $wrapClass = $isTop ? 'landing-ad-top-wrap' : ($isFloating ? 'landing-ad-floating-wrap' : 'landing-ad-section landing-ad-section-' . $placement);
    echo '<div class="' . e($wrapClass) . '" data-ad-placement="' . e($placement) . '">';
    foreach ($ads as $ad) {
        $bg = landing_ad_safe_color((string)($ad['background_color'] ?? ''), '#2b1b12');
        $text = landing_ad_safe_color((string)($ad['text_color'] ?? ''), '#ffffff');
        $target = landing_ad_safe_url((string)($ad['target_url'] ?? ''));
        $image = landing_ad_safe_url((string)($ad['image_url'] ?? ''), true);
        $classes = ['landing-ad-card', 'landing-ad-card-' . $placement];
        if ($image !== '') $classes[] = 'has-image';
        echo '<article class="' . e(implode(' ', $classes)) . '" data-ad-id="' . e((string)$ad['id']) . '" style="--ad-bg:' . e($bg) . ';--ad-text:' . e($text) . '">';
        if ($image !== '' && !$isTop) echo '<div class="landing-ad-media"><img src="' . e($image) . '" alt="" loading="lazy"></div>';
        echo '<div class="landing-ad-copy">';
        if (!empty($ad['badge'])) echo '<span class="landing-ad-badge">' . e($ad['badge']) . '</span>';
        echo '<strong>' . e($ad['title']) . '</strong>';
        if (!$isTop && !empty($ad['description'])) echo '<p>' . e($ad['description']) . '</p>';
        echo '</div>';
        if ($target !== '' && !empty($ad['button_text'])) {
            $external = preg_match('#^https?://#i', $target) && !str_starts_with($target, base_url());
            echo '<a class="landing-ad-action" href="' . e($target) . '"' . ($external ? ' target="_blank" rel="noopener noreferrer"' : '') . '>' . e($ad['button_text']) . '</a>';
        }
        if (!empty($ad['is_dismissible'])) echo '<button type="button" class="landing-ad-dismiss" data-dismiss-ad="' . e((string)$ad['id']) . '" aria-label="Tutup promosi">×</button>';
        echo '</article>';
    }
    echo '</div>';
}

function ensure_template_library_schema(): void
{
    if (!schema_write_allowed()) return;
    $pdo = db();
    if ($pdo->inTransaction()) {
        return;
    }
    $pdo->exec("CREATE TABLE IF NOT EXISTS wedding_templates (
        id INT AUTO_INCREMENT PRIMARY KEY,
        theme_id INT DEFAULT NULL,
        created_by INT DEFAULT NULL,
        name VARCHAR(140) NOT NULL,
        slug VARCHAR(160) NOT NULL UNIQUE,
        category VARCHAR(80) NOT NULL DEFAULT 'general',
        event_type VARCHAR(60) NOT NULL DEFAULT 'wedding',
        description TEXT DEFAULT NULL,
        preview_image TEXT DEFAULT NULL,
        primary_color VARCHAR(20) NOT NULL DEFAULT '#b68b2d',
        secondary_color VARCHAR(20) NOT NULL DEFAULT '#fff7e6',
        blocks_json LONGTEXT NOT NULL,
        is_premium TINYINT(1) NOT NULL DEFAULT 0,
        status ENUM('active','inactive') NOT NULL DEFAULT 'active',
        sort_order INT NOT NULL DEFAULT 0,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        KEY idx_template_status_order (status, sort_order),
        KEY idx_template_event_status (event_type, status, sort_order),
        CONSTRAINT fk_template_theme FOREIGN KEY (theme_id) REFERENCES themes(id) ON DELETE SET NULL,
        CONSTRAINT fk_template_creator FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    $templateColumns = [
        'event_type' => "ALTER TABLE wedding_templates ADD COLUMN event_type VARCHAR(60) NOT NULL DEFAULT 'wedding' AFTER category",
    ];
    foreach ($templateColumns as $column => $sql) {
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='wedding_templates' AND COLUMN_NAME=?");
        $stmt->execute([$column]);
        if ((int)$stmt->fetchColumn() === 0) $pdo->exec($sql);
    }
    $idx = $pdo->prepare("SELECT COUNT(*) FROM information_schema.STATISTICS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='wedding_templates' AND INDEX_NAME='idx_template_event_status'");
    $idx->execute();
    if ((int)$idx->fetchColumn() === 0) $pdo->exec('ALTER TABLE wedding_templates ADD KEY idx_template_event_status (event_type, status, sort_order)');
    ensure_wedding_template_design_schema();
    $templateCount = (int)$pdo->query('SELECT COUNT(*) FROM wedding_templates')->fetchColumn();
    if ($templateCount === 0) {
        seed_default_wedding_templates();
    }
}

function template_block_from_definition(string $type, array $styleOverrides = [], array $contentOverrides = [], bool $visible = true): array
{
    $definitions = default_wedding_blocks();
    if (!isset($definitions[$type])) {
        return [];
    }
    return [
        'uid' => visual_block_uid(),
        'type' => $type,
        'visible' => $visible,
        'content' => array_merge($definitions[$type]['content'], $contentOverrides),
        'style' => array_merge($definitions[$type]['style'], $styleOverrides),
    ];
}

function default_wedding_template_payloads(): array
{
    $centered = [
        'alignment' => 'center',
        'titleAlignment' => 'center',
        'subtitleAlignment' => 'center',
        'bodyAlignment' => 'center',
    ];
    $syari = array_merge($centered, [
        'backgroundColor' => '#f4f7ef',
        'textColor' => '#274536',
        'accentColor' => '#8b9b6e',
        'fontFamily' => 'serif',
        'titleFontFamily' => 'serif',
        'subtitleFontFamily' => 'modern',
        'bodyFontFamily' => 'modern',
        'titleSize' => 40,
        'subtitleSize' => 18,
        'bodySize' => 16,
        'titleLineHeight' => 1.18,
        'subtitleLineHeight' => 1.55,
        'bodyLineHeight' => 1.85,
    ]);
    $gold = array_merge($centered, [
        'backgroundColor' => '#fffaf0',
        'textColor' => '#4a3824',
        'accentColor' => '#b68b2d',
        'fontFamily' => 'serif',
        'titleFontFamily' => 'luxury',
        'titleSize' => 46,
        'subtitleSize' => 19,
        'paddingTop' => 82,
        'paddingBottom' => 82,
    ]);
    $rose = array_merge($centered, [
        'backgroundColor' => '#fff2f6',
        'textColor' => '#6f3047',
        'accentColor' => '#c45a7c',
        'fontFamily' => 'modern',
        'titleFontFamily' => 'script',
        'titleSize' => 50,
        'subtitleSize' => 19,
        'paddingTop' => 78,
        'paddingBottom' => 78,
    ]);
    $minimal = array_merge($centered, [
        'backgroundColor' => '#ffffff',
        'textColor' => '#202020',
        'accentColor' => '#202020',
        'fontFamily' => 'modern',
        'titleFontFamily' => 'modern',
        'titleSize' => 42,
        'subtitleSize' => 17,
        'bodySize' => 15,
        'titleWeight' => 700,
        'paddingTop' => 62,
        'paddingBottom' => 62,
    ]);
    $garden = array_merge($centered, [
        'backgroundColor' => '#edf7f1',
        'textColor' => '#234638',
        'accentColor' => '#3e7c61',
        'fontFamily' => 'serif',
        'titleFontFamily' => 'editorial',
        'titleSize' => 46,
        'subtitleSize' => 19,
        'paddingTop' => 86,
        'paddingBottom' => 86,
    ]);

    $build = static function (array $types, array $style, array $content = []): array {
        $blocks = [];
        foreach ($types as $type) {
            $blockStyle = $style;
            if ($type === 'cover') {
                $blockStyle['backgroundColor'] = '';
                $blockStyle['textColor'] = '#ffffff';
                $blockStyle['titleSize'] = max(68, (int)($style['titleSize'] ?? 42));
                $blockStyle['subtitleSize'] = max(16, (int)($style['subtitleSize'] ?? 18));
                $blockStyle['paddingTop'] = 120;
                $blockStyle['paddingBottom'] = 120;
            } elseif ($type === 'footer') {
                $blockStyle['titleSize'] = 34;
                $blockStyle['paddingTop'] = 54;
                $blockStyle['paddingBottom'] = 54;
            }
            $block = template_block_from_definition($type, $blockStyle, $content[$type] ?? [], true);
            if ($block) $blocks[] = $block;
        }
        return normalize_visual_blocks($blocks);
    };

    return [
        [
            'name' => "Syar'i Calm",
            'slug' => 'syari-calm',
            'category' => 'syari',
            'description' => 'Layout lembut, santun, mudah dibaca, dan siap digunakan tanpa musik.',
            'primary_color' => '#8b9b6e',
            'secondary_color' => '#f4f7ef',
            'is_premium' => 0,
            'sort_order' => 10,
            'blocks' => $build(
                ['cover', 'intro', 'adab', 'couple', 'quote', 'events', 'map', 'rsvp', 'footer'],
                $syari,
                [
                    'intro' => ['subtitle' => 'Dengan memohon rahmat dan ridho Allah SWT'],
                    'adab' => ['title' => "Undangan yang Syar'i dan Penuh Adab"],
                ]
            ),
        ],
        [
            'name' => 'Classic Gold',
            'slug' => 'classic-gold-layout',
            'category' => 'classic',
            'description' => 'Susunan klasik bernuansa emas dan cream untuk acara yang elegan.',
            'primary_color' => '#b68b2d',
            'secondary_color' => '#fffaf0',
            'is_premium' => 0,
            'sort_order' => 20,
            'blocks' => $build(
                ['cover', 'intro', 'couple', 'quote', 'countdown', 'events', 'gallery', 'map', 'rsvp', 'gifts', 'comments', 'footer'],
                $gold
            ),
        ],
        [
            'name' => 'Romantic Rose',
            'slug' => 'romantic-rose-layout',
            'category' => 'romantic',
            'description' => 'Layout hangat dengan sentuhan rose dan judul bergaya romantis.',
            'primary_color' => '#c45a7c',
            'secondary_color' => '#fff2f6',
            'is_premium' => 0,
            'sort_order' => 30,
            'blocks' => $build(
                ['cover', 'intro', 'couple', 'story', 'countdown', 'events', 'gallery', 'rsvp', 'comments', 'footer'],
                $rose
            ),
        ],
        [
            'name' => 'Minimal Modern',
            'slug' => 'minimal-modern-layout',
            'category' => 'minimal',
            'description' => 'Tampilan bersih, modern, ringan, dan fokus pada informasi utama.',
            'primary_color' => '#202020',
            'secondary_color' => '#ffffff',
            'is_premium' => 1,
            'sort_order' => 40,
            'blocks' => $build(
                ['cover', 'intro', 'couple', 'events', 'map', 'rsvp', 'footer'],
                $minimal
            ),
        ],
        [
            'name' => 'Garden Sage',
            'slug' => 'garden-sage-layout',
            'category' => 'garden',
            'description' => 'Nuansa hijau sage yang tenang untuk konsep garden wedding.',
            'primary_color' => '#3e7c61',
            'secondary_color' => '#edf7f1',
            'is_premium' => 1,
            'sort_order' => 50,
            'blocks' => $build(
                ['cover', 'intro', 'couple', 'quote', 'story', 'events', 'gallery', 'map', 'rsvp', 'comments', 'footer'],
                $garden
            ),
        ],
    ];
}

function seed_default_wedding_templates(): void
{
    $templates = \App\Support\ImportedTemplateCatalog::load(default_wedding_blocks(), base_url());
    if ($templates === []) return;
    foreach ($templates as &$template) {
        $template['blocks'] = normalize_visual_blocks($template['blocks']);
    }
    unset($template);
    \App\Support\ImportedTemplateCatalog::sync(\Illuminate\Support\Facades\DB::connection(), $templates);
}

function paginate_template_catalog(array $templates, array $input = [], int $perPage = 12): array
{
    $perPage = max(6, min(36, $perPage));
    $q = trim((string)($input['q'] ?? ''));
    $requestedType = slugify((string)($input['type'] ?? ''));
    $type = isset(invitation_type_catalog()[$requestedType]) ? $requestedType : '';
    $requestedCategory = slugify((string)($input['category'] ?? ''));
    $categories = [];

    foreach ($templates as $template) {
        $category = slugify((string)($template['category'] ?? 'general')) ?: 'general';
        $categories[$category] = true;
    }
    $categories = array_keys($categories);
    sort($categories, SORT_NATURAL | SORT_FLAG_CASE);
    $category = in_array($requestedCategory, $categories, true) ? $requestedCategory : '';
    $needle = function_exists('mb_strtolower') ? mb_strtolower($q, 'UTF-8') : strtolower($q);

    $filtered = array_values(array_filter($templates, static function (array $template) use ($needle, $type, $category): bool {
        if ($type !== '' && normalize_invitation_type((string)($template['event_type'] ?? 'general')) !== $type) return false;
        if ($category !== '' && slugify((string)($template['category'] ?? 'general')) !== $category) return false;
        if ($needle === '') return true;
        $haystack = implode(' ', [
            (string)($template['name'] ?? ''),
            (string)($template['description'] ?? ''),
            (string)($template['category'] ?? ''),
            (string)($template['theme_name'] ?? ''),
        ]);
        $haystack = function_exists('mb_strtolower') ? mb_strtolower($haystack, 'UTF-8') : strtolower($haystack);
        return str_contains($haystack, $needle);
    }));

    $total = count($filtered);
    $lastPage = max(1, (int)ceil($total / $perPage));
    $page = max(1, min($lastPage, (int)($input['page'] ?? 1)));
    $query = array_filter(['q' => $q, 'type' => $type, 'category' => $category], static fn($value): bool => $value !== '');

    return [
        'items' => array_slice($filtered, ($page - 1) * $perPage, $perPage),
        'total' => $total,
        'page' => $page,
        'last_page' => $lastPage,
        'per_page' => $perPage,
        'q' => $q,
        'type' => $type,
        'category' => $category,
        'categories' => $categories,
        'query' => $query,
    ];
}

function template_visual_fingerprint(array|string $blocks): string
{
    if (is_string($blocks)) $blocks = decode_builder_json($blocks);
    $normalized = normalize_visual_blocks(is_array($blocks) ? $blocks : []);
    $canonicalize = static function (mixed $value) use (&$canonicalize): mixed {
        if (!is_array($value)) return $value;
        if (array_is_list($value)) return array_map($canonicalize, $value);

        foreach (['uid', 'id', 'created_at', 'updated_at'] as $volatileKey) unset($value[$volatileKey]);
        ksort($value, SORT_STRING);
        foreach ($value as $key => $item) $value[$key] = $canonicalize($item);
        return $value;
    };

    return hash('sha256', json_encode($canonicalize($normalized), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR));
}

function find_active_template_visual_duplicate(int $excludeId, array|string $blocks): ?array
{
    $target = template_visual_fingerprint($blocks);
    $stmt = db()->prepare("SELECT id,name,blocks_json FROM wedding_templates WHERE status='active' AND id<>? ORDER BY id ASC");
    $stmt->execute([$excludeId]);
    foreach ($stmt->fetchAll() as $candidate) {
        if (hash_equals($target, template_visual_fingerprint((string)$candidate['blocks_json']))) {
            return ['id' => (int)$candidate['id'], 'name' => (string)$candidate['name']];
        }
    }
    return null;
}

function paginate_wedding_template_catalog(bool $activeOnly, array $input = [], int $perPage = 12): array
{
    ensure_template_library_schema();
    $perPage = max(6, min(36, $perPage));
    $q = trim((string)($input['q'] ?? ''));
    $requestedType = slugify((string)($input['type'] ?? ''));
    $type = isset(invitation_type_catalog()[$requestedType]) ? $requestedType : '';
    $requestedCategory = slugify((string)($input['category'] ?? ''));

    $categorySql = 'SELECT DISTINCT category FROM wedding_templates';
    if ($activeOnly) $categorySql .= " WHERE status='active'";
    $categorySql .= ' ORDER BY category ASC';
    $categoryMap = [];
    foreach (db()->query($categorySql)->fetchAll() as $row) {
        $raw = trim((string)($row['category'] ?? 'general')) ?: 'general';
        $categoryMap[slugify($raw) ?: 'general'] = $raw;
    }
    $categories = array_keys($categoryMap);
    sort($categories, SORT_NATURAL | SORT_FLAG_CASE);
    $category = isset($categoryMap[$requestedCategory]) ? $requestedCategory : '';

    $conditions = [];
    $params = [];
    if ($activeOnly) $conditions[] = "wt.status='active'";
    if ($type !== '') {
        $conditions[] = 'wt.event_type=?';
        $params[] = $type;
    }
    if ($category !== '') {
        $conditions[] = 'wt.category=?';
        $params[] = $categoryMap[$category];
    }
    if ($q !== '') {
        $conditions[] = '(wt.name LIKE ? OR wt.description LIKE ? OR wt.category LIKE ? OR t.name LIKE ?)';
        $like = '%' . $q . '%';
        array_push($params, $like, $like, $like, $like);
    }

    $from = ' FROM wedding_templates wt LEFT JOIN themes t ON t.id=wt.theme_id';
    $where = $conditions ? ' WHERE ' . implode(' AND ', $conditions) : '';
    $countStmt = db()->prepare('SELECT COUNT(*)' . $from . $where);
    $countStmt->execute($params);
    $total = (int)$countStmt->fetchColumn();
    $lastPage = max(1, (int)ceil($total / $perPage));
    $page = max(1, min($lastPage, (int)($input['page'] ?? 1)));
    $offset = ($page - 1) * $perPage;

    $sql = 'SELECT wt.*,t.name AS theme_name,t.slug AS theme_slug' . $from . $where
        . ' ORDER BY wt.sort_order ASC,wt.id ASC LIMIT ' . $perPage . ' OFFSET ' . $offset;
    $stmt = db()->prepare($sql);
    $stmt->execute($params);
    $items = $stmt->fetchAll();
    foreach ($items as &$item) {
        $item['blocks'] = normalize_visual_blocks(decode_builder_json($item['blocks_json'] ?? '[]'));
        $item['block_count'] = count($item['blocks']);
    }
    unset($item);

    $query = array_filter(['q' => $q, 'type' => $type, 'category' => $category], static fn($value): bool => $value !== '');
    return [
        'items' => $items,
        'total' => $total,
        'page' => $page,
        'last_page' => $lastPage,
        'per_page' => $perPage,
        'q' => $q,
        'type' => $type,
        'category' => $category,
        'categories' => $categories,
        'query' => $query,
    ];
}

function get_wedding_templates(bool $activeOnly = true): array
{
    ensure_template_library_schema();
    $sql = 'SELECT wt.*, t.name AS theme_name, t.slug AS theme_slug FROM wedding_templates wt LEFT JOIN themes t ON t.id=wt.theme_id';
    if ($activeOnly) $sql .= " WHERE wt.status='active'";
    $sql .= ' ORDER BY wt.sort_order ASC, wt.id ASC';
    $rows = db()->query($sql)->fetchAll();
    foreach ($rows as &$row) {
        $row['blocks'] = normalize_visual_blocks(decode_builder_json($row['blocks_json'] ?? '[]'));
        $row['block_count'] = count($row['blocks']);
    }
    unset($row);
    return $rows;
}

function find_wedding_template(int $id): ?array
{
    ensure_template_library_schema();
    $stmt = db()->prepare('SELECT wt.*, t.name AS theme_name, t.slug AS theme_slug FROM wedding_templates wt LEFT JOIN themes t ON t.id=wt.theme_id WHERE wt.id=? LIMIT 1');
    $stmt->execute([$id]);
    $row = $stmt->fetch();
    if (!$row) return null;
    $row['blocks'] = normalize_visual_blocks(decode_builder_json($row['blocks_json'] ?? '[]'));
    $row['block_count'] = count($row['blocks']);
    return $row;
}

function template_user_can_access(array $template, array $user): bool
{
    if (is_super_admin($user) || empty($template['is_premium'])) {
        return true;
    }
    return package_entitlements($user)['premium_assets'];
}

function invitation_template_token_map(array $invitation): array
{
    $profile = invitation_profile($invitation);
    return [
        '{judul_acara}' => (string)($invitation['title'] ?? ''),
        '{nama_utama}' => (string)$profile['primary_name'],
        '{nama_pendamping}' => (string)$profile['secondary_name'],
        '{panggilan_utama}' => trim((string)($invitation['bride_nickname'] ?? '')),
        '{panggilan_pendamping}' => trim((string)($invitation['groom_nickname'] ?? '')),
    ];
}

function template_placeholder_content(array $content, array $invitation): array
{
    foreach (array_filter(invitation_template_token_map($invitation), static fn(string $value): bool => $value !== '') as $token => $value) {
        foreach ($content as $key => $text) {
            if (is_string($text)) $content[$key] = str_ireplace($value, $token, $text);
        }
    }
    return $content;
}

function hydrate_template_content(array $content, array $invitation): array
{
    $tokens = invitation_template_token_map($invitation);
    foreach ($content as $key => $text) {
        if (is_string($text)) $content[$key] = strtr($text, $tokens);
    }
    return $content;
}
function wedding_blocks_for_template_capture(int $weddingId): array
{
    $sourceStmt = db()->prepare('SELECT * FROM weddings WHERE id=? LIMIT 1');
    $sourceStmt->execute([$weddingId]);
    $sourceInvitation = $sourceStmt->fetch() ?: [];
    $items = [];
    foreach (get_wedding_blocks($weddingId) as $block) {
        $items[] = [
            'uid' => visual_block_uid(),
            'type' => $block['block_type'],
            'visible' => (bool)$block['is_visible'],
            'content' => template_placeholder_content($block['content'], $sourceInvitation),
            'style' => $block['style'],
        ];
    }
    return normalize_visual_blocks($items);
}


function create_wedding_from_template_for_user(array $template, array $user): int
{
    if (!can_create_wedding($user)) {
        throw new RuntimeException('Limit undangan paket sudah tercapai.');
    }

    $templateBlocks = normalize_visual_blocks(is_array($template['blocks'] ?? null) ? $template['blocks'] : decode_builder_json($template['blocks_json'] ?? '[]'));
    if (!$templateBlocks) {
        throw new RuntimeException('Template tidak memiliki block yang valid.');
    }

    $sampleInvitation = template_sample_invitation($template);
    $eventType = normalize_invitation_type((string)($sampleInvitation['invitation_type'] ?? $template['event_type'] ?? 'general'));
    $typeConfig = invitation_type_catalog()[$eventType];
    $sampleMeta = decode_builder_json((string)($sampleInvitation['invitation_meta'] ?? ''));

    $primaryName = trim((string)($sampleMeta['primary_name'] ?? $sampleInvitation['bride_name'] ?? $typeConfig['sample_primary'] ?? 'Nama Acara')) ?: 'Nama Acara';
    $secondaryName = trim((string)($sampleMeta['secondary_name'] ?? $sampleInvitation['groom_name'] ?? $typeConfig['sample_secondary'] ?? ''));
    $title = trim((string)($sampleInvitation['title'] ?? $typeConfig['default_title'] ?? $template['name'] ?? 'Undangan Acara')) ?: 'Undangan Acara';
    $primaryNickname = trim((string)($sampleInvitation['bride_nickname'] ?? $primaryName)) ?: $primaryName;
    $secondaryNickname = trim((string)($sampleInvitation['groom_nickname'] ?? $secondaryName)) ?: $secondaryName;
    $storedSecondary = $secondaryName !== '' ? $secondaryName : $primaryName;
    $quote = trim((string)($sampleInvitation['quote'] ?? ''));
    $coverPhoto = wedding_template_cover_image($template, $templateBlocks);
    $entitlements = package_entitlements($user);
    $musicUrl = !empty($entitlements['music']) ? safe_public_url((string)($sampleInvitation['music_url'] ?? ''), true) : '';
    $themeId = enforce_theme_id_for_user((int)($template['theme_id'] ?? 0), $user) ?: null;

    $slugSeed = trim($primaryName . ($secondaryName !== '' ? '-' . $secondaryName : ''));
    if ($slugSeed === '' || preg_match('/^nama([ -]|$)/i', $slugSeed)) {
        $slugSeed = trim((string)($template['slug'] ?? $template['name'] ?? 'undangan')) ?: 'undangan';
    }
    $slug = make_unique_slug('weddings', $slugSeed);

    $sectionDefaults = invitation_sections_for_type($eventType, true);
    if (empty($entitlements['premium_assets'])) {
        foreach ($sectionDefaults as $sectionKey => $sectionDefinition) {
            if (!empty($sectionDefinition['is_premium'])) unset($sectionDefaults[$sectionKey]);
        }
    }

    $templateTitles = [];
    $visibleKeys = [];
    foreach ($templateBlocks as $block) {
        $key = (string)($block['type'] ?? '');
        if ($key === '' || !isset($sectionDefaults[$key])) continue;
        $content = is_array($block['content'] ?? null) ? $block['content'] : [];
        $blockTitle = trim((string)($content['title'] ?? ''));
        if ($blockTitle !== '' && !isset($templateTitles[$key])) $templateTitles[$key] = $blockTitle;
        if (!empty($block['visible']) && !in_array($key, $visibleKeys, true)) $visibleKeys[] = $key;
    }

    if (!in_array('cover', $visibleKeys, true) && isset($sectionDefaults['cover'])) {
        array_unshift($visibleKeys, 'cover');
    }
    if (count($visibleKeys) < 2) {
        foreach (['intro', 'events', 'rsvp', 'footer'] as $fallbackKey) {
            if (isset($sectionDefaults[$fallbackKey]) && !in_array($fallbackKey, $visibleKeys, true)) $visibleKeys[] = $fallbackKey;
            if (count($visibleKeys) >= 2) break;
        }
    }

    $normalizedSections = [];
    $seen = [];
    foreach ($visibleKeys as $key) {
        if (!isset($sectionDefaults[$key]) || isset($seen[$key])) continue;
        $seen[$key] = true;
        $normalizedSections[] = [
            'key' => $key,
            'title' => $templateTitles[$key] ?? $sectionDefaults[$key]['title'],
            'visible' => true,
        ];
    }
    foreach ($sectionDefaults as $key => $section) {
        if (isset($seen[$key])) continue;
        $normalizedSections[] = [
            'key' => $key,
            'title' => $templateTitles[$key] ?? $section['title'],
            'visible' => !empty($section['locked']),
        ];
    }

    ensure_builder_schema();
    ensure_visual_builder_schema();

    $pdo = db();
    try {
        $pdo->beginTransaction();
        $stmt = $pdo->prepare('INSERT INTO weddings (user_id, theme_id, title, invitation_type, invitation_meta, slug, bride_name, groom_name, bride_nickname, groom_nickname, quote, cover_photo, music_url, status) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?)');
        $stmt->execute([
            (int)$user['id'], $themeId, $title, $eventType,
            json_encode(['primary_name' => $primaryName, 'secondary_name' => $secondaryName], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            $slug, $primaryName, $storedSecondary, $primaryNickname, $secondaryNickname, $quote,
            $coverPhoto, $musicUrl, 'draft',
        ]);
        $weddingId = (int)$pdo->lastInsertId();

        $sectionInsert = $pdo->prepare('INSERT INTO wedding_sections (wedding_id, section_key, section_label, custom_title, is_visible, is_locked, sort_order) VALUES (?,?,?,?,?,?,?)');
        $sectionSort = 10;
        foreach ($normalizedSections as $sectionItem) {
            $key = (string)$sectionItem['key'];
            $definition = $sectionDefaults[$key];
            $sectionInsert->execute([
                $weddingId,
                $key,
                $definition['label'],
                $sectionItem['title'],
                !empty($sectionItem['visible']) ? 1 : 0,
                !empty($definition['locked']) ? 1 : 0,
                $sectionSort,
            ]);
            $sectionSort += 10;
        }
        $pdo->commit();
    } catch (Throwable $error) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        throw $error;
    }

    ensure_visual_wedding_blocks($weddingId);
    apply_invitation_type_defaults($weddingId, $eventType);
    apply_wedding_template($weddingId, array_merge($template, ['blocks' => $templateBlocks]), 'full');

    return $weddingId;
}

function apply_wedding_template(int $weddingId, array $template, string $mode = 'design'): array
{
    $mode = in_array($mode, ['design', 'full'], true) ? $mode : 'design';
    $templateBlocks = normalize_visual_blocks(is_array($template['blocks'] ?? null) ? $template['blocks'] : decode_builder_json($template['blocks_json'] ?? '[]'));
    if (!$templateBlocks) {
        throw new RuntimeException('Template tidak memiliki block yang valid.');
    }

    $targetStmt = db()->prepare('SELECT * FROM weddings WHERE id=? LIMIT 1');
    $targetStmt->execute([$weddingId]);
    $targetInvitation = $targetStmt->fetch() ?: [];

    $definitions = default_wedding_blocks();
    $existingByType = [];
    foreach (get_wedding_blocks($weddingId) as $block) {
        $existingByType[$block['block_type']][] = [
            'uid' => $block['block_uid'],
            'type' => $block['block_type'],
            'visible' => (bool)$block['is_visible'],
            'content' => $block['content'],
            'style' => $block['style'],
        ];
    }

    $result = [];
    foreach ($templateBlocks as $templateBlock) {
        $type = $templateBlock['type'];
        $existing = !empty($existingByType[$type]) ? array_shift($existingByType[$type]) : null;
        $defaultContent = isset($definitions[$type]) ? $definitions[$type]['content'] : [];
        $templateContent = array_merge($defaultContent, is_array($templateBlock['content'] ?? []) ? $templateBlock['content'] : []);
        $result[] = [
            'uid' => $existing['uid'] ?? visual_block_uid(),
            'type' => $type,
            'visible' => (bool)$templateBlock['visible'],
            'content' => $mode === 'full'
                ? hydrate_template_content($templateContent, $targetInvitation)
                : ($existing['content'] ?? hydrate_template_content($templateContent, $targetInvitation)),
            'style' => $templateBlock['style'],
        ];
    }

    $saved = save_wedding_blocks($weddingId, $result);

    ensure_wedding_template_design_schema();
    $updates = [];
    $params = [];
    $themeId = !empty($template['theme_id']) ? (int)$template['theme_id'] : 0;
    if ($themeId > 0) {
        $updates[] = 'theme_id=?';
        $params[] = $themeId;
    }
    if (wedding_template_design_columns_ready()) {
        $updates[] = 'selected_template_id=?';
        $params[] = (int)($template['id'] ?? 0) ?: null;
        $updates[] = 'design_primary_color=?';
        $params[] = wedding_template_design_color((string)($template['primary_color'] ?? ''));
        $updates[] = 'design_secondary_color=?';
        $params[] = wedding_template_design_color((string)($template['secondary_color'] ?? ''));
    }
    if ($mode === 'full') {
        $coverImage = wedding_template_cover_image($template, $templateBlocks);
        if ($coverImage !== '') {
            $updates[] = 'cover_photo=?';
            $params[] = $coverImage;
        }
        $updates[] = 'invitation_type=?';
        $params[] = normalize_invitation_type((string)($template['event_type'] ?? ($targetInvitation['invitation_type'] ?? 'wedding')));
    }
    if ($updates) {
        $params[] = $weddingId;
        $stmt = db()->prepare('UPDATE weddings SET ' . implode(', ', $updates) . ' WHERE id=?');
        $stmt->execute($params);
    }
    return $saved;
}

function guest_invitation_message(array $wedding, array $guest, string $link): string
{
    $profile = invitation_profile($wedding);
    $title = trim((string)($wedding['title'] ?? '')) ?: (string)($profile['default_title'] ?? 'Undangan Acara');
    $host = trim((string)($profile['display_names'] ?? ''));
    $event = $host !== '' && strcasecmp($host, $title) !== 0 ? $title . ' - ' . $host : $title;
    return "Yth. {$guest['guest_name']},\n\nDengan penuh kebahagiaan kami mengundang Bapak/Ibu/Saudara/i untuk menghadiri {$event}.\n\nSilakan buka undangan digital melalui tautan berikut:\n{$link}\n\nMohon konfirmasi kehadiran melalui formulir RSVP pada undangan. Terima kasih.";
}

function track_guest_view(int $guestId, int $weddingId): void
{
    ensure_guest_rsvp_schema();
    $stmt = db()->prepare('UPDATE wedding_guests SET first_viewed_at=COALESCE(first_viewed_at,NOW()), last_viewed_at=NOW(), visit_count=visit_count+1 WHERE id=? AND wedding_id=? AND is_invited=1');
    $stmt->execute([$guestId, $weddingId]);
}

function latest_guest_rsvp(int $weddingId, int $guestId): ?array
{
    ensure_guest_rsvp_schema();
    $stmt = db()->prepare('SELECT * FROM wedding_rsvps WHERE wedding_id=? AND guest_id=? ORDER BY updated_at DESC, id DESC LIMIT 1');
    $stmt->execute([$weddingId, $guestId]);
    return $stmt->fetch() ?: null;
}

function limit_text(string $value, int $length): string
{
    return function_exists('mb_substr') ? mb_substr($value, 0, $length, 'UTF-8') : substr($value, 0, $length);
}

function csv_safe_cell($value): string
{
    $value = (string)$value;
    if ($value !== '' && preg_match('/^[=+\-@]/', $value)) return "'" . $value;
    return $value;
}


function ensure_billing_schema(): void
{
    if (!schema_write_allowed()) return;
    static $done = false;
    if ($done) return;
    $pdo = db();
    if ($pdo->inTransaction()) return;

    ensure_package_discount_schema();

    $packageColumns = [
        'duration_type' => "ALTER TABLE packages ADD COLUMN duration_type VARCHAR(30) NOT NULL DEFAULT 'fixed_days' AFTER discount_end_at",
        'duration_days' => "ALTER TABLE packages ADD COLUMN duration_days INT NOT NULL DEFAULT 365 AFTER duration_type",
        'grace_days' => "ALTER TABLE packages ADD COLUMN grace_days INT NOT NULL DEFAULT 30 AFTER duration_days",
    ];
    foreach ($packageColumns as $name => $sql) {
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='packages' AND COLUMN_NAME=?");
        $stmt->execute([$name]);
        if ((int)$stmt->fetchColumn() === 0) $pdo->exec($sql);
    }

    $userColumns = [
        'package_started_at' => "ALTER TABLE users ADD COLUMN package_started_at DATETIME DEFAULT NULL AFTER package_id",
        'package_expires_at' => "ALTER TABLE users ADD COLUMN package_expires_at DATETIME DEFAULT NULL AFTER package_started_at",
    ];
    foreach ($userColumns as $name => $sql) {
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='users' AND COLUMN_NAME=?");
        $stmt->execute([$name]);
        if ((int)$stmt->fetchColumn() === 0) $pdo->exec($sql);
    }

    $pdo->exec("CREATE TABLE IF NOT EXISTS payment_settings (
        id TINYINT UNSIGNED NOT NULL PRIMARY KEY DEFAULT 1,
        bank_name VARCHAR(120) DEFAULT NULL,
        account_number VARCHAR(120) DEFAULT NULL,
        account_name VARCHAR(160) DEFAULT NULL,
        ewallet_name VARCHAR(120) DEFAULT NULL,
        ewallet_number VARCHAR(120) DEFAULT NULL,
        payment_instructions TEXT DEFAULT NULL,
        order_expiry_hours INT NOT NULL DEFAULT 24,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    $pdo->exec("INSERT IGNORE INTO payment_settings (id, payment_instructions, order_expiry_hours) VALUES (1, 'Transfer sesuai total invoice, lalu upload bukti pembayaran. Admin akan melakukan verifikasi.', 24)");

    $paymentSettingColumns = [
        'payment_mode' => "ALTER TABLE payment_settings ADD COLUMN payment_mode VARCHAR(20) NOT NULL DEFAULT 'manual' AFTER order_expiry_hours",
        'midtrans_enabled' => "ALTER TABLE payment_settings ADD COLUMN midtrans_enabled TINYINT(1) NOT NULL DEFAULT 0 AFTER payment_mode",
        'midtrans_environment' => "ALTER TABLE payment_settings ADD COLUMN midtrans_environment VARCHAR(20) NOT NULL DEFAULT 'sandbox' AFTER midtrans_enabled",
        'midtrans_merchant_id' => "ALTER TABLE payment_settings ADD COLUMN midtrans_merchant_id VARCHAR(120) DEFAULT NULL AFTER midtrans_environment",
        'midtrans_client_key' => "ALTER TABLE payment_settings ADD COLUMN midtrans_client_key VARCHAR(255) DEFAULT NULL AFTER midtrans_merchant_id",
        'midtrans_server_key_enc' => "ALTER TABLE payment_settings ADD COLUMN midtrans_server_key_enc TEXT DEFAULT NULL AFTER midtrans_client_key",
        'midtrans_last_test_at' => "ALTER TABLE payment_settings ADD COLUMN midtrans_last_test_at DATETIME DEFAULT NULL AFTER midtrans_server_key_enc",
        'midtrans_last_test_status' => "ALTER TABLE payment_settings ADD COLUMN midtrans_last_test_status VARCHAR(30) DEFAULT NULL AFTER midtrans_last_test_at",
        'midtrans_last_test_message' => "ALTER TABLE payment_settings ADD COLUMN midtrans_last_test_message VARCHAR(500) DEFAULT NULL AFTER midtrans_last_test_status",
    ];
    foreach ($paymentSettingColumns as $name => $sql) {
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='payment_settings' AND COLUMN_NAME=?");
        $stmt->execute([$name]);
        if ((int)$stmt->fetchColumn() === 0) $pdo->exec($sql);
    }

    $pdo->exec("CREATE TABLE IF NOT EXISTS billing_orders (
        id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        invoice_number VARCHAR(50) NOT NULL UNIQUE,
        user_id INT NOT NULL,
        package_id INT NOT NULL,
        package_name VARCHAR(120) NOT NULL,
        duration_type VARCHAR(30) NOT NULL DEFAULT 'fixed_days',
        duration_days INT NOT NULL DEFAULT 365,
        grace_days INT NOT NULL DEFAULT 0,
        target_wedding_id INT DEFAULT NULL,
        target_wedding_date DATE DEFAULT NULL,
        subscription_expires_at DATETIME DEFAULT NULL,
        normal_price INT NOT NULL DEFAULT 0,
        discount_amount INT NOT NULL DEFAULT 0,
        total_amount INT NOT NULL DEFAULT 0,
        status ENUM('pending_payment','waiting_verification','paid','rejected','cancelled','expired') NOT NULL DEFAULT 'pending_payment',
        proof_path VARCHAR(600) DEFAULT NULL,
        proof_original_name VARCHAR(255) DEFAULT NULL,
        user_note TEXT DEFAULT NULL,
        admin_note TEXT DEFAULT NULL,
        expires_at DATETIME DEFAULT NULL,
        paid_at DATETIME DEFAULT NULL,
        verified_at DATETIME DEFAULT NULL,
        verified_by INT DEFAULT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        KEY idx_billing_user (user_id, created_at),
        KEY idx_billing_status (status, created_at),
        CONSTRAINT fk_billing_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
        CONSTRAINT fk_billing_package FOREIGN KEY (package_id) REFERENCES packages(id) ON DELETE RESTRICT,
        CONSTRAINT fk_billing_verifier FOREIGN KEY (verified_by) REFERENCES users(id) ON DELETE SET NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

    $billingColumns = [
        'duration_type' => "ALTER TABLE billing_orders ADD COLUMN duration_type VARCHAR(30) NOT NULL DEFAULT 'fixed_days' AFTER package_name",
        'grace_days' => "ALTER TABLE billing_orders ADD COLUMN grace_days INT NOT NULL DEFAULT 0 AFTER duration_days",
        'target_wedding_id' => "ALTER TABLE billing_orders ADD COLUMN target_wedding_id INT DEFAULT NULL AFTER grace_days",
        'target_wedding_date' => "ALTER TABLE billing_orders ADD COLUMN target_wedding_date DATE DEFAULT NULL AFTER target_wedding_id",
        'subscription_expires_at' => "ALTER TABLE billing_orders ADD COLUMN subscription_expires_at DATETIME DEFAULT NULL AFTER target_wedding_date",
    ];
    foreach ($billingColumns as $name => $sql) {
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='billing_orders' AND COLUMN_NAME=?");
        $stmt->execute([$name]);
        if ((int)$stmt->fetchColumn() === 0) $pdo->exec($sql);
    }

    $gatewayOrderColumns = [
        'payment_provider' => "ALTER TABLE billing_orders ADD COLUMN payment_provider VARCHAR(30) NOT NULL DEFAULT 'manual' AFTER status",
        'payment_method' => "ALTER TABLE billing_orders ADD COLUMN payment_method VARCHAR(80) DEFAULT NULL AFTER payment_provider",
        'gateway_order_id' => "ALTER TABLE billing_orders ADD COLUMN gateway_order_id VARCHAR(120) DEFAULT NULL AFTER payment_method",
        'gateway_transaction_id' => "ALTER TABLE billing_orders ADD COLUMN gateway_transaction_id VARCHAR(160) DEFAULT NULL AFTER gateway_order_id",
        'gateway_status' => "ALTER TABLE billing_orders ADD COLUMN gateway_status VARCHAR(80) DEFAULT NULL AFTER gateway_transaction_id",
        'gateway_token' => "ALTER TABLE billing_orders ADD COLUMN gateway_token TEXT DEFAULT NULL AFTER gateway_status",
        'gateway_redirect_url' => "ALTER TABLE billing_orders ADD COLUMN gateway_redirect_url TEXT DEFAULT NULL AFTER gateway_token",
        'gateway_payload' => "ALTER TABLE billing_orders ADD COLUMN gateway_payload LONGTEXT DEFAULT NULL AFTER gateway_redirect_url",
        'gateway_paid_at' => "ALTER TABLE billing_orders ADD COLUMN gateway_paid_at DATETIME DEFAULT NULL AFTER gateway_payload",
        'last_gateway_check_at' => "ALTER TABLE billing_orders ADD COLUMN last_gateway_check_at DATETIME DEFAULT NULL AFTER gateway_paid_at",
    ];
    foreach ($gatewayOrderColumns as $name => $sql) {
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='billing_orders' AND COLUMN_NAME=?");
        $stmt->execute([$name]);
        if ((int)$stmt->fetchColumn() === 0) $pdo->exec($sql);
    }
    $idx = $pdo->prepare("SELECT COUNT(*) FROM information_schema.STATISTICS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='billing_orders' AND INDEX_NAME='idx_billing_gateway_order'");
    $idx->execute();
    if ((int)$idx->fetchColumn() === 0) $pdo->exec("ALTER TABLE billing_orders ADD KEY idx_billing_gateway_order (gateway_order_id)");

    $pdo->exec("CREATE TABLE IF NOT EXISTS payment_gateway_events (
        id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        provider VARCHAR(30) NOT NULL,
        billing_order_id BIGINT UNSIGNED DEFAULT NULL,
        gateway_order_id VARCHAR(120) DEFAULT NULL,
        transaction_id VARCHAR(160) DEFAULT NULL,
        transaction_status VARCHAR(80) DEFAULT NULL,
        event_hash CHAR(64) NOT NULL,
        signature_valid TINYINT(1) NOT NULL DEFAULT 0,
        processed TINYINT(1) NOT NULL DEFAULT 0,
        payload_json LONGTEXT DEFAULT NULL,
        process_message VARCHAR(500) DEFAULT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        processed_at DATETIME DEFAULT NULL,
        UNIQUE KEY uq_gateway_event_hash (event_hash),
        KEY idx_gateway_event_order (gateway_order_id, created_at),
        KEY idx_gateway_event_billing (billing_order_id, created_at),
        CONSTRAINT fk_gateway_event_billing FOREIGN KEY (billing_order_id) REFERENCES billing_orders(id) ON DELETE SET NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

    $pdo->exec("UPDATE packages SET duration_type='lifetime', duration_days=0, grace_days=0 WHERE slug='free' AND price=0");
    $pdo->exec("UPDATE packages SET duration_type='fixed_days' WHERE duration_type IS NULL OR duration_type NOT IN ('fixed_days','wedding_date','lifetime')");
    $pdo->exec("UPDATE packages SET duration_days=365 WHERE price>0 AND duration_type='fixed_days' AND duration_days<1");
    $pdo->exec("UPDATE packages SET grace_days=30 WHERE duration_type='wedding_date' AND grace_days<0");
    $done = true;
}

function billing_downgrade_if_expired(array $user): bool
{
    if (($user['role'] ?? 'user') !== 'user') return false;
    if (empty($user['package_expires_at'])) return false;
    if (strtotime((string)$user['package_expires_at']) > time()) return false;
    if (($user['package_slug'] ?? '') === 'free') return false;

    $freeId = (int)db()->query("SELECT id FROM packages WHERE slug='free' AND status='active' LIMIT 1")->fetchColumn();
    if ($freeId < 1) return false;
    $stmt = db()->prepare('UPDATE users SET package_id=?, package_started_at=NULL, package_expires_at=NULL WHERE id=?');
    $stmt->execute([$freeId, (int)$user['id']]);
    return true;
}

function billing_settings(): array
{
    ensure_billing_schema();
    $row = db()->query('SELECT * FROM payment_settings WHERE id=1 LIMIT 1')->fetch();
    return $row ?: [
        'bank_name' => null,
        'account_number' => null,
        'account_name' => null,
        'ewallet_name' => null,
        'ewallet_number' => null,
        'payment_instructions' => 'Transfer sesuai total invoice, lalu upload bukti pembayaran.',
        'order_expiry_hours' => 24,
    ];
}


function payment_gateway_crypto_key(): string
{
    $source = defined('APP_ENCRYPTION_KEY') && APP_ENCRYPTION_KEY !== ''
        ? APP_ENCRYPTION_KEY
        : APP_NAME . '|' . DB_NAME . '|' . DB_USER . '|' . DB_PASS;
    return hash('sha256', $source, true);
}

function payment_gateway_encrypt(string $plainText): string
{
    if ($plainText === '') return '';
    if (!function_exists('openssl_encrypt')) {
        throw new RuntimeException('Extension OpenSSL wajib aktif untuk menyimpan Server Key secara aman.');
    }
    $iv = random_bytes(12);
    $tag = '';
    $cipher = openssl_encrypt($plainText, 'aes-256-gcm', payment_gateway_crypto_key(), OPENSSL_RAW_DATA, $iv, $tag);
    if ($cipher === false) throw new RuntimeException('Server Key gagal dienkripsi.');
    return 'gcm:' . base64_encode($iv . $tag . $cipher);
}

function payment_gateway_decrypt(?string $encrypted): string
{
    $encrypted = trim((string)$encrypted);
    if ($encrypted === '') return '';
    if (strpos($encrypted, 'gcm:') !== 0 || !function_exists('openssl_decrypt')) return '';
    $raw = base64_decode(substr($encrypted, 4), true);
    if ($raw === false || strlen($raw) < 29) return '';
    $iv = substr($raw, 0, 12);
    $tag = substr($raw, 12, 16);
    $cipher = substr($raw, 28);
    $plain = openssl_decrypt($cipher, 'aes-256-gcm', payment_gateway_crypto_key(), OPENSSL_RAW_DATA, $iv, $tag);
    return $plain === false ? '' : $plain;
}

function payment_gateway_settings(): array
{
    $settings = billing_settings();
    $settings['payment_mode'] = in_array(($settings['payment_mode'] ?? 'manual'), ['manual', 'midtrans', 'hybrid'], true)
        ? (string)$settings['payment_mode'] : 'manual';
    $settings['midtrans_environment'] = ($settings['midtrans_environment'] ?? 'sandbox') === 'production' ? 'production' : 'sandbox';
    $settings['midtrans_enabled'] = (int)($settings['midtrans_enabled'] ?? 0);
    $settings['midtrans_server_key'] = payment_gateway_decrypt($settings['midtrans_server_key_enc'] ?? '');
    $settings['midtrans_configured'] = $settings['midtrans_enabled'] === 1
        && trim((string)($settings['midtrans_client_key'] ?? '')) !== ''
        && trim((string)$settings['midtrans_server_key']) !== '';
    return $settings;
}

function payment_mode_allows_manual(array $settings): bool
{
    return in_array(($settings['payment_mode'] ?? 'manual'), ['manual', 'hybrid'], true);
}

function payment_mode_allows_midtrans(array $settings): bool
{
    return !empty($settings['midtrans_configured'])
        && in_array(($settings['payment_mode'] ?? 'manual'), ['midtrans', 'hybrid'], true);
}

function midtrans_api_base(string $environment): string
{
    return $environment === 'production'
        ? 'https://api.midtrans.com'
        : 'https://api.sandbox.midtrans.com';
}

function midtrans_snap_base(string $environment): string
{
    return $environment === 'production'
        ? 'https://app.midtrans.com'
        : 'https://app.sandbox.midtrans.com';
}

function midtrans_http_json(string $method, string $url, string $serverKey, ?array $payload = null, bool $allowHttpErrors = false): array
{
    if (!function_exists('curl_init')) {
        throw new RuntimeException('Extension PHP cURL wajib aktif untuk koneksi payment gateway.');
    }
    $ch = curl_init($url);
    if ($ch === false) throw new RuntimeException('Koneksi payment gateway gagal dibuat.');
    $headers = ['Accept: application/json', 'Content-Type: application/json'];
    $curlOptions = [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CUSTOMREQUEST => strtoupper($method),
        CURLOPT_HTTPHEADER => $headers,
        CURLOPT_USERPWD => $serverKey . ':',
        CURLOPT_HTTPAUTH => CURLAUTH_BASIC,
        CURLOPT_CONNECTTIMEOUT => 10,
        CURLOPT_TIMEOUT => 25,
        CURLOPT_SSL_VERIFYPEER => true,
        CURLOPT_SSL_VERIFYHOST => 2,
    ];
    if (PHP_OS_FAMILY === 'Windows' && defined('CURLSSLOPT_NATIVE_CA')) {
        // Laragon's bundled CA file can be stale or lack a server intermediate.
        // The Windows certificate store stays current while SSL verification remains enabled.
        $curlOptions[CURLOPT_SSL_OPTIONS] = CURLSSLOPT_NATIVE_CA;
    }
    curl_setopt_array($ch, $curlOptions);
    if ($payload !== null) {
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
    }
    $body = curl_exec($ch);
    $error = curl_error($ch);
    $status = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    if ($body === false) throw new RuntimeException('Koneksi payment gateway gagal: ' . $error);
    $decoded = json_decode((string)$body, true);
    if (!is_array($decoded)) $decoded = ['raw_response' => limit_text((string)$body, 2000)];
    if (!$allowHttpErrors && ($status < 200 || $status >= 300)) {
        $message = $decoded['status_message'] ?? $decoded['message'] ?? ('HTTP ' . $status);
        throw new RuntimeException('Payment gateway menolak permintaan: ' . limit_text((string)$message, 300));
    }
    return ['http_status' => $status, 'data' => $decoded];
}

function midtrans_test_connection(array $settings): array
{
    if (trim((string)($settings['midtrans_server_key'] ?? '')) === '') {
        throw new RuntimeException('Server Key belum diisi.');
    }
    $testId = 'AWB-CONNECTION-TEST-' . date('YmdHis');
    $url = midtrans_api_base((string)$settings['midtrans_environment']) . '/v2/' . rawurlencode($testId) . '/status';
    $response = midtrans_http_json('GET', $url, (string)$settings['midtrans_server_key'], null, true);
    $status = (int)$response['http_status'];
    if (in_array($status, [401, 403], true)) {
        throw new RuntimeException('Server Key ditolak oleh Midtrans. Periksa environment dan key.');
    }
    if ($status === 0 || $status >= 500) {
        throw new RuntimeException('Midtrans belum dapat dijangkau. HTTP ' . $status . '.');
    }
    return ['ok' => true, 'http_status' => $status, 'message' => 'Koneksi API berhasil. Respons test HTTP ' . $status . '.'];
}

function midtrans_create_payment(int $billingOrderId, int $userId): array
{
    ensure_billing_schema();
    $settings = payment_gateway_settings();
    if (!payment_mode_allows_midtrans($settings)) {
        throw new RuntimeException('Pembayaran online belum diaktifkan oleh Super Admin.');
    }
    if (($settings['midtrans_environment'] ?? 'sandbox') === 'production' && stripos(BASE_URL, 'https://') !== 0) {
        throw new RuntimeException('Mode Production membutuhkan BASE_URL HTTPS. Gunakan Sandbox selama masih di localhost.');
    }
    $stmt = db()->prepare("SELECT bo.*, u.name AS user_name, u.email AS user_email, u.phone AS user_phone
        FROM billing_orders bo JOIN users u ON u.id=bo.user_id
        WHERE bo.id=? AND bo.user_id=? LIMIT 1");
    $stmt->execute([$billingOrderId, $userId]);
    $order = $stmt->fetch();
    if (!$order) throw new RuntimeException('Invoice tidak ditemukan.');
    if ($order['status'] === 'paid') throw new RuntimeException('Invoice sudah lunas.');
    if (!in_array($order['status'], ['pending_payment', 'rejected'], true)) {
        throw new RuntimeException('Invoice tidak dapat dibayar online pada status saat ini.');
    }
    if (!empty($order['expires_at']) && strtotime((string)$order['expires_at']) <= time()) {
        db()->prepare("UPDATE billing_orders SET status='expired' WHERE id=?")->execute([$billingOrderId]);
        throw new RuntimeException('Invoice sudah kedaluwarsa. Buat invoice baru.');
    }
    if (!empty($order['gateway_redirect_url']) && in_array((string)$order['gateway_status'], ['pending', 'challenge'], true)) {
        return ['redirect_url' => (string)$order['gateway_redirect_url'], 'token' => (string)$order['gateway_token'], 'reused' => true];
    }

    $payload = [
        'transaction_details' => [
            'order_id' => (string)$order['invoice_number'],
            'gross_amount' => (int)$order['total_amount'],
        ],
        'item_details' => [[
            'id' => 'package-' . (int)$order['package_id'],
            'price' => (int)$order['total_amount'],
            'quantity' => 1,
            'name' => limit_text((string)$order['package_name'], 50),
        ]],
        'customer_details' => [
            'first_name' => limit_text((string)$order['user_name'], 50),
            'email' => limit_text((string)$order['user_email'], 100),
            'phone' => limit_text((string)($order['user_phone'] ?? ''), 20),
        ],
        'callbacks' => [
            'finish' => base_url('dashboard/billing.php?invoice=' . $billingOrderId . '&gateway_return=1'),
        ],
        'expiry' => [
            'duration' => max(1, min(168, (int)($settings['order_expiry_hours'] ?? 24))),
            'unit' => 'hours',
        ],
        'custom_field1' => (string)$billingOrderId,
        'custom_field2' => (string)$userId,
    ];
    $url = midtrans_snap_base((string)$settings['midtrans_environment']) . '/snap/v1/transactions';
    $result = midtrans_http_json('POST', $url, (string)$settings['midtrans_server_key'], $payload);
    $data = $result['data'];
    $token = trim((string)($data['token'] ?? ''));
    $redirectUrl = trim((string)($data['redirect_url'] ?? ''));
    if ($token === '' || $redirectUrl === '') throw new RuntimeException('Midtrans tidak mengembalikan token pembayaran yang valid.');

    $update = db()->prepare("UPDATE billing_orders SET status='pending_payment', payment_provider='midtrans', gateway_order_id=?, gateway_status='pending', gateway_token=?, gateway_redirect_url=?, gateway_payload=?, last_gateway_check_at=NOW() WHERE id=? AND user_id=?");
    $update->execute([
        (string)$order['invoice_number'],
        $token,
        $redirectUrl,
        json_encode(['request' => $payload, 'response' => $data], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
        $billingOrderId,
        $userId,
    ]);
    return ['redirect_url' => $redirectUrl, 'token' => $token, 'reused' => false];
}

function midtrans_fetch_status(string $gatewayOrderId, ?array $settings = null): array
{
    $settings = $settings ?: payment_gateway_settings();
    if (trim((string)($settings['midtrans_server_key'] ?? '')) === '') throw new RuntimeException('Server Key Midtrans belum tersedia.');
    $url = midtrans_api_base((string)$settings['midtrans_environment']) . '/v2/' . rawurlencode($gatewayOrderId) . '/status';
    return midtrans_http_json('GET', $url, (string)$settings['midtrans_server_key'])['data'];
}

function midtrans_signature_valid(array $payload, string $serverKey): bool
{
    $orderId = (string)($payload['order_id'] ?? '');
    $statusCode = (string)($payload['status_code'] ?? '');
    $grossAmount = (string)($payload['gross_amount'] ?? '');
    $signature = strtolower((string)($payload['signature_key'] ?? ''));
    if ($orderId === '' || $statusCode === '' || $grossAmount === '' || $signature === '') return false;
    $expected = hash('sha512', $orderId . $statusCode . $grossAmount . $serverKey);
    return hash_equals($expected, $signature);
}

function midtrans_log_event(array $payload, bool $signatureValid): int
{
    ensure_billing_schema();
    $raw = json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    $hash = hash('sha256', (string)$raw);
    $orderId = (string)($payload['order_id'] ?? '');
    $billingId = null;
    if ($orderId !== '') {
        $stmt = db()->prepare('SELECT id FROM billing_orders WHERE invoice_number=? OR gateway_order_id=? LIMIT 1');
        $stmt->execute([$orderId, $orderId]);
        $billingId = $stmt->fetchColumn() ?: null;
    }
    $stmt = db()->prepare("INSERT IGNORE INTO payment_gateway_events (provider,billing_order_id,gateway_order_id,transaction_id,transaction_status,event_hash,signature_valid,payload_json) VALUES ('midtrans',?,?,?,?,?,?,?)");
    $stmt->execute([
        $billingId,
        $orderId ?: null,
        ($payload['transaction_id'] ?? null),
        ($payload['transaction_status'] ?? null),
        $hash,
        $signatureValid ? 1 : 0,
        $raw,
    ]);
    if ((int)db()->lastInsertId() > 0) return (int)db()->lastInsertId();
    $find = db()->prepare('SELECT id FROM payment_gateway_events WHERE event_hash=? LIMIT 1');
    $find->execute([$hash]);
    return (int)$find->fetchColumn();
}

function midtrans_apply_status(array $payload, bool $signatureValid = true, ?int $eventId = null): array
{
    ensure_billing_schema();
    $orderId = trim((string)($payload['order_id'] ?? ''));
    if ($orderId === '') throw new RuntimeException('Notification tidak memiliki order_id.');
    $stmt = db()->prepare('SELECT * FROM billing_orders WHERE invoice_number=? OR gateway_order_id=? LIMIT 1');
    $stmt->execute([$orderId, $orderId]);
    $order = $stmt->fetch();
    if (!$order) throw new RuntimeException('Invoice payment gateway tidak ditemukan.');

    $gross = (int)round((float)($payload['gross_amount'] ?? 0));
    if ($gross > 0 && $gross !== (int)$order['total_amount']) {
        throw new RuntimeException('Nominal notifikasi tidak sesuai dengan invoice.');
    }
    $transactionStatus = strtolower((string)($payload['transaction_status'] ?? ''));
    if ($transactionStatus === '') throw new RuntimeException('Status transaksi gateway tidak tersedia.');
    $fraudStatus = strtolower((string)($payload['fraud_status'] ?? ''));
    $paymentType = (string)($payload['payment_type'] ?? '');
    $transactionId = (string)($payload['transaction_id'] ?? '');
    $paid = $transactionStatus === 'settlement' || ($transactionStatus === 'capture' && in_array($fraudStatus, ['', 'accept'], true));

    $update = db()->prepare("UPDATE billing_orders SET payment_provider='midtrans', payment_method=?, gateway_order_id=?, gateway_transaction_id=?, gateway_status=?, gateway_payload=?, last_gateway_check_at=NOW(), gateway_paid_at=CASE WHEN ?=1 THEN COALESCE(gateway_paid_at,NOW()) ELSE gateway_paid_at END WHERE id=?");
    $update->execute([
        $paymentType ?: null,
        $orderId,
        $transactionId ?: null,
        $transactionStatus ?: null,
        json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
        $paid ? 1 : 0,
        (int)$order['id'],
    ]);

    $resultStatus = (string)$order['status'];
    if ($paid) {
        if ($order['status'] === 'expired') {
            db()->prepare("UPDATE billing_orders SET status='pending_payment' WHERE id=?")->execute([(int)$order['id']]);
        }
        billing_activate_order((int)$order['id'], null, 'Pembayaran otomatis diverifikasi melalui Midtrans.');
        $resultStatus = 'paid';
    } elseif (in_array($transactionStatus, ['deny'], true) && $order['status'] !== 'paid') {
        db()->prepare("UPDATE billing_orders SET status='rejected', admin_note='Pembayaran ditolak oleh Midtrans.' WHERE id=?")->execute([(int)$order['id']]);
        $resultStatus = 'rejected';
    } elseif ($transactionStatus === 'cancel' && $order['status'] !== 'paid') {
        db()->prepare("UPDATE billing_orders SET status='cancelled' WHERE id=?")->execute([(int)$order['id']]);
        $resultStatus = 'cancelled';
    } elseif ($transactionStatus === 'expire' && $order['status'] !== 'paid') {
        db()->prepare("UPDATE billing_orders SET status='expired' WHERE id=?")->execute([(int)$order['id']]);
        $resultStatus = 'expired';
    } elseif (in_array($transactionStatus, ['pending', 'challenge', 'capture'], true) && $order['status'] !== 'paid') {
        db()->prepare("UPDATE billing_orders SET status='pending_payment' WHERE id=?")->execute([(int)$order['id']]);
        $resultStatus = 'pending_payment';
    } elseif (in_array($transactionStatus, ['refund', 'partial_refund', 'chargeback', 'partial_chargeback'], true)) {
        try {
            notification_notify_super_admins(
                'system',
                'Perlu review transaksi gateway',
                'Invoice ' . $order['invoice_number'] . ' menerima status ' . $transactionStatus . '. Tinjau paket user dan proses refund secara manual.',
                'dashboard/admin/billing.php#invoice-' . (int)$order['id'],
                'billing_order',
                (int)$order['id'],
                'gateway-review-' . (int)$order['id'] . '-' . $transactionStatus
            );
        } catch (Throwable $ignored) {
            // Gateway status remains recorded even if notification fails.
        }
    }

    if ($eventId) {
        db()->prepare('UPDATE payment_gateway_events SET processed=1, process_message=?, processed_at=NOW(), signature_valid=? WHERE id=?')
            ->execute(['Status diterapkan: ' . $resultStatus, $signatureValid ? 1 : 0, $eventId]);
    }
    return ['billing_order_id' => (int)$order['id'], 'status' => $resultStatus, 'transaction_status' => $transactionStatus];
}

function midtrans_cancel_payment(int $billingOrderId, int $userId): void
{
    ensure_billing_schema();
    $stmt = db()->prepare('SELECT * FROM billing_orders WHERE id=? AND user_id=? LIMIT 1');
    $stmt->execute([$billingOrderId, $userId]);
    $order = $stmt->fetch();
    if (!$order) throw new RuntimeException('Invoice tidak ditemukan.');
    if (($order['payment_provider'] ?? '') !== 'midtrans' || empty($order['gateway_order_id'])) {
        db()->prepare("UPDATE billing_orders SET status='cancelled' WHERE id=? AND user_id=? AND status IN ('pending_payment','rejected')")
            ->execute([$billingOrderId, $userId]);
        return;
    }
    if ($order['status'] === 'paid') throw new RuntimeException('Invoice yang sudah lunas tidak dapat dibatalkan.');
    $settings = payment_gateway_settings();
    $url = midtrans_api_base((string)$settings['midtrans_environment']) . '/v2/' . rawurlencode((string)$order['gateway_order_id']) . '/cancel';
    $response = midtrans_http_json('POST', $url, (string)$settings['midtrans_server_key'], null);
    $payload = $response['data'];
    db()->prepare("UPDATE billing_orders SET status='cancelled', gateway_status=?, gateway_payload=?, last_gateway_check_at=NOW() WHERE id=? AND user_id=?")
        ->execute([
            (string)($payload['transaction_status'] ?? 'cancel'),
            json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            $billingOrderId,
            $userId,
        ]);
}

function midtrans_sync_order(int $billingOrderId, ?int $userId = null): array
{
    ensure_billing_schema();
    $sql = 'SELECT * FROM billing_orders WHERE id=?';
    $params = [$billingOrderId];
    if ($userId !== null) {
        $sql .= ' AND user_id=?';
        $params[] = $userId;
    }
    $sql .= ' LIMIT 1';
    $stmt = db()->prepare($sql);
    $stmt->execute($params);
    $order = $stmt->fetch();
    if (!$order) throw new RuntimeException('Invoice tidak ditemukan.');
    $gatewayOrderId = trim((string)($order['gateway_order_id'] ?: $order['invoice_number']));
    if (($order['payment_provider'] ?? '') !== 'midtrans') throw new RuntimeException('Invoice ini belum menggunakan Midtrans.');
    $payload = midtrans_fetch_status($gatewayOrderId);
    $eventId = midtrans_log_event($payload, true);
    return midtrans_apply_status($payload, true, $eventId);
}

function billing_invoice_number(): string
{
    ensure_billing_schema();
    for ($i = 0; $i < 8; $i++) {
        $number = 'AWB-' . date('Ymd') . '-' . strtoupper(substr(bin2hex(random_bytes(4)), 0, 8));
        $stmt = db()->prepare('SELECT id FROM billing_orders WHERE invoice_number=? LIMIT 1');
        $stmt->execute([$number]);
        if (!$stmt->fetchColumn()) return $number;
    }
    return 'AWB-' . date('YmdHis') . '-' . random_int(1000, 9999);
}

function billing_status_label(string $status): string
{
    return [
        'pending_payment' => 'Menunggu Pembayaran',
        'waiting_verification' => 'Menunggu Verifikasi',
        'paid' => 'Lunas',
        'rejected' => 'Ditolak',
        'cancelled' => 'Dibatalkan',
        'expired' => 'Kedaluwarsa',
    ][$status] ?? ucfirst(str_replace('_', ' ', $status));
}

function billing_status_class(string $status): string
{
    return match ($status) {
        'paid' => 'badge-active',
        'waiting_verification' => 'badge-pending',
        'pending_payment' => 'badge-draft',
        'rejected', 'cancelled', 'expired' => 'badge-archived',
        default => '',
    };
}


function normalize_duration_type(?string $value): string
{
    return in_array($value, ['fixed_days', 'wedding_date', 'lifetime'], true) ? (string)$value : 'fixed_days';
}

function package_duration_label(array $source): string
{
    $type = normalize_duration_type((string)($source['duration_type'] ?? $source['package_duration_type'] ?? 'fixed_days'));
    $days = max(0, (int)($source['duration_days'] ?? $source['package_duration_days'] ?? 0));
    $grace = max(0, (int)($source['grace_days'] ?? $source['package_grace_days'] ?? 0));

    if ($type === 'lifetime') return 'Lifetime / tanpa kedaluwarsa';
    if ($type === 'wedding_date') return 'Sampai tanggal acara + ' . $grace . ' hari';

    $presets = [30 => '1 bulan', 90 => '3 bulan', 180 => '6 bulan', 365 => '1 tahun'];
    return isset($presets[$days]) ? $presets[$days] . ' (' . $days . ' hari)' : $days . ' hari';
}

function billing_target_weddings(int $userId): array
{
    ensure_billing_schema();
    // Do not reuse the aggregate alias inside another ORDER BY expression.
    // MariaDB/MySQL can raise SQLSTATE 42S22 / error 1247 for
    // `wedding_date IS NULL` when wedding_date is an alias of MAX().
    $stmt = db()->prepare("SELECT w.id, w.title, w.slug,
            MAX(we.event_date) AS wedding_date,
            MAX(w.created_at) AS wedding_created_at
        FROM weddings w
        LEFT JOIN wedding_events we ON we.wedding_id=w.id
        WHERE w.user_id=?
        GROUP BY w.id, w.title, w.slug
        ORDER BY CASE WHEN MAX(we.event_date) IS NULL THEN 1 ELSE 0 END ASC,
                 MAX(we.event_date) ASC,
                 MAX(w.created_at) DESC");
    $stmt->execute([$userId]);
    return $stmt->fetchAll();
}

function billing_resolve_wedding_target(int $userId, int $weddingId): array
{
    if ($weddingId < 1) throw new RuntimeException('Pilih undangan yang memiliki tanggal acara terlebih dahulu.');
    $stmt = db()->prepare("SELECT w.id, w.title, MAX(we.event_date) AS wedding_date
        FROM weddings w
        LEFT JOIN wedding_events we ON we.wedding_id=w.id
        WHERE w.id=? AND w.user_id=?
        GROUP BY w.id, w.title
        LIMIT 1");
    $stmt->execute([$weddingId, $userId]);
    $wedding = $stmt->fetch();
    if (!$wedding) throw new RuntimeException('Undangan tujuan tidak ditemukan atau bukan milik akun Anda.');
    if (empty($wedding['wedding_date'])) throw new RuntimeException('Undangan tersebut belum memiliki tanggal acara. Lengkapi Data Acara terlebih dahulu.');
    return $wedding;
}

function billing_expire_stale_orders(?int $userId = null): void
{
    ensure_billing_schema();
    $sql = "UPDATE billing_orders SET status='expired' WHERE status='pending_payment' AND expires_at IS NOT NULL AND expires_at < NOW()";
    $params = [];
    if ($userId) {
        $sql .= ' AND user_id=?';
        $params[] = $userId;
    }
    $stmt = db()->prepare($sql);
    $stmt->execute($params);
}

function billing_create_order(int $userId, array $package, ?int $targetWeddingId = null): int
{
    ensure_billing_schema();
    $discount = package_discount_details($package);
    $total = (int)$discount['final_price'];
    if ($total <= 0) {
        throw new RuntimeException('Paket gratis tidak memerlukan invoice pembayaran.');
    }

    $durationType = normalize_duration_type((string)($package['duration_type'] ?? 'fixed_days'));
    $durationDays = $durationType === 'fixed_days' ? max(1, (int)($package['duration_days'] ?? 365)) : 0;
    $graceDays = $durationType === 'wedding_date' ? max(0, (int)($package['grace_days'] ?? 30)) : 0;
    $targetWeddingDate = null;
    $resolvedWeddingId = null;

    if ($durationType === 'wedding_date') {
        $target = billing_resolve_wedding_target($userId, (int)$targetWeddingId);
        $resolvedWeddingId = (int)$target['id'];
        $targetWeddingDate = (string)$target['wedding_date'];
        $candidateExpiry = strtotime($targetWeddingDate . ' 23:59:59 +' . $graceDays . ' days');
        if ($candidateExpiry <= time()) {
            throw new RuntimeException('Tanggal acara + masa tenggang sudah lewat. Pilih undangan dengan acara yang masih akan datang.');
        }
    }

    $settings = billing_settings();
    $expiryHours = max(1, min(168, (int)($settings['order_expiry_hours'] ?? 24)));
    $expiresAt = date('Y-m-d H:i:s', time() + ($expiryHours * 3600));

    $open = db()->prepare("SELECT id FROM billing_orders WHERE user_id=? AND package_id=? AND COALESCE(target_wedding_id,0)=? AND status IN ('pending_payment','waiting_verification') ORDER BY id DESC LIMIT 1");
    $open->execute([$userId, (int)$package['id'], (int)($resolvedWeddingId ?? 0)]);
    $existing = (int)$open->fetchColumn();
    if ($existing > 0) return $existing;

    $stmt = db()->prepare("INSERT INTO billing_orders (invoice_number,user_id,package_id,package_name,duration_type,duration_days,grace_days,target_wedding_id,target_wedding_date,normal_price,discount_amount,total_amount,status,expires_at) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?)");
    $invoiceNumber = billing_invoice_number();
    $stmt->execute([
        $invoiceNumber,
        $userId,
        (int)$package['id'],
        (string)$package['name'],
        $durationType,
        $durationDays,
        $graceDays,
        $resolvedWeddingId,
        $targetWeddingDate,
        (int)$discount['normal_price'],
        (int)$discount['discount_amount'],
        $total,
        'pending_payment',
        $expiresAt,
    ]);
    $orderId = (int)db()->lastInsertId();
    try {
        notification_create(
            $userId,
            'invoice_created',
            'Invoice berhasil dibuat',
            'Invoice ' . $invoiceNumber . ' untuk paket ' . (string)$package['name'] . ' senilai ' . format_rupiah($total) . ' siap dibayar.',
            'dashboard/billing.php?invoice=' . $orderId,
            'billing_order',
            $orderId,
            'invoice-created-' . $orderId
        );
    } catch (Throwable $ignored) {
        // Invoice creation remains successful even if notification delivery fails.
    }
    return $orderId;
}

function billing_activate_order(int $orderId, ?int $adminId, string $adminNote = ''): void
{
    ensure_billing_schema();
    $pdo = db();
    $pdo->beginTransaction();
    try {
        $stmt = $pdo->prepare('SELECT * FROM billing_orders WHERE id=? FOR UPDATE');
        $stmt->execute([$orderId]);
        $order = $stmt->fetch();
        if (!$order) throw new RuntimeException('Invoice tidak ditemukan.');
        if ($order['status'] === 'paid') {
            $pdo->commit();
            return;
        }
        if (!in_array($order['status'], ['waiting_verification', 'pending_payment', 'rejected'], true)) {
            throw new RuntimeException('Status invoice tidak dapat disetujui.');
        }

        $durationType = normalize_duration_type((string)($order['duration_type'] ?? 'fixed_days'));
        $newExpiry = null;

        if ($durationType === 'fixed_days') {
            $duration = max(1, (int)$order['duration_days']);
            $userStmt = $pdo->prepare('SELECT package_expires_at FROM users WHERE id=? FOR UPDATE');
            $userStmt->execute([(int)$order['user_id']]);
            $currentExpiry = $userStmt->fetchColumn();
            $base = ($currentExpiry && strtotime((string)$currentExpiry) > time()) ? strtotime((string)$currentExpiry) : time();
            $newExpiry = date('Y-m-d H:i:s', strtotime('+' . $duration . ' days', $base));
        } elseif ($durationType === 'wedding_date') {
            if (empty($order['target_wedding_date'])) throw new RuntimeException('Invoice tidak memiliki snapshot tanggal acara.');
            $grace = max(0, (int)$order['grace_days']);
            $expiryTimestamp = strtotime((string)$order['target_wedding_date'] . ' 23:59:59 +' . $grace . ' days');
            if ($expiryTimestamp <= time()) throw new RuntimeException('Tanggal aktif paket berbasis acara sudah lewat. Buat invoice baru dengan tanggal acara yang valid.');
            $newExpiry = date('Y-m-d H:i:s', $expiryTimestamp);
        } elseif ($durationType === 'lifetime') {
            $newExpiry = null;
        }

        $updateUser = $pdo->prepare('UPDATE users SET package_id=?, package_started_at=NOW(), package_expires_at=? WHERE id=?');
        $updateUser->execute([(int)$order['package_id'], $newExpiry, (int)$order['user_id']]);

        $updateOrder = $pdo->prepare("UPDATE billing_orders SET status='paid', subscription_expires_at=?, paid_at=NOW(), verified_at=NOW(), verified_by=?, admin_note=? WHERE id=?");
        $updateOrder->execute([$newExpiry, $adminId && $adminId > 0 ? $adminId : null, $adminNote, $orderId]);
        $pdo->commit();

        try {
            notification_create(
                (int)$order['user_id'],
                'payment_approved',
                'Pembayaran disetujui',
                'Pembayaran invoice ' . $order['invoice_number'] . ' telah disetujui. Paket ' . $order['package_name'] . ' sekarang aktif.',
                'dashboard/billing.php?invoice=' . $orderId,
                'billing_order',
                $orderId,
                'payment-approved-' . $orderId
            );
        } catch (Throwable $ignored) {
            // Notification failure must not revert a committed payment approval.
        }
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        throw $e;
    }
}

function billing_payment_upload_dir(int $userId): array
{
    $relative = 'uploads/payments/' . $userId;
    $absolute = adana_public_path($relative);
    if (!is_dir($absolute) && !mkdir($absolute, 0755, true) && !is_dir($absolute)) {
        throw new RuntimeException('Folder bukti pembayaran tidak dapat dibuat.');
    }
    $root = adana_public_path('uploads/payments');
    if (is_dir($root)) {
        $guard = $root . '/.htaccess';
        if (!is_file($guard)) @file_put_contents($guard, "Options -Indexes\n<IfModule mod_authz_core.c>\nRequire all denied\n</IfModule>\n<IfModule !mod_authz_core.c>\nDeny from all\n</IfModule>\n");
        if (!is_file($root . '/index.html')) @file_put_contents($root . '/index.html', '');
    }
    return [$absolute, $relative];
}


function ensure_notification_schema(): void
{
    if (!schema_write_allowed()) return;
    static $done = false;
    if ($done) return;
    $pdo = db();
    $pdo->exec("CREATE TABLE IF NOT EXISTS notifications (
        id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL,
        type VARCHAR(60) NOT NULL DEFAULT 'general',
        title VARCHAR(180) NOT NULL,
        message TEXT NOT NULL,
        action_url VARCHAR(500) DEFAULT NULL,
        reference_type VARCHAR(60) DEFAULT NULL,
        reference_id BIGINT DEFAULT NULL,
        dedupe_key VARCHAR(190) DEFAULT NULL,
        is_read TINYINT(1) NOT NULL DEFAULT 0,
        read_at DATETIME DEFAULT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        KEY idx_notifications_user (user_id, is_read, created_at),
        KEY idx_notifications_reference (reference_type, reference_id),
        UNIQUE KEY uq_notifications_dedupe (user_id, dedupe_key),
        CONSTRAINT fk_notifications_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    $done = true;
}

function notification_create(
    int $userId,
    string $type,
    string $title,
    string $message,
    ?string $actionUrl = null,
    ?string $referenceType = null,
    ?int $referenceId = null,
    ?string $dedupeKey = null
): int {
    if ($userId < 1) return 0;
    ensure_notification_schema();
    $title = trim(limit_text($title, 180));
    $message = trim(limit_text($message, 4000));
    $actionUrl = $actionUrl !== null ? trim(limit_text($actionUrl, 500)) : null;
    $type = preg_replace('/[^a-z0-9_-]/i', '', $type) ?: 'general';
    $dedupeKey = $dedupeKey !== null ? trim(limit_text($dedupeKey, 190)) : null;

    $stmt = db()->prepare('INSERT INTO notifications (user_id,type,title,message,action_url,reference_type,reference_id,dedupe_key) VALUES (?,?,?,?,?,?,?,?) ON DUPLICATE KEY UPDATE id=LAST_INSERT_ID(id)');
    $stmt->execute([$userId, $type, $title, $message, $actionUrl, $referenceType, $referenceId, $dedupeKey]);
    return (int)db()->lastInsertId();
}

function notification_notify_super_admins(
    string $type,
    string $title,
    string $message,
    ?string $actionUrl = null,
    ?string $referenceType = null,
    ?int $referenceId = null,
    ?string $dedupeKeyPrefix = null
): void {
    ensure_notification_schema();
    $admins = db()->query("SELECT id FROM users WHERE role='super_admin' AND status='active'")->fetchAll();
    foreach ($admins as $admin) {
        $dedupe = $dedupeKeyPrefix ? $dedupeKeyPrefix . '-admin-' . (int)$admin['id'] : null;
        notification_create((int)$admin['id'], $type, $title, $message, $actionUrl, $referenceType, $referenceId, $dedupe);
    }
}

function notification_unread_count(int $userId): int
{
    if ($userId < 1) return 0;
    ensure_notification_schema();
    $stmt = db()->prepare('SELECT COUNT(*) FROM notifications WHERE user_id=? AND is_read=0');
    $stmt->execute([$userId]);
    return (int)$stmt->fetchColumn();
}

function notification_recent(int $userId, int $limit = 8): array
{
    if ($userId < 1) return [];
    ensure_notification_schema();
    $limit = max(1, min(50, $limit));
    $stmt = db()->prepare('SELECT * FROM notifications WHERE user_id=? ORDER BY is_read ASC, created_at DESC LIMIT ' . $limit);
    $stmt->execute([$userId]);
    return $stmt->fetchAll();
}

function notification_mark_read(int $notificationId, int $userId): void
{
    ensure_notification_schema();
    $stmt = db()->prepare('UPDATE notifications SET is_read=1, read_at=COALESCE(read_at,NOW()) WHERE id=? AND user_id=?');
    $stmt->execute([$notificationId, $userId]);
}

function notification_mark_all_read(int $userId): void
{
    ensure_notification_schema();
    $stmt = db()->prepare('UPDATE notifications SET is_read=1, read_at=COALESCE(read_at,NOW()) WHERE user_id=? AND is_read=0');
    $stmt->execute([$userId]);
}

function notification_delete_read(int $userId): void
{
    ensure_notification_schema();
    $stmt = db()->prepare('DELETE FROM notifications WHERE user_id=? AND is_read=1');
    $stmt->execute([$userId]);
}

function notification_sync_account(array $user): void
{
    $userId = (int)($user['id'] ?? 0);
    if ($userId < 1) return;
    ensure_notification_schema();

    if (($user['role'] ?? 'user') === 'user') {
        try {
            billing_expire_stale_orders($userId);
            $stmt = db()->prepare("SELECT id, invoice_number, package_name FROM billing_orders WHERE user_id=? AND status='expired' ORDER BY id DESC LIMIT 20");
            $stmt->execute([$userId]);
            foreach ($stmt->fetchAll() as $order) {
                notification_create(
                    $userId,
                    'billing_expired',
                    'Invoice kedaluwarsa',
                    'Invoice ' . $order['invoice_number'] . ' untuk paket ' . $order['package_name'] . ' telah kedaluwarsa.',
                    'dashboard/billing.php?invoice=' . (int)$order['id'],
                    'billing_order',
                    (int)$order['id'],
                    'billing-expired-' . (int)$order['id']
                );
            }
        } catch (Throwable $ignored) {
            // Notification sync must never block dashboard access.
        }

        if (!empty($user['package_expires_at'])) {
            $expiry = strtotime((string)$user['package_expires_at']);
            $days = (int)ceil(($expiry - time()) / 86400);
            if ($days >= 0 && $days <= 7) {
                notification_create(
                    $userId,
                    'package_expiring',
                    'Paket segera berakhir',
                    'Paket ' . ($user['package_name'] ?? 'aktif') . ' akan berakhir pada ' . date('d M Y H:i', $expiry) . '.',
                    'dashboard/billing.php',
                    'package',
                    (int)($user['package_id'] ?? 0),
                    'package-expiring-' . date('Ymd', $expiry)
                );
            }
        }
    }
}

function notification_type_label(string $type): string
{
    return [
        'invoice_created' => 'Invoice',
        'payment_uploaded' => 'Pembayaran',
        'payment_approved' => 'Pembayaran Disetujui',
        'payment_rejected' => 'Pembayaran Ditolak',
        'billing_expired' => 'Invoice Kedaluwarsa',
        'package_expiring' => 'Paket Hampir Berakhir',
        'system' => 'Sistem',
        'general' => 'Informasi',
    ][$type] ?? ucfirst(str_replace('_', ' ', $type));
}


function ensure_share_center_schema(): void
{
    if (!schema_write_allowed()) return;
    static $done = false;
    if ($done) return;
    $pdo = db();
    if ($pdo->inTransaction()) return;

    $columns = [
        'seo_title' => "ALTER TABLE weddings ADD COLUMN seo_title VARCHAR(180) DEFAULT NULL AFTER title",
        'seo_description' => "ALTER TABLE weddings ADD COLUMN seo_description VARCHAR(320) DEFAULT NULL AFTER seo_title",
        'social_image' => "ALTER TABLE weddings ADD COLUMN social_image TEXT DEFAULT NULL AFTER cover_photo",
        'share_message' => "ALTER TABLE weddings ADD COLUMN share_message TEXT DEFAULT NULL AFTER social_image",
        'allow_indexing' => "ALTER TABLE weddings ADD COLUMN allow_indexing TINYINT(1) NOT NULL DEFAULT 0 AFTER share_message",
        'published_at' => "ALTER TABLE weddings ADD COLUMN published_at DATETIME DEFAULT NULL AFTER status",
    ];
    foreach ($columns as $name => $sql) {
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='weddings' AND COLUMN_NAME=?");
        $stmt->execute([$name]);
        if ((int)$stmt->fetchColumn() === 0) $pdo->exec($sql);
    }

    $pdo->exec("CREATE TABLE IF NOT EXISTS wedding_share_events (
        id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        wedding_id INT NOT NULL,
        guest_id INT DEFAULT NULL,
        channel VARCHAR(30) NOT NULL DEFAULT 'copy',
        visitor_hash CHAR(64) DEFAULT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        KEY idx_share_wedding_created (wedding_id, created_at),
        KEY idx_share_wedding_channel (wedding_id, channel),
        CONSTRAINT fk_share_wedding FOREIGN KEY (wedding_id) REFERENCES weddings(id) ON DELETE CASCADE,
        CONSTRAINT fk_share_guest FOREIGN KEY (guest_id) REFERENCES wedding_guests(id) ON DELETE SET NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    $done = true;
}

function normalize_wedding_share_settings(array $source, array $wedding): array
{
    $limit = static function(string $value, int $max): string {
        $value = trim($value);
        return function_exists('mb_substr') ? mb_substr($value, 0, $max) : substr($value, 0, $max);
    };
    $defaultTitle = trim((string)($wedding['title'] ?? 'Undangan Acara'));
    $defaultDescription = 'Kami mengundang Bapak/Ibu/Saudara/i untuk hadir dan memberikan doa terbaik pada hari bahagia kami.';
    return [
        'seo_title' => $limit((string)($source['seo_title'] ?? ''), 180) ?: $defaultTitle,
        'seo_description' => $limit((string)($source['seo_description'] ?? ''), 320) ?: $defaultDescription,
        'social_image' => $limit((string)($source['social_image'] ?? ''), 1000),
        'share_message' => $limit((string)($source['share_message'] ?? ''), 1000),
        'allow_indexing' => !empty($source['allow_indexing']) ? 1 : 0,
    ];
}

function wedding_share_message(array $wedding, ?string $url = null): string
{
    $url = $url ?: public_wedding_url((string)$wedding['slug']);
    $profile = invitation_profile($wedding);
    $primary = trim((string)($profile['primary_display'] ?? ''));
    $secondary = trim((string)($profile['secondary_display'] ?? ''));
    $displayNames = trim((string)($profile['display_names'] ?? ''));
    $title = trim((string)($wedding['title'] ?? '')) ?: (string)($profile['default_title'] ?? 'Undangan Acara');
    $template = trim((string)($wedding['share_message'] ?? ''));
    if ($template === '') {
        $template = "Dengan penuh kebahagiaan, kami mengundang Bapak/Ibu/Saudara/i untuk hadir pada {title}. Silakan buka undangan melalui tautan berikut:\n{url}";
    }
    return strtr($template, [
        '{couple}' => $displayNames,
        '{primary}' => $primary,
        '{secondary}' => $secondary,
        '{bride}' => $primary,
        '{groom}' => $secondary,
        '{event}' => $title,
        '{title}' => $title,
        '{url}' => $url,
    ]);
}

function wedding_social_meta(array $wedding): array
{
    ensure_share_center_schema();
    $title = trim((string)($wedding['seo_title'] ?? '')) ?: (string)$wedding['title'];
    $description = trim((string)($wedding['seo_description'] ?? '')) ?: 'Undangan digital ' . $title . '.';
    $image = safe_public_url(trim((string)($wedding['social_image'] ?? '')), true) ?: safe_public_url(trim((string)($wedding['cover_photo'] ?? '')), true) ?: fallback_cover((string)($wedding['invitation_type'] ?? 'wedding'));
    return [
        'description' => $description,
        'canonical' => public_wedding_url((string)$wedding['slug']),
        'image' => $image,
        'og_title' => $title,
        'og_description' => $description,
        'og_type' => 'website',
        'robots' => !empty($wedding['allow_indexing']) && ($wedding['status'] ?? '') === 'published' && normalize_wedding_access_mode((string)($wedding['access_mode'] ?? 'public')) === 'public' ? 'index,follow' : 'noindex,nofollow',
    ];
}

function wedding_share_counts(int $weddingId): array
{
    ensure_share_center_schema();
    $stmt = db()->prepare('SELECT channel, COUNT(*) AS total FROM wedding_share_events WHERE wedding_id=? GROUP BY channel ORDER BY total DESC');
    $stmt->execute([$weddingId]);
    $byChannel = [];
    $total = 0;
    foreach ($stmt->fetchAll() as $row) {
        $byChannel[(string)$row['channel']] = (int)$row['total'];
        $total += (int)$row['total'];
    }
    return ['total' => $total, 'channels' => $byChannel];
}

function record_wedding_share(int $weddingId, string $channel, ?int $guestId = null): void
{
    ensure_share_center_schema();
    $allowed = ['native', 'whatsapp', 'facebook', 'telegram', 'copy', 'email'];
    if (!in_array($channel, $allowed, true)) $channel = 'copy';
    $identity = ($_SERVER['REMOTE_ADDR'] ?? 'unknown') . '|' . ($_SERVER['HTTP_USER_AGENT'] ?? 'unknown') . '|' . date('Y-m-d-H');
    $hash = hash('sha256', $identity);
    $stmt = db()->prepare('SELECT id FROM wedding_share_events WHERE wedding_id=? AND channel=? AND visitor_hash=? AND created_at >= DATE_SUB(NOW(), INTERVAL 10 MINUTE) LIMIT 1');
    $stmt->execute([$weddingId, $channel, $hash]);
    if ($stmt->fetch()) return;
    $stmt = db()->prepare('INSERT INTO wedding_share_events (wedding_id,guest_id,channel,visitor_hash) VALUES (?,?,?,?)');
    $stmt->execute([$weddingId, $guestId ?: null, $channel, $hash]);
}

function wedding_publish_checklist(array $wedding): array
{
    ensure_share_center_schema();
    $wid = (int)$wedding['id'];
    $stmt = db()->prepare('SELECT COUNT(*) FROM wedding_events WHERE wedding_id=?');
    $stmt->execute([$wid]);
    $eventCount = (int)$stmt->fetchColumn();

    $accessMode = normalize_wedding_access_mode((string)($wedding['access_mode'] ?? 'public'));
    $privacyReady = $accessMode !== 'pin' || !empty($wedding['access_pin_hash']);

    $runtime = wedding_runtime_entitlements($wedding);
    $owner = $runtime['owner'] ?? [];
    $themeReady = true;
    if (!empty($wedding['theme_id'])) {
        $themeStmt = db()->prepare('SELECT * FROM themes WHERE id=? LIMIT 1');
        $themeStmt->execute([(int)$wedding['theme_id']]);
        $themeReady = user_can_access_theme($owner, $themeStmt->fetch() ?: null);
    }

    $profile = invitation_profile($wedding);
    $usesSecondary = !empty($profile['uses_secondary']);
    $identityLabel = $usesSecondary
        ? trim((string)($profile['primary_label'] ?? 'Nama utama')) . ' dan ' . trim((string)($profile['secondary_label'] ?? 'Nama pendamping'))
        : trim((string)($profile['primary_label'] ?? 'Nama acara / penyelenggara'));
    $identityReady = trim((string)($profile['primary_name'] ?? '')) !== ''
        && (!$usesSecondary || trim((string)($profile['secondary_name'] ?? '')) !== '');

    $checks = [
        ['label' => $identityLabel, 'ok' => $identityReady, 'required' => true],
        ['label' => 'Data acara tersedia', 'ok' => $eventCount > 0, 'required' => true],
        ['label' => 'Cover atau social image tersedia', 'ok' => trim((string)($wedding['social_image'] ?? $wedding['cover_photo'] ?? '')) !== '', 'required' => true],
        ['label' => 'Judul SEO tersedia', 'ok' => trim((string)($wedding['seo_title'] ?? $wedding['title'] ?? '')) !== '', 'required' => true],
        ['label' => 'Deskripsi share tersedia', 'ok' => trim((string)($wedding['seo_description'] ?? '')) !== '', 'required' => true],
        ['label' => 'Privasi undangan siap', 'ok' => $privacyReady, 'required' => true],
        ['label' => 'Tema sesuai paket aktif', 'ok' => $themeReady, 'required' => true],
        ['label' => 'Status Published', 'ok' => ($wedding['status'] ?? '') === 'published', 'required' => false],
    ];
    $passed = count(array_filter($checks, static fn(array $item): bool => $item['ok']));
    $requiredChecks = array_values(array_filter($checks, static fn(array $item): bool => !empty($item['required'])));
    $publishReady = count(array_filter($requiredChecks, static fn(array $item): bool => $item['ok'])) === count($requiredChecks);
    return [
        'checks' => $checks,
        'passed' => $passed,
        'total' => count($checks),
        'ready' => $publishReady,
        'complete' => $passed === count($checks),
    ];
}

function csv_download_headers(string $filename): void
{
    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename="' . str_replace('"', '', $filename) . '"');
    header('Pragma: no-cache');
    header('Expires: 0');
    echo "\xEF\xBB\xBF";
}

function dashboard_header(string $title, string $pageClass = ''): void
{
    send_private_page_headers();
    $pageClass = trim((string)preg_replace('/[^a-zA-Z0-9_-]+/', ' ', $pageClass));
    $user = current_user();
    $flashes = get_flashes();
    $isAdmin = is_super_admin($user);
    if (!$isAdmin || str_contains($pageClass, 'uw-editor-page')) {
        $GLOBALS['invite_user_workspace'] = true;
        echo view('workspace.header', compact('title', 'pageClass', 'user', 'flashes'))->render();
        return;
    }
    $GLOBALS['invite_user_workspace'] = false;
    $securitySchemaReady = runtime_column_exists('packages', 'allow_premium_assets') && runtime_column_exists('weddings', 'access_mode');
    $accountSchemaReady = account_recovery_schema_ready();
    $notificationUnread = 0;
    try {
        ensure_notification_schema();
        if ($user) {
            notification_sync_account($user);
            $notificationUnread = notification_unread_count((int)$user['id']);
        }
    } catch (Throwable $ignored) {
        // Dashboard must remain available if notification schema is still pending.
    }
    ?>
<!doctype html>
<html lang="id"<?= $pageClass !== '' ? ' class="' . e($pageClass) . '"' : '' ?>>
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e($title) ?> - <?= e(brand_name()) ?></title>
  <meta name="theme-color" content="<?= e(brand_theme_color()) ?>">
  <link rel="icon" href="<?= e(brand_mark_url()) ?>">
  <link rel="apple-touch-icon" href="<?= e(brand_mark_url()) ?>">
  <link rel="manifest" href="<?= e(base_url('manifest.php')) ?>">
  <link rel="stylesheet" href="<?= e(base_url('assets/css/style.css?v=' . rawurlencode(APP_VERSION))) ?>">
  <link rel="stylesheet" href="<?= e(base_url('assets/css/invitation-special-assets.css?v=' . rawurlencode(APP_VERSION))) ?>">
  <link rel="stylesheet" href="<?= e(base_url('assets/css/invitation-layout-v64.css?v=' . rawurlencode(APP_VERSION))) ?>">
  <link rel="stylesheet" href="<?= e(base_url('assets/css/invitation-preview.css?v=1')) ?>">
  <link rel="stylesheet" href="<?= e(base_url('assets/css/photo-studio-v65.css?v=' . rawurlencode(APP_VERSION))) ?>">
  <link rel="stylesheet" href="<?= e(base_url('assets/css/cinematic-invitation-v66.css?v=' . rawurlencode(APP_VERSION))) ?>">
  <link rel="stylesheet" href="<?= e(base_url('assets/css/imported-template-fonts.css?v=' . rawurlencode(APP_VERSION))) ?>">
  <link rel="stylesheet" href="<?= e(base_url('assets/css/imported-templates.css?v=' . rawurlencode(APP_VERSION))) ?>">
  <link rel="stylesheet" href="<?= e(base_url('assets/css/akaddigitech-catalog.css?v=' . rawurlencode(APP_VERSION))) ?>">
  <link rel="stylesheet" href="<?= e(base_url('assets/css/nusantara-scenes.css?v=2')) ?>">
  <link rel="stylesheet" href="<?= e(base_url('assets/css/invitation-responsive.css?v=2')) ?>">
  <script src="<?= e(base_url('assets/js/invitation-responsive.js?v=2')) ?>" defer></script>
</head>
<body class="dashboard-body">
  <button type="button" class="dash-sidebar-backdrop" data-dash-sidebar-backdrop aria-label="Tutup menu dashboard" aria-hidden="true"></button>
  <aside class="dash-sidebar" id="dashboardSidebar" data-dash-sidebar aria-hidden="false">
    <div class="dash-sidebar-head">
      <a class="dash-brand" href="<?= e(base_url('dashboard/index.php')) ?>">
        <img src="<?= e(brand_mark_url()) ?>" alt="" class="brand-mark-image" width="44" height="44">
        <div><strong><?= e(brand_name()) ?></strong><small>Builder v<?= e(APP_VERSION) ?></small></div>
      </a>
      <button type="button" class="dash-sidebar-close" data-dash-sidebar-close aria-label="Tutup sidebar">×</button>
    </div>
    <nav class="dash-nav">
      <a href="<?= e(base_url('dashboard/index.php')) ?>">Dashboard</a>
      <a href="<?= e(base_url('dashboard/billing.php')) ?>">Paket & Billing</a>
      <a href="<?= e(base_url('dashboard/payouts.php')) ?>">Saldo & Pencairan</a>
      <a class="dash-notification-link" href="<?= e(base_url('dashboard/notifications.php')) ?>"><span>Notifikasi</span><?php if ($notificationUnread > 0): ?><b><?= e($notificationUnread > 99 ? '99+' : $notificationUnread) ?></b><?php endif; ?></a>
      <?php if ($isAdmin): ?>
        <div class="dash-nav-title">Super Admin</div>
        <a href="<?= e(base_url('dashboard/weddings/index.php?scope=all')) ?>">Semua Undangan</a>
        <a href="<?= e(base_url('dashboard/admin/users.php')) ?>">Kelola User</a>
        <a href="<?= e(base_url('dashboard/admin/packages.php')) ?>">Paket Harga</a>
        <a href="<?= e(base_url('dashboard/admin/billing.php')) ?>">Billing & Pembayaran</a>
        <a href="<?= e(base_url('dashboard/admin/payouts.php')) ?>">Pencairan & Payout</a>
        <a href="<?= e(base_url('dashboard/admin/themes.php')) ?>">Tema Warna</a>
        <a href="<?= e(base_url('dashboard/admin/templates.php')) ?>">Koleksi Desain</a>
        <a href="<?= e(base_url('dashboard/admin/landing.php')) ?>">Pengaturan Landing</a>
        <a href="<?= e(base_url('dashboard/admin/branding.php')) ?>">White-Label Center</a>
        <a href="<?= e(base_url('dashboard/admin/ads.php')) ?>">Iklan & Promosi</a>
        <a href="<?= e(base_url('dashboard/admin/upgrades.php')) ?>">Upgrade Sistem</a>
        <a href="<?= e(base_url('dashboard/admin/system-check.php')) ?>">System Check</a>
        <a href="<?= e(base_url('dashboard/admin/activity-logs.php')) ?>">Audit Aktivitas</a>
      <?php endif; ?>
      <div class="dash-nav-title">Public</div>
      <a href="<?= e(base_url('index.php')) ?>" target="_blank">Landing Page</a>
    </nav>
    <div class="dash-user">
      <small>Login sebagai</small>
      <strong><?= e($user['name'] ?? '-') ?></strong>
      <em><?= e($user['role'] ?? '-') ?><?= !$isAdmin && !empty($user['package_name']) ? ' • ' . e($user['package_name']) : '' ?></em>
      <form method="post" action="<?= e(base_url('auth/logout.php')) ?>" class="dash-logout-form">
        <?= app_csrf_field() ?><button type="submit">Logout</button>
      </form>
    </div>
  </aside>
  <main class="dash-main">
    <div class="dash-mobile-header">
      <button type="button" class="dash-menu-toggle" data-dash-menu-toggle aria-controls="dashboardSidebar" aria-expanded="false" aria-label="Buka menu dashboard">
        <span class="dash-menu-icon" aria-hidden="true"><i></i><i></i><i></i></span>
        <strong>Menu</strong>
      </button>
      <a class="dash-mobile-brand" href="<?= e(base_url('dashboard/index.php')) ?>">
        <img src="<?= e(brand_mark_url()) ?>" alt="" class="brand-mark-image" width="36" height="36"><strong><?= e(brand_name()) ?></strong>
      </a>
      <div class="dash-mobile-actions">
        <a class="dash-mobile-notification" href="<?= e(base_url('dashboard/notifications.php')) ?>" aria-label="Notifikasi<?= $notificationUnread ? ' belum dibaca ' . e($notificationUnread) : '' ?>">
          <span>🔔</span><?php if ($notificationUnread > 0): ?><b><?= e($notificationUnread > 9 ? '9+' : $notificationUnread) ?></b><?php endif; ?>
        </a>
        <form method="post" action="<?= e(base_url('auth/logout.php')) ?>" class="dash-mobile-logout-form">
          <?= app_csrf_field() ?><button class="dash-mobile-logout" type="submit" aria-label="Keluar dari akun" title="Keluar"><span aria-hidden="true">↗</span><span class="dash-mobile-logout-label">Keluar</span></button>
        </form>
      </div>
    </div>
    <header class="dash-topbar">
      <div>
        <p class="eyebrow">Panel <?= $isAdmin ? 'Super Admin' : 'User' ?></p>
        <h1><?= e($title) ?></h1>
      </div>
    </header>
    <?php foreach ($flashes as $f): ?>
      <div class="alert alert-<?= e($f['type']) ?>"><?= e($f['message']) ?></div>
    <?php endforeach; ?>
    <?php if ($isAdmin && (!$securitySchemaReady || !$accountSchemaReady)): ?>
      <div class="alert alert-warning production-upgrade-alert"><strong>Upgrade v5.9.0 diperlukan.</strong> Jalankan <a href="<?= e(base_url('dashboard/admin/upgrades.php')) ?>">Upgrade Sistem</a> sebelum memakai verifikasi email dan pemulihan akun.</div>
    <?php endif; ?>
    <?php
}

function dashboard_footer(): void
{
    if (!empty($GLOBALS['invite_user_workspace'])) {
        echo view('workspace.footer')->render();
        return;
    }
    $footer = runtime_brand_settings()['brand_footer_text'] ?? '';
    ?>
  <?php if ($footer !== ''): ?><footer class="custom-brand-footer"><?= e($footer) ?></footer><?php endif; ?>
  </main>
  <script src="<?= e(base_url('assets/js/invitation-special-assets.js?v=' . rawurlencode(APP_VERSION))) ?>"></script>
  <script src="<?= e(base_url('assets/js/app.js?v=' . rawurlencode(APP_VERSION . '-regional-2'))) ?>"></script>
  <script src="<?= e(base_url('assets/js/photo-studio-v65.js?v=' . rawurlencode(APP_VERSION))) ?>"></script>
  <script src="<?= e(base_url('assets/js/vendor/qrcode.min.js?v=1.0.0')) ?>"></script>
  <script src="<?= e(base_url('assets/js/cinematic-invitation-v66.js?v=' . rawurlencode(APP_VERSION))) ?>"></script>
  <script src="<?= e(base_url('assets/js/nusantara-scenes.js?v=2')) ?>"></script>
</body>
</html>
    <?php
}

function public_header(string $title = APP_NAME, array $meta = []): void
{
    send_public_security_headers(!empty($meta['allow_frame']));
    $description = trim((string)($meta['description'] ?? 'Buat undangan digital untuk berbagai jenis acara; lengkap dengan RSVP, galeri, hadiah digital, dan link personal tamu.'));
    $canonical = safe_public_url(trim((string)($meta['canonical'] ?? '')), true);
    $image = safe_public_url(trim((string)($meta['image'] ?? brand_social_image_url())), true);
    $ogTitle = trim((string)($meta['og_title'] ?? $title));
    $ogDescription = trim((string)($meta['og_description'] ?? $description));
    $ogType = trim((string)($meta['og_type'] ?? 'website')) ?: 'website';
    $robots = trim((string)($meta['robots'] ?? 'index,follow')) ?: 'index,follow';
    $assetProfile = ($meta['asset_profile'] ?? 'full') === 'marketing' ? 'marketing' : 'full';
    $GLOBALS['adana_public_asset_profile'] = $assetProfile;
    ?>
<!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e($title) ?></title>
  <meta name="theme-color" content="<?= e(brand_theme_color()) ?>">
  <link rel="icon" href="<?= e(brand_mark_url()) ?>">
  <link rel="apple-touch-icon" href="<?= e(brand_mark_url()) ?>">
  <link rel="manifest" href="<?= e(base_url('manifest.php')) ?>">
  <meta name="description" content="<?= e($description) ?>">
  <meta name="robots" content="<?= e($robots) ?>">
  <?php if ($canonical): ?><link rel="canonical" href="<?= e($canonical) ?>"><?php endif; ?>
  <meta property="og:locale" content="id_ID">
  <meta property="og:type" content="<?= e($ogType) ?>">
  <meta property="og:title" content="<?= e($ogTitle) ?>">
  <meta property="og:description" content="<?= e($ogDescription) ?>">
  <?php if ($canonical): ?><meta property="og:url" content="<?= e($canonical) ?>"><?php endif; ?>
  <?php if ($image): ?><meta property="og:image" content="<?= e($image) ?>"><meta name="twitter:card" content="summary_large_image"><?php else: ?><meta name="twitter:card" content="summary"><?php endif; ?>
  <meta name="twitter:title" content="<?= e($ogTitle) ?>">
  <meta name="twitter:description" content="<?= e($ogDescription) ?>">
  <?php if ($image): ?><meta name="twitter:image" content="<?= e($image) ?>"><?php endif; ?>
  <link rel="stylesheet" href="<?= e(base_url('assets/css/style.css?v=' . rawurlencode(APP_VERSION))) ?>">
  <link rel="stylesheet" href="<?= e(base_url('assets/css/invitation-layout-v64.css?v=' . rawurlencode(APP_VERSION))) ?>">
  <link rel="stylesheet" href="<?= e(base_url('assets/css/invitation-preview.css?v=1')) ?>">
  <?php if ($assetProfile === 'full'): ?>
  <link rel="stylesheet" href="<?= e(base_url('assets/css/invitation-special-assets.css?v=' . rawurlencode(APP_VERSION))) ?>">
  <link rel="stylesheet" href="<?= e(base_url('assets/css/photo-studio-v65.css?v=' . rawurlencode(APP_VERSION))) ?>">
  <link rel="stylesheet" href="<?= e(base_url('assets/css/cinematic-invitation-v66.css?v=' . rawurlencode(APP_VERSION))) ?>">
  <link rel="stylesheet" href="<?= e(base_url('assets/css/imported-template-fonts.css?v=' . rawurlencode(APP_VERSION))) ?>">
  <link rel="stylesheet" href="<?= e(base_url('assets/css/imported-templates.css?v=' . rawurlencode(APP_VERSION))) ?>">
  <link rel="stylesheet" href="<?= e(base_url('assets/css/akaddigitech-catalog.css?v=' . rawurlencode(APP_VERSION))) ?>">
  <link rel="stylesheet" href="<?= e(base_url('assets/css/nusantara-scenes.css?v=2')) ?>">
  <?php endif; ?>
  <link rel="stylesheet" href="<?= e(base_url('assets/css/invitation-responsive.css?v=2')) ?>">
  <script src="<?= e(base_url('assets/js/invitation-responsive.js?v=2')) ?>" defer></script>
</head>
<body>
    <?php
}

function public_footer(): void
{
    $footer = runtime_brand_settings()['brand_footer_text'] ?? '';
    $assetProfile = ($GLOBALS['adana_public_asset_profile'] ?? 'full') === 'marketing' ? 'marketing' : 'full';
    ?>
  <?php if ($footer !== ''): ?><footer class="custom-brand-footer"><?= e($footer) ?></footer><?php endif; ?>
  <?php if ($assetProfile === 'full'): ?><script src="<?= e(base_url('assets/js/invitation-special-assets.js?v=' . rawurlencode(APP_VERSION))) ?>"></script><?php endif; ?>
  <script src="<?= e(base_url('assets/js/app.js?v=' . rawurlencode(APP_VERSION . '-regional-2'))) ?>"></script>
  <?php if ($assetProfile === 'full'): ?>
  <script src="<?= e(base_url('assets/js/photo-studio-v65.js?v=' . rawurlencode(APP_VERSION))) ?>"></script>
  <script src="<?= e(base_url('assets/js/vendor/qrcode.min.js?v=1.0.0')) ?>"></script>
  <script src="<?= e(base_url('assets/js/cinematic-invitation-v66.js?v=' . rawurlencode(APP_VERSION))) ?>"></script>
  <script src="<?= e(base_url('assets/js/nusantara-scenes.js?v=2')) ?>"></script>
  <?php endif; ?>
</body>
</html>
    <?php
}

function invitation_video_embed_url(string $url): string
{
    $url = safe_public_url(trim($url), true);
    if ($url === '') return '';
    $parts = parse_url($url);
    $host = strtolower((string)($parts['host'] ?? ''));
    $path = trim((string)($parts['path'] ?? ''), '/');
    $videoId = '';
    if (in_array($host, ['youtu.be', 'www.youtu.be'], true)) {
        $videoId = explode('/', $path)[0] ?? '';
    } elseif (in_array($host, ['youtube.com', 'www.youtube.com', 'm.youtube.com'], true)) {
        parse_str((string)($parts['query'] ?? ''), $query);
        $videoId = (string)($query['v'] ?? '');
        if ($videoId === '' && preg_match('~^(?:embed|shorts)/([a-zA-Z0-9_-]{6,20})~', $path, $match)) $videoId = $match[1];
    }
    if ($videoId !== '' && preg_match('/^[a-zA-Z0-9_-]{6,20}$/', $videoId)) {
        return 'https://www.youtube-nocookie.com/embed/' . rawurlencode($videoId);
    }
    if (in_array($host, ['vimeo.com', 'www.vimeo.com', 'player.vimeo.com'], true) && preg_match('/(?:video\/)?([0-9]{6,12})$/', $path, $match)) {
        return 'https://player.vimeo.com/video/' . $match[1];
    }
    return '';
}

function format_rupiah($value): string
{
    return 'Rp ' . number_format((int)$value, 0, ',', '.');
}

function fallback_cover(string $eventType = 'wedding'): string
{
    // A single hardcoded beach-wedding photo used to stand in for every
    // invitation type -- a corporate or graduation invite with no cover set
    // would show a bridal couple. Curated, locally-hosted, license-clear
    // photos (see public/assets/images/category-covers/SOURCES.md) per
    // invitation type fix that mismatch.
    static $covers = null;
    if ($covers === null) {
        $covers = [
            'wedding' => base_url('assets/images/category-covers/wedding.jpg'),
            'general' => base_url('assets/images/category-covers/general.jpg'),
            'aqiqah' => base_url('assets/images/category-covers/aqiqah.jpg'),
            'graduation' => base_url('assets/images/category-covers/graduation.jpg'),
            'birthday' => base_url('assets/images/category-covers/birthday.jpg'),
            'engagement' => base_url('assets/images/category-covers/engagement.jpg'),
            'thanksgiving' => base_url('assets/images/category-covers/thanksgiving.jpg'),
            'corporate' => base_url('assets/images/category-covers/corporate.jpg'),
            'religious' => base_url('assets/images/category-covers/religious.jpg'),
        ];
    }
    $type = normalize_invitation_type($eventType);
    return $covers[$type] ?? $covers['wedding'];
}

/**
 * v5.8.0 production/security schema. This function is intentionally writable
 * only when invoked from the Upgrade System.
 */
function ensure_production_security_schema(): void
{
    if (!schema_write_allowed()) return;
    $pdo = db();
    if ($pdo->inTransaction()) {
        throw new RuntimeException('Migrasi keamanan tidak boleh dijalankan di dalam transaksi aktif.');
    }

    $packageColumns = [
        'allow_premium_assets' => "ALTER TABLE packages ADD COLUMN allow_premium_assets TINYINT(1) NOT NULL DEFAULT 0 AFTER allow_custom_slug",
    ];
    foreach ($packageColumns as $column => $sql) {
        if (!runtime_column_exists('packages', $column)) $pdo->exec($sql);
    }
    $pdo->exec("UPDATE packages SET allow_premium_assets=1 WHERE price>0 OR slug IN ('basic','premium')");
    $pdo->exec("UPDATE packages SET allow_premium_assets=0 WHERE slug='free'");

    $weddingColumns = [
        'access_mode' => "ALTER TABLE weddings ADD COLUMN access_mode VARCHAR(24) NOT NULL DEFAULT 'public' AFTER allow_indexing",
        'access_pin_hash' => "ALTER TABLE weddings ADD COLUMN access_pin_hash VARCHAR(255) DEFAULT NULL AFTER access_mode",
    ];
    foreach ($weddingColumns as $column => $sql) {
        if (!runtime_column_exists('weddings', $column)) $pdo->exec($sql);
    }
    // Drafts/private workspaces should not be indexed by default.
    $pdo->exec("UPDATE weddings SET allow_indexing=0 WHERE status<>'published' OR access_mode<>'public'");

    $pdo->exec("CREATE TABLE IF NOT EXISTS security_rate_limits (
        key_hash CHAR(64) PRIMARY KEY,
        scope VARCHAR(80) NOT NULL,
        hit_count INT UNSIGNED NOT NULL DEFAULT 0,
        window_started_at DATETIME NOT NULL,
        blocked_until DATETIME DEFAULT NULL,
        updated_at DATETIME NOT NULL,
        KEY idx_rate_scope_updated (scope, updated_at),
        KEY idx_rate_blocked (blocked_until)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

    $pdo->exec("CREATE TABLE IF NOT EXISTS activity_logs (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT DEFAULT NULL,
        action VARCHAR(160) NOT NULL,
        description TEXT DEFAULT NULL,
        ip_address VARCHAR(60) DEFAULT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        KEY idx_activity_user (user_id, created_at),
        CONSTRAINT fk_logs_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

    $activityColumns = [
        'entity_type' => "ALTER TABLE activity_logs ADD COLUMN entity_type VARCHAR(80) DEFAULT NULL AFTER description",
        'entity_id' => "ALTER TABLE activity_logs ADD COLUMN entity_id BIGINT DEFAULT NULL AFTER entity_type",
        'user_agent' => "ALTER TABLE activity_logs ADD COLUMN user_agent VARCHAR(500) DEFAULT NULL AFTER ip_address",
        'metadata_json' => "ALTER TABLE activity_logs ADD COLUMN metadata_json LONGTEXT DEFAULT NULL AFTER user_agent",
    ];
    foreach ($activityColumns as $column => $sql) {
        if (!runtime_column_exists('activity_logs', $column)) $pdo->exec($sql);
    }
    try {
        if (!upgrade_index_exists('activity_logs', 'idx_activity_action')) $pdo->exec('ALTER TABLE activity_logs ADD KEY idx_activity_action (action, created_at)');
        if (!upgrade_index_exists('activity_logs', 'idx_activity_entity')) $pdo->exec('ALTER TABLE activity_logs ADD KEY idx_activity_entity (entity_type, entity_id, created_at)');
    } catch (Throwable $ignored) {
        // Index health will be reported by the Upgrade Center.
    }

    // Remove obsolete dangerous URL schemes from structured URL columns.
    $pdo->exec("UPDATE wedding_events SET map_url=NULL WHERE map_url IS NOT NULL AND map_url<>'' AND LOWER(map_url) NOT REGEXP '^https?://' ");
    $pdo->exec("UPDATE landing_ads SET target_url=NULL WHERE target_url IS NOT NULL AND target_url<>'' AND LOWER(target_url) NOT REGEXP '^https?://' AND target_url NOT LIKE '/%' ");

    rate_limit_cleanup();
}
