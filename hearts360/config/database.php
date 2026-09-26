<?php
/** Compatibility shim: the connection is Medisoft's (includes/db_link.php). Kept for bin/ scripts. */
require_once __DIR__ . '/../includes/db_link.php';
return [
    'driver' => 'mysql',
    'host' => DB_HOST,
    'port' => DB_PORT,
    'database' => DB_NAME,
    'username' => DB_USER,
    'password' => DB_PASS,
    'charset' => 'utf8mb4',
    'collation' => 'utf8mb4_unicode_ci',
];
