<?php
/**
 * care/api/nutrition/migrate.php — the nutrition schema runner (15 Oct 2026).
 *   GET   the state of every migration in care/db/nutrition/ (read only)
 *   POST  apply the pending ones, recorded in nut_schema_migrations
 * From the command line:  php care/api/nutrition/migrate.php --apply   (per centre, once)
 * The endpoints also apply pending migrations on first use, so this is for checking and for deploy scripts.
 */
if (PHP_SAPI === 'cli') {
    require_once __DIR__ . '/../../../link.php';
    require_once __DIR__ . '/../hz_clinical.php';
    require_once __DIR__ . '/../lib/nut.php';
    $dbh->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    foreach (nut_migrate($dbh, in_array('--apply', $argv, true)) as $m) echo str_pad($m['id'], 40), $m['status'], ' ', $m['message'], "\n";
    exit;
}
require_once __DIR__ . '/_init.php';
hz_ok(['migrations' => nut_migrate($dbh, $_SERVER['REQUEST_METHOD'] === 'POST')]);
