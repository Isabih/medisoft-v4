<?php
/**
 * includes/log_target.php - one error log for the module, on Windows and Linux (2026-09-29).
 *
 * PHP normally logs into the web server's log: C:\xampp\apache\logs\error.log on
 * Windows (readable by the module), /var/log/apache2/error.log on Ubuntu (root
 * only - db/errorlog.php could never show it there). Pointing PHP's error_log at
 * hivcare/db/logs/php-errors.log gives both systems the same readable file:
 * PDO errors, crashes and the browser's quiet reports ([hivcare-client]).
 * Kept under 10 MB (one rotation). If the folder is not writable nothing
 * changes and PHP keeps its usual log. The folder is denied to the web by its
 * .htaccess (Windows) and by bin/ubuntu/hivcare-apache.conf (Ubuntu).
 */
if (!defined('HIV_LOG_FILE')) {
    $__dir = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'db' . DIRECTORY_SEPARATOR . 'logs';
    $__file = $__dir . DIRECTORY_SEPARATOR . 'php-errors.log';
    if ((is_dir($__dir) || @mkdir($__dir, 0775, true)) && is_writable($__dir)) {
        if (!is_file($__dir . DIRECTORY_SEPARATOR . '.htaccess')) { @file_put_contents($__dir . DIRECTORY_SEPARATOR . '.htaccess', "Require all denied\n"); }
        if (is_file($__file) && @filesize($__file) > 10 * 1024 * 1024) { @rename($__file, $__file . '.1'); }
        ini_set('log_errors', '1');
        ini_set('error_log', $__file);
        define('HIV_LOG_FILE', $__file);
    } else {
        define('HIV_LOG_FILE', '');
    }
    unset($__dir, $__file);
}
