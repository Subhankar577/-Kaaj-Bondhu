<?php
/**
 * KaajBondhu - Contact Worker API (api/contact-worker.php)
 * Respects worker contact_visibility, requires user consent, records contact_requests,
 * and never fabricates phone numbers.
 */
declare(strict_types=1);

require_once __DIR__ . '/../includes/functions.php';

kb_api_require_method('POST');
$input = kb_request_input();
kb_api_require_csrf($input);

$user = kb_current_user();
if (!$user) {
    kb_json_response(false, 'Please log in to send a contact request to a worker.', null, 401);
}

if (!kb_rate_limit_check('contact_worker', 20, 3600)) {
    kb_json_response(false, 'You have reached the hourly contact request limit. Please try again later.', null, 429);
}

$workerId = isset($input['worker_id']) && ctype_digit((string)$input['worker_id']) ? (int)$input['worker_id'] : 0;
$message = kb_clean((string)($input['message'] ?? ''), 1000);
$consent = !empty($input['consent']);

if (!$consent) {
    kb_json_response(false, 'Please confirm consent to share your name, mobile number, and message with this worker.', null, 422);
}
if (mb_strlen($message) < 5) {
    kb_json_response(false, 'Please briefly describe the work and location (at least 5 characters).', null, 422);
}

$worker = kb_get_worker_by_id($workerId);
if (!$worker) {
    kb_json_response(false, 'Worker profile not found.', null, 404);
}
if ((int)$worker['user_id'] === (int)$user['id']) {
    kb_json_response(false, 'You cannot send a contact request to your own profile.', null, 422);
}
if ($worker['contact_visibility'] === 'hidden') {
    kb_json_response(false, 'This worker has temporarily disabled incoming contact requests.', null, 403);
}

try {
    $ins = kb_pdo()->prepare('INSERT INTO contact_requests (user_id, worker_id, message, status) VALUES (?, ?, ?, \'new\')');
    $ins->execute([(int)$user['id'], $workerId, $message]);
    $reqId = (int)kb_pdo()->lastInsertId();

    $reveal = [];
    if ($worker['contact_visibility'] === 'public' && empty($worker['is_demo']) && !empty($worker['user_mobile'])) {
        $digits = kb_normalize_mobile((string)$worker['user_mobile']);
        $waText = rawurlencode("Hello {$worker['user_name']}, I found your profile on KaajBondhu and need help: {$message}");
        $reveal = [
            'phone' => '+91' . $digits,
            'call_url' => 'tel:+91' . $digits,
            'whatsapp_url' => 'https://wa.me/91' . $digits . '?text=' . $waText,
        ];
    }

    kb_json_response(true, 'Your contact request has been sent to ' . $worker['user_name'] . '.', [
        'request_id' => $reqId,
        'direct_contact' => $reveal,
    ], 201);
} catch (Throwable $e) {
    error_log('[KaajBondhu ContactWorkerAPI] ' . $e->getMessage());
    kb_json_response(false, 'Could not send contact request right now.', null, 500);
}
