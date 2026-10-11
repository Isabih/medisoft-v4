<?php
// app/models/cashier/SoucheFactureModel.php
declare(strict_types=1);

final class SoucheFactureModel
{
    public function __construct(private PDO $pdo) {}

    public function fetchAddress(): array
    {
        $stmt = $this->pdo->query("SELECT district, hc FROM address LIMIT 1");
        return $stmt->fetch(PDO::FETCH_ASSOC) ?: ['district' => null, 'hc' => null];
    }

    // 1) Get all receipt headers by selected date
    //    receipts holds one row per order line, so headers are grouped per receipt
    //    (2026-09-26: without this each receipt was returned once per line — duplicate copies).
    public function fetchReceiptsByDate(string $date): array
    {
        $sql = "
            SELECT receipt_id, client_id, receipt_date
            FROM receipts
            WHERE receipt_date = :d
              AND active NOT IN (0,2)
              AND deleted = 0
            GROUP BY receipt_id, client_id, receipt_date
            ORDER BY receipt_id ASC
        ";
        $st = $this->pdo->prepare($sql);
        $st->execute([':d' => $date]);
        return $st->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }

    // 2) Fetch receipt lines (orders via receipts.order_id)
    public function fetchReceiptOrders(int $receiptId): array
    {
        $sql = "
            SELECT
                r.order_id,
                o.item,
                o.type,
                o.quantity,
                o.unityp,
                (COALESCE(o.quantity,0) * COALESCE(o.unityp,0)) AS line_total,
                u.fullname
            FROM receipts r
            INNER JOIN orders o ON o.order_id = r.order_id
            LEFT JOIN users u ON o.user = u.id
            WHERE r.receipt_id = :rid
              AND r.active = 1
              AND o.item IS NOT NULL
        ";
        $st = $this->pdo->prepare($sql);
        $st->execute([':rid' => $receiptId]);
        return $st->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }

    // 3) Resolve consommable name from orders.item
    public function resolveConsommableName(string|int $itemId): ?string
    {
        $sql = "SELECT name_consommable FROM consommables WHERE id = :id LIMIT 1";
        $st = $this->pdo->prepare($sql);
        $st->execute([':id' => (string)$itemId]);
        $row = $st->fetch(PDO::FETCH_ASSOC);
        return $row['name_consommable'] ?? null;
    }
    public function resolveProductName(string|int $id): ?string
    {
        $sql = "SELECT description FROM products WHERE prod_id = :id LIMIT 1";
        $st = $this->pdo->prepare($sql);
        $st->execute([':id' => $id]);
        $row = $st->fetch(PDO::FETCH_ASSOC);

        return $row['description'] ?? null;
    }

    public function resolveActName(string|int $id): ?string
    {
        $sql = "SELECT act FROM acts WHERE act_id = :id LIMIT 1";
        $st = $this->pdo->prepare($sql);
        $st->execute([':id' => $id]);
        $row = $st->fetch(PDO::FETCH_ASSOC);

        return $row['act'] ?? null;
    }
}