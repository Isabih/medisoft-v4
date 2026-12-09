<?php
require __DIR__ . '/../includes/bootstrap.php';require_once __DIR__ . '/../link.php';


/**
 * GET api/medisoft-waiting-list.php?date=YYYY-MM-DD
 *
 * Returns clients sent from Medisoft to NCD service (service_id=10), ordered
 * by arrival time (oldest first). Designed to mirror the triage-consult queue.
 */
safe_endpoint(function (): void {
    require_method(['GET']);

    $date = query_param('date', date('Y-m-d'));
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $date)) {
        json_error('Invalid date format. Expected YYYY-MM-DD', 422);
    }

    $m = null;
    try {




        $m = @mysqli_connect(DB_HOST, DB_USER, DB_PASS);
        if ($m) {
            mysqli_select_db($m, MEDISOFT_DB);
        }
    } catch (Exception $e) {}
    if (!$m) {
        json_error('Could not connect to Medisoft DB', 503);
    }
    mysqli_query($m, 'SET NAMES utf8mb4');

    $hasColumn = function (string $table, string $col) use ($m): bool {
        $t = mysqli_real_escape_string($m, $table);
        $c = mysqli_real_escape_string($m, $col);
        $q = mysqli_query($m, "SHOW COLUMNS FROM `$t` LIKE '$c'");
        return (bool) ($q && mysqli_num_rows($q) > 0);
    };

    // Find the most likely arrival time column available in clientts.
    $arrivalCol = null;
    $cand = ['arrival_time', 'time', 'checkin_time', 'heure', 'created_at', 'datetime', 'date_time'];
    $cRes = mysqli_query($m, 'SHOW COLUMNS FROM clientts');
    $cols = [];
    while ($cRes && ($r = mysqli_fetch_assoc($cRes))) {
        $cols[] = strtolower((string) ($r['Field'] ?? ''));
    }
    foreach ($cand as $c) {
        if (in_array(strtolower($c), $cols, true)) { $arrivalCol = $c; break; }
    }

    $dateEsc = mysqli_real_escape_string($m, $date);
    $timeExpr = $arrivalCol ? ('c.`' . $arrivalCol . '`') : "'08:00:00'";

    $nameExpr = "COALESCE(NULLIF(TRIM(p.beneficiary),''), NULLIF(TRIM(CONCAT_WS(' ', p.family_name, p.given_name)),''), 'Unknown Patient')";
    if ($hasColumn('patients', 'names')) {
        $nameExpr = "COALESCE(NULLIF(TRIM(p.beneficiary),''), NULLIF(TRIM(p.names),''), NULLIF(TRIM(CONCAT_WS(' ', p.family_name, p.given_name)),''), 'Unknown Patient')";
    }
    $phoneExpr = $hasColumn('patients', 'phone')
        ? "COALESCE(NULLIF(TRIM(p.tel),''), NULLIF(TRIM(p.telephone),''), NULLIF(TRIM(p.phone),''), NULL)"
        : "COALESCE(NULLIF(TRIM(p.tel),''), NULL)";

    $sql = "SELECT
              c.client_id AS medisoft_client_id,
              c.date AS visit_date,
              $timeExpr AS arrival_time,
              $nameExpr AS full_name,
              $phoneExpr AS phone
            FROM clientts c
            LEFT JOIN patients p ON p.patient_id = c.client_id
            WHERE c.date = '$dateEsc'
              AND c.service_id = 10
                            AND (c.deleted IS NULL OR c.deleted = 0)
            ORDER BY
                            CASE WHEN $timeExpr IS NULL THEN 1 ELSE 0 END,
              $timeExpr ASC,
              c.client_id ASC";

    $res = mysqli_query($m, $sql);
    $rows = [];
    while ($res && ($r = mysqli_fetch_assoc($res))) {
        $name = trim((string) ($r['full_name'] ?? ''));
        if ($name === '') $name = 'Unknown Patient';

        $phone = trim((string) ($r['phone'] ?? ''));

        $rows[] = [
            'medisoft_client_id' => (int) $r['medisoft_client_id'],
            'full_name' => $name,
            'phone' => $phone ?: null,
            'arrival_time' => ($r['arrival_time'] !== null && $r['arrival_time'] !== '') ? (string) $r['arrival_time'] : null,
            'visit_date' => (string) ($r['visit_date'] ?? $date),
        ];
    }

    json_response(['ok' => true, 'date' => $date, 'data' => $rows]);
}, 'medisoft-waiting-list');
