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

$origin = $_SERVER['HTTP_ORIGIN'] ?? '';
if ($origin !== '') {
    $allowedOrigins = $cfg['allowed_origins'] ?? [];
    if (!is_array($allowedOrigins) || !in_array($origin, $allowedOrigins, true)) {
        out(403, ['ok' => false]);
    }
    header('Access-Control-Allow-Origin: ' . $origin);
    header('Vary: Origin');
}

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'OPTIONS') {
    if ($origin !== '') {
        header('Access-Control-Allow-Methods: POST, OPTIONS');
        header('Access-Control-Allow-Headers: Accept, Content-Type');
        header('Access-Control-Max-Age: 600');
    }
    http_response_code(204);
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
    error_log('questionnaire: database write failed: ' . $ex->getMessage());
    out(500, ['ok' => false]);
}

$endpoint = $cfg['formspree_endpoint'] ?? '';
$notificationSent = null;
if ($endpoint !== '') {
    if (!filter_var($endpoint, FILTER_VALIDATE_URL) || !str_starts_with($endpoint, 'https://formspree.io/f/')) {
        error_log('questionnaire: invalid Formspree endpoint; response was saved to the database');
    } else {
        $labels = require __DIR__ . '/labels.php';
        $body = '';
        $fields = [
            'name' => $str('name'),
            'email' => $str('email'),
            'company' => $str('company'),
            'phone' => $str('phone'),
            '_subject' => 'New website questionnaire: ' . preg_replace('/[\r\n]+/', ' ', $str('company')),
        ];
        foreach ($labels as $id => [$section, $label]) {
            $value = $clean[$id] ?? '-';
            $fields[$section . ' - ' . $label] = show($value ?: '-');
            $body .= $label . ': ' . show($value ?: '-') . "\n";
        }

        $fields['message'] = $body;
        $context = stream_context_create([
            'http' => [
                'method' => 'POST',
                'header' => "Accept: application/json\r\nContent-Type: application/x-www-form-urlencoded\r\n",
                'content' => http_build_query($fields),
                'timeout' => 20,
                'ignore_errors' => true,
            ],
        ]);
        $response = @file_get_contents($endpoint, false, $context);
        $statusLine = $http_response_header[0] ?? '';
        $notificationSent = $response !== false && preg_match('/\s2\d\d\s/', $statusLine) === 1;
        if (!$notificationSent) {
            error_log('questionnaire: Formspree notification failed after the response was saved (' . ($statusLine ?: (error_get_last()['message'] ?? 'connection error')) . ')');
        }
    }
}

out(200, ['ok' => true, 'notification_sent' => $notificationSent]);
