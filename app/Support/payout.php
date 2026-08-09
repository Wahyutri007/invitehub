<?php
/**
 * Adana Wedding Builder payout / disbursement module (Midtrans Iris).
 *
 * Money leaves the platform through this file, so three rules are enforced
 * everywhere below:
 *   1. Balance mutations only happen inside a transaction that locked the
 *      payout_balances row with SELECT ... FOR UPDATE.
 *   2. Nothing trusts an inbound webhook payload. Iris is always re-queried
 *      for the authoritative payout status before a request is finalised.
 *   3. Creating and approving a disbursement use two different Iris API keys,
 *      mirroring the dual-control Iris itself expects.
 */

const PAYOUT_TABLES = ['payout_settings', 'payout_accounts', 'payout_balances', 'payout_ledger', 'payout_requests', 'payout_events'];

function ensure_payout_schema(): void
{
    if (!schema_write_allowed()) return;
    static $done = false;
    if ($done) return;
    $pdo = db();
    if ($pdo->inTransaction()) return;

    ensure_billing_schema();

    $pdo->exec("CREATE TABLE IF NOT EXISTS payout_settings (
        id TINYINT UNSIGNED NOT NULL PRIMARY KEY DEFAULT 1,
        requests_enabled TINYINT(1) NOT NULL DEFAULT 1,
        iris_enabled TINYINT(1) NOT NULL DEFAULT 0,
        iris_environment VARCHAR(20) NOT NULL DEFAULT 'sandbox',
        iris_creator_key_enc TEXT DEFAULT NULL,
        iris_approver_key_enc TEXT DEFAULT NULL,
        iris_notification_secret_enc TEXT DEFAULT NULL,
        auto_approve TINYINT(1) NOT NULL DEFAULT 0,
        min_amount BIGINT NOT NULL DEFAULT 50000,
        max_amount BIGINT NOT NULL DEFAULT 10000000,
        daily_limit_amount BIGINT NOT NULL DEFAULT 20000000,
        admin_fee BIGINT NOT NULL DEFAULT 0,
        request_instructions TEXT DEFAULT NULL,
        last_test_at DATETIME DEFAULT NULL,
        last_test_status VARCHAR(30) DEFAULT NULL,
        last_test_message VARCHAR(500) DEFAULT NULL,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    $pdo->exec("INSERT IGNORE INTO payout_settings (id, request_instructions) VALUES (1, 'Pencairan diproses pada hari kerja setelah diverifikasi admin. Pastikan nama rekening sama dengan nama akun Anda.')");

    $pdo->exec("CREATE TABLE IF NOT EXISTS payout_accounts (
        id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL,
        bank_code VARCHAR(40) NOT NULL,
        account_number VARCHAR(60) NOT NULL,
        account_name VARCHAR(160) NOT NULL,
        label VARCHAR(80) DEFAULT NULL,
        status ENUM('unverified','verified','blocked') NOT NULL DEFAULT 'unverified',
        verified_at DATETIME DEFAULT NULL,
        verify_message VARCHAR(300) DEFAULT NULL,
        is_default TINYINT(1) NOT NULL DEFAULT 0,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        UNIQUE KEY uq_payout_account (user_id, bank_code, account_number),
        KEY idx_payout_account_user (user_id, status),
        CONSTRAINT fk_payout_account_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

    $pdo->exec("CREATE TABLE IF NOT EXISTS payout_balances (
        user_id INT NOT NULL PRIMARY KEY,
        available_amount BIGINT NOT NULL DEFAULT 0,
        held_amount BIGINT NOT NULL DEFAULT 0,
        lifetime_credit BIGINT NOT NULL DEFAULT 0,
        lifetime_paid BIGINT NOT NULL DEFAULT 0,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        CONSTRAINT fk_payout_balance_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

    $pdo->exec("CREATE TABLE IF NOT EXISTS payout_ledger (
        id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL,
        entry_type VARCHAR(40) NOT NULL,
        direction ENUM('credit','debit') NOT NULL,
        amount BIGINT NOT NULL,
        balance_after BIGINT NOT NULL DEFAULT 0,
        reference_type VARCHAR(40) DEFAULT NULL,
        reference_id BIGINT UNSIGNED DEFAULT NULL,
        note VARCHAR(500) DEFAULT NULL,
        created_by INT DEFAULT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        KEY idx_payout_ledger_user (user_id, id),
        KEY idx_payout_ledger_ref (reference_type, reference_id),
        CONSTRAINT fk_payout_ledger_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

    $pdo->exec("CREATE TABLE IF NOT EXISTS payout_requests (
        id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        reference_code VARCHAR(50) NOT NULL UNIQUE,
        user_id INT NOT NULL,
        payout_account_id BIGINT UNSIGNED DEFAULT NULL,
        bank_code VARCHAR(40) NOT NULL,
        account_number VARCHAR(60) NOT NULL,
        account_name VARCHAR(160) NOT NULL,
        amount BIGINT NOT NULL,
        admin_fee BIGINT NOT NULL DEFAULT 0,
        net_amount BIGINT NOT NULL,
        status ENUM('pending_review','approved','processing','completed','rejected','failed','cancelled') NOT NULL DEFAULT 'pending_review',
        user_note VARCHAR(500) DEFAULT NULL,
        admin_note VARCHAR(500) DEFAULT NULL,
        iris_reference_no VARCHAR(80) DEFAULT NULL,
        iris_status VARCHAR(40) DEFAULT NULL,
        iris_payload LONGTEXT DEFAULT NULL,
        reviewed_by INT DEFAULT NULL,
        reviewed_at DATETIME DEFAULT NULL,
        disbursed_at DATETIME DEFAULT NULL,
        completed_at DATETIME DEFAULT NULL,
        last_checked_at DATETIME DEFAULT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        KEY idx_payout_request_user (user_id, created_at),
        KEY idx_payout_request_status (status, created_at),
        KEY idx_payout_request_iris (iris_reference_no),
        CONSTRAINT fk_payout_request_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
        CONSTRAINT fk_payout_request_account FOREIGN KEY (payout_account_id) REFERENCES payout_accounts(id) ON DELETE SET NULL,
        CONSTRAINT fk_payout_request_reviewer FOREIGN KEY (reviewed_by) REFERENCES users(id) ON DELETE SET NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

    $pdo->exec("CREATE TABLE IF NOT EXISTS payout_events (
        id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        payout_request_id BIGINT UNSIGNED DEFAULT NULL,
        iris_reference_no VARCHAR(80) DEFAULT NULL,
        iris_status VARCHAR(40) DEFAULT NULL,
        event_hash CHAR(64) NOT NULL,
        source VARCHAR(20) NOT NULL DEFAULT 'notification',
        processed TINYINT(1) NOT NULL DEFAULT 0,
        process_message VARCHAR(500) DEFAULT NULL,
        payload_json LONGTEXT DEFAULT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        processed_at DATETIME DEFAULT NULL,
        UNIQUE KEY uq_payout_event_hash (event_hash),
        KEY idx_payout_event_ref (iris_reference_no, created_at),
        CONSTRAINT fk_payout_event_request FOREIGN KEY (payout_request_id) REFERENCES payout_requests(id) ON DELETE SET NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

    $done = true;
}

function payout_schema_ready(): bool
{
    static $ready = null;
    if ($ready !== null) return $ready;
    try {
        $stmt = db()->prepare('SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME IN (?,?,?,?,?,?)');
        $stmt->execute(PAYOUT_TABLES);
        return $ready = ((int)$stmt->fetchColumn() === count(PAYOUT_TABLES));
    } catch (Throwable $ignored) {
        return $ready = false;
    }
}

function payout_require_schema(): void
{
    if (!payout_schema_ready()) {
        throw new RuntimeException('Modul pencairan belum siap. Jalankan Upgrade Sistem v6.8.0 terlebih dahulu.');
    }
}

function payout_settings(): array
{
    $defaults = [
        'requests_enabled' => 1,
        'iris_enabled' => 0,
        'iris_environment' => 'sandbox',
        'iris_creator_key_enc' => null,
        'iris_approver_key_enc' => null,
        'iris_notification_secret_enc' => null,
        'auto_approve' => 0,
        'min_amount' => 50000,
        'max_amount' => 10000000,
        'daily_limit_amount' => 20000000,
        'admin_fee' => 0,
        'request_instructions' => '',
        'last_test_at' => null,
        'last_test_status' => null,
        'last_test_message' => null,
    ];
    $row = $defaults;
    if (payout_schema_ready()) {
        $found = db()->query('SELECT * FROM payout_settings WHERE id=1 LIMIT 1')->fetch();
        if ($found) $row = array_merge($defaults, $found);
    }

    $row['iris_environment'] = ($row['iris_environment'] ?? 'sandbox') === 'production' ? 'production' : 'sandbox';
    $row['requests_enabled'] = (int)$row['requests_enabled'] === 1 ? 1 : 0;
    $row['iris_enabled'] = (int)$row['iris_enabled'] === 1 ? 1 : 0;
    $row['auto_approve'] = (int)$row['auto_approve'] === 1 ? 1 : 0;
    $row['min_amount'] = max(0, (int)$row['min_amount']);
    $row['max_amount'] = max(0, (int)$row['max_amount']);
    $row['daily_limit_amount'] = max(0, (int)$row['daily_limit_amount']);
    $row['admin_fee'] = max(0, (int)$row['admin_fee']);

    $row['iris_creator_key'] = payment_gateway_decrypt($row['iris_creator_key_enc'] ?? '');
    $row['iris_approver_key'] = payment_gateway_decrypt($row['iris_approver_key_enc'] ?? '');
    $row['iris_notification_secret'] = payment_gateway_decrypt($row['iris_notification_secret_enc'] ?? '');
    $row['iris_configured'] = $row['iris_enabled'] === 1 && trim((string)$row['iris_creator_key']) !== '';
    $row['iris_can_approve'] = trim((string)$row['iris_approver_key']) !== '';
    return $row;
}

function payout_status_label(string $status): string
{
    return [
        'pending_review' => 'Menunggu Review',
        'approved' => 'Disetujui',
        'processing' => 'Sedang Diproses',
        'completed' => 'Berhasil Dicairkan',
        'rejected' => 'Ditolak',
        'failed' => 'Gagal',
        'cancelled' => 'Dibatalkan',
    ][$status] ?? ucfirst(str_replace('_', ' ', $status));
}

function payout_status_class(string $status): string
{
    return match ($status) {
        'completed' => 'badge-active',
        'pending_review' => 'badge-pending',
        'approved', 'processing' => 'badge-draft',
        'rejected', 'failed', 'cancelled' => 'badge-archived',
        default => '',
    };
}

function payout_status_is_final(string $status): bool
{
    return in_array($status, ['completed', 'rejected', 'failed', 'cancelled'], true);
}

function payout_reference_code(): string
{
    for ($i = 0; $i < 8; $i++) {
        $code = 'PYO-' . date('Ymd') . '-' . strtoupper(substr(bin2hex(random_bytes(4)), 0, 8));
        $stmt = db()->prepare('SELECT id FROM payout_requests WHERE reference_code=? LIMIT 1');
        $stmt->execute([$code]);
        if (!$stmt->fetchColumn()) return $code;
    }
    return 'PYO-' . date('YmdHis') . '-' . random_int(1000, 9999);
}

/**
 * Fallback bank list so the account form still works before Iris is connected.
 * Codes follow the Iris `beneficiary_bank` naming.
 */
function payout_fallback_banks(): array
{
    return [
        ['code' => 'bca', 'name' => 'Bank Central Asia (BCA)'],
        ['code' => 'bni', 'name' => 'Bank Negara Indonesia (BNI)'],
        ['code' => 'bri', 'name' => 'Bank Rakyat Indonesia (BRI)'],
        ['code' => 'mandiri', 'name' => 'Bank Mandiri'],
        ['code' => 'bsi', 'name' => 'Bank Syariah Indonesia (BSI)'],
        ['code' => 'cimb', 'name' => 'CIMB Niaga'],
        ['code' => 'permata', 'name' => 'Bank Permata'],
        ['code' => 'danamon', 'name' => 'Bank Danamon'],
        ['code' => 'bii', 'name' => 'Maybank Indonesia'],
        ['code' => 'btn', 'name' => 'Bank Tabungan Negara (BTN)'],
        ['code' => 'mega', 'name' => 'Bank Mega'],
        ['code' => 'ocbc', 'name' => 'OCBC NISP'],
        ['code' => 'panin', 'name' => 'Panin Bank'],
        ['code' => 'sinarmas', 'name' => 'Bank Sinarmas'],
        ['code' => 'gopay', 'name' => 'Gopay'],
    ];
}

// ---------------------------------------------------------------------------
// Iris API client
// ---------------------------------------------------------------------------

function iris_api_base(string $environment): string
{
    return $environment === 'production'
        ? 'https://app.midtrans.com/iris/api/v1'
        : 'https://app.sandbox.midtrans.com/iris/api/v1';
}

function iris_error_message(array $data, int $status): string
{
    if (!empty($data['errors'])) {
        $errors = is_array($data['errors']) ? $data['errors'] : [$data['errors']];
        $flat = [];
        array_walk_recursive($errors, static function ($item) use (&$flat): void { $flat[] = (string)$item; });
        if ($flat) return limit_text(implode(' ', $flat), 300);
    }
    foreach (['error_message', 'message', 'status_message'] as $key) {
        if (!empty($data[$key]) && is_string($data[$key])) return limit_text($data[$key], 300);
    }
    return 'HTTP ' . $status;
}

/**
 * Iris speaks the same Basic-auth JSON dialect as the core Midtrans API, so the
 * transport is shared; only the error envelope differs.
 */
function iris_request(string $environment, string $method, string $path, string $apiKey, ?array $payload = null, bool $allowHttpErrors = false): array
{
    if (trim($apiKey) === '') throw new RuntimeException('API key Iris belum tersedia. Lengkapi konfigurasi payout terlebih dahulu.');
    $url = iris_api_base($environment) . '/' . ltrim($path, '/');
    $response = midtrans_http_json($method, $url, $apiKey, $payload, true);
    $status = (int)$response['http_status'];
    if (!$allowHttpErrors && ($status < 200 || $status >= 300)) {
        throw new RuntimeException('Iris menolak permintaan: ' . iris_error_message((array)$response['data'], $status));
    }
    return $response;
}

function iris_balance(array $settings): int
{
    $response = iris_request((string)$settings['iris_environment'], 'GET', 'balance', (string)$settings['iris_creator_key']);
    return (int)round((float)($response['data']['balance'] ?? 0));
}

function iris_bank_list(array $settings): array
{
    if (empty($settings['iris_creator_key'])) return payout_fallback_banks();
    try {
        $response = iris_request((string)$settings['iris_environment'], 'GET', 'beneficiary_bank', (string)$settings['iris_creator_key']);
        $banks = $response['data']['beneficiary_banks'] ?? [];
        $clean = [];
        foreach ((array)$banks as $bank) {
            $code = trim((string)($bank['code'] ?? ''));
            if ($code === '') continue;
            $clean[] = ['code' => $code, 'name' => trim((string)($bank['name'] ?? $code))];
        }
        return $clean ?: payout_fallback_banks();
    } catch (Throwable $ignored) {
        return payout_fallback_banks();
    }
}

/**
 * Returns ['verified' => bool, 'account_name' => string, 'bank_name' => string, 'message' => string].
 *
 * A rejection by the bank (HTTP 4xx other than auth) means the account details
 * are wrong and must block the save. An auth or connectivity failure means our
 * own Iris credentials are broken — an operator problem that must not stop
 * every user from registering a bank account, so it degrades to "unverified".
 */
function iris_validate_account(array $settings, string $bankCode, string $accountNumber): array
{
    $query = 'account_validation?bank=' . rawurlencode($bankCode) . '&account=' . rawurlencode($accountNumber);
    $response = iris_request((string)$settings['iris_environment'], 'GET', $query, (string)$settings['iris_creator_key'], null, true);
    $status = (int)$response['http_status'];
    $data = (array)$response['data'];

    if ($status >= 200 && $status < 300) {
        $name = trim((string)($data['account_name'] ?? ''));
        if ($name === '') {
            return ['verified' => false, 'account_name' => '', 'bank_name' => $bankCode, 'message' => 'Iris tidak mengembalikan nama pemilik rekening.'];
        }
        return [
            'verified' => true,
            'account_name' => $name,
            'bank_name' => trim((string)($data['bank_name'] ?? $bankCode)),
            'message' => 'Terverifikasi Iris: ' . trim((string)($data['bank_name'] ?? $bankCode)) . '.',
        ];
    }

    if (in_array($status, [401, 403], true) || $status === 0 || $status >= 500) {
        return [
            'verified' => false,
            'account_name' => '',
            'bank_name' => $bankCode,
            'message' => 'Verifikasi Iris tidak tersedia (HTTP ' . $status . '). Rekening disimpan sebagai belum terverifikasi.',
        ];
    }

    throw new RuntimeException('Rekening ditolak bank: ' . iris_error_message($data, $status));
}

/**
 * Iris keys are issued in the Iris portal and look nothing like the Snap keys
 * on the Midtrans dashboard. Pasting a Snap key here only yields an opaque 401,
 * so name the mistake directly.
 */
function iris_key_is_snap_key(string $key): bool
{
    return (bool)preg_match('/^(SB-)?Mid-(client|server)-/i', trim($key));
}

function iris_test_connection(array $settings): array
{
    $creatorKey = trim((string)($settings['iris_creator_key'] ?? ''));
    if ($creatorKey === '') {
        throw new RuntimeException('Creator API Key belum diisi.');
    }
    if (iris_key_is_snap_key($creatorKey)) {
        throw new RuntimeException('Key yang diisi adalah Snap Client/Server Key Midtrans, bukan Iris API Key. Ambil Creator & Approver API Key dari Iris Portal (Settings → API Key), bukan dari dashboard Midtrans.');
    }
    if (iris_key_is_snap_key((string)($settings['iris_approver_key'] ?? ''))) {
        throw new RuntimeException('Approver API Key masih berisi Snap Key Midtrans. Ambil Approver API Key dari Iris Portal.');
    }
    $balance = iris_balance($settings);
    $message = 'Creator Key valid. Saldo Iris: ' . format_rupiah($balance) . '.';

    if (trim((string)($settings['iris_approver_key'] ?? '')) !== '') {
        $probe = iris_request((string)$settings['iris_environment'], 'GET', 'balance', (string)$settings['iris_approver_key'], null, true);
        $status = (int)$probe['http_status'];
        $message .= in_array($status, [401, 403], true)
            ? ' Approver Key ditolak Iris (HTTP ' . $status . ') — periksa kembali key-nya.'
            : ' Approver Key diterima Iris.';
    } else {
        $message .= ' Approver Key belum diisi, approval harus dilakukan di portal Iris.';
    }
    return ['ok' => true, 'balance' => $balance, 'message' => $message];
}

function iris_create_payout(array $settings, array $request): string
{
    $payload = ['payouts' => [[
        'beneficiary_name' => limit_text((string)$request['account_name'], 100),
        'beneficiary_account' => (string)$request['account_number'],
        'beneficiary_bank' => (string)$request['bank_code'],
        'amount' => (string)(int)$request['net_amount'],
        'notes' => limit_text((string)$request['reference_code'], 100),
    ]]];
    $response = iris_request((string)$settings['iris_environment'], 'POST', 'payouts', (string)$settings['iris_creator_key'], $payload);
    $first = $response['data']['payouts'][0] ?? [];
    $referenceNo = trim((string)($first['reference_no'] ?? ''));
    if ($referenceNo === '') {
        throw new RuntimeException('Iris tidak mengembalikan reference_no untuk payout ini.');
    }
    return $referenceNo;
}

function iris_approve_payout(array $settings, string $referenceNo, string $otp = ''): array
{
    $payload = ['reference_nos' => [$referenceNo]];
    if (trim($otp) !== '') $payload['otp'] = trim($otp);
    return (array)iris_request((string)$settings['iris_environment'], 'POST', 'payouts/approve', (string)$settings['iris_approver_key'], $payload)['data'];
}

function iris_reject_payout(array $settings, string $referenceNo, string $reason): array
{
    $payload = ['reference_nos' => [$referenceNo], 'reject_reason' => limit_text($reason, 200)];
    return (array)iris_request((string)$settings['iris_environment'], 'POST', 'payouts/reject', (string)$settings['iris_approver_key'], $payload)['data'];
}

function iris_fetch_payout(array $settings, string $referenceNo): array
{
    $response = iris_request((string)$settings['iris_environment'], 'GET', 'payouts/' . rawurlencode($referenceNo), (string)$settings['iris_creator_key']);
    return (array)$response['data'];
}

/**
 * Maps an Iris payout status onto the local request status.
 */
function iris_map_status(string $irisStatus): string
{
    return [
        'queued' => 'processing',
        'pending' => 'processing',
        'processed' => 'processing',
        'on_hold' => 'processing',
        'completed' => 'completed',
        'failed' => 'failed',
        'rejected' => 'rejected',
    ][strtolower(trim($irisStatus))] ?? 'processing';
}

// ---------------------------------------------------------------------------
// Balance & ledger
// ---------------------------------------------------------------------------

function payout_balance(int $userId): array
{
    if ($userId < 1 || !payout_schema_ready()) {
        return ['user_id' => $userId, 'available_amount' => 0, 'held_amount' => 0, 'lifetime_credit' => 0, 'lifetime_paid' => 0];
    }
    $stmt = db()->prepare('SELECT * FROM payout_balances WHERE user_id=? LIMIT 1');
    $stmt->execute([$userId]);
    $row = $stmt->fetch();
    if (!$row) {
        return ['user_id' => $userId, 'available_amount' => 0, 'held_amount' => 0, 'lifetime_credit' => 0, 'lifetime_paid' => 0];
    }
    foreach (['available_amount', 'held_amount', 'lifetime_credit', 'lifetime_paid'] as $key) {
        $row[$key] = (int)$row[$key];
    }
    return $row;
}

/**
 * Locks and returns the balance row. Must run inside an open transaction.
 */
function payout_lock_balance(int $userId): array
{
    $pdo = db();
    if (!$pdo->inTransaction()) throw new RuntimeException('Saldo hanya boleh dikunci di dalam transaksi.');
    $pdo->prepare('INSERT IGNORE INTO payout_balances (user_id) VALUES (?)')->execute([$userId]);
    $stmt = $pdo->prepare('SELECT * FROM payout_balances WHERE user_id=? FOR UPDATE');
    $stmt->execute([$userId]);
    $row = $stmt->fetch();
    if (!$row) throw new RuntimeException('Saldo user tidak dapat dikunci.');
    foreach (['available_amount', 'held_amount', 'lifetime_credit', 'lifetime_paid'] as $key) {
        $row[$key] = (int)$row[$key];
    }
    return $row;
}

function payout_ledger_write(int $userId, string $entryType, string $direction, int $amount, int $balanceAfter, ?string $referenceType = null, ?int $referenceId = null, string $note = '', ?int $createdBy = null): void
{
    $stmt = db()->prepare('INSERT INTO payout_ledger (user_id, entry_type, direction, amount, balance_after, reference_type, reference_id, note, created_by) VALUES (?,?,?,?,?,?,?,?,?)');
    $stmt->execute([
        $userId,
        substr($entryType, 0, 40),
        $direction === 'credit' ? 'credit' : 'debit',
        $amount,
        $balanceAfter,
        $referenceType ? substr($referenceType, 0, 40) : null,
        $referenceId,
        $note !== '' ? limit_text($note, 500) : null,
        $createdBy,
    ]);
}

/**
 * Adds (or removes, with a negative amount) spendable balance for a user.
 * This is the integration point for any commission/revenue-share logic.
 */
function payout_adjust_balance(int $userId, int $amount, string $entryType, string $note = '', ?int $adminId = null, ?string $referenceType = null, ?int $referenceId = null): int
{
    payout_require_schema();
    if ($userId < 1) throw new RuntimeException('User tujuan saldo tidak valid.');
    if ($amount === 0) throw new RuntimeException('Nominal penyesuaian saldo tidak boleh nol.');

    $pdo = db();
    $ownTransaction = !$pdo->inTransaction();
    if ($ownTransaction) $pdo->beginTransaction();
    try {
        $balance = payout_lock_balance($userId);
        $available = $balance['available_amount'] + $amount;
        if ($available < 0) throw new RuntimeException('Saldo tersedia tidak mencukupi untuk pengurangan ini.');

        if ($amount > 0) {
            $pdo->prepare('UPDATE payout_balances SET available_amount=?, lifetime_credit=lifetime_credit+? WHERE user_id=?')
                ->execute([$available, $amount, $userId]);
        } else {
            $pdo->prepare('UPDATE payout_balances SET available_amount=? WHERE user_id=?')->execute([$available, $userId]);
        }
        payout_ledger_write($userId, $entryType, $amount > 0 ? 'credit' : 'debit', abs($amount), $available, $referenceType, $referenceId, $note, $adminId);
        if ($ownTransaction) $pdo->commit();
        return $available;
    } catch (Throwable $error) {
        if ($ownTransaction && $pdo->inTransaction()) $pdo->rollBack();
        throw $error;
    }
}

function payout_daily_used(int $userId): int
{
    $stmt = db()->prepare("SELECT COALESCE(SUM(amount),0) FROM payout_requests WHERE user_id=? AND status NOT IN ('rejected','failed','cancelled') AND created_at >= CURDATE()");
    $stmt->execute([$userId]);
    return (int)$stmt->fetchColumn();
}

// ---------------------------------------------------------------------------
// Beneficiary accounts
// ---------------------------------------------------------------------------

function payout_account_save(int $userId, string $bankCode, string $accountNumber, string $accountName, string $label = ''): int
{
    payout_require_schema();
    $bankCode = strtolower(trim($bankCode));
    $accountNumber = preg_replace('/[^0-9]/', '', trim($accountNumber));
    $accountName = trim($accountName);
    if ($bankCode === '' || !preg_match('/^[a-z0-9_]{2,40}$/', $bankCode)) throw new RuntimeException('Kode bank tidak valid.');
    if ($accountNumber === '' || strlen($accountNumber) < 6 || strlen($accountNumber) > 30) throw new RuntimeException('Nomor rekening harus 6-30 digit angka.');
    if ($accountName === '' || mb_strlen($accountName) > 160) throw new RuntimeException('Nama pemilik rekening wajib diisi (maksimal 160 karakter).');

    $settings = payout_settings();
    $status = 'unverified';
    $verifyMessage = 'Rekening belum diverifikasi ke Iris.';
    if (!empty($settings['iris_configured'])) {
        $validated = iris_validate_account($settings, $bankCode, $accountNumber);
        $verifyMessage = (string)$validated['message'];
        if (!empty($validated['verified'])) {
            $accountName = (string)$validated['account_name'];
            $status = 'verified';
        }
    }

    $existing = db()->prepare('SELECT id FROM payout_accounts WHERE user_id=? AND bank_code=? AND account_number=? LIMIT 1');
    $existing->execute([$userId, $bankCode, $accountNumber]);
    $accountId = (int)$existing->fetchColumn();

    if ($accountId > 0) {
        db()->prepare('UPDATE payout_accounts SET account_name=?, label=?, status=IF(status=\'blocked\',\'blocked\',?), verified_at=?, verify_message=? WHERE id=?')
            ->execute([$accountName, limit_text($label, 80) ?: null, $status, $status === 'verified' ? date('Y-m-d H:i:s') : null, $verifyMessage, $accountId]);
    } else {
        db()->prepare('INSERT INTO payout_accounts (user_id, bank_code, account_number, account_name, label, status, verified_at, verify_message) VALUES (?,?,?,?,?,?,?,?)')
            ->execute([$userId, $bankCode, $accountNumber, $accountName, limit_text($label, 80) ?: null, $status, $status === 'verified' ? date('Y-m-d H:i:s') : null, $verifyMessage]);
        $accountId = (int)db()->lastInsertId();
    }

    $hasDefault = db()->prepare('SELECT COUNT(*) FROM payout_accounts WHERE user_id=? AND is_default=1');
    $hasDefault->execute([$userId]);
    if ((int)$hasDefault->fetchColumn() === 0) {
        db()->prepare('UPDATE payout_accounts SET is_default=1 WHERE id=?')->execute([$accountId]);
    }

    activity_log('payout.account_saved', 'Rekening pencairan disimpan (' . $bankCode . ').', $userId, ['account_id' => $accountId, 'status' => $status], 'payout_account', $accountId);
    return $accountId;
}

function payout_account_set_default(int $userId, int $accountId): void
{
    payout_require_schema();
    $stmt = db()->prepare('SELECT id FROM payout_accounts WHERE id=? AND user_id=? LIMIT 1');
    $stmt->execute([$accountId, $userId]);
    if (!$stmt->fetchColumn()) throw new RuntimeException('Rekening tidak ditemukan.');
    db()->prepare('UPDATE payout_accounts SET is_default=0 WHERE user_id=?')->execute([$userId]);
    db()->prepare('UPDATE payout_accounts SET is_default=1 WHERE id=? AND user_id=?')->execute([$accountId, $userId]);
}

function payout_account_delete(int $userId, int $accountId): void
{
    payout_require_schema();
    $inUse = db()->prepare("SELECT COUNT(*) FROM payout_requests WHERE payout_account_id=? AND status IN ('pending_review','approved','processing')");
    $inUse->execute([$accountId]);
    if ((int)$inUse->fetchColumn() > 0) throw new RuntimeException('Rekening sedang dipakai pengajuan yang belum selesai.');
    db()->prepare('DELETE FROM payout_accounts WHERE id=? AND user_id=?')->execute([$accountId, $userId]);
}

function payout_accounts_for(int $userId): array
{
    if (!payout_schema_ready()) return [];
    $stmt = db()->prepare('SELECT * FROM payout_accounts WHERE user_id=? ORDER BY is_default DESC, id DESC');
    $stmt->execute([$userId]);
    return $stmt->fetchAll();
}

// ---------------------------------------------------------------------------
// Request lifecycle
// ---------------------------------------------------------------------------

function payout_request_create(int $userId, int $accountId, int $amount, string $userNote = ''): array
{
    payout_require_schema();
    $settings = payout_settings();
    if (empty($settings['requests_enabled'])) {
        throw new RuntimeException('Pengajuan pencairan sedang ditutup oleh admin.');
    }

    $accountStmt = db()->prepare('SELECT * FROM payout_accounts WHERE id=? AND user_id=? LIMIT 1');
    $accountStmt->execute([$accountId, $userId]);
    $account = $accountStmt->fetch();
    if (!$account) throw new RuntimeException('Rekening tujuan tidak ditemukan.');
    if ($account['status'] === 'blocked') throw new RuntimeException('Rekening ini diblokir oleh admin.');

    $fee = (int)$settings['admin_fee'];
    if ($amount < (int)$settings['min_amount']) {
        throw new RuntimeException('Minimal pencairan ' . format_rupiah((int)$settings['min_amount']) . '.');
    }
    if ((int)$settings['max_amount'] > 0 && $amount > (int)$settings['max_amount']) {
        throw new RuntimeException('Maksimal pencairan ' . format_rupiah((int)$settings['max_amount']) . ' per pengajuan.');
    }
    if ($amount <= $fee) {
        throw new RuntimeException('Nominal harus lebih besar dari biaya admin ' . format_rupiah($fee) . '.');
    }
    if ((int)$settings['daily_limit_amount'] > 0 && (payout_daily_used($userId) + $amount) > (int)$settings['daily_limit_amount']) {
        throw new RuntimeException('Limit pencairan harian ' . format_rupiah((int)$settings['daily_limit_amount']) . ' akan terlampaui.');
    }

    // Consumed only once every cheap validation passed, so a user who mistypes
    // an amount does not burn their hourly quota on requests that never existed.
    $limit = rate_limit_consume('payout.request', (string)$userId, 5, 3600);
    if (empty($limit['allowed'])) {
        throw new RuntimeException('Terlalu banyak pengajuan pencairan. Coba lagi dalam ' . max(1, (int)ceil(((int)$limit['retry_after']) / 60)) . ' menit.');
    }

    $pdo = db();
    $pdo->beginTransaction();
    try {
        $balance = payout_lock_balance($userId);
        if ($balance['available_amount'] < $amount) {
            throw new RuntimeException('Saldo tersedia hanya ' . format_rupiah($balance['available_amount']) . '.');
        }
        $available = $balance['available_amount'] - $amount;
        $pdo->prepare('UPDATE payout_balances SET available_amount=?, held_amount=held_amount+? WHERE user_id=?')
            ->execute([$available, $amount, $userId]);

        $reference = payout_reference_code();
        $insert = $pdo->prepare('INSERT INTO payout_requests (reference_code, user_id, payout_account_id, bank_code, account_number, account_name, amount, admin_fee, net_amount, user_note) VALUES (?,?,?,?,?,?,?,?,?,?)');
        $insert->execute([
            $reference,
            $userId,
            (int)$account['id'],
            (string)$account['bank_code'],
            (string)$account['account_number'],
            (string)$account['account_name'],
            $amount,
            $fee,
            $amount - $fee,
            $userNote !== '' ? limit_text($userNote, 500) : null,
        ]);
        $requestId = (int)$pdo->lastInsertId();
        payout_ledger_write($userId, 'hold_withdrawal', 'debit', $amount, $available, 'payout_request', $requestId, 'Saldo ditahan untuk pengajuan ' . $reference);
        $pdo->commit();
    } catch (Throwable $error) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        throw $error;
    }

    activity_log('payout.requested', 'Pengajuan pencairan ' . $reference . ' sebesar ' . format_rupiah($amount) . '.', $userId, ['request_id' => $requestId], 'payout_request', $requestId);
    try {
        notification_notify_super_admins(
            'system',
            'Pengajuan pencairan baru',
            'Pengajuan ' . $reference . ' sebesar ' . format_rupiah($amount) . ' menunggu review.',
            'dashboard/admin/payouts.php#request-' . $requestId,
            'payout_request',
            $requestId,
            'payout-request-' . $requestId
        );
    } catch (Throwable $ignored) {
        // A failed notification must not undo an accepted request.
    }
    return ['id' => $requestId, 'reference_code' => $reference];
}

/**
 * Returns held funds to the spendable balance and closes the request.
 */
function payout_release_hold(int $requestId, string $finalStatus, string $note, ?int $adminId = null): void
{
    $pdo = db();
    $ownTransaction = !$pdo->inTransaction();
    if ($ownTransaction) $pdo->beginTransaction();
    try {
        $stmt = $pdo->prepare('SELECT * FROM payout_requests WHERE id=? FOR UPDATE');
        $stmt->execute([$requestId]);
        $request = $stmt->fetch();
        if (!$request) throw new RuntimeException('Pengajuan pencairan tidak ditemukan.');
        if (payout_status_is_final((string)$request['status'])) {
            if ($ownTransaction) $pdo->commit();
            return;
        }

        $userId = (int)$request['user_id'];
        $amount = (int)$request['amount'];
        $balance = payout_lock_balance($userId);
        $available = $balance['available_amount'] + $amount;
        $held = max(0, $balance['held_amount'] - $amount);
        $pdo->prepare('UPDATE payout_balances SET available_amount=?, held_amount=? WHERE user_id=?')->execute([$available, $held, $userId]);
        payout_ledger_write($userId, 'release_withdrawal', 'credit', $amount, $available, 'payout_request', $requestId, $note ?: 'Saldo dikembalikan.', $adminId);

        $pdo->prepare('UPDATE payout_requests SET status=?, admin_note=COALESCE(?, admin_note), reviewed_by=COALESCE(?, reviewed_by), reviewed_at=COALESCE(reviewed_at, NOW()) WHERE id=?')
            ->execute([$finalStatus, $note !== '' ? limit_text($note, 500) : null, $adminId, $requestId]);
        if ($ownTransaction) $pdo->commit();
    } catch (Throwable $error) {
        if ($ownTransaction && $pdo->inTransaction()) $pdo->rollBack();
        throw $error;
    }
}

function payout_settle_hold(int $requestId): void
{
    $pdo = db();
    $ownTransaction = !$pdo->inTransaction();
    if ($ownTransaction) $pdo->beginTransaction();
    try {
        $stmt = $pdo->prepare('SELECT * FROM payout_requests WHERE id=? FOR UPDATE');
        $stmt->execute([$requestId]);
        $request = $stmt->fetch();
        if (!$request) throw new RuntimeException('Pengajuan pencairan tidak ditemukan.');
        if (payout_status_is_final((string)$request['status'])) {
            if ($ownTransaction) $pdo->commit();
            return;
        }

        $userId = (int)$request['user_id'];
        $amount = (int)$request['amount'];
        $balance = payout_lock_balance($userId);
        $held = max(0, $balance['held_amount'] - $amount);
        $pdo->prepare('UPDATE payout_balances SET held_amount=?, lifetime_paid=lifetime_paid+? WHERE user_id=?')->execute([$held, $amount, $userId]);
        payout_ledger_write($userId, 'debit_withdrawal', 'debit', $amount, $balance['available_amount'], 'payout_request', $requestId, 'Pencairan ' . $request['reference_code'] . ' berhasil.');

        $pdo->prepare("UPDATE payout_requests SET status='completed', completed_at=COALESCE(completed_at, NOW()) WHERE id=?")->execute([$requestId]);
        if ($ownTransaction) $pdo->commit();
    } catch (Throwable $error) {
        if ($ownTransaction && $pdo->inTransaction()) $pdo->rollBack();
        throw $error;
    }
}

function payout_request_cancel(int $requestId, int $userId): void
{
    payout_require_schema();
    $stmt = db()->prepare('SELECT * FROM payout_requests WHERE id=? AND user_id=? LIMIT 1');
    $stmt->execute([$requestId, $userId]);
    $request = $stmt->fetch();
    if (!$request) throw new RuntimeException('Pengajuan tidak ditemukan.');
    if ((string)$request['status'] !== 'pending_review') {
        throw new RuntimeException('Pengajuan hanya bisa dibatalkan selama masih menunggu review.');
    }
    payout_release_hold($requestId, 'cancelled', 'Dibatalkan oleh pemilik akun.');
    activity_log('payout.cancelled', 'Pengajuan ' . $request['reference_code'] . ' dibatalkan user.', $userId, [], 'payout_request', $requestId);
}

/**
 * Approves a request and, when Iris is connected, creates + approves the
 * matching disbursement. Without an approver key the payout is left waiting
 * for approval inside the Iris portal instead of silently stalling.
 */
function payout_request_approve(int $requestId, int $adminId, string $otp = '', string $adminNote = ''): array
{
    payout_require_schema();
    $settings = payout_settings();

    $stmt = db()->prepare('SELECT * FROM payout_requests WHERE id=? LIMIT 1');
    $stmt->execute([$requestId]);
    $request = $stmt->fetch();
    if (!$request) throw new RuntimeException('Pengajuan tidak ditemukan.');
    if ((string)$request['status'] !== 'pending_review') {
        throw new RuntimeException('Pengajuan ini sudah diproses (' . payout_status_label((string)$request['status']) . ').');
    }

    db()->prepare("UPDATE payout_requests SET status='approved', reviewed_by=?, reviewed_at=NOW(), admin_note=? WHERE id=? AND status='pending_review'")
        ->execute([$adminId, $adminNote !== '' ? limit_text($adminNote, 500) : null, $requestId]);

    if (empty($settings['iris_configured'])) {
        activity_log('payout.approved_manual', 'Pengajuan ' . $request['reference_code'] . ' disetujui tanpa Iris (transfer manual).', $adminId, [], 'payout_request', $requestId);
        payout_notify_user((int)$request['user_id'], $requestId, 'Pencairan disetujui', 'Pengajuan ' . $request['reference_code'] . ' disetujui dan akan ditransfer manual oleh admin.');
        return ['status' => 'approved', 'message' => 'Pengajuan disetujui. Iris belum aktif, transfer diproses manual lalu tandai selesai.'];
    }

    if ((string)$settings['iris_environment'] === 'production' && stripos(BASE_URL, 'https://') !== 0) {
        throw new RuntimeException('Mode Production Iris membutuhkan BASE_URL HTTPS.');
    }

    try {
        $referenceNo = iris_create_payout($settings, $request);
    } catch (Throwable $error) {
        db()->prepare("UPDATE payout_requests SET status='pending_review', reviewed_by=NULL, reviewed_at=NULL WHERE id=?")->execute([$requestId]);
        throw new RuntimeException('Payout gagal dibuat di Iris: ' . $error->getMessage());
    }

    db()->prepare("UPDATE payout_requests SET status='processing', iris_reference_no=?, iris_status='queued', disbursed_at=NOW(), last_checked_at=NOW() WHERE id=?")
        ->execute([$referenceNo, $requestId]);
    activity_log('payout.disbursement_created', 'Payout Iris ' . $referenceNo . ' dibuat untuk ' . $request['reference_code'] . '.', $adminId, ['reference_no' => $referenceNo], 'payout_request', $requestId);

    $message = 'Payout dibuat di Iris (' . $referenceNo . ').';
    if (!empty($settings['iris_can_approve'])) {
        try {
            iris_approve_payout($settings, $referenceNo, $otp);
            $message .= ' Approval terkirim.';
            activity_log('payout.disbursement_approved', 'Payout Iris ' . $referenceNo . ' disetujui.', $adminId, [], 'payout_request', $requestId);
        } catch (Throwable $error) {
            $message .= ' Approval gagal: ' . $error->getMessage() . ' Setujui manual di portal Iris.';
        }
    } else {
        $message .= ' Approver Key belum diisi — setujui payout ini di portal Iris.';
    }

    try {
        payout_request_sync($requestId);
    } catch (Throwable $ignored) {
        // Status sync is best-effort; the webhook or a manual sync will catch up.
    }
    payout_notify_user((int)$request['user_id'], $requestId, 'Pencairan diproses', 'Pengajuan ' . $request['reference_code'] . ' sedang diproses ke rekening Anda.');
    return ['status' => 'processing', 'message' => $message];
}

function payout_request_reject(int $requestId, int $adminId, string $reason): array
{
    payout_require_schema();
    if (trim($reason) === '') throw new RuntimeException('Alasan penolakan wajib diisi.');

    $stmt = db()->prepare('SELECT * FROM payout_requests WHERE id=? LIMIT 1');
    $stmt->execute([$requestId]);
    $request = $stmt->fetch();
    if (!$request) throw new RuntimeException('Pengajuan tidak ditemukan.');
    if (payout_status_is_final((string)$request['status'])) {
        throw new RuntimeException('Pengajuan ini sudah final (' . payout_status_label((string)$request['status']) . ').');
    }

    $referenceNo = trim((string)($request['iris_reference_no'] ?? ''));
    if ($referenceNo !== '') {
        $settings = payout_settings();
        if (empty($settings['iris_can_approve'])) {
            throw new RuntimeException('Payout sudah dikirim ke Iris. Isi Approver Key atau tolak payout ' . $referenceNo . ' dari portal Iris terlebih dahulu.');
        }
        iris_reject_payout($settings, $referenceNo, $reason);
    }

    payout_release_hold($requestId, 'rejected', $reason, $adminId);
    activity_log('payout.rejected', 'Pengajuan ' . $request['reference_code'] . ' ditolak: ' . limit_text($reason, 200), $adminId, [], 'payout_request', $requestId);
    payout_notify_user((int)$request['user_id'], $requestId, 'Pencairan ditolak', 'Pengajuan ' . $request['reference_code'] . ' ditolak. Alasan: ' . limit_text($reason, 200) . '. Saldo sudah dikembalikan.');
    return ['status' => 'rejected'];
}

/**
 * Marks a non-Iris (manually transferred) payout as done.
 */
function payout_request_mark_paid(int $requestId, int $adminId, string $note = ''): void
{
    payout_require_schema();
    $stmt = db()->prepare('SELECT * FROM payout_requests WHERE id=? LIMIT 1');
    $stmt->execute([$requestId]);
    $request = $stmt->fetch();
    if (!$request) throw new RuntimeException('Pengajuan tidak ditemukan.');
    if (trim((string)($request['iris_reference_no'] ?? '')) !== '') {
        throw new RuntimeException('Pengajuan ini dikirim lewat Iris. Gunakan Sinkronkan Status, bukan penandaan manual.');
    }
    if ((string)$request['status'] !== 'approved') {
        throw new RuntimeException('Hanya pengajuan berstatus Disetujui yang bisa ditandai selesai manual.');
    }
    payout_settle_hold($requestId);
    db()->prepare('UPDATE payout_requests SET admin_note=COALESCE(?, admin_note) WHERE id=?')
        ->execute([$note !== '' ? limit_text($note, 500) : null, $requestId]);
    activity_log('payout.marked_paid', 'Pengajuan ' . $request['reference_code'] . ' ditandai selesai manual.', $adminId, [], 'payout_request', $requestId);
    payout_notify_user((int)$request['user_id'], $requestId, 'Pencairan berhasil', 'Pengajuan ' . $request['reference_code'] . ' sudah ditransfer.');
}

function payout_notify_user(int $userId, int $requestId, string $title, string $message): void
{
    $slug = strtolower(trim((string)preg_replace('/[^a-z0-9]+/i', '-', $title), '-'));
    // Balance adjustments carry no request id, so they need a per-event key or
    // the dedupe index would swallow every notification after the first.
    $dedupe = $requestId > 0
        ? 'payout-' . $requestId . '-' . $slug
        : 'payout-balance-' . $slug . '-' . date('YmdHis') . '-' . bin2hex(random_bytes(3));
    try {
        notification_create(
            $userId,
            'system',
            $title,
            $message,
            $requestId > 0 ? 'dashboard/payouts.php#request-' . $requestId : 'dashboard/payouts.php',
            'payout_request',
            $requestId > 0 ? $requestId : null,
            $dedupe
        );
    } catch (Throwable $ignored) {
        // Notification delivery is never allowed to break a money transition.
    }
}

function payout_log_event(array $payload, string $source, ?int $requestId, string $referenceNo, string $irisStatus): int
{
    $raw = json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    $hash = hash('sha256', $source . '|' . (string)$raw);
    $stmt = db()->prepare('INSERT IGNORE INTO payout_events (payout_request_id, iris_reference_no, iris_status, event_hash, source, payload_json) VALUES (?,?,?,?,?,?)');
    $stmt->execute([$requestId, $referenceNo ?: null, $irisStatus ?: null, $hash, $source, $raw]);
    $insertedId = (int)db()->lastInsertId();
    if ($insertedId > 0) return $insertedId;
    $find = db()->prepare('SELECT id FROM payout_events WHERE event_hash=? LIMIT 1');
    $find->execute([$hash]);
    return (int)$find->fetchColumn();
}

/**
 * Pulls the authoritative payout status from Iris and applies it locally.
 * Webhooks only ever act as a trigger for this function.
 */
function payout_request_sync(int $requestId, string $source = 'sync'): array
{
    payout_require_schema();
    $stmt = db()->prepare('SELECT * FROM payout_requests WHERE id=? LIMIT 1');
    $stmt->execute([$requestId]);
    $request = $stmt->fetch();
    if (!$request) throw new RuntimeException('Pengajuan tidak ditemukan.');

    $referenceNo = trim((string)($request['iris_reference_no'] ?? ''));
    if ($referenceNo === '') throw new RuntimeException('Pengajuan ini belum dikirim ke Iris.');

    $settings = payout_settings();
    $payload = iris_fetch_payout($settings, $referenceNo);
    $irisStatus = strtolower(trim((string)($payload['status'] ?? '')));
    if ($irisStatus === '') throw new RuntimeException('Iris tidak mengembalikan status payout.');

    $eventId = payout_log_event($payload, $source, $requestId, $referenceNo, $irisStatus);
    $mapped = iris_map_status($irisStatus);

    db()->prepare('UPDATE payout_requests SET iris_status=?, iris_payload=?, last_checked_at=NOW() WHERE id=?')
        ->execute([$irisStatus, json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), $requestId]);

    if (!payout_status_is_final((string)$request['status'])) {
        if ($mapped === 'completed') {
            payout_settle_hold($requestId);
            payout_notify_user((int)$request['user_id'], $requestId, 'Pencairan berhasil', 'Dana pengajuan ' . $request['reference_code'] . ' sudah dikirim ke rekening Anda.');
        } elseif ($mapped === 'failed' || $mapped === 'rejected') {
            $reason = limit_text((string)($payload['error_message'] ?? $payload['reject_reason'] ?? 'Ditolak/gagal di Iris.'), 300);
            payout_release_hold($requestId, $mapped, $reason);
            payout_notify_user((int)$request['user_id'], $requestId, 'Pencairan gagal', 'Pengajuan ' . $request['reference_code'] . ' gagal: ' . $reason . '. Saldo sudah dikembalikan.');
        } else {
            db()->prepare("UPDATE payout_requests SET status='processing' WHERE id=? AND status IN ('approved','processing')")->execute([$requestId]);
        }
    }

    if ($eventId > 0) {
        db()->prepare('UPDATE payout_events SET processed=1, process_message=?, processed_at=NOW() WHERE id=?')
            ->execute(['Status Iris diterapkan: ' . $mapped, $eventId]);
    }
    return ['status' => $mapped, 'iris_status' => $irisStatus, 'reference_no' => $referenceNo];
}

function payout_request_find_by_reference(string $referenceNo): ?array
{
    $stmt = db()->prepare('SELECT * FROM payout_requests WHERE iris_reference_no=? LIMIT 1');
    $stmt->execute([$referenceNo]);
    $row = $stmt->fetch();
    return $row ?: null;
}
