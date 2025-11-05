<?php
// simple DB connector for includes
if (!file_exists(__DIR__ . '/config.php')) {
    throw new Exception('Missing config.php. Copy config.sample.php to config.php and fill in DB credentials');
}
$cfg = include __DIR__ . '/config.php';
$GLOBALS['app_cfg'] = $cfg; // expose app config globally for helpers

$conn = new mysqli(
    $cfg['db_host'] ?? 'localhost',
    $cfg['db_user'] ?? 'root',
    $cfg['db_pass'] ?? '',
    $cfg['db_name'] ?? 'sinora',
    $cfg['db_port'] ?? 3306
);

if ($conn->connect_errno) {
    // in production, avoid echoing DB errors
    die('Database connection failed: ' . $conn->connect_error);
}

$conn->set_charset('utf8mb4');

return $conn;
