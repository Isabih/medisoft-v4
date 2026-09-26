<?php
// link_base_url.php — defines BASE_URL without assuming this app lives at
// any particular filesystem or URL path.
//
// Web requests: BASE_URL is derived from the current request (host + the
// directory the running script sits in), so moving the app to a new vhost
// or directory needs no code change here.
//
// CLI (cron/systemd batches have no request to derive a host/path from):
// falls back to .env's BASE_URL (the install's URL path, e.g. "/hie/medisoft/")
// combined with CLI_BASE_HOST (defaults to "localhost", matching the previous
// hardcoded behaviour). Set CLI_BASE_HOST in .env if a batch box must reach
// the app on a different host/port than localhost.

if (!function_exists('_medisoft_load_dotenv_if_needed')) {
    function _medisoft_load_dotenv_if_needed(string $filepath): void
    {
        if (getenv('BASE_URL') !== false || !file_exists($filepath)) {
            return;
        }
        $lines = file($filepath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        foreach ($lines as $line) {
            $line = trim($line);
            if ($line === '' || $line[0] === '#') {
                continue;
            }
            $parts = explode('=', $line, 2);
            if (count($parts) !== 2) {
                continue;
            }
            [$key, $value] = array_map('trim', $parts);
            if (preg_match('/^"(.*)"$/', $value, $m) || preg_match("/^'(.*)'$/", $value, $m)) {
                $value = $m[1];
            }
            if (getenv($key) === false) {
                putenv("$key=$value");
            }
        }
    }
}

// Detect if running from CLI
if (php_sapi_name() === 'cli') {

    // CLI mode (batch scripts): no HTTP host/path to derive from, so read
    // the install's URL path from .env instead of hardcoding it here.
    _medisoft_load_dotenv_if_needed(__DIR__ . '/.env');

    $cliHost = getenv('CLI_BASE_HOST') ?: 'localhost';
    $basePath = trim(getenv('BASE_URL') ?: '/hie/medisoft/', '/');

    define('BASE_URL', 'http://' . $cliHost . '/' . $basePath . '/');
    define('BASE_URL_ONLINE', getenv('BASE_URL_ONLINE') ?: 'https://medisoft.rw/');

} else {

    // Web server mode
    $isHttps =
        (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (!empty($_SERVER['HTTP_X_FORWARDED_PROTO']) && $_SERVER['HTTP_X_FORWARDED_PROTO'] === 'https')
        || (!empty($_SERVER['SERVER_PORT']) && $_SERVER['SERVER_PORT'] == 443);

    $protocol = $isHttps ? 'https' : 'http';

    $host = $_SERVER['HTTP_HOST'];

    // Detect project root dynamically
    $scriptDir = dirname($_SERVER['SCRIPT_NAME']);
    $base_path = rtrim($scriptDir, '/') . '/';

    define('BASE_URL', $protocol . '://' . $host . $base_path);
    define('BASE_URL_ONLINE', getenv('BASE_URL_ONLINE') ?: 'https://medisoft.rw/');
}