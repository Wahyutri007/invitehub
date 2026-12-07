<?php

namespace App\Http\Controllers;

use App\Services\PageResponder;
use App\Support\DesignCatalog;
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

class DashboardController extends Controller
{
    public function index(Request $request, PageResponder $pages): Response
    {
        return $pages->page($request, function (): mixed {
            require_login();
            ensure_guest_rsvp_schema();
            $user = current_user();
            $isAdmin = is_super_admin($user);
            ensure_notification_schema();
            notification_sync_account($user);
            $dashboardNotifications = notification_recent((int)$user['id'], 4);
            $dashboardUnreadNotifications = notification_unread_count((int)$user['id']);
            
            if ($isAdmin) {
                $stats = [
                    'users' => db()->query("SELECT COUNT(*) FROM users WHERE role='user'")->fetchColumn(),
                    'weddings' => db()->query('SELECT COUNT(*) FROM weddings')->fetchColumn(),
                    'published' => db()->query("SELECT COUNT(*) FROM weddings WHERE status='published'")->fetchColumn(),
                    'rsvps' => db()->query('SELECT COUNT(*) FROM wedding_rsvps r WHERE r.guest_id IS NULL OR r.id=(SELECT r2.id FROM wedding_rsvps r2 WHERE r2.wedding_id=r.wedding_id AND r2.guest_id=r.guest_id ORDER BY r2.updated_at DESC,r2.id DESC LIMIT 1)')->fetchColumn(),
                ];
                $recent = db()->query('SELECT w.*, u.name AS owner_name FROM weddings w JOIN users u ON u.id=w.user_id ORDER BY w.created_at DESC LIMIT 8')->fetchAll();
            
                $mineStmt = db()->prepare('SELECT w.*, u.name AS owner_name FROM weddings w JOIN users u ON u.id=w.user_id WHERE w.user_id=? ORDER BY w.created_at DESC LIMIT 5');
                $mineStmt->execute([$user['id']]);
                $myRecent = $mineStmt->fetchAll();
            } else {
                $stmt = db()->prepare('SELECT COUNT(*) FROM weddings WHERE user_id = ?');
                $stmt->execute([$user['id']]);
                $weddingsCount = $stmt->fetchColumn();
                $stmt = db()->prepare("SELECT COUNT(*) FROM weddings WHERE user_id = ? AND status='published'");
                $stmt->execute([$user['id']]);
                $publishedCount = $stmt->fetchColumn();
                $stmt = db()->prepare('SELECT COUNT(*) FROM wedding_rsvps r JOIN weddings w ON w.id=r.wedding_id WHERE w.user_id = ? AND (r.guest_id IS NULL OR r.id=(SELECT r2.id FROM wedding_rsvps r2 WHERE r2.wedding_id=r.wedding_id AND r2.guest_id=r.guest_id ORDER BY r2.updated_at DESC,r2.id DESC LIMIT 1))');
                $stmt->execute([$user['id']]);
                $rsvpCount = $stmt->fetchColumn();
                $stmt = db()->prepare('SELECT COUNT(*) FROM wedding_comments c JOIN weddings w ON w.id=c.wedding_id WHERE w.user_id = ?');
                $stmt->execute([$user['id']]);
                $commentCount = $stmt->fetchColumn();
                $stats = ['users' => $user['package_name'] ?? 'Free', 'weddings' => $weddingsCount, 'published' => $publishedCount, 'rsvps' => $rsvpCount, 'comments' => $commentCount];
                $stmt = db()->prepare('SELECT * FROM weddings WHERE user_id = ? ORDER BY created_at DESC LIMIT 8');
                $stmt->execute([$user['id']]);
                $recent = $stmt->fetchAll();
                $myRecent = [];
            }
            
            $dashboardWeddingTable = static function (array $rows, array $user, bool $showOwner): void
            {
                $columns = $showOwner ? 5 : 4;
                ?>
                <div class="table-wrap">
                  <table>
                    <thead><tr><th>Judul</th><th>Status</th><?php if ($showOwner): ?><th>Pemilik</th><?php endif; ?><th>Link</th><th>Aksi</th></tr></thead>
                    <tbody>
                    <?php if (!$rows): ?><tr><td colspan="<?= e($columns) ?>" class="empty">Belum ada undangan.</td></tr><?php endif; ?>
                    <?php foreach ($rows as $w): ?>
                      <tr>
                        <?php $invitationProfile = invitation_profile($w); ?><td><strong><?= e($w['title']) ?></strong><br><small><?= e($invitationProfile['display_names'] ?: $invitationProfile['primary_name']) ?></small></td>
                        <td><span class="badge badge-<?= e($w['status']) ?>"><?= e($w['status']) ?></span></td>
                        <?php if ($showOwner): ?><td><strong><?= e($w['owner_name'] ?? '-') ?></strong><?php if ((int)$w['user_id'] === (int)$user['id']): ?><br><small class="scope-own-label">Milik Anda</small><?php endif; ?></td><?php endif; ?>
                        <td><?php if ($w['status'] === 'published'): ?><a target="_blank" rel="noopener" href="<?= e(public_wedding_url($w['slug'])) ?>">Publik</a> · <?php endif; ?><button class="dashboard-inline-preview" type="button" data-catalog-preview-open data-preview-title="<?= e($w['title']) ?>" data-preview-url="<?= e(preview_wedding_url($w['slug']) . '&embed=1&_catalog=1') ?>" data-preview-full-url="<?= e(preview_wedding_url($w['slug'])) ?>">Preview</button></td>
                        <td><a class="btn btn-small" href="<?= e(base_url('dashboard/weddings/edit.php?id=' . $w['id'])) ?>">Edit</a></td>
                      </tr>
                    <?php endforeach; ?>
                    </tbody>
                  </table>
                </div>
                <?php
            };
            
            $data = get_defined_vars();
            unset($data['this']);
            return $data;
        }, 'dashboard.index');
    }

    public function billing(Request $request, PageResponder $pages): Response
    {
        return $pages->page($request, function (): mixed {
            require_login();
            ensure_billing_schema();
            ensure_package_discount_schema();
            
            $user = current_user();
            billing_expire_stale_orders((int)$user['id']);
            $selectedPackageId = max(0, (int)getv('package', 0));
            
            if ($_SERVER['REQUEST_METHOD'] === 'POST') {
                verify_csrf();
                $action = post('action');
            
                try {
                    if ($action === 'create_order') {
                        $packageId = (int)post('package_id');
                        $stmt = db()->prepare("SELECT * FROM packages WHERE id=? AND status='active' LIMIT 1");
                        $stmt->execute([$packageId]);
                        $package = $stmt->fetch();
                        if (!$package) throw new RuntimeException('Paket tidak ditemukan atau sedang tidak aktif.');
                        if ((int)$package['id'] === (int)$user['package_id'] && normalize_duration_type($package['duration_type'] ?? '') === 'lifetime') {
                            throw new RuntimeException('Paket lifetime tersebut sudah aktif pada akun Anda.');
                        }
                        $targetWeddingId = max(0, (int)post('target_wedding_id', 0));
                        $orderId = billing_create_order((int)$user['id'], $package, $targetWeddingId ?: null);
                        flash('success', 'Invoice berhasil dibuat. Silakan transfer dan upload bukti pembayaran.');
                        app_redirect('dashboard/billing.php?invoice=' . $orderId);
                    }
            
                    if ($action === 'upload_proof') {
                        $gatewaySettings = payment_gateway_settings();
                        if (!payment_mode_allows_manual($gatewaySettings)) throw new RuntimeException('Pembayaran manual sedang dinonaktifkan.');
                        $orderId = (int)post('order_id');
                        $stmt = db()->prepare("SELECT * FROM billing_orders WHERE id=? AND user_id=? LIMIT 1");
                        $stmt->execute([$orderId, (int)$user['id']]);
                        $order = $stmt->fetch();
                        if (!$order) throw new RuntimeException('Invoice tidak ditemukan.');
                        if (!in_array($order['status'], ['pending_payment', 'rejected'], true)) {
                            throw new RuntimeException('Bukti pembayaran tidak dapat diubah pada status invoice ini.');
                        }
                        if (empty($_FILES['payment_proof']) || !is_uploaded_file($_FILES['payment_proof']['tmp_name'])) {
                            throw new RuntimeException('Pilih gambar bukti pembayaran terlebih dahulu.');
                        }
                        $file = $_FILES['payment_proof'];
                        if ((int)$file['error'] !== UPLOAD_ERR_OK) throw new RuntimeException('Upload bukti pembayaran gagal.');
                        if ((int)$file['size'] > 5 * 1024 * 1024) throw new RuntimeException('Ukuran bukti pembayaran maksimal 5 MB.');
            
                        $finfo = new finfo(FILEINFO_MIME_TYPE);
                        $mime = (string)$finfo->file($file['tmp_name']);
                        $allowed = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
                        if (!isset($allowed[$mime])) throw new RuntimeException('Format bukti harus JPG, PNG, atau WebP.');
            
                        [$absoluteDir, $relativeDir] = billing_payment_upload_dir((int)$user['id']);
                        $storedName = 'proof-' . $orderId . '-' . bin2hex(random_bytes(8)) . '.' . $allowed[$mime];
                        $absolutePath = $absoluteDir . '/' . $storedName;
                        if (!move_uploaded_file($file['tmp_name'], $absolutePath)) {
                            throw new RuntimeException('Bukti pembayaran gagal disimpan ke server.');
                        }
                        if (!empty($order['proof_path'])) {
                            $old = adana_public_path(ltrim((string)$order['proof_path'], '/'));
                            if (is_file($old)) @unlink($old);
                        }
                        $relativePath = $relativeDir . '/' . $storedName;
                        $update = db()->prepare("UPDATE billing_orders SET proof_path=?, proof_original_name=?, user_note=?, status='waiting_verification', payment_provider='manual', payment_method='manual_transfer' WHERE id=? AND user_id=?");
                        $update->execute([$relativePath, basename((string)$file['name']), trim((string)post('user_note')), $orderId, (int)$user['id']]);
            
                        try {
                            notification_notify_super_admins(
                                'payment_uploaded',
                                'Bukti pembayaran baru',
                                ($user['name'] ?? 'User') . ' mengirim bukti untuk invoice ' . $order['invoice_number'] . ' (' . format_rupiah($order['total_amount']) . ').',
                                'dashboard/admin/billing.php?status=waiting_verification#invoice-' . $orderId,
                                'billing_order',
                                $orderId,
                                'payment-uploaded-' . $orderId
                            );
                            notification_create(
                                (int)$user['id'],
                                'payment_uploaded',
                                'Bukti pembayaran terkirim',
                                'Bukti invoice ' . $order['invoice_number'] . ' sudah diterima sistem dan menunggu verifikasi Super Admin.',
                                'dashboard/billing.php?invoice=' . $orderId,
                                'billing_order',
                                $orderId,
                                'payment-uploaded-user-' . $orderId
                            );
                        } catch (Throwable $ignored) {
                            // Upload status remains valid even when notification delivery fails.
                        }
                        flash('success', 'Bukti pembayaran berhasil dikirim dan menunggu verifikasi admin.');
                        app_redirect('dashboard/billing.php?invoice=' . $orderId);
                    }
            
                    if ($action === 'pay_midtrans') {
                        $orderId = (int)post('order_id');
                        $result = midtrans_create_payment($orderId, (int)$user['id']);
                        $redirectUrl = trim((string)($result['redirect_url'] ?? ''));
                        if ($redirectUrl === '') throw new RuntimeException('URL pembayaran online tidak tersedia.');
                        $redirectHost = strtolower((string)(parse_url($redirectUrl, PHP_URL_HOST) ?: ''));
                        $allowedHosts = ['app.midtrans.com', 'app.sandbox.midtrans.com'];
                        if (!in_array($redirectHost, $allowedHosts, true) || strtolower((string)parse_url($redirectUrl, PHP_URL_SCHEME)) !== 'https') {
                            throw new RuntimeException('URL pembayaran online tidak berasal dari gateway yang dipercaya.');
                        }
                        throw new \Illuminate\Http\Exceptions\HttpResponseException(
                            redirect()->away($redirectUrl)
                        );
                    }
            
                    if ($action === 'sync_midtrans') {
                        $orderId = (int)post('order_id');
                        $result = midtrans_sync_order($orderId, (int)$user['id']);
                        flash('success', 'Status pembayaran diperbarui: ' . billing_status_label((string)$result['status']) . '.');
                        app_redirect('dashboard/billing.php?invoice=' . $orderId);
                    }
            
                    if ($action === 'cancel_order') {
                        $orderId = (int)post('order_id');
                        midtrans_cancel_payment($orderId, (int)$user['id']);
                        try {
                            notification_create(
                                (int)$user['id'],
                                'general',
                                'Invoice dibatalkan',
                                'Invoice #' . $orderId . ' telah dibatalkan dari akun Anda.',
                                'dashboard/billing.php',
                                'billing_order',
                                $orderId,
                                'invoice-cancelled-' . $orderId
                            );
                        } catch (Throwable $ignored) {
                            // Cancellation is already committed.
                        }
                        flash('success', 'Invoice dibatalkan.');
                        app_redirect('dashboard/billing.php');
                    }
                } catch (\Illuminate\Http\Exceptions\HttpResponseException $response) {
                    throw $response;
                } catch (Throwable $e) {
                    flash('danger', $e->getMessage());
                    $failedOrderId = max(0, (int)post('order_id', 0));
                    if ($failedOrderId > 0) app_redirect('dashboard/billing.php?invoice=' . $failedOrderId);
                    app_redirect('dashboard/billing.php' . ($selectedPackageId ? '?package=' . $selectedPackageId : ''));
                }
            }
            
            $packages = db()->query("SELECT * FROM packages WHERE status='active' ORDER BY sort_order ASC, price ASC")->fetchAll();
            try {
                $targetWeddings = billing_target_weddings((int)$user['id']);
            } catch (Throwable $e) {
                $reference = log_private_error('billing-target-weddings', $e);
                $targetWeddings = [];
                flash('danger', 'Data undangan untuk billing belum dapat dibaca. Minta Super Admin menjalankan Upgrade Sistem. Referensi: ' . $reference);
            }
            $orderStmt = db()->prepare('SELECT * FROM billing_orders WHERE user_id=? ORDER BY created_at DESC LIMIT 50');
            $orderStmt->execute([(int)$user['id']]);
            $orders = $orderStmt->fetchAll();
            $invoiceId = max(0, (int)getv('invoice', 0));
            $activeInvoice = null;
            if ($invoiceId) {
                $stmt = db()->prepare('SELECT * FROM billing_orders WHERE id=? AND user_id=? LIMIT 1');
                $stmt->execute([$invoiceId, (int)$user['id']]);
                $activeInvoice = $stmt->fetch() ?: null;
            }
            if ($activeInvoice && getv('gateway_return') === '1' && ($activeInvoice['payment_provider'] ?? '') === 'midtrans') {
                try {
                    $syncResult = midtrans_sync_order((int)$activeInvoice['id'], (int)$user['id']);
                    flash('success', 'Kembali dari halaman pembayaran. Status terbaru: ' . billing_status_label((string)$syncResult['status']) . '.');
                } catch (Throwable $syncError) {
                    flash('danger', 'Status pembayaran belum dapat disinkronkan: ' . $syncError->getMessage());
                }
                app_redirect('dashboard/billing.php?invoice=' . (int)$activeInvoice['id']);
            }
            $settings = payment_gateway_settings();
            
            $data = get_defined_vars();
            unset($data['this']);
            return $data;
        }, 'dashboard.billing');
    }

    public function payouts(Request $request, PageResponder $pages): Response
    {
        return $pages->page($request, function (): mixed {
            require_login();
            send_private_page_headers();

            $user = current_user();
            $schemaReady = payout_schema_ready();

            if ($_SERVER['REQUEST_METHOD'] === 'POST') {
                verify_csrf();
                $action = post('action');
                try {
                    payout_require_schema();

                    if ($action === 'save_account') {
                        payout_account_save(
                            (int)$user['id'],
                            (string)post('bank_code'),
                            (string)post('account_number'),
                            (string)post('account_name'),
                            (string)post('label')
                        );
                        flash('success', 'Rekening tujuan berhasil disimpan.');
                    }

                    if ($action === 'default_account') {
                        payout_account_set_default((int)$user['id'], (int)post('account_id'));
                        flash('success', 'Rekening utama diperbarui.');
                    }

                    if ($action === 'delete_account') {
                        payout_account_delete((int)$user['id'], (int)post('account_id'));
                        flash('success', 'Rekening tujuan dihapus.');
                    }

                    if ($action === 'request_payout') {
                        $result = payout_request_create(
                            (int)$user['id'],
                            (int)post('payout_account_id'),
                            (int)post('amount', 0),
                            (string)post('user_note')
                        );
                        flash('success', 'Pengajuan pencairan ' . $result['reference_code'] . ' terkirim dan menunggu review admin.');
                    }

                    if ($action === 'cancel_request') {
                        payout_request_cancel((int)post('request_id'), (int)$user['id']);
                        flash('success', 'Pengajuan dibatalkan dan saldo dikembalikan.');
                    }
                } catch (Throwable $error) {
                    flash('danger', $error->getMessage());
                }
                app_redirect('dashboard/payouts.php');
            }

            $settings = payout_settings();
            $balance = payout_balance((int)$user['id']);
            $accounts = payout_accounts_for((int)$user['id']);
            $banks = $schemaReady ? iris_bank_list($settings) : payout_fallback_banks();
            $requests = [];
            $ledger = [];
            $dailyUsed = 0;

            if ($schemaReady) {
                $stmt = db()->prepare('SELECT * FROM payout_requests WHERE user_id=? ORDER BY id DESC LIMIT 50');
                $stmt->execute([(int)$user['id']]);
                $requests = $stmt->fetchAll();

                $ledgerStmt = db()->prepare('SELECT * FROM payout_ledger WHERE user_id=? ORDER BY id DESC LIMIT 50');
                $ledgerStmt->execute([(int)$user['id']]);
                $ledger = $ledgerStmt->fetchAll();

                $dailyUsed = payout_daily_used((int)$user['id']);
            }

            $data = get_defined_vars();
            unset($data['this']);
            return $data;
        }, 'dashboard.payouts');
    }

    public function guests(Request $request, PageResponder $pages): Response
    {
        return $pages->page($request, function (): mixed {
            require_login();
            ensure_guest_rsvp_schema();
            
            $weddingId = (int)getv('wedding_id');
            $wedding = find_wedding_for_current_user($weddingId);
            if (!$wedding) {
                flash('danger', 'Undangan tidak ditemukan.');
                app_redirect('dashboard/weddings/index.php');
            }
            
            function guest_csv_value(array $row, array $keys, string $default = ''): string
            {
                foreach ($keys as $key) {
                    if (array_key_exists($key, $row) && trim((string)$row[$key]) !== '') return trim((string)$row[$key]);
                }
                return $default;
            }
            
            $download = (string)getv('download');
            if ($download === 'template') {
                csv_download_headers('template-tamu-' . $wedding['slug'] . '.csv');
                $out = fopen('php://output', 'w');
                fputcsv($out, ['nama_tamu', 'whatsapp', 'email', 'grup', 'maksimal_pax', 'catatan'], ';', '"', '');
                fputcsv($out, ['Bapak Andi & Keluarga', '081234567890', 'andi@example.com', 'Keluarga', '4', 'Meja keluarga'], ';', '"', '');
                fclose($out);
                finish_response();
            }
            if ($download === 'export') {
                $stmt = db()->prepare('SELECT g.*, r.attendance, r.pax AS rsvp_pax, r.message AS rsvp_message, r.updated_at AS rsvp_at FROM wedding_guests g LEFT JOIN wedding_rsvps r ON r.id=(SELECT r2.id FROM wedding_rsvps r2 WHERE r2.guest_id=g.id AND r2.wedding_id=g.wedding_id ORDER BY r2.updated_at DESC,r2.id DESC LIMIT 1) WHERE g.wedding_id=? ORDER BY g.guest_name ASC');
                $stmt->execute([$weddingId]);
                csv_download_headers('daftar-tamu-' . $wedding['slug'] . '-' . date('Ymd-His') . '.csv');
                $out = fopen('php://output', 'w');
                fputcsv($out, ['Nama', 'WhatsApp', 'Email', 'Grup', 'Max Pax', 'Status Undangan', 'Terkirim', 'Dibuka Pertama', 'Dibuka Terakhir', 'Jumlah Buka', 'RSVP', 'Pax RSVP', 'Pesan RSVP', 'Link Personal'], ';', '"', '');
                foreach ($stmt->fetchAll() as $g) {
                    $link = $wedding['status'] === 'published' ? public_wedding_url($wedding['slug'], $g['personal_slug']) : preview_wedding_url($wedding['slug'], $g['personal_slug']);
                    fputcsv($out, array_map('csv_safe_cell', [
                        $g['guest_name'], $g['guest_phone'], $g['guest_email'], $g['guest_group'], $g['max_pax'],
                        $g['is_invited'] ? 'Aktif' : 'Nonaktif', $g['sent_at'], $g['first_viewed_at'], $g['last_viewed_at'], $g['visit_count'],
                        $g['attendance'] ?: 'belum', $g['rsvp_pax'] ?: '', $g['rsvp_message'] ?: '', $link,
                    ]), ';', '"', '');
                }
                fclose($out);
                finish_response();
            }
            
            if ($_SERVER['REQUEST_METHOD'] === 'POST') {
                verify_csrf();
                $action = (string)post('action');
            
                if ($action === 'add') {
                    $name = limit_text(trim((string)post('guest_name')), 160);
                    if ($name === '') {
                        flash('danger', 'Nama tamu wajib diisi.');
                    } else {
                        $slug = slugify($name . '-' . bin2hex(random_bytes(16)));
                        $stmt = db()->prepare('INSERT INTO wedding_guests (wedding_id,guest_name,guest_phone,guest_email,guest_group,max_pax,notes,personal_slug,is_invited) VALUES (?,?,?,?,?,?,?,?,1)');
                        $email = trim((string)post('guest_email'));
                        if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) $email = '';
                        $stmt->execute([$weddingId, $name, limit_text(trim((string)post('guest_phone')), 40), limit_text($email, 160), limit_text(trim((string)post('guest_group')), 80), max(1, min(20, (int)post('max_pax', 2))), limit_text(trim((string)post('notes')), 2000), $slug]);
                        flash('success', 'Tamu berhasil ditambahkan.');
                    }
                }
            
                if ($action === 'update') {
                    $guestId = (int)post('guest_id');
                    $name = limit_text(trim((string)post('guest_name')), 160);
                    if ($guestId > 0 && $name !== '') {
                        $stmt = db()->prepare('UPDATE wedding_guests SET guest_name=?,guest_phone=?,guest_email=?,guest_group=?,max_pax=?,notes=?,is_invited=? WHERE id=? AND wedding_id=?');
                        $email = trim((string)post('guest_email'));
                        if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) $email = '';
                        $stmt->execute([$name, limit_text(trim((string)post('guest_phone')), 40), limit_text($email, 160), limit_text(trim((string)post('guest_group')), 80), max(1, min(20, (int)post('max_pax', 2))), limit_text(trim((string)post('notes')), 2000), post('is_invited') ? 1 : 0, $guestId, $weddingId]);
                        flash('success', 'Data tamu diperbarui.');
                    }
                }
            
                if ($action === 'delete') {
                    db()->prepare('DELETE FROM wedding_guests WHERE id=? AND wedding_id=?')->execute([(int)post('guest_id'), $weddingId]);
                    flash('success', 'Tamu berhasil dihapus.');
                }
            
                if ($action === 'mark_sent') {
                    db()->prepare('UPDATE wedding_guests SET sent_at=NOW() WHERE id=? AND wedding_id=?')->execute([(int)post('guest_id'), $weddingId]);
                    flash('success', 'Tamu ditandai sudah dikirimi undangan.');
                }
            
                if ($action === 'import') {
                    $file = $_FILES['csv_file'] ?? null;
                    if (!$file || (int)$file['error'] !== UPLOAD_ERR_OK) {
                        flash('danger', 'Pilih file CSV yang valid.');
                    } elseif ((int)$file['size'] > 2 * 1024 * 1024) {
                        flash('danger', 'Ukuran CSV maksimal 2 MB.');
                    } else {
                        $handle = fopen($file['tmp_name'], 'r');
                        $firstLine = $handle ? fgets($handle) : false;
                        if (!$handle || $firstLine === false) {
                            flash('danger', 'CSV tidak dapat dibaca.');
                        } else {
                            $delimiter = substr_count($firstLine, ';') >= substr_count($firstLine, ',') ? ';' : ',';
                            rewind($handle);
                            $headers = fgetcsv($handle, 0, $delimiter, '"', '') ?: [];
                            $headers = array_map(static function ($h) {
                                $h = preg_replace('/^\xEF\xBB\xBF/', '', (string)$h);
                                return strtolower(trim(preg_replace('/[^a-z0-9]+/i', '_', $h), '_'));
                            }, $headers);
                            $inserted = 0; $skipped = 0; $rowNo = 1;
                            $insert = db()->prepare('INSERT INTO wedding_guests (wedding_id,guest_name,guest_phone,guest_email,guest_group,max_pax,notes,personal_slug,is_invited) VALUES (?,?,?,?,?,?,?,?,1)');
                            while (($values = fgetcsv($handle, 0, $delimiter, '"', '')) !== false && $rowNo < 2001) {
                                $rowNo++;
                                if (!array_filter($values, static fn($v) => trim((string)$v) !== '')) continue;
                                $row = [];
                                foreach ($headers as $i => $header) $row[$header] = $values[$i] ?? '';
                                $name = limit_text(guest_csv_value($row, ['nama_tamu','nama','guest_name']), 160);
                                if ($name === '') { $skipped++; continue; }
                                $phone = limit_text(guest_csv_value($row, ['whatsapp','no_whatsapp','phone','guest_phone']), 40);
                                $email = limit_text(guest_csv_value($row, ['email','guest_email']), 160);
                                if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) $email = '';
                                $group = limit_text(guest_csv_value($row, ['grup','group','guest_group']), 80);
                                $maxPax = max(1, min(20, (int)guest_csv_value($row, ['maksimal_pax','max_pax','pax'], '2')));
                                $notes = limit_text(guest_csv_value($row, ['catatan','notes']), 2000);
                                $check = db()->prepare('SELECT id FROM wedding_guests WHERE wedding_id=? AND guest_name=? AND COALESCE(guest_phone,"")=? LIMIT 1');
                                $check->execute([$weddingId, $name, $phone]);
                                if ($check->fetch()) { $skipped++; continue; }
                                $slug = slugify($name . '-' . bin2hex(random_bytes(16)));
                                $insert->execute([$weddingId, $name, $phone, $email, $group, $maxPax, $notes, $slug]);
                                $inserted++;
                            }
                            fclose($handle);
                            flash('success', "Import selesai: {$inserted} tamu ditambahkan, {$skipped} dilewati.");
                        }
                    }
                }
            
                if ($action === 'bulk') {
                    $ids = array_values(array_filter(array_map('intval', (array)post('guest_ids', []))));
                    $bulkAction = (string)post('bulk_action');
                    if (!$ids) {
                        flash('danger', 'Pilih minimal satu tamu.');
                    } elseif (in_array($bulkAction, ['activate','deactivate','mark_sent','delete'], true)) {
                        $placeholders = implode(',', array_fill(0, count($ids), '?'));
                        $params = array_merge([$weddingId], $ids);
                        if ($bulkAction === 'activate') db()->prepare("UPDATE wedding_guests SET is_invited=1 WHERE wedding_id=? AND id IN ({$placeholders})")->execute($params);
                        if ($bulkAction === 'deactivate') db()->prepare("UPDATE wedding_guests SET is_invited=0 WHERE wedding_id=? AND id IN ({$placeholders})")->execute($params);
                        if ($bulkAction === 'mark_sent') db()->prepare("UPDATE wedding_guests SET sent_at=NOW() WHERE wedding_id=? AND id IN ({$placeholders})")->execute($params);
                        if ($bulkAction === 'delete') db()->prepare("DELETE FROM wedding_guests WHERE wedding_id=? AND id IN ({$placeholders})")->execute($params);
                        flash('success', count($ids) . ' tamu berhasil diproses.');
                    }
                }
            
                $query = http_build_query(array_filter([
                    'wedding_id' => $weddingId,
                    'q' => getv('q'),
                    'group' => getv('group'),
                    'view' => getv('view'),
                ], static fn($v) => $v !== ''));
                app_redirect('dashboard/guests.php?' . $query);
            }
            
            $q = trim((string)getv('q'));
            $group = trim((string)getv('group'));
            $view = trim((string)getv('view'));
            $sql = 'SELECT g.*, r.attendance, r.pax AS rsvp_pax, r.updated_at AS rsvp_at FROM wedding_guests g LEFT JOIN wedding_rsvps r ON r.id=(SELECT r2.id FROM wedding_rsvps r2 WHERE r2.guest_id=g.id AND r2.wedding_id=g.wedding_id ORDER BY r2.updated_at DESC,r2.id DESC LIMIT 1) WHERE g.wedding_id=?';
            $params = [$weddingId];
            if ($q !== '') { $sql .= ' AND (g.guest_name LIKE ? OR g.guest_phone LIKE ? OR g.guest_email LIKE ?)'; $like = '%' . $q . '%'; array_push($params, $like, $like, $like); }
            if ($group !== '') { $sql .= ' AND g.guest_group=?'; $params[] = $group; }
            if ($view === 'viewed') $sql .= ' AND g.first_viewed_at IS NOT NULL';
            if ($view === 'unviewed') $sql .= ' AND g.first_viewed_at IS NULL';
            if ($view === 'sent') $sql .= ' AND g.sent_at IS NOT NULL';
            if ($view === 'unsent') $sql .= ' AND g.sent_at IS NULL';
            if ($view === 'active') $sql .= ' AND g.is_invited=1';
            if ($view === 'inactive') $sql .= ' AND g.is_invited=0';
            $sql .= ' ORDER BY g.created_at DESC, g.id DESC';
            $stmt = db()->prepare($sql); $stmt->execute($params); $allGuests = $stmt->fetchAll();
            $page = max(1, (int)getv('page', 1));
            $perPage = 50;
            $totalFiltered = count($allGuests);
            $totalPages = max(1, (int)ceil($totalFiltered / $perPage));
            if ($page > $totalPages) $page = $totalPages;
            $guests = array_slice($allGuests, ($page - 1) * $perPage, $perPage);
            
            $groupsStmt = db()->prepare('SELECT DISTINCT guest_group FROM wedding_guests WHERE wedding_id=? AND guest_group IS NOT NULL AND guest_group<>"" ORDER BY guest_group');
            $groupsStmt->execute([$weddingId]); $groups = $groupsStmt->fetchAll(PDO::FETCH_COLUMN);
            $statStmt = db()->prepare('SELECT COUNT(*) total, SUM(is_invited=1) active_count, SUM(sent_at IS NOT NULL) sent_count, SUM(first_viewed_at IS NOT NULL) viewed_count, COALESCE(SUM(visit_count),0) open_count FROM wedding_guests WHERE wedding_id=?');
            $statStmt->execute([$weddingId]); $stats = $statStmt->fetch() ?: [];
            $editGuest = null;
            $editGuestId = (int)getv('edit_guest');
            if ($editGuestId > 0) {
                $editStmt = db()->prepare('SELECT * FROM wedding_guests WHERE id=? AND wedding_id=? LIMIT 1');
                $editStmt->execute([$editGuestId, $weddingId]);
                $editGuest = $editStmt->fetch() ?: null;
            }
            
            $filterQuery = http_build_query(array_filter(['wedding_id'=>$weddingId,'q'=>$q,'group'=>$group,'view'=>$view], static fn($v)=>$v!==''));
            
            $data = get_defined_vars();
            unset($data['this']);
            return $data;
        }, 'dashboard.guests');
    }

    public function notifications(Request $request, PageResponder $pages): Response
    {
        return $pages->page($request, function (): mixed {
            require_login();
            ensure_notification_schema();
            
            $user = current_user();
            $userId = (int)$user['id'];
            notification_sync_account($user);
            
            if ($_SERVER['REQUEST_METHOD'] === 'POST') {
                verify_csrf();
                $action = (string)post('action');
            
                if ($action === 'mark_all') {
                    notification_mark_all_read($userId);
                    flash('success', 'Semua notifikasi telah ditandai sebagai sudah dibaca.');
                    app_redirect('dashboard/notifications.php');
                }
            
                if ($action === 'delete_read') {
                    notification_delete_read($userId);
                    flash('success', 'Notifikasi yang sudah dibaca berhasil dibersihkan.');
                    app_redirect('dashboard/notifications.php');
                }
            
                if ($action === 'open_notification') {
                    $notificationId = max(0, (int)post('notification_id'));
                    $stmt = db()->prepare('SELECT action_url FROM notifications WHERE id=? AND user_id=? LIMIT 1');
                    $stmt->execute([$notificationId, $userId]);
                    $row = $stmt->fetch();
                    if ($row) {
                        notification_mark_read($notificationId, $userId);
                        $target = trim((string)($row['action_url'] ?? ''));
                        if ($target !== '') {
                            // Notification actions are internal-only. This prevents a stored
                            // notification value from becoming an open redirect.
                            if (preg_match('#^https?://#i', $target)) {
                                $base = parse_url(BASE_URL);
                                $dest = parse_url($target);
                                $sameHost = !empty($base['host']) && !empty($dest['host'])
                                    && strcasecmp((string)$base['host'], (string)$dest['host']) === 0;
                                $sameScheme = empty($dest['scheme']) || empty($base['scheme'])
                                    || strcasecmp((string)$base['scheme'], (string)$dest['scheme']) === 0;
                                if ($sameHost && $sameScheme && str_starts_with($target, BASE_URL)) {
                                    $target = ltrim(substr($target, strlen(BASE_URL)), '/');
                                } else {
                                    $target = '';
                                }
                            }
                            if ($target !== '' && !str_starts_with($target, '//')) {
                                app_redirect(ltrim($target, '/'));
                            }
                        }
                    }
                    app_redirect('dashboard/notifications.php');
                }
            }
            
            $filter = (string)getv('filter', 'all');
            if (!in_array($filter, ['all', 'unread'], true)) $filter = 'all';
            $page = max(1, (int)getv('page', 1));
            $perPage = 20;
            $offset = ($page - 1) * $perPage;
            $where = 'user_id=?';
            $params = [$userId];
            if ($filter === 'unread') $where .= ' AND is_read=0';
            
            $countStmt = db()->prepare('SELECT COUNT(*) FROM notifications WHERE ' . $where);
            $countStmt->execute($params);
            $total = (int)$countStmt->fetchColumn();
            $pages = max(1, (int)ceil($total / $perPage));
            if ($page > $pages) $page = $pages;
            $offset = ($page - 1) * $perPage;
            
            $stmt = db()->prepare('SELECT * FROM notifications WHERE ' . $where . ' ORDER BY created_at DESC, id DESC LIMIT ' . $perPage . ' OFFSET ' . $offset);
            $stmt->execute($params);
            $notifications = $stmt->fetchAll();
            $unread = notification_unread_count($userId);
            
            $iconMap = [
                'invoice_created' => 'IN',
                'payment_uploaded' => 'UP',
                'payment_approved' => 'OK',
                'payment_rejected' => '!',
                'billing_expired' => 'EX',
                'package_expiring' => '7D',
                'system' => 'SY',
                'general' => 'i',
            ];
            
            $data = get_defined_vars();
            unset($data['this']);
            return $data;
        }, 'dashboard.notifications');
    }

    public function responses(Request $request, PageResponder $pages): Response
    {
        return $pages->page($request, function (): mixed {
            require_login();
            ensure_guest_rsvp_schema();
            ensure_gift_confirmation_schema();
            
            $weddingId = (int)getv('wedding_id');
            $wedding = find_wedding_for_current_user($weddingId);
            if (!$wedding) {
                flash('danger', 'Undangan tidak ditemukan.');
                app_redirect('dashboard/weddings/index.php');
            }
            
            $download = (string)getv('download');
            if ($download === 'rsvp') {
                $stmt = db()->prepare('SELECT r.*, g.guest_phone, g.guest_email, g.guest_group, g.max_pax FROM wedding_rsvps r LEFT JOIN wedding_guests g ON g.id=r.guest_id WHERE r.wedding_id=? AND (r.guest_id IS NULL OR r.id=(SELECT r2.id FROM wedding_rsvps r2 WHERE r2.wedding_id=r.wedding_id AND r2.guest_id=r.guest_id ORDER BY r2.updated_at DESC,r2.id DESC LIMIT 1)) ORDER BY r.updated_at DESC,r.id DESC');
                $stmt->execute([$weddingId]);
                csv_download_headers('rsvp-' . $wedding['slug'] . '-' . date('Ymd-His') . '.csv');
                $out = fopen('php://output', 'w');
                fputcsv($out, ['Nama','WhatsApp','Email','Grup','Kehadiran','Pax','Batas Pax','Pesan','Waktu'], ';', '"', '');
                foreach ($stmt->fetchAll() as $row) fputcsv($out, array_map('csv_safe_cell', [$row['guest_name'],$row['guest_phone'],$row['guest_email'],$row['guest_group'],$row['attendance'],$row['pax'],$row['max_pax'],$row['message'],$row['updated_at']]), ';', '"', '');
                fclose($out); finish_response();
            }
            if ($download === 'comments') {
                $stmt = db()->prepare('SELECT c.*, g.guest_phone, g.guest_group FROM wedding_comments c LEFT JOIN wedding_guests g ON g.id=c.guest_id WHERE c.wedding_id=? ORDER BY c.created_at DESC,c.id DESC');
                $stmt->execute([$weddingId]);
                csv_download_headers('ucapan-' . $wedding['slug'] . '-' . date('Ymd-His') . '.csv');
                $out = fopen('php://output', 'w');
                fputcsv($out, ['Nama','WhatsApp','Grup','Ucapan','Tampil','Waktu'], ';', '"', '');
                foreach ($stmt->fetchAll() as $row) fputcsv($out, array_map('csv_safe_cell', [$row['guest_name'],$row['guest_phone'],$row['guest_group'],$row['comment'],$row['is_visible']?'Ya':'Tidak',$row['created_at']]), ';', '"', '');
                fclose($out); finish_response();
            }
            if ($download === 'gifts') {
                $stmt = db()->prepare('SELECT gc.*, wg.bank_name, g.guest_phone FROM gift_confirmations gc LEFT JOIN wedding_gifts wg ON wg.id=gc.wedding_gift_id LEFT JOIN wedding_guests g ON g.id=gc.guest_id WHERE gc.wedding_id=? ORDER BY gc.created_at DESC,gc.id DESC');
                $stmt->execute([$weddingId]);
                csv_download_headers('gift-' . $wedding['slug'] . '-' . date('Ymd-His') . '.csv');
                $out = fopen('php://output', 'w');
                fputcsv($out, ['Nama','WhatsApp','Jenis','Tujuan','Nominal','Pengirim','Akun Pengirim','Kurir','Hadiah/Resi','Bukti','Catatan','Status','Waktu'], ';', '"', '');
                foreach ($stmt->fetchAll() as $row) fputcsv($out, array_map('csv_safe_cell', [$row['guest_name'],$row['guest_phone'],$row['confirmation_type'],$row['bank_name'],$row['amount'],$row['sender_name'],$row['sender_account'],$row['delivery_service'],$row['gift_description'],$row['proof_url'],$row['notes'],$row['status'],$row['created_at']]), ';', '"', '');
                fclose($out); finish_response();
            }
            
            if ($_SERVER['REQUEST_METHOD'] === 'POST') {
                verify_csrf();
                $action = (string)post('action');
                if ($action === 'delete_rsvp') {
                    $rsvpId = (int)post('rsvp_id');
                    $find = db()->prepare('SELECT guest_id FROM wedding_rsvps WHERE id=? AND wedding_id=? LIMIT 1');
                    $find->execute([$rsvpId, $weddingId]);
                    $guestId = $find->fetchColumn();
                    if ($guestId) db()->prepare('DELETE FROM wedding_rsvps WHERE guest_id=? AND wedding_id=?')->execute([(int)$guestId, $weddingId]);
                    else db()->prepare('DELETE FROM wedding_rsvps WHERE id=? AND wedding_id=?')->execute([$rsvpId, $weddingId]);
                    flash('success', 'Data RSVP dihapus.');
                }
                if ($action === 'comment_visibility') {
                    db()->prepare('UPDATE wedding_comments SET is_visible=? WHERE id=? AND wedding_id=?')->execute([post('is_visible') ? 1 : 0, (int)post('comment_id'), $weddingId]);
                    flash('success', 'Status ucapan diperbarui.');
                }
                if ($action === 'delete_comment') {
                    db()->prepare('DELETE FROM wedding_comments WHERE id=? AND wedding_id=?')->execute([(int)post('comment_id'), $weddingId]);
                    flash('success', 'Ucapan dihapus.');
                }
                if ($action === 'gift_status') {
                    $status = in_array(post('status'), ['pending', 'verified', 'rejected'], true) ? (string)post('status') : 'pending';
                    db()->prepare('UPDATE gift_confirmations SET status=?,updated_at=NOW() WHERE id=? AND wedding_id=?')->execute([$status, (int)post('confirmation_id'), $weddingId]);
                    flash('success', 'Status konfirmasi hadiah diperbarui.');
                }
                if ($action === 'delete_gift_confirmation') {
                    db()->prepare('DELETE FROM gift_confirmations WHERE id=? AND wedding_id=?')->execute([(int)post('confirmation_id'), $weddingId]);
                    flash('success', 'Konfirmasi hadiah dihapus.');
                }
                app_redirect('dashboard/responses.php?' . http_build_query(['wedding_id'=>$weddingId,'q'=>getv('q'),'attendance'=>getv('attendance')]));
            }
            
            $q = trim((string)getv('q'));
            $attendance = trim((string)getv('attendance'));
            $sql = 'SELECT r.*, g.guest_phone,g.guest_email,g.guest_group,g.max_pax FROM wedding_rsvps r LEFT JOIN wedding_guests g ON g.id=r.guest_id WHERE r.wedding_id=? AND (r.guest_id IS NULL OR r.id=(SELECT r2.id FROM wedding_rsvps r2 WHERE r2.wedding_id=r.wedding_id AND r2.guest_id=r.guest_id ORDER BY r2.updated_at DESC,r2.id DESC LIMIT 1))';
            $params = [$weddingId];
            if ($q !== '') { $sql .= ' AND (r.guest_name LIKE ? OR g.guest_phone LIKE ? OR g.guest_group LIKE ?)'; $like='%'.$q.'%'; array_push($params,$like,$like,$like); }
            if (in_array($attendance,['hadir','tidak_hadir','ragu'],true)) { $sql .= ' AND r.attendance=?'; $params[]=$attendance; }
            $sql .= ' ORDER BY r.updated_at DESC,r.id DESC';
            $stmt=db()->prepare($sql); $stmt->execute($params); $rsvps=$stmt->fetchAll();
            
            $stmt=db()->prepare('SELECT c.*,g.guest_phone,g.guest_group FROM wedding_comments c LEFT JOIN wedding_guests g ON g.id=c.guest_id WHERE c.wedding_id=? ORDER BY c.created_at DESC,c.id DESC');
            $stmt->execute([$weddingId]); $comments=$stmt->fetchAll();
            $stmt=db()->prepare('SELECT gc.*,wg.bank_name,wg.account_number,g.guest_phone FROM gift_confirmations gc LEFT JOIN wedding_gifts wg ON wg.id=gc.wedding_gift_id LEFT JOIN wedding_guests g ON g.id=gc.guest_id WHERE gc.wedding_id=? ORDER BY gc.created_at DESC,gc.id DESC');
            $stmt->execute([$weddingId]); $giftConfirmations=$stmt->fetchAll();
            $giftSummary=['total'=>count($giftConfirmations),'pending'=>0,'verified'=>0,'rejected'=>0];
            foreach ($giftConfirmations as $confirmation) { $status=(string)($confirmation['status'] ?? 'pending'); if (isset($giftSummary[$status])) $giftSummary[$status]++; }
            
            $summaryStmt=db()->prepare("SELECT COUNT(*) total, SUM(guest_id IS NOT NULL) linked_total, SUM(attendance='hadir') hadir, SUM(attendance='tidak_hadir') tidak_hadir, SUM(attendance='ragu') ragu, COALESCE(SUM(CASE WHEN attendance='hadir' THEN pax ELSE 0 END),0) pax FROM wedding_rsvps r WHERE r.wedding_id=? AND (r.guest_id IS NULL OR r.id=(SELECT r2.id FROM wedding_rsvps r2 WHERE r2.wedding_id=r.wedding_id AND r2.guest_id=r.guest_id ORDER BY r2.updated_at DESC,r2.id DESC LIMIT 1))");
            $summaryStmt->execute([$weddingId]); $summary=$summaryStmt->fetch() ?: [];
            $guestStmt=db()->prepare('SELECT COUNT(*) total,SUM(first_viewed_at IS NOT NULL) viewed FROM wedding_guests WHERE wedding_id=?');
            $guestStmt->execute([$weddingId]); $guestSummary=$guestStmt->fetch() ?: [];
            $responseRate=(int)($guestSummary['total']??0)>0 ? min(100, round(((int)($summary['linked_total']??0)/(int)$guestSummary['total'])*100)) : 0;
            
            $filterQuery=http_build_query(array_filter(['wedding_id'=>$weddingId,'q'=>$q,'attendance'=>$attendance],static fn($v)=>$v!==''));
            
            $data = get_defined_vars();
            unset($data['this']);
            return $data;
        }, 'dashboard.responses');
    }

    public function templates(Request $request, PageResponder $pages): Response
    {
        return $pages->page($request, function (): mixed {
            require_login();
            ensure_template_library_schema();
            
            $user = current_user();
            $weddingId = (int)($_POST['wedding_id'] ?? $_GET['wedding_id'] ?? 0);
            $wedding = $weddingId ? find_wedding_for_current_user($weddingId) : null;
            if ($weddingId && !$wedding) {
                http_response_code(404);
                finish_response('Undangan tidak ditemukan atau bukan milik akun Anda.');
            }
            
            if ($_SERVER['REQUEST_METHOD'] === 'POST') {
                verify_csrf();
                $template = find_wedding_template((int)post('template_id'));
                $action = (string)post('action');

                if ($action === 'create_from_template') {
                    if (!$template || $template['status'] !== 'active') {
                        flash('danger', 'Template tidak tersedia.');
                    } elseif (!template_user_can_access($template, $user)) {
                        flash('danger', 'Template premium tersedia untuk paket Basic dan Premium.');
                    } elseif (!can_create_wedding($user)) {
                        flash('danger', 'Limit undangan paket Anda sudah tercapai. Silakan upgrade paket melalui admin.');
                    } else {
                        try {
                            $newWeddingId = create_wedding_from_template_for_user($template, $user);
                            activity_log('wedding.created', 'Undangan dibuat dari katalog template.', (int)$user['id'], ['template_id' => (int)$template['id']], 'wedding', $newWeddingId);
                            flash('success', 'Template "' . $template['name'] . '" sudah disalin ke draft. Klik teks di canvas atau drag gambar ke area media untuk mengubah isi.');
                            app_redirect('dashboard/weddings/edit.php?id=' . $newWeddingId . '#builder');
                        } catch (HttpResponseException $redirect) {
                            throw $redirect;
                        } catch (Throwable $error) {
                            error_log('Create from template failed: ' . $error->getMessage());
                            flash('danger', 'Template gagal disiapkan untuk editor. Periksa database lalu coba kembali.');
                        }
                    }
                    app_redirect('dashboard/templates.php');
                }

                $mode = is_super_admin($user) && post('mode') === 'full' ? 'full' : 'design';
            
                if (!$wedding || !$template || $template['status'] !== 'active') {
                    flash('danger', 'Template atau undangan tidak tersedia.');
                } elseif (!template_user_can_access($template, $user)) {
                    flash('danger', 'Template premium tersedia untuk paket Basic dan Premium.');
                } else {
                    try {
                        apply_wedding_template((int)$wedding['id'], $template, $mode);
                        $label = $mode === 'full' ? 'layout beserta contoh konten' : 'desain dan urutan layout';
                        flash('success', 'Template "' . $template['name'] . '" berhasil diterapkan: ' . $label . '.');
                        app_redirect('dashboard/weddings/edit.php?id=' . $wedding['id'] . '#builder');
                    } catch (HttpResponseException $redirect) {
                        throw $redirect;
                    } catch (Throwable $error) {
                        error_log('Apply template failed: ' . $error->getMessage());
                        flash('danger', 'Template gagal diterapkan. Periksa database lalu coba kembali.');
                    }
                }
                app_redirect('dashboard/templates.php' . ($wedding ? '?wedding_id=' . $wedding['id'] : ''));
            }
            
            $catalogInput = $_GET;
            if ($wedding && !isset($catalogInput['event']) && !isset($catalogInput['type'])) {
                $catalogInput['type'] = $wedding['invitation_type'] ?? 'wedding';
            }
            if ($weddingId > 0) $catalogInput['wedding_id'] = $weddingId;
            $designCatalog = DesignCatalog::build(get_wedding_templates(true), $catalogInput);
            $invitationTypes = invitation_type_catalog();
            
            $data = get_defined_vars();
            unset($data['this']);
            return $data;
        }, 'dashboard.templates');
    }

    public function templatePreview(Request $request, PageResponder $pages): Response
    {
        return $pages->page($request, function (): mixed {
            require_login();
            ensure_template_library_schema();

            $template = find_wedding_template((int)getv('id'));
            if (!$template || ($template['status'] ?? '') !== 'active') {
                http_response_code(404);
                finish_response('Template tidak ditemukan atau sudah tidak aktif.');
            }

            $sampleInvitation = template_sample_invitation($template);
            $eventType = normalize_invitation_type((string)$sampleInvitation['invitation_type']);
            $typeConfig = invitation_type_catalog()[$eventType];
            $sampleMeta = decode_builder_json($sampleInvitation['invitation_meta'] ?? '');
            $samplePrimary = trim((string)($sampleMeta['primary_name'] ?? $sampleInvitation['bride_name'] ?? 'Nama Acara')) ?: 'Nama Acara';
            $sampleSecondary = trim((string)($sampleMeta['secondary_name'] ?? $sampleInvitation['groom_name'] ?? ''));

            $invitationProfile = invitation_profile($sampleInvitation);
            $definitions = default_wedding_blocks();
            $blocks = array_values(array_filter($template['blocks'], static fn(array $block): bool => !empty($block['visible'])));
            $previewImage = safe_public_url((string)($template['preview_image'] ?? ''), true) ?: fallback_cover((string)($template['event_type'] ?? 'wedding'));
            $previewDate = date('Y-m-d', strtotime('+60 days'));

            $data = get_defined_vars();
            unset($data['this']);
            return $data;
        }, 'public.template-preview');
    }

}
