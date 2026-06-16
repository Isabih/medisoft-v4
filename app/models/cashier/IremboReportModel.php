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

            SUM(o.quantity * o.unityp) AS amount

        FROM receipts r

        INNER JOIN orders o
            ON o.order_id = r.order_id

        WHERE r.irembo_status = 1
          AND r.irembo_invoice IS NOT NULL
          AND r.irembo_invoice <> ''

          AND r.receipt_date BETWEEN :from AND :to

          AND o.deleted = 0

        GROUP BY
            r.receipt_id,
            r.client_id,
            r.irembo_invoice,
            r.receipt_date

        ORDER BY r.receipt_date DESC,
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