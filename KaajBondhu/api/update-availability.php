<?php
/**
 * KaajBondhu - Update Daily Availability API (api/update-availability.php)
 * Workers can manage ONLY their own availability; prevents duplicate worker+date records.
 */
declare(strict_types=1);

require_once __DIR__ . '/../includes/functions.php';

kb_api_require_method('POST');
$input = kb_request_input();
kb_api_require_csrf($input);

$user = kb_current_user();
if (!$user || $user['role'] !== 'worker') {
    kb_json_response(false, 'Only registered worker accounts can update availability.', null, 403);
}

$worker = kb_get_worker_by_user_id((int)$user['id']);
if (!$worker) {
    kb_json_response(false, 'Worker profile not found.', null, 404);
}
$workerId = (int)$worker['id'];
$pdo = kb_pdo();

$action = (string)($input['action'] ?? 'upsert');

if ($action === 'delete') {
    $availId = isset($input['availability_id']) && ctype_digit((string)$input['availability_id']) ? (int)$input['availability_id'] : 0;
    $date = trim((string)($input['available_date'] ?? ''));
    if ($availId > 0) {
        $del = $pdo->prepare('DELETE FROM availability WHERE id = ? AND worker_id = ?');
        $del->execute([$availId, $workerId]);
    } elseif (preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
        $del = $pdo->prepare('DELETE FROM availability WHERE worker_id = ? AND available_date = ?');
        $del->execute([$workerId, $date]);
    } else {
        kb_json_response(false, 'Invalid availability record specified.', null, 422);
    }
    kb_json_response(true, 'Availability entry deleted.');
}

$date = trim((string)($input['available_date'] ?? ''));
$status = trim((string)($input['status'] ?? ''));
$startTime = trim((string)($input['start_time'] ?? ''));
$endTime = trim((string)($input['end_time'] ?? ''));
$wageRaw = $input['daily_wage'] ?? '';
$note = kb_clean((string)($input['note'] ?? ''), 250);

if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
    kb_json_response(false, 'Please select a valid date (YYYY-MM-DD).', null, 422);
}
$dt = DateTime::createFromFormat('Y-m-d', $date);
if (!$dt || $dt->format('Y-m-d') !== $date) {
    kb_json_response(false, 'Selected calendar date is invalid.', null, 422);
}
if ($date < kb_today()) {
    kb_json_response(false, 'Cannot schedule availability for a past date.', null, 422);
}
$maxFuture = date('Y-m-d', strtotime('+180 days'));
if ($date > $maxFuture) {
    kb_json_response(false, 'Availability can be scheduled up to 180 days ahead.', null, 422);
}

if (!in_array($status, ['available', 'partial', 'not_available'], true)) {
    kb_json_response(false, 'Invalid availability status.', null, 422);
}

$startDb = null;
$endDb = null;
if ($status !== 'not_available') {
    if ($startTime !== '') {
        if (!preg_match('/^([01]\d|2[0-3]):[0-5]\d(:[0-5]\d)?$/', $startTime)) {
            kb_json_response(false, 'Invalid start time format.', null, 422);
        }
        $startDb = substr($startTime, 0, 5) . ':00';
    }
    if ($endTime !== '') {
        if (!preg_match('/^([01]\d|2[0-3]):[0-5]\d(:[0-5]\d)?$/', $endTime)) {
            kb_json_response(false, 'Invalid end time format.', null, 422);
        }
        $endDb = substr($endTime, 0, 5) . ':00';
    }
    if ($startDb && $endDb && $startDb >= $endDb) {
        kb_json_response(false, 'End time must be later than start time.', null, 422);
    }
}

$dailyWage = ($wageRaw !== '' && is_numeric($wageRaw)) ? (float)$wageRaw : (float)($worker['daily_wage'] ?? 0);
if ($dailyWage < 0 || $dailyWage > 100000) {
    kb_json_response(false, 'Please enter a valid expected daily wage.', null, 422);
}

try {
    $stmt = $pdo->prepare(
        'INSERT INTO availability (worker_id, available_date, status, start_time, end_time, daily_wage, note)
         VALUES (?, ?, ?, ?, ?, ?, ?)
         ON DUPLICATE KEY UPDATE
           status = VALUES(status),
           start_time = VALUES(start_time),
           end_time = VALUES(end_time),
           daily_wage = VALUES(daily_wage),
           note = VALUES(note),
           updated_at = CURRENT_TIMESTAMP'
    );
    $stmt->execute([$workerId, $date, $status, $startDb, $endDb, $dailyWage > 0 ? $dailyWage : null, $note !== '' ? $note : null]);

    kb_json_response(true, 'Availability saved for ' . kb_format_date($date) . '.', [
        'available_date' => $date,
        'status' => $status,
        'start_time' => $startDb,
        'end_time' => $endDb,
        'daily_wage' => $dailyWage,
    ]);
} catch (Throwable $e) {
    error_log('[KaajBondhu AvailabilityAPI] ' . $e->getMessage());
    kb_json_response(false, 'Could not save availability. Please try again.', null, 500);
}
