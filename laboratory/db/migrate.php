<?php
/**
 * migrate.php - schema for the laboratory module's own table(s).
 *
 *   db/migrate.php            status only, changes nothing
 *   db/migrate.php?action=up  runs every db/NNN_*.sql that is not applied yet
 *
 * Localhost only, logged-in user only. Each file is run whole; the statements
 * are written to be repeatable (CREATE TABLE IF NOT EXISTS ...).
 * The results page also runs the same files on first use (lab_status_ensure),
 * so a centre that only pulls the files still gets the table.
 */
session_start();
if (!in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1', '::1'], true) || empty($_SESSION['valid_user'])) {
    http_response_code(403);
    echo 'Localhost, logged in only.';
    exit;
}
include __DIR__ . '/../../link.php';
require_once __DIR__ . '/../php/lab_status.php';

header('Content-Type: text/plain; charset=utf-8');
$action = (string) ($_GET['action'] ?? 'status');
foreach (lab_migrations() as $file) {
    $name = basename($file);
    $applied = lab_migration_applied($link, $file);
    if ($action === 'up' && !$applied) {
        $err = lab_migration_run($link, $file);
        echo $err === '' ? "APPLIED  $name\n" : "FAILED   $name: $err\n";
        if ($err !== '') break;
    } else {
        echo ($applied ? 'OK       ' : 'PENDING  ') . $name . "\n";
    }
}
echo "\nDone.";
