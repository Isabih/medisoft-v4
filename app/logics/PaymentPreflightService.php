<?php

declare(strict_types=1);

require_once __DIR__ . '/InvoiceCoverageValidator.php';
require_once __DIR__ . '/PaymentOrderSnapshotService.php';
require_once __DIR__ . '/SharedPatientPayableService.php';

class PaymentPreflightService
{
    public function __construct(private PDO $pdo)
    {
    }

    public function check(int $clientId, string $date): array
    {
        $coverage = (new InvoiceCoverageValidator($this->pdo))
            ->check($clientId, $date);

        if (!$coverage['safe_for_legacy_invoice']) {
            throw new RuntimeException(
                'Invoice coverage requires review: ' .
                implode('; ', $coverage['issues'])
            );
        }

        $snapshot = (new PaymentOrderSnapshotService($this->pdo))
            ->build($clientId, $date);

        if (
            $snapshot['order_count'] !==
            $coverage['unpaid_order_count']
        ) {
            throw new RuntimeException(
                'Invoice order count mismatch.'
            );
        }

        $invoice = (new SharedPatientPayableService($this->pdo))
            ->calculate($clientId, $date);

        if (
            !is_numeric($invoice['payable_amount']) ||
            (float) $invoice['payable_amount'] <= 0
        ) {
            throw new RuntimeException(
                'Patient payable amount requires review.'
            );
        }

        $fingerprint = hash('sha256', implode('|', [
            $snapshot['snapshot_hash'],
            $invoice['insurance'],
            (string) $invoice['percentage'],
            (string) $invoice['categorie'],
            $invoice['currency'],
            $invoice['payable_amount'],
        ]));

        return [
            'client_id' => $clientId,
            'visit_date' => $date,
            'insurance' => $invoice['insurance'],
            'payable_amount' => $invoice['payable_amount'],
            'currency' => $invoice['currency'],
            'order_count' => $snapshot['order_count'],
            'order_snapshot_hash' => $snapshot['snapshot_hash'],
            'payment_fingerprint' => $fingerprint,
            'coverage_passed' => true,
            'items' => $snapshot['items'],
        ];
    }
}
