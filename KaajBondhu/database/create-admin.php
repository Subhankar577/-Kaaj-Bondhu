<?php
/**
 * KaajBondhu - CLI Initial Administrator Provisioning Script
 * Refuses HTTP execution; only runs via command line (`php database/create-admin.php ...`).
 * Usage:
 *   php database/create-admin.php "Admin Name" "9876543210" "admin@example.com" "StrongPass123"
 */
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('Forbidden: CLI execution only.');
}

require_once __DIR__ . '/../includes/functions.php';

[$script, $name, $mobile, $email, $password] = array_pad($argv, 5, '');

if ($name === '' || $mobile === '' || $password === '') {
    fwrite(STDERR, "Usage: php database/create-admin.php \"Full Name\" \"98XXXXXXXX\" \"admin@example.com\" \"Password123\"\n");
    exit(1);
}
if (!kb_valid_indian_mobile($mobile)) {
    fwrite(STDERR, "Error: Invalid 10-digit Indian mobile number.\n");
    exit(1);
}
$pwErrors = kb_valid_password($password);
if (!empty($pwErrors)) {
    fwrite(STDERR, "Error: " . implode(' ', $pwErrors) . "\n");
    exit(1);
}

$normMobile = kb_normalize_mobile($mobile);
$normEmail = $email !== '' ? strtolower($email) : null;
$hash = password_hash($password, PASSWORD_DEFAULT);

$pdo = kb_pdo();
$stmt = $pdo->prepare(
    'INSERT INTO users (name, mobile, email, password_hash, role, status)
     VALUES (?, ?, ?, ?, \'admin\', \'active\')
     ON DUPLICATE KEY UPDATE name = VALUES(name), password_hash = VALUES(password_hash), role = \'admin\', status = \'active\''
);
$stmt->execute([kb_clean($name, 120), $normMobile, $normEmail, $hash]);
echo "Administrator account ready for mobile {$normMobile}.\n";
