<?php
/* manager/ncds_record.php - NCDs records (25 Nov 2026: the original page, organised on the Manager shell).
   Same form (Service, From, To, OK, Download PDF, Download Excel) and the same columns, in the same order:
   No · CID · Beneficiary · Sex · D.O.B · Age · Telephone · ID · Z/HZ/HD · Insurance · ID · Date · Service ·
   Poids · Taille · Tension · Oxygen · Consultant (+ the other vital signs: temperature, pulse, respiration,
   BMI, MUAC, glucose, pain).  Same rule: patients aged 35+ (12783.8 days) with an
   order in the period, one row per patient, day and service.
   Fixes only: Poids/Taille/Tension/Oxygen are read from `vital_sign` (what triage writes today; the old
   `evaluations_old` table is no longer written, so every cell said NO POIDS...); the header columns were
   shifted against the data (ID / Z/HZ/HD); dates were pasted into SQL; 5-6 queries per row; the Download
   buttons did nothing; the login redirect pointed to manager/login.php. */
session_start();
if (empty($_SESSION['valid_user'])) {
    header('Location: ../login.php');
    exit;
}
require '../link.php';   // $link (mysqli)
require __DIR__ . '/sections/shell.php';
mysqli_report(MYSQLI_REPORT_OFF);

$h = function ($s) { return htmlspecialchars((string) $s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); };
$valid = function ($d) { return is_string($d) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $d); };
$p1 = $valid($_GET['p1'] ?? null) ? $_GET['p1'] : date('Y-m-d');
$p2 = $valid($_GET['p2'] ?? null) ? $_GET['p2'] : date('Y-m-d');
if ($p1 > $p2) { [$p1, $p2] = [$p2, $p1]; }
$color = (string) ($_GET['color'] ?? '');
$ran = $color === 'opd';

$facilityName = '';
if ($r = mysqli_query($link, 'SELECT hc FROM address LIMIT 1')) {
    $hc = (string) (mysqli_fetch_row($r)[0] ?? '');
    if (trim($hc) !== '') $facilityName = trim($hc) . ' Health Center';
}

$rows = []; $err = '';
if ($ran) {
    $sql = "SELECT o.client_id, o.date, o.service, s.service AS service_name,
                   p.beneficiary, p.sex, p.age, p.tel, p.insurance_code, p.famille, p.department_aff, i.insurance,
                   MAX(CASE WHEN vs.vital_id = 3  THEN vs.value END) AS poids,
                   MAX(CASE WHEN vs.vital_id = 2  THEN vs.value END) AS taille,
                   MAX(CASE WHEN vs.vital_id = 11 THEN vs.value END) AS sbp,
                   MAX(CASE WHEN vs.vital_id = 12 THEN vs.value END) AS dbp,
                   MAX(CASE WHEN vs.vital_id = 20 THEN vs.value END) AS oxygen,
                   MAX(CASE WHEN vs.vital_id = 29 THEN vs.value END) AS temp,
                   MAX(CASE WHEN vs.vital_id = 30 THEN vs.value END) AS pulse,
                   MAX(CASE WHEN vs.vital_id = 5  THEN vs.value END) AS resp,
                   MAX(CASE WHEN vs.vital_id = 27 THEN vs.value END) AS muac,
                   MAX(CASE WHEN vs.vital_id = 13 THEN vs.value END) AS glucose,
                   MAX(CASE WHEN vs.vital_id = 28 THEN vs.value END) AS pain,
                   GROUP_CONCAT(DISTINCT u.username SEPARATOR ', ') AS consultant
              FROM (SELECT DISTINCT client_id, date, service FROM orders
                     WHERE date BETWEEN ? AND ? AND (deleted IS NULL OR deleted = 0)) o
              JOIN patients p ON p.patient_id = o.client_id
              LEFT JOIN insurance_patients ip ON ip.id = p.insurance_id
              LEFT JOIN insurances i ON i.id = ip.insu_id
              LEFT JOIN services s ON s.id = o.service
              LEFT JOIN vital_sign vs ON vs.patient_id = o.client_id AND vs.date = o.date AND vs.vital_id IN (2, 3, 5, 11, 12, 13, 20, 27, 28, 29, 30)
              LEFT JOIN users u ON u.id = vs.user_id
             WHERE DATEDIFF(o.date, p.age) >= 12783.8
             GROUP BY o.client_id, o.date, o.service
             ORDER BY o.date, o.client_id";
    $st = mysqli_prepare($link, $sql);
    if ($st) {
        mysqli_stmt_bind_param($st, 'ss', $p1, $p2);
        if (mysqli_stmt_execute($st)) {
            $res = mysqli_stmt_get_result($st);
            while ($res && ($row = mysqli_fetch_assoc($res))) $rows[] = $row;
        } else $err = mysqli_stmt_error($st);
    } else $err = mysqli_error($link);
    if ($err !== '') error_log('[manager/ncds_record] ' . $err);

    /* Vital signs are written in three places. vital_sign (above) is first; a value still missing is
       taken from the NCD clinic (HEARTS360: ncd_vitals, in this database) and then from the old forms
       (evaluations_old: 7 weight, 8 height, 45 blood pressure, 38 oxygen) - same patient, same day. */
    if ($rows) {
        $ids = array_values(array_unique(array_map('intval', array_column($rows, 'client_id'))));
        $in = implode(',', $ids);
        $extra = [];   // "client|date" => [field => value]
        $put = function ($cid, $d, $f, $v) use (&$extra) {
            if ($v === null || $v === '' || !is_numeric($v) || (float) $v <= 0) return;
            $k = (int) $cid . '|' . substr((string) $d, 0, 10);
            if (!isset($extra[$k][$f])) $extra[$k][$f] = (float) $v;
        };
        $q = mysqli_prepare($link, "SELECT p.medisoft_patient_id AS cid, DATE(v.measured_at) AS d, v.systolic_bp, v.diastolic_bp, v.pulse,
                                           v.temperature_c, v.weight_kg, v.height_cm, v.spo2, v.respiratory_rate, v.pain_score,
                                           COALESCE(v.rbs_mg_dl, v.fbs_mg_dl) AS glucose_mg
                                      FROM ncd_vitals v JOIN ncd_patients p ON p.id = v.patient_id
                                     WHERE p.medisoft_patient_id IN ($in) AND v.measured_at >= ? AND v.measured_at < DATE_ADD(?, INTERVAL 1 DAY)
                                       AND v.voided_at IS NULL
                                     ORDER BY v.measured_at DESC");
        if ($q && mysqli_stmt_bind_param($q, 'ss', $p1, $p2) && mysqli_stmt_execute($q) && ($res = mysqli_stmt_get_result($q))) {
            while ($v = mysqli_fetch_assoc($res)) {
                foreach (['systolic_bp' => 'sbp', 'diastolic_bp' => 'dbp', 'pulse' => 'pulse', 'temperature_c' => 'temp', 'weight_kg' => 'poids',
                          'height_cm' => 'taille', 'spo2' => 'oxygen', 'respiratory_rate' => 'resp', 'pain_score' => 'pain'] as $col => $f) {
                    $put($v['cid'], $v['d'], $f, $v[$col]);
                }
                if (is_numeric($v['glucose_mg']) && (float) $v['glucose_mg'] > 0) $put($v['cid'], $v['d'], 'glucose', round((float) $v['glucose_mg'] / 18, 1));   // mg/dl -> mmol/l
            }
        }
        $q = mysqli_prepare($link, "SELECT client_id, date, indicator_id, value, comment FROM evaluations_old
                                     WHERE client_id IN ($in) AND date BETWEEN ? AND ? AND indicator_id IN (7, 8, 38, 45)");
        if ($q && mysqli_stmt_bind_param($q, 'ss', $p1, $p2) && mysqli_stmt_execute($q) && ($res = mysqli_stmt_get_result($q))) {
            while ($v = mysqli_fetch_assoc($res)) {
                $f = [7 => 'poids', 8 => 'taille', 38 => 'oxygen'][(int) $v['indicator_id']] ?? null;
                if ($f) { $put($v['client_id'], $v['date'], $f, $v['value']); continue; }
                if (preg_match('#(\d{2,3})\s*/\s*(\d{2,3})#', (string) ($v['comment'] ?: $v['value']), $m)) {   // "120/80"
                    $put($v['client_id'], $v['date'], 'sbp', $m[1]); $put($v['client_id'], $v['date'], 'dbp', $m[2]);
                }
            }
        }
        foreach ($rows as &$row) {
            foreach ($extra[(int) $row['client_id'] . '|' . $row['date']] ?? [] as $f => $v) {
                if (!is_numeric($row[$f] ?? null) || (float) $row[$f] <= 0) $row[$f] = $v;
            }
        }
        unset($row);
    }
}
$fmtD = function ($d) { return date('d/m/Y', strtotime($d)); };
$num = function ($v) { return ($v === null || !is_numeric($v) || (float) $v <= 0) ? null : (fmod((float) $v, 1) == 0 ? (int) $v : round((float) $v, 1)); };

ms_shell_open([
    'title'    => 'NCDs records',
    'active'   => 'ncds_record.php',
    'facility' => $facilityName,
    'css'      => ['assets/css/weekly.css', 'assets/css/hmis.css'],
]);
?>
            <section class="page" id="reportArea">

                <div class="page-header no-print">
                    <div class="page-title">
                        <h1>NCDs records</h1>
                        <p>Patients aged 35 and over seen in the period<?= $facilityName !== '' ? ' · ' . $h($facilityName) : '' ?></p>
                    </div>
                </div>

                <div class="ncd-forms no-print">
                    <form class="period-bar" method="get" action="ncds_record.php" autocomplete="off">
                        <span class="bar-title">Period</span>
                        <div class="date-wrap">
                            <span class="date-label">Service</span>
                            <select name="color" class="hmis-month" required>
                                <option value="">Select Service...</option>
                                <option value="opd"<?= $ran ? ' selected' : '' ?>>NCDS</option>
                            </select>
                            <span class="date-label">From</span>
                            <input type="date" name="p1" value="<?= $h($p1) ?>">
                            <span class="date-label">To</span>
                            <input type="date" name="p2" value="<?= $h($p2) ?>">
                        </div>
                        <button type="submit" class="btn btn-primary small">OK</button>
                    </form>
                    <div class="period-bar">
                        <span class="bar-title">File Download</span>
                        <button class="btn small" id="btnPdf" type="button"<?= $rows ? '' : ' disabled' ?>><span class="h-icon" data-icon="print"></span> Download PDF</button>
                        <button class="btn small" id="btnExcel" type="button"<?= $rows ? '' : ' disabled' ?>><span class="h-icon" data-icon="download"></span> Download Excel</button>
                    </div>
                </div>

<?php if ($err !== ''): ?>
                <div class="alert-box warn no-print" role="alert">The records could not be loaded. The details are in the PHP error log.</div>
<?php endif; ?>

                <div class="panel report">
                    <div class="panel-header">
                        <div>
                            <h2>NCDs records</h2>
                            <div class="sub"><?= $ran ? 'From ' . $h($fmtD($p1)) . ' to ' . $h($fmtD($p2)) . ' · ' . count($rows) . ' record' . (count($rows) === 1 ? '' : 's') : 'Select the service and the period, then OK' ?></div>
                        </div>
                    </div>
                    <div class="panel-body">
                        <div class="hmis-sheet hmis-ind-sheet lab-sheet ncd-sheet">
                            <table id="ncdTbl">
                                <thead>
<?php if ($ran): ?>
                                    <tr><th colspan="25" class="c-period">From <?= $h($p1) ?> To <?= $h($p2) ?></th></tr>
<?php endif; ?>
                                    <tr>
                                        <th class="c-n">No</th><th>CID</th><th>Beneficiary</th><th>Sex</th><th>D.O.B</th><th>Age</th><th>Telephone</th>
                                        <th>ID</th><th>Z/HZ/HD</th><th>Insurance</th><th>ID</th><th>Date</th><th>Service</th>
                                        <th>Poids</th><th>Taille</th><th>Tension</th><th>Oxygen</th>
                                        <th>Temp.</th><th>Pulse</th><th>Resp.</th><th>BMI</th><th>MUAC</th><th>Glucose</th><th>Pain</th><th>Consultant</th>
                                    </tr>
                                </thead>
                                <tbody>
<?php if (!$ran): ?>
                                    <tr><td colspan="25" class="hmis-empty">Select the service and the period, then OK.</td></tr>
<?php elseif (!$rows): ?>
                                    <tr><td colspan="25" class="hmis-empty">No records in this period.</td></tr>
<?php endif;
$i = 0;
foreach ($rows as $row):
    $i++;
    $dob = substr((string) $row['age'], 0, 10);
    $age = '';
    if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $dob)) {
        $d = date_diff(date_create($dob), date_create($row['date']));
        $age = $d->y > 0 ? $d->y . ' Years' : ($d->m > 0 ? $d->m . ' Months' : $d->d . ' Days');
    }
    $zone = ($row['insurance'] ?? '') === 'MUSA' ? (string) $row['department_aff'] : 'Z';
    $missing = function ($label) { return '<span class="res res-miss">NO ' . $label . '</span>'; };
    $po = $num($row['poids']); $ta = $num($row['taille']); $ox = $num($row['oxygen']);
    $te = ($num($row['sbp']) && $num($row['dbp'])) ? (int) $row['sbp'] . '/' . (int) $row['dbp'] : null; ?>
                                    <tr>
                                        <td class="c-n"><?= $i ?></td>
                                        <td class="c-code"><?= $h($row['client_id']) ?></td>
                                        <td><?= $h($row['beneficiary']) ?></td>
                                        <td><?= (int) $row['sex'] === 1 ? 'M' : ((int) $row['sex'] === 2 ? 'F' : '') ?></td>
                                        <td><?= $h($dob) ?></td>
                                        <td><?= $h($age) ?></td>
                                        <td><?= $h($row['tel']) ?></td>
                                        <td><?= $h($row['insurance_code']) ?></td>
                                        <td><?= $h($zone) ?></td>
                                        <td><?= $h($row['insurance']) ?></td>
                                        <td><?= $h($row['famille']) ?></td>
                                        <td><?= $h($row['date']) ?></td>
                                        <td><?= $h($row['service_name'] ?? $row['service']) ?></td>
                                        <td><?= $po !== null ? $h($po) : $missing('POIDS') ?></td>
                                        <td><?= $ta !== null ? $h($ta) : $missing('TAILLE') ?></td>
                                        <td><?= $te !== null ? $h($te) : $missing('TENSION') ?></td>
                                        <td><?= $ox !== null ? $h($ox) : $missing('Oxygen') ?></td>
<?php $bmi = ($po !== null && $ta !== null && $ta > 50) ? round($po / pow($ta / 100, 2), 1) : null;
      foreach ([[$num($row['temp'] ?? null), ' °C'], [$num($row['pulse'] ?? null), ''], [$num($row['resp'] ?? null), ''], [$bmi, ''],
                [$num($row['muac'] ?? null), ''], [$num($row['glucose'] ?? null), ''], [$num($row['pain'] ?? null), '/10']] as [$val, $unit]): ?>
                                        <td><?= $val !== null ? $h($val . $unit) : '<span class="na">–</span>' ?></td>
<?php endforeach; ?>
                                        <td><?= $h($row['consultant']) ?></td>
                                    </tr>
<?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </section>
<?php ms_shell_close(); ?>
    <script>
    (function () {
        'use strict';
        var tbl = document.getElementById('ncdTbl');
        document.getElementById('btnPdf').addEventListener('click', function () { window.print(); });   // "Save as PDF" in the print dialog
        document.getElementById('btnExcel').addEventListener('click', function () {
            var html = '<html><head><meta charset="utf-8"></head><body><h3>' + <?= json_encode('NCDs records - ' . $p1 . ' to ' . $p2 . ($facilityName !== '' ? ' - ' . $facilityName : ''), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?> + '</h3>' + tbl.outerHTML + '</body></html>';
            var a = document.createElement('a');
            a.href = URL.createObjectURL(new Blob(['﻿' + html], { type: 'application/vnd.ms-excel' }));
            a.download = 'NCDs_records_' + <?= json_encode($p1 . '_' . $p2) ?> + '.xls';
            document.body.appendChild(a); a.click(); a.remove();
        });
    })();
    </script>
</body>

</html>
