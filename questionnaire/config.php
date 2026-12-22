<?php
$config = [
    'admin_user'   => 'admin',
    'admin_hash'   => '',
    'formspree_endpoint' => 'https://formspree.io/f/mdeaywbo',
    'db_path'      => __DIR__ . '/data/responses.sqlite',
];

$localConfigPath = __DIR__ . '/config.local.php';
if (is_file($localConfigPath)) {
    $localConfig = require $localConfigPath;
    if (!is_array($localConfig)) {
        throw new UnexpectedValueException('Local questionnaire configuration must return an array.');
    }
    $config = array_replace($config, $localConfig);
}

$adminUser = getenv('QUESTIONNAIRE_ADMIN_USER');
if ($adminUser !== false && $adminUser !== '') {
    $config['admin_user'] = $adminUser;
}

$adminHash = getenv('QUESTIONNAIRE_ADMIN_HASH');
if ($adminHash !== false && $adminHash !== '') {
    $config['admin_hash'] = $adminHash;
}

return $config;
