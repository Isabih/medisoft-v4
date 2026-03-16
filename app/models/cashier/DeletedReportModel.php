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
                pa.beneficiary,
                i.insurance,

                CASE
                    WHEN o.type IN ('laboratoire','imagerie','consultation') THEN a.act
                    WHEN o.type = 'consommable' THEN cs.name_consommable
                    WHEN o.type = 'med' THEN pr.description
                    ELSE o.item
                END AS item_name,

                o.type,
                (o.unityp * o.quantity) AS row_total,

                CASE
                    WHEN o.type = 'TM' OR o.insured = 0
                        THEN (o.unityp * o.quantity)
                    ELSE 0
                END AS total_to_be_paid,

                CASE
                    WHEN o.deleted = 1 THEN 'Deleted Before Receipt'
                    ELSE 'Canceled Receipt'
                END AS status,

                u.fullname AS user,
                r.why AS reason,

                COALESCE(r.receipt_date, o.time) AS action_date

            FROM orders o

            INNER JOIN patients pa ON pa.patient_id = o.client_id
            LEFT JOIN insurance_patients ip ON ip.id = pa.insurance_id
            LEFT JOIN insurances i ON i.id = ip.insu_id
            LEFT JOIN users u ON u.id = o.user

            LEFT JOIN receipts r ON r.order_id = o.order_id

            LEFT JOIN acts a ON a.act_id = o.item
            LEFT JOIN consommables cs ON cs.id = o.item AND o.type = 'consommable'
            LEFT JOIN products pr ON pr.prod_id = o.item AND o.type = 'med'

            WHERE
            (
                (o.deleted = 1 AND DATE(o.date) = :d1)
                OR
                (r.why IS NOT NULL AND r.why <> '' AND DATE(r.receipt_date) = :d2)
            )
                GROUP BY
                code,
                pa.beneficiary,
                i.insurance,
                status,
                action_date,
                reason,
                u.fullname

            ORDER BY action_date DESC
            ";

        $st = $this->db->prepare($sql);

        $st->execute([
            ":d1" => $date,
            ":d2" => $date
        ]);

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