<?php

declare(strict_types=1);

class PaymentOrderSnapshotService
{
    public function __construct(private PDO $pdo)
    {
    }

    public function build(int $clientId, string $date): array
    {
        $parsed = DateTimeImmutable::createFromFormat('!Y-m-d', $date);

        if (
            $clientId <= 0 ||
            !$parsed ||
            $parsed->format('Y-m-d') !== $date
        ) {
            throw new InvalidArgumentException(
                'Invalid client ID or visit date.'
            );
        }

        $stmt = $this->pdo->prepare("
            SELECT
                o.order_id,
                o.item,
                o.quantity,
                o.unityp,
                o.insured,
                o.status,
                COALESCE(
                    CASE
                        WHEN o.type = 'med' THEN pr.description
                        WHEN o.type = 'consommable' THEN co.name_consommable
                        WHEN o.type IN (
                            'laboratoire', 'soins', 'consultation',
                            'ambulance', 'hospitalisation'
                        ) THEN a.act
                        ELSE NULL
                    END,
                    o.item
                ) AS display_name
            FROM orders o
            LEFT JOIN consommables co
                ON o.type = 'consommable' AND o.item = co.id
            LEFT JOIN products pr
                ON o.type = 'med' AND o.item = pr.prod_id
            LEFT JOIN acts a
                ON o.type IN (
                    'laboratoire', 'soins', 'consultation',
                    'ambulance', 'hospitalisation'
                ) AND o.item = a.act_id
            WHERE o.client_id = :client_id
              AND o.date = :visit_date
              AND o.deleted = 0
              AND o.status = 'finished'
            ORDER BY o.order_id
        ");

        $stmt->execute([
            ':client_id' => (string) $clientId,
            ':visit_date' => $date,
        ]);

        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        if (!$rows) {
            throw new RuntimeException(
                'No orders found for this visit.'
            );
        }

        $items = [];
        $rawTotal = 0.0;

        foreach ($rows as $row) {
            if ((string) $row['status'] !== 'finished') {
                throw new RuntimeException(
                    'Visit contains orders that are not unpaid.'
                );
            }

            $quantity = (float) $row['quantity'];
            $unitPrice = (float) $row['unityp'];

            if (
                !is_finite($quantity) ||
                !is_finite($unitPrice) ||
                $quantity <= 0 ||
                $unitPrice < 0
            ) {
                throw new RuntimeException(
                    'Invalid order quantity or price.'
                );
            }

            $lineTotal = round($quantity * $unitPrice, 2);

            $items[] = [
                'order_id' => (int) $row['order_id'],
                'item_name' => (string) $row['item'],
                'quantity' => number_format($quantity, 3, '.', ''),
                'unit_price' => number_format($unitPrice, 2, '.', ''),
                'line_total' => number_format($lineTotal, 2, '.', ''),
                'insured' => (int) $row['insured'],
            ];

            $rawTotal += $lineTotal;
        }

        $snapshot = [
            'client_id' => $clientId,
            'visit_date' => $date,
            'items' => $items,
        ];

        $encoded = json_encode(
            $snapshot,
            JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE
        );

        return [
            'client_id' => $clientId,
            'visit_date' => $date,
            'order_count' => count($items),
            'raw_order_total' => number_format($rawTotal, 2, '.', ''),
            'snapshot_hash' => hash('sha256', $encoded),
            'items' => array_map(
                static function (array $item) use ($rows): array {
                    foreach ($rows as $row) {
                        if ((int) $row['order_id'] === $item['order_id']) {
                            $item['display_name'] = (string) $row['display_name'];
                            break;
                        }
                    }
                    return $item;
                },
                $items
            ),
        ];
    }
}
