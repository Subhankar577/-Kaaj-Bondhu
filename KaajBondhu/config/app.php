<?php
/**
 * KaajBondhu - Application Configuration
 */
declare(strict_types=1);

date_default_timezone_set('Asia/Kolkata');

define('KB_APP_NAME', 'KaajBondhu');
define('KB_APP_TAGLINE', 'Find Solutions. Connect Locally. Work Together.');
define('KB_CURRENCY', 'INR');
define('KB_CURRENCY_SYMBOL', '₹');
define('KB_DEFAULT_LANGUAGE', 'en');
define('KB_PILOT_DISTRICT', 'Paschim Medinipur');
define('KB_PILOT_STATE', 'West Bengal');
define('KB_COUNTRY', 'India');
define('KB_MAX_UPLOAD_BYTES', 2 * 1024 * 1024); // 2 MB
define('KB_ALLOWED_IMAGE_MIMES', ['image/jpeg', 'image/png', 'image/webp']);
define('KB_ALLOWED_IMAGE_EXTS', ['jpg', 'jpeg', 'png', 'webp']);
define('KB_ITEMS_PER_PAGE', 12);
define('KB_AI_MAX_INPUT', 2000);
define('KB_AI_RATE_LIMIT', 20); // requests per hour per session/IP
define('KB_LOGIN_MAX_ATTEMPTS', 5);
define('KB_LOGIN_LOCKOUT_MINUTES', 15);

/** Absolute base URL of the app (auto-detected, works on shared hosting). */
function kb_base_url(): string {
    static $base = null;
    if ($base !== null) return $base;
    $script = $_SERVER['SCRIPT_NAME'] ?? '/';
    $dir = rtrim(str_replace('\\', '/', dirname($script)), '/');
    $fsDir = str_replace('\\', '/', realpath(__DIR__ . '/..') ?: dirname(__DIR__));
    $docRootRaw = $_SERVER['DOCUMENT_ROOT'] ?? '';
    $docRoot = $docRootRaw !== '' ? str_replace('\\', '/', realpath($docRootRaw) ?: rtrim($docRootRaw, '/')) : '';
    if ($docRoot !== '' && strpos($fsDir, $docRoot) === 0) {
        $rel = trim(substr($fsDir, strlen($docRoot)), '/');
        $base = $rel === '' ? '' : '/' . $rel;
    } else {
        $parts = array_values(array_filter(explode('/', trim($dir, '/')), fn($p) => $p !== ''));
        $known = ['admin', 'worker', 'user', 'api', 'includes', 'config', 'assets', 'database', 'uploads', 'logs'];
        while (!empty($parts) && in_array(end($parts), $known, true)) array_pop($parts);
        $base = empty($parts) ? '' : '/' . implode('/', $parts);
    }
    return $base;
}

function kb_url(string $path = ''): string {
    return kb_base_url() . '/' . ltrim($path, '/');
}
