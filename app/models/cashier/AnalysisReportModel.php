<?php
// app/models/cashier/AnalysisReportModel.php
// declare(strict_types=1);

final class AnalysisReportModel
{
    public function __construct(private PDO $db) {}

    /**
     * Page main query: list DISTINCT patients having not paid orders on a date,
     * + TOTAL_TO_PAY (TM + not insured items).
     */
    public function fetchNotPaidPatientsByDate(string $date): array
    {
        $sql = "
            SELECT DISTINCT
                p.patient_id,
                ip.categorie,
                p.beneficiary,
                i.insurance,
                o.date,

                (
                    SELECT COALESCE(SUM(o2.unityp * o2.quantity), 0)
                    FROM orders o2
                    WHERE o2.client_id = p.patient_id
                      AND o2.date = :d2
                      AND o2.item NOT IN (288)
                      AND o2.status != 1
                      AND o2.deleted = 0
                      AND (o2.type = 'TM' OR o2.insured != 0)
                ) AS total_to_pay

            FROM orders o
            LEFT JOIN patients p ON o.client_id = p.patient_id
            LEFT JOIN insurance_patients ip ON p.insurance_id = ip.id
            LEFT JOIN insurances i ON ip.insu_id = i.id
            WHERE o.client_id = p.patient_id
              AND o.date = :d
              AND o.item NOT IN (288)
              AND o.status != 1
              aND o.insured != 0
              AND o.deleted = 0
            ORDER BY o.date DESC
        ";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([':d' => $date, ':d2' => $date]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }

    /**
     * Like your $histo query: all orders for one patient on a date (not paid / not deleted).
     */
    public function fetchOrders(string $patientId, string $date): array
    {
        $sql = "
            SELECT
                verified, item, type, quantity, order_id, unityp, insured
            FROM orders
            WHERE client_id = :pid
              AND date = :d
              AND status != 1
              AND item NOT IN (288)
              AND deleted = 0
        ";
        $st = $this->db->prepare($sql);
        $st->execute([':pid' => $patientId, ':d' => $date]);
        return $st->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }

    /**
     * Items to pay = TM + not insured items (insured = 0), status != 1
     * Used for patient details.
     */
    public function fetchItemsToPay(string $patientId, string $date): array
    {
        $sql = "
            SELECT
                verified, item, type, quantity, order_id, unityp, insured
            FROM orders
            WHERE client_id = :pid
              AND date = :d
              AND item NOT IN (288)
              AND status != 1
              and insured != 0
              AND deleted = 0
              AND (type = 'TM' OR insured = 0)
            ORDER BY order_id ASC
        ";
        $st = $this->db->prepare($sql);
        $st->execute([':pid' => $patientId, ':d' => $date]);
        return $st->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }

    /**
     * Insured items (insured != 0) that are not paid (status != 1)
     * This is what you said you want to display: "each item patient has with insured !=0 and status !=1"
     */
    public function fetchInsuredNotPaidItems(string $patientId, string $date): array
    {
        $sql = "
            SELECT
                verified, item, type, quantity, order_id, unityp, insured
            FROM orders
            WHERE client_id = :pid
              AND date = :d
              AND item NOT IN (288)
              AND status != 1
              AND deleted = 0
              AND insured != 0
            ORDER BY order_id ASC
        ";
        $st = $this->db->prepare($sql);
        $st->execute([':pid' => $patientId, ':d' => $date]);
        return $st->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }

    /**
     * Total to be paid for one patient = SUM(TM + insured=0)
     */
    public function fetchTotalToPay(string $patientId, string $date): float
    {
        $sql = "
            SELECT COALESCE(SUM(unityp * quantity), 0) AS total_to_pay
            FROM orders
            WHERE client_id = :pid
              AND date = :d
              AND item NOT IN (288)
              AND status != 1
              and insured != 0
              AND deleted = 0
              AND (type = 'TM' OR insured = 0)
        ";
        $st = $this->db->prepare($sql);
        $st->execute([':pid' => $patientId, ':d' => $date]);
        $row = $st->fetch(PDO::FETCH_ASSOC);

        return (float)($row['total_to_pay'] ?? 0);
    }

    public function fetchActLine(string $patientId, string $date, string $item): ?array
    {
        $sql = "
            SELECT
                a.act,
                o.quantity,
                o.unityp,
                u.fullname,
                o.insured
            FROM orders o
            INNER JOIN users u ON o.user = u.id
            INNER JOIN acts a ON o.item = a.act_id
            WHERE o.item = :item
              AND o.client_id = :pid
              AND o.date = :d
              AND o.status = 0
              AND o.deleted = 0
            LIMIT 1
        ";
        $st = $this->db->prepare($sql);
        $st->execute([':item' => $item, ':pid' => $patientId, ':d' => $date]);
        $row = $st->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    public function fetchMedLine(string $patientId, string $date, string $item): ?array
    {
        $sql = "
            SELECT
                p.description,
                o.quantity,
                o.unityp,
                u.fullname,
                o.insured
            FROM orders o
            LEFT JOIN products p ON o.item = p.prod_id
            LEFT JOIN users u ON o.user = u.id
            WHERE o.item = :item
              AND o.client_id = :pid
              AND o.date = :d
              AND o.status = 0
              AND o.deleted = 0
            LIMIT 1
        ";
        $st = $this->db->prepare($sql);
        $st->execute([':item' => $item, ':pid' => $patientId, ':d' => $date]);
        $row = $st->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    public function fetchConsoLine(string $patientId, string $date, string $item, string $orderId): ?array
    {
        $sql = "
            SELECT
                c.name_consommable,
                o.quantity,
                o.unityp,
                u.fullname,
                o.insured
            FROM orders o
            INNER JOIN users u ON o.user = u.id
            INNER JOIN consommables c ON o.item = c.id
            WHERE o.item = :item
              AND o.client_id = :pid
              AND o.date = :d
              AND o.order_id = :oid
              AND o.status != 1
              AND o.item NOT IN (288)
              AND o.deleted = 0
            LIMIT 1
        ";
        $st = $this->db->prepare($sql);
        $st->execute([':item' => $item, ':pid' => $patientId, ':d' => $date, ':oid' => $orderId]);
        $row = $st->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    public function fetchTmLine(string $patientId, string $date, string $item): ?array
    {
        $sql = "
            SELECT
                o.item,
                o.quantity,
                o.unityp,
                u.fullname
            FROM orders o
            INNER JOIN users u ON o.user = u.id
            WHERE o.type = 'TM'
              AND o.item = :item
              AND o.client_id = :pid
              AND o.date = :d
              AND o.status = 0
              AND o.deleted = 0
            LIMIT 1
        ";
        $st = $this->db->prepare($sql);
        $st->execute([':item' => $item, ':pid' => $patientId, ':d' => $date]);
        $row = $st->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }
}