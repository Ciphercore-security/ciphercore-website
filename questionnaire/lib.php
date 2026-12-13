<?php
declare(strict_types=1);

function e($v): string {
    return htmlspecialchars((string)$v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function db(array $cfg): PDO {
    $dsn = $cfg['db_dsn'] ?? ('sqlite:' . $cfg['db_path']);
    if (str_starts_with($dsn, 'sqlite:')) {
        $dir = dirname(substr($dsn, strlen('sqlite:')));
        if (!is_dir($dir) && !mkdir($dir, 0750, true) && !is_dir($dir)) {
            throw new RuntimeException('Could not create the questionnaire database directory.');
        }
    }

    $pdo = new PDO($dsn, $cfg['db_user'] ?? null, $cfg['db_pass'] ?? null);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $driver = $pdo->getAttribute(PDO::ATTR_DRIVER_NAME);

    if ($driver === 'mysql') {
        $pdo->query('SELECT id FROM responses LIMIT 0');
    } elseif ($driver === 'sqlite') {
        $pdo->exec('CREATE TABLE IF NOT EXISTS responses (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            created_at TEXT NOT NULL,
            ip_hash TEXT NOT NULL,
            company TEXT, name TEXT, email TEXT, phone TEXT,
            seen INTEGER NOT NULL DEFAULT 0,
            answers TEXT NOT NULL
        )');
        $pdo->exec('CREATE INDEX IF NOT EXISTS idx_responses_rate_limit ON responses (ip_hash, created_at)');
        $pdo->exec('CREATE INDEX IF NOT EXISTS idx_responses_seen ON responses (seen)');
    } else {
        throw new RuntimeException('Unsupported questionnaire database driver: ' . $driver);
    }

    return $pdo;
}

function show($v): string {
    return is_array($v) ? implode(', ', $v) : (string)$v;
}

function cut(string $s, int $n): string {
    return function_exists('mb_substr') ? mb_substr($s, 0, $n) : substr($s, 0, $n);
}
