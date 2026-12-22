<?php
/* config/medisoft_db_bootstrap.php - the database settings, for code that runs before (or without) link.php / link2.php.
   The first source that names a database wins:
     1. /etc/medisoft/db.env   host secrets (facility servers)
     2. link2.php, read AS TEXT (never included: see config/ms_pdo.php) - the database the pages really use
     3. .env of the project
   link2.php comes before .env because the two can name different databases on one machine; the access checks must read
   the users and privileges of the database the pages work on. */
if (!function_exists('medisoft_load_db_credentials')) {
    function medisoft_read_db_env(string $file): array
    {
        $out = [];
        if (!@is_readable($file)) return $out;
        foreach (file($file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
            if (preg_match('/^\s*(DB_HOST|DB_USER|DB_PASS|DB_NAME)\s*=\s*(.*?)\s*$/', $line, $m)) {
                $out[$m[1]] = preg_replace('/^(["\'])(.*)\1$/', '$2', $m[2]);
            }
        }
        return $out;
    }

    function medisoft_read_db_link(string $file): array
    {
        $out = [];
        if (!is_readable($file)) return $out;
        $src = (string) file_get_contents($file);
        foreach (['DB_HOST', 'DB_USER', 'DB_PASS', 'DB_NAME'] as $k) {
            // start of line only: a commented-out define() is not a setting
            if (preg_match('/^\s*define\(\s*["\']' . $k . '["\']\s*,\s*(["\'])(.*?)\1\s*\)/m', $src, $m)) $out[$k] = $m[2];
        }
        return $out;
    }

    /**
     * Options: 'define_constants' => also define DB_HOST... when not defined yet (default false);
     *          'require' => throw when no database is configured (default false).
     * Returns DB_HOST, DB_USER, DB_PASS, DB_NAME (DB_NAME is '' when nothing is configured).
     */
    function medisoft_load_db_credentials(array $options = []): array
    {
        $root = dirname(__DIR__);
        $c = [];
        $envOverride = getenv('MEDISOFT_DB_ENV');
        if (is_string($envOverride) && $envOverride !== '') {
            $c = medisoft_read_db_env($envOverride);
        }
        if (($c['DB_NAME'] ?? '') === '') {
            $c = medisoft_read_db_env('/etc/medisoft/db.env');
        }
        if (($c['DB_NAME'] ?? '') === '') {
            $c = medisoft_read_db_env($root . '/config/private/db.env');
        }
        if (($c['DB_NAME'] ?? '') !== '') {
            foreach ($c as $k => $v) { putenv("$k=$v"); $_ENV[$k] = $v; }   // config/db.php reads them with getenv()
        } else {
            $c = medisoft_read_db_link($root . '/link2.php');
            if (($c['DB_NAME'] ?? '') === '') $c = medisoft_read_db_env($root . '/.env');
        }
        $c += ['DB_HOST' => 'localhost', 'DB_USER' => '', 'DB_PASS' => '', 'DB_NAME' => ''];

        if (!empty($options['require']) && $c['DB_NAME'] === '') {
            throw new RuntimeException('Medisoft: no database settings found (/etc/medisoft/db.env, link2.php or .env).');
        }
        if (!empty($options['define_constants'])) {
            foreach ($c as $k => $v) if (!defined($k)) define($k, $v);
        }
        return $c;
    }
}
