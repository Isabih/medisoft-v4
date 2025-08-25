<?php
// $protocol = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? "https" : "http";
// $host = $_SERVER['HTTP_HOST'];
// $script = $_SERVER['SCRIPT_NAME'];
// $path = str_replace(basename($script), '', $script);

// define('BASE_URL', $protocol . "://" . $host . $path);

$protocol = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? "https" : "http";
$host = $_SERVER['HTTP_HOST'];

// This is the root of your project 
$base_path = "/hie/medisoft/";

define('BASE_URL', $protocol . "://" . $host . $base_path);
