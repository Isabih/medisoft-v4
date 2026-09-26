<?php
    /**
     * cashier/config/db.php
     *
     * DATABASE: shared with the main Medisoft application via
     * config/database_config.php — the exact same file link.php reads for
     * the main app's own connection, and the same file config/save_database.php
     * rewrites when an admin repoints this installation to a different
     * facility database (config/database_selector.php). Cashier reads that
     * file directly instead of keeping its own copy of DB_HOST/DB_NAME/
     * DB_USER/DB_PASS, so there is only one place that ever needs to change
     * when this installation is repointed to another facility.
     *
     * BASE_URL: still cashier-specific (the module's own URL root), so that
     * still comes from cashier/.env.
     *
     * @package MedisoftV2
     */

    /**
     * Load a .env file into getenv() and $_ENV
     */
    function loadDotEnv(string $filepath): void
    {
        if (! file_exists($filepath)) {
            return;
        }

        $lines = file($filepath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        foreach ($lines as $line) {
            $line = trim($line);
            // skip comments and blank lines
            if ($line === '' || $line[0] === '#') {
                continue;
            }
            // split on the first “=”
            list($key, $value) = array_map('trim', explode('=', $line, 2));
            // remove surrounding quotes if present
            if (preg_match('/^"(.*)"$/', $value, $m) || preg_match("/^'(.*)'$/", $value, $m)) {
                $value = $m[1];
            }
            putenv("$key=$value");
            $_ENV[$key] = $value;
        }
    }

    // 1) Load the MAIN app's authoritative, per-installation DB config —
    // the same file link.php uses (and config/save_database.php rewrites).
    $mainDbConfigFile = __DIR__ . '/../../config/database_config.php';

    if (! file_exists($mainDbConfigFile)) {
        die("Main database config file not found: {$mainDbConfigFile}");
    }

    $mainDbConfig = include $mainDbConfigFile;

    $dbhost = $mainDbConfig['host'] ?? '';
    $dbname = $mainDbConfig['current_database'] ?? '';
    $dbuser = $mainDbConfig['username'] ?? '';
    $dbpass = $mainDbConfig['password'] ?? '';

    if (empty($dbname)) {
        die("Current database is empty.");
    }

    // 2) Load cashier's own .env — module-specific config only (BASE_URL).
    loadDotEnv(__DIR__ . '/../.env');
    $baseUrl = getenv('BASE_URL');

    // 3) Validate BASE_URL
    define('BASE_URL', $baseUrl);
    function validateBaseUrl(string $url): void
    {
        if (empty($url) || $url[0] !== '/') {
            throw new Exception("BASE_URL must start with a slash. Provided: {$url}");
        }
        $fullPath = $_SERVER['DOCUMENT_ROOT'] . $url;
        if (! is_dir($fullPath)) {
            throw new Exception("BASE_URL directory not found: {$fullPath}");
        }
    }
    validateBaseUrl(BASE_URL);

    // 4) Create PDO — using the main app's DB config, so cashier always
    // follows whichever database the rest of the app is currently pointed at.
    $dsn = "mysql:host={$dbhost};dbname={$dbname};charset=utf8";
    $options = [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ];

    $pdo = new PDO($dsn, $dbuser, $dbpass, $options);
