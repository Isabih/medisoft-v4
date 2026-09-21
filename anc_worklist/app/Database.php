<?php

declare(strict_types=1);

namespace ANC;

use PDO;
use PDOException;
use RuntimeException;

/**
 * Single shared PDO connection.
 *
 * Configured to fail loudly (exceptions), return associative arrays and use
 * real prepared statements, so integer columns come back as PHP integers
 * rather than strings.
 */
final class Database
{
    private static ?PDO $pdo = null;

    public static function pdo(): PDO
    {
        if (self::$pdo instanceof PDO) {
            return self::$pdo;
        }

        $cfg    = Config::get('db', []);
        $socket = $cfg['socket'] ?? null;

        $dsn = $socket
            ? sprintf('mysql:unix_socket=%s;dbname=%s;charset=%s', $socket, $cfg['name'], $cfg['charset'])
            : sprintf(
                'mysql:host=%s;port=%d;dbname=%s;charset=%s',
                $cfg['host'],
                $cfg['port'],
                $cfg['name'],
                $cfg['charset']
            );

        try {
            self::$pdo = new PDO($dsn, (string) $cfg['user'], (string) $cfg['pass'], [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
                PDO::ATTR_STRINGIFY_FETCHES  => false,
            ]);
        } catch (PDOException $e) {
            throw new RuntimeException(
                'Cannot connect to the database "' . $cfg['name'] . '". '
                . 'Check that MySQL is running in XAMPP and that config/config.php is correct. '
                . '(' . $e->getMessage() . ')',
                0,
                $e
            );
        }

        return self::$pdo;
    }

    /**
     * Connect to the server without selecting a database — used by the
     * installer to run CREATE DATABASE.
     */
    public static function serverPdo(): PDO
    {
        $cfg    = Config::get('db', []);
        $socket = $cfg['socket'] ?? null;

        $dsn = $socket
            ? sprintf('mysql:unix_socket=%s;charset=%s', $socket, $cfg['charset'])
            : sprintf('mysql:host=%s;port=%d;charset=%s', $cfg['host'], $cfg['port'], $cfg['charset']);

        return new PDO($dsn, (string) $cfg['user'], (string) $cfg['pass'], [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]);
    }

    /** @param array<string,mixed> $params @return array<int,array<string,mixed>> */
    public static function all(string $sql, array $params = []): array
    {
        $stmt = self::pdo()->prepare($sql);
        $stmt->execute($params);

        return $stmt->fetchAll();
    }

    /** @param array<string,mixed> $params @return array<string,mixed>|null */
    public static function one(string $sql, array $params = []): ?array
    {
        $stmt = self::pdo()->prepare($sql);
        $stmt->execute($params);
        $row = $stmt->fetch();

        return $row === false ? null : $row;
    }

    /** @param array<string,mixed> $params */
    public static function run(string $sql, array $params = []): int
    {
        $stmt = self::pdo()->prepare($sql);
        $stmt->execute($params);

        return $stmt->rowCount();
    }

    /** @param array<string,mixed> $params Insert and return the new id. */
    public static function insert(string $sql, array $params = []): int
    {
        self::run($sql, $params);

        return (int) self::pdo()->lastInsertId();
    }

    /** Run a callable inside a transaction, rolling back on any exception. */
    public static function transaction(callable $fn): mixed
    {
        $pdo = self::pdo();
        $pdo->beginTransaction();
        try {
            $result = $fn($pdo);
            $pdo->commit();

            return $result;
        } catch (\Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }

    /** Test hook. */
    public static function reset(): void
    {
        self::$pdo = null;
    }
}
