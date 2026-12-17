<?php
declare(strict_types=1);
require __DIR__ . '/lib.php';
$cfg = require __DIR__ . '/config.php';
$labels = require __DIR__ . '/labels.php';

header('X-Frame-Options: DENY');
header('X-Content-Type-Options: nosniff');
header('Strict-Transport-Security: max-age=63072000; includeSubDomains; preload');
header('Referrer-Policy: no-referrer');
header('Permissions-Policy: camera=(), microphone=(), geolocation=(), payment=(), usb=(), magnetometer=(), gyroscope=(), accelerometer=()');
header('Cross-Origin-Opener-Policy: same-origin');
header('Cross-Origin-Resource-Policy: same-origin');
header('X-Permitted-Cross-Domain-Policies: none');
header('X-XSS-Protection: 0');
header("Content-Security-Policy: default-src 'none'; img-src 'self'; style-src 'unsafe-inline'; form-action 'self'; frame-ancestors 'none'; base-uri 'none'; object-src 'none'; upgrade-insecure-requests");
header('Cache-Control: no-store');
session_set_cookie_params(['httponly' => true, 'samesite' => 'Strict', 'secure' => !empty($_SERVER['HTTPS'])]);
session_start();
if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(16));
$csrf = $_SESSION['csrf'];
$post = ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST';
if ($post && !hash_equals($csrf, (string)($_POST['csrf'] ?? ''))) { http_response_code(400); exit('Invalid request.'); }

function page(string $title, string $body, bool $head = true): void {
    echo '<!DOCTYPE html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>'.e($title).' | CipherCore Security</title><style>
body{font:16px/1.5 system-ui,sans-serif;margin:0;background:#eef3f8;color:#0b1f41}.top{background:#fff;border-bottom:1px solid #cdd9e5}.top>div{max-width:1000px;margin:auto;padding:10px 16px;display:flex;gap:12px;align-items:center}.top img{width:44px;height:44px}.top b{display:block}.top span{color:#51647a}.w{max-width:1000px;margin:auto;padding:20px 16px}table{width:100%;border-collapse:collapse;background:#fff}th,td{padding:10px;border-bottom:1px solid #cfd8df;text-align:left;vertical-align:top}.c{background:#fff;border:1px solid #cfd8df;border-radius:8px;padding:20px;margin-bottom:16px}input,button{font:inherit;padding:9px 12px;border-radius:6px;border:1px solid #9fb0bc}button,a.b{background:#12376d;color:#fff;border-color:#12376d;cursor:pointer;text-decoration:none;display:inline-block;padding:9px 14px;border-radius:6px}.g{background:#fff!important;color:#14202b!important;border-color:#9fb0bc!important}.d{background:#b3261e;border-color:#b3261e}dt{font-weight:700;margin-top:12px}dd{margin:2px 0 0;white-space:pre-wrap;word-break:break-word}.bar{display:flex;gap:8px;flex-wrap:wrap;margin:12px 0}.m{color:#566574}.e{color:#b3261e}.n{background:#1f8fcb;color:#fff;border-radius:99px;padding:1px 9px;font-size:.78rem;font-weight:700;margin-left:6px}
</style></head><body>'.($head?'<div class="top"><div><img src="assets/icon.png" alt=""><p style="margin:0"><b>CipherCore Security</b><span>Client questionnaire: owner area (private)</span></p></div></div>':'').'<div class="w">'.$body.'</div></body></html>';
    exit;
}

if (($cfg['admin_hash'] ?? '') === '') {
    if (!in_array((string)($_SERVER['REMOTE_ADDR'] ?? ''), ['127.0.0.1','::1'], true)) {
        http_response_code(503);
        page('Setup unavailable','<div class="c"><h1>Setup unavailable</h1><p>Admin setup must be completed before deployment.</p></div>');
    }
    $out='';
    if ($post && strlen((string)($_POST['pw'] ?? '')) >= 12) {
        $out='<p>Copy this into <b>config.php</b>:</p><p><code style="word-break:break-all">'.e(password_hash($_POST['pw'], PASSWORD_DEFAULT)).'</code></p>';
    } elseif ($post) $out='<p class="e">Use at least 12 characters.</p>';
    page('Setup','<div class="c"><h1>First-time setup</h1><form method="post"><input type="hidden" name="csrf" value="'.e($csrf).'"><input type="password" name="pw" autocomplete="new-password"> <button>Generate hash</button></form>'.$out.'</div>');
}

if ($post && isset($_POST['logout'])) { $_SESSION=[]; session_destroy(); header('Location: admin.php'); exit; }
if ($post && isset($_POST['user'])) {
    $ok=hash_equals((string)$cfg['admin_user'],(string)$_POST['user']) && password_verify((string)($_POST['pass'] ?? ''),$cfg['admin_hash']);
    if ($ok) { session_regenerate_id(true); $_SESSION['in']=true; $_SESSION['csrf']=bin2hex(random_bytes(16)); header('Location: admin.php'); exit; }
    sleep(2); $err='Wrong username or password.';
}
if (empty($_SESSION['in'])) page('Sign in','<div class="c" style="max-width:380px;margin:40px auto"><img src="assets/logo.jpg.jpeg" alt="CipherCore Security" style="display:block;width:210px;max-width:70%;margin:0 auto 8px"><h1 style="text-align:center">Owner sign in</h1>'.(isset($err)?'<p class="e">'.e($err).'</p>':'').'<form method="post"><p><input name="user" placeholder="Username" autocomplete="username" style="width:100%"></p><p><input type="password" name="pass" placeholder="Password" autocomplete="current-password" style="width:100%"></p><input type="hidden" name="csrf" value="'.e($csrf).'"><button>Sign in</button></form></div>',false);

$pdo=db($cfg);
if ($post && isset($_POST['delete'])) { $pdo->prepare('DELETE FROM responses WHERE id = ?')->execute([(int)$_POST['delete']]); header('Location: admin.php'); exit; }

if (isset($_GET['csv'])) {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="questionnaire-responses.csv"');
    $f=fopen('php://output','w'); fwrite($f,"\xEF\xBB\xBF");
    $safe=fn($v)=>preg_match('/^[=+\-@\t\r]/',(string)$v)?"'".$v:(string)$v;
    fputcsv($f,array_merge(['ID','Submitted'],array_map(fn($l)=>$l[1],array_values($labels))));
    foreach($pdo->query('SELECT * FROM responses ORDER BY id DESC') as $r){$a=json_decode($r['answers'],true)?:[];$row=[$r['id'],$r['created_at']];foreach($labels as $id=>$_)$row[]=$safe(show($a[$id]??''));fputcsv($f,$row);}
    exit;
}

$top='<form method="post" class="bar"><input type="hidden" name="csrf" value="'.e($csrf).'"><a class="b g" href="admin.php">All responses</a><a class="b g" href="admin.php?csv=1">Download CSV</a><button class="g" name="logout" value="1">Sign out</button></form>';

if (isset($_GET['id'])) {
    $st=$pdo->prepare('SELECT * FROM responses WHERE id = ?');$st->execute([(int)$_GET['id']]);$r=$st->fetch(PDO::FETCH_ASSOC);
    if (!$r) page('Not found',$top.'<div class="c">Response not found.</div>');
    $pdo->prepare('UPDATE responses SET seen = 1 WHERE id = ?')->execute([(int)$r['id']]);
    $a=json_decode($r['answers'],true)?:[];$h='<div class="c"><h1>'.e($r['company']).'</h1><p class="m">Received '.e($r['created_at']).' (UTC)</p>'; $sec='';
    foreach($labels as $id=>[$s,$l]){if($s!==$sec){$h.=($sec?' </dl>':'').'<h2>'.e($s).'</h2><dl>'; $sec=$s;} $h.='<dt>'.e($l).'</dt><dd>'.e(show($a[$id]??'')?:'Not answered').'</dd>'; }
    $h.='</dl><form method="post" onsubmit="return confirm(\'Delete this response permanently?\')"><input type="hidden" name="csrf" value="'.e($csrf).'"><button class="d" name="delete" value="'.(int)$r['id'].'">Delete response</button></form></div>';
    page('Response',$top.$h);
}

$q=trim((string)($_GET['q']??''));
if($q!==''){$like='%'.str_replace(['%','_'],['\%','\_'],$q).'%';$st=$pdo->prepare("SELECT * FROM responses WHERE company LIKE :company ESCAPE '\\' OR name LIKE :name ESCAPE '\\' OR email LIKE :email ESCAPE '\\' OR answers LIKE :answers ESCAPE '\\' ORDER BY id DESC");$st->execute([':company'=>$like,':name'=>$like,':email'=>$like,':answers'=>$like]);$rows=$st->fetchAll(PDO::FETCH_ASSOC);}else{$rows=$pdo->query('SELECT * FROM responses ORDER BY id DESC')->fetchAll(PDO::FETCH_ASSOC);}
$new=(int)$pdo->query('SELECT COUNT(*) FROM responses WHERE seen = 0')->fetchColumn();
$h='<h1>Responses ('.count($rows).')'.($new?' <span class="n">'.$new.' new</span>':'').'</h1>'.$top.'<form class="bar"><input name="q" value="'.e($q).'" placeholder="Search company, name, email or any answer"> <button>Search</button></form>';
if(!$rows)$h.='<div class="c">No responses yet.</div>';else{$h.='<table><tr><th>Received</th><th>Company</th><th>Contact</th><th>Phone</th><th></th></tr>';foreach($rows as$r){$h.='<tr><td>'.e(substr($r['created_at'],0,16)).'</td><td>'.e($r['company']).($r['seen']?'':'<span class="n">New</span>').'</td><td>'.e($r['name']).'<br><span class="m">'.e($r['email']).'</span></td><td>'.e($r['phone']).'</td><td><a href="admin.php?id='.(int)$r['id'].'">Open</a></td></tr>';}$h.='</table>';}
page('Responses',$h);
