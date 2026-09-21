<?php
/**
 * exams_by_insurance.php - data for the Lab exams page (manage_lab_exam.php).
 *
 * One aggregated, prepared query over orders × acts × patient insurance:
 * quantity and amount per (exam, insurance), amount priced at each order's own
 * unit tariff (unityp) - the tariff differs by insurance, so SUM(qty*unityp)
 * is the only correct total. Deleted orders are excluded. Read-only.
 *
 *   lab_exams_by_insurance($link, $from, $to)
 *   -> ['cells' => [examId => [insurance => ['qty'=>, 'amount'=>]]],
 *      'exams' => [examId => ['name'=>, 'qty'=>, 'amount'=>]]   (sorted by qty desc)
 *      'insurances' => [name => ['qty'=>, 'amount'=>, 'patients'=>]] (sorted by qty desc)
 *      'summary' => ['qty'=>, 'amount'=>, 'patients'=>, 'exams'=>, 'insurances'=>]]
 */
require_once __DIR__ . '/line_listing.php'; // lab_ll_all()

if (!function_exists('lab_exams_by_insurance')) {
    function lab_exams_by_insurance(mysqli $link, string $from, string $to): array
    {
        $rows = lab_ll_all($link, "
            SELECT a.act_id, a.act,
                   COALESCE(NULLIF(TRIM(i.insurance), ''), 'No insurance') AS insurance,
                   SUM(o.quantity)            AS qty,
                   SUM(o.quantity * o.unityp) AS amount
            FROM orders o
            INNER JOIN acts a ON o.item = a.act_id
            LEFT JOIN patients p ON o.client_id = p.patient_id
            LEFT JOIN insurance_patients ip ON p.insurance_id = ip.id
            LEFT JOIN insurances i ON ip.insu_id = i.id
            WHERE o.type = 'laboratoire'
              AND o.date BETWEEN ? AND ?
              AND COALESCE(o.deleted, 0) = 0
            GROUP BY a.act_id, a.act, insurance
            ORDER BY a.act ASC, insurance ASC", 'ss', [$from, $to]);

        $cells = []; $exams = []; $ins = [];
        $sum = ['qty' => 0, 'amount' => 0.0];

        foreach ($rows as $r) {
            $id = (int) $r['act_id']; $name = (string) $r['act']; $i = (string) $r['insurance'];
            $qty = (int) $r['qty']; $amt = (float) $r['amount'];

            $cells[$id][$i] = ['qty' => $qty, 'amount' => $amt];

            if (!isset($exams[$id])) $exams[$id] = ['name' => $name, 'qty' => 0, 'amount' => 0.0];
            $exams[$id]['qty'] += $qty; $exams[$id]['amount'] += $amt;

            if (!isset($ins[$i])) $ins[$i] = ['qty' => 0, 'amount' => 0.0, 'patients' => 0];
            $ins[$i]['qty'] += $qty; $ins[$i]['amount'] += $amt;

            $sum['qty'] += $qty; $sum['amount'] += $amt;
        }

        // Distinct patients per insurance (a patient with three exams counts once).
        $perIns = lab_ll_all($link, "
            SELECT COALESCE(NULLIF(TRIM(i.insurance), ''), 'No insurance') AS insurance, COUNT(DISTINCT o.client_id) AS n
            FROM orders o
            LEFT JOIN patients p ON o.client_id = p.patient_id
            LEFT JOIN insurance_patients ip ON p.insurance_id = ip.id
            LEFT JOIN insurances i ON ip.insu_id = i.id
            WHERE o.type = 'laboratoire' AND o.date BETWEEN ? AND ? AND COALESCE(o.deleted, 0) = 0
            GROUP BY insurance", 'ss', [$from, $to]);
        foreach ($perIns as $r) { if (isset($ins[$r['insurance']])) $ins[$r['insurance']]['patients'] = (int) $r['n']; }

        uasort($exams, function ($a, $b) { return $b['qty'] <=> $a['qty'] ?: strcmp($a['name'], $b['name']); });
        uasort($ins,   function ($a, $b) { return $b['qty'] <=> $a['qty']; });

        // Distinct patients across the whole period (a patient with two insurances is counted once).
        $pat = lab_ll_one($link, "SELECT COUNT(DISTINCT o.client_id) AS n FROM orders o WHERE o.type='laboratoire' AND o.date BETWEEN ? AND ? AND COALESCE(o.deleted,0)=0", 'ss', [$from, $to]);

        return [
            'cells' => $cells,
            'exams' => $exams,
            'insurances' => $ins,
            'summary' => [
                'qty'        => $sum['qty'],
                'amount'     => $sum['amount'],
                'patients'   => $pat ? (int) $pat['n'] : 0,
                'exams'      => count($exams),
                'insurances' => count($ins),
            ],
        ];
    }
}
