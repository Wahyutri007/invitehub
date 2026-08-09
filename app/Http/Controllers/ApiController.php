<?php

namespace App\Http\Controllers;

use App\Services\PageResponder;
use FilesystemIterator;
use finfo;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use PDO;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use RuntimeException;
use Throwable;

class ApiController extends Controller
{
    public function builderAutosave(Request $request, PageResponder $pages): Response
    {
        return $pages->endpoint($request, function (): mixed {
            header('Content-Type: application/json; charset=utf-8');
            header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
            
            if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
                $this->jsonResponse(['ok' => false, 'message' => 'Metode tidak diizinkan.'], 405);
            }
            
            $user = current_user();
            if (!$user) {
                $this->jsonResponse(['ok' => false, 'message' => 'Sesi login berakhir. Silakan login kembali.'], 401);
            }
            if (($user['status'] ?? '') !== 'active') {
                $message = ($user['status'] ?? '') === 'pending' ? 'Akun masih menunggu aktivasi Super Admin.' : 'Akun sedang dinonaktifkan.';
                $this->jsonResponse(['ok' => false, 'message' => $message], 403);
            }
            
            $raw = file_get_contents('php://input');
            if ($raw === false || strlen($raw) > 2_000_000) {
                $this->jsonResponse(['ok' => false, 'message' => 'Payload builder terlalu besar.'], 413);
            }
            $payload = json_decode($raw ?: '{}', true);
            if (!is_array($payload)) {
                $this->jsonResponse(['ok' => false, 'message' => 'Payload JSON tidak valid.'], 422);
            }
            
            $token = (string)($_SERVER['HTTP_X_CSRF_TOKEN'] ?? $payload['csrf_token'] ?? '');
            if (!$token || !hash_equals($_SESSION['csrf_token'] ?? '', $token)) {
                $this->jsonResponse(['ok' => false, 'message' => 'Token keamanan tidak valid. Refresh halaman lalu coba lagi.'], 419);
            }
            
            $weddingId = (int)($payload['wedding_id'] ?? 0);
            $wedding = find_wedding_for_current_user($weddingId);
            if (!$wedding) {
                $this->jsonResponse(['ok' => false, 'message' => 'Undangan tidak ditemukan atau bukan milik Anda.'], 404);
            }
            $policyUser = wedding_policy_user($wedding, $user);
            
            $blocks = $payload['blocks'] ?? null;
            $basic = is_array($payload['basic'] ?? null) ? $payload['basic'] : [];
            if (!is_array($blocks)) {
                $this->jsonResponse(['ok' => false, 'message' => 'Data block tidak valid.'], 422);
            }
            
            $invitationType = normalize_invitation_type((string)($basic['invitation_type'] ?? $wedding['invitation_type'] ?? 'wedding'));
            $invitationTypeConfig = invitation_type_catalog()[$invitationType];
            $title = trim((string)($basic['title'] ?? $wedding['title']));
            $brideName = trim((string)($basic['bride_name'] ?? $wedding['bride_name']));
            $groomName = trim((string)($basic['groom_name'] ?? $wedding['groom_name']));
            if ($title === '' || $brideName === '' || (!empty($invitationTypeConfig['uses_secondary']) && $groomName === '')) {
                $this->jsonResponse(['ok' => false, 'message' => 'Judul dan data utama undangan wajib diisi.'], 422);
            }
            $storedGroomName = $groomName !== '' ? $groomName : $brideName;
            
            $status = (string)($basic['status'] ?? $wedding['status']);
            if (!in_array($status, ['draft', 'published', 'archived'], true)) $status = 'draft';
            $requestedThemeId = (int)($basic['theme_id'] ?? $wedding['theme_id']);
            $themeId = enforce_theme_id_for_user($requestedThemeId, $policyUser, (int)$wedding['theme_id']);
            if ($requestedThemeId > 0 && $themeId !== $requestedThemeId) {
                $this->jsonResponse(['ok' => false, 'message' => 'Tema premium tidak tersedia pada paket pemilik undangan.'], 403);
            }
            $caps = package_entitlements($policyUser);
            
            $limit = static function ($value, int $max): string {
                $value = trim((string)$value);
                return function_exists('mb_substr') ? mb_substr($value, 0, $max) : substr($value, 0, $max);
            };
            
            ensure_visual_builder_schema();
            $pdo = db();
            try {
                $pdo->beginTransaction();
                $stmt = $pdo->prepare('UPDATE weddings SET theme_id=?, title=?, invitation_type=?, invitation_meta=?, bride_name=?, bride_nickname=?, bride_parent=?, groom_name=?, groom_nickname=?, groom_parent=?, quote=?, cover_photo=?, music_url=?, status=? WHERE id=?');
                $stmt->execute([
                    $themeId ?: null,
                    $limit($title, 180),
                    $invitationType,
                    json_encode(['primary_name' => $brideName, 'secondary_name' => $groomName], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                    $limit($brideName, 160),
                    $limit($basic['bride_nickname'] ?? $wedding['bride_nickname'], 80),
                    $limit($basic['bride_parent'] ?? $wedding['bride_parent'], 220),
                    $limit($storedGroomName, 160),
                    $limit($basic['groom_nickname'] ?? $wedding['groom_nickname'], 80),
                    $limit($basic['groom_parent'] ?? $wedding['groom_parent'], 220),
                    $limit($basic['quote'] ?? $wedding['quote'], 6000),
                    safe_public_url($limit($basic['cover_photo'] ?? $wedding['cover_photo'], 2000), true),
                    !$caps['music']
                        ? ''
                        : safe_public_url($limit($basic['music_url'] ?? $wedding['music_url'], 2000), true),
                    $status,
                    $weddingId,
                ]);
                $normalized = save_wedding_blocks($weddingId, $blocks);
                if ($pdo->inTransaction()) {
                    $pdo->commit();
                }
            
                activity_log('builder.autosaved', 'Visual builder menyimpan perubahan.', (int)$user['id'], ['block_count' => count($normalized)], 'wedding', $weddingId);
                $this->jsonResponse([
                    'ok' => true,
                    'message' => 'Semua perubahan tersimpan.',
                    'saved_at' => date('H:i:s'),
                    'blocks' => $normalized,
                    'preview_url' => preview_wedding_url($wedding['slug']),
                ]);
            } catch (HttpResponseException $response) {
                throw $response;
            } catch (Throwable $error) {
                if ($pdo->inTransaction()) $pdo->rollBack();
                $errorRef = 'BW-' . date('Ymd-His') . '-' . substr(bin2hex(random_bytes(4)), 0, 8);
                error_log($errorRef . ' Builder autosave failed: ' . $error->getMessage() . ' in ' . $error->getFile() . ':' . $error->getLine());
                $this->jsonResponse([
                    'ok' => false,
                    'message' => 'Gagal menyimpan perubahan ke database. Referensi: ' . $errorRef,
                    'error_ref' => $errorRef,
                ], 500);
            }
        });
    }

    public function templateAutosave(Request $request, PageResponder $pages): Response
    {
        return $pages->endpoint($request, function (): mixed {
            header('Content-Type: application/json; charset=utf-8');
            header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
            $user = current_user();
            if (!$user || !is_super_admin($user)) $this->jsonResponse(['ok' => false, 'message' => 'Akses Super Admin diperlukan.'], 403);
            $raw = file_get_contents('php://input');
            if ($raw === false || strlen($raw) > 2_000_000) $this->jsonResponse(['ok' => false, 'message' => 'Payload template terlalu besar.'], 413);
            $payload = json_decode($raw ?: '{}', true);
            if (!is_array($payload)) $this->jsonResponse(['ok' => false, 'message' => 'Payload JSON tidak valid.'], 422);
            $token = (string)($_SERVER['HTTP_X_CSRF_TOKEN'] ?? $payload['csrf_token'] ?? '');
            if (!$token || !hash_equals($_SESSION['csrf_token'] ?? '', $token)) $this->jsonResponse(['ok' => false, 'message' => 'Token keamanan tidak valid.'], 419);
            demo_guard_protected_mutation();
            $templateId = (int)($payload['template_id'] ?? 0);
            $template = find_wedding_template($templateId);
            if (!$template) $this->jsonResponse(['ok' => false, 'message' => 'Template tidak ditemukan.'], 404);
            $blocks = $payload['blocks'] ?? null;
            $basic = is_array($payload['basic'] ?? null) ? $payload['basic'] : [];
            if (!is_array($blocks)) $this->jsonResponse(['ok' => false, 'message' => 'Data komponen tidak valid.'], 422);
            $name = limit_text(trim((string)($basic['name'] ?? $template['name'])), 140);
            if ($name === '') $this->jsonResponse(['ok' => false, 'message' => 'Nama template wajib diisi.'], 422);
            $slug = make_unique_slug('wedding_templates', trim((string)($basic['slug'] ?? '')) ?: $name, $templateId);
            $category = slugify(limit_text(trim((string)($basic['category'] ?? 'general')), 80)) ?: 'general';
            $eventType = normalize_invitation_type((string)($basic['event_type'] ?? 'general'));
            $status = in_array((string)($basic['status'] ?? 'inactive'), ['active', 'inactive'], true) ? (string)$basic['status'] : 'inactive';
            $primary = preg_match('/^#[0-9a-fA-F]{6}$/', (string)($basic['primary_color'] ?? '')) ? (string)$basic['primary_color'] : '#a97822';
            $secondary = preg_match('/^#[0-9a-fA-F]{6}$/', (string)($basic['secondary_color'] ?? '')) ? (string)$basic['secondary_color'] : '#f4f6f7';
            $themeId = (int)($basic['theme_id'] ?? 0);
            if ($themeId > 0) {
                $stmt = db()->prepare("SELECT id FROM themes WHERE id=? AND status='active' LIMIT 1");
                $stmt->execute([$themeId]);
                if (!$stmt->fetchColumn()) $themeId = 0;
            }
            try {
                $normalized = normalize_visual_blocks($blocks);
                if ($status === 'active') {
                    $duplicate = find_active_template_visual_duplicate($templateId, $normalized);
                    if ($duplicate) {
                        $this->jsonResponse([
                            'ok' => false,
                            'message' => 'Template identik dengan "' . $duplicate['name'] . '". Ubah susunan atau desain sebelum menerbitkan.',
                            'duplicate_template_id' => $duplicate['id'],
                        ], 422);
                    }
                }
                $stmt = db()->prepare('UPDATE wedding_templates SET theme_id=?,name=?,slug=?,category=?,event_type=?,description=?,preview_image=?,primary_color=?,secondary_color=?,blocks_json=?,is_premium=?,status=?,sort_order=?,updated_at=NOW() WHERE id=?');
                $stmt->execute([
                    $themeId ?: null, $name, $slug, $category, $eventType,
                    limit_text(trim((string)($basic['description'] ?? '')), 1200),
                    safe_public_url(limit_text(trim((string)($basic['preview_image'] ?? '')), 600), true),
                    $primary, $secondary,
                    json_encode($normalized, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                    !empty($basic['is_premium']) ? 1 : 0, $status, (int)($basic['sort_order'] ?? 100), $templateId,
                ]);
                activity_log('template.autosaved', 'Template Studio menyimpan perubahan.', (int)$user['id'], ['block_count' => count($normalized), 'status' => $status], 'wedding_template', $templateId);
                $this->jsonResponse([
                    'ok' => true,
                    'saved_at' => date('H:i:s'),
                    'blocks' => $normalized,
                    'template_id' => $templateId,
                    'slug' => $slug,
                    'status' => $status,
                    'preview_url' => base_url('dashboard/admin/template-preview.php?id=' . $templateId),
                ]);
            } catch (HttpResponseException $response) {
                throw $response;
            } catch (Throwable $error) {
                $reference = log_private_error('template-autosave', $error);
                $this->jsonResponse(['ok' => false, 'message' => 'Template gagal disimpan. Referensi: ' . $reference], 500);
            }
        });
    }
    public function builderMediaUpload(Request $request, PageResponder $pages): Response
    {
        return $pages->endpoint($request, function (): mixed {
            header('Content-Type: application/json; charset=utf-8');
            header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');

            if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
                $this->jsonResponse(['ok' => false, 'message' => 'Metode tidak diizinkan.'], 405);
            }

            $user = current_user();
            if (!$user) {
                $this->jsonResponse(['ok' => false, 'message' => 'Sesi login berakhir. Silakan login kembali.'], 401);
            }
            if (($user['status'] ?? '') !== 'active') {
                $this->jsonResponse(['ok' => false, 'message' => 'Akun tidak aktif.'], 403);
            }

            $token = (string)($_SERVER['HTTP_X_CSRF_TOKEN'] ?? $_POST['csrf_token'] ?? '');
            if (!$token || !hash_equals($_SESSION['csrf_token'] ?? '', $token)) {
                $this->jsonResponse(['ok' => false, 'message' => 'Token keamanan tidak valid. Refresh halaman lalu coba lagi.'], 419);
            }
            demo_guard_protected_mutation();

            $weddingId = (int)($_POST['wedding_id'] ?? 0);
            $wedding = find_wedding_for_current_user($weddingId);
            if (!$wedding) {
                $this->jsonResponse(['ok' => false, 'message' => 'Undangan tidak ditemukan atau bukan milik Anda.'], 404);
            }
            if (empty($_FILES['media_file']) || !is_array($_FILES['media_file'])) {
                $this->jsonResponse(['ok' => false, 'message' => 'Pilih gambar yang akan diupload.'], 422);
            }

            try {
                $policyUser = wedding_policy_user($wedding, $user);
                $assetKind = ($_POST['asset_kind'] ?? '') === 'video' ? 'video' : 'image';
                $asset = upload_wedding_media($wedding, $policyUser, $_FILES['media_file'], $assetKind);
                activity_log('builder.media.uploaded', 'Gambar diupload dari visual builder.', (int)$user['id'], [
                    'asset_id' => (int)$asset['id'],
                    'original_name' => (string)$asset['original_name'],
                ], 'wedding', $weddingId);

                $this->jsonResponse([
                    'ok' => true,
                    'message' => 'Gambar masuk ke Media Library.',
                    'asset' => [
                        'id' => (int)$asset['id'],
                        'url' => (string)$asset['url'],
                        'name' => (string)$asset['original_name'],
                        'width' => isset($asset['width']) ? (int)$asset['width'] : null,
                        'height' => isset($asset['height']) ? (int)$asset['height'] : null,
                        'size' => (int)$asset['file_size'],
                        'mime' => (string)$asset['mime_type'],
                        'kind' => str_starts_with((string)$asset['mime_type'], 'video/') ? 'video' : 'image',
                    ],
                ]);
            } catch (HttpResponseException $response) {
                throw $response;
            } catch (RuntimeException $error) {
                $this->jsonResponse(['ok' => false, 'message' => $error->getMessage()], 422);
            } catch (Throwable $error) {
                $reference = log_private_error('builder-media-upload', $error);
                $this->jsonResponse([
                    'ok' => false,
                    'message' => 'Gambar belum dapat disimpan. Referensi: ' . $reference,
                ], 500);
            }
        });
    }
    public function templateMediaUpload(Request $request, PageResponder $pages): Response
    {
        return $pages->endpoint($request, function (): mixed {
            header('Content-Type: application/json; charset=utf-8');
            header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
            $user = current_user();
            if (!$user || !is_super_admin($user)) $this->jsonResponse(['ok' => false, 'message' => 'Akses Super Admin diperlukan.'], 403);
            $token = (string)($_SERVER['HTTP_X_CSRF_TOKEN'] ?? $_POST['csrf_token'] ?? '');
            if (!$token || !hash_equals($_SESSION['csrf_token'] ?? '', $token)) $this->jsonResponse(['ok' => false, 'message' => 'Token keamanan tidak valid.'], 419);
            demo_guard_protected_mutation();
            $templateId = (int)($_POST['template_id'] ?? 0);
            $template = find_wedding_template($templateId);
            if (!$template) $this->jsonResponse(['ok' => false, 'message' => 'Template tidak ditemukan.'], 404);
            if (empty($_FILES['media_file']) || !is_array($_FILES['media_file'])) $this->jsonResponse(['ok' => false, 'message' => 'Pilih gambar yang akan diupload.'], 422);
            try {
                $assetKind = ($_POST['asset_kind'] ?? '') === 'video' ? 'video' : 'image';
                $asset = upload_template_media($template, $user, $_FILES['media_file'], $assetKind);
                activity_log('template.media.uploaded', 'Aset gambar template diupload.', (int)$user['id'], ['asset_id' => (int)$asset['id']], 'wedding_template', $templateId);
                $this->jsonResponse(['ok' => true, 'message' => 'Gambar masuk ke library template.', 'asset' => [
                    'id' => (int)$asset['id'], 'url' => (string)$asset['url'], 'name' => (string)$asset['original_name'],
                    'width' => isset($asset['width']) ? (int)$asset['width'] : null,
                    'height' => isset($asset['height']) ? (int)$asset['height'] : null,
                    'size' => (int)$asset['file_size'],
                    'mime' => (string)$asset['mime_type'],
                    'kind' => str_starts_with((string)$asset['mime_type'], 'video/') ? 'video' : 'image',
                ]]);
            } catch (HttpResponseException $response) {
                throw $response;
            } catch (RuntimeException $error) {
                $this->jsonResponse(['ok' => false, 'message' => $error->getMessage()], 422);
            } catch (Throwable $error) {
                $reference = log_private_error('template-media-upload', $error);
                $this->jsonResponse(['ok' => false, 'message' => 'Gambar gagal disimpan. Referensi: ' . $reference], 500);
            }
        });
    }
    public function comment(Request $request, PageResponder $pages): Response
    {
        return $pages->endpoint($request, function (): mixed {
            if ($_SERVER['REQUEST_METHOD'] !== 'POST') app_redirect('index.php');
            verify_csrf();
            ensure_guest_rsvp_schema();
            
            $weddingId = (int)post('wedding_id');
            $guestId = post('guest_id') ? (int)post('guest_id') : null;
            $guestToken = limit_text(trim((string)post('guest_token')), 180);
            $comment = limit_text(trim((string)post('comment')), 1500);
            $stmt = db()->prepare("SELECT id,slug,status,access_mode FROM weddings WHERE id=? AND status='published' LIMIT 1");
            $stmt->execute([$weddingId]);
            $wedding = $stmt->fetch();
            if (!$wedding || $comment === '') {
                http_response_code(400);
                finish_response('Data ucapan tidak valid.');
            }
            
            $guest = null;
            if ($guestId) {
                $stmt = db()->prepare('SELECT * FROM wedding_guests WHERE id=? AND wedding_id=? AND personal_slug=? AND is_invited=1 LIMIT 1');
                $stmt->execute([$guestId, $weddingId, $guestToken]);
                $guest = $stmt->fetch() ?: null;
                if (!$guest) {
                    http_response_code(403);
                    finish_response('Link tamu tidak aktif.');
                }
            }
            $guestName = $guest ? (string)$guest['guest_name'] : limit_text(trim((string)post('guest_name')), 160);
            if ($guestName === '') {
                http_response_code(422);
                finish_response('Nama tamu wajib diisi.');
            }
            
            $accessMode = normalize_wedding_access_mode((string)($wedding['access_mode'] ?? 'public'));
            if ($accessMode === 'guest_only' && !$guest) {
                http_response_code(403);
                finish_response('Undangan ini hanya menerima respons melalui link personal tamu.');
            }
            if ($accessMode === 'pin' && !wedding_pin_is_unlocked($weddingId)) {
                http_response_code(403);
                finish_response('Buka undangan menggunakan PIN sebelum mengirim respons.');
            }
            $rate = rate_limit_consume('comment-submit', $weddingId . '|' . ($guestId ?: strtolower($guestName)), 4, 120);
            if (!$rate['allowed']) {
                http_response_code(429);
                finish_response('Terlalu banyak pengiriman ucapan. Tunggu sebentar.');
            }
            
            $stmt = db()->prepare('INSERT INTO wedding_comments (wedding_id,guest_id,guest_name,comment,is_visible) VALUES (?,?,?,?,1)');
            $stmt->execute([$weddingId, $guestId, $guestName, $comment]);
            activity_log('public.comment.saved', 'Ucapan tamu disimpan.', null, [], 'wedding', $weddingId);
            $link = public_wedding_url((string)$wedding['slug'], $guest['personal_slug'] ?? null);
            header('Location: ' . $link . (str_contains($link, '?') ? '&' : '?') . 'comment=success#comments');
            finish_response();
        });
    }

    public function giftConfirmation(Request $request, PageResponder $pages): Response
    {
        return $pages->endpoint($request, function (): mixed {
            if ($_SERVER['REQUEST_METHOD'] !== 'POST') app_redirect('index.php');
            verify_csrf();
            ensure_guest_rsvp_schema();
            ensure_gift_confirmation_schema();

            $weddingId = (int)post('wedding_id');
            $guestId = post('guest_id') ? (int)post('guest_id') : null;
            $guestToken = limit_text(trim((string)post('guest_token')), 180);
            $stmt = db()->prepare("SELECT * FROM weddings WHERE id=? AND status='published' LIMIT 1");
            $stmt->execute([$weddingId]);
            $wedding = $stmt->fetch();
            if (!$wedding || empty(wedding_runtime_entitlements($wedding)['caps']['gift'])) {
                http_response_code(400);
                finish_response('Fitur hadiah tidak tersedia pada undangan ini.');
            }

            $guest = null;
            if ($guestId) {
                $stmt = db()->prepare('SELECT * FROM wedding_guests WHERE id=? AND wedding_id=? AND personal_slug=? AND is_invited=1 LIMIT 1');
                $stmt->execute([$guestId, $weddingId, $guestToken]);
                $guest = $stmt->fetch() ?: null;
                if (!$guest) {
                    http_response_code(403);
                    finish_response('Link tamu tidak aktif.');
                }
            }
            $guestName = $guest ? (string)$guest['guest_name'] : limit_text(trim((string)post('guest_name')), 160);
            if ($guestName === '') {
                http_response_code(422);
                finish_response('Nama pengirim wajib diisi.');
            }

            $accessMode = normalize_wedding_access_mode((string)($wedding['access_mode'] ?? 'public'));
            if ($accessMode === 'guest_only' && !$guest) {
                http_response_code(403);
                finish_response('Undangan ini hanya menerima konfirmasi melalui link personal tamu.');
            }
            if ($accessMode === 'pin' && !wedding_pin_is_unlocked($weddingId)) {
                http_response_code(403);
                finish_response('Buka undangan menggunakan PIN sebelum mengirim konfirmasi.');
            }

            $rate = rate_limit_consume('gift-confirmation', $weddingId . '|' . ($guestId ?: strtolower($guestName)), 4, 300);
            if (!$rate['allowed']) {
                http_response_code(429);
                finish_response('Terlalu banyak konfirmasi. Tunggu beberapa menit.');
            }

            $targetId = (int)post('wedding_gift_id');
            $target = null;
            if ($targetId > 0) {
                $stmt = db()->prepare('SELECT id,gift_type FROM wedding_gifts WHERE id=? AND wedding_id=? LIMIT 1');
                $stmt->execute([$targetId, $weddingId]);
                $target = $stmt->fetch() ?: null;
                if (!$target) {
                    http_response_code(422);
                    finish_response('Tujuan hadiah tidak valid.');
                }
            }
            $confirmationType = in_array(post('confirmation_type'), ['transfer', 'ewallet', 'qris', 'physical'], true)
                ? (string)post('confirmation_type') : 'transfer';
            $amountDigits = preg_replace('/[^0-9]/', '', (string)post('amount')) ?: '';
            $amount = $amountDigits !== '' ? min(99999999999999, (int)$amountDigits) : null;
            $giftDescription = limit_text(trim((string)post('gift_description')), 1800);
            if ($confirmationType === 'physical' && $giftDescription === '') {
                http_response_code(422);
                finish_response('Deskripsi hadiah atau nomor resi wajib diisi.');
            }
            $proofUrlInput = trim((string)post('proof_url'));
            $proofUrl = safe_public_url($proofUrlInput, true);
            if ($proofUrlInput !== '' && $proofUrl === '') {
                http_response_code(422);
                finish_response('Link bukti harus menggunakan http:// atau https://.');
            }

            $stmt = db()->prepare('INSERT INTO gift_confirmations (wedding_id,guest_id,wedding_gift_id,guest_name,confirmation_type,amount,sender_name,sender_account,delivery_service,gift_description,proof_url,notes,status,ip_address,user_agent) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)');
            $stmt->execute([
                $weddingId, $guestId, $target['id'] ?? null, $guestName, $confirmationType, $amount,
                limit_text(trim((string)post('sender_name')), 160), limit_text(trim((string)post('sender_account')), 100),
                limit_text(trim((string)post('delivery_service')), 100), $giftDescription, $proofUrl ?: null,
                limit_text(trim((string)post('notes')), 1800), 'pending',
                limit_text((string)($_SERVER['REMOTE_ADDR'] ?? ''), 60), limit_text((string)($_SERVER['HTTP_USER_AGENT'] ?? ''), 255),
            ]);
            activity_log('public.gift.confirmed', 'Konfirmasi hadiah tamu disimpan.', null, ['type' => $confirmationType], 'wedding', $weddingId);
            $link = public_wedding_url((string)$wedding['slug'], $guest['personal_slug'] ?? null);
            header('Location: ' . $link . (str_contains($link, '?') ? '&' : '?') . 'gift=success#gifts-confirmation');
            finish_response();
        });
    }
    public function guestMarkSent(Request $request, PageResponder $pages): Response
    {
        return $pages->endpoint($request, function (): mixed {
            require_login();
            ensure_guest_rsvp_schema();
            header('Content-Type: application/json; charset=UTF-8');
            if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
                http_response_code(405);
                echo json_encode(['ok'=>false,'message'=>'Method tidak diizinkan.']);
                finish_response();
            }
            try {
                verify_csrf();
                $guestId = (int)post('guest_id');
                $weddingId = (int)post('wedding_id');
                $wedding = find_wedding_for_current_user($weddingId);
                if (!$wedding || $guestId < 1) throw new RuntimeException('Data tamu tidak valid.');
                if ($wedding['status'] !== 'published') throw new RuntimeException('Undangan harus Published sebelum dikirim.');
                $stmt = db()->prepare('UPDATE wedding_guests SET sent_at=NOW() WHERE id=? AND wedding_id=?');
                $stmt->execute([$guestId, $weddingId]);
                if ($stmt->rowCount() < 1) {
                    $check = db()->prepare('SELECT id FROM wedding_guests WHERE id=? AND wedding_id=?');
                    $check->execute([$guestId, $weddingId]);
                    if (!$check->fetch()) throw new RuntimeException('Tamu tidak ditemukan.');
                }
                echo json_encode(['ok'=>true,'sent_at'=>date('Y-m-d H:i:s')]);
            } catch (Throwable $e) {
                http_response_code(422);
                echo json_encode(['ok'=>false,'message'=>$e->getMessage()]);
            }
            return null;
        });
    }

    public function midtransHealth(Request $request, PageResponder $pages): Response
    {
        return $pages->endpoint($request, function (): mixed {
            require_super_admin();
            header('Content-Type: application/json; charset=UTF-8');
            
            try {
                $settings = payment_gateway_settings();
                $result = midtrans_test_connection($settings);
                echo json_encode(['ok' => true, 'data' => $result], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            } catch (Throwable $e) {
                http_response_code(500);
                echo json_encode(['ok' => false, 'message' => $e->getMessage()], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            }
            return null;
        });
    }

    public function midtransNotification(Request $request, PageResponder $pages): Response
    {
        return $pages->endpoint($request, function (): mixed {
            header('Content-Type: application/json; charset=UTF-8');
            
            if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
                http_response_code(405);
                echo json_encode(['ok' => false, 'message' => 'Method not allowed']);
                finish_response();
            }
            
            try {
                ensure_billing_schema();
                $raw = file_get_contents('php://input');
                $payload = json_decode((string)$raw, true);
                if (!is_array($payload)) throw new RuntimeException('Payload JSON tidak valid.');
            
                $settings = payment_gateway_settings();
                if (empty($settings['midtrans_server_key'])) {
                    throw new RuntimeException('Server Key Midtrans belum dikonfigurasi.');
                }
            
                $signatureValid = midtrans_signature_valid($payload, (string)$settings['midtrans_server_key']);
                $eventId = midtrans_log_event($payload, $signatureValid);
                if (!$signatureValid) {
                    db()->prepare('UPDATE payment_gateway_events SET process_message=?, processed_at=NOW() WHERE id=?')
                        ->execute(['Signature tidak valid.', $eventId]);
                    http_response_code(403);
                    echo json_encode(['ok' => false, 'message' => 'Invalid signature']);
                    finish_response();
                }
            
                $orderId = trim((string)($payload['order_id'] ?? ''));
                if ($orderId === '') throw new RuntimeException('order_id tidak tersedia.');
            
                // Verify current status directly to the gateway before activating a package.
                $verifiedPayload = midtrans_fetch_status($orderId, $settings);
                if (($verifiedPayload['order_id'] ?? '') !== $orderId) {
                    throw new RuntimeException('Status gateway tidak cocok dengan order notification.');
                }
            
                $result = midtrans_apply_status($verifiedPayload, true, $eventId);
                echo json_encode(['ok' => true, 'status' => $result['status']]);
            } catch (\Illuminate\Http\Exceptions\HttpResponseException $deliberate) {
                // finish_response() signals an intentional status (e.g. 403); it is
                // flow control, not a failure, so it must not become a 500.
                throw $deliberate;
            } catch (Throwable $e) {
                $reference = log_private_error('midtrans-notification', $e);
                http_response_code(500);
                echo json_encode(['ok' => false, 'message' => 'Notification belum dapat diproses.', 'reference' => $reference]);
            }
            return null;
        });
    }

    /**
     * Iris payout webhook. The payload is treated as an untrusted trigger only:
     * the authoritative status is always re-fetched from Iris before any local
     * balance moves, so a forged notification cannot settle or release funds.
     */
    public function irisNotification(Request $request, PageResponder $pages): Response
    {
        return $pages->endpoint($request, function (): mixed {
            header('Content-Type: application/json; charset=UTF-8');

            if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
                http_response_code(405);
                echo json_encode(['ok' => false, 'message' => 'Method not allowed']);
                finish_response();
            }

            try {
                payout_require_schema();
                $raw = file_get_contents('php://input');
                $payload = json_decode((string)$raw, true);
                if (!is_array($payload)) throw new RuntimeException('Payload JSON tidak valid.');

                $settings = payout_settings();
                if (empty($settings['iris_creator_key'])) {
                    throw new RuntimeException('Creator API Key Iris belum dikonfigurasi.');
                }

                $secret = trim((string)($settings['iris_notification_secret'] ?? ''));
                if ($secret !== '') {
                    $provided = (string)($_SERVER['HTTP_X_PAYOUT_TOKEN'] ?? getv('token', ''));
                    if (!hash_equals($secret, $provided)) {
                        http_response_code(403);
                        echo json_encode(['ok' => false, 'message' => 'Invalid notification token']);
                        finish_response();
                    }
                }

                $referenceNo = trim((string)($payload['reference_no'] ?? ''));
                if ($referenceNo === '') throw new RuntimeException('reference_no tidak tersedia.');

                $payoutRequest = payout_request_find_by_reference($referenceNo);
                if (!$payoutRequest) {
                    payout_log_event($payload, 'webhook', null, $referenceNo, (string)($payload['status'] ?? ''));
                    http_response_code(404);
                    echo json_encode(['ok' => false, 'message' => 'Payout reference tidak dikenal']);
                    finish_response();
                }

                payout_log_event($payload, 'webhook', (int)$payoutRequest['id'], $referenceNo, (string)($payload['status'] ?? ''));
                $result = payout_request_sync((int)$payoutRequest['id'], 'notification');
                echo json_encode(['ok' => true, 'status' => $result['status']]);
            } catch (\Illuminate\Http\Exceptions\HttpResponseException $deliberate) {
                // 405/403/404 raised via finish_response() are intended answers.
                throw $deliberate;
            } catch (Throwable $e) {
                $reference = log_private_error('iris-notification', $e);
                http_response_code(500);
                echo json_encode(['ok' => false, 'message' => 'Notification belum dapat diproses.', 'reference' => $reference]);
            }
            return null;
        });
    }

    public function rsvp(Request $request, PageResponder $pages): Response
    {
        return $pages->endpoint($request, function (): mixed {
            if ($_SERVER['REQUEST_METHOD'] !== 'POST') app_redirect('index.php');
            verify_csrf();
            ensure_guest_rsvp_schema();
            
            $weddingId = (int)post('wedding_id');
            $guestId = post('guest_id') ? (int)post('guest_id') : null;
            $guestToken = limit_text(trim((string)post('guest_token')), 180);
            $attendance = in_array(post('attendance'), ['hadir','tidak_hadir','ragu'], true) ? (string)post('attendance') : 'hadir';
            $message = limit_text(trim((string)post('message')), 1200);
            
            $stmt = db()->prepare("SELECT id,slug,status,access_mode FROM weddings WHERE id=? AND status='published' LIMIT 1");
            $stmt->execute([$weddingId]);
            $wedding = $stmt->fetch();
            if (!$wedding) {
                http_response_code(400);
                finish_response('Undangan tidak valid atau belum dipublikasikan.');
            }
            
            $guest = null;
            if ($guestId) {
                $stmt = db()->prepare('SELECT * FROM wedding_guests WHERE id=? AND wedding_id=? AND personal_slug=? LIMIT 1');
                $stmt->execute([$guestId, $weddingId, $guestToken]);
                $guest = $stmt->fetch() ?: null;
                if (!$guest || !(int)$guest['is_invited']) {
                    http_response_code(403);
                    finish_response('Link tamu sudah tidak aktif.');
                }
            }
            
            $guestName = $guest ? (string)$guest['guest_name'] : limit_text(trim((string)post('guest_name')), 160);
            if ($guestName === '') {
                http_response_code(422);
                finish_response('Nama tamu wajib diisi.');
            }
            $maxPax = $guest ? max(1, min(20, (int)$guest['max_pax'])) : 10;
            $pax = max(1, min($maxPax, (int)post('pax', 1)));
            if ($attendance !== 'hadir') $pax = 0;
            $ip = limit_text((string)($_SERVER['REMOTE_ADDR'] ?? ''), 60);
            $userAgent = limit_text((string)($_SERVER['HTTP_USER_AGENT'] ?? ''), 255);
            
            $accessMode = normalize_wedding_access_mode((string)($wedding['access_mode'] ?? 'public'));
            if ($accessMode === 'guest_only' && !$guest) {
                http_response_code(403);
                finish_response('Undangan ini hanya menerima respons melalui link personal tamu.');
            }
            if ($accessMode === 'pin' && !wedding_pin_is_unlocked($weddingId)) {
                http_response_code(403);
                finish_response('Buka undangan menggunakan PIN sebelum mengirim respons.');
            }
            $rate = rate_limit_consume('rsvp-submit', $weddingId . '|' . ($guestId ?: strtolower($guestName)), 5, 60);
            if (!$rate['allowed']) {
                http_response_code(429);
                finish_response('Terlalu banyak pengiriman RSVP. Tunggu sebentar.');
            }
            
            if ($guestId) {
                $existing = latest_guest_rsvp($weddingId, $guestId);
                if ($existing) {
                    $stmt = db()->prepare('UPDATE wedding_rsvps SET guest_name=?,attendance=?,pax=?,message=?,ip_address=?,user_agent=?,updated_at=CURRENT_TIMESTAMP WHERE id=? AND wedding_id=?');
                    $stmt->execute([$guestName, $attendance, $pax, $message, $ip, $userAgent, $existing['id'], $weddingId]);
                } else {
                    $stmt = db()->prepare('INSERT INTO wedding_rsvps (wedding_id,guest_id,guest_name,attendance,pax,message,ip_address,user_agent) VALUES (?,?,?,?,?,?,?,?)');
                    $stmt->execute([$weddingId, $guestId, $guestName, $attendance, $pax, $message, $ip, $userAgent]);
                }
            } else {
                $stmt = db()->prepare('INSERT INTO wedding_rsvps (wedding_id,guest_id,guest_name,attendance,pax,message,ip_address,user_agent) VALUES (?,NULL,?,?,?,?,?,?)');
                $stmt->execute([$weddingId, $guestName, $attendance, $pax, $message, $ip, $userAgent]);
            }
            
            activity_log('public.rsvp.saved', 'RSVP tamu disimpan.', null, ['attendance' => $attendance, 'pax' => $pax], 'wedding', $weddingId);
            $link = public_wedding_url((string)$wedding['slug'], $guest['personal_slug'] ?? null);
            header('Location: ' . $link . (str_contains($link, '?') ? '&' : '?') . 'rsvp=success#rsvp-done');
            finish_response();
        });
    }

    public function shareTrack(Request $request, PageResponder $pages): Response
    {
        return $pages->endpoint($request, function (): mixed {
            ensure_share_center_schema();
            
            header('Content-Type: application/json; charset=UTF-8');
            header('Cache-Control: no-store');
            
            if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
                http_response_code(405);
                echo json_encode(['ok' => false, 'message' => 'Method not allowed']);
                finish_response();
            }
            
            $input = $_POST;
            $contentType = strtolower((string)($_SERVER['CONTENT_TYPE'] ?? ''));
            if (str_contains($contentType, 'application/json')) {
                $decoded = json_decode((string)file_get_contents('php://input'), true);
                if (is_array($decoded)) $input = $decoded;
            }
            
            $weddingId = (int)($input['wedding_id'] ?? 0);
            $channel = strtolower(trim((string)($input['channel'] ?? 'copy')));
            $guestId = (int)($input['guest_id'] ?? 0);
            
            if ($weddingId < 1) {
                http_response_code(422);
                echo json_encode(['ok' => false, 'message' => 'Wedding ID tidak valid']);
                finish_response();
            }
            
            $stmt = db()->prepare("SELECT id, status FROM weddings WHERE id=? LIMIT 1");
            $stmt->execute([$weddingId]);
            $wedding = $stmt->fetch();
            if (!$wedding || ($wedding['status'] ?? '') !== 'published') {
                http_response_code(404);
                echo json_encode(['ok' => false, 'message' => 'Undangan publik tidak ditemukan']);
                finish_response();
            }
            
            if ($guestId > 0) {
                $guestStmt = db()->prepare('SELECT id FROM wedding_guests WHERE id=? AND wedding_id=? AND is_invited=1 LIMIT 1');
                $guestStmt->execute([$guestId, $weddingId]);
                if (!$guestStmt->fetch()) $guestId = 0;
            }
            
            try {
                record_wedding_share($weddingId, $channel, $guestId ?: null);
                echo json_encode(['ok' => true]);
            } catch (Throwable $e) {
                $ref = log_private_error('share-track', $e);
                http_response_code(500);
                echo json_encode(['ok' => false, 'reference' => $ref]);
            }
            return null;
        });
    }

    private function jsonResponse(array $payload, int $status = 200): never
    {
        http_response_code($status);
        echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        finish_response();
    }
}
