<?php
/**
 * db/backup.php - dump the module's tables to a .sql file with PHP (XAMPP's bundled
 * mysqldump cannot talk to MySQL 8). READ-ONLY on the database.
 *
 *   db/backup.php                 every ncd_* table in the module database
 *   db/backup.php?schema=X        every table of schema X (e.g. hearts360_v2 before an import)
 *
 * Output: db/backups/<schema>_<timestamp>.sql (denied over HTTP by .htaccess).
 * Access: localhost, or a Medisoft session whose post is admin/titulaire.
 */
declare(strict_types=1);
ini_set('display_errors', '0'); set_time_limit(900); ini_set('memory_limit', '1024M');
if (session_status() === PHP_SESSION_NONE) { session_start(); }
$isLocal = in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1', '::1'], true);
$isAdmin = in_array(strtolower((string) ($_SESSION['post'] ?? '')), ['admin', 'titulaire'], true);
if (!$isLocal && !$isAdmin) { http_response_code(403); exit('backup: localhost or an admin session is required'); }
require_once __DIR__ . '/../includes/db_link.php';
header('Content-Type: application/json');
$pdo = ncd_pdo();
$schema = preg_replace('/[^A-Za-z0-9_]/', '', (string) ($_GET['schema'] ?? ''));
$all = $schema !== '';
if (!$all) { $schema = DB_NAME; }
$st = $pdo->prepare("SELECT table_name n, table_type t FROM information_schema.tables WHERE table_schema = ? " . ($all ? '' : "AND table_name LIKE 'ncd\\_%' ") . "ORDER BY table_type, table_name");
$st->execute([$schema]);
$objects = $st->fetchAll(PDO::FETCH_ASSOC);
if (!$objects) { exit(json_encode(['ok' => false, 'error' => "no tables found in $schema"])); }
$dir = __DIR__ . '/backups'; @mkdir($dir, 0777, true);
@file_put_contents($dir . '/.htaccess', "Require all denied\n");
$file = $dir . '/' . $schema . '_' . date('Ymd_His') . '.sql';
$fh = fopen($file, 'wb');
fwrite($fh, "-- HEARTS360 backup of `$schema` " . date('c') . "\nSET NAMES utf8mb4;\nSET FOREIGN_KEY_CHECKS=0;\n\n");
$rows = 0; $tables = 0;
foreach ($objects as $o) {
    $n = $o['n'];
    if ($o['t'] === 'VIEW') {
        $ddl = $pdo->query("SHOW CREATE VIEW `$schema`.`$n`")->fetch(PDO::FETCH_NUM)[1];
        fwrite($fh, "DROP VIEW IF EXISTS `$n`;\n" . preg_replace('/DEFINER=`[^`]*`@`[^`]*` /', '', $ddl) . ";\n\n");
        continue;
    }
    $ddl = $pdo->query("SHOW CREATE TABLE `$schema`.`$n`")->fetch(PDO::FETCH_NUM)[1];
    fwrite($fh, "DROP TABLE IF EXISTS `$n`;\n$ddl;\n");
    $tables++;
    $q = $pdo->query("SELECT * FROM `$schema`.`$n`");
    $batch = []; $cols = null;
    while ($r = $q->fetch(PDO::FETCH_ASSOC)) {
        if ($cols === null) { $cols = '(`' . implode('`,`', array_keys($r)) . '`)'; }
        $vals = [];
        foreach ($r as $v) { $vals[] = $v === null ? 'NULL' : $pdo->quote((string) $v); }
        $batch[] = '(' . implode(',', $vals) . ')'; $rows++;
        if (count($batch) >= 200) { fwrite($fh, "INSERT INTO `$n` $cols VALUES\n" . implode(",\n", $batch) . ";\n"); $batch = []; }
    }
    if ($batch) { fwrite($fh, "INSERT INTO `$n` $cols VALUES\n" . implode(",\n", $batch) . ";\n"); }
    fwrite($fh, "\n");
}
fwrite($fh, "SET FOREIGN_KEY_CHECKS=1;\n");
fclose($fh);
echo json_encode(['ok' => true, 'schema' => $schema, 'file' => basename($file), 'tables' => $tables, 'views' => count($objects) - $tables, 'rows' => $rows, 'bytes' => filesize($file)], JSON_PRETTY_PRINT);
