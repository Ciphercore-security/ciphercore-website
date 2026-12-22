<?php
require __DIR__ . '/lib.php';
$cfg = require __DIR__ . '/config.php';
header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header('Strict-Transport-Security: max-age=63072000; includeSubDomains; preload');
header('Referrer-Policy: no-referrer');
header('Permissions-Policy: camera=(), microphone=(), geolocation=(), payment=(), usb=(), magnetometer=(), gyroscope=(), accelerometer=()');
header('Cross-Origin-Opener-Policy: same-origin');
header('Cross-Origin-Resource-Policy: same-origin');
header('X-Permitted-Cross-Domain-Policies: none');
header('X-XSS-Protection: 0');
header("Content-Security-Policy: default-src 'none'; frame-ancestors 'none'; base-uri 'none'; form-action 'none'; object-src 'none'");
header('Cache-Control: no-store');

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

$labels = require __DIR__ . '/labels.php';
$clean = [];
foreach ($in['answers'] as $k => $v) {
    if (!is_string($k) || !array_key_exists($k, $labels) || count($clean) >= 60) continue;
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
} catch (Throwable $ex) {
    error_log('questionnaire: ' . $ex->getMessage());
    out(500, ['ok' => false]);
}

$endpoint = $cfg['formspree_endpoint'] ?? '';
$endpointParts = is_string($endpoint) ? parse_url($endpoint) : false;
if (!is_string($endpoint)
    || !filter_var($endpoint, FILTER_VALIDATE_URL)
    || !is_array($endpointParts)
    || ($endpointParts['scheme'] ?? '') !== 'https'
    || strtolower((string)($endpointParts['host'] ?? '')) !== 'formspree.io'
    || !preg_match('~^/f/[A-Za-z0-9]+$~D', (string)($endpointParts['path'] ?? ''))
    || isset($endpointParts['user'])
    || isset($endpointParts['pass'])
    || isset($endpointParts['port'])
    || isset($endpointParts['query'])
    || isset($endpointParts['fragment'])) {
    error_log('questionnaire: Formspree endpoint is not configured');
    out(503, ['ok' => false]);
}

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
        'follow_location' => 0,
        'max_redirects' => 0,
        'protocol_version' => 1.1,
    ],
    'ssl' => [
        'verify_peer' => true,
        'verify_peer_name' => true,
    ],
]);
$response = @file_get_contents($endpoint, false, $context);
$statusLine = $http_response_header[0] ?? '';
if ($response === false || !preg_match('/\s2\d\d\s/', $statusLine)) {
    error_log('questionnaire: Formspree submission failed (' . ($statusLine ?: (error_get_last()['message'] ?? 'connection error')) . ')');
    out(503, ['ok' => false]);
}

try {
    $st = $pdo->prepare('INSERT INTO responses (created_at, ip_hash, company, name, email, phone, answers) VALUES (?,?,?,?,?,?,?)');
    $st->execute([gmdate('c'), $ip, $str('company'), $str('name'), $str('email'), $str('phone'), json_encode($clean, JSON_UNESCAPED_UNICODE)]);
} catch (Throwable $ex) {
    error_log('questionnaire: Formspree accepted response, but local storage failed: ' . $ex->getMessage());
    out(500, ['ok' => false]);
}

out(200, ['ok' => true]);
