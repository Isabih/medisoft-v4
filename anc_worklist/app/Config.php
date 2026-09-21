<?php

declare(strict_types=1);

namespace ANC;

use RuntimeException;

/**
 * Read-only access to config/config.php, loaded once per request.
 *
 * Keys use dot notation: Config::get('db.host').
 */
final class Config
{
    /** @var array<string,mixed>|null */
    private static ?array $values = null;

    /** @return array<string,mixed> */
    public static function all(): array
    {
        if (self::$values === null) {
            $file = ANC_ROOT . '/config/config.php';
            if (!is_file($file)) {
                throw new RuntimeException(
                    'config/config.php is missing. Copy config/config.example.php to '
                    . 'config/config.php and set your database credentials.'
                );
            }
            $loaded = require $file;
            if (!is_array($loaded)) {
                throw new RuntimeException('config/config.php must return an array.');
            }
            self::$values = $loaded;
        }

        return self::$values;
    }

    public static function get(string $key, mixed $default = null): mixed
    {
        $value = self::all();
        foreach (explode('.', $key) as $segment) {
            if (!is_array($value) || !array_key_exists($segment, $value)) {
                return $default;
            }
            $value = $value[$segment];
        }

        return $value;
    }

    /** Test hook: inject configuration without touching the filesystem. */
    public static function set(array $values): void
    {
        self::$values = $values;
    }
}
