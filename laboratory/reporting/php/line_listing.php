<?php
/**
 * line_listing.php - data for the Line listing page (report.php).
 *
 * Reads the same tables the legacy helper (manage_exam.php) reads, with
 * prepared statements and per-request lookup caches, and returns arrays the
 * page renders. Nothing is written. The legacy helper is untouched because
 * export_excel.php still uses it.
 *
 *   lab_line_listing($link, int $examId, string $from, string $to)
 *   -> ['days' => [ ['date' => 'YYYY-MM-DD', 'rows' => [row, ...]] ... ],
 *      'summary' => [...] ]
 *
 *   row: name, code, sex, age, insurance, district, sector, cell, village,
 *        tel, plaint, ordered_at, resulted_at, tat_min, result_code,
 *        result_label, result_kind ('pos'|'neg'|'other'|'nd'|'group'),
 *        lab_tech, clinician
 */

if (!function_exists('lab_ll_one')) {
    /** Run a prepared SELECT and return the first row (assoc) or null. */
    function lab_ll_one(mysqli $link, string $sql, string $types, array $params)
    {
        $stmt = $link->prepare($sql);
        if (!$stmt) return null;
        if ($types !== '') $stmt->bind_param($types, ...$params);
        if (!$stmt->execute()) return null;
        $row = $stmt->get_result()->fetch_assoc();
        return $row ?: null;
    }
    /** Run a prepared SELECT and return all rows. */
    function lab_ll_all(mysqli $link, string $sql, string $types, array $params)
    {
        $stmt = $link->prepare($sql);
        if (!$stmt) return [];
        if ($types !== '') $stmt->bind_param($types, ...$params);
        if (!$stmt->execute()) return [];
        return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    }
}

if (!function_exists('lab_ll_age')) {
    function lab_ll_age($dob)
    {
        if (!$dob || $dob === '0000-00-00') return '';
        try {
            $d = new DateTime($dob);
            $diff = (new DateTime())->diff($d);
            if ($diff->y >= 1) return $diff->y . ' y';
            if ($diff->m >= 1) return $diff->m . ' m';
            return $diff->d . ' d';
        } catch (Exception $e) {
            return '';
        }
    }
    function lab_ll_tat($from, $to)
    {
        if (!$from || !$to) return null;
        $a = strtotime($from); $b = strtotime($to);
        if ($a === false || $b === false || $b < $a) return null;
        return (int) round(($b - $a) / 60);
    }
    function lab_ll_fmt_tat($min)
    {
        if ($min === null) return '-';
        if ($min < 60) return $min . ' min';
        $h = intdiv($min, 60); $m = $min % 60;
        if ($h < 24) return $h . 'h ' . str_pad((string) $m, 2, '0', STR_PAD_LEFT) . 'm';
        return intdiv($h, 24) . 'd ' . ($h % 24) . 'h';
    }
}

if (!function_exists('lab_line_listing')) {
    function lab_line_listing(mysqli $link, int $examId, string $from, string $to): array
    {
        $cache = ['sector' => [], 'cell' => [], 'village' => [], 'user' => []];

        $sectorOf = function ($id) use ($link, &$cache) {
            $id = (int) $id;
            if (!isset($cache['sector'][$id])) {
                $cache['sector'][$id] = lab_ll_one($link, "SELECT sector, district FROM sectors_client, districts_client WHERE sectors_client.district_id = districts_client.district_id AND sectors_client.sector_id = ?", 'i', [$id]) ?: ['sector' => '', 'district' => ''];
            }
            return $cache['sector'][$id];
        };
        $cellOf = function ($id) use ($link, &$cache) {
            $id = (int) $id;
            if (!isset($cache['cell'][$id])) {
                $r = lab_ll_one($link, "SELECT cell FROM cells_client WHERE cell_id = ?", 'i', [$id]);
                $cache['cell'][$id] = $r ? (string) $r['cell'] : '';
            }
            return $cache['cell'][$id];
        };
        $villageOf = function ($id) use ($link, &$cache) {
            $id = (int) $id;
            if (!isset($cache['village'][$id])) {
                $r = lab_ll_one($link, "SELECT village FROM villages WHERE village_id = ?", 'i', [$id]);
                $cache['village'][$id] = $r ? (string) $r['village'] : '';
            }
            return $cache['village'][$id];
        };
        $userOf = function ($id) use ($link, &$cache) {
            $id = (int) $id;
            if ($id <= 0) return '';
            if (!isset($cache['user'][$id])) {
                $r = lab_ll_one($link, "SELECT fullname FROM users WHERE id = ?", 'i', [$id]);
                $cache['user'][$id] = $r ? (string) $r['fullname'] : '';
            }
            return $cache['user'][$id];
        };

        $days = [];
        $sum = ['results' => 0, 'patients' => [], 'pos' => 0, 'neg' => 0, 'other' => 0, 'nd' => 0, 'group' => 0, 'tats' => []];

        $dates = lab_ll_all($link, "SELECT DISTINCT date FROM lab_results WHERE exam_id = ? AND date BETWEEN ? AND ? ORDER BY date ASC", 'iss', [$examId, $from, $to]);

        foreach ($dates as $d) {
            $day = (string) $d['date'];
            $rows = lab_ll_all($link, "SELECT lr.client_id, lr.date, lr.time AS resulted_at, lr.pos_neg_result, lr.comment, lr.lab_tech, lr.test_id,
                        p.beneficiary, p.sex, p.age, p.tel, p.sector, p.cellule, p.village, i.insurance
                    FROM lab_results lr
                    JOIN patients p ON p.patient_id = lr.client_id
                    LEFT JOIN insurance_patients ip ON p.insurance_id = ip.id
                    LEFT JOIN insurances i ON ip.insu_id = i.id
                    WHERE lr.exam_id = ? AND lr.date = ?
                    ORDER BY lr.time ASC, p.beneficiary ASC", 'is', [$examId, $day]);

            $out = [];
            foreach ($rows as $r) {
                $clientId = (int) $r['client_id'];

                // The order that produced this result (same exam, same day) -> time + clinician.
                $order = lab_ll_one($link, "SELECT time, user FROM orders WHERE client_id = ? AND item = ? AND date = ? AND type = 'laboratoire' ORDER BY time ASC LIMIT 1", 'iis', [$clientId, $examId, $day]);

                // Complaint recorded at consultation (same source as the legacy helper).
                $plaints = lab_ll_all($link, "SELECT DISTINCT comment FROM evaluations_old WHERE indicator_id = 9 AND date = ? AND client_id = ? ORDER BY comment DESC", 'si', [$day, $clientId]);
                $plaint = implode(' · ', array_filter(array_map(function ($p) { return trim((string) $p['comment']); }, $plaints)));

                $code = (string) $r['pos_neg_result'];
                $comment = trim((string) $r['comment']);
                if ($code === '1')      { $kind = 'pos';   $label = 'Positif'; }
                elseif ($code === '3')  { $kind = 'neg';   $label = 'Negatif'; }
                elseif ($code === '4')  { $kind = 'nd';    $label = 'Not done'; }
                elseif (preg_match('/^(A|B|AB|O)[+-]$/', $code)) { $kind = 'group'; $label = $code; }
                elseif ($code === '2')  { $kind = 'other'; $label = $comment !== '' ? $comment : 'Others'; }
                else                    { $kind = 'other'; $label = $comment !== '' ? $comment : ($code !== '' ? $code : '-'); }

                $sec = $sectorOf($r['sector']);
                $orderedAt = $order ? (string) $order['time'] : '';
                $tat = lab_ll_tat($orderedAt, (string) $r['resulted_at']);

                $out[] = [
                    'name'         => (string) $r['beneficiary'],
                    'code'         => $clientId,
                    'sex'          => ((string) $r['sex'] === '1' || strtoupper((string) $r['sex']) === 'M') ? 'M' : 'F',
                    'age'          => lab_ll_age($r['age']),
                    'insurance'    => (string) ($r['insurance'] ?? ''),
                    'district'     => (string) $sec['district'],
                    'sector'       => (string) $sec['sector'],
                    'cell'         => $cellOf($r['cellule']),
                    'village'      => $villageOf($r['village']),
                    'tel'          => (string) $r['tel'],
                    'plaint'       => $plaint,
                    'ordered_at'   => $orderedAt,
                    'resulted_at'  => (string) $r['resulted_at'],
                    'tat_min'      => $tat,
                    'result_code'  => $code,
                    'result_label' => $label,
                    'result_kind'  => $kind,
                    'comment'      => $comment,
                    'lab_tech'     => $userOf($r['lab_tech']),
                    'clinician'    => $order ? $userOf($order['user']) : '',
                ];

                $sum['results']++;
                $sum['patients'][$clientId] = true;
                $sum[$kind]++;
                if ($tat !== null) $sum['tats'][] = $tat;
            }
            $days[] = ['date' => $day, 'rows' => $out];
        }

        sort($sum['tats']);
        $n = count($sum['tats']);
        $median = $n ? ($n % 2 ? $sum['tats'][intdiv($n, 2)] : (int) round(($sum['tats'][$n / 2 - 1] + $sum['tats'][$n / 2]) / 2)) : null;
        $conclusive = $sum['pos'] + $sum['neg'];

        return [
            'days' => $days,
            'summary' => [
                'results'    => $sum['results'],
                'patients'   => count($sum['patients']),
                'pos'        => $sum['pos'],
                'neg'        => $sum['neg'],
                'other'      => $sum['other'] + $sum['group'],
                'nd'         => $sum['nd'],
                'positivity' => $conclusive ? (int) round($sum['pos'] / $conclusive * 100) : null,
                'tat_median' => $median,
                'tat_n'      => $n,
            ],
        ];
    }
}
