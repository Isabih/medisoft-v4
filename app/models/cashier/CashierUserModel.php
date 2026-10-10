<?php
// app/models/cashier/CashierUserModel.php
declare(strict_types=1);

final class CashierUserModel
{
    public function __construct(private PDO $db) {}

    public function fetchUsersByDate(string $date): array
    {
        $sql = "
            SELECT DISTINCT u.id, u.fullname
            FROM users u
            INNER JOIN orders o ON o.user = u.id
            WHERE o.status = 1
              AND DATE(o.date) = :d
            ORDER BY u.fullname ASC
        ";
        $st = $this->db->prepare($sql);
        $st->execute([':d' => $date]);
        return $st->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }

    /**
     * Return ONLY: fullname, date, global_total
     * global_total = SUM(unityp * quantity) for status=1 orders of the selected user on the selected date
     */
    public function fetchUserGlobalTotal(int $userId, string $date): array
    {
        $sql = "
            SELECT
                u.fullname AS fullname,
                :d AS date,
                COALESCE(SUM(o.unityp * o.quantity), 0) AS global_total
            FROM users u
            LEFT JOIN orders o
                   ON o.user = u.id
                  AND o.status = 1
                  AND DATE(o.date) = :d
            WHERE u.id = :uid
            GROUP BY u.fullname
            LIMIT 1
        ";

        $st = $this->db->prepare($sql);
        $st->execute([
            ':uid' => $userId,
            ':d'   => $date,
        ]);

        // This will still return one row even if there are no orders (because LEFT JOIN + WHERE u.id)
        $row = $st->fetch(PDO::FETCH_ASSOC);

        // Safety fallback (rare)
        return $row ?: [
            'fullname'     => null,
            'date'         => $date,
            'global_total' => 0,
        ];
    }
}