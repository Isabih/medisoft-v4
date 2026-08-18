<?php
/**
 * ANC — local configuration.
 *
 * This is the only file that differs between machines. Keep it out of version
 * control; config.example.php is the template to copy.
 */

declare(strict_types=1);

return [
    'db' => [
        // This machine's MySQL account. Keep this file out of version control —
        // config/.htaccess already blocks it from being served over HTTP.
        'host'    => getenv('ANC_DB_HOST') ?: '127.0.0.1',
        'port'    => (int) (getenv('ANC_DB_PORT') ?: 3306),
        'name'    => getenv('ANC_DB_NAME') ?: 'zaza_445',
        'user'    => getenv('ANC_DB_USER') ?: 'root',
        'pass'    => getenv('ANC_DB_PASS') !== false ? (string) getenv('ANC_DB_PASS') : 'raymond1',
        'charset' => 'utf8mb4',
        'socket'  => getenv('ANC_DB_SOCKET') ?: null,
    ],

    // Must match a row in `facilities`.`code`.
    'facility_code' => getenv('ANC_FACILITY') ?: 'zaza_445',

    // Until a login exists, every write is attributed to this user (see `users`).
    'current_user_id' => 1,

    // Set to false once the module is in real use, so API errors stop leaking
    // file paths to the browser; details still go to the PHP error log.
    'debug' => (getenv('ANC_DEBUG') ?: '1') === '1',
];
