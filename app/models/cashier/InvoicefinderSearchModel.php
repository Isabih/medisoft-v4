<?php
// app/models/cashier/InvoicefinderSearchModel.php

declare(strict_types=1);

final class InvoicefinderSearchModel
{
    public function __construct(private PDO $pdo) {}

    /**
     * Get receipt header info + patient info
     */
    public function findReceiptHeader(int $receiptId): ?array
    {
        $sql = "
            SELECT 
                r.receipt_id AS receipt,
                r.client_id AS client,
                r.receipt_date AS date,
                p.beneficiary AS names
            FROM receipts r
            LEFT JOIN patients p ON p.patient_id = r.client_id
            WHERE r.receipt_id = :receipt_id
            LIMIT 1
        ";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([
            ':receipt_id' => $receiptId
        ]);

        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    /**
     * Get all items under the given receipt
     */
    public function findReceiptItems(int $receiptId): array
    {
        $sql = "
                    SELECT
                o.order_id,
                o.item,
                o.type,
                o.quantity,
                o.unityp,
                CASE
                    WHEN o.type IN ('soins', 'consultation', 'laboratoire', 'hospitalisation', 'ambulance') THEN a.rhic
                    WHEN o.type = 'med' THEN pr.description
                    WHEN o.type IN ('consommable', 'consommables') THEN co.name_consommable
                    ELSE CAST(o.item AS CHAR)
                END AS item_name
            FROM receipts r
            INNER JOIN orders o ON o.order_id = r.order_id
            LEFT JOIN acts a
                ON a.act_id = o.item
            AND o.type IN ('soins', 'consultation', 'laboratoire', 'hospitalisation', 'ambulance')
            LEFT JOIN products pr
                ON pr.prod_id = o.item
            AND o.type = 'med'
            LEFT JOIN consommables co
                ON co.id = o.item
            AND o.type IN ('consommable', 'consommables')
            WHERE r.receipt_id = :receipt_id
            ORDER BY r.receipt_id ASC
                    
        ";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([
            ':receipt_id' => $receiptId
        ]);

        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

        $items = [];
        $grandTotal = 0.0;
        $no = 1;

        foreach ($rows as $row) {
            $quantity = (float)($row['quantity'] ?? 0);
            $unitPrice = (float)($row['unityp'] ?? 0);
            $lineTotal = $quantity * $unitPrice;

            $items[] = [
                'no' => $no++,
                'order_id' => (int)($row['order_id'] ?? 0),
                'item_description' => $this->resolveItemDescription(
                    $row['item_name'] ?? null,
                    (string)($row['item'] ?? ''),
                    (string)($row['type'] ?? '')
                ),
                'quantity' => $quantity,
                'unit_price' => $unitPrice,
                'total' => $lineTotal,
                'type' => (string)($row['type'] ?? ''),
                'item' => $row['item'] ?? '',
            ];

            $grandTotal += $lineTotal;
        }

        return [
            'items' => $items,
            'grand_total' => $grandTotal
        ];
    }

    /**
     * Resolve readable item description
     */
    private function resolveItemDescription(?string $itemName, string $item, string $type): string
    {
        $type = strtolower(trim($type));
        $item = trim($item);
        $itemName = trim((string)$itemName);

        if ($type === 'tm') {
            return strtoupper($item) === 'MUSA-TM' ? 'MUSA-TM' : 'TM';
        }

        if ($itemName !== '') {
            return $itemName;
        }

        if ($item !== '') {
            return strtoupper($item);
        }

        return strtoupper($type);
    }

    /**
     * Full receipt lookup
     */
    public function findReceiptDetails(int $receiptId): ?array
    {
        $header = $this->findReceiptHeader($receiptId);
        if (!$header) {
            return null;
        }

        $itemsData = $this->findReceiptItems($receiptId);

        return [
            'receipt' => [
                'names' => (string)($header['names'] ?? ''),
                'date' => $header['date'] ?? null,
                'client' => (int)($header['client'] ?? 0),
                'receipt' => (int)($header['receipt'] ?? 0),
            ],
            'items' => $itemsData['items'],
            'summary' => [
                'grand_total' => $itemsData['grand_total'],
                'total' => $itemsData['grand_total']
            ]
        ];
    }
}
