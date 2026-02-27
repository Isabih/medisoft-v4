<?php
// app/models/cashier/SoucheReleveModel.php
// declare(strict_types=1);

final class SoucheReleveModel
{
     public function __construct(private $db) {}

    public function fetchAddress(): array
    {
        $stmt = $this->db->query("SELECT district, hc FROM address LIMIT 1");
        return $stmt->fetch(PDO::FETCH_ASSOC) ?: ['district' => null, 'hc' => null];
    }

    /**
     * Main list: distinct receipts for a date (with patient + insurance)
     * matches:
     * SELECT DISTINCT r.receipt_id, r.client_id, i.insurance, p.beneficiary
     * FROM receipts r ...
     * WHERE r.receipt_date='$date' AND r.active NOT IN(0,2)
     */
    public function fetchReceiptsForDate(string $date): array
    {
        $sql = "
            SELECT DISTINCT
                r.receipt_id,
                r.client_id,
                p.beneficiary,
                i.insurance
            FROM receipts r
            JOIN patients p ON r.client_id = p.patient_id
            LEFT JOIN insurance_patients ip ON p.insurance_id = ip.id
            LEFT JOIN insurances i ON ip.insu_id = i.id
            WHERE r.receipt_date = :d
              AND r.active NOT IN (0,2)
              AND r.deleted = 0
            ORDER BY r.receipt_id ASC
        ";
        $st = $this->db->prepare($sql);
        $st->execute([':d' => $date]);
        return $st->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }

    /**
     * dettes2 totals per client + receipt on date
     */
    public function fetchDettesTotals(string $date, int $clientId, int $receiptId): array
    {
        $sql = "
            SELECT
                COALESCE(SUM(paid),0)  AS total_paid,
                COALESCE(SUM(reste),0) AS total_reste
            FROM dettes2
            WHERE date = :d
              AND client_id = :cid
              AND receipt_id = :rid
        ";
        $st = $this->db->prepare($sql);
        $st->execute([':d' => $date, ':cid' => $clientId, ':rid' => $receiptId]);
        $row = $st->fetch(PDO::FETCH_ASSOC) ?: [];
        return [
            'paid' => (float)($row['total_paid'] ?? 0),
            'reste' => (float)($row['total_reste'] ?? 0),
        ];
    }

    /**
     * Items query matches your $products1 logic.
     * NOTE: insured logic + insurance_id=62 special case is preserved.
     */
    public function fetchBillableOrderLines(string $date, int $clientId, int $receiptId): array
    {
        $sql = "
            SELECT
                o.item,
                o.type,
                o.unityp,
                o.quantity,
                o.order_id,
                r.receipt_id
            FROM orders o
            JOIN receipts r ON r.order_id = o.order_id
            JOIN patients p ON o.client_id = p.patient_id
            WHERE r.receipt_id = :rid
              AND r.client_id = :cid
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
        $st->execute([':rid' => $receiptId, ':cid' => $clientId]);

        return $st->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }

    public function resolveConsommableName(string|int $id): ?string
    {
        $st = $this->db->prepare("SELECT name_consommable FROM consommables WHERE id = :id LIMIT 1");
        $st->execute([':id' => (string)$id]);
        $row = $st->fetch(PDO::FETCH_ASSOC);
        return $row['name_consommable'] ?? null;
    }

    public function resolveProductDescription(string|int $id): ?string
    {
        $st = $this->db->prepare("SELECT description FROM products WHERE prod_id = :id LIMIT 1");
        $st->execute([':id' => (string)$id]);
        $row = $st->fetch(PDO::FETCH_ASSOC);
        return $row['description'] ?? null;
    }

    public function resolveActName(string|int $id): ?string
    {
        $st = $this->db->prepare("SELECT act FROM acts WHERE act_id = :id LIMIT 1");
        $st->execute([':id' => (string)$id]);
        $row = $st->fetch(PDO::FETCH_ASSOC);
        return $row['act'] ?? null;
    }

    /**
     * Receptionist (same as your $recep query)
     */
    public function fetchReceptionist(string $date, int $clientId): ?string
    {
        $sql = "
            SELECT DISTINCT u.fullname
            FROM orders o
            JOIN users u ON o.user = u.id
            WHERE o.date = :d
              AND o.client_id = :cid
              AND o.insured = 0
            LIMIT 1
        ";
        $st = $this->db->prepare($sql);
        $st->execute([':d' => $date, ':cid' => $clientId]);
        $row = $st->fetch(PDO::FETCH_ASSOC);
        return $row['fullname'] ?? null;
    }

    /**
     * Global totals for dettes2 on date (total_paid + total_reste)
     */
    public function fetchDettesTotalsForDate(string $date): array
    {
        $sql = "
            SELECT
                COALESCE(SUM(paid),0)  AS total_paid,
                COALESCE(SUM(reste),0) AS total_reste
            FROM dettes2
            WHERE date = :d
        ";
        $st = $this->db->prepare($sql);
        $st->execute([':d' => $date]);
        $row = $st->fetch(PDO::FETCH_ASSOC) ?: [];
        return [
            'total_paid' => (float)($row['total_paid'] ?? 0),
            'total_reste' => (float)($row['total_reste'] ?? 0),
        ];
    }
}