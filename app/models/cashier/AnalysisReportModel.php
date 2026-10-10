<?php

final class AnalysisReportModel
{
    public function __construct(private PDO $db) {}

    public function fetchPatients(string $date): array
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

        $st = $this->db->prepare($sql);
        $st->execute([':d' => $date]);

        return $st->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }

    public function fetchOrders(int $patientId, string $date): array
    {
        $sql = "
    SELECT
        o.*,
        u.fullname,
        COALESCE(a.act, p.description, c.name_consommable) AS item_name
    FROM orders o
    LEFT JOIN users u ON o.user = u.id
    LEFT JOIN acts a ON o.item = a.act_id
    LEFT JOIN products p ON o.item = p.prod_id
    LEFT JOIN consommables c ON o.item = c.id
    WHERE o.client_id = :pid
    AND o.date = :d
    AND o.status != 1
    AND o.deleted = 0
    AND o.item NOT IN (288)
    ";

        $st = $this->db->prepare($sql);
        $st->execute([
            ':pid' => $patientId,
            ':d' => $date
        ]);

        return $st->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }

    /**
     * FULL OLD LOGIC FROM gaby()
     */
    public function calculateDue(int $patientId, string $date): array
    {
        $orders = $this->fetchOrders($patientId, $date);

        if (!$orders) {
            return [
                'due' => 0,
                'items' => [],
                'covered' => true
            ];
        }

        // insurance info
        $sql = "
    SELECT i.insurance, ip.categorie
    FROM patients p
    LEFT JOIN insurance_patients ip ON p.insurance_id = ip.id
    LEFT JOIN insurances i ON ip.insu_id = i.id
    WHERE p.patient_id = :pid
    ";

        $st = $this->db->prepare($sql);
        $st->execute([':pid' => $patientId]);
        $info = $st->fetch(PDO::FETCH_ASSOC);

        $insu = $info['insurance'] ?? '';
        $cat  = (float)($info['categorie'] ?? 0);

        $tot = 0;
        $tot_insured = 0;
        $tot_not_insured = 0;
        $tottm = 0;

        $items = [];
        $printed = 0;
        // Tracked separately from $items so the user who handled a MUSA
        // patient's (now-hidden) insured items can still be shown in the
        // "User" column even when nothing else gets printed for them.
        $coveredUsers = [];

        foreach ($orders as $o) {

            $type = $o['type'];
            $qty  = (float)$o['quantity'];
            $unit = (float)$o['unityp'];
            $insured = (int)$o['insured'];

            $name = $o['item_name'] ?: $o['item'];
            $user = strtoupper($o['fullname'] ?? '');
            if ($user !== '') {
                $coveredUsers[$user] = true;
            }

            $amount = $qty * $unit;

            $tot += $amount;

            /**
             * INSURED TOTALS
             */
            if ($insured == 1 && $insu !== 'MUSA' && $insu !== 'PRIVE') {
                $tot_insured += $amount;
            }

            /**
             * AMBULANCE RULES
             */
            if ($insured == 1 && $type == 'ambulance' && $cat == 1 && $insu == 'MUSA') {

                $tot_insured += 0;
            } elseif ($insured == 1 && $type == 'ambulance' && $cat > 1 && $insu == 'MUSA') {

                $tot_insured += $amount / 10;
            } elseif ($insured == 1 && $type == 'ambulance') {

                $tot_insured += $amount;
            }

            /**
             * NOT INSURED
             */
            if ($insured == 0) {
                $tot_not_insured += $amount;
            }

            /**
             * TM
             */
            if ($type === 'TM') {
                $tottm += $amount;
            }

            /**
             * BUILD DISPLAY LINE
             */
            if ($type == 'ambulance' && $insu == 'MUSA' && $cat > 1) {

                $lineTotal = $amount * 0.1;

                $items[] =
                    "-TM Ambulance(" . $qty . "x" . $unit . ")x10%=" . $lineTotal .
                    " (" . $user . ")";

                $printed = 1;
            } else {

                // Skip insured items for MUSA (any category) - only the
                // patient's own not-insured items should show in this report.
                if ($insured == 1 && $insu === 'MUSA') {
                    continue;
                }

                // Print items only when required
                $items[] =
                    "-" . $name . "(" . $qty . "x" . $unit . ")=" . $amount .
                    " (" . strtoupper($user) . ")";

                $printed = 1;
            }
        }

        /**
         * FINAL DUE CALCULATION (same as old system)
         */

        $due = 0;

        if ($insu === 'MUSA') {

            if ($cat == 1)
                $due = $tot_not_insured;
            else
                $due = $tot_not_insured + $tot_insured;
        } elseif ($insu === 'PRIVE' || $insu === 'RSSB' || $insu === 'MMI') {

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

        /**
         * INSURANCE COVERED MESSAGE
         */

        if ($printed == 0) {

            if ($insu === 'MUSA') {
                $message = "All items are covered by insurance";
            } elseif ((int)$cat === 1) {
                $message = "This patient is from category 1";
            } else {
                $message = "Insurance covered (no extra payment)";
            }

            // The front-end reads the user for the "User" column out of a
            // trailing "(NAME)" on each item line, so append it here too -
            // otherwise a fully-covered patient shows this message with no
            // user at all.
            if (!empty($coveredUsers)) {
                foreach (array_keys($coveredUsers) as $u) {
                    $items[] = $message . " (" . $u . ")";
                }
            } else {
                $items[] = $message;
            }
        }

        return [
            'due' => (float)$due,
            'items' => $items,
            'covered' => ($due <= 0)
        ];
    }
}
