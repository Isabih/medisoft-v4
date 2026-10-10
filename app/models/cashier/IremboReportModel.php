<?php

declare(strict_types=1);

final class IremboReportModel
{
    public function __construct(
        private PDO $db
    ) {}

    public function fetchInvoices(string $from, string $to): array
    {
        $sql = "
        SELECT
            r.receipt_id,
            r.client_id,
            r.irembo_invoice,
            r.receipt_date,

            ROUND(
                SUM(
                    CASE
                        WHEN i.insurance = 'MUSA'
                             AND o.type = 'ambulance'
                        THEN (o.quantity * o.unityp) / 10

                        ELSE (o.quantity * o.unityp)
                    END
                ),
                2
            ) AS amount

        FROM receipts r

        INNER JOIN orders o
            ON o.order_id = r.order_id

        INNER JOIN patients p
            ON p.patient_id = o.client_id

        LEFT JOIN insurance_patients ip
            ON p.insurance_id = ip.id

        LEFT JOIN insurances i
            ON ip.insu_id = i.id

        WHERE r.irembo_status = 1
          AND r.irembo_invoice IS NOT NULL
          AND r.irembo_invoice <> ''

          AND r.receipt_date BETWEEN :from AND :to

          AND o.deleted = 0
          AND r.deleted = 0
          AND r.active NOT IN (0,2)

          AND (
                (
                    p.insurance_id = 62
                    AND (o.insured = 1 OR o.insured = 0)
                )
                OR
                (
                    p.insurance_id != 62
                    AND o.insured = 0
                )
              )

          AND o.type NOT IN ('debts')

        GROUP BY
            r.receipt_id,
            r.client_id,
            r.irembo_invoice,
            r.receipt_date

        ORDER BY
            r.receipt_date DESC,
            r.receipt_id DESC
    ";

        $stmt = $this->db->prepare($sql);

        $stmt->execute([
            ':from' => $from,
            ':to'   => $to
        ]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}