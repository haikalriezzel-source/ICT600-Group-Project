<?php
/**
 * SportRent - PDO Database Connection
 * Compatible with XAMPP / Laragon (PHP 8+, MySQL / MariaDB)
 */

declare(strict_types=1);

$dbHost = getenv('SPORTRENT_DB_HOST') ?: '127.0.0.1';
$dbPort = getenv('SPORTRENT_DB_PORT') ?: '3306';
$dbName = getenv('SPORTRENT_DB_NAME') ?: 'sportrent_db';
$dbUser = getenv('SPORTRENT_DB_USER') ?: 'root';
$dbPass = getenv('SPORTRENT_DB_PASS') !== false ? (string) getenv('SPORTRENT_DB_PASS') : '';

$dsn = "mysql:host={$dbHost};port={$dbPort};dbname={$dbName};charset=utf8mb4";

$pdoOptions = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => false,
];

try {
    $pdo = new PDO($dsn, $dbUser, $dbPass, $pdoOptions);
} catch (PDOException $e) {
    http_response_code(500);
    $safeMsg = htmlspecialchars($e->getMessage(), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    echo '<!DOCTYPE html><html lang="en"><head><meta charset="UTF-8"><title>Database Connection Error - SportRent</title>'
        . '<style>body{font-family:Segoe UI,Arial,sans-serif;background:#f8fafc;color:#0f172a;padding:3rem;line-height:1.6;}'
        . '.box{max-width:640px;margin:0 auto;background:#fff;border:1px solid #e2e8f0;border-radius:16px;padding:2rem;box-shadow:0 10px 25px rgba(15,23,42,.08);}'
        . 'h1{margin-top:0;color:#dc2626;font-size:1.4rem;}code{background:#f1f5f9;padding:.15rem .4rem;border-radius:6px;}</style></head><body>'
        . '<div class="box"><h1>Unable to Connect to SportRent Database</h1>'
        . '<p>Please ensure MySQL is running in XAMPP/Laragon and that you have imported <code>database.sql</code> to create <code>sportrent_db</code>.</p>'
        . '<p style="font-size:.875rem;color:#64748b;">Details: ' . $safeMsg . '</p></div></body></html>';
    exit;
}
