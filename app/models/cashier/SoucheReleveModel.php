<?php

final class SoucheReleveModel
{
    public function __construct(private $db) {}

    public function fetchAddress(): array
    {
        $stmt = $this->db->query("SELECT district, hc FROM address LIMIT 1");
        return $stmt->fetch(PDO::FETCH_ASSOC) ?: ['district' => null, 'hc' => null];
    }

    /**
     * Receipts for the day
     */
    public function fetchReceiptsForDate(string $date): array
    {
        $sql = " SELECT
                    r.receipt_id,
                    r.client_id,
                    p.beneficiary,
                    i.insurance,

                    r.irembo_status,

                    CASE
                        WHEN r.irembo_status = 1 THEN 'IREMBO'
                        ELSE 'CASH'
                    END AS payment_method,

                    r.irembo_invoice

                FROM receipts r

                JOIN patients p
                    ON r.client_id = p.patient_id

                LEFT JOIN insurance_patients ip
                    ON p.insurance_id = ip.id

                LEFT JOIN insurances i
                    ON ip.insu_id = i.id

                WHERE r.receipt_date = :date
                AND r.active NOT IN (0,2)
                AND r.deleted = 0

                GROUP BY
                    r.receipt_id,
                    r.client_id,
                    p.beneficiary,
                    i.insurance,
                    r.irembo_status,
                    r.irembo_invoice

                ORDER BY r.receipt_id ASC        ";

        $st = $this->db->prepare($sql);
        $st->execute(['date' => $date]);

        return $st->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }

    /**
     * All debts for the day (instead of per receipt)
     */
    public function fetchAllDebtsForDate(string $date): array
    {
        $sql = "
        SELECT
            receipt_id,
            client_id,
            SUM(paid)  AS paid,
            SUM(reste) AS reste
        FROM dettes2
        WHERE date = :date
        GROUP BY receipt_id, client_id
        ";

        $st = $this->db->prepare($sql);
        $st->execute(['date' => $date]);

        $rows = $st->fetchAll(PDO::FETCH_ASSOC);

        $map = [];

        foreach ($rows as $r) {
            $map[$r['receipt_id'] . '_' . $r['client_id']] = [
                'paid'  => (float)$r['paid'],
                'reste' => (float)$r['reste']
            ];
        }

        return $map;
    }

    /**
     * All billable order lines for the day
     * Includes resolved names
     */
    public function fetchAllOrderLinesForDate(string $date): array
    {
        $sql = "
        SELECT
            r.receipt_id,
            r.client_id,

            o.item,
            o.type,
            o.unityp,
            o.quantity,

            o.user,
            u.fullname AS receptionist,

            p.insurance_id,

            c.name_consommable,
            pr.description AS product_name,
            a.act AS act_name

        FROM orders o

        JOIN receipts r
        ON r.order_id = o.order_id

        JOIN patients p
        ON o.client_id = p.patient_id

        LEFT JOIN users u
        ON o.user = u.id

        LEFT JOIN consommables c
        ON o.type='consommable' AND o.item=c.id

        LEFT JOIN products pr
        ON o.type='med' AND o.item=pr.prod_id

        LEFT JOIN acts a
        ON o.item=a.act_id

        WHERE r.receipt_date = :date
        AND r.active NOT IN (0,2)
        AND r.deleted = 0
        AND o.deleted = 0
        AND o.unityp > 0
        AND (
      (p.insurance_id = 62 AND (o.insured = 1 OR o.insured = 0))
        OR (p.insurance_id != 62 AND o.insured = 0)
        )
        ";

        $st = $this->db->prepare($sql);
        $st->execute(['date' => $date]);

        $rows = $st->fetchAll(PDO::FETCH_ASSOC);

        $map = [];

        foreach ($rows as $r) {

            $key = $r['receipt_id'] . '_' . $r['client_id'];

            if (!isset($map[$key])) {
                $map[$key] = [
                    'items' => [],
                    'receptionist' => $r['receptionist']
                ];
            }

            $map[$key]['items'][] = $r;
        }

        return $map;
    }

    /**
     * Global debts totals for the day
     */
    public function fetchDettesTotalsForDate(string $date): array
    {
        $sql = "
        SELECT
            COALESCE(SUM(paid),0)  AS total_paid,
            COALESCE(SUM(reste),0) AS total_reste
        FROM dettes2
        WHERE date = :date
        ";

        $st = $this->db->prepare($sql);
        $st->execute(['date' => $date]);

        $row = $st->fetch(PDO::FETCH_ASSOC);

        return [
            'total_paid' => (float)$row['total_paid'],
            'total_reste' => (float)$row['total_reste']
        ];
    }
    // fetching receptionist for each receipt
    public function fetchReceptionist(string $date, int $clientId): ?string
    {
        $sql = "
        SELECT DISTINCT u.fullname
        FROM orders o
        JOIN users u ON o.user = u.id
        WHERE o.date = :date
        AND o.client_id = :client
        AND o.insured = 0
        LIMIT 1
    ";

        $st = $this->db->prepare($sql);
        $st->execute([
            'date' => $date,
            'client' => $clientId
        ]);

        $row = $st->fetch(PDO::FETCH_ASSOC);

        return $row['fullname'] ?? null;
    }
}