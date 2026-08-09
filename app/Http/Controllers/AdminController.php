<?php

namespace App\Http\Controllers;

use App\Services\PageResponder;
use FilesystemIterator;
use finfo;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use PDO;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use RuntimeException;
use Throwable;

class AdminController extends Controller
{
    public function activityLogs(Request $request, PageResponder $pages): Response
    {
        return $pages->page($request, function (): mixed {
            require_super_admin();
            
            $user = current_user();
            $actionFilter = trim((string)getv('action'));
            $userFilter = max(0, (int)getv('user_id'));
            $page = max(1, (int)getv('page', 1));
            $perPage = 50;
            $where = [];
            $params = [];
            if ($actionFilter !== '') {
                $where[] = 'a.action LIKE ?';
                $params[] = '%' . $actionFilter . '%';
            }
            if ($userFilter > 0) {
                $where[] = 'a.user_id=?';
                $params[] = $userFilter;
            }
            $whereSql = $where ? ' WHERE ' . implode(' AND ', $where) : '';
            
            try {
                $countStmt = db()->prepare('SELECT COUNT(*) FROM activity_logs a' . $whereSql);
                $countStmt->execute($params);
                $total = (int)$countStmt->fetchColumn();
                $pages = max(1, (int)ceil($total / $perPage));
                $page = min($page, $pages);
                $offset = ($page - 1) * $perPage;
                $stmt = db()->prepare('SELECT a.*, u.name AS user_name, u.email AS user_email FROM activity_logs a LEFT JOIN users u ON u.id=a.user_id' . $whereSql . ' ORDER BY a.id DESC LIMIT ' . $perPage . ' OFFSET ' . $offset);
                $stmt->execute($params);
                $logs = $stmt->fetchAll();
            } catch (Throwable $e) {
                $logs = [];
                $total = 0;
                $pages = 1;
                flash('danger', 'Audit log belum siap. Jalankan Upgrade Sistem v5.8.0 terlebih dahulu.');
            }
            
            $users = db()->query('SELECT id,name,email FROM users ORDER BY name ASC LIMIT 500')->fetchAll();
            
            $data = get_defined_vars();
            unset($data['this']);
            return $data;
        }, 'dashboard.admin.activity-logs');
    }

    public function ads(Request $request, PageResponder $pages): Response
    {
        return $pages->page($request, function (): mixed {
            require_super_admin();
            ensure_landing_ads_schema();
            
            function save_landing_ad_upload(array $file): string
            {
                $error = (int)($file['error'] ?? UPLOAD_ERR_NO_FILE);
                if ($error === UPLOAD_ERR_NO_FILE) return '';
                if ($error !== UPLOAD_ERR_OK) throw new RuntimeException('Upload gambar banner gagal.');
                $tmp = (string)($file['tmp_name'] ?? '');
                if (!is_uploaded_file($tmp)) throw new RuntimeException('Sumber upload banner tidak valid.');
                $size = (int)($file['size'] ?? 0);
                if ($size <= 0 || $size > 5 * 1024 * 1024) throw new RuntimeException('Ukuran banner maksimal 5 MB.');
                $finfo = new finfo(FILEINFO_MIME_TYPE);
                $mime = (string)$finfo->file($tmp);
                $map = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
                if (!isset($map[$mime])) throw new RuntimeException('Banner harus berformat JPG, PNG, atau WebP.');
                $dir = adana_public_path('uploads/ads');
                if (!is_dir($dir) && !mkdir($dir, 0755, true) && !is_dir($dir)) throw new RuntimeException('Folder upload iklan tidak dapat dibuat.');
                $name = date('YmdHis') . '-' . bin2hex(random_bytes(7)) . '.' . $map[$mime];
                $absolute = $dir . '/' . $name;
                optimize_uploaded_image($tmp, $absolute, $mime);
                return base_url('uploads/ads/' . $name);
            }
            
            function ad_datetime_or_null(string $value): ?string
            {
                $value = trim($value);
                if ($value === '') return null;
                $time = strtotime($value);
                return $time ? date('Y-m-d H:i:s', $time) : null;
            }
            
            if ($_SERVER['REQUEST_METHOD'] === 'POST') {
                verify_csrf();
                $action = post('action');
                try {
                    if ($action === 'delete') {
                        $id = (int)post('id');
                        db()->prepare('DELETE FROM landing_ads WHERE id=?')->execute([$id]);
                        flash('success', 'Iklan berhasil dihapus.');
                    } elseif ($action === 'toggle') {
                        $id = (int)post('id');
                        db()->prepare('UPDATE landing_ads SET is_active = IF(is_active=1,0,1) WHERE id=?')->execute([$id]);
                        flash('success', 'Status iklan berhasil diubah.');
                    } elseif ($action === 'save') {
                        $id = (int)post('id');
                        $title = trim(post('title'));
                        if ($title === '') throw new RuntimeException('Judul iklan wajib diisi.');
                        $placement = normalize_landing_ad_placement(post('placement'));
                        $imageUrl = landing_ad_safe_url(post('image_url'), true);
                        $uploadedUrl = save_landing_ad_upload($_FILES['image_file'] ?? []);
                        if ($uploadedUrl !== '') $imageUrl = $uploadedUrl;
                        $targetUrl = landing_ad_safe_url(post('target_url'));
                        $startAt = ad_datetime_or_null(post('start_at'));
                        $endAt = ad_datetime_or_null(post('end_at'));
                        if ($startAt && $endAt && strtotime($endAt) < strtotime($startAt)) throw new RuntimeException('Tanggal selesai tidak boleh lebih awal dari tanggal mulai.');
                        $payload = [
                            $placement,
                            limit_text(post('badge'), 100),
                            limit_text($title, 220),
                            limit_text(post('description'), 2500),
                            limit_text(post('button_text'), 100),
                            $targetUrl,
                            $imageUrl,
                            landing_ad_safe_color(post('background_color'), '#2b1b12'),
                            landing_ad_safe_color(post('text_color'), '#ffffff'),
                            post('is_active', '0') === '1' ? 1 : 0,
                            post('is_dismissible', '0') === '1' ? 1 : 0,
                            $startAt,
                            $endAt,
                            (int)post('sort_order', 0),
                        ];
                        if ($id > 0) {
                            $stmt = db()->prepare('UPDATE landing_ads SET placement=?, badge=?, title=?, description=?, button_text=?, target_url=?, image_url=?, background_color=?, text_color=?, is_active=?, is_dismissible=?, start_at=?, end_at=?, sort_order=? WHERE id=?');
                            $stmt->execute([...$payload, $id]);
                            flash('success', 'Iklan berhasil diperbarui.');
                        } else {
                            $stmt = db()->prepare('INSERT INTO landing_ads (placement,badge,title,description,button_text,target_url,image_url,background_color,text_color,is_active,is_dismissible,start_at,end_at,sort_order) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?)');
                            $stmt->execute($payload);
                            flash('success', 'Iklan baru berhasil dibuat.');
                        }
                    }
                } catch (Throwable $error) {
                    flash('error', $error->getMessage());
                }
                app_redirect('dashboard/admin/ads.php');
            }
            
            $ads = landing_ads('', false);
            $placements = landing_ad_placements();
            $activeCount = 0;
            $scheduledCount = 0;
            foreach ($ads as $ad) {
                [$status] = landing_ad_status($ad);
                if ($status === 'active') $activeCount++;
                if ($status === 'scheduled') $scheduledCount++;
            }
            
            $data = get_defined_vars();
            unset($data['this']);
            return $data;
        }, 'dashboard.admin.ads');
    }

    public function billing(Request $request, PageResponder $pages): Response
    {
        return $pages->page($request, function (): mixed {
            require_super_admin();
            ensure_billing_schema();
            billing_expire_stale_orders();
            
            $admin = current_user();
            
            if ($_SERVER['REQUEST_METHOD'] === 'POST') {
                verify_csrf();
                $action = post('action');
                try {
                    if ($action === 'save_manual_settings') {
                        $expiryHours = max(1, min(168, (int)post('order_expiry_hours', 24)));
                        $stmt = db()->prepare('UPDATE payment_settings SET bank_name=?, account_number=?, account_name=?, ewallet_name=?, ewallet_number=?, payment_instructions=?, order_expiry_hours=? WHERE id=1');
                        $stmt->execute([
                            trim((string)post('bank_name')),
                            trim((string)post('account_number')),
                            trim((string)post('account_name')),
                            trim((string)post('ewallet_name')),
                            trim((string)post('ewallet_number')),
                            trim((string)post('payment_instructions')),
                            $expiryHours,
                        ]);
                        flash('success', 'Pengaturan pembayaran manual berhasil disimpan.');
                    }
            
                    if ($action === 'save_gateway_settings') {
                        $paymentMode = in_array(post('payment_mode', 'manual'), ['manual','midtrans','hybrid'], true) ? post('payment_mode') : 'manual';
                        $environment = post('midtrans_environment', 'sandbox') === 'production' ? 'production' : 'sandbox';
                        $enabled = (int)post('midtrans_enabled', 0) === 1 ? 1 : 0;
                        $serverKeyInput = trim((string)post('midtrans_server_key'));
                        $current = payment_gateway_settings();
                        $serverKeyEncrypted = (string)($current['midtrans_server_key_enc'] ?? '');
                        if ($serverKeyInput !== '') $serverKeyEncrypted = payment_gateway_encrypt($serverKeyInput);
            
                        $stmt = db()->prepare('UPDATE payment_settings SET payment_mode=?, midtrans_enabled=?, midtrans_environment=?, midtrans_merchant_id=?, midtrans_client_key=?, midtrans_server_key_enc=? WHERE id=1');
                        $stmt->execute([
                            $paymentMode,
                            $enabled,
                            $environment,
                            trim((string)post('midtrans_merchant_id')),
                            trim((string)post('midtrans_client_key')),
                            $serverKeyEncrypted ?: null,
                        ]);
                        flash('success', 'Pengaturan payment gateway berhasil disimpan.');
                    }
            
                    if ($action === 'test_midtrans') {
                        try {
                            $settingsForTest = payment_gateway_settings();
                            $result = midtrans_test_connection($settingsForTest);
                            db()->prepare('UPDATE payment_settings SET midtrans_last_test_at=NOW(), midtrans_last_test_status=?, midtrans_last_test_message=? WHERE id=1')
                                ->execute(['success', limit_text((string)$result['message'], 500)]);
                            flash('success', $result['message']);
                        } catch (Throwable $testError) {
                            db()->prepare('UPDATE payment_settings SET midtrans_last_test_at=NOW(), midtrans_last_test_status=?, midtrans_last_test_message=? WHERE id=1')
                                ->execute(['failed', limit_text($testError->getMessage(), 500)]);
                            throw $testError;
                        }
                    }
            
                    if ($action === 'sync_gateway') {
                        $orderId = (int)post('order_id');
                        $result = midtrans_sync_order($orderId, null);
                        flash('success', 'Status gateway berhasil disinkronkan: ' . billing_status_label((string)$result['status']) . '.');
                    }
            
                    if ($action === 'approve') {
                        $orderId = (int)post('order_id');
                        billing_activate_order($orderId, (int)$admin['id'], trim((string)post('admin_note')));
                        flash('success', 'Pembayaran disetujui dan paket user telah diaktifkan.');
                    }
            
                    if ($action === 'reject') {
                        $orderId = (int)post('order_id');
                        $note = trim((string)post('admin_note'));
                        if ($note === '') throw new RuntimeException('Alasan penolakan wajib diisi.');
                        $orderStmt = db()->prepare("SELECT user_id, invoice_number, package_name FROM billing_orders WHERE id=? LIMIT 1");
                        $orderStmt->execute([$orderId]);
                        $targetOrder = $orderStmt->fetch();
                        if (!$targetOrder) throw new RuntimeException('Invoice tidak ditemukan.');
            
                        $stmt = db()->prepare("UPDATE billing_orders SET status='rejected', admin_note=?, verified_at=NOW(), verified_by=? WHERE id=? AND status IN ('waiting_verification','pending_payment')");
                        $stmt->execute([$note, (int)$admin['id'], $orderId]);
                        if ($stmt->rowCount() > 0) {
                            try {
                                notification_create(
                                    (int)$targetOrder['user_id'],
                                    'payment_rejected',
                                    'Pembayaran perlu diperbaiki',
                                    'Bukti invoice ' . $targetOrder['invoice_number'] . ' ditolak. Alasan: ' . $note,
                                    'dashboard/billing.php?invoice=' . $orderId,
                                    'billing_order',
                                    $orderId,
                                    'payment-rejected-' . $orderId . '-' . date('YmdHis')
                                );
                            } catch (Throwable $ignored) {
                                // Rejection remains valid if notification delivery fails.
                            }
                        }
                        flash('success', 'Invoice ditolak dan user dapat mengupload bukti baru.');
                    }
                } catch (Throwable $e) {
                    flash('danger', $e->getMessage());
                }
                app_redirect('dashboard/admin/billing.php');
            }
            
            $settings = payment_gateway_settings();
            $status = trim((string)getv('status', 'all'));
            $allowedStatus = ['all','pending_payment','waiting_verification','paid','rejected','cancelled','expired'];
            if (!in_array($status, $allowedStatus, true)) $status = 'all';
            
            $sql = 'SELECT bo.*, u.name AS user_name, u.email AS user_email, p.slug AS package_slug FROM billing_orders bo JOIN users u ON u.id=bo.user_id JOIN packages p ON p.id=bo.package_id';
            $params = [];
            if ($status !== 'all') {
                $sql .= ' WHERE bo.status=?';
                $params[] = $status;
            }
            $sql .= ' ORDER BY bo.created_at DESC LIMIT 200';
            $stmt = db()->prepare($sql);
            $stmt->execute($params);
            $orders = $stmt->fetchAll();
            
            $stats = [];
            foreach (['pending_payment','waiting_verification','paid','rejected'] as $key) {
                $s = db()->prepare('SELECT COUNT(*) FROM billing_orders WHERE status=?');
                $s->execute([$key]);
                $stats[$key] = (int)$s->fetchColumn();
            }
            $revenue = (int)db()->query("SELECT COALESCE(SUM(total_amount),0) FROM billing_orders WHERE status='paid'")->fetchColumn();
            
            $gatewayEvents = db()->query("SELECT pge.*, bo.invoice_number, bo.user_id
                FROM payment_gateway_events pge
                LEFT JOIN billing_orders bo ON bo.id=pge.billing_order_id
                ORDER BY pge.created_at DESC, pge.id DESC
                LIMIT 30")->fetchAll();
            
            $data = get_defined_vars();
            unset($data['this']);
            return $data;
        }, 'dashboard.admin.billing');
    }

    public function payouts(Request $request, PageResponder $pages): Response
    {
        return $pages->page($request, function (): mixed {
            require_super_admin();
            send_private_page_headers();

            $admin = current_user();
            $schemaReady = payout_schema_ready();

            if ($_SERVER['REQUEST_METHOD'] === 'POST') {
                verify_csrf();
                $action = post('action');
                try {
                    payout_require_schema();

                    if ($action === 'save_settings') {
                        $current = payout_settings();
                        $creatorKey = trim((string)post('iris_creator_key'));
                        $approverKey = trim((string)post('iris_approver_key'));
                        $notificationSecret = trim((string)post('iris_notification_secret'));
                        // Snap keys authenticate payments, never Iris payouts. Reject them
                        // here so the mistake surfaces on save instead of as a bare 401.
                        foreach (['Creator' => $creatorKey, 'Approver' => $approverKey] as $label => $candidate) {
                            if ($candidate !== '' && iris_key_is_snap_key($candidate)) {
                                throw new RuntimeException($label . ' API Key yang Anda isi adalah Snap Key Midtrans (SB-Mid-client/SB-Mid-server), bukan Iris API Key. Snap Key dipakai di halaman Billing & Pembayaran. Iris API Key diambil dari Iris Portal, dan Iris harus diaktifkan lebih dulu oleh Midtrans.');
                            }
                        }
                        $minAmount = max(0, (int)post('min_amount', 0));
                        $maxAmount = max(0, (int)post('max_amount', 0));
                        if ($maxAmount > 0 && $maxAmount < $minAmount) {
                            throw new RuntimeException('Maksimal pencairan tidak boleh lebih kecil dari minimal.');
                        }

                        $stmt = db()->prepare('UPDATE payout_settings SET requests_enabled=?, iris_enabled=?, iris_environment=?, iris_creator_key_enc=?, iris_approver_key_enc=?, iris_notification_secret_enc=?, auto_approve=?, min_amount=?, max_amount=?, daily_limit_amount=?, admin_fee=?, request_instructions=? WHERE id=1');
                        $stmt->execute([
                            (int)post('requests_enabled', 0) === 1 ? 1 : 0,
                            (int)post('iris_enabled', 0) === 1 ? 1 : 0,
                            post('iris_environment', 'sandbox') === 'production' ? 'production' : 'sandbox',
                            ($creatorKey !== '' ? payment_gateway_encrypt($creatorKey) : (string)($current['iris_creator_key_enc'] ?? '')) ?: null,
                            ($approverKey !== '' ? payment_gateway_encrypt($approverKey) : (string)($current['iris_approver_key_enc'] ?? '')) ?: null,
                            ($notificationSecret !== '' ? payment_gateway_encrypt($notificationSecret) : (string)($current['iris_notification_secret_enc'] ?? '')) ?: null,
                            (int)post('auto_approve', 0) === 1 ? 1 : 0,
                            $minAmount,
                            $maxAmount,
                            max(0, (int)post('daily_limit_amount', 0)),
                            max(0, (int)post('admin_fee', 0)),
                            limit_text((string)post('request_instructions'), 2000),
                        ]);
                        activity_log('payout.settings_updated', 'Konfigurasi payout Iris diperbarui.', (int)$admin['id']);
                        flash('success', 'Pengaturan pencairan berhasil disimpan.');
                    }

                    if ($action === 'test_iris') {
                        try {
                            $result = iris_test_connection(payout_settings());
                            db()->prepare('UPDATE payout_settings SET last_test_at=NOW(), last_test_status=?, last_test_message=? WHERE id=1')
                                ->execute(['success', limit_text((string)$result['message'], 500)]);
                            flash('success', $result['message']);
                        } catch (Throwable $testError) {
                            db()->prepare('UPDATE payout_settings SET last_test_at=NOW(), last_test_status=?, last_test_message=? WHERE id=1')
                                ->execute(['failed', limit_text($testError->getMessage(), 500)]);
                            throw $testError;
                        }
                    }

                    if ($action === 'approve_request') {
                        $result = payout_request_approve(
                            (int)post('request_id'),
                            (int)$admin['id'],
                            (string)post('otp'),
                            (string)post('admin_note')
                        );
                        flash('success', $result['message']);
                    }

                    if ($action === 'reject_request') {
                        payout_request_reject((int)post('request_id'), (int)$admin['id'], (string)post('admin_note'));
                        flash('success', 'Pengajuan ditolak dan saldo user dikembalikan.');
                    }

                    if ($action === 'sync_request') {
                        $result = payout_request_sync((int)post('request_id'), 'admin_sync');
                        flash('success', 'Status Iris terbaru: ' . $result['iris_status'] . ' (' . payout_status_label((string)$result['status']) . ').');
                    }

                    if ($action === 'mark_paid') {
                        payout_request_mark_paid((int)post('request_id'), (int)$admin['id'], (string)post('admin_note'));
                        flash('success', 'Pengajuan ditandai sudah ditransfer manual.');
                    }

                    if ($action === 'adjust_balance') {
                        $targetUserId = (int)post('user_id');
                        $amount = (int)post('amount', 0);
                        $note = trim((string)post('note'));
                        if ($amount <= 0) throw new RuntimeException('Nominal penyesuaian harus lebih dari nol.');
                        if ($note === '') throw new RuntimeException('Catatan penyesuaian saldo wajib diisi.');
                        $isDebit = post('direction', 'credit') === 'debit';
                        $newBalance = payout_adjust_balance(
                            $targetUserId,
                            $isDebit ? -$amount : $amount,
                            $isDebit ? 'debit_manual' : 'credit_manual',
                            $note,
                            (int)$admin['id']
                        );
                        activity_log('payout.balance_adjusted', ($isDebit ? 'Pengurangan' : 'Penambahan') . ' saldo ' . format_rupiah($amount) . ' untuk user #' . $targetUserId . '.', (int)$admin['id'], ['amount' => $amount, 'direction' => $isDebit ? 'debit' : 'credit'], 'user', $targetUserId);
                        payout_notify_user($targetUserId, 0, 'Saldo diperbarui', ($isDebit ? 'Saldo dikurangi ' : 'Saldo ditambah ') . format_rupiah($amount) . '. Catatan: ' . $note);
                        flash('success', 'Saldo user diperbarui. Saldo tersedia sekarang ' . format_rupiah($newBalance) . '.');
                    }

                    if ($action === 'toggle_account_block') {
                        $accountId = (int)post('account_id');
                        db()->prepare("UPDATE payout_accounts SET status=IF(status='blocked','unverified','blocked') WHERE id=?")->execute([$accountId]);
                        activity_log('payout.account_toggled', 'Status blokir rekening pencairan #' . $accountId . ' diubah.', (int)$admin['id'], [], 'payout_account', $accountId);
                        flash('success', 'Status rekening diperbarui.');
                    }
                } catch (Throwable $error) {
                    flash('danger', $error->getMessage());
                }
                app_redirect('dashboard/admin/payouts.php');
            }

            $settings = payout_settings();
            $status = trim((string)getv('status', 'all'));
            $allowedStatus = ['all', 'pending_review', 'approved', 'processing', 'completed', 'rejected', 'failed', 'cancelled'];
            if (!in_array($status, $allowedStatus, true)) $status = 'all';

            $stats = ['pending_review' => 0, 'processing' => 0, 'completed' => 0, 'held' => 0, 'available' => 0];
            $requests = [];
            $accounts = [];
            $events = [];
            $users = [];
            $irisBalance = null;
            $irisBalanceError = '';

            if ($schemaReady) {
                $sql = 'SELECT pr.*, u.name AS user_name, u.email AS user_email FROM payout_requests pr JOIN users u ON u.id=pr.user_id';
                $params = [];
                if ($status !== 'all') {
                    $sql .= ' WHERE pr.status=?';
                    $params[] = $status;
                }
                $sql .= ' ORDER BY pr.id DESC LIMIT 200';
                $stmt = db()->prepare($sql);
                $stmt->execute($params);
                $requests = $stmt->fetchAll();

                foreach (['pending_review', 'processing', 'completed'] as $key) {
                    $countStmt = db()->prepare('SELECT COUNT(*) FROM payout_requests WHERE status=?');
                    $countStmt->execute([$key]);
                    $stats[$key] = (int)$countStmt->fetchColumn();
                }
                $stats['held'] = (int)db()->query('SELECT COALESCE(SUM(held_amount),0) FROM payout_balances')->fetchColumn();
                $stats['available'] = (int)db()->query('SELECT COALESCE(SUM(available_amount),0) FROM payout_balances')->fetchColumn();

                $accounts = db()->query('SELECT pa.*, u.name AS user_name, u.email AS user_email FROM payout_accounts pa JOIN users u ON u.id=pa.user_id ORDER BY pa.id DESC LIMIT 100')->fetchAll();
                $events = db()->query('SELECT pe.*, pr.reference_code FROM payout_events pe LEFT JOIN payout_requests pr ON pr.id=pe.payout_request_id ORDER BY pe.id DESC LIMIT 30')->fetchAll();
                $users = db()->query("SELECT u.id, u.name, u.email, COALESCE(pb.available_amount,0) AS available_amount, COALESCE(pb.held_amount,0) AS held_amount
                    FROM users u LEFT JOIN payout_balances pb ON pb.user_id=u.id
                    ORDER BY COALESCE(pb.available_amount,0) DESC, u.name ASC LIMIT 300")->fetchAll();

                if (!empty($settings['iris_configured'])) {
                    try {
                        $irisBalance = iris_balance($settings);
                    } catch (Throwable $balanceError) {
                        $irisBalanceError = $balanceError->getMessage();
                    }
                }
            }

            $data = get_defined_vars();
            unset($data['this']);
            return $data;
        }, 'dashboard.admin.payouts');
    }

    public function branding(Request $request, PageResponder $pages): Response
    {
        return $pages->page($request, function (): mixed {
            require_super_admin();
            send_private_page_headers();
            
            if ($_SERVER['REQUEST_METHOD'] === 'POST') {
                verify_csrf();
                $action = (string)post('action', 'save');
                try {
                    if ($action === 'reset') {
                        update_site_settings([
                            'brand_name'=>APP_BRAND_NAME,'brand_tagline'=>APP_BRAND_TAGLINE,'brand_theme_color'=>APP_THEME_COLOR,
                            'brand_logo'=>APP_BRAND_LOGO,'brand_mark'=>APP_BRAND_MARK,'brand_social_image'=>APP_BRAND_SOCIAL_IMAGE,
                            'brand_email_logo'=>APP_EMAIL_LOGO,'brand_support_whatsapp'=>'','brand_footer_text'=>'',
                        ]);
                        flash('success', 'Branding dikembalikan ke nilai bawaan aplikasi.');
                    } else {
                        $name = trim((string)post('brand_name'));
                        $tagline = trim((string)post('brand_tagline'));
                        $color = strtolower(trim((string)post('brand_theme_color')));
                        $whatsapp = normalize_indonesian_phone((string)post('brand_support_whatsapp'));
                        if ($name === '' || mb_strlen($name) > 80) throw new RuntimeException('Nama brand wajib diisi dan maksimal 80 karakter.');
                        if (mb_strlen($tagline) > 180) throw new RuntimeException('Tagline maksimal 180 karakter.');
                        if (!preg_match('/^#[0-9a-f]{6}$/', $color)) throw new RuntimeException('Warna utama harus memakai format hex 6 digit.');
                        $values = [
                            'brand_name'=>$name,'brand_tagline'=>$tagline,'brand_theme_color'=>$color,
                            'brand_support_whatsapp'=>$whatsapp,'brand_footer_text'=>trim((string)post('brand_footer_text')),
                        ];
                        foreach (['brand_logo','brand_mark','brand_social_image','brand_email_logo'] as $slot) {
                            if (!empty($_FILES[$slot]['name'])) $values[$slot] = upload_brand_asset($_FILES[$slot], $slot);
                        }
                        update_site_settings($values);
                        activity_log('branding.updated', 'Identitas white-label diperbarui.', (int)current_user()['id']);
                        flash('success', 'Branding berhasil disimpan. Refresh halaman publik untuk melihat hasilnya.');
                    }
                } catch (Throwable $error) {
                    flash('danger', $error->getMessage());
                }
                app_redirect('dashboard/admin/branding.php');
            }
            
            $brand = runtime_brand_settings();
            $profile = deployment_profile();
            $checks = [
                ['Logo utama',$profile['logo_ready'],$brand['brand_logo']],['Logo mark',$profile['mark_ready'],$brand['brand_mark']],
                ['Social preview',$profile['social_ready'],$brand['brand_social_image']],['Logo email',$profile['email_logo_ready'],$brand['brand_email_logo']],
                ['BASE_URL',BASE_URL !== '',BASE_URL],['HTTPS',$profile['local'] || $profile['https'],$profile['local']?'Lokal':BASE_URL],
                ['Encryption key',(bool)preg_match('/^[a-f0-9]{64}$/i', APP_ENCRYPTION_KEY),(bool)preg_match('/^[a-f0-9]{64}$/i', APP_ENCRYPTION_KEY)?'Siap':'Belum aman'],
            ];
            $flashes = get_flashes();
            
            $data = get_defined_vars();
            unset($data['this']);
            return $data;
        }, 'dashboard.admin.branding');
    }

    public function demoAccounts(Request $request, PageResponder $pages): Response
    {
        return $pages->page($request, function (): mixed {
            require_super_admin();
            send_private_page_headers();
            
            if (demo_account_role() === 'admin') {
                http_response_code(403);
                finish_response('Akun Admin Demo tidak dapat mengelola kredensial demo.');
            }
            
            if ($_SERVER['REQUEST_METHOD'] === 'POST') {
                verify_csrf();
                if (!DEMO_MODE) {
                    flash('warning', 'DEMO_MODE belum aktif pada .env.');
                } elseif (!DEMO_CONFIG_READY) {
                    flash('danger', 'Password demo minimal 10 karakter dan password Admin/User harus berbeda.');
                } else {
                    $premiumId = db()->query("SELECT id FROM packages WHERE slug='premium' LIMIT 1")->fetchColumn() ?: null;
                    $freeId = db()->query("SELECT id FROM packages WHERE slug='free' LIMIT 1")->fetchColumn() ?: null;
                    $admin = db()->prepare("INSERT INTO users (name,email,email_verified_at,password,password_changed_at,role,status,package_id) VALUES (?,?,NOW(),?,NOW(),'super_admin','active',?) ON DUPLICATE KEY UPDATE email_verified_at=NOW(),password=VALUES(password),password_changed_at=NOW(),role='super_admin',status='active',package_id=VALUES(package_id)");
                    $admin->execute(['Admin Demo', DEMO_ADMIN_EMAIL, password_hash(DEMO_ADMIN_PASSWORD, PASSWORD_DEFAULT), $premiumId]);
                    $user = db()->prepare("INSERT INTO users (name,email,email_verified_at,password,password_changed_at,role,status,package_id) VALUES (?,?,NOW(),?,NOW(),'user','active',?) ON DUPLICATE KEY UPDATE email_verified_at=NOW(),password=VALUES(password),password_changed_at=NOW(),role='user',status='active',package_id=VALUES(package_id)");
                    $user->execute(['User Demo', DEMO_USER_EMAIL, password_hash(DEMO_USER_PASSWORD, PASSWORD_DEFAULT), $freeId]);
                    activity_log('demo.accounts.provisioned', 'Akun demo dibuat atau direset.', (int)current_user()['id']);
                    flash('success', 'Akun User Demo dan Admin Demo berhasil dibuat atau direset sesuai konfigurasi.');
                }
                app_redirect('dashboard/admin/demo-accounts.php');
            }
            
            $data = get_defined_vars();
            unset($data['this']);
            return $data;
        }, 'dashboard.admin.demo-accounts');
    }

    public function landing(Request $request, PageResponder $pages): Response
    {
        return $pages->page($request, function (): mixed {
            require_super_admin();
            ensure_default_site_settings();
            
            if ($_SERVER['REQUEST_METHOD'] === 'POST') {
                verify_csrf();
                update_site_settings([
                    'landing_syari_enabled' => post('landing_syari_enabled', '0') === '1' ? '1' : '0',
                    'landing_syari_eyebrow' => post('landing_syari_eyebrow'),
                    'landing_syari_title' => post('landing_syari_title'),
                    'landing_syari_description' => post('landing_syari_description'),
                    'landing_syari_note' => post('landing_syari_note'),
                    'landing_syari_cta' => post('landing_syari_cta'),
                ]);
                flash('success', 'Pengaturan landing page berhasil disimpan.');
                app_redirect('dashboard/admin/landing.php');
            }
            
            $settings = landing_syari_settings();
            
            $data = get_defined_vars();
            unset($data['this']);
            return $data;
        }, 'dashboard.admin.landing');
    }

    public function packages(Request $request, PageResponder $pages): Response
    {
        return $pages->page($request, function (): mixed {
            require_super_admin();
            ensure_media_schema();
            ensure_package_discount_schema();
            ensure_billing_schema();
            
            if ($_SERVER['REQUEST_METHOD'] === 'POST') {
                verify_csrf();
                $action = post('action');
                if ($action === 'save') {
                    $id = (int)post('id');
                    $slug = slugify(post('slug') ?: post('name'));
                    $price = max(0, (int)post('price'));
                    $discount = normalize_package_discount_input($_POST);
                    $durationType = normalize_duration_type((string)post('duration_type', 'fixed_days'));
                    if ($price <= 0) $durationType = 'lifetime';
                    $durationDays = $durationType === 'fixed_days' ? max(1, (int)post('duration_days', 365)) : 0;
                    $graceDays = $durationType === 'wedding_date' ? max(0, min(365, (int)post('grace_days', 30))) : 0;
            
                    if ($id) {
                        $stmt = db()->prepare('UPDATE packages SET name=?, slug=?, price=?, discount_type=?, discount_value=?, discount_label=?, discount_start_at=?, discount_end_at=?, duration_type=?, duration_days=?, grace_days=?, description=?, max_weddings=?, max_gallery=?, max_storage_mb=?, max_upload_mb=?, allow_music=?, allow_gift=?, allow_custom_slug=?, allow_premium_assets=?, status=?, sort_order=? WHERE id=?');
                        $stmt->execute([
                            post('name'),
                            $slug,
                            $price,
                            $discount['discount_type'],
                            $discount['discount_value'],
                            $discount['discount_label'],
                            $discount['discount_start_at'],
                            $discount['discount_end_at'],
                            $durationType,
                            $durationDays,
                            $graceDays,
                            post('description'),
                            (int)post('max_weddings'),
                            max(0, (int)post('max_gallery')),
                            max(1, (int)post('max_storage_mb', 25)),
                            max(1, (int)post('max_upload_mb', 8)),
                            (int)post('allow_music', 0),
                            (int)post('allow_gift', 0),
                            (int)post('allow_custom_slug', 0),
                            (int)post('allow_premium_assets', 0),
                            in_array(post('status', 'active'), ['active', 'inactive'], true) ? post('status', 'active') : 'active',
                            (int)post('sort_order', 0),
                            $id,
                        ]);
                    } else {
                        $slug = make_unique_slug('packages', $slug);
                        $stmt = db()->prepare('INSERT INTO packages (name,slug,price,discount_type,discount_value,discount_label,discount_start_at,discount_end_at,duration_type,duration_days,grace_days,description,max_weddings,max_gallery,max_storage_mb,max_upload_mb,allow_music,allow_gift,allow_custom_slug,allow_premium_assets,status,sort_order) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)');
                        $stmt->execute([
                            post('name'),
                            $slug,
                            $price,
                            $discount['discount_type'],
                            $discount['discount_value'],
                            $discount['discount_label'],
                            $discount['discount_start_at'],
                            $discount['discount_end_at'],
                            $durationType,
                            $durationDays,
                            $graceDays,
                            post('description'),
                            (int)post('max_weddings'),
                            max(0, (int)post('max_gallery')),
                            max(1, (int)post('max_storage_mb', 25)),
                            max(1, (int)post('max_upload_mb', 8)),
                            (int)post('allow_music', 0),
                            (int)post('allow_gift', 0),
                            (int)post('allow_custom_slug', 0),
                            (int)post('allow_premium_assets', 0),
                            in_array(post('status', 'active'), ['active', 'inactive'], true) ? post('status', 'active') : 'active',
                            (int)post('sort_order', 0),
                        ]);
                    }
                    activity_log('admin.package.saved', 'Paket dan capability diperbarui.', (int)current_user()['id'], ['package_id' => $id ?: (int)db()->lastInsertId(), 'allow_premium_assets' => (int)post('allow_premium_assets', 0)], 'package', $id ?: null);
                    flash('success', 'Paket, diskon, capability, dan model masa aktif berhasil disimpan.');
                }
                app_redirect('dashboard/admin/packages.php');
            }
            
            $packages = db()->query('SELECT * FROM packages ORDER BY sort_order ASC, price ASC')->fetchAll();
            $activePackages = array_values(array_filter($packages, fn($p) => ($p['status'] ?? '') === 'active'));
            $totalPackages = count($packages);
            $freePackages = count(array_filter($packages, fn($p) => (int)($p['price'] ?? 0) <= 0));
            $premiumPackages = count(array_filter($packages, fn($p) => (int)($p['price'] ?? 0) > 0));
            $activeDiscounts = count(array_filter($packages, fn($p) => package_discount_details($p)['active']));
            $maxStorage = 0;
            foreach ($packages as $pkg) {
                $maxStorage = max($maxStorage, (int)($pkg['max_storage_mb'] ?? 0));
            }
            
            $featurePill = static function(string $label, string $value): string {
                return '<span class="package-mini-pill"><small>' . e($label) . '</small><strong>' . e($value) . '</strong></span>';
            };
            
            $featureList = static function(array $p): array {
                return [
                    ((int)$p['allow_music']) ? 'Musik aktif' : 'Tanpa musik',
                    ((int)$p['allow_gift']) ? 'Amplop digital' : 'Tanpa amplop',
                    ((int)$p['allow_custom_slug']) ? 'Custom link' : 'Slug standar',
                    !empty($p['allow_premium_assets']) ? 'Tema & template premium' : 'Aset gratis',
                ];
            };
            
            $datetimeValue = static function($value): string {
                return $value ? date('Y-m-d\TH:i', strtotime((string)$value)) : '';
            };
            
            $data = get_defined_vars();
            unset($data['this']);
            return $data;
        }, 'dashboard.admin.packages');
    }

    public function systemCheck(Request $request, PageResponder $pages): Response
    {
        return $pages->page($request, function (): mixed {
            require_super_admin();
            
            function ini_bytes(string $value): int
            {
                $value = trim($value);
                if ($value === '') return 0;
                $unit = strtolower(substr($value, -1));
                $number = (float)$value;
                if ($unit === 'g') $number *= 1024;
                if (in_array($unit, ['g', 'm'], true)) $number *= 1024;
                if (in_array($unit, ['g', 'm', 'k'], true)) $number *= 1024;
                return (int)$number;
            }
            
            $schemaError = null;
            $gatewaySettings = [];
            try {
                $gatewaySettings = payment_gateway_settings();
            } catch (Throwable $error) {
                $schemaError = $error->getMessage();
            }
            $productionSchemaReady = runtime_column_exists('packages', 'allow_premium_assets')
                && runtime_column_exists('weddings', 'access_mode')
                && runtime_column_exists('activity_logs', 'metadata_json');
            $rateLimitReady = false;
            try {
                $rateLimitReady = (bool)db()->query("SHOW TABLES LIKE 'security_rate_limits'")->fetchColumn();
            } catch (Throwable $ignored) {}
            $environmentConfigured = (string) config('app.key') !== '' && BASE_URL !== '';
            $encryptionKey = (string)APP_ENCRYPTION_KEY;
            $weakKey = !preg_match('/^[a-f0-9]{64}$/i', $encryptionKey) || str_contains(strtoupper($encryptionKey), 'PASTE_RANDOM');
            $accountRecoveryReady = account_recovery_schema_ready();
            
            $uploadRoot = media_upload_root();
            if (!is_dir($uploadRoot)) @mkdir($uploadRoot, 0755, true);
            $checks = [
                ['label' => 'PHP Version', 'ok' => version_compare(PHP_VERSION, '8.0.0', '>='), 'value' => PHP_VERSION, 'note' => 'Minimal PHP 8.0; direkomendasikan PHP 8.1+.'],
                ['label' => 'PDO MySQL', 'ok' => extension_loaded('pdo_mysql'), 'value' => extension_loaded('pdo_mysql') ? 'Aktif' : 'Tidak aktif', 'note' => 'Wajib untuk koneksi MySQL.'],
                ['label' => 'Fileinfo', 'ok' => extension_loaded('fileinfo'), 'value' => extension_loaded('fileinfo') ? 'Aktif' : 'Tidak aktif', 'note' => 'Wajib untuk validasi MIME upload.'],
                ['label' => 'GD Image', 'ok' => extension_loaded('gd'), 'value' => extension_loaded('gd') ? 'Aktif' : 'Tidak aktif', 'note' => 'Opsional, tetapi diperlukan untuk optimasi dan resize gambar.'],
                ['label' => 'PHP cURL', 'ok' => extension_loaded('curl'), 'value' => extension_loaded('curl') ? 'Aktif' : 'Tidak aktif', 'note' => 'Wajib untuk koneksi Midtrans dan payment gateway.'],
                ['label' => 'OpenSSL', 'ok' => extension_loaded('openssl'), 'value' => extension_loaded('openssl') ? 'Aktif' : 'Tidak aktif', 'note' => 'Wajib untuk enkripsi Server Key payment gateway.'],
                ['label' => 'Password Reset Schema', 'ok' => $accountRecoveryReady, 'value' => $accountRecoveryReady ? 'Siap' : 'Upgrade diperlukan', 'note' => 'Menyiapkan token reset password sekali pakai tanpa mewajibkan verifikasi email.'],
                ['label' => 'Application Environment', 'ok' => APP_ENV !== 'production' || !APP_DEBUG, 'value' => strtoupper(APP_ENV) . (APP_DEBUG ? ' / DEBUG' : ''), 'note' => 'Production wajib memakai APP_DEBUG=false.'],
                ['label' => 'Demo Configuration', 'ok' => !DEMO_MODE || DEMO_CONFIG_READY, 'value' => DEMO_MODE ? (DEMO_CONFIG_READY ? 'Demo siap' : 'Perlu diperbaiki') : 'Nonaktif', 'note' => DEMO_MODE ? 'Gunakan email non-example.com dan password demo unik, bukan placeholder.' : 'Aman untuk paket pembeli normal.'],
                ['label' => 'Environment Config', 'ok' => $environmentConfigured, 'value' => $environmentConfigured ? '.env / server environment' : 'Belum lengkap', 'note' => 'Simpan credential pada .env atau environment server dan jangan masukkan ke repository.'],
                ['label' => 'Encryption Key', 'ok' => !$weakKey, 'value' => !$weakKey ? 'Kuat' : 'Perlu diganti', 'note' => 'Gunakan APP_ENCRYPTION_KEY acak 64 karakter hex (32 byte) dan jangan diubah setelah data terenkripsi disimpan.'],
                ['label' => 'HTTPS Production', 'ok' => APP_ENV !== 'production' || str_starts_with(BASE_URL, 'https://'), 'value' => str_starts_with(BASE_URL, 'https://') ? 'HTTPS' : 'HTTP', 'note' => 'Hosting produksi wajib menggunakan HTTPS.'],
                ['label' => 'Security Migration v5.8', 'ok' => $productionSchemaReady, 'value' => $productionSchemaReady ? 'Siap' : 'Upgrade diperlukan', 'note' => 'Jalankan Upgrade Sistem untuk entitlement, privasi, dan audit log.'],
                ['label' => 'Database Rate Limit', 'ok' => $rateLimitReady, 'value' => $rateLimitReady ? 'Aktif' : 'Belum siap', 'note' => 'Melindungi login, registrasi, dan PIN dari brute force lintas sesi.'],
                ['label' => 'Gateway Environment', 'ok' => empty($gatewaySettings) || ($gatewaySettings['midtrans_environment'] ?? 'sandbox') !== 'production' || stripos(BASE_URL, 'https://') === 0, 'value' => strtoupper((string)($gatewaySettings['midtrans_environment'] ?? 'sandbox')), 'note' => (($gatewaySettings['midtrans_environment'] ?? 'sandbox') === 'production') ? 'Production wajib menggunakan BASE_URL HTTPS.' : 'Sandbox aman untuk pengujian lokal.'],
                ['label' => 'File Uploads', 'ok' => filter_var(ini_get('file_uploads'), FILTER_VALIDATE_BOOLEAN), 'value' => ini_get('file_uploads') ?: 'Off', 'note' => 'Harus On.'],
                ['label' => 'upload_max_filesize', 'ok' => ini_bytes((string)ini_get('upload_max_filesize')) >= 8 * 1024 * 1024, 'value' => ini_get('upload_max_filesize') ?: '-', 'note' => 'Minimal 8M; gunakan 20M untuk paket Premium default.'],
                ['label' => 'post_max_size', 'ok' => ini_bytes((string)ini_get('post_max_size')) >= 20 * 1024 * 1024, 'value' => ini_get('post_max_size') ?: '-', 'note' => 'Harus lebih besar dari total file sekali upload.'],
                ['label' => 'Folder uploads', 'ok' => is_dir($uploadRoot) && is_writable($uploadRoot), 'value' => is_writable($uploadRoot) ? 'Writable' : 'Tidak writable', 'note' => $uploadRoot],
                ['label' => 'Schema platform', 'ok' => $schemaError === null && $productionSchemaReady, 'value' => $schemaError === null ? 'Siap' : 'Gagal', 'note' => $schemaError ?: 'Schema platform dan security v5.9 tersedia tanpa menjalankan DDL pada request normal.'],
            ];
            $passed = count(array_filter($checks, static fn(array $check): bool => $check['ok']));
            
            $data = get_defined_vars();
            unset($data['this']);
            return $data;
        }, 'dashboard.admin.system-check');
    }

    public function components(Request $request, PageResponder $pages): Response
    {
        return $pages->page($request, function (): mixed {
            require_super_admin();
            if (!builder_components_schema_ready()) {
                flash('danger', 'Schema Studio Komponen belum tersedia. Jalankan php artisan migrate.');
                app_redirect('dashboard/admin/upgrades.php');
            }

            $user = current_user();
            $invitationTypes = invitation_type_catalog();
            $componentRenderers = (array)config('invitation-builder.component_renderers', []);
            $entryAnimations = (array)config('invitation-builder.entry_animations', []);
            $borderStyles = (array)config('invitation-builder.border_styles', []);
            $borderAnimations = (array)config('invitation-builder.border_animations', []);
            $editId = (int)($_GET['edit'] ?? 0);
            $editing = $editId ? find_builder_component($editId) : null;

            if ($_SERVER['REQUEST_METHOD'] === 'POST') {
                verify_csrf();
                $action = (string)post('action', 'save');
                $id = (int)post('id');
                if ($action === 'toggle') {
                    $component = find_builder_component($id);
                    if ($component) {
                        $status = $component['status'] === 'active' ? 'inactive' : 'active';
                        db()->prepare('UPDATE builder_components SET status=?,updated_at=NOW() WHERE id=?')->execute([$status, $id]);
                        activity_log('builder_component.status', 'Status komponen builder diubah.', (int)$user['id'], ['status' => $status], 'builder_component', $id);
                        flash('success', $status === 'active' ? 'Komponen diaktifkan.' : 'Komponen diarsipkan. Undangan lama tetap aman.');
                    }
                    app_redirect('dashboard/admin/components.php');
                }

                $current = $id ? find_builder_component($id) : null;
                $name = limit_text(trim(post('name')), 140);
                $category = normalize_invitation_type((string)post('category', 'general'));
                $renderer = (string)post('renderer', 'content');
                if (!array_key_exists($renderer, $componentRenderers)) $renderer = 'content';
                $icon = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', (string)post('icon', 'EL')) ?: 'EL');
                $icon = substr($icon, 0, 8);
                $status = in_array(post('status', 'active'), ['active', 'inactive'], true) ? post('status') : 'active';
                $animation = array_key_exists(post('animation'), $entryAnimations) ? post('animation') : 'fade-up';
                $borderStyle = array_key_exists(post('border_style'), $borderStyles) ? post('border_style') : 'none';
                $borderAnimation = array_key_exists(post('border_animation'), $borderAnimations) ? post('border_animation') : 'none';
                if ($name === '') {
                    flash('danger', 'Nama komponen wajib diisi.');
                } else {
                    $contentJson = json_encode([
                        'title' => limit_text(trim(post('content_title')), 300),
                        'subtitle' => limit_text(trim(post('content_subtitle')), 600),
                        'body' => limit_text(trim(post('content_body')), 6000),
                        'button_label' => limit_text(trim(post('button_label')), 120),
                        'button_url' => safe_public_url(trim(post('button_url')), true),
                    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                    $styleJson = json_encode([
                        'backgroundColor' => preg_match('/^#[0-9a-fA-F]{6}$/', post('background_color')) ? post('background_color') : '#ffffff',
                        'textColor' => preg_match('/^#[0-9a-fA-F]{6}$/', post('text_color')) ? post('text_color') : '#2f251d',
                        'accentColor' => preg_match('/^#[0-9a-fA-F]{6}$/', post('accent_color')) ? post('accent_color') : '#b68b2d',
                        'alignment' => 'center',
                        'animation' => $animation,
                        'borderStyle' => $borderStyle,
                        'borderColor' => preg_match('/^#[0-9a-fA-F]{6}$/', post('border_color')) ? post('border_color') : '#b68b2d',
                        'borderWidth' => max(1, min(12, (int)post('border_width', 2))),
                        'borderRadius' => max(0, min(80, (int)post('border_radius', 0))),
                        'borderAnimation' => $borderAnimation,
                        'borderInset' => max(0, min(60, (int)post('border_inset', 18))),
                    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                    if ($current) {
                        $stmt = db()->prepare('UPDATE builder_components SET name=?,category=?,renderer=?,icon=?,description=?,default_content_json=?,default_style_json=?,is_premium=?,status=?,sort_order=?,updated_at=NOW() WHERE id=?');
                        $stmt->execute([$name, $category, $renderer, $icon, limit_text(trim(post('description')), 1000), $contentJson, $styleJson, (int)post('is_premium', 0), $status, (int)post('sort_order', 100), $id]);
                        flash('success', 'Komponen berhasil diperbarui dan langsung tersedia di builder.');
                    } else {
                        $key = builder_component_make_key($name);
                        $stmt = db()->prepare('INSERT INTO builder_components (created_by,component_key,name,category,renderer,icon,description,default_content_json,default_style_json,is_premium,status,sort_order,created_at,updated_at) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,NOW(),NOW())');
                        $stmt->execute([(int)$user['id'], $key, $name, $category, $renderer, $icon, limit_text(trim(post('description')), 1000), $contentJson, $styleJson, (int)post('is_premium', 0), $status, (int)post('sort_order', 100)]);
                        $id = (int)db()->lastInsertId();
                        flash('success', 'Komponen baru berhasil dibuat.');
                    }
                    activity_log('builder_component.saved', 'Komponen reusable disimpan.', (int)$user['id'], ['category' => $category, 'renderer' => $renderer], 'builder_component', $id);
                    app_redirect('dashboard/admin/components.php');
                }
            }

            $components = get_builder_components(false);
            $data = get_defined_vars();
            unset($data['this']);
            return $data;
        }, 'dashboard.admin.components');
    }
    public function templates(Request $request, PageResponder $pages): Response
    {
        return $pages->page($request, function (): mixed {
            require_super_admin();
            ensure_template_library_schema();
            ensure_template_media_schema();
            $user = current_user();

            if ($_SERVER['REQUEST_METHOD'] === 'POST') {
                verify_csrf();
                demo_guard_protected_mutation();
                $action = (string)post('action', 'create');
                $id = (int)post('id');

                if ($action === 'create') {
                    $definitions = default_wedding_blocks();
                    $starterTypes = ['cover', 'intro', 'couple', 'events', 'gallery', 'footer'];
                    $starterBlocks = [];
                    foreach ($starterTypes as $type) {
                        if (!isset($definitions[$type])) continue;
                        $starterBlocks[] = [
                            'uid' => visual_block_uid(),
                            'type' => $type,
                            'visible' => true,
                            'content' => $definitions[$type]['content'],
                            'style' => $definitions[$type]['style'],
                        ];
                    }
                    $starterBlocks[0]['content']['title'] = '{judul_acara}';
                    $starterBlocks[0]['content']['subtitle'] = 'Kami mengundang Anda untuk hadir';
                    $starterBlocks[1]['content']['body'] = 'Merupakan kehormatan bagi kami apabila Anda berkenan hadir pada acara ini.';
                    $starterBlocks[2]['content']['subtitle'] = '{nama_utama} & {nama_pendamping}';

                    // A blank draft used to render flat -- solid background, no
                    // motion, no ornament -- until someone opened the Studio and
                    // dressed it up by hand. Start every new template with the
                    // same tasteful "general" motion package the Studio itself
                    // offers as a one-click preset, so it already feels alive.
                    $preset = builder_motion_presets()['general'] ?? [];
                    $decorationCategories = ['Minimal', 'Geometris', 'Botanical', 'Klasik', 'Alam'];
                    $decorationChoices = array_values(array_filter(
                        builder_decoration_catalog(),
                        static fn(array $asset): bool => in_array((string)($asset['category_label'] ?? ''), $decorationCategories, true)
                    ));
                    $starterBlocks[0]['style']['loaderStyle'] = $preset['loaderStyle'] ?? 'monogram';
                    $starterBlocks[0]['style']['loaderText'] = 'Menyiapkan undangan';
                    $starterBlocks[0]['style']['ambientEffect'] = $preset['ambientEffect'] ?? 'sparkles';
                    $starterBlocks[0]['style']['navigationStyle'] = $preset['navigationStyle'] ?? 'dock';
                    $starterBlocks[0]['style']['musicStyle'] = $preset['musicStyle'] ?? 'disc';
                    $starterBlocks[0]['style']['cinematicParallax'] = $preset['cinematicParallax'] ?? 12;
                    $starterBlocks[0]['style']['opening'] = ['preset' => 'opening-83', 'duration' => 1.3, 'opacity' => 1, 'fit' => 'cover'];
                    if ($decorationChoices) {
                        shuffle($decorationChoices);
                        $decorations = [];
                        foreach (array_slice($decorationChoices, 0, 2) as $index => $asset) {
                            $right = $index === 1;
                            $decorations[] = [
                                'id' => 'starter-decor-' . $index, 'name' => (string)$asset['name'], 'src' => (string)$asset['url'],
                                'x' => $right ? 95 : 5, 'y' => 92, 'width' => 18, 'opacity' => 0.6,
                                'rotation' => $right ? 2 : -2, 'flipX' => $right, 'flipY' => false,
                                'animation' => $preset['decoration'] ?? 'float', 'duration' => 8, 'zIndex' => 3,
                                'effect' => 'soft', 'blendMode' => 'normal', 'shadow' => 1,
                            ];
                        }
                        $starterBlocks[0]['style']['decorations'] = $decorations;
                    }
                    foreach ($starterBlocks as $index => $block) {
                        $starterBlocks[$index]['style']['cinematicDelay'] = min(0.3, $index * 0.045);
                        if (($block['type'] ?? '') === 'gallery') $starterBlocks[$index]['style']['cinematicParallax'] = 10;
                    }

                    $starterBlocks = normalize_visual_blocks($starterBlocks);
                    $name = 'Template Baru ' . date('d M H.i');
                    $slug = make_unique_slug('wedding_templates', $name);
                    $stmt = db()->prepare('INSERT INTO wedding_templates (theme_id,created_by,name,slug,category,event_type,description,preview_image,primary_color,secondary_color,blocks_json,is_premium,status,sort_order) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?)');
                    $stmt->execute([
                        null, (int)$user['id'], $name, $slug, 'general', 'general',
                        'Layout fleksibel untuk berbagai jenis undangan.', '', '#a97822', '#f4f6f7',
                        json_encode($starterBlocks, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                        0, 'inactive', 100,
                    ]);
                    $templateId = (int)db()->lastInsertId();
                    activity_log('template.created', 'Draft template baru dibuat.', (int)$user['id'], [], 'wedding_template', $templateId);
                    app_redirect('dashboard/admin/template-studio.php?id=' . $templateId);
                }

                $template = $id > 0 ? find_wedding_template($id) : null;
                if (!$template) {
                    flash('danger', 'Template tidak ditemukan.');
                    app_redirect('dashboard/admin/templates.php');
                }

                if ($action === 'duplicate') {
                    $name = limit_text((string)$template['name'] . ' Salinan', 140);
                    $slug = make_unique_slug('wedding_templates', $name);
                    $stmt = db()->prepare('INSERT INTO wedding_templates (theme_id,created_by,name,slug,category,event_type,description,preview_image,primary_color,secondary_color,blocks_json,is_premium,status,sort_order) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?)');
                    $stmt->execute([
                        $template['theme_id'] ?: null, (int)$user['id'], $name, $slug, $template['category'],
                        $template['event_type'] ?? 'general', $template['description'], $template['preview_image'],
                        $template['primary_color'], $template['secondary_color'], $template['blocks_json'],
                        (int)$template['is_premium'], 'inactive', (int)$template['sort_order'] + 1,
                    ]);
                    $copyId = (int)db()->lastInsertId();
                    activity_log('template.duplicated', 'Template diduplikasi sebagai draft.', (int)$user['id'], ['source_id' => $id], 'wedding_template', $copyId);
                    app_redirect('dashboard/admin/template-studio.php?id=' . $copyId);
                }

                if ($action === 'toggle') {
                    $status = ($template['status'] ?? 'inactive') === 'active' ? 'inactive' : 'active';
                    if ($status === 'active') {
                        $duplicate = find_active_template_visual_duplicate($id, $template['blocks'] ?? (string)$template['blocks_json']);
                        if ($duplicate) {
                            flash('danger', 'Template belum dapat diterbitkan karena isinya identik dengan "' . $duplicate['name'] . '". Ubah susunan atau desainnya terlebih dahulu.');
                            app_redirect('dashboard/admin/template-studio.php?id=' . $id);
                        }
                    }
                    db()->prepare('UPDATE wedding_templates SET status=?,updated_at=NOW() WHERE id=?')->execute([$status, $id]);
                    activity_log('template.status', 'Status katalog template diubah.', (int)$user['id'], ['status' => $status], 'wedding_template', $id);
                    flash('success', $status === 'active' ? 'Template diterbitkan ke katalog.' : 'Template ditarik dari katalog dan tetap tersimpan sebagai draft.');
                    app_redirect('dashboard/admin/templates.php');
                }

                if ($action === 'delete') {
                    db()->prepare('DELETE FROM wedding_templates WHERE id=?')->execute([$id]);
                    activity_log('template.deleted', 'Template dihapus.', (int)$user['id'], [], 'wedding_template', $id);
                    flash('success', 'Template berhasil dihapus.');
                    app_redirect('dashboard/admin/templates.php');
                }
            }

            $templateCatalog = paginate_wedding_template_catalog(false, $_GET, 12);
            $templates = $templateCatalog['items'];
            $invitationTypes = invitation_type_catalog();
            $data = get_defined_vars();
            unset($data['this']);
            return $data;
        }, 'dashboard.admin.templates');
    }

    public function templateStudio(Request $request, PageResponder $pages): Response
    {
        return $pages->page($request, function (): mixed {
            require_super_admin();
            ensure_template_library_schema();
            ensure_template_media_schema();
            $id = (int)getv('id');
            $template = find_wedding_template($id);
            if (!$template) {
                flash('danger', 'Template tidak ditemukan.');
                app_redirect('dashboard/admin/templates.php');
            }

            $blockDefinitions = default_wedding_blocks();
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
            $builderBlocks = array_map(static fn(array $block): array => [
                'uid' => $block['uid'],
                'type' => $block['type'],
                'visible' => (bool)$block['visible'],
                'content' => $block['content'],
                'style' => $block['style'],
            ], $template['blocks']);
            $builderBasic = [
                'name' => $template['name'],
                'slug' => $template['slug'],
                'event_type' => normalize_invitation_type((string)($template['event_type'] ?? 'general')),
                'category' => $template['category'],
                'description' => $template['description'],
                'theme_id' => (int)($template['theme_id'] ?? 0),
                'primary_color' => $template['primary_color'],
                'secondary_color' => $template['secondary_color'],
                'preview_image' => $template['preview_image'],
                'is_premium' => (int)$template['is_premium'],
                'status' => $template['status'],
                'sort_order' => (int)$template['sort_order'],
            ];
            $themes = db()->query("SELECT id,name FROM themes WHERE status='active' ORDER BY is_premium ASC,name ASC")->fetchAll();
            $invitationTypes = invitation_type_catalog();
            $mediaImages = get_template_media($id, 'image');
            $mediaOpenings = get_template_media($id, 'video');
            $decorationCatalog = builder_decoration_catalog();
            $builderPreviewUrl = base_url('dashboard/admin/template-preview.php?id=' . $id . '&embed=1&builder=1');
            $exactPreviewUrl = base_url('dashboard/admin/template-preview.php?id=' . $id);
            $typeConfig = $invitationTypes[$builderBasic['event_type']];
            $sampleInvitation = [
                'title' => (string)($typeConfig['default_title'] ?? $template['name']),
                'invitation_type' => $builderBasic['event_type'],
                'bride_name' => (string)($typeConfig['sample_primary'] ?? 'Nama Utama'),
                'groom_name' => (string)($typeConfig['sample_secondary'] ?? ''),
                'bride_nickname' => (string)($typeConfig['sample_primary'] ?? 'Nama Utama'),
                'groom_nickname' => (string)($typeConfig['sample_secondary'] ?? ''),
            ];
            $initialPayload = [
                'mode' => 'template',
                'templateId' => $id,
                'csrfToken' => app_csrf_token(),
                'saveUrl' => base_url('api/template-autosave.php'),
                'mediaUploadUrl' => base_url('api/template-media-upload.php'),
                'previewUrl' => $builderPreviewUrl,
                'openPreviewUrl' => $exactPreviewUrl,
                'exactPreviewUrl' => $exactPreviewUrl,
                'blocks' => $builderBlocks,
                'definitions' => $builderDefinitions,
                'basic' => $builderBasic,
                'templateTokens' => invitation_template_token_map($sampleInvitation),
            ];

            $data = get_defined_vars();
            unset($data['this']);
            return $data;
        }, 'dashboard.admin.template-studio');
    }

    public function templatePreview(Request $request, PageResponder $pages): Response
    {
        return $pages->page($request, function (): mixed {
            require_super_admin();
            ensure_template_library_schema();
            $template = find_wedding_template((int)getv('id'));
            if (!$template) {
                http_response_code(404);
                finish_response('Template tidak ditemukan.');
            }
            $isBuilder = (string)getv('builder') === '1';
            $isThumbnail = (string)getv('thumbnail') === '1';
            $eventType = normalize_invitation_type((string)($template['event_type'] ?? 'general'));
            $typeConfig = invitation_type_catalog()[$eventType];
            $samplePrimary = trim((string)($typeConfig['sample_primary'] ?? 'Nama Acara')) ?: 'Nama Acara';
            $sampleSecondary = trim((string)($typeConfig['sample_secondary'] ?? ''));
            $sampleInvitation = [
                'title' => (string)($typeConfig['default_title'] ?? $template['name']),
                'invitation_type' => $eventType,
                'invitation_meta' => json_encode(['primary_name' => $samplePrimary, 'secondary_name' => $sampleSecondary], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                'bride_name' => $samplePrimary,
                'groom_name' => $sampleSecondary,
                'bride_nickname' => $samplePrimary,
                'groom_nickname' => $sampleSecondary,
            ];
            $invitationProfile = invitation_profile($sampleInvitation);
            $definitions = default_wedding_blocks();
            $blocks = $isBuilder
                ? $template['blocks']
                : array_values(array_filter($template['blocks'], static fn(array $block): bool => !empty($block['visible'])));
            $previewImage = safe_public_url((string)($template['preview_image'] ?? ''), true) ?: fallback_cover((string)($template['event_type'] ?? 'wedding'));
            $previewDate = date('Y-m-d', strtotime('+60 days'));
            $data = get_defined_vars();
            unset($data['this']);
            return $data;
        }, 'public.template-preview');
    }
    public function themes(Request $request, PageResponder $pages): Response
    {
        return $pages->page($request, function (): mixed {
            require_super_admin();
            
            if ($_SERVER['REQUEST_METHOD'] === 'POST') {
                verify_csrf();
                $slug = make_unique_slug('themes', post('slug') ?: post('name'));
                $stmt = db()->prepare('INSERT INTO themes (name,slug,description,preview_image,primary_color,secondary_color,is_premium,status) VALUES (?,?,?,?,?,?,?,?)');
                $stmt->execute([post('name'), $slug, post('description'), post('preview_image'), post('primary_color','#b68b2d'), post('secondary_color','#fff7e6'), (int)post('is_premium',0), post('status','active')]);
                flash('success', 'Tema berhasil ditambahkan.');
                app_redirect('dashboard/admin/themes.php');
            }
            
            $themes = db()->query('SELECT * FROM themes ORDER BY created_at DESC')->fetchAll();
            
            $data = get_defined_vars();
            unset($data['this']);
            return $data;
        }, 'dashboard.admin.themes');
    }

    public function upgrades(Request $request, PageResponder $pages): Response
    {
        return $pages->page($request, function (): mixed {
            require_super_admin();
            
            $user = current_user();
            upgrade_manager_bootstrap();
            
            if ($_SERVER['REQUEST_METHOD'] === 'POST') {
                verify_csrf();
                $action = post('action');
                try {
                    if ($action === 'run_pending') {
                        $result = run_database_upgrades((int)$user['id'], false);
                        flash('success', 'Upgrade database selesai. ' . $result['applied'] . ' migrasi diterapkan dan ' . $result['skipped'] . ' dilewati.');
                    } elseif ($action === 'repair_all') {
                        $result = run_database_upgrades((int)$user['id'], true);
                        flash('success', 'Pemeriksaan dan perbaikan database selesai. Semua komponen dinyatakan sehat.');
                    }
                } catch (Throwable $e) {
                    flash('danger', $e->getMessage());
                }
                app_redirect('dashboard/admin/upgrades.php');
            }
            
            $states = upgrade_migration_states();
            $health = upgrade_database_health_report();
            $runs = upgrade_recent_runs(12);
            $pendingCount = count(array_filter($states, static fn($state) => $state['status'] !== 'ready'));
            $readyCount = count($states) - $pendingCount;
            
            $data = get_defined_vars();
            unset($data['this']);
            return $data;
        }, 'dashboard.admin.upgrades');
    }

    public function users(Request $request, PageResponder $pages): Response
    {
        return $pages->page($request, function (): mixed {
            require_super_admin();
            ensure_billing_schema();
            
            if ($_SERVER['REQUEST_METHOD'] === 'POST') {
                verify_csrf();
                $action = (string)post('action', 'update_user');
                $id = (int)post('id');
            
            
                $role = in_array(post('role'), ['user', 'super_admin'], true) ? post('role') : 'user';
                $status = in_array(post('status'), ['active', 'pending', 'suspended'], true) ? post('status') : 'pending';
                $packageId = (int)post('package_id');
                $package = null;
                if ($packageId > 0) {
                    $checkPackage = db()->prepare('SELECT * FROM packages WHERE id=? LIMIT 1');
                    $checkPackage->execute([$packageId]);
                    $package = $checkPackage->fetch() ?: null;
                    if (!$package) $packageId = 0;
                }
                if ($id !== (int)current_user()['id']) {
                    try {
                        $currentStmt = db()->prepare('SELECT id, package_id, role, status FROM users WHERE id=? LIMIT 1');
                        $currentStmt->execute([$id]);
                        $targetUser = $currentStmt->fetch();
                        if (!$targetUser) throw new RuntimeException('User tidak ditemukan.');
                        $currentPackageId = (int)$targetUser['package_id'];
                        $removingActiveAdmin = $targetUser['role'] === 'super_admin' && $targetUser['status'] === 'active'
                            && ($role !== 'super_admin' || $status !== 'active');
                        if ($removingActiveAdmin) {
                            $activeAdminCount = (int)db()->query("SELECT COUNT(*) FROM users WHERE role='super_admin' AND status='active'")->fetchColumn();
                            if ($activeAdminCount <= 1) throw new RuntimeException('Super Admin aktif terakhir tidak boleh didemosi atau dinonaktifkan.');
                        }
                        $startedAt = null;
                        $expiresAt = null;
            
                        if ($package && $currentPackageId !== $packageId) {
                            $durationType = normalize_duration_type((string)($package['duration_type'] ?? 'fixed_days'));
                            $startedAt = date('Y-m-d H:i:s');
                            if ($durationType === 'fixed_days') {
                                $expiresAt = date('Y-m-d H:i:s', strtotime('+' . max(1, (int)$package['duration_days']) . ' days'));
                            } elseif ($durationType === 'wedding_date') {
                                $dateStmt = db()->prepare('SELECT MAX(we.event_date) FROM wedding_events we JOIN weddings w ON w.id=we.wedding_id WHERE w.user_id=? AND we.event_date>=CURRENT_DATE');
                                $dateStmt->execute([$id]);
                                $targetDate = $dateStmt->fetchColumn();
                                if (!$targetDate) throw new RuntimeException('Paket berbasis tanggal acara memerlukan Data Acara yang masih akan datang.');
                                $expiresAt = date('Y-m-d H:i:s', strtotime((string)$targetDate . ' 23:59:59 +' . max(0, (int)$package['grace_days']) . ' days'));
                            }
                        } elseif ($packageId === 0) {
                            $startedAt = null;
                            $expiresAt = null;
                        } else {
                            $existing = db()->prepare('SELECT package_started_at, package_expires_at FROM users WHERE id=? LIMIT 1');
                            $existing->execute([$id]);
                            $subscription = $existing->fetch() ?: [];
                            $startedAt = $subscription['package_started_at'] ?? null;
                            $expiresAt = $subscription['package_expires_at'] ?? null;
                        }
            
                        $stmt = db()->prepare('UPDATE users SET status=?, role=?, package_id=?, package_started_at=?, package_expires_at=? WHERE id=?');
                        $stmt->execute([$status, $role, $packageId ?: null, $startedAt, $expiresAt, $id]);
                        activity_log('admin.user.updated', 'Role, status, atau paket user diperbarui.', (int)current_user()['id'], ['target_user_id' => $id, 'role' => $role, 'status' => $status, 'package_id' => $packageId], 'user', $id);
                        flash('success', 'User dan masa aktif paket berhasil diperbarui.');
                    } catch (Throwable $error) {
                        flash('danger', $error->getMessage());
                    }
                } else {
                    flash('danger', 'Akun yang sedang login tidak boleh diubah dari halaman ini.');
                }
                app_redirect('dashboard/admin/users.php');
            }
            
            $users = db()->query('SELECT u.*, p.name AS package_name, (SELECT COUNT(*) FROM weddings w WHERE w.user_id=u.id) AS wedding_count FROM users u LEFT JOIN packages p ON p.id=u.package_id ORDER BY u.created_at DESC')->fetchAll();
            $packages = db()->query("SELECT * FROM packages WHERE status='active' ORDER BY sort_order ASC")->fetchAll();
            
            $data = get_defined_vars();
            unset($data['this']);
            return $data;
        }, 'dashboard.admin.users');
    }

    public function paymentProof(Request $request, PageResponder $pages): Response
    {
        return $pages->endpoint($request, function (): mixed {
            require_super_admin();
            ensure_billing_schema();
            
            $orderId = max(0, (int)getv('id', 0));
            $stmt = db()->prepare('SELECT proof_path, proof_original_name FROM billing_orders WHERE id=? LIMIT 1');
            $stmt->execute([$orderId]);
            $order = $stmt->fetch();
            if (!$order || empty($order['proof_path'])) {
                http_response_code(404);
                finish_response('Bukti pembayaran tidak ditemukan.');
            }
            $relative = ltrim((string)$order['proof_path'], '/');
            if (!str_starts_with($relative, 'uploads/payments/')) {
                http_response_code(403);
                finish_response('Lokasi file tidak valid.');
            }
            $base = realpath(adana_public_path('uploads/payments'));
            $file = realpath(adana_public_path($relative));
            if (!$base || !$file || !str_starts_with($file, $base . DIRECTORY_SEPARATOR) || !is_file($file)) {
                http_response_code(404);
                finish_response('File bukti pembayaran tidak ditemukan.');
            }
            $finfo = new finfo(FILEINFO_MIME_TYPE);
            $mime = (string)$finfo->file($file);
            if (!in_array($mime, ['image/jpeg','image/png','image/webp'], true)) {
                http_response_code(415);
                finish_response('Format file tidak didukung.');
            }
            header('Content-Type: ' . $mime);
            header('Content-Length: ' . filesize($file));
            header('Cache-Control: private, no-store, max-age=0');
            header('X-Content-Type-Options: nosniff');
            header('Content-Disposition: inline; filename="' . str_replace('"', '', basename((string)($order['proof_original_name'] ?: 'payment-proof'))) . '"');
            readfile($file);
            finish_response();
        });
    }

}
