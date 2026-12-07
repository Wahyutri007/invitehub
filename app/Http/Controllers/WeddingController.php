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

class WeddingController extends Controller
{
    public function index(Request $request, PageResponder $pages): Response
    {
        return $pages->page($request, function (): mixed {
            require_login();
            ensure_guest_rsvp_schema();
            $user = current_user();
            $isAdmin = is_super_admin($user);
            $scope = requested_wedding_scope($user);
            if ($scope === 'forbidden') {
                http_response_code(403);
                flash('danger', 'Cakupan seluruh platform hanya dapat dibuka oleh Super Admin.');
                app_redirect('dashboard/weddings/index.php?scope=mine');
            }
            $isAllScope = $isAdmin && $scope === 'all';
            
            $baseSelect = 'SELECT w.*, u.name AS owner_name, t.name AS theme_name,
                (SELECT COUNT(*) FROM wedding_guests g WHERE g.wedding_id=w.id) AS guest_count,
                (SELECT COUNT(*) FROM wedding_guests g WHERE g.wedding_id=w.id AND g.first_viewed_at IS NOT NULL) AS viewed_guests,
                (SELECT COUNT(*) FROM wedding_rsvps r WHERE r.wedding_id=w.id AND (r.guest_id IS NULL OR r.id=(SELECT r2.id FROM wedding_rsvps r2 WHERE r2.wedding_id=r.wedding_id AND r2.guest_id=r.guest_id ORDER BY r2.updated_at DESC,r2.id DESC LIMIT 1))) AS rsvp_count
                FROM weddings w JOIN users u ON u.id=w.user_id LEFT JOIN themes t ON t.id=w.theme_id';
            if ($isAllScope) {
                $rows = db()->query($baseSelect . ' ORDER BY w.created_at DESC')->fetchAll();
            } else {
                $stmt = db()->prepare($baseSelect . ' WHERE w.user_id=? ORDER BY w.created_at DESC');
                $stmt->execute([$user['id']]);
                $rows = $stmt->fetchAll();
            }
            
            $title = $isAllScope ? 'Semua Undangan Platform' : 'Undangan Saya';
            
            $data = get_defined_vars();
            unset($data['this']);
            return $data;
        }, 'dashboard.weddings.index');
    }

    public function create(Request $request, PageResponder $pages): Response
    {
        return $pages->page($request, function (): mixed {
            require_login();
            $user = current_user();
            
            if (!can_create_wedding($user)) {
                flash('danger', 'Limit undangan paket Anda sudah tercapai. Silakan upgrade paket melalui admin.');
                app_redirect('dashboard/weddings/index.php');
            }
            
            $themes = db()->query("SELECT * FROM themes WHERE status='active' ORDER BY is_premium ASC, name ASC")->fetchAll();
            $canPremiumThemes = package_entitlements($user)['premium_assets'];
            ensure_template_library_schema();
            $selectedTemplateId = (int)($_POST['template_id'] ?? $_GET['template'] ?? 0);
            $selectedTemplate = $selectedTemplateId ? find_wedding_template($selectedTemplateId) : null;
            $invitationTypes = invitation_type_catalog();
            $requestedInvitationType = (string)($_POST['invitation_type'] ?? $_GET['type'] ?? '');
            if ($requestedInvitationType === '' && $selectedTemplate) $requestedInvitationType = (string)($selectedTemplate['event_type'] ?? 'general');
            $invitationType = normalize_invitation_type($requestedInvitationType ?: 'wedding');
            $invitationTypeConfig = $invitationTypes[$invitationType];
            $sectionDefaults = invitation_sections_for_type($invitationType, true);
            if (!$canPremiumThemes) {
                foreach ($sectionDefaults as $sectionKey => $sectionDefinition) {
                    if (!empty($sectionDefinition['is_premium'])) unset($sectionDefaults[$sectionKey]);
                }
            }
            if ($selectedTemplate && ($selectedTemplate['status'] !== 'active' || !template_user_can_access($selectedTemplate, $user))) {
                $selectedTemplate = null;
                $selectedTemplateId = 0;
                flash('danger', 'Template tidak tersedia untuk paket akun Anda.');
            }

            $templateSampleInvitation = $selectedTemplate ? template_sample_invitation($selectedTemplate) : null;
            $templateSampleMeta = $templateSampleInvitation ? decode_builder_json($templateSampleInvitation['invitation_meta'] ?? '') : [];
            $templateDefaultTitle = (string)($templateSampleInvitation['title'] ?? ($invitationTypeConfig['default_title'] ?? 'Undangan Acara'));
            $templateDefaultPrimary = (string)($templateSampleMeta['primary_name'] ?? $templateSampleInvitation['bride_name'] ?? '');
            $templateDefaultSecondary = (string)($templateSampleMeta['secondary_name'] ?? $templateSampleInvitation['groom_name'] ?? '');
            $templateDefaultPrimaryNick = (string)($templateSampleInvitation['bride_nickname'] ?? $templateDefaultPrimary);
            $templateDefaultSecondaryNick = (string)($templateSampleInvitation['groom_nickname'] ?? $templateDefaultSecondary);
            $templateDefaultQuote = (string)($templateSampleInvitation['quote'] ?? '');
            
            $starterKeys = ['cover', 'intro', 'events', 'rsvp', 'footer'];
            $templateTitles = [];
            $templateSectionContent = [];
            if ($selectedTemplate) {
                $starterKeys = [];
                foreach ($selectedTemplate['blocks'] as $block) {
                    $key = (string)$block['type'];
                    if (!isset($sectionDefaults[$key]) || in_array($key, $starterKeys, true)) continue;
                    $starterKeys[] = $key;
                    $templateSectionContent[$key] = [
                        'title' => trim((string)($block['content']['title'] ?? $sectionDefaults[$key]['title'])),
                        'subtitle' => trim((string)($block['content']['subtitle'] ?? '')),
                        'body' => trim((string)($block['content']['body'] ?? '')),
                        'button_label' => trim((string)($block['content']['button_label'] ?? '')),
                        'button_url' => trim((string)($block['content']['button_url'] ?? '')),
                    ];
                    $templateTitles[$key] = $templateSectionContent[$key]['title'];
                }
            }
            
            $starterPayload = [];
            $sort = 10;
            foreach ($starterKeys as $key) {
                if (!isset($sectionDefaults[$key])) continue;
                $payload = [
                    'key' => $key,
                    'title' => $templateTitles[$key] ?? $sectionDefaults[$key]['title'],
                    'visible' => true,
                    'sort_order' => $sort,
                ];
                if (isset($templateSectionContent[$key])) {
                    $payload += [
                        'subtitle' => $templateSectionContent[$key]['subtitle'],
                        'body' => $templateSectionContent[$key]['body'],
                        'button_label' => $templateSectionContent[$key]['button_label'],
                        'button_url' => $templateSectionContent[$key]['button_url'],
                    ];
                }
                $starterPayload[] = $payload;
                $sort += 10;
            }
            foreach ($sectionDefaults as $key => $section) {
                if (in_array($key, $starterKeys, true)) continue;
                $starterPayload[] = [
                    'key' => $key,
                    'title' => $section['title'],
                    'visible' => false,
                    'sort_order' => $sort,
                ];
                $sort += 10;
            }
            
            $builderPayload = $starterPayload;
            
            if ($_SERVER['REQUEST_METHOD'] === 'POST') {
                verify_csrf();
            
                $invitationType = normalize_invitation_type((string)post('invitation_type', $invitationType));
                $invitationTypeConfig = $invitationTypes[$invitationType];
                $title = trim(post('title'));
                $bride = trim(post('bride_name'));
                $groom = trim(post('groom_name'));
                $storedGroom = $groom !== '' ? $groom : $bride;
                $themeId = (int)post('theme_id');
                $resolvedThemeId = enforce_theme_id_for_user($themeId, $user);
                $themeDenied = $themeId > 0 && $resolvedThemeId !== $themeId;
                $status = in_array(post('status', 'draft'), ['draft', 'published'], true) ? post('status', 'draft') : 'draft';
            
                $customSlugAllowed = is_super_admin($user) || !empty($user['allow_custom_slug']);
                $requestedSlug = $customSlugAllowed ? trim(post('slug')) : '';
                $slugInput = $requestedSlug ?: ($bride . '-' . $groom);
            
                $decoded = json_decode((string)post('section_data', ''), true);
                if (is_array($decoded) && $decoded) {
                    $builderPayload = $decoded;
                }
            
                $normalizedSections = [];
                $seen = [];
                $visibleCount = 0;
                foreach ($builderPayload as $item) {
                    $key = (string)($item['key'] ?? $item['section_key'] ?? '');
                    if (!isset($sectionDefaults[$key]) || isset($seen[$key])) continue;
                    $seen[$key] = true;
                    $visible = !empty($item['visible']);
                    if (!empty($sectionDefaults[$key]['locked'])) $visible = true;
                    if ($visible) $visibleCount++;
                    $normalizedSections[] = [
                        'key' => $key,
                        'title' => trim((string)($item['title'] ?? $sectionDefaults[$key]['title'])) ?: $sectionDefaults[$key]['title'],
                        'visible' => $visible,
                    ];
                }
                foreach ($sectionDefaults as $key => $section) {
                    if (isset($seen[$key])) continue;
                    $normalizedSections[] = [
                        'key' => $key,
                        'title' => $section['title'],
                        'visible' => !empty($section['locked']),
                    ];
                    if (!empty($section['locked'])) $visibleCount++;
                }
            
                if ($themeDenied) {
                    flash('danger', 'Tema premium tidak tersedia pada paket akun Anda. Pilih tema gratis atau upgrade paket.');
                } elseif (!$title || !$bride || (!empty($invitationTypeConfig['uses_secondary']) && !$groom)) {
                    flash('danger', 'Judul dan data utama undangan wajib diisi.');
                } elseif ($visibleCount < 2) {
                    flash('danger', 'Tambahkan minimal satu section selain Cover Pembuka ke canvas undangan.');
                } else {
                    $slug = make_unique_slug('weddings', $slugInput);
                    $pdo = db();
                    try {
                        // Pastikan tabel builder tersedia sebelum transaksi. DDL MySQL dapat melakukan implicit commit.
                        ensure_builder_schema();
                        $pdo->beginTransaction();
                        $stmt = $pdo->prepare('INSERT INTO weddings (user_id, theme_id, title, invitation_type, invitation_meta, slug, bride_name, groom_name, bride_nickname, groom_nickname, quote, cover_photo, music_url, status) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?)');
                        $stmt->execute([
                            $user['id'], $resolvedThemeId ?: null, $title, $invitationType,
                            json_encode(['primary_name' => $bride, 'secondary_name' => $groom], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                            $slug, $bride, $storedGroom, trim(post('bride_nickname')), trim(post('groom_nickname')), trim(post('quote')),
                            safe_public_url(trim(post('cover_photo')), true), package_entitlements($user)['music'] ? safe_public_url(trim(post('music_url')), true) : '', $status
                        ]);
                        $id = (int)$pdo->lastInsertId();
            
                        $sectionInsert = $pdo->prepare('INSERT INTO wedding_sections (wedding_id, section_key, section_label, custom_title, is_visible, is_locked, sort_order) VALUES (?,?,?,?,?,?,?)');
                        $sectionSort = 10;
                        foreach ($normalizedSections as $sectionItem) {
                            $key = $sectionItem['key'];
                            $definition = $sectionDefaults[$key];
                            $sectionInsert->execute([
                                $id,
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
                        // Siapkan block visual dari susunan section awal.
                        ensure_visual_wedding_blocks($id);
                        apply_invitation_type_defaults($id, $invitationType);
                        if ($selectedTemplate) {
                            apply_wedding_template($id, $selectedTemplate, 'full');
                        }
            
                        activity_log('wedding.created', 'Undangan dibuat melalui visual builder.', (int)$user['id'], ['status' => $status], 'wedding', $id);
                        flash('success', $selectedTemplate
                            ? 'Undangan berhasil dibuat memakai template “' . $selectedTemplate['name'] . '”. Sekarang sesuaikan isi dan media.'
                            : 'Undangan berhasil dibuat dari visual builder. Sekarang lengkapi detail isi setiap section.');
                        app_redirect('dashboard/weddings/edit.php?id=' . $id . '#builder');
                    } catch (HttpResponseException $redirect) {
                        throw $redirect;
                    } catch (Throwable $error) {
                        if ($pdo->inTransaction()) $pdo->rollBack();
                        error_log('Create wedding failed: ' . $error->getMessage());
                        flash('danger', 'Undangan gagal disimpan. Silakan periksa koneksi database lalu coba lagi.');
                    }
                }
            }
            
            $payloadByKey = [];
            foreach ($builderPayload as $item) {
                $key = (string)($item['key'] ?? $item['section_key'] ?? '');
                if (isset($sectionDefaults[$key])) $payloadByKey[$key] = $item;
            }
            $visibleKeys = [];
            foreach ($builderPayload as $item) {
                $key = (string)($item['key'] ?? $item['section_key'] ?? '');
                if (isset($sectionDefaults[$key]) && !empty($item['visible'])) $visibleKeys[] = $key;
            }
            if (!in_array('cover', $visibleKeys, true)) array_unshift($visibleKeys, 'cover');
            
            $createOld = static function (string $key, string $default = ''): string {
                return e((string)($_POST[$key] ?? $default));
            };
            
            $data = get_defined_vars();
            unset($data['this']);
            return $data;
        }, 'dashboard.weddings.create');
    }

    public function edit(Request $request, PageResponder $pages): Response
    {
        return $pages->page($request, function (): mixed {
            require_login();
            ensure_media_schema();
            ensure_gift_confirmation_schema();
            ensure_guest_rsvp_schema();
            $user = current_user();
            $id = (int)getv('id');
            $wedding = find_wedding_for_current_user($id);
            if (!$wedding) {
                flash('danger', 'Undangan tidak ditemukan atau bukan milik Anda.');
                app_redirect('dashboard/weddings/index.php?scope=mine');
            }
            $policyUser = wedding_policy_user($wedding, $user);
            
            if ($_SERVER['REQUEST_METHOD'] === 'POST') {
                verify_csrf();
                $action = post('action');
            
                if ($action === 'update_basic') {
                    $invitationType = normalize_invitation_type((string)post('invitation_type', (string)($wedding['invitation_type'] ?? 'wedding')));
                    $invitationTypeConfig = invitation_type_catalog()[$invitationType];
                    $title = trim(post('title'));
                    $bride = trim(post('bride_name'));
                    $groom = trim(post('groom_name'));
                    $storedGroom = $groom !== '' ? $groom : $bride;
                    $canChangeSlug = package_entitlements($policyUser)['custom_slug'];
                    $slug = $canChangeSlug
                        ? make_unique_slug('weddings', trim(post('slug')) ?: $wedding['slug'], $id)
                        : $wedding['slug'];
                    if (!$title || !$bride || (!empty($invitationTypeConfig['uses_secondary']) && !$groom)) {
                        flash('danger', 'Judul dan data utama undangan wajib diisi.');
                    } else {
                        $caps = package_entitlements($policyUser);
                        $requestedThemeId = (int)post('theme_id');
                        $themeId = enforce_theme_id_for_user($requestedThemeId, $policyUser, (int)$wedding['theme_id']);
                        if ($requestedThemeId > 0 && $themeId !== $requestedThemeId) {
                            flash('danger', 'Tema premium tidak tersedia pada paket pemilik undangan. Tema sebelumnya dipertahankan.');
                        }
                        $musicUrl = !$caps['music']
                            ? ''
                            : safe_public_url(trim(post('music_url')), true);
                        $coverPhoto = safe_public_url(trim(post('cover_photo')), true);
                        $stmt = db()->prepare('UPDATE weddings SET theme_id=?, title=?, invitation_type=?, invitation_meta=?, slug=?, bride_name=?, bride_nickname=?, bride_parent=?, groom_name=?, groom_nickname=?, groom_parent=?, quote=?, cover_photo=?, music_url=?, status=? WHERE id=?');
                        $stmt->execute([
                            $themeId ?: null, $title, $invitationType, json_encode(['primary_name' => $bride, 'secondary_name' => $groom], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                            $slug, $bride, trim(post('bride_nickname')), trim(post('bride_parent')),
                            $storedGroom, trim(post('groom_nickname')), trim(post('groom_parent')), trim(post('quote')), $coverPhoto,
                            $musicUrl, in_array(post('status', 'draft'), ['draft', 'published', 'archived'], true) ? post('status', 'draft') : 'draft', $id
                        ]);
                        activity_log('wedding.basic.updated', 'Data dasar undangan diperbarui.', (int)$user['id'], [], 'wedding', $id);
                        flash('success', 'Data dasar undangan berhasil diperbarui.');
                    }
                    app_redirect('dashboard/weddings/edit.php?id=' . $id);
                }
            
                if ($action === 'save_event') {
                    $type = in_array(post('event_type', 'akad'), ['akad', 'resepsi', 'lainnya'], true) ? post('event_type', 'akad') : 'akad';
                    $stmt = db()->prepare('INSERT INTO wedding_events (wedding_id,event_type,title,event_date,event_time,venue,address,map_url) VALUES (?,?,?,?,?,?,?,?) ON DUPLICATE KEY UPDATE title=VALUES(title), event_date=VALUES(event_date), event_time=VALUES(event_time), venue=VALUES(venue), address=VALUES(address), map_url=VALUES(map_url)');
                    $mapUrl = safe_public_url(trim(post('map_url')), true);
                    if (trim(post('map_url')) !== '' && $mapUrl === '') {
                        flash('danger', 'Link Maps harus menggunakan http:// atau https://.');
                        app_redirect('dashboard/weddings/edit.php?id=' . $id . '#data-acara');
                    }
                    $stmt->execute([$id, $type, trim(post('event_title')), post('event_date'), trim(post('event_time')), trim(post('venue')), trim(post('address')), $mapUrl ?: null]);
                    flash('success', 'Detail acara berhasil disimpan. Preview visual akan memakai data terbaru.');
                    app_redirect('dashboard/weddings/edit.php?id=' . $id . '#data-acara');
                }
            
                if ($action === 'add_gallery') {
                    $stmt = db()->prepare('SELECT COUNT(*) FROM wedding_galleries WHERE wedding_id=?');
                    $stmt->execute([$id]);
                    $countGallery = (int)$stmt->fetchColumn();
                    $maxGallery = is_super_admin($policyUser) ? 999999 : (int)($policyUser['max_gallery'] ?? 5);
                    if ($countGallery >= $maxGallery) {
                        flash('danger', 'Limit galeri paket Anda sudah tercapai.');
                    } elseif (!safe_public_url(trim(post('image_url')), true)) {
                        flash('danger', 'URL gambar wajib diisi.');
                    } else {
                        $stmt = db()->prepare('INSERT INTO wedding_galleries (wedding_id,image_url,caption,sort_order) VALUES (?,?,?,?)');
                        $stmt->execute([$id, safe_public_url(trim(post('image_url')), true), trim(post('caption')), (int)post('sort_order', 0)]);
                        flash('success', 'Foto galeri berhasil ditambahkan.');
                    }
                    app_redirect('dashboard/weddings/edit.php?id=' . $id . '#media-galeri');
                }
            
                if ($action === 'delete_gallery') {
                    db()->prepare('DELETE FROM wedding_galleries WHERE id=? AND wedding_id=?')->execute([(int)post('gallery_id'), $id]);
                    flash('success', 'Foto galeri berhasil dihapus.');
                    app_redirect('dashboard/weddings/edit.php?id=' . $id . '#media-galeri');
                }
            
                if ($action === 'add_gift') {
                    if (!package_entitlements($policyUser)['gift']) {
                        flash('danger', 'Fitur hadiah digital tidak tersedia di paket Anda.');
                    } else {
                        $giftType = in_array(post('gift_type'), ['bank', 'ewallet', 'qris', 'address'], true) ? (string)post('gift_type') : 'bank';
                        $provider = limit_text(trim((string)post('bank_name')), 80);
                        $accountNumber = limit_text(trim((string)post('account_number')), 80);
                        $accountName = limit_text(trim((string)post('account_name')), 120);
                        $deliveryAddress = limit_text(trim((string)post('delivery_address')), 1800);
                        if ($giftType === 'address') {
                            $provider = $provider ?: 'Alamat Pengiriman Hadiah';
                            $accountNumber = $accountNumber ?: '-';
                            $accountName = $accountName ?: '-';
                            if ($deliveryAddress === '') throw new RuntimeException('Alamat pengiriman hadiah wajib diisi.');
                        } elseif ($provider === '' || $accountNumber === '' || $accountName === '') {
                            throw new RuntimeException('Penyedia, nomor tujuan, dan nama penerima wajib diisi.');
                        }
                        $qrImage = safe_public_url(trim((string)post('qr_image')), true);
                        $stmt = db()->prepare('INSERT INTO wedding_gifts (wedding_id,gift_type,bank_name,account_number,account_name,instructions,qr_image,delivery_address,sort_order,is_active) VALUES (?,?,?,?,?,?,?,?,?,1)');
                        $stmt->execute([$id, $giftType, $provider, $accountNumber, $accountName, limit_text(trim((string)post('instructions')), 1800), $qrImage ?: null, $deliveryAddress ?: null, (int)post('sort_order', 0)]);
                        flash('success', 'Tujuan hadiah berhasil ditambahkan.');
                    }
                    app_redirect('dashboard/weddings/edit.php?id=' . $id . '#amplop-digital');
                }
            
                if ($action === 'delete_gift') {
                    db()->prepare('DELETE FROM wedding_gifts WHERE id=? AND wedding_id=?')->execute([(int)post('gift_id'), $id]);
                    flash('success', 'Data amplop berhasil dihapus.');
                    app_redirect('dashboard/weddings/edit.php?id=' . $id . '#amplop-digital');
                }
            }
            
            $wedding = find_wedding_for_current_user($id);
            $policyUser = wedding_policy_user($wedding, $user);
            $themes = db()->query("SELECT * FROM themes WHERE status='active' ORDER BY is_premium ASC, name ASC")->fetchAll();
            $canPremiumThemes = package_entitlements($policyUser)['premium_assets'];
            $stmt = db()->prepare('SELECT * FROM wedding_events WHERE wedding_id=?');
            $stmt->execute([$id]);
            $eventsRaw = $stmt->fetchAll();
            $events = [];
            foreach ($eventsRaw as $ev) $events[$ev['event_type']] = $ev;
            $stmt = db()->prepare('SELECT * FROM wedding_galleries WHERE wedding_id=? ORDER BY sort_order ASC, id DESC');
            $stmt->execute([$id]);
            $gallery = $stmt->fetchAll();
            $stmt = db()->prepare('SELECT * FROM wedding_gifts WHERE wedding_id=? ORDER BY sort_order ASC, id DESC');
            $stmt->execute([$id]);
            $gifts = $stmt->fetchAll();
            $mediaImages = get_wedding_media($id, 'image');
            $mediaOpenings = get_wedding_media($id, 'video');
            $decorationCatalog = builder_decoration_catalog();
            $mediaAudio = get_wedding_media($id, 'audio');
            
            $blocks = get_wedding_blocks($id);
            $blockDefinitions = default_wedding_blocks();
            $activeBlockTypes = array_fill_keys(array_column($blocks, 'block_type'), true);
            $currentInvitationType = normalize_invitation_type((string)($wedding['invitation_type'] ?? 'wedding'));
            foreach ($blockDefinitions as $definitionType => $definition) {
                $isRelevant = in_array((string)($definition['category'] ?? 'general'), ['general', $currentInvitationType], true);
                if (!$canPremiumThemes && !empty($definition['is_premium']) && !isset($activeBlockTypes[$definitionType])) unset($blockDefinitions[$definitionType]);
                elseif (($definition['status'] ?? 'active') !== 'active' && !isset($activeBlockTypes[$definitionType])) unset($blockDefinitions[$definitionType]);
                elseif (($definition['source'] ?? 'builtin') === 'custom' && !$isRelevant && !isset($activeBlockTypes[$definitionType])) unset($blockDefinitions[$definitionType]);
            }
            $builderBlocks = array_map(static function (array $block): array {
                return [
                    'uid' => $block['block_uid'],
                    'type' => $block['block_type'],
                    'visible' => (bool)$block['is_visible'],
                    'content' => $block['content'],
                    'style' => $block['style'],
                ];
            }, $blocks);
            $builderDefinitions = [];
            foreach ($blockDefinitions as $type => $definition) {
                $builderDefinitions[$type] = [
                    'type' => $type,
                    'label' => $definition['label'],
                    'title' => $definition['title'],
                    'description' => $definition['description'],
                    'icon' => $definition['icon'],
                    'locked' => $definition['locked'],
                    'fields' => $definition['fields'],
                    'content' => $definition['content'],
                    'style' => $definition['style'],
                    'renderer' => $definition['renderer'] ?? 'content',
                    'category' => $definition['category'] ?? 'general',
                ];
            }
            $builderBasic = [
                'title' => $wedding['title'], 'invitation_type' => $currentInvitationType, 'theme_id' => (int)$wedding['theme_id'], 'status' => $wedding['status'],
                'bride_name' => $wedding['bride_name'], 'bride_nickname' => $wedding['bride_nickname'], 'bride_parent' => $wedding['bride_parent'],
                'groom_name' => $wedding['groom_name'], 'groom_nickname' => $wedding['groom_nickname'], 'groom_parent' => $wedding['groom_parent'],
                'quote' => $wedding['quote'], 'cover_photo' => $wedding['cover_photo'], 'music_url' => $wedding['music_url'],
            ];
            $publicUrl = public_wedding_url($wedding['slug']);
            $previewUrl = preview_wedding_url($wedding['slug']);
            $builderPreviewUrl = $previewUrl . '&embed=1&builder=1';
            $exactPreviewUrl = base_url('wedding/preview.php?slug=' . rawurlencode($wedding['slug']));
            $isPublished = $wedding['status'] === 'published';
            
            $initialPayload = [
                'weddingId' => $id,
                'csrfToken' => app_csrf_token(),
                'saveUrl' => base_url('api/builder-autosave.php'),
                'mediaUploadUrl' => base_url('api/builder-media-upload.php'),
                'previewUrl' => $builderPreviewUrl,
                'openPreviewUrl' => $previewUrl,
                'exactPreviewUrl' => $exactPreviewUrl,
                'blocks' => $builderBlocks,
                'definitions' => $builderDefinitions,
                'basic' => $builderBasic,
                'invitationTypes' => invitation_type_catalog(),
            ];
            
            $data = get_defined_vars();
            unset($data['this']);
            return $data;
        }, 'dashboard.weddings.edit');
    }

    public function media(Request $request, PageResponder $pages): Response
    {
        return $pages->page($request, function (): mixed {
            require_login();
            ensure_media_schema();
            $user = current_user();
            $id = (int)getv('id');
            $wedding = find_wedding_for_current_user($id);
            if (!$wedding) {
                flash('danger', 'Undangan tidak ditemukan atau bukan milik Anda.');
                app_redirect('dashboard/weddings/index.php?scope=mine');
            }
            $policyUser = wedding_policy_user($wedding, $user);
            
            function media_upload_files(string $field): array
            {
                if (empty($_FILES[$field]) || !is_array($_FILES[$field]['name'] ?? null)) return [];
                $files = [];
                foreach ($_FILES[$field]['name'] as $index => $name) {
                    $files[] = [
                        'name' => $name,
                        'type' => $_FILES[$field]['type'][$index] ?? '',
                        'tmp_name' => $_FILES[$field]['tmp_name'][$index] ?? '',
                        'error' => $_FILES[$field]['error'][$index] ?? UPLOAD_ERR_NO_FILE,
                        'size' => $_FILES[$field]['size'][$index] ?? 0,
                    ];
                }
                return $files;
            }
            
            if ($_SERVER['REQUEST_METHOD'] === 'POST') {
                verify_csrf();
                $action = (string)post('action');
                try {
                    if ($action === 'upload_images') {
                        $files = array_slice(media_upload_files('media_files'), 0, 10);
                        if (!$files) throw new RuntimeException('Pilih minimal satu gambar.');
                        $uploaded = 0;
                        foreach ($files as $file) {
                            upload_wedding_media($wedding, $policyUser, $file, 'image');
                            $uploaded++;
                        }
                        flash('success', $uploaded . ' gambar berhasil diupload dan dioptimalkan.');
                    } elseif ($action === 'upload_audio') {
                        if (empty($_FILES['audio_file'])) throw new RuntimeException('Pilih file musik.');
                        $asset = upload_wedding_media($wedding, $policyUser, $_FILES['audio_file'], 'audio');
                        if ((int)post('set_active', 1) === 1) {
                            db()->prepare('UPDATE weddings SET music_url=? WHERE id=?')->execute([$asset['url'], $id]);
                        }
                        flash('success', 'Musik berhasil diupload' . ((int)post('set_active', 1) === 1 ? ' dan dipasang ke undangan.' : '.'));
                    } elseif (in_array($action, ['set_cover', 'set_music', 'add_gallery', 'delete_asset'], true)) {
                        $assetId = (int)post('asset_id');
                        $stmt = db()->prepare('SELECT * FROM media_assets WHERE id=? AND wedding_id=? LIMIT 1');
                        $stmt->execute([$assetId, $id]);
                        $asset = $stmt->fetch();
                        if (!$asset) throw new RuntimeException('Media tidak ditemukan.');
                        $url = media_asset_url($asset);
                        if ($action === 'set_cover') {
                            if ($asset['asset_type'] !== 'image') throw new RuntimeException('Cover harus berupa gambar.');
                            db()->prepare('UPDATE weddings SET cover_photo=? WHERE id=?')->execute([$url, $id]);
                            flash('success', 'Gambar berhasil dipasang sebagai cover undangan.');
                        } elseif ($action === 'set_music') {
                            if ($asset['asset_type'] !== 'audio') throw new RuntimeException('File yang dipilih bukan audio.');
                            if (!is_super_admin($policyUser) && empty($policyUser['allow_music'])) throw new RuntimeException('Musik tidak tersedia pada paket ini.');
                            db()->prepare('UPDATE weddings SET music_url=? WHERE id=?')->execute([$url, $id]);
                            flash('success', 'Musik aktif undangan berhasil diperbarui.');
                        } elseif ($action === 'add_gallery') {
                            if ($asset['asset_type'] !== 'image') throw new RuntimeException('Galeri hanya menerima gambar.');
                            $countStmt = db()->prepare('SELECT COUNT(*) FROM wedding_galleries WHERE wedding_id=?');
                            $countStmt->execute([$id]);
                            $limit = is_super_admin($policyUser) ? PHP_INT_MAX : max(1, (int)($policyUser['max_gallery'] ?? 5));
                            if ((int)$countStmt->fetchColumn() >= $limit) throw new RuntimeException('Limit foto galeri paket telah tercapai.');
                            $exists = db()->prepare('SELECT id FROM wedding_galleries WHERE wedding_id=? AND image_url=? LIMIT 1');
                            $exists->execute([$id, $url]);
                            if ($exists->fetch()) throw new RuntimeException('Gambar ini sudah ada di galeri.');
                            $sortStmt = db()->prepare('SELECT COALESCE(MAX(sort_order),0)+10 FROM wedding_galleries WHERE wedding_id=?');
                            $sortStmt->execute([$id]);
                            db()->prepare('INSERT INTO wedding_galleries (wedding_id,image_url,caption,sort_order) VALUES (?,?,?,?)')->execute([$id, $url, trim(post('caption')), (int)$sortStmt->fetchColumn()]);
                            flash('success', 'Gambar berhasil ditambahkan ke galeri undangan.');
                        } else {
                            delete_media_asset($asset);
                            flash('success', 'Media berhasil dihapus permanen dari server.');
                        }
                    } elseif ($action === 'remove_gallery') {
                        db()->prepare('DELETE FROM wedding_galleries WHERE id=? AND wedding_id=?')->execute([(int)post('gallery_id'), $id]);
                        flash('success', 'Foto dikeluarkan dari galeri. File asli tetap ada di Media Library.');
                    } elseif ($action === 'save_gallery_order') {
                        $ids = array_values(array_filter(array_map('intval', (array)($_POST['gallery_order'] ?? []))));
                        $stmt = db()->prepare('UPDATE wedding_galleries SET sort_order=? WHERE id=? AND wedding_id=?');
                        foreach ($ids as $index => $galleryId) $stmt->execute([($index + 1) * 10, $galleryId, $id]);
                        flash('success', 'Urutan galeri berhasil disimpan.');
                    } elseif ($action === 'update_caption') {
                        db()->prepare('UPDATE wedding_galleries SET caption=? WHERE id=? AND wedding_id=?')->execute([trim(post('caption')), (int)post('gallery_id'), $id]);
                        flash('success', 'Caption galeri berhasil diperbarui.');
                    } elseif ($action === 'remove_music') {
                        db()->prepare("UPDATE weddings SET music_url='' WHERE id=?")->execute([$id]);
                        flash('success', 'Musik dilepas dari undangan.');
                    }
                } catch (Throwable $error) {
                    flash('danger', $error->getMessage());
                }
                app_redirect('dashboard/weddings/media.php?id=' . $id);
            }
            
            $wedding = find_wedding_for_current_user($id);
            $images = get_wedding_media($id, 'image');
            $audio = get_wedding_media($id, 'audio');
            $stmt = db()->prepare('SELECT * FROM wedding_galleries WHERE wedding_id=? ORDER BY sort_order ASC, id ASC');
            $stmt->execute([$id]);
            $gallery = $stmt->fetchAll();
            $policyUser = wedding_policy_user($wedding, $user);
            $usage = media_storage_usage((int)$policyUser['id']);
            $limit = media_storage_limit($policyUser);
            $percent = $limit === PHP_INT_MAX ? 0 : min(100, ($usage / max(1, $limit)) * 100);
            $galleryLimit = is_super_admin($policyUser) ? 'Unlimited' : (string)((int)($policyUser['max_gallery'] ?? 5));
            
            $data = get_defined_vars();
            unset($data['this']);
            return $data;
        }, 'dashboard.weddings.media');
    }

    public function share(Request $request, PageResponder $pages): Response
    {
        return $pages->page($request, function (): mixed {
            require_login();
            ensure_share_center_schema();
            ensure_media_schema();
            
            $user = current_user();
            $id = (int)getv('id');
            $wedding = find_wedding_for_current_user($id);
            if (!$wedding) {
                flash('danger', 'Undangan tidak ditemukan atau bukan milik Anda.');
                app_redirect('dashboard/weddings/index.php?scope=mine');
            }
            
            if ($_SERVER['REQUEST_METHOD'] === 'POST') {
                verify_csrf();
                $action = post('action');
            
                if ($action === 'save_share') {
                    $settings = normalize_wedding_share_settings($_POST, $wedding);
                    $accessMode = normalize_wedding_access_mode((string)post('access_mode', 'public'));
                    $allowIndexing = $accessMode === 'public' ? (int)$settings['allow_indexing'] : 0;
                    $pinHash = $wedding['access_pin_hash'] ?? null;
                    $newPin = trim((string)post('access_pin'));
                    if ($accessMode === 'pin') {
                        if ($newPin !== '') {
                            if (!preg_match('/^\d{4,8}$/', $newPin)) {
                                flash('danger', 'PIN undangan harus terdiri dari 4–8 digit angka.');
                                app_redirect('dashboard/weddings/share.php?id=' . $id);
                            }
                            $pinHash = password_hash($newPin, PASSWORD_DEFAULT);
                        } elseif (!$pinHash) {
                            flash('danger', 'Isi PIN 4–8 digit untuk mengaktifkan mode PIN.');
                            app_redirect('dashboard/weddings/share.php?id=' . $id);
                        }
                    } else {
                        $pinHash = null;
                    }
                    $socialImage = safe_public_url((string)$settings['social_image'], true);
                    $stmt = db()->prepare('UPDATE weddings SET seo_title=?, seo_description=?, social_image=?, share_message=?, allow_indexing=?, access_mode=?, access_pin_hash=? WHERE id=?');
                    $stmt->execute([
                        $settings['seo_title'],
                        $settings['seo_description'],
                        $socialImage ?: null,
                        $settings['share_message'] ?: null,
                        $allowIndexing,
                        $accessMode,
                        $pinHash,
                        $id,
                    ]);
                    activity_log('wedding.privacy.updated', 'Pengaturan publikasi dan privasi diperbarui.', (int)$user['id'], ['access_mode' => $accessMode, 'allow_indexing' => $allowIndexing], 'wedding', $id);
                    flash('success', 'Pengaturan SEO, privasi, dan pesan berbagi berhasil disimpan.');
                    app_redirect('dashboard/weddings/share.php?id=' . $id);
                }
            
                if ($action === 'publish') {
                    $fresh = find_wedding_for_current_user($id) ?: $wedding;
                    $checklist = wedding_publish_checklist($fresh);
                    if (!$checklist['ready']) {
                        flash('danger', 'Undangan belum siap dipublikasikan. Lengkapi checklist yang masih kosong.');
                    } else {
                        db()->prepare("UPDATE weddings SET status='published', published_at=COALESCE(published_at,NOW()) WHERE id=?")->execute([$id]);
                        activity_log('wedding.published', 'Undangan dipublikasikan.', (int)$user['id'], ['access_mode' => $fresh['access_mode'] ?? 'public'], 'wedding', $id);
                        flash('success', 'Undangan berhasil dipublikasikan dan link publik sudah aktif.');
                    }
                    app_redirect('dashboard/weddings/share.php?id=' . $id);
                }
            
                if ($action === 'unpublish') {
                    db()->prepare("UPDATE weddings SET status='draft' WHERE id=?")->execute([$id]);
                    activity_log('wedding.unpublished', 'Undangan dikembalikan ke draft.', (int)$user['id'], [], 'wedding', $id);
                    flash('success', 'Undangan dikembalikan menjadi Draft. Link publik tidak lagi dapat dibuka tamu.');
                    app_redirect('dashboard/weddings/share.php?id=' . $id);
                }
            }
            
            $wedding = find_wedding_for_current_user($id) ?: $wedding;
            $publicUrl = public_wedding_url((string)$wedding['slug']);
            $previewUrl = preview_wedding_url((string)$wedding['slug']);
            $meta = wedding_social_meta($wedding);
            $message = wedding_share_message($wedding, $publicUrl);
            $counts = wedding_share_counts($id);
            $checklist = wedding_publish_checklist($wedding);
            
            $stmt = db()->prepare("SELECT relative_path, original_name FROM media_assets WHERE wedding_id=? AND asset_type='image' ORDER BY id DESC LIMIT 80");
            $stmt->execute([$id]);
            $images = $stmt->fetchAll();
            
            $whatsappUrl = 'https://wa.me/?text=' . rawurlencode($message);
            $facebookUrl = 'https://www.facebook.com/sharer/sharer.php?u=' . rawurlencode($publicUrl);
            $telegramUrl = 'https://t.me/share/url?url=' . rawurlencode($publicUrl) . '&text=' . rawurlencode($message);
            $emailUrl = 'mailto:?subject=' . rawurlencode($meta['og_title']) . '&body=' . rawurlencode($message);
            
            $data = get_defined_vars();
            unset($data['this']);
            return $data;
        }, 'dashboard.weddings.share');
    }

    public function delete(Request $request, PageResponder $pages): Response
    {
        return $pages->endpoint($request, function (): mixed {
            require_login();
            if ($_SERVER['REQUEST_METHOD'] !== 'POST') app_redirect('dashboard/weddings/index.php?scope=mine');
            verify_csrf();
            $id = (int)post('id');
            $returnScope = post('return_scope') === 'all' && is_super_admin() ? 'all' : 'mine';
            $wedding = find_wedding_for_current_user($id);
            if (!$wedding) {
                flash('danger', 'Undangan tidak ditemukan atau bukan milik Anda.');
                app_redirect('dashboard/weddings/index.php?scope=' . $returnScope);
            }
            ensure_media_schema();
            $mediaDir = adana_public_path('uploads/weddings/' . $id);
            db()->prepare('DELETE FROM weddings WHERE id=?')->execute([$id]);
            if (is_dir($mediaDir)) {
                $iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($mediaDir, FilesystemIterator::SKIP_DOTS), RecursiveIteratorIterator::CHILD_FIRST);
                foreach ($iterator as $item) {
                    if ($item->isDir()) @rmdir($item->getPathname()); else @unlink($item->getPathname());
                }
                @rmdir($mediaDir);
            }
            flash('success', 'Undangan dan file medianya berhasil dihapus.');
            app_redirect('dashboard/weddings/index.php?scope=' . $returnScope);
        });
    }

    public function show(Request $request, PageResponder $pages, ?string $slug = null): Response
    {
        if ($slug !== null && $slug !== '') {
            $_GET['slug'] = $slug;
            $request->query->set('slug', $slug);
            $_SERVER['PATH_INFO'] = '/' . $slug;
        }

        return $pages->page($request, function (): mixed {
            ensure_guest_rsvp_schema();
            ensure_share_center_schema();
            ensure_gift_confirmation_schema();
            
            $slug = trim(getv('slug'));
            if (!$slug && !empty($_SERVER['PATH_INFO'])) {
                $slug = trim($_SERVER['PATH_INFO'], '/');
            }
            
            $requestedPreview = getv('preview') === '1';
            $hasTemplateDesignColumns = wedding_template_design_columns_ready();
            $designSelect = $hasTemplateDesignColumns
                ? "COALESCE(NULLIF(w.design_primary_color,''), t.primary_color) AS primary_color, COALESCE(NULLIF(w.design_secondary_color,''), t.secondary_color) AS secondary_color, w.design_primary_color, w.design_secondary_color, w.selected_template_id,"
                : "t.primary_color, t.secondary_color, NULL AS design_primary_color, NULL AS design_secondary_color, NULL AS selected_template_id,";
            $stmt = db()->prepare("SELECT w.*, t.name AS theme_name, t.slug AS theme_slug, {$designSelect} t.is_premium AS theme_is_premium FROM weddings w LEFT JOIN themes t ON t.id=w.theme_id WHERE w.slug=? LIMIT 1");
            $stmt->execute([$slug]);
            $wedding = $stmt->fetch();
            $previewAllowed = $wedding ? can_preview_wedding($wedding) : false;
            $isPreview = $requestedPreview && $previewAllowed;
            $requestedEmbed = getv('embed') === '1';
            $isEmbed = $requestedEmbed && $isPreview;
            $isBuilder = $isEmbed && getv('builder') === '1';
            
            if (!$wedding) {
                http_response_code(404);
                public_header('Undangan Tidak Ditemukan');
                echo '<main class="not-found"><h1>Undangan tidak ditemukan</h1><p>Periksa kembali alamat undangan yang dibuka.</p><a class="btn btn-primary" href="' . e(base_url('index.php')) . '">Kembali</a></main>';
                public_footer();
                finish_response();
            }
            
            if ($wedding['status'] !== 'published' && !$isPreview) {
                if ($previewAllowed) {
                    public_header('Undangan Belum Dipublikasikan');
                    $statusLabel = ucfirst((string)$wedding['status']);
                    echo '<main class="not-found owner-draft-state">';
                    echo '<span class="status-pill">Status: ' . e($statusLabel) . '</span>';
                    echo '<h1>Undangan masih ' . e($statusLabel) . '</h1>';
                    echo '<p>Link publik belum aktif untuk tamu. Gunakan mode preview untuk memeriksa hasil, atau ubah status menjadi <strong>Published</strong> dari halaman edit.</p>';
                    echo '<div class="owner-draft-actions">';
                    echo '<a class="btn btn-primary" href="' . e(preview_wedding_url($wedding['slug'])) . '">Buka Mode Preview</a>';
                    echo '<a class="btn btn-outline" href="' . e(base_url('dashboard/weddings/edit.php?id=' . $wedding['id'])) . '">Edit & Publikasikan</a>';
                    echo '</div></main>';
                    public_footer();
                    finish_response();
                }
            
                http_response_code(404);
                public_header('Undangan Tidak Ditemukan');
                echo '<main class="not-found"><h1>Undangan tidak ditemukan</h1><p>Link mungkin salah atau undangan belum dipublikasikan.</p><a class="btn btn-primary" href="' . e(base_url('index.php')) . '">Kembali</a></main>';
                public_footer();
                finish_response();
            }
            
            $runtime = wedding_runtime_entitlements($wedding);
            $runtimeCaps = $runtime['caps'];
            if (!empty($wedding['theme_is_premium']) && empty($runtimeCaps['premium_assets'])) {
                $freeTheme = default_free_theme();
                if ($freeTheme) {
                    $wedding['theme_id'] = $freeTheme['id'];
                    $wedding['theme_name'] = $freeTheme['name'];
                    $wedding['theme_slug'] = $freeTheme['slug'];
                    if (wedding_template_design_color((string)($wedding['design_primary_color'] ?? '')) === null) $wedding['primary_color'] = $freeTheme['primary_color'];
                    if (wedding_template_design_color((string)($wedding['design_secondary_color'] ?? '')) === null) $wedding['secondary_color'] = $freeTheme['secondary_color'];
                    $wedding['theme_is_premium'] = 0;
                }
            }
            
            $guest = null;
            $guestSlug = trim(getv('to'));
            $accessMode = normalize_wedding_access_mode((string)($wedding['access_mode'] ?? 'public'));
            if ($accessMode !== 'public' && !$isPreview && !headers_sent()) {
                header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
                header('Pragma: no-cache');
                header('X-Robots-Tag: noindex, nofollow, noarchive');
            }
            if ($accessMode === 'pin' && !$isPreview && !wedding_pin_is_unlocked((int)$wedding['id'])) {
                $pinError = '';
                if ($_SERVER['REQUEST_METHOD'] === 'POST' && post('action') === 'unlock_wedding') {
                    verify_csrf();
                    $limit = rate_limit_consume('wedding-pin', (string)$wedding['id'], 8, 900);
                    if (!$limit['allowed']) {
                        $pinError = 'Terlalu banyak percobaan PIN. Coba lagi dalam ' . max(1, (int)ceil($limit['retry_after'] / 60)) . ' menit.';
                    } elseif (!empty($wedding['access_pin_hash']) && password_verify((string)post('access_pin'), (string)$wedding['access_pin_hash'])) {
                        mark_wedding_pin_unlocked((int)$wedding['id']);
                        activity_log('wedding.pin.unlocked', 'Undangan dibuka menggunakan PIN.', null, [], 'wedding', (int)$wedding['id']);
                        header('Location: ' . \App\Support\InvitationWorkspace::sideUrl(public_wedding_url((string)$wedding['slug'], $guestSlug ?: null), (string) getv('side', 'both')));
                        finish_response();
                    } else {
                        $pinError = 'PIN tidak sesuai.';
                    }
                }
                public_header('Masukkan PIN Undangan', ['robots' => 'noindex,nofollow', 'description' => 'Undangan ini dilindungi PIN.']);
                echo '<main class="auth-page wedding-access-page"><section class="auth-card"><img src="' . e(brand_mark_url()) . '" alt="' . e(brand_name()) . '" class="logo-pill-image"><h1>Undangan Dilindungi PIN</h1><p>Masukkan PIN yang diberikan oleh pemilik undangan.</p>';
                if ($pinError !== '') echo '<div class="alert alert-danger">' . e($pinError) . '</div>';
                echo '<form method="post" class="form-grid single">' . app_csrf_field() . '<input type="hidden" name="action" value="unlock_wedding"><label>PIN Undangan<input type="password" inputmode="numeric" pattern="[0-9]{4,8}" maxlength="8" name="access_pin" required autofocus></label><button class="btn btn-primary full" type="submit">Buka Undangan</button></form></section></main>';
                public_footer();
                finish_response();
            }
            
            if ($guestSlug) {
                $stmt = db()->prepare('SELECT * FROM wedding_guests WHERE wedding_id=? AND personal_slug=? AND is_invited=1 LIMIT 1');
                $stmt->execute([$wedding['id'], $guestSlug]);
                $guest = $stmt->fetch() ?: null;
                if (!$guest && !$isPreview) {
                    http_response_code(404);
                    public_header('Link Undangan Tidak Aktif', ['robots' => 'noindex,nofollow']);
                    echo '<main class="not-found"><h1>Link tamu tidak aktif</h1><p>Link personal ini tidak ditemukan atau sudah dinonaktifkan oleh pemilik undangan.</p>';
                    if ($accessMode === 'public') echo '<a class="btn btn-primary" href="' . e(public_wedding_url($wedding['slug'])) . '">Buka Undangan Umum</a>';
                    echo '</main>';
                    public_footer();
                    finish_response();
                }
                if ($guest && !$isPreview) track_guest_view((int)$guest['id'], (int)$wedding['id']);
            }
            if ($accessMode === 'guest_only' && !$guest && !$isPreview) {
                http_response_code(403);
                public_header('Undangan Khusus Tamu', ['robots' => 'noindex,nofollow']);
                echo '<main class="not-found"><h1>Gunakan Link Personal</h1><p>Undangan ini hanya dapat dibuka melalui link personal yang diberikan oleh pemilik acara.</p></main>';
                public_footer();
                finish_response();
            }
            if (!$isPreview) db()->prepare('UPDATE weddings SET visitor_count = visitor_count + 1 WHERE id=?')->execute([$wedding['id']]);
            $guestRsvp = $guest ? latest_guest_rsvp((int)$wedding['id'], (int)$guest['id']) : null;
            
            $stmt = db()->prepare('SELECT * FROM wedding_events WHERE wedding_id=? ORDER BY FIELD(event_type,"akad","resepsi","lainnya")');
            $stmt->execute([$wedding['id']]);
            $events = $stmt->fetchAll();
            $workspaceMeta = decode_builder_json($wedding['invitation_meta'] ?? '');
            $invitationSide = \App\Support\InvitationWorkspace::resolveSide($workspaceMeta, $guest, (string) getv('side', 'both'));
            $events = \App\Support\InvitationWorkspace::eventsForSide($events, $workspaceMeta, $invitationSide);
            $stmt = db()->prepare('SELECT * FROM wedding_galleries WHERE wedding_id=? ORDER BY sort_order ASC, id DESC');
            $stmt->execute([$wedding['id']]);
            $gallery = $stmt->fetchAll();
            $stmt = db()->prepare('SELECT * FROM wedding_gifts WHERE wedding_id=? ORDER BY sort_order ASC, id DESC');
            $stmt->execute([$wedding['id']]);
            $gifts = $runtimeCaps['gift'] ? array_values(array_filter($stmt->fetchAll(), static fn(array $gift): bool => !array_key_exists('is_active', $gift) || !empty($gift['is_active']))) : [];
            $stmt = db()->prepare('SELECT * FROM wedding_comments WHERE wedding_id=? AND is_visible=1 ORDER BY created_at DESC LIMIT 12');
            $stmt->execute([$wedding['id']]);
            $comments = $stmt->fetchAll();
            
            $blocks = get_wedding_blocks((int)$wedding['id'], !$isBuilder);
            $wedding = wedding_apply_block_palette($wedding, $blocks);
            $definitions = default_wedding_blocks();
            $invitationProfile = invitation_profile($wedding);
            $mainDate = $events[0]['event_date'] ?? date('Y-m-d');
            $cover = safe_public_url((string)$wedding['cover_photo'], true) ?: fallback_cover((string)($wedding['invitation_type'] ?? 'wedding'));
            $firstContent = true;
            
            $inviteContentId = static function (bool &$firstContent, bool $visible): string {
                if ($visible && $firstContent) {
                    $firstContent = false;
                    return ' id="content"';
                }
                return '';
            };
            
            $builderEditableAttr = static function (bool $isBuilder, string $field): string {
                return $isBuilder ? ' contenteditable="true" spellcheck="false" data-inline-field="' . e($field) . '"' : '';
            };
            
            $blockStoryItems = static function (string $body): array {
                $items = [];
                foreach (preg_split('/\r\n|\r|\n/', $body) ?: [] as $line) {
                    $line = trim($line);
                    if ($line === '') continue;
                    [$title, $description] = array_pad(explode('|', $line, 2), 2, '');
                    $items[] = ['title' => trim($title), 'description' => trim($description)];
                }
                return $items;
            };
            
            $socialMeta = wedding_social_meta($wedding);
            $publicShareUrl = public_wedding_url((string)$wedding['slug'], $guest['personal_slug'] ?? null);
            $publicShareMessage = wedding_share_message($wedding, $publicShareUrl);
            
            $data = get_defined_vars();
            unset($data['this']);
            return $data;
        }, 'wedding.index');
    }

    public function preview(Request $request, PageResponder $pages): Response
    {
        return $pages->page($request, function (): mixed {
            $slug = trim((string)getv('slug'));
            $device = trim((string)getv('device'));
            if (!in_array($device, ['mobile', 'tablet', 'desktop'], true)) {
                $device = 'mobile';
            }
            
            $stmt = db()->prepare('SELECT w.*, t.name AS theme_name FROM weddings w LEFT JOIN themes t ON t.id=w.theme_id WHERE w.slug=? LIMIT 1');
            $stmt->execute([$slug]);
            $wedding = $stmt->fetch();
            
            if (!$wedding || !can_preview_wedding($wedding)) {
                http_response_code(404);
                public_header('Preview Tidak Tersedia');
                echo '<main class="not-found"><h1>Preview tidak tersedia</h1><p>Undangan tidak ditemukan atau Anda tidak memiliki akses.</p><a class="btn btn-primary" href="' . e(base_url('dashboard/weddings/index.php')) . '">Kembali</a></main>';
                public_footer();
                finish_response();
            }
            
            $frameUrl = preview_wedding_url((string)$wedding['slug']) . '&embed=1&_v461=' . rawurlencode((string)time());
            $editUrl = base_url('dashboard/weddings/edit.php?id=' . (int)$wedding['id']);
            $responsiveUrl = preview_wedding_url((string)$wedding['slug']);
            
            $data = get_defined_vars();
            unset($data['this']);
            return $data;
        }, 'wedding.preview');
    }

}
