<?php

declare(strict_types=1);

class InvoiceCoverageValidator
{
    public function __construct(private PDO $pdo)
    {
    }

    public function check(int $clientId, string $date): array
    {
        if (
            $clientId <= 0 ||
            !DateTimeImmutable::createFromFormat('!Y-m-d', $date) ||
            DateTimeImmutable::createFromFormat('!Y-m-d', $date)
                ->format('Y-m-d') !== $date
        ) {
            throw new InvalidArgumentException('Invalid patient or date.');
        }

        $stmt = $this->pdo->prepare("
            SELECT
                order_id,
                type,
                item,
                insured,
                status
            FROM orders
            WHERE client_id = ?
              AND date = ?
              AND deleted = 0
            ORDER BY order_id
        ");

        $stmt->execute([(string) $clientId, $date]);

        $orders = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $allowedTypes = [
            'TM',
            'ambulance',
            'consultation',
            'consommable',
            'med',
            'laboratoire',
            'soins',
            'hospitalisation',
        ];

        $insured = 0;
        $uninsured = 0;
        $insuredAmbulances = 0;
        $unsupported = [];
        $processed = [];
        $unpaidCount = 0;

        foreach ($orders as $order) {
            $type = (string) $order['type'];
            $status = (string) $order['status'];
            $coverage = (string) $order['insured'];

            if ($status !== 'finished') {
                $processed[] = (int) $order['order_id'];
                continue;
            }

            $unpaidCount++;

            if (!in_array($type, $allowedTypes, true) ||
                !in_array($coverage, ['0', '1'], true)) {
                $unsupported[] = [
                    'order_id' => (int) $order['order_id'],
                    'type' => $type,
                    'insured' => $coverage,
                ];
                continue;
            }

            if ($coverage === '1') {
                $insured++;
            } else {
                $uninsured++;
            }

            if ($type === 'ambulance' && $coverage === '1') {
                $insuredAmbulances++;
            }
        }

        $issues = [];

        if (!$orders) {
            $issues[] = 'No active orders found.';
        }

        if ($unpaidCount === 0) {
            $issues[] = 'No unpaid orders found.';
        }

        // Legacy fetchOrders uses LIMIT 50 for each coverage group.
        // Exactly 50 is treated conservatively as a boundary case.
        if ($insured >= 50 || $uninsured >= 50) {
            $issues[] = 'Legacy invoice query limit reached.';
        }

        if ($insuredAmbulances > 1) {
            $issues[] = 'Multiple insured ambulance orders require review.';
        }

        if ($unsupported) {
            $issues[] = 'Some unpaid order types are outside the invoice calculation.';
        }

        return [
            'client_id' => $clientId,
            'visit_date' => $date,
            'safe_for_legacy_invoice' => empty($issues),
            'active_order_count' => count($orders),
            'unpaid_order_count' => $unpaidCount,
            'insured_order_count' => $insured,
            'uninsured_order_count' => $uninsured,
            'unsupported_orders' => $unsupported,
            'processed_order_ids' => $processed,
            'issues' => $issues,
        ];
    }
}
