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

class AuthController extends Controller
{
    public function login(Request $request, PageResponder $pages): Response
    {
        return $pages->page($request, function (): mixed {
            send_private_page_headers();
            
            account_guard_public_auth_page();
            
            if ($_SERVER['REQUEST_METHOD'] === 'POST') {
                verify_csrf();
                $email = strtolower(trim((string)post('email')));
                $password = (string)post('password');
                $limit = rate_limit_consume('login', $email, 8, 900);
            
                if (!$limit['allowed']) {
                    flash('danger', 'Terlalu banyak percobaan login. Coba lagi dalam ' . max(1, (int)ceil($limit['retry_after'] / 60)) . ' menit.');
                } else {
                    try {
                        $stmt = db()->prepare('SELECT * FROM users WHERE email = ? LIMIT 1');
                        $stmt->execute([$email]);
                        $user = $stmt->fetch();
                        $validPassword = $user ? password_verify($password, (string)$user['password']) : false;
                        if (!$user) timing_safe_dummy_password_check($password);
            
                        if (!$user || !$validPassword) {
                            activity_log('auth.login.failed', 'Percobaan login gagal.', $user ? (int)$user['id'] : null, ['email_hash' => hash('sha256', $email)]);
                            flash('danger', 'Email atau password salah.');
                        } elseif (($user['status'] ?? '') !== 'active') {
                            activity_log('auth.login.blocked', 'Login ditolak karena status akun.', (int)$user['id'], ['status' => $user['status']]);
                            flash('danger', ($user['status'] ?? '') === 'pending' ? 'Akun masih menunggu aktivasi Super Admin.' : 'Akun sedang dinonaktifkan. Hubungi Super Admin.');
                        } else {
                            session_regenerate_id(true);
                            $_SESSION['user_id'] = (int)$user['id'];
                            $_SESSION['auth_password_version'] = (string)($user['password_changed_at'] ?? '');
                            rate_limit_clear('login', $email);
                            db()->prepare('UPDATE users SET last_login_at = NOW() WHERE id = ?')->execute([$user['id']]);
                            activity_log('auth.login.success', 'User berhasil login.', (int)$user['id']);
                            $requestedPackageId = (int)($_SESSION['requested_package_id'] ?? 0);
                            unset($_SESSION['requested_package_id'], $_SESSION['verification_email']);
                            if ($requestedPackageId > 0) app_redirect('dashboard/billing.php?package=' . $requestedPackageId);
                            app_redirect('dashboard/index.php');
                        }
                    } catch (HttpResponseException $redirect) {
                        throw $redirect;
                    } catch (Throwable $e) {
                        $ref = log_private_error('Login failed', $e);
                        flash('danger', 'Login gagal karena gangguan server. Referensi: ' . $ref);
                    }
                }
            }
            
            $data = get_defined_vars();
            unset($data['this']);
            return $data;
        }, 'auth.login');
    }

    public function register(Request $request, PageResponder $pages): Response
    {
        return $pages->page($request, function (): mixed {
            send_private_page_headers();
            
            $sessionUser = current_user();
            if ($sessionUser) {
                $requested = trim((string)getv('package'));
                if ($requested !== '') {
                    $stmt = db()->prepare("SELECT id FROM packages WHERE slug=? AND status='active' LIMIT 1");
                    $stmt->execute([$requested]);
                    $packageId = (int)$stmt->fetchColumn();
                    if ($packageId > 0) app_redirect('dashboard/billing.php?package=' . $packageId);
                }
                app_redirect('dashboard/index.php');
            }
            $requestedPackageSlug = trim((string)getv('package', post('package_slug', '')));
            $requestedPackage = null;
            if ($requestedPackageSlug !== '') {
                try {
                    $stmt = db()->prepare("SELECT * FROM packages WHERE slug=? AND status='active' LIMIT 1");
                    $stmt->execute([$requestedPackageSlug]);
                    $requestedPackage = $stmt->fetch() ?: null;
                } catch (Throwable $e) { $requestedPackage = null; }
            }
            
            if ($_SERVER['REQUEST_METHOD'] === 'POST') {
                if (DEMO_MODE) {
                    flash('warning', 'Pendaftaran akun baru dinonaktifkan pada situs demo. Gunakan akun demo di halaman login.');
                    app_redirect('auth/login.php');
                }
                verify_csrf();
                $name = trim((string)post('name'));
                $email = strtolower(trim((string)post('email')));
                $phone = trim((string)post('phone'));
                $password = (string)post('password');
                $passwordConfirm = (string)post('password_confirm');
                $registrationLimit = rate_limit_consume('register', $email, 5, 3600);
                $passwordErrors = password_policy_errors($password);
            
                if (!$registrationLimit['allowed']) {
                    flash('danger', 'Terlalu banyak percobaan pendaftaran. Coba lagi nanti.');
                } elseif ($name === '' || $email === '' || $password === '') {
                    flash('danger', 'Nama, email, dan password wajib diisi.');
                } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                    flash('danger', 'Format email tidak valid.');
                } elseif ($passwordErrors) {
                    flash('danger', 'Password harus ' . implode(', ', $passwordErrors) . '.');
                } elseif ($password !== $passwordConfirm) {
                    flash('danger', 'Konfirmasi password tidak sama.');
                } else {
                    try {
                        $stmt = db()->prepare('SELECT id FROM users WHERE email = ? LIMIT 1');
                        $stmt->execute([$email]);
                        if ($stmt->fetch()) {
                            flash('danger', 'Email sudah terdaftar. Silakan login atau gunakan fitur lupa password.');
                        } else {
                            $packageId = db()->query("SELECT id FROM packages WHERE slug='free' LIMIT 1")->fetchColumn();
                            $verifiedAt = date('Y-m-d H:i:s');
                            $stmt = db()->prepare("INSERT INTO users (package_id,name,email,email_verified_at,phone,password,role,status) VALUES (?,?,?,?,?,?,?,?)");
                            $stmt->execute([$packageId ?: null, $name, $email, $verifiedAt, $phone, password_hash($password, PASSWORD_DEFAULT), 'user', 'active']);
                            $newUserId = (int)db()->lastInsertId();
                            rate_limit_clear('register', $email);
                            activity_log('auth.register', 'Akun user baru dibuat.', $newUserId, ['verification_required' => false]);
            
                            if ($requestedPackage && (int)$requestedPackage['price'] > 0) {
                                $_SESSION['requested_package_id'] = (int)$requestedPackage['id'];
                            }
            
                            session_regenerate_id(true);
                            $_SESSION['user_id'] = $newUserId;
                            $_SESSION['auth_password_version'] = $verifiedAt;
                            flash('success', 'Registrasi berhasil. Selamat datang di dashboard Anda.');
                            if ($requestedPackage && (int)$requestedPackage['price'] > 0) {
                                app_redirect('dashboard/billing.php?package=' . (int)$requestedPackage['id']);
                            }
                            app_redirect('dashboard/index.php');
                        }
                    } catch (HttpResponseException $redirect) {
                        throw $redirect;
                    } catch (Throwable $e) {
                        $ref = log_private_error('Registration failed', $e);
                        flash('danger', 'Registrasi gagal karena gangguan server. Referensi: ' . $ref);
                    }
                }
            }
            
            $data = get_defined_vars();
            unset($data['this']);
            return $data;
        }, 'auth.register');
    }

    public function forgotPassword(Request $request, PageResponder $pages): Response
    {
        return $pages->page($request, function (): mixed {
            send_private_page_headers();
            
            account_guard_public_auth_page();
            $schemaReady = account_recovery_schema_ready();
            
            if ($_SERVER['REQUEST_METHOD'] === 'POST') {
                verify_csrf();
                $email = strtolower(trim((string)post('email')));
                $limit = rate_limit_consume('forgot_password', $email, 4, 3600);
                if (!$schemaReady) {
                    flash('danger', 'Upgrade Sistem v5.9.0 belum dijalankan. Pemulihan akun belum tersedia.');
                } elseif (!$limit['allowed']) {
                    flash('danger', 'Terlalu banyak permintaan. Coba lagi dalam ' . max(1, (int)ceil($limit['retry_after'] / 60)) . ' menit.');
                } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                    flash('danger', 'Format email tidak valid.');
                } else {
                    try {
                        $stmt = db()->prepare('SELECT id,name,email,status FROM users WHERE email=? LIMIT 1');
                        $stmt->execute([$email]);
                        $user = $stmt->fetch();
                        if ($user && ($user['status'] ?? '') === 'active') account_send_password_reset($user);
                        activity_log('auth.password_reset.form', 'Form lupa password diproses.', $user ? (int)$user['id'] : null, ['email_hash' => hash('sha256', $email)]);
                        flash('success', mail_local_log_only()
                            ? 'Jika email tersebut terdaftar, link reset telah dibuat secara lokal. Hubungi Super Admin untuk proses pemulihan akun.'
                            : 'Jika email tersebut terdaftar, link reset password telah dibuat.');
                    } catch (Throwable $error) {
                        $ref = log_private_error('forgot-password', $error);
                        flash('danger', 'Permintaan belum dapat diproses. Referensi: ' . $ref);
                    }
                }
                app_redirect('auth/forgot-password.php');
            }
            
            $data = get_defined_vars();
            unset($data['this']);
            return $data;
        }, 'auth.forgot-password');
    }

    public function resetPassword(Request $request, PageResponder $pages): Response
    {
        return $pages->page($request, function (): mixed {
            send_private_page_headers();
            if (!headers_sent()) header('Referrer-Policy: no-referrer');
            
            account_guard_public_auth_page();
            $schemaReady = account_recovery_schema_ready();
            $token = trim((string)getv('token', post('token', '')));
            $tokenData = $schemaReady && $token !== '' ? account_find_valid_token($token, 'reset_password') : null;
            $success = false;
            
            if ($_SERVER['REQUEST_METHOD'] === 'POST') {
                verify_csrf();
                $password = (string)post('password');
                $confirm = (string)post('password_confirm');
                $errors = password_policy_errors($password);
                $limit = rate_limit_consume('reset_password', substr(account_token_hash($token), 0, 24), 8, 1800);
            
                if (!$schemaReady) {
                    flash('danger', 'Upgrade Sistem v5.9.0 belum dijalankan.');
                } elseif (!$limit['allowed']) {
                    flash('danger', 'Terlalu banyak percobaan reset. Minta link reset yang baru.');
                } elseif (!$tokenData) {
                    flash('danger', 'Link reset tidak valid, sudah digunakan, atau telah kedaluwarsa.');
                } elseif ($errors) {
                    flash('danger', 'Password harus ' . implode(', ', $errors) . '.');
                } elseif ($password !== $confirm) {
                    flash('danger', 'Konfirmasi password tidak sama.');
                } else {
                    try {
                        $reset = account_reset_password($token, $password);
                        if ($reset) {
                            $success = true;
                            flash('success', 'Password berhasil diperbarui. Silakan login menggunakan password baru.');
                            app_redirect('auth/login.php');
                        }
                        flash('danger', 'Link reset tidak valid atau sudah digunakan.');
                    } catch (HttpResponseException $redirect) {
                        throw $redirect;
                    } catch (Throwable $error) {
                        $ref = log_private_error('reset-password', $error);
                        flash('danger', 'Password gagal diperbarui. Referensi: ' . $ref);
                    }
                }
                app_redirect('auth/reset-password.php?token=' . rawurlencode($token));
            }
            
            $data = get_defined_vars();
            unset($data['this']);
            return $data;
        }, 'auth.reset-password');
    }


    public function logout(Request $request, PageResponder $pages): Response
    {
        return $pages->endpoint($request, function (): mixed {
            send_private_page_headers();
            
            if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
                http_response_code(405);
                public_header('Metode Tidak Diizinkan', ['robots' => 'noindex,nofollow']);
                echo '<main class="not-found"><h1>Logout harus melalui tombol resmi</h1><p>Kembali ke dashboard lalu gunakan tombol Logout.</p><a class="btn btn-primary" href="' . e(base_url('dashboard/index.php')) . '">Kembali</a></main>';
                public_footer();
                finish_response();
            }
            
            verify_csrf();
            $userId = (int)($_SESSION['user_id'] ?? 0);
            activity_log('auth.logout', 'User keluar dari dashboard.', $userId ?: null);
            $_SESSION = [];
            if (ini_get('session.use_cookies')) {
                $params = session_get_cookie_params();
                setcookie(session_name(), '', [
                    'expires' => time() - 42000,
                    'path' => $params['path'],
                    'domain' => $params['domain'] ?? '',
                    'secure' => (bool)$params['secure'],
                    'httponly' => (bool)$params['httponly'],
                    'samesite' => $params['samesite'] ?? 'Lax',
                ]);
            }
            session_destroy();
            session_start();
            session_regenerate_id(true);
            flash('success', 'Anda berhasil logout.');
            app_redirect('auth/login.php');
        });
    }

}
