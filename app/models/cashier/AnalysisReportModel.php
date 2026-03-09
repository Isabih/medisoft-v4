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
            o.date
        FROM orders o
        LEFT JOIN patients p ON o.client_id = p.patient_id
        LEFT JOIN insurance_patients ip ON p.insurance_id = ip.id
        LEFT JOIN insurances i ON ip.insu_id = i.id
        WHERE o.date = :d
          AND o.item NOT IN (288)
          AND o.status != 1
          AND o.deleted = 0
        ORDER BY o.date DESC
    ";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([':d' => $date]);

        $patients = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

        foreach ($patients as &$p) {

            $pid = $p['patient_id'];

            // fetch all orders for patient
            $orders = $this->fetchOrders($pid, $date);

            $tot = 0;
            $tot_insured = 0;
            $tot_not_insured = 0;
            $tottm = 0;

            foreach ($orders as $o) {

                $qty = (float)$o['quantity'];
                $unit = (float)$o['unityp'];
                $insured = (int)$o['insured'];
                $type = $o['type'];

                $amount = $qty * $unit;

                $tot += $amount;

                if ($insured == 1) {
                    $tot_insured += $amount;
                }

                if ($insured == 0) {
                    $tot_not_insured += $amount;
                }

                if ($type === 'TM') {
                    $tottm += $amount;
                }
            }

            $insu = $p['insurance'];
            $cat = (float)$p['categorie'];

            $due = 0;

            // ===== EXACT OLD LOGIC =====

            if ($insu === 'MUSA') {

                if ($cat == 1) {
                    $due = $tot_not_insured;
                } else {
                    $due = $tot_not_insured;
                }
            } elseif (in_array($insu, ['PRIVE', 'RSSB', 'MMI'])) {

                $due = $tot;
            } elseif (in_array($insu, [
                'ALIGHT/UNHCR',
                'PRISONER',
                'UR',
                'UBF',
                'GBV',
                'INDIGENT'
            ])) {

                $due = $tot_not_insured;
            } else {

                $ticket = $tot_insured * ($cat / 100);
                $due = $ticket + $tot_not_insured;
            }

            $p['total_to_pay'] = $due;
        }

        return $patients;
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
        SELECT
            SUM(unityp * quantity) AS tot,
            SUM(CASE WHEN insured = 1 THEN unityp * quantity ELSE 0 END) AS tot_insured,
            SUM(CASE WHEN insured = 0 THEN unityp * quantity ELSE 0 END) AS tot_not_insured,
            SUM(CASE WHEN type = 'TM' THEN unityp * quantity ELSE 0 END) AS tot_tm
        FROM orders
        WHERE client_id = :pid
        AND date = :d
        AND status != 1
        AND item NOT IN (288)
        AND deleted = 0
    ";

        $st = $this->db->prepare($sql);
        $st->execute([':pid' => $patientId, ':d' => $date]);
        $row = $st->fetch(PDO::FETCH_ASSOC);

        $tot = (float)$row['tot'];
        $totInsured = (float)$row['tot_insured'];
        $totNotInsured = (float)$row['tot_not_insured'];
        $totTm = (float)$row['tot_tm'];

        // get insurance info
        $sql2 = "
        SELECT i.insurance, ip.categorie
        FROM patients p
        LEFT JOIN insurance_patients ip ON p.insurance_id = ip.id
        LEFT JOIN insurances i ON ip.insu_id = i.id
        WHERE p.patient_id = :pid
    ";

        $st2 = $this->db->prepare($sql2);
        $st2->execute([':pid' => $patientId]);
        $info = $st2->fetch(PDO::FETCH_ASSOC);

        $insu = $info['insurance'] ?? '';
        $cat = (float)($info['categorie'] ?? 0);

        $due = 0;

        if ($insu === 'MUSA') {

            // MUSA only pays for non-insured items
            $due = $totNotInsured;
        } elseif (in_array($insu, ['PRIVE', 'RSSB', 'MMI'])) {
            $due = $tot;
        } elseif (in_array($insu, ['ALIGHT/UNHCR', 'PRISONER', 'UR', 'UBF', 'GBV', 'INDIGENT'])) {
            $due = $totNotInsured;
        } else {
            $ticket = $totInsured * ($cat / 100);
            $due = $ticket + $totNotInsured;
        }

        return $due;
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
