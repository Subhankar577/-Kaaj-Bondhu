<?php
/**
 * KaajBondhu - Local / Preview PHP Built-in Server Router
 * Enforces the same directory & file protections as .htaccess when running `php -S`.
 * On Apache / Hostinger LiteSpeed, .htaccess handles this natively.
 */
declare(strict_types=1);

$uri = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$cleanUri = rawurldecode($uri);

// Block private directories, dotfiles, SQL/log files, and PHP execution inside uploads/
if (
    preg_match('#^/(config|database|includes|logs)(/|$)#i', $cleanUri) ||
    preg_match('#(^|/)\.(?!well-known/)#', $cleanUri) ||
    preg_match('#\.(sql|log|ini|env|sh|bak)$#i', $cleanUri) ||
    preg_match('#^/uploads/.*\.(php\d*|phtml|phar|pl|py|cgi|sh)$#i', $cleanUri) ||
    $cleanUri === '/router.php'
) {
    http_response_code(403);
    header('Content-Type: text/plain; charset=utf-8');
    exit('403 Forbidden');
}

$fullPath = __DIR__ . $cleanUri;

if ($cleanUri !== '/' && is_file($fullPath)) {
    // Let PHP built-in server serve static assets and existing .php scripts
    return false;
}

if ($cleanUri === '/' || $cleanUri === '') {
    require __DIR__ . '/index.php';
    return true;
}

if (is_dir($fullPath) && is_file(rtrim($fullPath, '/') . '/index.php')) {
    require rtrim($fullPath, '/') . '/index.php';
    return true;
}

require __DIR__ . '/404.php';
return true;
