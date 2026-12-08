<?php
// app/models/cashier/InvoicefinderReceiptModel.php

final class InvoicefinderReceiptModel
{
    public function __construct(private PDO $pdo) {}

    private function fetchOne(string $sql, array $params = []): ?array
    {
        $st = $this->pdo->prepare($sql);
        $st->execute($params);
        $row = $st->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    private function fetchAll(string $sql, array $params = []): array
    {
        $st = $this->pdo->prepare($sql);
        $st->execute($params);
        return $st->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }

    public function countDistinctReceiptsByDate(string $date): int
    {
        $row = $this->fetchOne(
            "SELECT COUNT(DISTINCT r.receipt_id) AS total
             FROM receipts r
             WHERE r.receipt_date = :d AND r.active > 0",
            [':d' => $date]
        );

        return (int)($row['total'] ?? 0);
    }
// This method fetches receipt IDs for a given date with pagination
    public function fetchReceiptIdsByDate(string $date, int $limit, int $offset): array
    {
        $sql = "
            SELECT DISTINCT r.receipt_id
            FROM receipts r
            WHERE r.receipt_date = :d AND r.active > 0
            ORDER BY r.receipt_id DESC
            LIMIT :lim OFFSET :off
        ";

        $st = $this->pdo->prepare($sql);
        $st->bindValue(':d', $date);
        $st->bindValue(':lim', $limit, PDO::PARAM_INT);
        $st->bindValue(':off', $offset, PDO::PARAM_INT);
        $st->execute();

        $rows = $st->fetchAll(PDO::FETCH_ASSOC) ?: [];
        return array_map(fn($r) => (int)$r['receipt_id'], $rows);
    }

   // This method fetches all necessary data for a list of receipt IDs and groups them by receipt_id
public function fetchRowsForReceiptIds(array $receiptIds): array
{
    if (empty($receiptIds)) return [];

    $in = implode(',', array_fill(0, count($receiptIds), '?'));

    /**
     * We aggregate users per receipt_id using GROUP_CONCAT(DISTINCT u.fullname).
     * We still output each order line (for ITEMS lines) and attach the aggregated user list.
     */
    $sql = "
        SELECT
            r.receipt_id,
            r.client_id,
            r.receipt_date,
            pt.irembo_invoice AS irembo_invoice,
            pt.payer_phone_source AS payer_phone_source,
            CASE
                WHEN pt.payer_phone_source = 'webhook_customer_phone'
                     AND pt.payer_phone IS NOT NULL
                THEN CONCAT(
                    LEFT(pt.payer_phone, 3),
                    '****',
                    RIGHT(pt.payer_phone, 2)
                )
                ELSE NULL
            END AS payer_phone_masked,

            p.beneficiary AS names,
            ins.insurance AS insurance,

            -- aggregate all users involved on this receipt
            ru.users_fullnames,

            o.order_id,
            o.item,
            o.type,
            o.quantity,
            o.unityp,

            CASE
                WHEN o.type IN ('soins','consultation','laboratoire','hospitalisation','ambulance') THEN a.rhic
                WHEN o.type = 'med' THEN pr.description
                WHEN o.type IN ('consommable','consommables') THEN co.name_consommable
                ELSE CAST(o.item AS CHAR)
            END AS item_name

        FROM receipts r
        INNER JOIN orders o ON o.order_id = r.order_id

        LEFT JOIN payment_transactions pt
            ON pt.receipt_id = r.receipt_id
           AND pt.client_id = r.client_id
           AND pt.irembo_invoice = r.irembo_invoice
           AND pt.payment_method = 'IREMBO'
           AND pt.status = 'PAID'

        LEFT JOIN patients p ON p.patient_id = r.client_id
        LEFT JOIN insurance_patients ip ON ip.id = p.insurance_id
        LEFT JOIN insurances ins ON ins.id = ip.insu_id

        -- conditional joins for item display name
        LEFT JOIN acts a
            ON a.act_id = o.item
           AND o.type IN ('soins','consultation','laboratoire','hospitalisation','ambulance')

        LEFT JOIN products pr
            ON pr.prod_id = o.item
           AND o.type = 'med'

        LEFT JOIN consommables co
            ON co.id = o.item
           AND o.type IN ('consommable','consommables')

        -- subquery to aggregate all users per receipt_id (distinct)
        LEFT JOIN (
            SELECT
                r2.receipt_id,
                GROUP_CONCAT(DISTINCT u2.fullname ORDER BY u2.fullname SEPARATOR ', ') AS users_fullnames
            FROM receipts r2
            INNER JOIN orders o2 ON o2.order_id = r2.order_id
            LEFT JOIN users u2 ON u2.id = o2.user
            WHERE r2.receipt_id IN ($in)
              AND r2.active > 0
              AND o2.insured = 0
            GROUP BY r2.receipt_id
        ) ru ON ru.receipt_id = r.receipt_id

        WHERE r.receipt_id IN ($in)
          AND r.active > 0
          AND o.insured = 0
        ORDER BY r.receipt_id DESC, o.order_id ASC
    ";

    // IMPORTANT: because we used ($in) twice, we must bind receipt IDs twice
    $st = $this->pdo->prepare($sql);

    $bindIndex = 1;
    foreach (array_values($receiptIds) as $rid) {
        $st->bindValue($bindIndex++, (int)$rid, PDO::PARAM_INT);
    }
    foreach (array_values($receiptIds) as $rid) {
        $st->bindValue($bindIndex++, (int)$rid, PDO::PARAM_INT);
    }

    $st->execute();
    $raw = $st->fetchAll(PDO::FETCH_ASSOC) ?: [];

    // group per receipt
    $grouped = [];
    foreach ($raw as $r) {
        $rid = (int)$r['receipt_id'];

        if (!isset($grouped[$rid])) {
            $grouped[$rid] = [
                'receipt_id' => $rid,
                'client_id' => (int)$r['client_id'],
                'date' => (string)$r['receipt_date'],
                'names' => (string)($r['names'] ?? ''),
                'insurance' => (string)($r['insurance'] ?? ''),
                'user' => (string)($r['users_fullnames'] ?? ''), // "User1, User19"
                'irembo_invoice' => $r['irembo_invoice'] ?? null,
                'payer_phone_masked' => $r['payer_phone_masked'] ?? null,
                'payer_phone_source' => $r['payer_phone_source'] ?? null,
                'items_lines' => [],
                'tot' => 0.0,
            ];
        }

        $qty = (float)$r['quantity'];
        $unit = (float)$r['unityp'];
        $total = $qty * $unit;

        $itemName = trim((string)($r['item_name'] ?? ''));
        if ($itemName === '') $itemName = (string)$r['item'];

        $line = "{$itemName} ({$qty}*{$unit}) = {$total}";
        $grouped[$rid]['items_lines'][] = $line;
        $grouped[$rid]['tot'] += $total;
    }

    // keep receiptIds order
    $out = [];
    foreach ($receiptIds as $rid) {
        if (isset($grouped[$rid])) $out[] = $grouped[$rid];
    }
    return $out;
}
    public function listByDate(string $date, int $page, int $limit): array
    {
        $page = max(1, $page);
        $limit = max(1, min(500, $limit));
        $offset = ($page - 1) * $limit;

        $total = $this->countDistinctReceiptsByDate($date);
        $totalPages = (int)ceil($total / $limit);

        $receiptIds = $this->fetchReceiptIdsByDate($date, $limit, $offset);
        $rows = $this->fetchRowsForReceiptIds($receiptIds);

        return [
            'date' => $date,
            'page' => $page,
            'limit' => $limit,
            'total_records' => $total,
            'total_pages' => $totalPages,
            'rows' => $rows,
        ];
    }
}