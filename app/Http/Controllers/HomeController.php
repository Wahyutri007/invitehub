<?php

namespace App\Http\Controllers;

use App\Services\PageResponder;
use App\Support\DesignCatalog;
use FilesystemIterator;
use finfo;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use PDO;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use RuntimeException;
use Throwable;

class HomeController extends Controller
{
    public function index(Request $request, PageResponder $pages): Response
    {
        return $pages->page($request, function (): mixed {
            $packages = [];
            $catalogTemplates = [];
            try {
                ensure_package_discount_schema();
                $packages = db()->query("SELECT * FROM packages WHERE status='active' ORDER BY sort_order ASC, price ASC")->fetchAll();
                $catalogTemplates = get_wedding_templates(true);
            } catch (Throwable $e) {
                $packages = [
                    ['name'=>'Free','price'=>0,'discount_type'=>'none','discount_value'=>0,'description'=>'Coba undangan digital dasar.','max_weddings'=>1,'max_gallery'=>5,'max_storage_mb'=>25,'allow_music'=>0,'allow_gift'=>0,'allow_custom_slug'=>0],
                    ['name'=>'Basic','price'=>49000,'discount_type'=>'none','discount_value'=>0,'description'=>'Fitur lengkap untuk berbagai jenis acara.','max_weddings'=>3,'max_gallery'=>20,'max_storage_mb'=>200,'allow_music'=>1,'allow_gift'=>1,'allow_custom_slug'=>1],
                    ['name'=>'Premium','price'=>99000,'discount_type'=>'none','discount_value'=>0,'description'=>'Fitur lebih fleksibel untuk kebutuhan profesional.','max_weddings'=>-1,'max_gallery'=>80,'max_storage_mb'=>1024,'allow_music'=>1,'allow_gift'=>1,'allow_custom_slug'=>1],
                ];
            }
            $designCatalog = DesignCatalog::build($catalogTemplates, array_replace($_GET, ['view' => 'all']), null);
            $invitationTypes = invitation_type_catalog();
            $heroTemplate = null;
            foreach ($catalogTemplates as $catalogTemplate) {
                if (($catalogTemplate['event_type'] ?? '') !== 'wedding' || empty($catalogTemplate['preview_image'])) continue;
                $heroTemplate ??= $catalogTemplate;
                if (($catalogTemplate['slug'] ?? '') === 'akaddigitech-2212') {
                    $heroTemplate = $catalogTemplate;
                    break;
                }
            }
            
            $syari = landing_syari_settings();
            $landingUser = null;
            try { $landingUser = current_user(); } catch (Throwable $e) { $landingUser = null; }
            
            $data = get_defined_vars();
            unset($data['this']);
            return $data;
        }, 'public.home');
    }

    public function design(Request $request, PageResponder $pages): Response
    {
        return $pages->page($request, function (): array {
            return [
                'designCatalog' => DesignCatalog::build(get_wedding_templates(true), $_GET),
                'invitationTypes' => invitation_type_catalog(),
            ];
        }, 'public.design');
    }

    public function templatePreview(Request $request, PageResponder $pages): Response
    {
        return $pages->page($request, function (): mixed {
            ensure_template_library_schema();

            $template = find_wedding_template((int)getv('id'));
            if (!$template || ($template['status'] ?? '') !== 'active') {
                http_response_code(404);
                finish_response('Template tidak ditemukan atau sudah tidak aktif.');
            }

            $eventType = normalize_invitation_type((string)($template['event_type'] ?? 'general'));
            $typeConfig = invitation_type_catalog()[$eventType];
            $samplePrimary = trim((string)($typeConfig['sample_primary'] ?? 'Nama Acara')) ?: 'Nama Acara';
            $sampleSecondary = trim((string)($typeConfig['sample_secondary'] ?? ''));
            $sampleInvitation = [
                'title' => (string)($typeConfig['default_title'] ?? $template['name']),
                'invitation_type' => $eventType,
                'invitation_meta' => json_encode([
                    'primary_name' => $samplePrimary,
                    'secondary_name' => $sampleSecondary,
                ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                'bride_name' => $samplePrimary,
                'groom_name' => $sampleSecondary,
                'bride_nickname' => $samplePrimary,
                'groom_nickname' => $sampleSecondary,
            ];

            $invitationProfile = invitation_profile($sampleInvitation);
            $definitions = default_wedding_blocks();
            $blocks = array_values(array_filter($template['blocks'], static fn(array $block): bool => !empty($block['visible'])));
            $previewImage = safe_public_url((string)($template['preview_image'] ?? ''), true) ?: fallback_cover((string)($template['event_type'] ?? 'wedding'));
            if (str_starts_with((string)($template['slug'] ?? ''), 'indoinvite-')) {
                $previewImage = fallback_cover($eventType);
            }
            $previewDate = date('Y-m-d', strtotime('+60 days'));

            $data = get_defined_vars();
            unset($data['this']);
            return $data;
        }, 'public.template-preview');
    }
    public function install(Request $request, PageResponder $pages): Response
    {
        return $pages->page($request, function (): mixed {
            send_private_page_headers();
            
            if (!INSTALLER_ENABLED) {
                http_response_code(404);
                public_header('Halaman Tidak Ditemukan - ' . APP_NAME);
                ?>
                <main class="auth-page"><section class="auth-card install-card">
                  <img src="<?= e(brand_mark_url()) ?>" alt="<?= e(brand_name()) ?>" class="logo-pill-image">
                  <h1>Halaman tidak tersedia</h1>
                  <p>Installer dinonaktifkan pada environment production.</p>
                  <a class="btn btn-primary full" href="<?= e(base_url('auth/login.php')) ?>">Kembali ke Login</a>
                </section></main>
                <?php
                public_footer();
                finish_response();
            }
            
            $installed = false;
            $error = null;
            $alreadyInstalled = false;
            try {
                $tableExists = db()->query("SHOW TABLES LIKE 'users'")->fetchColumn();
                if ($tableExists) {
                    $alreadyInstalled = (bool)db()->query("SELECT id FROM users WHERE role='super_admin' LIMIT 1")->fetchColumn();
                }
            } catch (Throwable $e) {
                // Database/tabel mungkin memang belum dibuat. Installer tetap dapat dilanjutkan.
            }
            
            if ($alreadyInstalled) {
                http_response_code(403);
                public_header('Installer Terkunci - ' . APP_NAME);
                ?>
                <main class="auth-page"><section class="auth-card install-card">
                  <img src="<?= e(brand_mark_url()) ?>" alt="<?= e(brand_name()) ?>" class="logo-pill-image">
                  <h1>Installer terkunci</h1>
                  <div class="alert alert-danger">Aplikasi sudah memiliki akun Super Admin. Demi keamanan, installer tidak dapat dijalankan kembali.</div>
                  <p>Hapus atau rename <code>install.php</code> setelah deployment. Untuk instalasi ulang, gunakan database kosong dan backup data lama terlebih dahulu.</p>
                  <a class="btn btn-primary full" href="<?= e(base_url('auth/login.php')) ?>">Kembali ke Login</a>
                </section></main>
                <?php
                public_footer();
                finish_response();
            }
            
            if ($_SERVER['REQUEST_METHOD'] === 'POST') {
                verify_csrf();
                $name = trim(post('name')) ?: 'Super Admin';
                $email = strtolower(trim(post('email')));
                $password = (string)post('password');
            
                if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                    $error = 'Email Super Admin tidak valid.';
                } elseif ($passwordErrors = password_policy_errors($password)) {
                    $error = implode(' ', $passwordErrors);
                } else {
                    try {
                        $sql = file_get_contents(database_path('schema/adana.sql'));
                        db()->exec($sql);
                        $packageId = db()->query("SELECT id FROM packages WHERE slug = 'premium' LIMIT 1")->fetchColumn() ?: null;
                        $stmt = db()->prepare("INSERT INTO users (name,email,email_verified_at,password,password_changed_at,role,status,package_id) VALUES (?,?,NOW(),?,NOW(),?,?,?)");
                        $stmt->execute([$name, $email, password_hash($password, PASSWORD_DEFAULT), 'super_admin', 'active', $packageId]);
                        if (DEMO_MODE && !DEMO_CONFIG_READY) {
                            throw new RuntimeException('Password akun demo belum aman atau masih sama. Periksa konfigurasi .env.');
                        }
                        if (DEMO_MODE) {
                            $freeId = db()->query("SELECT id FROM packages WHERE slug='free' LIMIT 1")->fetchColumn() ?: null;
                            $demoAdmin = db()->prepare("INSERT INTO users (name,email,email_verified_at,password,password_changed_at,role,status,package_id) VALUES (?,?,NOW(),?,NOW(),'super_admin','active',?) ON DUPLICATE KEY UPDATE email_verified_at=NOW(),password=VALUES(password),password_changed_at=NOW(),role='super_admin',status='active'");
                            $demoAdmin->execute(['Admin Demo', DEMO_ADMIN_EMAIL, password_hash(DEMO_ADMIN_PASSWORD, PASSWORD_DEFAULT), $packageId]);
                            $demoUser = db()->prepare("INSERT INTO users (name,email,email_verified_at,password,password_changed_at,role,status,package_id) VALUES (?,?,NOW(),?,NOW(),'user','active',?) ON DUPLICATE KEY UPDATE email_verified_at=NOW(),password=VALUES(password),password_changed_at=NOW(),role='user',status='active'");
                            $demoUser->execute(['User Demo', DEMO_USER_EMAIL, password_hash(DEMO_USER_PASSWORD, PASSWORD_DEFAULT), $freeId]);
                        }
                        $installed = true;
                    } catch (Throwable $e) {
                        $ref = log_private_error('Installer failed', $e);
                        $error = 'Instalasi gagal. Periksa konfigurasi database. Referensi: ' . $ref;
                    }
                }
            }
            
            $data = get_defined_vars();
            unset($data['this']);
            return $data;
        }, 'public.install');
    }

    public function manifest(Request $request, PageResponder $pages): Response
    {
        return $pages->endpoint($request, function (): mixed {
            header('Content-Type: application/manifest+json; charset=UTF-8');
            header('Cache-Control: public, max-age=3600');
            
            $runtime = [
                'brand_name' => APP_BRAND_NAME,
                'brand_tagline' => APP_BRAND_TAGLINE,
                'brand_theme_color' => APP_THEME_COLOR,
            ];
            try {
                $keys = array_keys($runtime);
                $placeholders = implode(',', array_fill(0, count($keys), '?'));
                $stmt = db()->prepare("SELECT setting_key, setting_value FROM site_settings WHERE setting_key IN ($placeholders)");
                $stmt->execute($keys);
                foreach ($stmt->fetchAll() as $row) {
                    $value = trim((string)($row['setting_value'] ?? ''));
                    if ($value !== '') $runtime[(string)$row['setting_key']] = $value;
                }
            } catch (Throwable $ignored) {
                // Manifest tetap tersedia sebelum database/installer siap.
            }
            
            $brandName = trim((string)$runtime['brand_name']) ?: APP_NAME;
            $shortName = function_exists('mb_substr') ? mb_substr($brandName, 0, 24) : substr($brandName, 0, 24);
            $payload = [
                'name' => $brandName,
                'short_name' => $shortName,
                'description' => (string)$runtime['brand_tagline'],
                'start_url' => BASE_URL . '/index.php',
                'scope' => BASE_URL . '/',
                'display' => 'standalone',
                'background_color' => '#fffaf3',
                'theme_color' => (string)$runtime['brand_theme_color'],
                'lang' => 'id-ID',
                'icons' => [
                    ['src' => BASE_URL . '/assets/images/icon-192.png', 'sizes' => '192x192', 'type' => 'image/png', 'purpose' => 'any maskable'],
                    ['src' => BASE_URL . '/assets/images/icon-512.png', 'sizes' => '512x512', 'type' => 'image/png', 'purpose' => 'any maskable'],
                ],
            ];
            echo json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
            return null;
        });
    }

}
