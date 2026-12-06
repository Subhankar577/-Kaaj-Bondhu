<?php
/**
 * KaajBondhu - Shared helper functions
 */
declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/security.php';

function kb_get_categories(bool $activeOnly = true): array {
    static $cache = null;
    if ($cache !== null && $activeOnly) return $cache;
    try {
        $sql = 'SELECT id, category_name, slug, description, status FROM categories';
        if ($activeOnly) $sql .= " WHERE status = 'active'";
        $sql .= ' ORDER BY CASE WHEN slug = \'other\' THEN 1 ELSE 0 END, category_name ASC';
        $rows = kb_pdo()->query($sql)->fetchAll();
        if ($activeOnly) $cache = $rows;
        return $rows;
    } catch (Throwable $e) {
        error_log('[KaajBondhu Categories] ' . $e->getMessage());
        return [];
    }
}

function kb_category_by_slug(string $slug): ?array {
    foreach (kb_get_categories(false) as $c) {
        if ($c['slug'] === $slug) return $c;
    }
    return null;
}

function kb_category_by_id(int $id): ?array {
    foreach (kb_get_categories(false) as $c) {
        if ((int)$c['id'] === $id) return $c;
    }
    return null;
}

function kb_demo_mode_enabled(): bool {
    return kb_setting('demo_mode', '0') === '1';
}

function kb_get_worker_by_id(int $workerId, bool $allowHiddenDemo = false): ?array {
    try {
        $sql = 'SELECT w.*, u.name AS user_name, u.mobile AS user_mobile, u.email AS user_email, u.status AS user_status,
                       c.category_name, c.slug AS category_slug
                FROM workers w
                JOIN users u ON u.id = w.user_id
                LEFT JOIN categories c ON c.id = w.category_id
                WHERE w.id = ? LIMIT 1';
        $stmt = kb_pdo()->prepare($sql);
        $stmt->execute([$workerId]);
        $row = $stmt->fetch();
        if (!$row) return null;
        if (!$allowHiddenDemo && !empty($row['is_demo']) && !kb_demo_mode_enabled()) {
            return null;
        }
        return $row;
    } catch (Throwable $e) {
        error_log('[KaajBondhu Worker] ' . $e->getMessage());
        return null;
    }
}

function kb_get_worker_by_user_id(int $userId): ?array {
    try {
        $stmt = kb_pdo()->prepare(
            'SELECT w.*, c.category_name, c.slug AS category_slug
             FROM workers w LEFT JOIN categories c ON c.id = w.category_id
             WHERE w.user_id = ? LIMIT 1'
        );
        $stmt->execute([$userId]);
        $row = $stmt->fetch();
        return $row ?: null;
    } catch (Throwable $e) {
        error_log('[KaajBondhu WorkerByUser] ' . $e->getMessage());
        return null;
    }
}

/** Availability for a worker on a given date (Y-m-d). Null when no record. */
function kb_availability_on(int $workerId, string $date): ?array {
    try {
        $stmt = kb_pdo()->prepare('SELECT * FROM availability WHERE worker_id = ? AND available_date = ? LIMIT 1');
        $stmt->execute([$workerId, $date]);
        $row = $stmt->fetch();
        return $row ?: null;
    } catch (Throwable $e) {
        error_log('[KaajBondhu Availability] ' . $e->getMessage());
        return null;
    }
}

/** Upcoming schedule from today onwards for a worker. */
function kb_worker_upcoming_availability(int $workerId, int $days = 14): array {
    try {
        $stmt = kb_pdo()->prepare(
            'SELECT * FROM availability
             WHERE worker_id = ? AND available_date >= CURDATE() AND available_date <= DATE_ADD(CURDATE(), INTERVAL ? DAY)
             ORDER BY available_date ASC'
        );
        $stmt->execute([$workerId, $days]);
        return $stmt->fetchAll();
    } catch (Throwable $e) {
        error_log('[KaajBondhu UpcomingAvail] ' . $e->getMessage());
        return [];
    }
}

function kb_today(): string { return date('Y-m-d'); }

function kb_format_date(?string $date): string {
    if (!$date) return '—';
    $ts = strtotime($date);
    return $ts ? date('d M Y', $ts) : $date;
}

function kb_format_datetime(?string $dt): string {
    if (!$dt) return '—';
    $ts = strtotime($dt);
    return $ts ? date('d M Y, h:i A', $ts) : $dt;
}

function kb_format_wage($amount): string {
    if ($amount === null || $amount === '') return 'Not specified';
    return KB_CURRENCY_SYMBOL . number_format((float)$amount, 0, '.', ',') . ' / day';
}

function kb_worker_photo_url(?string $photo): string {
    if (!$photo) return kb_url('assets/images/default-worker.svg');
    if (str_starts_with($photo, 'http')) return $photo;
    return kb_url('uploads/worker-photos/' . ltrim($photo, '/'));
}

function kb_is_demo_worker(array $worker): bool {
    return !empty($worker['is_demo']);
}

function kb_location_label(array $w): string {
    $parts = array_filter([
        $w['village'] ?? '',
        $w['town'] ?? '',
        $w['block'] ?? '',
        $w['district'] ?? '',
        $w['state'] ?? '',
    ]);
    $unique = [];
    foreach ($parts as $p) {
        if (!in_array($p, $unique, true)) $unique[] = $p;
    }
    return implode(', ', $unique);
}

/**
 * Worker search / matching engine (rule-based, database is the only source of truth).
 * Respects demo_mode: live mode (demo_mode=0) never returns fictional demo records.
 */
function kb_search_workers(array $filters, int $page = 1, int $perPage = KB_ITEMS_PER_PAGE): array {
    $where = ["u.status = 'active'", "w.verification_status != 'rejected'"];
    if (!kb_demo_mode_enabled()) {
        $where[] = 'w.is_demo = 0';
    }

    $whereParams = [];

    $category = trim((string)($filters['category'] ?? ''));
    if ($category !== '') {
        $cat = kb_category_by_slug($category);
        if ($cat) {
            $where[] = 'w.category_id = ?';
            $whereParams[] = (int)$cat['id'];
        } else {
            $where[] = '1=0';
        }
    }

    // Generic location search (matches village, town, block, post_office, district, state, or exact PIN)
    $loc = trim((string)($filters['location'] ?? ''));
    if ($loc !== '') {
        if (preg_match('/^[1-9][0-9]{5}$/', $loc)) {
            $where[] = 'w.pin_code = ?';
            $whereParams[] = $loc;
        } else {
            $where[] = '(w.village LIKE ? OR w.town LIKE ? OR w.block LIKE ? OR w.post_office LIKE ? OR w.district LIKE ? OR w.state LIKE ? OR w.pin_code = ?)';
            $like = '%' . $loc . '%';
            array_push($whereParams, $like, $like, $like, $like, $like, $like, $loc);
        }
    }

    foreach (['village' => 'w.village', 'town' => 'w.town', 'block' => 'w.block', 'district' => 'w.district', 'state' => 'w.state'] as $key => $col) {
        $val = trim((string)($filters[$key] ?? ''));
        if ($val !== '') {
            $where[] = "$col LIKE ?";
            $whereParams[] = '%' . $val . '%';
        }
    }

    $pin = trim((string)($filters['pin_code'] ?? ''));
    if ($pin !== '') {
        $where[] = 'w.pin_code = ?';
        $whereParams[] = $pin;
    }

    $q = trim((string)($filters['q'] ?? ''));
    if ($q !== '') {
        $where[] = '(u.name LIKE ? OR c.category_name LIKE ? OR w.other_category LIKE ? OR w.skills LIKE ? OR w.description LIKE ? OR w.village LIKE ? OR w.town LIKE ?)';
        $ql = "%$q%";
        array_push($whereParams, $ql, $ql, $ql, $ql, $ql, $ql, $ql);
    }

    $minWage = $filters['min_wage'] ?? '';
    $maxWage = $filters['max_wage'] ?? '';
    if ($minWage !== '' && is_numeric($minWage)) {
        $where[] = 'COALESCE(a.daily_wage, w.daily_wage) >= ?';
        $whereParams[] = (float)$minWage;
    }
    if ($maxWage !== '' && is_numeric($maxWage)) {
        $where[] = 'COALESCE(a.daily_wage, w.daily_wage) <= ?';
        $whereParams[] = (float)$maxWage;
    }
    $minExp = $filters['min_experience'] ?? '';
    if ($minExp !== '' && is_numeric($minExp)) {
        $where[] = 'w.experience >= ?';
        $whereParams[] = (int)$minExp;
    }

    $date = trim((string)($filters['date'] ?? ''));
    if ($date !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
        $date = '';
    }
    $targetDate = $date !== '' ? $date : kb_today();
    $time = trim((string)($filters['time'] ?? ''));
    $onlyAvailable = !empty($filters['available_only']) || $date !== '' || $time !== '';

    $joinParams = [$targetDate];
    if ($onlyAvailable) {
        $joinAvail = "INNER JOIN availability a ON a.worker_id = w.id AND a.available_date = ? AND a.status IN ('available','partial')";
        if ($time !== '' && preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $time)) {
            $timeSec = $time . ':00';
            $where[] = '(a.start_time IS NULL OR a.start_time <= ?)';
            $whereParams[] = $timeSec;
            $where[] = '(a.end_time IS NULL OR a.end_time >= ?)';
            $whereParams[] = $timeSec;
        }
    } else {
        $joinAvail = 'LEFT JOIN availability a ON a.worker_id = w.id AND a.available_date = ?';
    }

    $allParams = array_merge($joinParams, $whereParams);
    $whereSql = implode(' AND ', $where);
    $pdo = kb_pdo();

    $countStmt = $pdo->prepare(
        "SELECT COUNT(*) FROM workers w
         JOIN users u ON u.id = w.user_id
         LEFT JOIN categories c ON c.id = w.category_id
         $joinAvail
         WHERE $whereSql"
    );
    $countStmt->execute($allParams);
    $total = (int)$countStmt->fetchColumn();

    $page = max(1, $page);
    $perPage = max(1, min(50, $perPage));
    $offset = ($page - 1) * $perPage;
    $order = "CASE WHEN a.status = 'available' THEN 0 WHEN a.status = 'partial' THEN 1 ELSE 2 END,
              CASE WHEN w.verification_status = 'verified' THEN 0 ELSE 1 END,
              w.is_demo ASC,
              w.updated_at DESC";

    $stmt = $pdo->prepare(
        "SELECT w.*, u.name AS user_name, c.category_name, c.slug AS category_slug,
                a.status AS avail_status, a.available_date AS avail_date, a.start_time, a.end_time,
                a.daily_wage AS avail_wage, a.updated_at AS avail_updated_at
         FROM workers w
         JOIN users u ON u.id = w.user_id
         LEFT JOIN categories c ON c.id = w.category_id
         $joinAvail
         WHERE $whereSql
         ORDER BY $order
         LIMIT $perPage OFFSET $offset"
    );
    $stmt->execute($allParams);
    $rows = $stmt->fetchAll();

    return [
        'workers' => $rows,
        'total' => $total,
        'page' => $page,
        'per_page' => $perPage,
        'total_pages' => max(1, (int)ceil($total / $perPage)),
        'target_date' => $targetDate,
    ];
}

function kb_record_search_history(?int $userId, array $filters): void {
    if (!$userId) return;
    $parts = [];
    if (!empty($filters['category'])) $parts[] = 'Category: ' . $filters['category'];
    if (!empty($filters['q'])) $parts[] = 'Keyword: ' . $filters['q'];
    if (!empty($filters['location'])) $parts[] = 'Location: ' . $filters['location'];
    if (!empty($filters['village'])) $parts[] = 'Village: ' . $filters['village'];
    if (!empty($filters['district'])) $parts[] = 'District: ' . $filters['district'];
    if (!empty($filters['pin_code'])) $parts[] = 'PIN: ' . $filters['pin_code'];
    if (!empty($filters['date'])) $parts[] = 'Date: ' . $filters['date'];
    if (empty($parts)) return;
    $summary = mb_substr(implode(' · ', $parts), 0, 250);
    $qs = mb_substr(http_build_query(array_filter($filters, fn($v) => $v !== '' && $v !== null)), 0, 490);
    try {
        $stmt = kb_pdo()->prepare('INSERT INTO search_history (user_id, query_summary, query_string) VALUES (?, ?, ?)');
        $stmt->execute([$userId, $summary, $qs]);
    } catch (Throwable $e) {
        error_log('[KaajBondhu SearchHistory] ' . $e->getMessage());
    }
}

function kb_is_worker_saved(int $userId, int $workerId): bool {
    try {
        $stmt = kb_pdo()->prepare('SELECT 1 FROM saved_workers WHERE user_id = ? AND worker_id = ? LIMIT 1');
        $stmt->execute([$userId, $workerId]);
        return (bool)$stmt->fetchColumn();
    } catch (Throwable $e) {
        return false;
    }
}

function kb_profile_completion(array $user, array $worker): int {
    $checks = [
        !empty($user['name']),
        !empty($user['mobile']),
        !empty($worker['category_id']),
        !empty($worker['village']) || !empty($worker['town']),
        !empty($worker['pin_code']),
        !empty($worker['district']),
        !empty($worker['daily_wage']),
        !empty($worker['skills']),
        !empty($worker['description']),
        !empty($worker['profile_photo']),
    ];
    $done = count(array_filter($checks));
    return (int)round(($done / count($checks)) * 100);
}

function kb_pagination_html(array $result, string $baseQuery): string {
    if ($result['total_pages'] <= 1) return '';
    $html = '<nav class="pagination" aria-label="Pagination">';
    for ($i = 1; $i <= $result['total_pages']; $i++) {
        $sep = strpos($baseQuery, '?') === false ? '?' : '&';
        $url = $baseQuery . $sep . 'page=' . $i;
        $active = $i === $result['page'] ? ' active' : '';
        $html .= '<a class="page-link' . $active . '" href="' . kb_e($url) . '">' . $i . '</a>';
    }
    return $html . '</nav>';
}

function kb_flash(string $type, string $message): void {
    kb_start_session();
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

function kb_take_flash(): ?array {
    kb_start_session();
    $f = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return $f;
}

function kb_redirect(string $path): void {
    header('Location: ' . kb_url($path));
    exit;
}

function kb_setting(string $key, string $default = ''): string {
    static $settingsCache = null;
    if ($settingsCache === null) {
        $settingsCache = [];
        try {
            $rows = kb_pdo()->query('SELECT setting_key, setting_value FROM settings')->fetchAll();
            foreach ($rows as $r) {
                $settingsCache[$r['setting_key']] = (string)($r['setting_value'] ?? '');
            }
        } catch (Throwable $e) {
            return $default;
        }
    }
    return array_key_exists($key, $settingsCache) ? $settingsCache[$key] : $default;
}

function kb_set_setting(string $key, string $value): void {
    $stmt = kb_pdo()->prepare(
        'INSERT INTO settings (setting_key, setting_value) VALUES (?, ?)
         ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)'
    );
    $stmt->execute([$key, $value]);
}
