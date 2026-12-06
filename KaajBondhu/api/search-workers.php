<?php
/**
 * KaajBondhu - Search Workers API (api/search-workers.php)
 * Rule-based database search; never exposes private phone numbers or credentials.
 */
declare(strict_types=1);

require_once __DIR__ . '/../includes/functions.php';

$method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
if (!in_array($method, ['GET', 'POST'], true)) {
    kb_json_response(false, 'Method not allowed.', null, 405);
}

$src = $method === 'POST' ? kb_request_input() : $_GET;

$filters = [
    'q' => kb_clean((string)($src['q'] ?? ''), 120),
    'category' => kb_clean((string)($src['category'] ?? ''), 80),
    'location' => kb_clean((string)($src['location'] ?? ''), 120),
    'village' => kb_clean((string)($src['village'] ?? ''), 120),
    'town' => kb_clean((string)($src['town'] ?? ''), 120),
    'block' => kb_clean((string)($src['block'] ?? ''), 120),
    'district' => kb_clean((string)($src['district'] ?? ''), 120),
    'state' => kb_clean((string)($src['state'] ?? ''), 120),
    'pin_code' => kb_clean((string)($src['pin_code'] ?? ''), 10),
    'date' => kb_clean((string)($src['date'] ?? ''), 10),
    'time' => kb_clean((string)($src['time'] ?? ''), 5),
    'min_wage' => $src['min_wage'] ?? '',
    'max_wage' => $src['max_wage'] ?? '',
    'min_experience' => $src['min_experience'] ?? '',
    'available_only' => !empty($src['available_only']) ? '1' : '',
];

if ($filters['pin_code'] !== '' && !kb_valid_pin($filters['pin_code'])) {
    kb_json_response(false, 'Please enter a valid 6-digit Indian PIN code.', null, 422);
}

$page = isset($src['page']) && ctype_digit((string)$src['page']) ? max(1, (int)$src['page']) : 1;

try {
    $res = kb_search_workers($filters, $page, KB_ITEMS_PER_PAGE);
    $user = kb_current_user();
    if ($user) {
        kb_record_search_history((int)$user['id'], $filters);
    }

    $safeWorkers = [];
    foreach ($res['workers'] as $w) {
        $catLabel = $w['category_name'] ?? 'General Services';
        if (($w['category_slug'] ?? '') === 'other' && !empty($w['other_category'])) {
            $catLabel .= ' (' . $w['other_category'] . ')';
        }
        $wage = $w['avail_wage'] ?? ($w['daily_wage'] ?? null);
        $lastUpd = $w['avail_updated_at'] ?? ($w['updated_at'] ?? null);
        $safeWorkers[] = [
            'id' => (int)$w['id'],
            'user_name' => $w['user_name'],
            'category_slug' => $w['category_slug'],
            'category_label' => $catLabel,
            'photo_url' => kb_worker_photo_url($w['profile_photo'] ?? null),
            'village' => $w['village'],
            'town' => $w['town'],
            'block' => $w['block'],
            'district' => $w['district'],
            'state' => $w['state'],
            'pin_code' => $w['pin_code'],
            'location_label' => kb_location_label($w),
            'experience' => (int)($w['experience'] ?? 0),
            'daily_wage' => $wage !== null ? (float)$wage : null,
            'wage_formatted' => kb_format_wage($wage),
            'verification_status' => !empty($w['is_demo']) ? 'pending' : $w['verification_status'],
            'is_demo' => (int)($w['is_demo'] ?? 0),
            'avail_status' => $w['avail_status'] ?? null,
            'avail_date' => $w['avail_date'] ?? null,
            'avail_date_formatted' => !empty($w['avail_date']) ? kb_format_date($w['avail_date']) : null,
            'start_time' => $w['start_time'] ?? null,
            'end_time' => $w['end_time'] ?? null,
            'last_updated_formatted' => $lastUpd ? kb_format_datetime($lastUpd) : null,
        ];
    }

    kb_json_response(true, 'Workers fetched successfully.', [
        'workers' => $safeWorkers,
        'total' => $res['total'],
        'page' => $res['page'],
        'per_page' => $res['per_page'],
        'total_pages' => $res['total_pages'],
        'target_date' => $res['target_date'],
    ]);
} catch (Throwable $e) {
    error_log('[KaajBondhu SearchAPI] ' . $e->getMessage());
    kb_json_response(false, 'Unable to search workers right now. Please try again.', null, 500);
}
