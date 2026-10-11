<?php
/* =============================================================================
   link.php - the one database connection the whole of Medisoft uses.
   -----------------------------------------------------------------------------
   Portable version, 2026-09-13. Same four constants, same $dbh / $link / $db /
   timezone as before - nothing that includes this file needs to change.

   WHAT CHANGED AND WHY
   The old line connected straight to DB_HOST over TCP:

       $dbh = new PDO("mysql:host=" . DB_HOST . ";dbname=" . DB_NAME, ...);

   On Windows that is right. On the Ubuntu machine it produced

       SQLSTATE[HY000] [2002] Connection refused    link.php:7

   because "127.0.0.1" FORCES a TCP connection, and XAMPP for Linux normally
   runs MySQL on a Unix socket with networking switched off. Nothing was wrong
   with MySQL; PHP was knocking on a door that is not there.

   So the connection now tries TCP first and falls back to the Unix socket if
   it finds one. Windows is unaffected: it has no socket, the TCP attempt is
   the one that succeeds, and the fallback never runs.

   The second change is that a failure no longer dies with an uncaught
   exception. The old behaviour printed a PHP stack trace to the browser -
   which included the database USERNAME and the full server paths - on any page
   that could not connect. Now it prints one plain sentence and logs the detail.

   If you want to pin it, DB_HOST still wins: set it to "localhost" to use the
   socket on Linux, or to an IP for a remote server.

   >> BEFORE INSTALLING: copy the four define() lines from the link.php already
   >> on that machine, so DB_USER / DB_PASS / DB_NAME stay exactly as they are.
   >> The values below are placeholders and will not connect.
   ============================================================================= */

define("DB_HOST", "127.0.0.1"); // set database host
// define("DB_HOST", "100.92.188.32"); // set database host
define("DB_USER", "root"); // set database user
define("DB_PASS", "PUT-YOUR-EXISTING-PASSWORD-HERE"); // set database password
define("DB_NAME", "zaza_445"); // set database name

/* Where MySQL's socket lives, if this machine has one. First match wins.
   Windows has none, so this stays null there and only TCP is used. */
$MEDISOFT_SOCKET = null;
foreach ([ini_get('pdo_mysql.default_socket'),
          '/opt/lampp/var/mysql/mysql.sock',
          '/var/run/mysqld/mysqld.sock',
          '/var/lib/mysql/mysql.sock',
          '/tmp/mysql.sock'] as $MEDISOFT_S) {
    if ($MEDISOFT_S && @file_exists($MEDISOFT_S)) { $MEDISOFT_SOCKET = $MEDISOFT_S; break; }
}
unset($MEDISOFT_S);

/** One sentence to the browser, the detail to the PHP error log. */
function medisoft_db_down(string $why): void {
    error_log('Medisoft: database connection failed - ' . $why);
    if (!headers_sent()) { http_response_code(503); }
    exit('<h3 style="font:16px system-ui;color:#b00">The database is not reachable.</h3>'
       . '<p style="font:14px system-ui">Medisoft cannot open a connection to MySQL. '
       . 'Ask whoever runs this server to check that MySQL is started. '
       . 'On Linux/XAMPP: <code>sudo /opt/lampp/lampp status</code>. '
       . 'The diagnosis page is <code>fp/db/connection-check.php</code>.</p>');
}

/* ---- PDO ---------------------------------------------------------------- */
$MEDISOFT_OPT = array(PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES 'utf8'");
$dbh = null;
$MEDISOFT_ERR = '';
try {
    $dbh = new PDO("mysql:host=" . DB_HOST . ";dbname=" . DB_NAME, DB_USER, DB_PASS, $MEDISOFT_OPT);
    /* Which route worked. Anything that needs a SECOND connection - the
       streaming reader in fp/db/backup.php, for one - must follow this rather
       than rebuild "host=127.0.0.1", which fails on a socket-only machine. */
    define('MEDISOFT_DSN_BASE', 'mysql:host=' . DB_HOST);
} catch (PDOException $e) {
    $MEDISOFT_ERR = 'TCP ' . DB_HOST . ': ' . $e->getMessage();
    if ($MEDISOFT_SOCKET) {
        try {
            $dbh = new PDO("mysql:unix_socket=" . $MEDISOFT_SOCKET . ";dbname=" . DB_NAME, DB_USER, DB_PASS, $MEDISOFT_OPT);
            define('MEDISOFT_DSN_BASE', 'mysql:unix_socket=' . $MEDISOFT_SOCKET);
            $MEDISOFT_ERR = '';
        } catch (PDOException $e2) {
            $MEDISOFT_ERR .= ' | socket ' . $MEDISOFT_SOCKET . ': ' . $e2->getMessage();
        }
    }
}
if (!$dbh) medisoft_db_down($MEDISOFT_ERR);
// $dbh->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

/* ---- mysqli (the older half of the codebase still uses this) ------------- */
$link = @mysqli_connect(DB_HOST, DB_USER, DB_PASS);
if (!$link && $MEDISOFT_SOCKET) {
    /* with a socket, mysqli wants the host to be 'localhost' */
    $link = @mysqli_connect('localhost', DB_USER, DB_PASS, '', 0, $MEDISOFT_SOCKET);
}
if (!$link) medisoft_db_down('mysqli: ' . mysqli_connect_error());
$db = mysqli_select_db($link, DB_NAME) or medisoft_db_down('select db: ' . mysqli_error($link));

date_default_timezone_set('Africa/Kigali');
