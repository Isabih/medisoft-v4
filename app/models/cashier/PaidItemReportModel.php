<?php
// app/models/cashier/PaidItemReportModel.php
declare(strict_types=1);

final class PaidItemReportModel
{
    public function __construct(private PDO $db) {}

    public function incomeDetails(string $from, string $to): array
    {
        $sql = "SELECT
            o.type,
            o.item,
            CAST(o.unityp AS DECIMAL(18,2)) AS unityp,
            COALESCE(SUM(o.quantity), 0) AS quantity,
            COALESCE(SUM(CAST(o.unityp AS DECIMAL(18,2)) * o.quantity), 0) AS total
        FROM orders o
        INNER JOIN receipts r ON o.order_id = r.order_id
        WHERE r.active = 1 AND o.unityp > 0 AND o.date BETWEEN :p1 AND :p2
        GROUP BY o.type, o.item, CAST(o.unityp AS DECIMAL(18,2))
        ORDER BY o.type ASC, o.item ASC, unityp ASC";
        $st = $this->db->prepare($sql);
        $st->execute([':p1' => $from, ':p2' => $to]);
        return $st->fetchAll(PDO::FETCH_ASSOC);
    }

    /** Grand total (TOTAL en Caisse) for same filter */
    public function totalEnCaisse(string $from, string $to): float
    {
        $sql = "SELECT COALESCE(SUM(CAST(o.unityp AS DECIMAL(18,2)) * o.quantity), 0) AS total
        FROM orders o
        INNER JOIN receipts r ON o.order_id = r.order_id
        WHERE r.active = 1
        AND o.date BETWEEN :p1 AND :p2";
        $st = $this->db->prepare($sql);
        $st->execute([':p1' => $from, ':p2' => $to]);
        return (float)($st->fetchColumn() ?? 0);
    }

    public function TotalDebt(string $from, string $to): float
    {
        $sql = "SELECT COALESCE(SUM(CAST(o.unityp AS DECIMAL(18,2)) * o.quantity), 0) AS total
        FROM orders o
        INNER JOIN receipts r ON o.order_id = r.order_id
        WHERE r.active = 1 AND r.paid = 0
        AND o.date BETWEEN :p1 AND :p2";
        $st = $this->db->prepare($sql);
        $st->execute([':p1' => $from, ':p2' => $to]);
        return (float)($st->fetchColumn() ?? 0);
    }
}
