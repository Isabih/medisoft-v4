<?php
/**
 * revenues_model.php - read-only queries for reports/revenues.php.
 *
 * Source: the orders table (the old invoice_act / invoice_prod / invoice_conso
 * tables no longer exist). orders.period is text in mixed formats
 * ('September-2026', '2026-09', '2025-12-02'), so it is resolved to a real
 * date with the same expression as app/models/invoice/FacturesModel.php.
 */

if (!function_exists('rev_period_date_sql')) {
    function rev_period_date_sql()
    {
        return "COALESCE(
            STR_TO_DATE(CONCAT('01-', o.period), '%d-%M-%Y'),
            STR_TO_DATE(CONCAT(o.period, '-01'), '%Y-%m-%d'),
            STR_TO_DATE(o.period, '%Y-%m-%d')
        )";
    }
}

/** Months that have billed orders, newest first: [['ym'=>'2026-09','amount'=>..,'lines'=>..], ...] */
if (!function_exists('rev_months')) {
    function rev_months($link)
    {
        $pd = rev_period_date_sql();
        $sql = "SELECT DATE_FORMAT($pd, '%Y-%m') AS ym, SUM(o.quantity * o.unityp) AS amount, COUNT(*) AS n_lines
                FROM orders o
                WHERE o.deleted = 0
                GROUP BY ym
                HAVING ym IS NOT NULL AND ym >= '2000-01' AND ym <= DATE_FORMAT(CURDATE(), '%Y-%m')
                ORDER BY ym DESC";
        $res = mysqli_query($link, $sql);
        $out = [];
        while ($res && ($r = mysqli_fetch_assoc($res))) {
            $out[] = ['ym' => $r['ym'], 'amount' => (float) $r['amount'], 'lines' => (int) $r['n_lines']];
        }
        return $out;
    }
}

/** One month, grouped by insurer x cost type x service. */
if (!function_exists('rev_month_rows')) {
    function rev_month_rows($link, $ym)
    {
        if (!preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', (string) $ym)) return [];
        $pd = rev_period_date_sql();
        $sql = "SELECT COALESCE(i.insurance, 'UNKNOWN') AS insurance,
                       COALESCE(o.type, '') AS type,
                       o.service AS service,
                       SUM(o.quantity * o.unityp) AS amount,
                       COUNT(*) AS n_lines
                FROM orders o
                LEFT JOIN patients p ON o.client_id = p.patient_id
                LEFT JOIN insurance_patients ip ON p.insurance_id = ip.id
                LEFT JOIN insurances i ON ip.insu_id = i.id
                WHERE o.deleted = 0 AND DATE_FORMAT($pd, '%Y-%m') = ?
                GROUP BY insurance, type, service";
        $stmt = mysqli_prepare($link, $sql);
        mysqli_stmt_bind_param($stmt, 's', $ym);
        mysqli_stmt_execute($stmt);
        $res = mysqli_stmt_get_result($stmt);
        $out = [];
        while ($r = mysqli_fetch_assoc($res)) {
            $out[] = ['insurance' => $r['insurance'], 'type' => $r['type'], 'service' => (int) $r['service'],
                      'amount' => (float) $r['amount'], 'lines' => (int) $r['n_lines']];
        }
        mysqli_stmt_close($stmt);
        return $out;
    }
}

/** Insurer share rates - same rules as reports/factures.php. */
if (!function_exists('rev_insurer_rate')) {
    function rev_insurer_rate($insurance)
    {
        static $rates = ['RSSB' => 0.85, 'MMI' => 0.85, 'MEDIPLAN' => 0.90, 'SANLAM' => 0.90, 'RADIANT' => 0.90];
        return $rates[strtoupper(trim((string) $insurance))] ?? 1.0;
    }
}

if (!function_exists('rev_type_label')) {
    function rev_type_label($type)
    {
        static $map = [
            'consultation'    => 'Consultation',
            'laboratoire'     => 'Laboratory',
            'soins'           => 'Procedures (soins)',
            'hospitalisation' => 'Hospitalisation',
            'med'             => 'Medicines',
            'consommable'     => 'Consumables',
            'ambulance'       => 'Ambulance',
        ];
        return $map[$type] ?? null;
    }
}

if (!function_exists('rev_service_label')) {
    function rev_service_label($id)
    {
        static $services = [
            0 => 'Reception', 1 => 'OPD', 2 => 'CPN', 3 => 'Ophthalmology', 4 => 'PF', 5 => 'Maternity', 6 => 'ARV',
            7 => 'PCIME', 8 => 'Surgery', 9 => 'Dentistry', 10 => 'NCDs', 11 => 'Mental health', 12 => 'Babyl',
            13 => 'Emergency', 14 => 'Echography', 15 => 'Physiotherapy',
        ];
        return $services[(int) $id] ?? ('Service ' . (int) $id);
    }
}
