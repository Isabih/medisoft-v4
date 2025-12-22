<?php
$isHttps =
    (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
    || (!empty($_SERVER['HTTP_X_FORWARDED_PROTO']) && $_SERVER['HTTP_X_FORWARDED_PROTO'] === 'https')
    || (!empty($_SERVER['SERVER_PORT']) && $_SERVER['SERVER_PORT'] == 443);

$protocol = $isHttps ? 'https' : 'http';
$host = $_SERVER['HTTP_HOST'];

// Detect project root dynamically
$scriptDir = dirname($_SERVER['SCRIPT_NAME']);
$base_path = rtrim($scriptDir, '/') . '/';

define('BASE_URL', $protocol . '://' . $host . $base_path);
