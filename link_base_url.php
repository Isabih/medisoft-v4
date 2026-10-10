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



// Detect if running from CLI
if (php_sapi_name() === 'cli') {

    // CLI mode (batch scripts)
    define('BASE_URL', 'http://localhost/hie/medisoft/');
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