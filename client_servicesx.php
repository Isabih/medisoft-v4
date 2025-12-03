<?php

error_reporting(E_ERROR | E_PARSE);
session_start();
ini_set('memory_limit', '500M');
ini_set('max_execution_time', 0);

// idle logout
$idletime = 900;
if (isset($_SESSION['timeout'])) {
    $session_life = time() - $_SESSION['timeout'];
    if ($session_life > $idletime) {
        header("Location: logout.php");
        exit;
    }
}
$_SESSION['timeout'] = time();

// Include DB link (expects $link = mysqli_connect(...))
include(__DIR__ . '/link.php');

// ---- helper functions ----
function safe_get($key, $default = '') {
    return isset($_REQUEST[$key]) ? trim($_REQUEST[$key]) : $default;
}
function valid_date($d) {
    if (empty($d)) return false;
    $t = strtotime($d);
    return $t ? date('Y-m-d', $t) : false;
}
function esc($link, $v) {
    return mysqli_real_escape_string($link, $v);
}
function h($s) {
    return htmlspecialchars($s, ENT_QUOTES, 'UTF-8');
}

// Sanitize inputs
$id   = (int) safe_get('id', 0);
$insu = safe_get('insu', '');
$date = safe_get('date', '');

$service = 0;
$p1 = date('Y-m-d');
$p2 = date('Y-m-d');
$color = 'opd_only';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $service = isset($_POST['service']) ? (int) $_POST['service'] : 0;
    $p1 = valid_date($_POST['p1'] ?? '') ?: date('Y-m-d');
    $p2 = valid_date($_POST['p2'] ?? '') ?: date('Y-m-d');
    $color = isset($_POST['color']) ? esc($link, $_POST['color']) : 'opd_only';
} else {
    // allow defaults also to be filled from GET if desired
    $p1 = valid_date(safe_get('p1')) ?: $p1;
    $p2 = valid_date(safe_get('p2')) ?: $p2;
    $service = (int) safe_get('service', $service);
}

// Ensure p1 <= p2
if ($p1 > $p2) {
    $tmp = $p1; $p1 = $p2; $p2 = $tmp;
}

// used later in queries (escaped)
$esc_p1 = esc($link, $p1);
$esc_p2 = esc($link, $p2);
$esc_service = (int)$service; // integer safe
$esc_insu = esc($link, $insu);

$meds_sql = "
 SELECT o.client_id, o.date AS ord_date,
   GROUP_CONCAT(DISTINCT CONCAT(p.description,' (Qtty = ',o.quantity,')') SEPARATOR '|||') AS meds
 FROM orders o
 LEFT JOIN products p ON o.item = p.prod_id AND o.type = 'med'
 WHERE o.date BETWEEN '$esc_p1' AND '$esc_p2'
 GROUP BY o.client_id, o.date
";
$meds_map = [];
if ($res = mysqli_query($link, $meds_sql)) {
    while ($r = mysqli_fetch_assoc($res)) {
        $key = $r['client_id'] . '|' . $r['ord_date'];
        $meds_map[$key] = $r['meds'];
    }
} else {
    error_log('reports_musa.php meds_sql error: ' . mysqli_error($link));
}

// 2) diagnostics (diag_client -> diags)
$diags_sql = "
 SELECT dc.client_id, dc.date AS dc_date,
  GROUP_CONCAT(DISTINCT di.english SEPARATOR '|||') AS diags
 FROM diag_client dc
 LEFT JOIN diags di ON dc.diag_id = di.id
 WHERE dc.date BETWEEN '$esc_p1' AND '$esc_p2'
 GROUP BY dc.client_id, dc.date
";
$diags_map = [];
if ($res = mysqli_query($link, $diags_sql)) {
    while ($r = mysqli_fetch_assoc($res)) {
        $key = $r['client_id'] . '|' . $r['dc_date'];
        $diags_map[$key] = $r['diags'];
    }
} else {
    error_log('reports_musa.php diags_sql error: ' . mysqli_error($link));
}

// 3) complaints (evaluations_old.indicator_id = 9 -> plaintes)
$compl_sql = "
 SELECT e.client_id, e.date AS e_date,
  GROUP_CONCAT(DISTINCT p.plainte SEPARATOR '|||') AS complaints
 FROM evaluations_old e
 LEFT JOIN plaintes p ON e.value = p.id AND e.indicator_id = 9
 WHERE e.date BETWEEN '$esc_p1' AND '$esc_p2' AND e.indicator_id = 9
 GROUP BY e.client_id, e.date
";
$compl_map = [];
if ($res = mysqli_query($link, $compl_sql)) {
    while ($r = mysqli_fetch_assoc($res)) {
        $key = $r['client_id'] . '|' . $r['e_date'];
        $compl_map[$key] = $r['complaints'];
    }
} else {
    error_log('reports_musa.php compl_sql error: ' . mysqli_error($link));
}

// 4) acts / exams (orders.type = 'laboratoire' join acts)
$acts_sql = "
 SELECT o.client_id, o.date AS o_date,
  GROUP_CONCAT(DISTINCT a.act SEPARATOR '|||') AS acts_list
 FROM orders o
 LEFT JOIN acts a ON o.item = a.act_id AND o.type = 'laboratoire'
 WHERE o.date BETWEEN '$esc_p1' AND '$esc_p2'
 GROUP BY o.client_id, o.date
";
$acts_map = [];
if ($res = mysqli_query($link, $acts_sql)) {
    while ($r = mysqli_fetch_assoc($res)) {
        $key = $r['client_id'] . '|' . $r['o_date'];
        $acts_map[$key] = $r['acts_list'];
    }
} else {
    error_log('reports_musa.php acts_sql error: ' . mysqli_error($link));
}

// 5) lab results (lab_results)
$lab_sql = "
 SELECT exam_id, client_id, date,
  GROUP_CONCAT(CONCAT(COALESCE(pos_neg_result,''),':',COALESCE(comment,'')) SEPARATOR '|||') AS labinfo
 FROM lab_results
 WHERE date BETWEEN '$esc_p1' AND '$esc_p2'
 GROUP BY exam_id, client_id, date
";
$lab_map = []; // keyed by client|date -> string of results if needed
if ($res = mysqli_query($link, $lab_sql)) {
    while ($r = mysqli_fetch_assoc($res)) {
        $key = $r['client_id'] . '|' . $r['date'];
        // We store raw labinfo; we'll display "No results" if acts exist but no lab info
        if (!isset($lab_map[$key])) $lab_map[$key] = [];
        $lab_map[$key][] = $r['labinfo'];
    }
} else {
    error_log('reports_musa.php lab_sql error: ' . mysqli_error($link));
}

// 6) temperature: evaluations_old.indicator_id = 37 OR vital_sign vital_id = 29
$temp_sql = "
 SELECT e.client_id, e.date AS e_date, GROUP_CONCAT(DISTINCT e.value SEPARATOR '|||') AS temps
 FROM evaluations_old e
 WHERE e.indicator_id = 37 AND e.date BETWEEN '$esc_p1' AND '$esc_p2'
 GROUP BY e.client_id, e.date
";
$temp_map = [];
if ($res = mysqli_query($link, $temp_sql)) {
    while ($r = mysqli_fetch_assoc($res)) {
        $key = $r['client_id'] . '|' . $r['e_date'];
        $temp_map[$key] = $r['temps'];
    }
} else {
    error_log('reports_musa.php temp_sql error: ' . mysqli_error($link));
}
// also check vital_sign for fallback
$temp_vs_sql = "
 SELECT vs.patient_id, vs.date, GROUP_CONCAT(DISTINCT vs.value SEPARATOR '|||') AS temps_vs
 FROM vital_sign vs
 WHERE vs.vital_id = 29 AND vs.date BETWEEN '$esc_p1' AND '$esc_p2'
 GROUP BY vs.patient_id, vs.date
";
if ($res = mysqli_query($link, $temp_vs_sql)) {
    while ($r = mysqli_fetch_assoc($res)) {
        $key = $r['patient_id'] . '|' . $r['date'];
        if (!isset($temp_map[$key])) $temp_map[$key] = $r['temps_vs'];
    }
} else {
    error_log('reports_musa.php temp_vs_sql error: ' . mysqli_error($link));
}



$main_sql = "
 SELECT DISTINCT o.client_id, o.date AS datex, o.service, p.beneficiary, p.sex, p.age AS dob,
   p.department_aff, p.village AS village_id, p.insurance_id, ip.insu_id, i.insurance AS insurance_name,
   p.section AS sector_id
 FROM orders o
 JOIN patients p ON o.client_id = p.patient_id
 LEFT JOIN insurance_patients ip ON p.insurance_id = ip.id
 LEFT JOIN insurances i ON ip.insu_id = i.id
 WHERE o.date BETWEEN '$esc_p1' AND '$esc_p2'
";
if ($esc_service) {
    $main_sql .= " AND o.service = $esc_service ";
}
$main_sql .= " ORDER BY o.date, o.client_id";

// execute main query
$main_res = mysqli_query($link, $main_sql);
if (!$main_res) {
    error_log('reports_musa.php main_sql error: ' . mysqli_error($link));
    echo '<div class="alert alert-danger">Unable to load consultations. Contact admin.</div>';
    // stop further rendering
    exit;
}

// ---- helper caches to avoid repeated queries ----
$sector_cache = []; // sector_id => ['sector'=>..., 'district'=>...]
$village_cache = []; // village_id => ['village'=>..., 'cell'=>...]

// function to get sector/district
function get_sector_district($link, $sector_id, &$cache) {
    $sid = (int)$sector_id;
    if (isset($cache[$sid])) return $cache[$sid];
    $sql = "SELECT sc.sector, dc.district
            FROM sectors_client sc
            JOIN districts_client dc ON sc.district_id = dc.district_id
            WHERE sc.sector_id = $sid
            LIMIT 1";
    $res = mysqli_query($link, $sql);
    $out = ['sector'=>'', 'district'=>''];
    if ($res && mysqli_num_rows($res) > 0) {
        $r = mysqli_fetch_assoc($res);
        $out['sector'] = $r['sector'];
        $out['district'] = $r['district'];
    }
    $cache[$sid] = $out;
    return $out;
}

// function to get village and cell
function get_village_cell($link, $village_id, &$cache) {
    $vid = (int)$village_id;
    if (isset($cache[$vid])) return $cache[$vid];
    $out = ['village'=>'', 'cell'=>''];
    $sql = "SELECT v.village, c.cell 
            FROM villages v
            LEFT JOIN cells_client c ON v.cell_id = c.cell_id
            WHERE v.village_id = $vid
            LIMIT 1";
    $res = mysqli_query($link, $sql);
    if ($res && mysqli_num_rows($res) > 0) {
        $r = mysqli_fetch_assoc($res);
        $out['village'] = $r['village'];
        $out['cell'] = $r['cell'];
    }
    $cache[$vid] = $out;
    return $out;
}

// mapping service id to label (kept from your original)
function service_label($id) {
    switch ((int)$id) {
        case 1: return 'OPD ADULTS';
        case 2: return 'CPN';
        case 3: return 'OPTHALMOLOGY';
        case 4: return 'PF';
        case 5: return 'Maternity';
        case 6: return 'ARV';
        case 7: return 'OPD KIDS';
        case 8: return 'SURGERY';
        case 9: return 'DENTISTRY';
        case 10: return 'NCDs';
        case 11: return 'MENTAL HEALTH';
        case 12: return 'BABYL';
        case 13: return 'EMERGENCY';
        case 14: return 'ECHOGRAPHY';
        case 15: return 'PHYSIOTHERAPY';
        default: return '';
    }
}

// ---- Output HTML (preserve your layout and styles) ----
?>
<!DOCTYPE html>
<html xmlns="http://www.w3.org/1999/xhtml">
<head>
    <meta http-equiv="refresh" content="">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link href="bootstrap/css/jquery.dataTables.min.css">
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
    <title>Diagnostic par utilisateur</title>
    <link href="dist/css/style.min.css" rel="stylesheet">
    <link href="bootstrap/css/bootstrap.min.css" rel="stylesheet">
    <style>
    .button {
        border: hidden;
        display: inline-block;
        border-radius: 4px;
        background-color: #096;
        color: #FFFFFF;
        text-align: center;
        font-size: 16px;
        padding: 10px;
        width: auto;
        transition: all 0.5s;
        cursor: pointer;
        margin: 2px;
    }
    .button span { cursor: pointer; display: inline-block; position: relative; transition: 0.5s; }
    .button span:after { content: 'OK'; position: absolute; opacity: 0; top: 0; right: -20px; transition: 0.5s; }
    .button:hover span:after { opacity: 1; right: 0; }
    input, select { border: 1px solid #069; height: 22px; padding-left: 30px; font-size: 16px; }
    tr:hover { border: 1px thin #BDF; }
    .incomplete { background-color: #ffe6e6; }
    .complete { background-color: #e9ffe9; }
    .no-temp { background-color: #f80; color: #fff; padding:2px 4px; border-radius:3px; font-weight:bold; }
    .no-plaint { background-color: #f80; color: #fff; padding:2px 4px; border-radius:3px; font-weight:bold; }
    </style>
</head>
<body>
<form action="client_servicesx.php" method="POST" target="_blank">
    <table bgcolor="#CCC">
        <tr>
            <td>
                <select class="form-control" style="width:150px;" name="service" required>
                    <option value="">Select Service...</option>
                    <option value="1" <?php if($service==1) echo 'selected'; ?>>OPD ADULTS</option>
                    <option value="2" <?php if($service==2) echo 'selected'; ?>>CPN</option>
                    <option value="3" <?php if($service==3) echo 'selected'; ?>>OPTHALMOLOGY</option>
                    <option value="4" <?php if($service==4) echo 'selected'; ?>>PF</option>
                    <option value="5" <?php if($service==5) echo 'selected'; ?>>MATERNITY</option>
                    <option value="6" <?php if($service==6) echo 'selected'; ?>>ARV</option>
                    <option value="8" <?php if($service==8) echo 'selected'; ?>>SURGERY</option>
                    <option value="9" <?php if($service==9) echo 'selected'; ?>>DENTISTRY</option>
                    <option value="10" <?php if($service==10) echo 'selected'; ?>>NCDs</option>
                    <option value="11" <?php if($service==11) echo 'selected'; ?>>MENTAL HEALTH</option>
                    <option value="12" <?php if($service==12) echo 'selected'; ?>>BABYL</option>
                    <option value="13" <?php if($service==13) echo 'selected'; ?>>EMERGENCY</option>
                    <option value="14" <?php if($service==14) echo 'selected'; ?>>ECHOGRAPHY</option>
                    <option value="15" <?php if($service==15) echo 'selected'; ?>>PHYSIOTHERAPY</option>
                </select>
            </td>
            <input type="hidden" value="<?php echo h($id); ?>" name="id" />
            <input type="hidden" value="<?php echo h($insu); ?>" name="insu" />
            <input type="hidden" value="<?php echo h($date); ?>" name="date" />
            <input type="hidden" value="<?php echo 'opd_only' ?>" name="color" />
            <td>&nbsp;Period:&nbsp;&nbsp;From</td>
            <td>
                <input type="date" size="7" value="<?php echo h($p1); ?>" name="p1">&nbsp;&nbsp;
                To<input type="date" size="7" value="<?php echo h($p2); ?>" name="p2">
            </td>
            <td><button class="button"><span>OK</span></button></td>
        </tr>
    </table>
</form>
<hr />
<div class="p-2" style="overflow-y: scroll;">
    <table width="99%" border="1" id="serviceTable" class="display" cellspacing="0" cellpadding="0">
        <thead>
            <tr bgcolor="#AAD5FF">
                <th colspan="25"><center>From <i><u><?php echo h($p1); ?></u></i>&nbsp; Au &nbsp;<i><u><?php echo h($p2); ?></u></i></center></th>
            </tr>
            <tr bgcolor="#CCCCCC">
                <th>No</th>
                <th>CLIENT ID</th>
                <th>BENEFICIARY</th>
                <th>DISTRICT</th>
                <th>SECTOR</th>
                <th>CELL</th>
                <th>VILLAGE</th>
                <th>SEX</th>
                <th>D.O.B</th>
                <th>AGE</th>
                <th>Z/HZ/HD</th>
                <th>Résultats outcome [A,H,R,C,D]</th>
                <th>INSURANCE</th>
                <th>DATE</th>
                <th>SERVICE</th>
                <th>TEMPERATURE</th>
                <th>COMPLAINTS</th>
                <th>DIAGNOSTICS</th>
                <th>MEDICINES</th>
                <th>EXAMS/RESULTS</th>
                <th>ACTS</th>
                <th>HISTORY OF FEVER</th>
                <th>New/Old Case</th>
                <th>CONSULTANT</th>
                <th>RECORDS</th>
                <th>COMPLETENESS</th>
            </tr>
        </thead>
        <tbody>
        <?php
        $i = 0;
        while ($rowmed = mysqli_fetch_assoc($main_res)) {
            $i++;
            $client = $rowmed['client_id'];
            $ben = $rowmed['beneficiary'];
            $serv = $rowmed['service'];
            $sector_id = $rowmed['sector_id'];
            $dob = $rowmed['dob']; // stored date-of-birth or date string depending on your schema
            $insur = $rowmed['insurance_name'] ?? '';
            $datex = $rowmed['datex'];
            $department_aff = $rowmed['department_aff'];
            $village_id = $rowmed['village_id'];
            $sex_raw = $rowmed['sex'];

            // Convert SEX
            if ($sex_raw === '1' || $sex_raw === 1) $sex = 'M';
            elseif ($sex_raw === '2' || $sex_raw === 2) $sex = 'F';
            else $sex = is_string($sex_raw) ? $sex_raw : '';

            // Age calculation (if dob is a date)
            $years = $months = $days = 0;
            if ($dob && strtotime($dob)) {
                $today = date('Y-m-d');
                $years = intval((strtotime($today) - strtotime($dob)) / (60*60*24*365));
                $months = intval((strtotime($today) - strtotime($dob)) / (60*60*24*30));
                $days = intval((strtotime($today) - strtotime($dob)) / (60*60*24));
            }

            // service label
            $service1 = service_label($serv);

            // village & cell
            $vc = get_village_cell($link, $village_id, $village_cache);
            $vil = $vc['village'];
            $cel = $vc['cell'];

            // sector & district
            $sd = get_sector_district($link, $sector_id, $sector_cache);
            $sector_name = $sd['sector'];
            $district_name = $sd['district'];

            // department / zone
            $department = ($esc_insu === 'MUSA') ? $department_aff : 'Z';

            // Complaints, Diagnostics, Medicines, Acts keys
            $key = $client . '|' . $datex;
            $complaints_raw = $compl_map[$key] ?? '';
            $diags_raw = $diags_map[$key] ?? '';
            $meds_raw = $meds_map[$key] ?? '';
            $acts_raw = $acts_map[$key] ?? '';
            $labs_raw = isset($lab_map[$key]) ? implode('|||', $lab_map[$key]) : '';
            $temp_raw = $temp_map[$key] ?? '';

            // Format lists for display (replace '|||' separator with <br>)
            $complaints_html = $complaints_raw ? str_replace('|||', '<br>- ', h($complaints_raw)) : '';
            if ($complaints_html) $complaints_html = '- ' . $complaints_html;
            $diags_html = $diags_raw ? str_replace('|||', '<br>- ', h($diags_raw)) : '';
            if ($diags_html) $diags_html = '- ' . $diags_html;
            $meds_html = $meds_raw ? str_replace('|||', '<br>- ', h($meds_raw)) : '';
            if ($meds_html) $meds_html = '- ' . $meds_html;
            $acts_html = $acts_raw ? str_replace('|||', '<br>- ', h($acts_raw)) : '';
            if ($acts_html) $acts_html = '- ' . $acts_html;

            // Temperature display
            $temp_display = '';
            if ($temp_raw) {
                $tmp_arr = explode('|||', $temp_raw);
                $temp_display = '';
                foreach ($tmp_arr as $t) {
                    $temp_display .= ' * ' . h($t) . '<br>';
                }
            } else {
                $temp_display = '<span class="no-temp">NO TEMPERATURE</span>';
            }

            // Exams / lab results: if acts exist but no lab results => show No results
            $exams_html = '';
            if ($acts_raw) {
                // we need to show acts and lab info. labs_raw may be empty
                $acts_items = explode('|||', $acts_raw);
                foreach ($acts_items as $act_item) {
                    $exams_html .= '- ' . h($act_item);
                    // lab results for this client/date exist?
                    if (!empty($labs_raw)) {
                        $exams_html .= ' (' . h($labs_raw) . ')';
                    } else {
                        $exams_html .= '(<span style="color:red">No results</span>)';
                    }
                    $exams_html .= '<br>';
                }
            }

            // HISTORY OF FEVER (indicator_id 35 -> YES, 36 -> NO)
            $history_fever = '';
            $hf_sql = "SELECT indicator_id FROM evaluations_old WHERE client_id = " . (int)$client . " AND date = '" . esc($link,$datex) . "' AND indicator_id IN (35,36)";
            $hf_res = mysqli_query($link, $hf_sql);
            if ($hf_res && mysqli_num_rows($hf_res) > 0) {
                while ($hf = mysqli_fetch_assoc($hf_res)) {
                    if ($hf['indicator_id'] == 35) $history_fever .= ' - YES<br>';
                    if ($hf['indicator_id'] == 36) $history_fever .= ' - NO<br>';
                }
            }

            // New/Old case (indicator_id 2 -> NC, 3 -> AC)
            $case_html = '';
            $case_sql = "SELECT indicator_id FROM evaluations_old WHERE client_id = " . (int)$client . " AND date = '" . esc($link,$datex) . "' AND indicator_id IN (2,3)";
            $case_res = mysqli_query($link, $case_sql);
            if ($case_res && mysqli_num_rows($case_res) > 0) {
                while ($cr = mysqli_fetch_assoc($case_res)) {
                    if ($cr['indicator_id'] == 2) $case_html .= ' - NC<br>';
                    if ($cr['indicator_id'] == 3) $case_html .= ' - AC<br>';
                }
            } else {
                $case_html = '<span style="background-color:#f80;color:#fff;padding:2px 4px;border-radius:3px;">NO CASE</span>';
            }

            // Outcomes (indicator_id 21..25)
            $outcome_html = '';
            $out_sql = "SELECT DISTINCT indicator_id FROM evaluations_old WHERE client_id = " . (int)$client . " AND date = '" . esc($link,$datex) . "' AND indicator_id IN (21,22,23,24,25)";
            $out_res = mysqli_query($link, $out_sql);
            if ($out_res && mysqli_num_rows($out_res) > 0) {
                while ($or = mysqli_fetch_assoc($out_res)) {
                    switch ($or['indicator_id']) {
                        case 21: $outcome_html .= 'A<br>'; break;
                        case 22: $outcome_html .= 'H<br>'; break;
                        case 23: $outcome_html .= 'R<br>'; break;
                        case 24: $outcome_html .= 'C<br>'; break;
                        case 25: $outcome_html .= 'D<br>'; break;
                    }
                }
            }

            // CONSULTANT: aggregated diag_client.user (distinct)
            $consultant_html = '';
            $cons_sql = "SELECT DISTINCT user FROM diag_client WHERE client_id = " . (int)$client . " AND date = '" . esc($link,$datex) . "' LIMIT 5";
            $cons_res = mysqli_query($link, $cons_sql);
            if ($cons_res && mysqli_num_rows($cons_res) > 0) {
                while ($cr = mysqli_fetch_assoc($cons_res)) {
                    $consultant_html .= ' - ' . h($cr['user']) . '<br>';
                }
            }

            // Check completeness: consider a consultation incomplete if any of these are missing:
            // beneficiary, service, complaints, diagnostics, medicines, outcome, consultant
            $is_complete = true;
            if (empty($ben) || empty($service1) || empty($complaints_raw) || empty($diags_raw) || empty($meds_raw) || empty($outcome_html) || empty($consultant_html)) {
                $is_complete = false;
            }

            // Row coloring
            $row_class = $is_complete ? 'complete' : 'incomplete';
            echo '<tr class="' . $row_class . '">';
            echo '<td style="padding-left:10px;">' . $i . '</td>';
            echo '<td style="padding-left:10px;">' . h($client) . '</td>';
            echo '<td style="padding-left:10px;">' . h($ben) . '</td>';
            echo '<td><b>' . h($district_name) . '</b></td>';
            echo '<td><b>' . h($sector_name) . '</b></td>';
            echo '<td>' . h($cel) . '</td>';
            echo '<td>' . h($vil) . '</td>';
            echo '<td>' . h($sex) . '</td>';
            echo '<td width="75">' . h($dob) . '</td>';
            // Age display
            if ($years != 0 && $months >= 12) {
                echo '<td>' . h($years) . ' Years</td>';
            } elseif ($months != 0 && $months < 12) {
                echo '<td>' . h($months) . ' Months</td>';
            } elseif ($days != 0 && $days <= 31 && $months == 0) {
                echo '<td>' . h($days) . ' Days</td>';
            } else {
                echo '<td>-</td>';
            }
            echo '<td>' . h($department) . '</td>';
            echo '<td>' . $outcome_html . '</td>';
            echo '<td>' . h($insur) . '</td>';
            echo '<td width="75">' . h($datex) . '</td>';
            echo '<td width="75">' . h($service1) . '</td>';
            echo '<td width="75">' . $temp_display . '</td>';
            echo '<td>' . ($complaints_html ?: '<span class="no-plaint">NO PLAINT</span>') . '</td>';
            echo '<td>' . ($diags_html ?: '') . '</td>';
            echo '<td>' . ($meds_html ?: '') . '</td>';
            echo '<td>' . ($exams_html ?: '') . '</td>';
            echo '<td>' . ($acts_html ?: '') . '</td>';
            echo '<td>' . ($history_fever ?: '') . '</td>';
            echo '<td>' . $case_html . '</td>';
            echo '<td>' . ($consultant_html ?: '') . '</td>';
            echo '<td><a href="histor.php?client=' . h($client) . '" target="_blank"><span class="badge badge-success" style="height:15px;padding-top:1px;">RECORDS</span></a></td>';
            echo '<td>' . ($is_complete ? '<span style="color:green;font-weight:bold">COMPLETE</span>' : '<span style="color:red;font-weight:bold">INCOMPLETE</span>') . '</td>';
            echo '</tr>';
        } // end while main_res
        ?>
        </tbody>
        <tr bgcolor="#CCCCCC">
            <th colspan="7">&nbsp;</th>
            <th colspan="0">
                <?php
                // stats using COUNT DISTINCT to avoid duplicates
                function counting_sex($link, $sex, $service, $p1, $p2) {
                    $cond_sex = ($sex === '') ? "1=1" : "patients.sex = '" . esc($link,$sex) . "'";
                    $sql = "SELECT COUNT(DISTINCT orders.client_id) AS cnt
                            FROM orders
                            JOIN patients ON orders.client_id = patients.patient_id
                            WHERE orders.service = " . (int)$service . "
                              AND orders.date BETWEEN '" . esc($link,$p1) . "' AND '" . esc($link,$p2) . "'
                              AND $cond_sex";
                    $res = mysqli_query($link, $sql);
                    if ($res) {
                        $r = mysqli_fetch_assoc($res);
                        return (int)$r['cnt'];
                    }
                    return 0;
                }
                function counting_zone($link, $zone, $service, $p1, $p2) {
                    if ($zone === '') {
                        $cond_zone = "1=1";
                    } else {
                        $cond_zone = "patients.department_aff = '" . esc($link,$zone) . "'";
                    }
                    $sql = "SELECT COUNT(DISTINCT orders.client_id) AS cnt
                            FROM orders
                            JOIN patients ON orders.client_id = patients.patient_id
                            WHERE orders.service = " . (int)$service . "
                              AND orders.date BETWEEN '" . esc($link,$p1) . "' AND '" . esc($link,$p2) . "'
                              AND $cond_zone";
                    $res = mysqli_query($link, $sql);
                    if ($res) {
                        $r = mysqli_fetch_assoc($res);
                        return (int)$r['cnt'];
                    }
                    return 0;
                }

                $m = counting_sex($link, '1', $service, $p1, $p2);
                $f = counting_sex($link, '2', $service, $p1, $p2);
                $nsex = counting_sex($link, '', $service, $p1, $p2);
                $z = counting_zone($link, 'Z', $service, $p1, $p2);
                $oz = counting_zone($link, '', $service, $p1, $p2);
                $hz = counting_zone($link, 'HZ', $service, $p1, $p2);
                $hd = counting_zone($link, 'HD', $service, $p1, $p2);
                ?>
            M:<?php echo $m; ?> <br> F:<?php echo $f; ?> <br> n-S:<?php echo $nsex; ?>
            </th>
            <th colspan="2">&nbsp;</th>
            <th colspan="">
                Z:<?php echo $z; ?> <br> HZ:<?php echo $hz; ?> <br> HD:<?php echo $hd; ?> <br> n-Z:<?php echo $oz; ?>
            </th>
            <th colspan="16">&nbsp;</th>
        </tr>
    </table>
</div>

<script src="js/jquery-3.6.0.min.js"></script>
<link href="bootstrap/css/jquery.dataTables.min.css">
<script>
$(document).ready(function() {
    $('#serviceTable').DataTable({
        "pageLength": 25,
        "lengthChange": false,
        "searching": true,
        "ordering": false,
        "info": true,
        "autoWidth": false
    });
});
</script>
</body>
</html>
