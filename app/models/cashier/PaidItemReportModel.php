<?php
// app/models/cashier/PaidItemReportModel.php
declare(strict_types=1);

final class PaidItemReportModel
{
    public function __construct(private PDO $db) {}

    public function incomeDetails(string $from, string $to): array
    {
        /* ==========================
       1️⃣ GET DEBT CLIENTS
    ========================== */

        $sqlDebt = "
        SELECT client_id, SUM(paid) AS paid_total
        FROM dettes2
        WHERE date BETWEEN :p1 AND :p2
        GROUP BY client_id
    ";

        $stDebt = $this->db->prepare($sqlDebt);
        $stDebt->execute([':p1' => $from, ':p2' => $to]);

        $debtClients = [];
        while ($row = $stDebt->fetch(PDO::FETCH_ASSOC)) {
            $debtClients[(int)$row['client_id']] = (float)$row['paid_total'];
        }

        $debtIds = array_keys($debtClients);

        /* ==========================
       2️⃣ ORDERS QUERY
    ========================== */

        $sql = "
    SELECT 
        o.item,
        o.type,
        SUM(o.quantity) AS quantity,
        SUM(
            CASE 
            WHEN i.insurance = 'MUSA' AND o.type='ambulance'
            THEN (o.quantity * o.unityp)/10
            ELSE (o.quantity * o.unityp)
            END
        ) AS total
    FROM orders o
    JOIN receipts r ON o.order_id = r.order_id
    JOIN patients p ON o.client_id = p.patient_id
    LEFT JOIN insurance_patients ip ON p.insurance_id = ip.id
    LEFT JOIN insurances i ON ip.insu_id = i.id
    WHERE o.date BETWEEN :p1 AND :p2
    AND r.active NOT IN (0,2)
    AND o.deleted = 0
    AND r.deleted = 0
    AND ((p.insurance_id = 62 AND o.insured = 1 OR o.insured = 0)
         OR (p.insurance_id != 62 AND o.insured = 0))
    AND o.type NOT IN ('debts')
    ";

        $params = [':p1' => $from, ':p2' => $to];

        if (!empty($debtIds)) {
            $placeholders = [];
            foreach ($debtIds as $k => $id) {
                $ph = ":c$k";
                $placeholders[] = $ph;
                $params[$ph] = $id;
            }

            $sql .= " AND o.client_id NOT IN(" . implode(',', $placeholders) . ")";
        }

        $sql .= " GROUP BY o.item,o.type ORDER BY o.type,o.item";

        $st = $this->db->prepare($sql);
        $st->execute($params);

        $rows = $st->fetchAll(PDO::FETCH_ASSOC);

        /* ==========================
       3️⃣ RESOLVE ITEM NAMES
    ========================== */

        foreach ($rows as &$row) {
            $row['item_name'] = $this->resolveItemName(
                (string)$row['item'],
                (string)$row['type']
            );
        }

        /* ==========================
       4️⃣ MERGE RESULTS
    ========================== */

        $final = [];

        foreach ($debtClients as $paid) {
            $final[] = [
                'item' => null,
                'item_name' => 'Remboursement - Dette',
                'quantity' => 1,
                'total' => $paid
            ];
        }

        foreach ($rows as $r) {
            $final[] = [
                'item' => (int)$r['item'],
                'item_name' => $r['item_name'],
                'quantity' => (float)$r['quantity'],
                'total' => (float)$r['total']
            ];
        }

        return $final;
    }
    private function resolveItemName(string $item, string $type): string
    {
        switch ($type) {

            case 'consommable':
                $sql = "SELECT name_consommable 
                    FROM consommables 
                    WHERE id = :id LIMIT 1";
                break;

            case 'med':
                $sql = "SELECT description 
                    FROM products 
                    WHERE prod_id = :id LIMIT 1";
                break;

            case 'TM':
            case 'soins':
            case 'ambulance':
            case 'consultation':
            case 'laboratoire':
            case 'hospitalisation':
                $sql = "SELECT act 
                    FROM acts 
                    WHERE act_id = :id LIMIT 1";
                break;

            default:
                return $item;
        }

        $st = $this->db->prepare($sql);
        $st->execute([':id' => $item]);

        $name = $st->fetchColumn();

        return $name ?: $item;
    }
    public function getAddress(): array
    {
        $sql = "SELECT district, hc FROM address LIMIT 1";
        $st = $this->db->query($sql);
        $row = $st->fetch(PDO::FETCH_ASSOC);

        return [
            'district' => strtoupper($row['district'] ?? ''),
            'hc' => strtoupper($row['hc'] ?? '')
        ];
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
        $sql = "SELECT COALESCE(SUM(reste), 0) AS total_dette
            FROM dettes2
            WHERE date BETWEEN :p1 AND :p2";

        $st = $this->db->prepare($sql);
        $st->execute([
            ':p1' => $from,
            ':p2' => $to
        ]);

        return (float)($st->fetchColumn() ?? 0);
    }
    public function getPeriods(): array
    {
        $sql = "SELECT DISTINCT DATE_FORMAT(date, '%Y-%m') AS period
        FROM orders ORDER BY period DESC  ";

        $st = $this->db->query($sql);

        return $st->fetchAll(PDO::FETCH_COLUMN);
    }
}
