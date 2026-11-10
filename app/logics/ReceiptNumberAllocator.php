<?php

declare(strict_types=1);

class ReceiptNumberAllocator
{
    private const LOCK_NAME = 'medisoft_receipt_sequence';

    public function run(PDO $pdo, callable $operation)
    {
        if ($pdo->inTransaction()) {
            throw new RuntimeException(
                'Receipt allocation requires no active transaction.'
            );
        }

        $lockStmt = $pdo->prepare('SELECT GET_LOCK(?, 10)');
        $lockStmt->execute([self::LOCK_NAME]);

        if ((int) $lockStmt->fetchColumn() !== 1) {
            throw new RuntimeException(
                'Could not acquire the receipt allocation lock.'
            );
        }

        try {
            $pdo->beginTransaction();

            $nextReceiptId = (int) $pdo
                ->query('SELECT COALESCE(MAX(receipt_id), 0) + 1 FROM receipts')
                ->fetchColumn();

            if ($nextReceiptId <= 0) {
                throw new RuntimeException('Invalid receipt number.');
            }

            // The operation must insert the receipt rows and settle
            // the corresponding orders using this same transaction.
            $result = $operation($pdo, $nextReceiptId);

            $pdo->commit();

            return $result;
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            throw $e;
        } finally {
            $releaseStmt = $pdo->prepare('SELECT RELEASE_LOCK(?)');
            $releaseStmt->execute([self::LOCK_NAME]);
            $releaseStmt->fetchColumn();
        }
    }
}
