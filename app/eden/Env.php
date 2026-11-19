<?php
declare(strict_types=1);

final class Env
{
    private static bool $loaded = false;

    public static function load(): void
    {
        if (self::$loaded) {
            return;
        }
        self::$loaded = true;

        $file = dirname(__DIR__, 2) . '/.env';
        $lines = is_readable($file)
            ? file($file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES)
            : false;
        if ($lines === false) {
            return;
        }

        foreach ($lines as $line) {
            $line = trim($line);
            if ($line === '' || $line[0] === '#' || !str_contains($line, '=')) {
                continue;
            }
            [$k, $v] = array_map('trim', explode('=', $line, 2));
            if ($k === '' || getenv($k) !== false) {
                continue;
            }
            if (strlen($v) >= 2 && ($v[0] === '"' || $v[0] === "'") && $v[-1] === $v[0]) {
                $v = substr($v, 1, -1);
            }
            putenv("$k=$v");
        }
    }

    public static function get(string $key, string $default = ''): string
    {
        self::load();
        $v = getenv($key);
        return ($v === false || trim($v) === '') ? $default : trim($v);
    }

    public static function required(string $key): string
    {
        $v = self::get($key);
        if ($v === '') {
            throw new RuntimeException("Missing required configuration: $key");
        }
        return $v;
    }
}
