<?php
/**
 * KaajBondhu - Report Worker Profile API (api/report-worker.php)
 */
declare(strict_types=1);

require_once __DIR__ . '/../includes/functions.php';

kb_api_require_method('POST');
$input = kb_request_input();
kb_api_require_csrf($input);

if (!kb_rate_limit_check('report_worker', 10, 3600)) {
    kb_json_response(false, 'Too many reports submitted recently. Please try again later.', null, 429);
}

$workerId = isset($input['worker_id']) && ctype_digit((string)$input['worker_id']) ? (int)$input['worker_id'] : 0;
$reason = kb_clean((string)($input['reason'] ?? ''), 250);
$description = kb_clean((string)($input['description'] ?? ''), 1500);

if ($workerId <= 0 || !kb_get_worker_by_id($workerId)) {
    kb_json_response(false, 'Worker profile not found.', null, 404);
}
if (mb_strlen($reason) < 3) {
    kb_json_response(false, 'Please select or enter a valid reason for reporting.', null, 422);
}

$user = kb_current_user();
$reporterId = $user ? (int)$user['id'] : null;

try {
    $stmt = kb_pdo()->prepare('INSERT INTO reports (reporter_id, worker_id, reason, description, status) VALUES (?, ?, ?, ?, \'open\')');
    $stmt->execute([$reporterId, $workerId, $reason, $description !== '' ? $description : null]);
    kb_json_response(true, 'Thank you. Your report has been submitted for administrator review.', null, 201);
} catch (Throwable $e) {
    error_log('[KaajBondhu ReportWorkerAPI] ' . $e->getMessage());
    kb_json_response(false, 'Could not submit report right now. Please try again.', null, 500);
}
