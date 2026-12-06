<?php
/**
 * KaajBondhu - Database Configuration (PDO / MySQL)
 * Reads credentials from server environment variables (KB_DB_HOST, KB_DB_NAME, KB_DB_USER, KB_DB_PASS)
 * or an optional private file outside public_html (../kaajbondhu-secrets.php).
 * On shared hosting without env vars, create ../kaajbondhu-secrets.php above public_html
 * or edit local values here (config/ is blocked from web access via .htaccess).
 */
declare(strict_types=1);

function kb_db_config(): array {
    $externalSecrets = dirname(__DIR__, 2) . '/kaajbondhu-secrets.php';
    $ext = is_file($externalSecrets) ? (require $externalSecrets) : [];
    if (!is_array($ext)) $ext = [];

    return [
        'host' => getenv('KB_DB_HOST') ?: ($ext['db_host'] ?? 'localhost'),
        'name' => getenv('KB_DB_NAME') ?: ($ext['db_name'] ?? 'kaajbondhu_db'),
        'user' => getenv('KB_DB_USER') ?: ($ext['db_user'] ?? 'your_db_username'),
        'pass' => getenv('KB_DB_PASS') ?: ($ext['db_pass'] ?? ''),
        'charset' => 'utf8mb4',
    ];
}

function kb_pdo(): PDO {
    static $pdo = null;
    if ($pdo instanceof PDO) return $pdo;
    $c = kb_db_config();
    $dsn = "mysql:host={$c['host']};dbname={$c['name']};charset={$c['charset']}";
    try {
        $pdo = new PDO($dsn, (string)$c['user'], (string)$c['pass'], [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]);
    } catch (PDOException $e) {
        error_log('[KaajBondhu DB] ' . $e->getMessage());
        if (PHP_SAPI === 'cli') throw $e;
        http_response_code(500);
        exit('Database connection failed. Please verify database configuration or try again later.');
    }
    return $pdo;
}
