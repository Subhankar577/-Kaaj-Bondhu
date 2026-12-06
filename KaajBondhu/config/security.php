<?php
/**
 * KaajBondhu - Security helpers: CSRF, escaping, validation, uploads, rate limits.
 */
declare(strict_types=1);

require_once __DIR__ . '/auth.php';

function kb_csrf_token(): string {
    kb_start_session();
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function kb_csrf_field(): string {
    return '<input type="hidden" name="csrf_token" value="' . htmlspecialchars(kb_csrf_token(), ENT_QUOTES, 'UTF-8') . '">';
}

function kb_csrf_verify(?string $token): bool {
    kb_start_session();
    if (empty($token) || empty($_SESSION['csrf_token'])) return false;
    return hash_equals($_SESSION['csrf_token'], $token);
}

function kb_require_csrf(): void {
    $token = $_POST['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? null;
    if (!kb_csrf_verify(is_string($token) ? $token : null)) {
        http_response_code(419);
        exit('Session expired or invalid security token. Please refresh the page and try again.');
    }
}

function kb_e(?string $value): string {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

function kb_clean(string $value, int $max = 500): string {
    $value = trim(strip_tags($value));
    if (mb_strlen($value) > $max) $value = mb_substr($value, 0, $max);
    return $value;
}

function kb_valid_indian_mobile(string $mobile): bool {
    $digits = preg_replace('/\D+/', '', $mobile);
    if (strlen($digits) === 12 && str_starts_with($digits, '91')) $digits = substr($digits, 2);
    if (strlen($digits) === 11 && str_starts_with($digits, '0')) $digits = substr($digits, 1);
    return (bool)preg_match('/^[6-9]\d{9}$/', $digits);
}

function kb_normalize_mobile(string $mobile): string {
    $digits = preg_replace('/\D+/', '', $mobile);
    if (strlen($digits) === 12 && str_starts_with($digits, '91')) $digits = substr($digits, 2);
    if (strlen($digits) === 11 && str_starts_with($digits, '0')) $digits = substr($digits, 1);
    return $digits;
}

function kb_valid_pin(string $pin): bool {
    return (bool)preg_match('/^[1-9][0-9]{5}$/', trim($pin));
}

function kb_valid_password(string $password): array {
    $errors = [];
    if (mb_strlen($password) < 8) $errors[] = 'Password must be at least 8 characters long.';
    if (!preg_match('/[A-Za-z]/', $password)) $errors[] = 'Password must contain at least one letter.';
    if (!preg_match('/\d/', $password)) $errors[] = 'Password must contain at least one number.';
    return $errors;
}

/** Validate an uploaded image. Returns [bool $ok, string $error, ?string $safeName, ?string $mime]. */
function kb_validate_image_upload(array $file, string $destDir): array {
    if (!isset($file['error']) || $file['error'] === UPLOAD_ERR_NO_FILE) {
        return [false, 'No file uploaded.', null, null];
    }
    if ($file['error'] !== UPLOAD_ERR_OK) {
        return [false, 'File upload failed. Please try again.', null, null];
    }
    if (($file['size'] ?? 0) > KB_MAX_UPLOAD_BYTES) {
        return [false, 'Image is too large. Maximum size is 2 MB.', null, null];
    }
    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $finfo->file($file['tmp_name']);
    if (!in_array($mime, KB_ALLOWED_IMAGE_MIMES, true)) {
        return [false, 'Only JPG, PNG or WebP images are allowed.', null, null];
    }
    $ext = match ($mime) {
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
        default => 'jpg',
    };
    $safeName = bin2hex(random_bytes(16)) . '.' . $ext;
    if (!is_dir($destDir)) mkdir($destDir, 0755, true);
    $dest = rtrim($destDir, '/') . '/' . $safeName;
    if (!move_uploaded_file($file['tmp_name'], $dest)) {
        return [false, 'Could not save the uploaded image.', null, null];
    }
    chmod($dest, 0644);
    return [true, '', $safeName, $mime];
}

/** Simple per-session rate limiter for AI / sensitive APIs. Returns true if allowed. */
function kb_rate_limit_check(string $bucket, int $max, int $windowSeconds): bool {
    kb_start_session();
    $now = time();
    $key = 'rl_' . $bucket;
    $hits = $_SESSION[$key] ?? [];
    $hits = array_values(array_filter($hits, fn($t) => $now - (int)$t < $windowSeconds));
    if (count($hits) >= $max) {
        $_SESSION[$key] = $hits;
        return false;
    }
    $hits[] = $now;
    $_SESSION[$key] = $hits;
    return true;
}

function kb_json_response(bool $success, string $message = '', $data = null, int $status = 200): void {
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    header('X-Content-Type-Options: nosniff');
    echo json_encode(['success' => $success, 'message' => $message, 'data' => $data], JSON_UNESCAPED_UNICODE);
    exit;
}

function kb_admin_log(int $adminId, string $action, ?string $targetType = null, ?int $targetId = null): void {
    try {
        $stmt = kb_pdo()->prepare('INSERT INTO admin_logs (admin_id, action, target_type, target_id) VALUES (?, ?, ?, ?)');
        $stmt->execute([$adminId, $action, $targetType, $targetId]);
    } catch (Throwable $e) {
        error_log('[KaajBondhu AdminLog] ' . $e->getMessage());
    }
}

/** Merge POST fields with optional JSON request body. */
function kb_request_input(): array {
    $data = $_POST;
    $ct = $_SERVER['CONTENT_TYPE'] ?? '';
    if (stripos($ct, 'application/json') !== false) {
        $raw = file_get_contents('php://input');
        if (is_string($raw) && $raw !== '') {
            $decoded = json_decode($raw, true);
            if (is_array($decoded)) {
                $data = array_merge($decoded, $data);
            }
        }
    }
    return $data;
}

function kb_api_require_method(string $method): void {
    if (strtoupper($_SERVER['REQUEST_METHOD'] ?? '') !== strtoupper($method)) {
        kb_json_response(false, 'Method not allowed.', null, 405);
    }
}

function kb_api_require_csrf(?array $input = null): void {
    $in = $input ?? kb_request_input();
    $token = $in['csrf_token'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? null);
    if (!kb_csrf_verify(is_string($token) ? $token : null)) {
        kb_json_response(false, 'Session expired or invalid security token. Please refresh the page and try again.', null, 419);
    }
}

