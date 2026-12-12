<?php
require __DIR__ . '/lib.php';
$cfg = require __DIR__ . '/config.php';
header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');

function out(int $code, array $d): never {
    http_response_code($code);
    echo json_encode($d);
    exit;
}

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') out(405, ['ok' => false]);
$raw = file_get_contents('php://input', false, null, 0, 120001);
if ($raw === false || strlen($raw) > 120000) out(413, ['ok' => false]);
$in = json_decode($raw, true);
if (!is_array($in) || !is_array($in['answers'] ?? null)) out(400, ['ok' => false]);

$clean = [];
foreach ($in['answers'] as $k => $v) {
    if (!is_string($k) || !preg_match('/^[a-z]{2,20}$/', $k) || count($clean) >= 60) continue;
    if (is_array($v)) {
        $v = array_slice(array_map(fn($x) => cut((string)$x, 200), array_filter($v, 'is_string')), 0, 30);
    } elseif (is_string($v)) {
        $v = cut($v, 5000);
    } else {
        continue;
    }
    $clean[$k] = $v;
}
$str = fn($k) => is_string($clean[$k] ?? null) ? $clean[$k] : '';
if ($str('company') === '' || !filter_var($str('email'), FILTER_VALIDATE_EMAIL)) out(422, ['ok' => false]);

try {
    $pdo = db($cfg);
    $ip = hash('sha256', ($_SERVER['REMOTE_ADDR'] ?? '') . __DIR__);
    $st = $pdo->prepare('SELECT COUNT(*) FROM responses WHERE ip_hash = ? AND created_at > ?');
    $st->execute([$ip, gmdate('c', time() - 3600)]);
    if ((int)$st->fetchColumn() >= 10) out(429, ['ok' => false]);

    $st = $pdo->prepare('INSERT INTO responses (created_at, ip_hash, company, name, email, phone, answers) VALUES (?,?,?,?,?,?,?)');
    $st->execute([gmdate('c'), $ip, $str('company'), $str('name'), $str('email'), $str('phone'), json_encode($clean, JSON_UNESCAPED_UNICODE)]);
} catch (Throwable $ex) {
    error_log('questionnaire: ' . $ex->getMessage());
    out(500, ['ok' => false]);
}

if (filter_var($cfg['notify_email'] ?? '', FILTER_VALIDATE_EMAIL)) {
    $labels = require __DIR__ . '/labels.php';
    $body = '';
    foreach ($labels as $id => [$sec, $label]) $body .= $label . ': ' . show($clean[$id] ?? '-') . "\n";
    $subject = 'New website questionnaire: ' . preg_replace('/[\r\n]+/', ' ', $str('company'));
    @mail($cfg['notify_email'], $subject, $body, 'Reply-To: ' . $str('email') . "\r\nContent-Type: text/plain; charset=UTF-8");
}
out(200, ['ok' => true]);
