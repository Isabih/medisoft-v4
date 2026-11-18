<?php
/**
 * config/app_paths.php
 *
 * Location-independent application root, for the filesystem and for URLs.
 * Nothing in here knows where Medisoft is installed: the project can live in any
 * folder, under any docroot, Apache Alias or vhost, and everything is detected at runtime.
 *
 *   APP_ROOT       filesystem root of the project, no trailing slash
 *   APP_BASE_PATH  URL path of the project root, leading + trailing slash ("/hie/medisoft/", or "/")
 *   APP_URL        absolute URL of the project root as the client sees it (scheme://host/base/)
 *   APP_LOCAL_URL  loopback URL of the project root, for PHP calling its own APIs over HTTP
 *
 *   app_path('app/api/x.php')       -> APP_ROOT . '/app/api/x.php'          (filesystem)
 *   app_href('app/api/x.php')       -> '/hie/medisoft/app/api/x.php'          (links, fetch, redirects)
 *   app_url('app/api/x.php')        -> 'http://host/hie/medisoft/app/api/x.php'
 *   app_local_url('app/api/x.php')  -> 'http://localhost/hie/medisoft/app/api/x.php'
 *
 * Optional overrides (environment, or the project .env), only needed in special setups:
 *   APP_BASE_PATH  a reverse proxy publishes the app under a different path than Apache sees
 *   APP_URL        CLI scripts (cron, batches): the public URL of the app (web requests detect it)
 *   APP_LOCAL_URL  server-to-self calls must not go to http://localhost (other port, other vhost...)
 *
 * Note: BASE_URL from link_base_url.php is a different thing (the directory of the executing
 * script) and is kept as it is, because many callers build "BASE_URL . '../app/...'" on it.
 */

if (defined('APP_PATHS_LOADED')) {
    return;
}
define('APP_PATHS_LOADED', true);

if (!function_exists('app_paths_env')) {

    /** Read a setting from the environment, falling back to the project .env file. */
    function app_paths_env(string $key): ?string
    {
        $value = getenv($key);
        if ($value !== false && $value !== '') {
            return $value;
        }
        if (isset($_ENV[$key]) && $_ENV[$key] !== '') {
            return (string) $_ENV[$key];
        }

        static $dotenv = null;
        if ($dotenv === null) {
            $dotenv = [];
            $file = dirname(__DIR__) . '/.env';
            if (is_readable($file)) {
                foreach (file($file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
                    $line = trim($line);
                    if ($line === '' || $line[0] === '#' || strpos($line, '=') === false) {
                        continue;
                    }
                    list($k, $v) = array_map('trim', explode('=', $line, 2));
                    $dotenv[$k] = trim($v, "\"'");
                }
            }
        }
        return (isset($dotenv[$key]) && $dotenv[$key] !== '') ? $dotenv[$key] : null;
    }

    /** "/a/b", "a/b/", "" -> "/a/b/" or "/" */
    function app_paths_normalize_base(string $path): string
    {
        $path = trim(str_replace('\\', '/', $path), '/');
        return $path === '' ? '/' : '/' . $path . '/';
    }

    /**
     * URL path of the project root for a web request: the executing script's path relative to the
     * project root is stripped off the end of SCRIPT_NAME. Works for any docroot, sub-folder,
     * Alias, vhost or symlinked install, because it never compares against a fixed folder.
     */
    function app_paths_detect_web_base(string $root): string
    {
        $windows = DIRECTORY_SEPARATOR === '\\';
        $scriptFile = $_SERVER['SCRIPT_FILENAME'] ?? '';
        $scriptName = $_SERVER['SCRIPT_NAME'] ?? '';
        $real = $scriptFile !== '' ? realpath($scriptFile) : false;

        if ($real !== false && $scriptName !== '') {
            $real = str_replace('\\', '/', $real);
            $inRoot = $windows ? stripos($real, $root . '/') === 0 : strpos($real, $root . '/') === 0;
            if ($inRoot) {
                $rel = substr($real, strlen($root));              // e.g. "/cpn/cpn.php"
                $tail = substr($scriptName, -strlen($rel));
                if ($tail !== false && ($windows ? strcasecmp($tail, $rel) === 0 : $tail === $rel)) {
                    return app_paths_normalize_base(substr($scriptName, 0, -strlen($rel)));
                }
            }
        }

        // The executing script is outside the project: fall back to the document root.
        $doc = realpath($_SERVER['DOCUMENT_ROOT'] ?? '');
        if ($doc !== false && $doc !== '') {
            $doc = rtrim(str_replace('\\', '/', $doc), '/');
            if (strpos($root . '/', $doc . '/') === 0) {
                return app_paths_normalize_base(substr($root, strlen($doc)));
            }
        }
        return '/';
    }

    /**
     * CLI has no request to look at. Without APP_URL/APP_BASE_PATH, take the path below the nearest
     * web-root-looking ancestor (htdocs, www, html, public_html, wwwroot) as a best guess.
     */
    function app_paths_guess_cli_base(string $root): string
    {
        $parts = explode('/', trim($root, '/'));
        for ($i = count($parts) - 1; $i >= 0; $i--) {
            if (in_array(strtolower($parts[$i]), ['htdocs', 'www', 'html', 'public_html', 'wwwroot'], true)) {
                return app_paths_normalize_base(implode('/', array_slice($parts, $i + 1)));
            }
        }
        return '/';
    }

    function app_path(string $relative = ''): string
    {
        $relative = ltrim($relative, '/\\');
        return $relative === '' ? APP_ROOT : APP_ROOT . DIRECTORY_SEPARATOR . $relative;
    }

    function app_href(string $relative = ''): string
    {
        return APP_BASE_PATH . ltrim($relative, '/');
    }

    function app_url(string $relative = ''): string
    {
        return APP_URL . ltrim($relative, '/');
    }

    function app_local_url(string $relative = ''): string
    {
        return APP_LOCAL_URL . ltrim($relative, '/');
    }

    /** URL path ("/.../cashier/") of a directory inside the project. */
    function app_dir_href(string $directory): string
    {
        $root = str_replace('\\', '/', APP_ROOT);
        $dir = realpath($directory);
        $dir = $dir === false ? '' : str_replace('\\', '/', $dir);
        $rel = (strpos($dir . '/', $root . '/') === 0) ? substr($dir, strlen($root)) : '';
        return app_paths_normalize_base(APP_BASE_PATH . ltrim($rel, '/'));
    }
}

(function () {
    $root = rtrim(str_replace('\\', '/', (string) realpath(__DIR__ . '/..')), '/');

    if (!defined('APP_ROOT')) {
        define('APP_ROOT', $root);
    }

    $cli = PHP_SAPI === 'cli';
    $cliUrl = $cli ? app_paths_env('APP_URL') : null;

    $basePath = app_paths_env('APP_BASE_PATH');
    if ($basePath !== null) {
        $basePath = app_paths_normalize_base($basePath);
    } elseif ($cliUrl !== null) {
        $basePath = app_paths_normalize_base((string) parse_url($cliUrl, PHP_URL_PATH));
    } elseif ($cli) {
        $basePath = app_paths_guess_cli_base($root);
    } else {
        $basePath = app_paths_detect_web_base($root);
    }
    define('APP_BASE_PATH', $basePath);

    if ($cli) {
        if ($cliUrl !== null) {
            $parts = parse_url($cliUrl);
            $origin = ($parts['scheme'] ?? 'http') . '://' . ($parts['host'] ?? 'localhost')
                . (isset($parts['port']) ? ':' . $parts['port'] : '');
        } else {
            $origin = 'http://localhost';
        }
        $localOrigin = $origin;
    } else {
        $https = (!empty($_SERVER['HTTPS']) && strtolower((string) $_SERVER['HTTPS']) !== 'off')
            || strtolower((string) ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '')) === 'https'
            || (string) ($_SERVER['SERVER_PORT'] ?? '') === '443';
        $origin = ($https ? 'https' : 'http') . '://' . ($_SERVER['HTTP_HOST'] ?? $_SERVER['SERVER_NAME'] ?? 'localhost');

        $port = (string) ($_SERVER['SERVER_PORT'] ?? '80');
        $localOrigin = 'http://localhost' . (in_array($port, ['80', '443', ''], true) ? '' : ':' . $port);
    }
    define('APP_URL', $origin . APP_BASE_PATH);

    $localUrl = app_paths_env('APP_LOCAL_URL');
    define('APP_LOCAL_URL', $localUrl !== null ? rtrim($localUrl, '/') . '/' : $localOrigin . APP_BASE_PATH);
})();
