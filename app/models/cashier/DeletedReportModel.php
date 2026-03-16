<?php
// app/models/cashier/DeletedReportModel.php
declare(strict_types=1);

final class DeletedReportModel
{
    public function __construct(private PDO $db) {}

    /**
     * Deleted items by date (one row per order item).
     * IMPORTANT:
     * - Change r.receipt_date / r.date column name if your receipt table uses a different name.
     * - Change patients.insurance_id if your patient insurance FK column differs.
     */
    public function fetchDeletedItemsByDate(string $date): array
    {
        $sql = "
            SELECT
    o.order_id,
    o.client_id AS code,
    p.beneficiary,
    i.insurance,
    o.item,
    o.type,
    (o.unityp * o.quantity) AS row_total,

    CASE
        WHEN o.type = 'TM' OR o.insured = 0
            THEN (o.unityp * o.quantity)
        ELSE 0
    END AS total_to_be_paid,

    'Deleted Before Receipt' AS status,
    u.fullname AS user,
    NULL AS reason,
    o.time AS action_date

FROM orders o

INNER JOIN patients p ON p.patient_id = o.client_id
LEFT JOIN insurance_patients ip ON ip.id = p.insurance_id
LEFT JOIN insurances i ON i.id = ip.insu_id
LEFT JOIN users u ON u.id = o.user

WHERE
o.deleted = 1
AND DATE(o.time) = :d


UNION ALL


SELECT
    o.order_id,
    o.client_id AS code,
    p.beneficiary,
    i.insurance,
    o.item,
    o.type,
    (o.unityp * o.quantity) AS row_total,

    CASE
        WHEN o.type = 'TM' OR o.insured = 0
            THEN (o.unityp * o.quantity)
        ELSE 0
    END AS total_to_be_paid,

    'Canceled Receipt' AS status,
    u.fullname AS user,
    r.why AS reason,
    r.receipt_date AS action_date

FROM receipts r

INNER JOIN orders o ON o.order_id = r.order_id
INNER JOIN patients p ON p.patient_id = o.client_id
LEFT JOIN insurance_patients ip ON ip.id = p.insurance_id
LEFT JOIN insurances i ON i.id = ip.insu_id
LEFT JOIN users u ON u.id = o.user

WHERE
r.why IS NOT NULL
AND r.why <> ''
AND DATE(r.receipt_date) = :d

ORDER BY action_date DESC
        ";

        $st = $this->db->prepare($sql);
        $st->execute([":d" => $date]);

        return $st->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }

    /**
     * Optional: total for the footer (SUM of TM + not insured items).
     */
    public function fetchTotalToBePaidByDate(string $date): float
    {
        $sql = "
            SELECT
                COALESCE(SUM(
                    CASE
                        WHEN o.type = 'TM' OR o.insured = 0
                            THEN (o.unityp * o.quantity)
                        ELSE 0
                    END
                ), 0) AS total_due
            FROM orders o
            LEFT JOIN receipts r ON r.order_id = o.order_id
            WHERE r.receipt_date = :d
              AND r.why IS NOT NULL
              AND r.why <> ''
        ";

        $st = $this->db->prepare($sql);
        $st->execute([":d" => $date]);
        $row = $st->fetch(PDO::FETCH_ASSOC);

        return (float)($row["total_due"] ?? 0);
    }
}