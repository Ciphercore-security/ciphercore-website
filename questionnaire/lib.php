<?php
declare(strict_types=1);

function e($v): string {
    return htmlspecialchars((string)$v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function db(array $cfg): PDO {
    $dir = dirname($cfg['db_path']);
    if (!is_dir($dir)) mkdir($dir, 0750, true);
    $pdo = new PDO('sqlite:' . $cfg['db_path']);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->exec('CREATE TABLE IF NOT EXISTS responses (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        created_at TEXT NOT NULL,
        ip_hash TEXT NOT NULL,
        company TEXT, name TEXT, email TEXT, phone TEXT,
        seen INTEGER NOT NULL DEFAULT 0,
        answers TEXT NOT NULL
    )');
    $pdo->exec('CREATE TABLE IF NOT EXISTS admin_login_attempts (
        ip_hash TEXT NOT NULL,
        attempted_at INTEGER NOT NULL
    )');
    $pdo->exec('CREATE INDEX IF NOT EXISTS admin_login_attempts_ip_time
        ON admin_login_attempts (ip_hash, attempted_at)');
    return $pdo;
}

function show($v): string {
    return is_array($v) ? implode(', ', $v) : (string)$v;
}

function cut(string $s, int $n): string {
    return function_exists('mb_substr') ? mb_substr($s, 0, $n) : substr($s, 0, $n);
}
