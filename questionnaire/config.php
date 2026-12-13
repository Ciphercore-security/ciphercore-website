<?php
$defaults = [
    'admin_user'   => 'admin',
    'admin_hash'   => '',
    'formspree_endpoint' => 'https://formspree.io/f/mdeaywbo',
    'db_path'      => __DIR__ . '/data/responses.sqlite',
    'db_dsn'       => getenv('QUESTIONNAIRE_DB_DSN') ?: 'sqlite:' . __DIR__ . '/data/responses.sqlite',
    'db_user'      => getenv('QUESTIONNAIRE_DB_USER') ?: null,
    'db_pass'      => getenv('QUESTIONNAIRE_DB_PASS') ?: null,
    'allowed_origins' => [
        'https://ciphercoresecurity.co.za',
        'https://www.ciphercoresecurity.co.za',
    ],
];

$localPath = __DIR__ . '/config.local.php';
$local = is_file($localPath) ? require $localPath : [];
if (!is_array($local)) {
    throw new RuntimeException('config.local.php must return an array.');
}

return array_replace($defaults, $local);
