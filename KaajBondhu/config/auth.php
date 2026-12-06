<?php
/**
 * KaajBondhu - Authentication & Session Handling
 */
declare(strict_types=1);

require_once __DIR__ . '/app.php';

function kb_start_session(): void {
    if (session_status() === PHP_SESSION_ACTIVE) return;
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'secure' => (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off'),
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_name('KAAJBONDHU_SESSID');
    session_start();
}

function kb_regenerate_session(): void {
    kb_start_session();
    if (session_status() === PHP_SESSION_ACTIVE) session_regenerate_id(true);
}

function kb_current_user(): ?array {
    kb_start_session();
    if (empty($_SESSION['user_id'])) return null;
    static $cache = null;
    if ($cache !== null) return $cache;
    try {
        require_once __DIR__ . '/database.php';
        $stmt = kb_pdo()->prepare('SELECT id, name, mobile, email, role, status, created_at FROM users WHERE id = ? LIMIT 1');
        $stmt->execute([(int)$_SESSION['user_id']]);
        $row = $stmt->fetch();
        $cache = $row ?: null;
    } catch (Throwable $e) {
        error_log('[KaajBondhu Auth] ' . $e->getMessage());
        $cache = null;
    }
    return $cache;
}

function kb_is_logged_in(): bool { return kb_current_user() !== null; }

function kb_user_role(): ?string {
    $u = kb_current_user();
    return $u['role'] ?? null;
}

function kb_require_login(string $redirect = 'login.php'): void {
    if (!kb_is_logged_in()) {
        header('Location: ' . kb_url($redirect));
        exit;
    }
}

function kb_require_role(array $roles, string $redirect = 'login.php'): void {
    $u = kb_current_user();
    if (!$u) {
        header('Location: ' . kb_url($redirect));
        exit;
    }
    if (!in_array($u['role'], $roles, true)) {
        http_response_code(403);
        $dashUrl = htmlspecialchars(kb_url(kb_dashboard_url_for_role($u['role'])), ENT_QUOTES, 'UTF-8');
        $homeUrl = htmlspecialchars(kb_url('index.php'), ENT_QUOTES, 'UTF-8');
        echo '<!DOCTYPE html><html lang="en"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Unauthorized Access | KaajBondhu</title>'
           . '<style>body{margin:0;font-family:system-ui,sans-serif;background:#F8FAFC;color:#172B26;display:grid;place-items:center;min-height:100vh;padding:20px}.box{background:#fff;border:1px solid #E2E8F0;border-radius:14px;padding:32px;max-width:480px;text-align:center;box-shadow:0 4px 18px rgba(23,43,38,.08)}a.btn{display:inline-block;margin:8px 6px 0;padding:10px 18px;border-radius:10px;background:#176B55;color:#fff;text-decoration:none;font-weight:700}</style></head>'
           . '<body><div class="box"><h1>403 – Unauthorized Access</h1><p>Your account does not have permission to access this section.</p>'
           . '<a class="btn" href="' . $dashUrl . '">Go to Your Dashboard</a> <a class="btn" style="background:#64748B" href="' . $homeUrl . '">Home</a></div></body></html>';
        exit;
    }
}

function kb_login_user(array $user): void {
    kb_regenerate_session();
    $_SESSION['user_id'] = (int)$user['id'];
    $_SESSION['role'] = $user['role'];
    $_SESSION['login_time'] = time();
}

function kb_logout_user(): void {
    kb_start_session();
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
    }
    session_destroy();
}

function kb_dashboard_url_for_role(?string $role): string {
    return match ($role) {
        'admin' => 'admin/dashboard.php',
        'worker' => 'worker/dashboard.php',
        default => 'user/dashboard.php',
    };
}

/** Login throttling helpers (stored in session + DB login_attempts via settings-free approach). */
function kb_login_attempts_key(string $mobile): string {
    return 'login_attempts_' . preg_replace('/\D+/', '', $mobile);
}
function kb_login_attempts_count(string $mobile): int {
    kb_start_session();
    $k = kb_login_attempts_key($mobile);
    $rec = $_SESSION[$k] ?? null;
    if (!is_array($rec)) return 0;
    if (time() - (int)$rec['first'] > KB_LOGIN_LOCKOUT_MINUTES * 60) return 0;
    return (int)$rec['count'];
}
function kb_login_record_failure(string $mobile): void {
    kb_start_session();
    $k = kb_login_attempts_key($mobile);
    $rec = $_SESSION[$k] ?? null;
    if (!is_array($rec) || time() - (int)$rec['first'] > KB_LOGIN_LOCKOUT_MINUTES * 60) {
        $_SESSION[$k] = ['count' => 1, 'first' => time()];
    } else {
        $_SESSION[$k]['count']++;
    }
}
function kb_login_clear_failures(string $mobile): void {
    kb_start_session();
    unset($_SESSION[kb_login_attempts_key($mobile)]);
}
