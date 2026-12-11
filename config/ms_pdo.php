<?php
/* config/ms_pdo.php - one PDO connection for the access checks (config/user_privileges.php, config/user_module_access.php),
   10 Dec 2026. They run inside every kind of Medisoft page, and those pages connect in different ways:
     link.php  -> $dbh (PDO) and the DB_* constants
     link2.php -> class Database (and also class DBController, the DB_* constants, a mysqli $link)
     link1.php / others -> their own class DBController
   Including link2.php on a page that already declared DBController is a fatal error ("Cannot declare class
   DBController") - the blank Laboratory page of 10 Dec 2026. So: reuse what the page has, connect from the DB_*
   constants when they exist, otherwise read link2.php's settings as text: link2.php itself is never included here. */
if (!function_exists('ms_shared_pdo')) {
    function ms_shared_pdo(): ?PDO
    {
        static $pdo = false;
        if ($pdo !== false) return $pdo;
        $pdo = null;
        try {
            foreach (['dbh', 'pdo', 'conn', 'db'] as $g) {
                if (isset($GLOBALS[$g]) && $GLOBALS[$g] instanceof PDO) { $pdo = $GLOBALS[$g]; break; }
            }
            if (!$pdo && class_exists('Database', false)) {
                $pdo = (new Database())->connect();
            }
            if (!$pdo && defined('DB_HOST') && defined('DB_NAME') && defined('DB_USER')) {
                $pdo = new PDO('mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4', DB_USER, defined('DB_PASS') ? DB_PASS : '',
                               [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);   // our own connection; a borrowed one is left as the page set it
            }
            if (!$pdo) {
                /* Nothing on the page yet (the access check runs on a page's first line, before its own includes): read the
                   connection settings from link2.php AS TEXT and connect. Including it would declare DBController / Database /
                   the DB_* constants, and the page's own includes right after would then fail on them. */
                $src = (string) @file_get_contents(__DIR__ . '/../link2.php');
                $c = [];
                foreach (['DB_HOST', 'DB_USER', 'DB_PASS', 'DB_NAME'] as $k) {
                    if (preg_match('/define\(\s*["\']' . $k . '["\']\s*,\s*["\']([^"\']*)["\']\s*\)/', $src, $m)) $c[$k] = $m[1];
                }
                if (isset($c['DB_HOST'], $c['DB_USER'], $c['DB_NAME'])) {
                    $pdo = new PDO('mysql:host=' . $c['DB_HOST'] . ';dbname=' . $c['DB_NAME'] . ';charset=utf8mb4', $c['DB_USER'], $c['DB_PASS'] ?? '',
                                   [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
                }
            }
        } catch (Throwable $e) {
            error_log('[access checks] no database connection: ' . $e->getMessage());
            $pdo = null;
        }
        return $pdo;
    }
}
