<?php
// app/models/cashier/CashierReportModel.php    
declare(strict_types=1);

final class CashierReportModel
{
    public function __construct(private PDO $db) {}

    // 1) Cards
    public function totalCaisse(string $from, string $to): float
    {
        $sql = "SELECT COALESCE(SUM(o.unityp * o.quantity), 0) AS total
            FROM orders o
            INNER JOIN receipts r ON o.order_id = r.order_id
            WHERE o.date BETWEEN :p1 AND :p2
              AND r.active NOT IN (0,2)
        ";
        $st = $this->db->prepare($sql);
        $st->execute([':p1' => $from, ':p2' => $to]);
        return (float)$st->fetchColumn();
    }

    public function totalDebts(string $from, string $to): float
    {
        $sql = "SELECT COALESCE(SUM(reste), 0) FROM dettes2 WHERE date BETWEEN :p1 AND :p2";
        $st = $this->db->prepare($sql);
        $st->execute([':p1' => $from, ':p2' => $to]);
        return (float)$st->fetchColumn();
    }

    // 2) Charts
    public function weeklyIncomeCurrentWeek(): array
    {
        // Returns array indexed 1..7 (Sunday..Saturday), fill missing with 0
        $sql = "SELECT DAYOFWEEK(date) AS dow, COALESCE(SUM(unityp * quantity), 0) AS total
            FROM orders o
            INNER JOIN receipts r ON o.order_id = r.order_id
            WHERE r.active = 1
              AND YEARWEEK(date, 1) = YEARWEEK(CURDATE(), 1)
            GROUP BY DAYOFWEEK(date)
        ";
        $rows = $this->db->query($sql)->fetchAll(PDO::FETCH_ASSOC);

        $data = array_fill(1, 7, 0.0);
        foreach ($rows as $r) {
            $data[(int)$r['dow']] = (float)$r['total'];
        }
        return $data;
    }

    public function monthlyIncomeCurrentYear(): array
    {
        // Returns array indexed 1..12, fill missing with 0
        $sql = "SELECT MONTH(date) AS m, COALESCE(SUM(unityp * quantity), 0) AS total
            FROM orders o
            INNER JOIN receipts r ON o.order_id = r.order_id
            WHERE r.active = 1
              AND YEAR(date) = YEAR(CURDATE())
            GROUP BY MONTH(date)
        ";
        $rows = $this->db->query($sql)->fetchAll(PDO::FETCH_ASSOC);

        $data = array_fill(1, 12, 0.0);
        foreach ($rows as $r) {
            $data[(int)$r['m']] = (float)$r['total'];
        }
        return $data;
    }

    // 3) Details of all income (items list)
    public function listReceiptItems(): array
    {
        $sql = "SELECT DISTINCT item FROM orders ORDER BY item ASC";
        return $this->db->query($sql)->fetchAll(PDO::FETCH_COLUMN);
    }

    // 4) Data collection tools (periods list)
    public function listOrderPeriods(): array
    {
        $sql = "SELECT DISTINCT period FROM orders ORDER BY period DESC";
        return $this->db->query($sql)->fetchAll(PDO::FETCH_COLUMN);
    }
}
