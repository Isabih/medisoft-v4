<?php

declare(strict_types=1);

namespace ANC\Repository;

use ANC\Config;
use ANC\Database;

/**
 * The acting user. There is no login yet, so this resolves to the single
 * configured account; swap the body of current() for the session user when
 * authentication is added and every write is attributed correctly.
 */
final class UserRepository
{
    /** @var array<string,mixed>|null|false */
    private static array|null|false $current = false;

    /** @return array<string,mixed>|null */
    public static function current(): ?array
    {
        if (self::$current === false) {
            $id = (int) Config::get('current_user_id', 1);
            self::$current = Database::one(
                'SELECT * FROM anc_users WHERE id = :id AND is_active = 1',
                ['id' => $id]
            );

            // Configured id missing (fresh database, edited config): fall back
            // to the first active account rather than losing attribution.
            self::$current ??= Database::one(
                'SELECT * FROM anc_users WHERE is_active = 1 ORDER BY id LIMIT 1'
            );
        }

        return self::$current;
    }

    public static function currentId(): ?int
    {
        $user = self::current();

        return $user === null ? null : (int) $user['id'];
    }

    public static function currentName(): string
    {
        $user = self::current();

        return $user === null ? 'System' : (string) $user['full_name'];
    }

    public static function currentRole(): string
    {
        $user = self::current();

        return $user === null ? '' : (string) $user['role'];
    }
}
