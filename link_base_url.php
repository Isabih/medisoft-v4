<?php
// $isHttps =
//     (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
//     || (!empty($_SERVER['HTTP_X_FORWARDED_PROTO']) && $_SERVER['HTTP_X_FORWARDED_PROTO'] === 'https')
//     || (!empty($_SERVER['SERVER_PORT']) && $_SERVER['SERVER_PORT'] == 443);

// $protocol = $isHttps ? 'https' : 'http';
// $host = $_SERVER['HTTP_HOST'];

// // Detect project root dynamically
// $scriptDir = dirname($_SERVER['SCRIPT_NAME']);
// $base_path = rtrim($scriptDir, '/') . '/';

// define('BASE_URL', $protocol . '://' . $host . $base_path);



// Location-independent project root (APP_ROOT, APP_BASE_PATH, APP_URL, APP_LOCAL_URL)
require_once __DIR__ . '/config/app_paths.php';

// Detect if running from CLI
if (php_sapi_name() === 'cli') {

    // CLI mode (batch scripts): no request to look at, so use the detected project root URL
    define('BASE_URL', APP_LOCAL_URL);
    define('BASE_URL_ONLINE', 'https://medisoft.rw/');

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
    define('BASE_URL_ONLINE', 'https://medisoft.rw/');
}