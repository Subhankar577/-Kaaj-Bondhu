<?php
/**
 * KaajBondhu - Normal User Registration API (api/register-user.php)
 * Never allows public admin creation.
 */
declare(strict_types=1);

require_once __DIR__ . '/../includes/functions.php';

kb_api_require_method('POST');
$input = kb_request_input();
kb_api_require_csrf($input);

if (!kb_rate_limit_check('register_user', 10, 3600)) {
    kb_json_response(false, 'Too many registration attempts. Please try again later.', null, 429);
}

$name = kb_clean((string)($input['name'] ?? ''), 120);
$rawMobile = trim((string)($input['mobile'] ?? ''));
$email = trim((string)($input['email'] ?? ''));
$password = (string)($input['password'] ?? '');
$confirm = (string)($input['password_confirm'] ?? $password);

$errors = [];
if (mb_strlen($name) < 2) $errors[] = 'Please enter your full name (at least 2 characters).';
if (!kb_valid_indian_mobile($rawMobile)) $errors[] = 'Please enter a valid 10-digit Indian mobile number.';
if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Please enter a valid email address.';
$errors = array_merge($errors, kb_valid_password($password));
if ($password !== $confirm) $errors[] = 'Passwords do not match.';

if (!empty($errors)) {
    kb_json_response(false, implode(' ', $errors), ['errors' => $errors], 422);
}

$mobile = kb_normalize_mobile($rawMobile);
$emailNorm = $email !== '' ? strtolower($email) : null;

try {
    $pdo = kb_pdo();
    $chk = $pdo->prepare('SELECT id FROM users WHERE mobile = ? OR (email IS NOT NULL AND email = ?) LIMIT 1');
    $chk->execute([$mobile, $emailNorm ?? '']);
    if ($chk->fetch()) {
        kb_json_response(false, 'An account with this mobile number or email already exists.', null, 409);
    }

    $hash = password_hash($password, PASSWORD_DEFAULT);
    $ins = $pdo->prepare('INSERT INTO users (name, mobile, email, password_hash, role, status) VALUES (?, ?, ?, ?, \'user\', \'active\')');
    $ins->execute([$name, $mobile, $emailNorm, $hash]);
    $userId = (int)$pdo->lastInsertId();

    kb_login_user(['id' => $userId, 'role' => 'user']);
    kb_json_response(true, 'Account created successfully.', [
        'user_id' => $userId,
        'redirect' => kb_url('user/dashboard.php'),
    ], 201);
} catch (Throwable $e) {
    error_log('[KaajBondhu RegisterUserAPI] ' . $e->getMessage());
    kb_json_response(false, 'Could not complete registration. Please try again.', null, 500);
}
