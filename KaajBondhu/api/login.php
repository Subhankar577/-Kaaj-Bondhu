<?php
/**
 * KaajBondhu - Login API (api/login.php)
 */
declare(strict_types=1);

require_once __DIR__ . '/../includes/functions.php';

kb_api_require_method('POST');
$input = kb_request_input();
kb_api_require_csrf($input);

$identifier = trim((string)($input['mobile'] ?? $input['identifier'] ?? ''));
$password = (string)($input['password'] ?? '');

if ($identifier === '' || $password === '') {
    kb_json_response(false, 'Please enter your mobile number (or email) and password.', null, 422);
}

$throttleKey = strtolower($identifier);
if (kb_login_attempts_count($throttleKey) >= KB_LOGIN_MAX_ATTEMPTS) {
    kb_json_response(false, 'Too many failed login attempts. Please wait ' . KB_LOGIN_LOCKOUT_MINUTES . ' minutes before trying again.', null, 429);
}

try {
    $pdo = kb_pdo();
    if (strpos($identifier, '@') !== false) {
        $stmt = $pdo->prepare('SELECT * FROM users WHERE email = ? LIMIT 1');
        $stmt->execute([strtolower($identifier)]);
    } else {
        $normMobile = kb_normalize_mobile($identifier);
        $stmt = $pdo->prepare('SELECT * FROM users WHERE mobile = ? LIMIT 1');
        $stmt->execute([$normMobile]);
    }
    $user = $stmt->fetch();

    if (!$user || !password_verify($password, (string)$user['password_hash'])) {
        kb_login_record_failure($throttleKey);
        kb_json_response(false, 'Invalid mobile number/email or password.', null, 401);
    }

    if ($user['status'] === 'suspended') {
        kb_json_response(false, 'Your account has been suspended. Please contact platform support.', null, 403);
    }

    kb_login_clear_failures($throttleKey);
    kb_login_user($user);

    $redirect = kb_url(kb_dashboard_url_for_role($user['role']));
    kb_json_response(true, 'Login successful.', [
        'role' => $user['role'],
        'redirect' => $redirect,
    ]);
} catch (Throwable $e) {
    error_log('[KaajBondhu LoginAPI] ' . $e->getMessage());
    kb_json_response(false, 'Login could not be completed right now. Please try again.', null, 500);
}
