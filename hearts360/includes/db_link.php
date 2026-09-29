<?php
/**
 * Database binding for HEARTS360 - ONE database, Medisoft's.
 *
 * The module lives at <medisoft>/hearts360 and all of its tables live in the
 * facility's Medisoft database under the ncd_ prefix (2026-09-22). So the only
 * source of connection settings is Medisoft's own link.php, two levels up:
 * DB_HOST / DB_USER / DB_PASS / DB_NAME. Nothing in this module names a
 * database and nothing needs editing when the module is copied to a new centre.
 *
 * MEDISOFT_DB is kept as an alias of DB_NAME for the older queries that still
 * write MEDISOFT_DB . '.table' - it resolves to the same database, so those
 * statements keep working until they are tidied.
 *
 * Stand-alone fallback (module folder not inside a Medisoft install, e.g. a
 * demo copy or CI): DB_* may come from the environment / a local .env.
 */
declare(strict_types=1);

if (!defined('NCD_PREFIX')) { define('NCD_PREFIX', 'ncd_'); }

$__hostLink = __DIR__ . '/../../link.php';
$__override = __DIR__ . '/../db/local-override.php';   // optional, git-ignored: ['database' => 'zaza_445_copy']
if (is_file($__override) && !defined('DB_NAME')) {
    // A rehearsal copy: same server and credentials as Medisoft (read out of its
    // link.php without executing it), a different database. Never ship this file.
    $__o = (array) (include $__override);
    $__txt = is_file($__hostLink) ? (string) file_get_contents($__hostLink) : '';
    $__get = static function (string $k, string $default) use ($__txt): string {
        return preg_match('/define\s*\(\s*["\']' . $k . '["\']\s*,\s*["\']([^"\']*)["\']/', $__txt, $m) ? $m[1] : $default;
    };
    define('DB_HOST', (string) ($__o['host'] ?? $__get('DB_HOST', 'localhost')));
    define('DB_USER', (string) ($__o['username'] ?? $__get('DB_USER', 'root')));
    define('DB_PASS', (string) ($__o['password'] ?? $__get('DB_PASS', '')));
    define('DB_NAME', (string) ($__o['database'] ?? $__get('DB_NAME', '')));
    define('NCD_DB_OVERRIDDEN', true);
    unset($__o, $__txt, $__get);
} elseif (is_file($__hostLink)) {
    if (!defined('DB_NAME')) {
        // Medisoft's link.php also opens a mysqli handle ($link) and a PDO ($dbh);
        // it dies on a bad connection - which is the right behaviour here too.
        require_once $__hostLink;
    }
} else {
    if (!defined('DB_HOST')) { define('DB_HOST', getenv('DB_HOST') ?: 'localhost'); }
    if (!defined('DB_USER')) { define('DB_USER', getenv('DB_USER') ?: (getenv('DB_USERNAME') ?: 'root')); }
    if (!defined('DB_PASS')) { define('DB_PASS', getenv('DB_PASS') ?: (getenv('DB_PASSWORD') ?: '')); }
    if (!defined('DB_NAME')) { define('DB_NAME', getenv('DB_NAME') ?: (getenv('DB_DATABASE') ?: '')); }
    if (DB_NAME === '') {
        http_response_code(500);
        header('Content-Type: text/plain');
        exit('HEARTS360: no database binding. The module must live inside a Medisoft install (../../link.php) or DB_NAME must be set.');
    }
}
unset($__hostLink, $__override);
if (!defined('DB_PORT')) { define('DB_PORT', getenv('DB_PORT') ?: '3306'); }
if (!defined('MEDISOFT_DB')) { define('MEDISOFT_DB', DB_NAME); }
// Older endpoints open their own PDO to "the Medisoft database" with these; same server, same database now.
if (!defined('MEDISOFT_HOST')) { define('MEDISOFT_HOST', DB_HOST); }
if (!defined('MEDISOFT_PORT')) { define('MEDISOFT_PORT', DB_PORT); }
if (!defined('MEDISOFT_USER')) { define('MEDISOFT_USER', DB_USER); }
if (!defined('MEDISOFT_PASS')) { define('MEDISOFT_PASS', DB_PASS); }

/** The module's PDO handle (memoized). Real prepared statements, exceptions, assoc rows. */
function ncd_pdo(): PDO
{
    static $pdo = null;
    if ($pdo instanceof PDO) { return $pdo; }
    $dsn = sprintf('mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4', DB_HOST, DB_PORT, DB_NAME);
    $pdo = new PDO($dsn, DB_USER, DB_PASS, [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
        PDO::MYSQL_ATTR_INIT_COMMAND => 'SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci',
    ]);
    return $pdo;
}

/** Prefixed table name: t('patients') === 'ncd_patients'. Names already prefixed are returned as-is. */
function ncd_t(string $table): string
{
    return stripos($table, NCD_PREFIX) === 0 ? $table : NCD_PREFIX . $table;
}
