<?php
/**
 * KaajBondhu - Worker Registration API (api/register-worker.php)
 * Creates user + worker profile inside a transaction; always sets verification_status = 'pending'.
 */
declare(strict_types=1);

require_once __DIR__ . '/../includes/functions.php';

kb_api_require_method('POST');
$input = kb_request_input();
kb_api_require_csrf($input);

if (!kb_rate_limit_check('register_worker', 10, 3600)) {
    kb_json_response(false, 'Too many registration attempts. Please try again later.', null, 429);
}

$name = kb_clean((string)($input['name'] ?? ''), 120);
$rawMobile = trim((string)($input['mobile'] ?? ''));
$email = trim((string)($input['email'] ?? ''));
$password = (string)($input['password'] ?? '');
$categoryId = isset($input['category_id']) && ctype_digit((string)$input['category_id']) ? (int)$input['category_id'] : 0;
$otherCategory = kb_clean((string)($input['other_category'] ?? ''), 120);
$village = kb_clean((string)($input['village'] ?? ''), 120);
$postOffice = kb_clean((string)($input['post_office'] ?? ''), 120);
$pinCode = trim((string)($input['pin_code'] ?? ''));
$block = kb_clean((string)($input['block'] ?? ''), 120);
$town = kb_clean((string)($input['town'] ?? ''), 120);
$district = kb_clean((string)($input['district'] ?? ''), 120);
$state = kb_clean((string)($input['state'] ?? KB_PILOT_STATE), 120);
$experience = isset($input['experience']) && is_numeric($input['experience']) ? max(0, min(70, (int)$input['experience'])) : 0;
$dailyWage = isset($input['daily_wage']) && is_numeric($input['daily_wage']) ? (float)$input['daily_wage'] : 0.0;
$skills = kb_clean((string)($input['skills'] ?? ''), 1000);
$description = kb_clean((string)($input['description'] ?? ''), 2000);
$visibility = in_array(($input['contact_visibility'] ?? 'request_only'), ['public', 'request_only', 'hidden'], true)
    ? $input['contact_visibility']
    : 'request_only';

$errors = [];
if (mb_strlen($name) < 2) $errors[] = 'Full name is required.';
if (!kb_valid_indian_mobile($rawMobile)) $errors[] = 'Valid 10-digit Indian mobile number is required.';
if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Invalid email address.';
$errors = array_merge($errors, kb_valid_password($password));

$catRow = $categoryId > 0 ? kb_category_by_id($categoryId) : null;
if (!$catRow) $errors[] = 'Please select a valid professional category.';
if ($catRow && $catRow['slug'] === 'other' && $otherCategory === '') {
    $errors[] = 'Please specify your service under Other Category.';
}
if ($village === '' && $town === '') $errors[] = 'Please enter your village or town.';
if (!kb_valid_pin($pinCode)) $errors[] = 'Please enter a valid 6-digit PIN code.';
if ($district === '') $errors[] = 'District is required.';
if ($state === '') $errors[] = 'State is required.';
if ($dailyWage <= 0 || $dailyWage > 100000) $errors[] = 'Please enter a realistic expected daily wage in INR.';

if (!empty($errors)) {
    kb_json_response(false, implode(' ', $errors), ['errors' => $errors], 422);
}

$mobile = kb_normalize_mobile($rawMobile);
$emailNorm = $email !== '' ? strtolower($email) : null;

$pdo = kb_pdo();
$chk = $pdo->prepare('SELECT id FROM users WHERE mobile = ? OR (email IS NOT NULL AND email = ?) LIMIT 1');
$chk->execute([$mobile, $emailNorm ?? '']);
if ($chk->fetch()) {
    kb_json_response(false, 'An account with this mobile number or email already exists.', null, 409);
}

$photoFile = null;
if (!empty($_FILES['profile_photo']) && ($_FILES['profile_photo']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
    [$ok, $err, $safeName] = kb_validate_image_upload($_FILES['profile_photo'], __DIR__ . '/../uploads/worker-photos');
    if (!$ok) {
        kb_json_response(false, $err, null, 422);
    }
    $photoFile = $safeName;
}

try {
    $pdo->beginTransaction();
    $hash = password_hash($password, PASSWORD_DEFAULT);
    $insUser = $pdo->prepare('INSERT INTO users (name, mobile, email, password_hash, role, status) VALUES (?, ?, ?, ?, \'worker\', \'active\')');
    $insUser->execute([$name, $mobile, $emailNorm, $hash]);
    $userId = (int)$pdo->lastInsertId();

    $insWorker = $pdo->prepare(
        'INSERT INTO workers
         (user_id, category_id, other_category, profile_photo, village, post_office, pin_code, block, town, district, state, country,
          experience, daily_wage, skills, description, verification_status, contact_visibility, is_demo)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, \'India\', ?, ?, ?, ?, \'pending\', ?, 0)'
    );
    $insWorker->execute([
        $userId, $categoryId, $otherCategory !== '' ? $otherCategory : null, $photoFile,
        $village !== '' ? $village : null, $postOffice !== '' ? $postOffice : null, $pinCode,
        $block !== '' ? $block : null, $town !== '' ? $town : null, $district, $state,
        $experience, $dailyWage, $skills !== '' ? $skills : null, $description !== '' ? $description : null,
        $visibility,
    ]);
    $workerId = (int)$pdo->lastInsertId();
    $pdo->commit();

    kb_login_user(['id' => $userId, 'role' => 'worker']);
    kb_json_response(true, 'Worker profile created and queued for admin verification.', [
        'user_id' => $userId,
        'worker_id' => $workerId,
        'verification_status' => 'pending',
        'redirect' => kb_url('worker/dashboard.php'),
    ], 201);
} catch (Throwable $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    error_log('[KaajBondhu RegisterWorkerAPI] ' . $e->getMessage());
    kb_json_response(false, 'Could not complete worker registration. Please try again.', null, 500);
}
