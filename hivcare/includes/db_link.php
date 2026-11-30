<?php
/**
 * Database binding for HIVCARE - ONE database, Medisoft's.
 *
 * The module lives at <medisoft>/hivcare and all of its tables live in the
 * facility's Medisoft database under the hiv_ prefix (2026-09-29). So the only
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

if (!defined('HIV_PREFIX')) { define('HIV_PREFIX', 'hiv_'); }

$__hostLink = __DIR__ . '/../../link.php';
$__override = __DIR__ . '/../db/local-override.php';   // optional, git-ignored: ['database' => 'zaza_445_copy']
if (is_file($__override) && !defined('DB_NAME')) {
    // A rehearsal copy: same server and credentials as Medisoft (read out of its
    // link.php without executing it), a different database. Never ship this file.
    $__o = (array) (include $__override);
    $__txt = is_file($__hostLink) ? (string) file_get_contents($__hostLink) : '';
    $__get = static function (string $k, string $default) use ($__txt): string {
        // line-initial define only - skips commented-out "// define(...)" lines
        return preg_match('/^[ \t]*define\s*\(\s*["\']' . $k . '["\']\s*,\s*["\']([^"\']*)["\']/m', $__txt, $m) ? $m[1] : $default;
    };
    define('DB_HOST', (string) ($__o['host'] ?? $__get('DB_HOST', 'localhost')));
    define('DB_USER', (string) ($__o['username'] ?? $__get('DB_USER', 'root')));
    define('DB_PASS', (string) ($__o['password'] ?? $__get('DB_PASS', '')));
    define('DB_NAME', (string) ($__o['database'] ?? $__get('DB_NAME', '')));
    define('HIV_DB_OVERRIDDEN', true);
    unset($__o, $__txt, $__get);
} elseif (is_file($__hostLink)) {
    if (!defined('DB_NAME')) {
        // link.php only needed for its DB_* constants - read them without executing
        // it, so the API does not pay for its eager mysqli + PDO handshakes on every
        // request (remote host: ~0.3s). The module connects itself via hiv_pdo().
        $__txt = (string) file_get_contents($__hostLink);
        $__get = static function (string $k) use ($__txt): ?string {
            // line-initial define only - skips commented-out "// define(...)" lines
            return preg_match('/^[ \t]*define\s*\(\s*["\']' . $k . '["\']\s*,\s*["\']([^"\']*)["\']/m', $__txt, $m) ? $m[1] : null;
        };
        if (!defined('DB_HOST')) { define('DB_HOST', (string) $__get('DB_HOST')); }
        if (!defined('DB_USER')) { define('DB_USER', (string) $__get('DB_USER')); }
        if (!defined('DB_PASS')) { define('DB_PASS', (string) $__get('DB_PASS')); }
        if (!defined('DB_NAME')) { define('DB_NAME', (string) $__get('DB_NAME')); }
        if (DB_NAME === '') {
            // Unusual link.php layout - fall back to executing it as before.
            require_once $__hostLink;
        }
        unset($__txt, $__get);
    }
} else {
    if (!defined('DB_HOST')) { define('DB_HOST', getenv('DB_HOST') ?: 'localhost'); }
    if (!defined('DB_USER')) { define('DB_USER', getenv('DB_USER') ?: (getenv('DB_USERNAME') ?: 'root')); }
    if (!defined('DB_PASS')) { define('DB_PASS', getenv('DB_PASS') ?: (getenv('DB_PASSWORD') ?: '')); }
    if (!defined('DB_NAME')) { define('DB_NAME', getenv('DB_NAME') ?: (getenv('DB_DATABASE') ?: '')); }
    if (DB_NAME === '') {
        http_response_code(500);
        header('Content-Type: text/plain');
        exit('HIVCARE: no database binding. The module must live inside a Medisoft install (../../link.php) or DB_NAME must be set.');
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
function hiv_pdo(): PDO
{
    static $pdo = null;
    if ($pdo instanceof PDO) { return $pdo; }
    
    if (!defined('DB_HOST') || !defined('DB_USER') || !defined('DB_NAME')) {
        throw new RuntimeException('Database constants not defined. DB_HOST=' . (defined('DB_HOST') ? DB_HOST : 'undefined') . ', DB_NAME=' . (defined('DB_NAME') ? DB_NAME : 'undefined'));
    }
    
    $dsn = sprintf('mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4', DB_HOST, DB_PORT, DB_NAME);
    try {
        $pdo = new PDO($dsn, DB_USER, DB_PASS, [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
            PDO::MYSQL_ATTR_INIT_COMMAND => 'SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci',
        ]);
    } catch (PDOException $e) {
        error_log('HIVCARE PDO connection error: ' . $e->getMessage());
        throw new RuntimeException('Cannot connect to database: ' . $e->getMessage());
    }
    return $pdo;
}

/** Prefixed table name: t('patients') === 'hiv_patients'. Names already prefixed are returned as-is. */
function hiv_t(string $table): string
{
    return stripos($table, HIV_PREFIX) === 0 ? $table : HIV_PREFIX . $table;
}
