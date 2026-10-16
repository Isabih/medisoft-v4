<?php

declare(strict_types=1);

class ReceiptSequenceLock
{
    private const NAME = 'medisoft_receipt_sequence';

    public static function acquire(PDO $pdo): void
    {
        $stmt = $pdo->prepare('SELECT GET_LOCK(?, 10)');
        $stmt->execute([self::NAME]);

        if ((int) $stmt->fetchColumn() !== 1) {
            throw new RuntimeException(
                'Could not lock receipt numbering. Please retry.'
            );
        }
    }

    public static function release(PDO $pdo): void
    {
        $stmt = $pdo->prepare('SELECT RELEASE_LOCK(?)');
        $stmt->execute([self::NAME]);

        if ((int) $stmt->fetchColumn() !== 1) {
            throw new RuntimeException(
                'Receipt numbering lock was not released correctly.'
            );
        }
    }

    public static function nextId(PDO $pdo): int
    {
        $next = (int) $pdo->query(
            'SELECT COALESCE(MAX(receipt_id), 0) + 1 FROM receipts'
        )->fetchColumn();

        if ($next < 1) {
            throw new RuntimeException('Invalid receipt number.');
        }

        return $next;
    }
}
