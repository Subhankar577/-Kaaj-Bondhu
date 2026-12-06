<?php
/**
 * KaajBondhu - Update Profile API (api/update-profile.php)
 * Authenticated users/workers can edit ONLY their own account & worker profile.
 */
declare(strict_types=1);

require_once __DIR__ . '/../includes/functions.php';

kb_api_require_method('POST');
$input = kb_request_input();
kb_api_require_csrf($input);

$user = kb_current_user();
if (!$user) {
    kb_json_response(false, 'Authentication required.', null, 401);
}

$userId = (int)$user['id'];
$name = kb_clean((string)($input['name'] ?? $user['name']), 120);
$rawMobile = trim((string)($input['mobile'] ?? $user['mobile']));
$email = trim((string)($input['email'] ?? (string)($user['email'] ?? '')));
$newPass = (string)($input['new_password'] ?? '');

$errors = [];
if (mb_strlen($name) < 2) $errors[] = 'Name must be at least 2 characters.';
if (!kb_valid_indian_mobile($rawMobile)) $errors[] = 'Please enter a valid 10-digit Indian mobile number.';
if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Please enter a valid email address.';
if ($newPass !== '') {
    $errors = array_merge($errors, kb_valid_password($newPass));
}

if (!empty($errors)) {
    kb_json_response(false, implode(' ', $errors), ['errors' => $errors], 422);
}

$mobile = kb_normalize_mobile($rawMobile);
$emailNorm = $email !== '' ? strtolower($email) : null;
$pdo = kb_pdo();

$dup = $pdo->prepare('SELECT id FROM users WHERE (mobile = ? OR (email IS NOT NULL AND email = ?)) AND id != ? LIMIT 1');
$dup->execute([$mobile, $emailNorm ?? '', $userId]);
if ($dup->fetch()) {
    kb_json_response(false, 'Mobile number or email is already used by another account.', null, 409);
}

try {
    $pdo->beginTransaction();

    if ($newPass !== '') {
        $updU = $pdo->prepare('UPDATE users SET name = ?, mobile = ?, email = ?, password_hash = ? WHERE id = ?');
        $updU->execute([$name, $mobile, $emailNorm, password_hash($newPass, PASSWORD_DEFAULT), $userId]);
    } else {
        $updU = $pdo->prepare('UPDATE users SET name = ?, mobile = ?, email = ? WHERE id = ?');
        $updU->execute([$name, $mobile, $emailNorm, $userId]);
    }

    if ($user['role'] === 'worker') {
        $worker = kb_get_worker_by_user_id($userId);
        if (!$worker) {
            $pdo->rollBack();
            kb_json_response(false, 'Worker record not found.', null, 404);
        }

        $categoryId = isset($input['category_id']) && ctype_digit((string)$input['category_id'])
            ? (int)$input['category_id'] : (int)$worker['category_id'];
        $catRow = kb_category_by_id($categoryId);
        if (!$catRow) {
            $pdo->rollBack();
            kb_json_response(false, 'Invalid service category.', null, 422);
        }

        $otherCategory = kb_clean((string)($input['other_category'] ?? (string)$worker['other_category']), 120);
        $village = kb_clean((string)($input['village'] ?? (string)$worker['village']), 120);
        $postOffice = kb_clean((string)($input['post_office'] ?? (string)$worker['post_office']), 120);
        $pinCode = trim((string)($input['pin_code'] ?? (string)$worker['pin_code']));
        $block = kb_clean((string)($input['block'] ?? (string)$worker['block']), 120);
        $town = kb_clean((string)($input['town'] ?? (string)$worker['town']), 120);
        $district = kb_clean((string)($input['district'] ?? (string)$worker['district']), 120);
        $state = kb_clean((string)($input['state'] ?? (string)$worker['state']), 120);
        $experience = isset($input['experience']) && is_numeric($input['experience']) ? max(0, min(70, (int)$input['experience'])) : (int)$worker['experience'];
        $dailyWage = isset($input['daily_wage']) && is_numeric($input['daily_wage']) ? (float)$input['daily_wage'] : (float)$worker['daily_wage'];
        $skills = kb_clean((string)($input['skills'] ?? (string)$worker['skills']), 1000);
        $description = kb_clean((string)($input['description'] ?? (string)$worker['description']), 2000);
        $visibility = in_array(($input['contact_visibility'] ?? $worker['contact_visibility']), ['public', 'request_only', 'hidden'], true)
            ? ($input['contact_visibility'] ?? $worker['contact_visibility'])
            : $worker['contact_visibility'];

        if ($pinCode !== '' && !kb_valid_pin($pinCode)) {
            $pdo->rollBack();
            kb_json_response(false, 'Please enter a valid 6-digit PIN code.', null, 422);
        }
        if ($dailyWage <= 0 || $dailyWage > 100000) {
            $pdo->rollBack();
            kb_json_response(false, 'Please enter a valid daily wage in INR.', null, 422);
        }

        $photoFile = $worker['profile_photo'];
        if (!empty($_FILES['profile_photo']) && ($_FILES['profile_photo']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
            [$ok, $err, $safeName] = kb_validate_image_upload($_FILES['profile_photo'], __DIR__ . '/../uploads/worker-photos');
            if (!$ok) {
                $pdo->rollBack();
                kb_json_response(false, $err, null, 422);
            }
            $photoFile = $safeName;
        }

        $updW = $pdo->prepare(
            'UPDATE workers
             SET category_id = ?, other_category = ?, profile_photo = ?, village = ?, post_office = ?,
                 pin_code = ?, block = ?, town = ?, district = ?, state = ?, experience = ?, daily_wage = ?,
                 skills = ?, description = ?, contact_visibility = ?
             WHERE user_id = ?'
        );
        $updW->execute([
            $categoryId, $otherCategory !== '' ? $otherCategory : null, $photoFile,
            $village !== '' ? $village : null, $postOffice !== '' ? $postOffice : null,
            $pinCode !== '' ? $pinCode : null, $block !== '' ? $block : null,
            $town !== '' ? $town : null, $district, $state, $experience, $dailyWage,
            $skills !== '' ? $skills : null, $description !== '' ? $description : null,
            $visibility, $userId,
        ]);
    }

    $pdo->commit();
    kb_json_response(true, 'Profile updated successfully.');
} catch (Throwable $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    error_log('[KaajBondhu UpdateProfileAPI] ' . $e->getMessage());
    kb_json_response(false, 'Could not save profile changes. Please try again.', null, 500);
}
