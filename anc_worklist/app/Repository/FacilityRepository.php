<?php

declare(strict_types=1);

namespace ANC\Repository;

use ANC\Config;
use ANC\Database;
use RuntimeException;

/**
 * The single health centre this installation serves, resolved from
 * config('facility_code').
 */
final class FacilityRepository
{
    /** @var array<string,mixed>|null */
    private static ?array $current = null;

    /** @return array<string,mixed> */
    public static function current(): array
    {
        if (self::$current === null) {
            $code = (string) Config::get('facility_code', 'KINYINYA');
            $row  = Database::one('SELECT * FROM anc_facilities WHERE code = :code', ['code' => $code]);
            if ($row === null) {
                throw new RuntimeException(
                    'No facility with code "' . $code . '" exists. Run db/install.php, or fix '
                    . '"facility_code" in config/config.php.'
                );
            }
            self::$current = $row;
        }

        return self::$current;
    }

    public static function currentId(): int
    {
        return (int) self::current()['id'];
    }

    public static function currentName(): string
    {
        return (string) self::current()['name'];
    }

    /** @return array<int,string> Names of every active facility (one, by design). */
    public static function activeNames(): array
    {
        $rows = Database::all('SELECT name FROM anc_facilities WHERE is_active = 1 ORDER BY name');

        return array_map(static fn (array $r): string => (string) $r['name'], $rows);
    }
}
