<?php
// app/models/cashier/ReceiveduserReportModel.php
// declare(strict_types=1);

final class ReceiveduserReportModel
{
    public function __construct(private PDO $pdo) {}

    // Users who have at least one received receipt (via orders they handled)
    public function fetchUsersWithReceivedClients(): array
    {
        $sql = "
            SELECT DISTINCT u.id, u.fullname
            FROM users u
            INNER JOIN orders o ON o.user = u.id
            INNER JOIN receipts r ON r.order_id = o.order_id
            ORDER BY u.fullname ASC
        ";

        $st = $this->pdo->query($sql);
        return $st->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }

    // Clients received by a specific user, optionally filtered by receipt date.
    public function fetchReceivedClientsByUser(int $userId, ?string $receipt_date = null): array
    {
        $sql = "
        SELECT
            r.client_id,
            p.beneficiary AS names,
            TIMESTAMPDIFF(YEAR, p.age, CURDATE()) AS age,
            COALESCE(s.service,'Unknown') AS service,
            DATE(r.receipt_date) AS date,

            SUM(
                CASE
                    WHEN o.status = 1 AND o.insured = 0
                    THEN (o.unityp * o.quantity)
                    ELSE 0
                END
            ) AS amount_paid

        FROM receipts r
        INNER JOIN orders o
            ON o.order_id = r.order_id
            AND o.user = :userId
            

        INNER JOIN patients p
            ON p.patient_id = r.client_id

        LEFT JOIN clientts ct
            ON ct.client_id = r.client_id
            AND DATE(ct.date) = DATE(r.receipt_date)

        LEFT JOIN services s
            ON s.id = ct.service_id

        WHERE r.deleted = 0  AND 1= 1
    ";

        if ($receipt_date) {
            $sql .= " AND DATE(r.receipt_date) = :rdate ";
        }

        $sql .= "
        GROUP BY
            r.client_id,
            DATE(r.receipt_date),
            p.beneficiary,
            age,
            s.service
        ORDER BY date DESC
    ";

        $st = $this->pdo->prepare($sql);
        $st->bindValue(':userId', $userId, PDO::PARAM_INT);

        if ($receipt_date) {
            $st->bindValue(':rdate', $receipt_date);
        }

        $st->execute();
        $rows = $st->fetchAll(PDO::FETCH_ASSOC) ?: [];

        // ---- Summary ----
        $totalClients = count($rows);
        $totalAmount  = array_sum(array_column($rows, 'amount_paid'));

        return [
            'rows' => $rows,
            'summary' => [
                'total_clients' => $totalClients,
                'total_amount'  => $totalAmount
            ]
        ];
    }
}