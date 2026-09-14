<?php
/**
 * ANC — configuration template.
 *
 * Copy this file to config/config.php and edit the values.
 * config/config.php is the only file that should differ between machines.
 *
 * Every value can also be supplied through an environment variable, which is
 * what deployment scripts and the automated tests use.
 */

declare(strict_types=1);

return [
    'db' => [
        // XAMPP's default MySQL/MariaDB: root with an empty password.
        'host'    => getenv('ANC_DB_HOST') ?: '127.0.0.1',
        'port'    => (int) (getenv('ANC_DB_PORT') ?: 3306),
        'name'    => getenv('ANC_DB_NAME') ?: 'kinyinya',
        'user'    => getenv('ANC_DB_USER') ?: 'root',
        'pass'    => getenv('ANC_DB_PASS') !== false ? (string) getenv('ANC_DB_PASS') : '',
        'charset' => 'utf8mb4',
        // Set to a unix socket path to bypass TCP (leave null on Windows).
        'socket'  => getenv('ANC_DB_SOCKET') ?: null,
    ],

    // Which health centre this installation serves. Must match a row in
    // `facilities`.`code`. Single-facility deployment by design.
    'facility_code' => getenv('ANC_FACILITY') ?: 'KINYINYA',

    // Until a login exists, every write is attributed to this user id
    // (see `users`). Replace with the session user when auth is added.
    'current_user_id' => 1,

    // true  -> API errors include the exception message and file/line.
    // false -> API errors return a generic message; details go to the PHP log.
    'debug' => (getenv('ANC_DEBUG') ?: '1') === '1',
];
