<?php
/**
 * db/webcheck.php - READ-ONLY. Which PHP does the WEB SERVER run, and does it have
 * what the module needs? Added 2026-09-23 for bin/ubuntu/hearts360-integrate.sh.
 *
 * On Ubuntu Apache's PHP (libapache2-mod-php8.x) and the command-line PHP are
 * separate installs - often different versions - and each needs its own
 * php8.x-mysql / -mbstring / ... packages. A command-line check alone passes
 * while every module page dies with "Call to undefined function mysqli_connect()".
 * This page deliberately does NOT include link.php, so it still answers then.
 * Access: localhost only.
 */
if (!in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1', '::1'], true)) { http_response_code(403); exit('webcheck: localhost only'); }
header('Content-Type: application/json');
$need = ['pdo_mysql', 'mysqli', 'mbstring', 'curl', 'zip', 'dom', 'json', 'session'];
$missing = array_values(array_filter($need, fn($e) => !extension_loaded($e)));
$user = function_exists('posix_getpwuid') ? (posix_getpwuid(posix_geteuid())['name'] ?? null) : get_current_user();
echo json_encode([
    'ok'              => !$missing && version_compare(PHP_VERSION, '8.0.0', '>='),
    'php'             => PHP_VERSION,
    'minor'           => PHP_MAJOR_VERSION . '.' . PHP_MINOR_VERSION,
    'sapi'            => PHP_SAPI,
    'missing'         => $missing,
    'allow_url_fopen' => (bool) ini_get('allow_url_fopen'),
    'user'            => $user,
    'ini'             => php_ini_loaded_file(),
], JSON_UNESCAPED_SLASHES);
