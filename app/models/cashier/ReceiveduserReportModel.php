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
                r.client_id AS client_id,
                p.names AS names,
                TIMESTAMPDIFF(YEAR, p.age, CURDATE()) AS age,
                o.service AS service,
                r.receipt_date AS date
            FROM receipts r
            INNER JOIN orders o ON o.order_id = r.order_id
            INNER JOIN patients p ON p.patient_id = r.client_id
            WHERE o.user = :userId
        ";

        if ($receipt_date !== null && $receipt_date !== '') {
            $sql .= " AND DATE(r.receipt_date) = :rdate ";
        }

        $sql .= " ORDER BY r.receipt_date DESC, r.id DESC ";

        $st = $this->pdo->prepare($sql);
        $st->bindValue(':userId', $userId, PDO::PARAM_INT);

        if ($receipt_date !== null && $receipt_date !== '') {
            $st->bindValue(':rdate', $receipt_date, PDO::PARAM_STR);
        }

        $st->execute();
        return $st->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }
}