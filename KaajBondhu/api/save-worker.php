<?php
/**
 * KaajBondhu - Save / Unsave Worker API (api/save-worker.php)
 */
declare(strict_types=1);

require_once __DIR__ . '/../includes/functions.php';

kb_api_require_method('POST');
$input = kb_request_input();
kb_api_require_csrf($input);

$user = kb_current_user();
if (!$user) {
    kb_json_response(false, 'Please log in to save worker profiles.', null, 401);
}

$workerId = isset($input['worker_id']) && ctype_digit((string)$input['worker_id']) ? (int)$input['worker_id'] : 0;
if ($workerId <= 0 || !kb_get_worker_by_id($workerId)) {
    kb_json_response(false, 'Worker profile not found.', null, 404);
}

$userId = (int)$user['id'];
$pdo = kb_pdo();

try {
    if (kb_is_worker_saved($userId, $workerId)) {
        $del = $pdo->prepare('DELETE FROM saved_workers WHERE user_id = ? AND worker_id = ?');
        $del->execute([$userId, $workerId]);
        kb_json_response(true, 'Worker removed from your saved list.', ['saved' => false]);
    } else {
        $ins = $pdo->prepare('INSERT INTO saved_workers (user_id, worker_id) VALUES (?, ?)');
        $ins->execute([$userId, $workerId]);
        kb_json_response(true, 'Worker saved to your dashboard.', ['saved' => true]);
    }
} catch (Throwable $e) {
    error_log('[KaajBondhu SaveWorkerAPI] ' . $e->getMessage());
    kb_json_response(false, 'Could not update saved workers.', null, 500);
}
