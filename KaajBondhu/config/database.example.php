<?php
/**
 * KaajBondhu - Database Configuration EXAMPLE
 * Copy this file to config/database.php (or set environment variables on your host)
 * and fill in your MySQL / MariaDB credentials.
 * Never commit real production credentials to a public repository.
 */
declare(strict_types=1);

function kb_db_config(): array {
    return [
        'host' => getenv('KB_DB_HOST') ?: 'localhost',
        'name' => getenv('KB_DB_NAME') ?: 'kaajbondhu_db',
        'user' => getenv('KB_DB_USER') ?: 'your_db_username',
        'pass' => getenv('KB_DB_PASS') ?: 'your_strong_db_password',
        'charset' => 'utf8mb4',
    ];
}

function kb_pdo(): PDO {
    static $pdo = null;
    if ($pdo instanceof PDO) return $pdo;
    $c = kb_db_config();
    $dsn = "mysql:host={$c['host']};dbname={$c['name']};charset={$c['charset']}";
    try {
        $pdo = new PDO($dsn, $c['user'], $c['pass'], [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]);
    } catch (PDOException $e) {
        error_log('[KaajBondhu DB] ' . $e->getMessage());
        if (PHP_SAPI === 'cli') throw $e;
        http_response_code(500);
        exit('Database connection failed. Please try again later or contact support.');
    }
    return $pdo;
}
