<?php
/* manager/hmis_malaria.php - 28 Nov 2026.
   HMIS form "IV. Malaria" (a-d) on an A4 sheet, under HMIS indicators in the Data Manager.
   Same criteria as the OPD HMIS form (care/hmis-form.php): a month or From / To dates, whole facility by default
   (consultation services only: ANC, family planning, maternity and reception visits left out) or one service,
   a visit = one patient on one day, age on the visit day, ticks OR diagnoses, referral from every record.

   Where each line comes from (all real Medisoft records):
     fever            diagnosis "All fever cases received" (16), temperature >= 37.5 at triage (vital 29),
                      complaint "fever / fievre" (vital 9 -> plaintes), PCIME fever tick, or a malaria case
     malaria case     a malaria diagnosis (simple 341-346, 443; severe 337-339, 425, 438) or a positive blood
                      smear / malaria RDT (result positive, or "PF / trophozoites" in the result comment)
     pregnancy        the diagnosis says so (342 / 346; post-partum 341 / 345); a generic malaria diagnosis or a
                      positive test counts "in pregnancy" when a pregnancy diagnosis was made the same day
     referred         visit outcome Referred, PCIME outcome referred, or a referral (RHIE type 2) that day
     treatment        the antimalarial on the visit's orders: AL (artemether-lumefantrine / Coartem),
                      DHAP (dihydroartemisinin-piperaquine), ASPY (artesunate-pyronaridine)
                      first line = no antimalarial in the 28 days before; second line = an antimalarial already
                      given in the 28 days before; suspected treatment failure on drug X = a malaria case 3-28 days
                      after X was given; confirmed = the same with a positive test that day
     CHW lines        not recorded in Medisoft (left blank) */
session_start();
if (empty($_SESSION['valid_user'])) {
    header('Location: ../login.php');
    exit;
}
include '../link2.php';
require __DIR__ . '/sections/shell.php';

$h = fn($s) => htmlspecialchars((string) $s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$month = (string) ($_GET['month'] ?? date('Y-m'));
if (!preg_match('/^\d{4}-\d{2}$/', $month)) $month = date('Y-m');
$isDay = fn($d) => is_string($d) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $d) && strtotime($d) !== false;
$from = $_GET['from'] ?? '';
$to = $_GET['to'] ?? '';
if (!$isDay($from) || !$isDay($to)) { $from = $month . '-01'; $to = date('Y-m-t', strtotime($from)); }
if ($from > $to) [$from, $to] = [$to, $from];
$next = date('Y-m-d', strtotime($to . ' +1 day'));
$look = date('Y-m-d', strtotime($from . ' -28 days'));
$isFullMonth = substr($from, 8) === '01' && $to === date('Y-m-t', strtotime($from));
$month = substr($from, 0, 7);
$periodLabel = $isFullMonth ? date('F Y', strtotime($from))
    : ($from === $to ? date('d M Y', strtotime($from)) : date('d M Y', strtotime($from)) . ' to ' . date('d M Y', strtotime($to)));
$service = (int) ($_GET['service'] ?? 0);

$R = [];   // line => ['u5' => n, 'o5' => n] or ['u5_m' ...]
$put = function (string $k, string $col) use (&$R) { $R[$k][$col] = ($R[$k][$col] ?? 0) + 1; };
$facility = '';
$services = [];
$visitsN = 0;
$error = '';
try {
    $db = (new Database())->connect();
    $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $rows = function (string $sql, array $p = []) use ($db) { $s = $db->prepare($sql); $s->execute($p); return $s->fetchAll(PDO::FETCH_ASSOC); };
    try { $facility = trim((string) $db->query("SELECT hc FROM address WHERE address_id = 1")->fetchColumn()); } catch (Throwable $e) {}
    foreach ($rows("SELECT id, service FROM services ORDER BY service") as $r) $services[(int) $r['id']] = (string) $r['service'];
    if ($service && !isset($services[$service])) $service = 0;

    /* visits in scope, with sex and age on the day */
    $svcSql = $service ? "c.service_id = :s"
        : "c.service_id NOT IN (SELECT s.id FROM services s WHERE UPPER(s.service) REGEXP '^(CPN|ANC|PF|RECEPTION)\$|ANTENAT|FAMILY PLANNING|MATERN|LABORATOR|PHARMAC|VACCIN')";
    $p = [':f' => $from, ':n' => $next];
    if ($service) $p[':s'] = $service;
    $visit = [];
    $noDob = 0;
    $addVisit = function (array $r) use (&$visit, &$noDob) {
        $dob = null;
        $a = trim((string) $r['age']);
        if (preg_match('/^(\d{4})-(\d{2})-(\d{2})/', $a, $m) && checkdate((int) $m[2], (int) $m[3], (int) $m[1])) $dob = "$m[1]-$m[2]-$m[3]";
        elseif (preg_match('/^(\d{2})-(\d{2})-(\d{4})/', $a, $m) && checkdate((int) $m[2], (int) $m[1], (int) $m[3])) $dob = "$m[3]-$m[2]-$m[1]";
        if ($dob === null || $dob > $r['d']) { $noDob++; return; }
        $years = (new DateTime($dob))->diff(new DateTime($r['d']))->y;
        $visit[$r['client_id'] . '|' . $r['d']] = ['c' => (int) $r['client_id'], 'd' => $r['d'], 'u5' => $years < 5, 'sex' => (int) $r['sex']];
    };
    foreach ($rows("SELECT DISTINCT c.client_id, DATE(c.`date`) AS d, p.sex, p.age
                      FROM clientts c JOIN patients p ON p.patient_id = c.client_id
                     WHERE c.`date` >= :f AND c.`date` < :n AND (c.deleted IS NULL OR c.deleted = 0) AND $svcSql", $p) as $r) $addVisit($r);
    /* any queue visit of the day (every service): a fever / malaria record on a day with no queue visit at all
       (diagnosis or lab result entered without the patient in a queue) is still an outpatient case */
    $anyVisit = [];
    foreach ($rows("SELECT DISTINCT client_id, DATE(`date`) d FROM clientts WHERE `date` >= :f AND `date` < :n AND (deleted IS NULL OR deleted = 0)", [':f' => $from, ':n' => $next]) as $r)
        $anyVisit[$r['client_id'] . '|' . $r['d']] = true;

    /* the records of those days */
    $by = function (string $sql, array $p) use ($rows) { $o = []; foreach ($rows($sql, $p) as $r) $o[$r['client_id'] . '|' . $r['d']][] = $r; return $o; };
    $pd = [':f' => $from, ':n' => $next];
    $dx = [];
    foreach ($rows("SELECT client_id, DATE(`date`) d, diag_id FROM diag_client WHERE `date` >= :f AND `date` < :n AND (deleted IS NULL OR deleted = 0)
                      AND diag_id IN (16, 337, 338, 339, 341, 342, 343, 344, 345, 346, 425, 438, 443, 305, 306, 537, 303, 141, 507)", $pd) as $r)
        $dx[$r['client_id'] . '|' . $r['d']][(int) $r['diag_id']] = true;
    $hot = [];
    foreach ($rows("SELECT patient_id client_id, DATE(`date`) d FROM vital_sign WHERE vital_id = 29 AND `date` >= :f AND `date` < :n AND CAST(`value` AS DECIMAL(5,1)) >= 37.5", $pd) as $r)
        $hot[$r['client_id'] . '|' . $r['d']] = true;
    try {
        foreach ($rows("SELECT vs.patient_id client_id, DATE(vs.`date`) d FROM vital_sign vs JOIN plaintes pl ON pl.id = vs.`value`
                         WHERE vs.vital_id = 9 AND vs.`date` >= :f AND vs.`date` < :n AND LOWER(pl.plainte) REGEXP 'fever|fi[eè]vre|febri|hyperth'", $pd) as $r)
            $hot[$r['client_id'] . '|' . $r['d']] = true;
    } catch (Throwable $e) { /* no complaint list */ }
    foreach (['evaluations' => [32], 'evaluations_yellow' => [317]] as $t => $ids) {
        try {
            foreach ($rows("SELECT client_id, DATE(`date`) d FROM `$t` WHERE `date` >= :f AND `date` < :n AND pcmid IN (" . implode(',', $ids) . ")", $pd) as $r)
                $hot[$r['client_id'] . '|' . $r['d']] = true;
        } catch (Throwable $e) {}
    }
    $posTest = [];
    foreach ($rows("SELECT lr.client_id, DATE(lr.`date`) d, lr.pos_neg_result res, lr.comment FROM lab_results lr JOIN acts a ON a.act_id = lr.exam_id
                     WHERE lr.`date` >= :f AND lr.`date` < :n AND (lr.deleted IS NULL OR lr.deleted = 0)
                       AND LOWER(a.act) REGEXP 'smear|goutte|malaria|palu|rdt|tdr|thick film|thin film'", $pd) as $r) {
        $c = (string) $r['comment'];
        $none = preg_match('/none seen|not seen|negati|absent|\bnil\b/i', $c);
        if ((int) $r['res'] === 1 || (!$none && preg_match('/plasmod|falcip|tropho|gameto|schizo|\bpf\b|pf\W|positi/i', $c))) $posTest[$r['client_id'] . '|' . $r['d']] = true;
    }
    $referred = [];
    try {
        foreach ($rows("SELECT client_id, DATE(`date`) d FROM evaluations_old WHERE indicator_id = 23 AND `date` >= :f AND `date` < :n", $pd) as $r) $referred[$r['client_id'] . '|' . $r['d']] = true;
        foreach ($rows("SELECT client_id, DATE(`date`) d FROM evaluations WHERE pcmid = 406 AND `date` >= :f AND `date` < :n", $pd) as $r) $referred[$r['client_id'] . '|' . $r['d']] = true;
        foreach ($rows("SELECT client_id, DATE(referral_date) d FROM referral WHERE deleted = 0 AND COALESCE(rhie_transfer_type, 2) = 2 AND referral_date >= :f AND referral_date < :n", $pd) as $r) $referred[$r['client_id'] . '|' . $r['d']] = true;
    } catch (Throwable $e) {}
    /* antimalarials given, from 28 days before the period (for second line and treatment failure) */
    $drugOf = function (string $name): ?string {
        $n = strtolower($name);
        if (preg_match('/pyronar|pyramax|\baspy\b|artesunate[ -+]*pyro/', $n)) return 'aspy';
        if (preg_match('/dhap|dihydro|piperaq|duo-?cotex/', $n)) return 'dhap';
        if (preg_match('/coartem|lumef|riamet|artem[a-z]*\s*(20|\+)|\bal\b/', $n)) return 'al';
        return null;
    };
    $given = [];   // client => [[date, drug], ...]
    foreach ($rows("SELECT o.client_id, DATE(o.`date`) d, pr.description FROM orders o JOIN products pr ON pr.prod_id = o.item
                     WHERE o.type = 'med' AND o.`date` >= :l AND o.`date` < :n AND (o.deleted IS NULL OR o.deleted = 0)
                       AND LOWER(pr.description) REGEXP 'coartem|lumef|riamet|artem|dhap|dihydro|piperaq|cotex|pyronar|pyramax|aspy'", [':l' => $look, ':n' => $next]) as $r) {
        $drug = $drugOf((string) $r['description']);
        if ($drug) $given[(int) $r['client_id']][$r['d'] . '|' . $drug] = [$r['d'], $drug];
    }

    if (!$service) {
        $orphan = [];
        foreach ([$dx, $hot, $posTest] as $set) foreach ($set as $k => $_) if (!isset($visit[$k]) && !isset($anyVisit[$k])) $orphan[$k] = true;
        foreach (array_keys($orphan) as $k) {
            [$cid, $d] = explode('|', $k, 2);
            $pr = $rows("SELECT sex, age FROM patients WHERE patient_id = ?", [(int) $cid]);
            if ($pr) $addVisit(['client_id' => $cid, 'd' => $d, 'sex' => $pr[0]['sex'], 'age' => $pr[0]['age']]);
        }
    }
    $visitsN = count($visit);
    $SEVERE = [425, 438, 337, 338, 339];
    $MAL = [337, 338, 339, 341, 342, 343, 344, 345, 346, 425, 438, 443];
    $PREG = [305, 306, 537, 303, 141, 507];
    foreach ($visit as $k => $v) {
        $col = $v['u5'] ? 'u5' : 'o5';
        $d = $dx[$k] ?? [];
        $has = function (array $ids) use ($d) { foreach ($ids as $i) if (isset($d[$i])) return true; return false; };
        $case = $has($MAL) || isset($posTest[$k]);
        if (isset($d[16]) || isset($hot[$k]) || $case) $put('a1', $col);
        if ($case) {
            if ($has($SEVERE)) {
                $put('b1', $col);
                if (isset($referred[$k])) $put('b1r', $col);
            } elseif (isset($d[345])) $put('a7', $col);
            elseif (isset($d[346])) $put('a6', $col);
            elseif (isset($d[344])) $put('a5', $col);
            elseif (isset($d[341])) $put('a4', $col);
            elseif (isset($d[342]) || (!$v['u5'] && $v['sex'] === 2 && $has($PREG))) $put('a3', $col);
            else $put('a2', $col);
            if ($v['sex'] === 1 || $v['sex'] === 2) $put('d1', $col . '_' . ($v['sex'] === 1 ? 'm' : 'f'));
        }
        /* treatment given that day */
        foreach ($given[$v['c']] ?? [] as [$gd, $drug]) {
            if ($gd !== $v['d']) continue;
            $before = false;
            foreach ($given[$v['c']] as [$pdte, $pdrug]) if ($pdte < $v['d'] && $pdte >= date('Y-m-d', strtotime($v['d'] . ' -28 days'))) { $before = true; break; }
            $put(($before ? 'c1_' : 'c_') . $drug, $col);
        }
        /* a malaria case 3-28 days after an antimalarial = suspected failure of that drug */
        if ($case) {
            $failed = [];
            foreach ($given[$v['c']] ?? [] as [$pdte, $pdrug]) {
                $days = (strtotime($v['d']) - strtotime($pdte)) / 86400;
                if ($days >= 3 && $days <= 28) $failed[$pdrug] = true;
            }
            foreach (array_keys($failed) as $drug) {
                $put('c2_' . $drug, $col);
                if (isset($posTest[$k])) $put('c3_' . $drug, $col);
            }
        }
    }
} catch (Throwable $e) {
    $error = 'Could not read the records: ' . $e->getMessage();
    error_log('[hmis_malaria] ' . $e->getMessage());
}

$n = function (string $k, string $col) use ($R) { $v = (int) ($R[$k][$col] ?? 0); return '<td class="n' . ($v ? '' : ' zero') . '">' . $v . '</td>'; };
$both = fn(string $k) => $n($k, 'u5') . $n($k, 'o5');
$o5only = fn(string $k) => '<td class="x"></td>' . $n($k, 'o5');
$blank = '<td class="x"></td><td class="x"></td>';

ms_shell_open([
    'title'    => 'HMIS Malaria',
    'active'   => 'hmis_malaria.php',
    'facility' => $facility !== '' ? $facility . ' Health Center' : '',
]);
?>
<style>
.hm-bar{display:flex;align-items:flex-end;gap:12px;flex-wrap:wrap;margin:0 0 12px}
.hm-bar label{display:flex;flex-direction:column;gap:3px;font-size:11px;font-weight:600;color:var(--muted,#64748b);margin:0}
.hm-bar input,.hm-bar select{height:34px;border:1px solid var(--border,#d6dbe3);border-radius:8px;padding:0 8px;font-size:13px;background:#fff;color:#111}
.hm-bar .hm-r{margin-left:auto;display:flex;gap:8px}
.hm-status{font-size:12px;color:var(--muted,#64748b);align-self:center}
.hm-desk{background:#e9edf2;padding:18px 0;display:flex;justify-content:center;overflow-x:auto;border-radius:10px}
.hm-sheet{box-sizing:border-box;width:210mm;min-height:297mm;padding:10mm;background:#fff;box-shadow:0 2px 10px rgba(15,23,42,.18);color:#111;font-family:Arial,Helvetica,sans-serif}
.hm-head{display:flex;justify-content:space-between;align-items:flex-end;border-bottom:2px solid #111;padding-bottom:4px;margin-bottom:8px}
.hm-head h2{font-size:14px;margin:0;font-weight:700}
.hm-head .meta{font-size:10.5px;text-align:right;line-height:1.35}
.hm-sheet table{width:100%;border-collapse:collapse;table-layout:fixed;margin:0 0 7px}
.hm-sheet th,.hm-sheet td{border:1px solid #9aa3ae;padding:3px 5px;font-size:10px;line-height:1.25;vertical-align:middle}
.hm-sheet th{background:#eef1f5;font-weight:700;text-align:center;color:#1f3b63}
.hm-sheet td.c{text-align:center}
.hm-sheet td.n{text-align:center;font-variant-numeric:tabular-nums}
.hm-sheet td.n.zero{color:#8a94a3}
.hm-sheet td.x{background:#fff}
.hm-sheet tr.sec td{font-weight:700;color:#1f3b63}
.hm-sheet tr.sec td i{font-style:italic}
.hm-note{margin-top:4px;color:#555;font-size:8.5px;line-height:1.35}
.hm-err{color:#b91c1c;font-size:12px;margin:0 0 8px}
@media print{
  @page{size:A4 portrait;margin:10mm}
  .sidebar,.topbar,.hm-bar,.hm-err,.page-header,.scrim{display:none !important}
  .shell,.content,main{display:block !important;margin:0 !important;padding:0 !important;background:#fff !important}
  .hm-desk{display:block;background:none;padding:0;overflow:visible}
  .hm-sheet{width:auto;min-height:0;padding:0;box-shadow:none}
  .hm-sheet tr{break-inside:avoid}
  .hm-sheet th{-webkit-print-color-adjust:exact;print-color-adjust:exact}
}
</style>

<form class="hm-bar" method="get" action="hmis_malaria.php">
  <label>Reporting month<input type="month" id="hmMonth" value="<?= $isFullMonth ? $h($month) : '' ?>" max="<?= date('Y-m') ?>"></label>
  <label>From<input type="date" id="hmFrom" name="from" value="<?= $h($from) ?>" required></label>
  <label>To<input type="date" id="hmTo" name="to" value="<?= $h($to) ?>" required></label>
  <label>Where<select name="service">
    <option value="0"<?= $service === 0 ? ' selected' : '' ?>>Whole facility</option>
<?php foreach ($services as $id => $name): ?>
    <option value="<?= $id ?>"<?= $service === $id ? ' selected' : '' ?>><?= $h($name) ?></option>
<?php endforeach; ?>
  </select></label>
  <button type="submit" class="btn primary">Run report</button>
  <span class="hm-status"><?= number_format($visitsN) ?> visits in the period<?= $noDob ? ' (' . $noDob . ' with no date of birth, not counted)' : '' ?></span>
  <span class="hm-r"><button type="button" class="btn" onclick="window.print()">Print</button></span>
</form>
<?php if ($error !== ''): ?><p class="hm-err"><?= $h($error) ?></p><?php endif; ?>

<div class="hm-desk">
<div class="hm-sheet">
  <div class="hm-head">
    <h2>IV. Malaria</h2>
    <div class="meta"><?= $facility !== '' ? '<b>' . $h($facility) . '</b><br>' : '' ?><?= $h($service ? $services[$service] : 'Whole facility') ?> · Period: <b><?= $h($periodLabel) ?></b></div>
  </div>
  <table>
    <colgroup><col style="width:6%"><col><col style="width:16%"><col style="width:16%"></colgroup>
    <tr><th></th><th style="text-align:left">IV. Malaria</th><th colspan="2">OPD</th></tr>
    <tr><th></th><th></th><th>Under 5 yrs</th><th>5 yrs &amp; Above</th></tr>
    <tr class="sec"><td class="c"><i>a</i></td><td colspan="3"><i>Simple Malaria</i></td></tr>
    <tr><td class="c">1</td><td>All fever cases received/ tous les cas de fièvre reçus</td><?= $both('a1') ?></tr>
    <tr><td class="c">2</td><td>Simple Malaria not in Pregnancy (exclude <b><i>post-partum</i></b>)</td><?= $both('a2') ?></tr>
    <tr><td class="c">3</td><td>Simple Malaria in Pregnancy</td><?= $o5only('a3') ?></tr>
    <tr><td class="c">4</td><td>Simple Malaria in <b><i>post-partum (within 42 days after delivery)</i></b></td><?= $o5only('a4') ?></tr>
    <tr><td class="c">5</td><td>Simple Malaria with Minor Digestive Symptoms (not in Pregnancy) (exclude <b><i>post-partum</i></b>)</td><?= $both('a5') ?></tr>
    <tr><td class="c">6</td><td>Simple Malaria with Minor Digestive Symptoms in Pregnancy</td><?= $o5only('a6') ?></tr>
    <tr><td class="c">7</td><td>Simple Malaria with Minor Digestive Symptoms in <b><i>post-partum (within 42 days after delivery)</i></b></td><?= $o5only('a7') ?></tr>
    <tr class="sec"><td class="c"><i>b</i></td><td><i>Severe Malaria</i></td><td colspan="2">Total cases Referred</td></tr>
    <tr><td class="c">1</td><td>Severe Malaria Referred to Higher level</td><?= $both('b1r') ?></tr>
    <tr class="sec"><td class="c"><i>c</i></td><td colspan="3"><i>Treatment</i></td></tr>
    <tr><td class="c">1</td><td>Number of persons who received first line treatment with Artemether and Lumefantrine (AL)</td><?= $both('c_al') ?></tr>
    <tr><td class="c">2</td><td>Number of persons who received first line treatment with Dihydroartemisinine piperaquine (DHAP)</td><?= $both('c_dhap') ?></tr>
    <tr><td class="c">3</td><td>Number of persons who received first line treatment with Artesunate Pyronardine (ASPY)</td><?= $both('c_aspy') ?></tr>
    <tr class="sec"><td class="c">C1</td><td colspan="3">SECOND LINE TREATMENT</td></tr>
    <tr><td class="c">1</td><td>Patients treated with second-line treatment with Artemether and Lumefantrine (AL)</td><?= $both('c1_al') ?></tr>
    <tr><td class="c">2</td><td>Patients treated with second-line treatment with Dihydroartemisinin-Piperaquine (DHAP)</td><?= $both('c1_dhap') ?></tr>
    <tr><td class="c">3</td><td>Patients treated with second-line treatment with Artesunate Pyronardine (ASPY)</td><?= $both('c1_aspy') ?></tr>
    <tr class="sec"><td class="c">C2</td><td colspan="3">Suspected Treatment Failure (Total)</td></tr>
    <tr><td class="c">1</td><td>Suspected Treatment failure on Artemether and Lumefantrine (AL)</td><?= $both('c2_al') ?></tr>
    <tr><td class="c">2</td><td>Suspected Treatment failure on Dihydroartemisinin-Piperaquine (DHAP)</td><?= $both('c2_dhap') ?></tr>
    <tr><td class="c">3</td><td>Suspected Treatment failure on Artesunate Pyronardine (ASPY)</td><?= $both('c2_aspy') ?></tr>
    <tr><td class="c">4</td><td>Suspected Treatment failure referred by CHWs</td><?= $blank ?></tr>
    <tr class="sec"><td class="c">C3</td><td colspan="3">Confirmed Treatment Failure by Microscopy (Total)</td></tr>
    <tr><td class="c">1</td><td>Confirmed Treatment failure on Artemether and Lumefantrine (AL)</td><?= $both('c3_al') ?></tr>
    <tr><td class="c">2</td><td>Confirmed Treatment failure on Dihydroartemisinin-piperaquine (DHAP)</td><?= $both('c3_dhap') ?></tr>
    <tr><td class="c">3</td><td>Confirmed Treatment failure on Artesunate Pyronardine (ASPY)</td><?= $both('c3_aspy') ?></tr>
    <tr><td class="c">4</td><td>Confirmed Treatment failure referred by CHWs</td><?= $blank ?></tr>
  </table>

  <table>
    <colgroup><col style="width:6%"><col><col style="width:13%"><col style="width:13%"><col style="width:13%"><col style="width:13%"></colgroup>
    <tr class="sec"><td class="c"><i>d</i></td><td colspan="5">Malaria cases Summary</td></tr>
    <tr><th></th><th></th><th colspan="2">Under 5 yrs</th><th colspan="2">&gt;=5Yrs</th></tr>
    <tr><th></th><th></th><th>Male</th><th>Female</th><th>Male</th><th>Female</th></tr>
    <tr><td class="c">1</td><td>Malaria cases received in OPD</td><?= $n('d1', 'u5_m') . $n('d1', 'u5_f') . $n('d1', 'o5_m') . $n('d1', 'o5_f') ?></tr>
  </table>

  <div class="hm-note">Source: <?= $h($service ? 'visits of ' . $services[$service] : 'consultation visits of the facility (ANC, family planning and maternity visits left out), and days with a fever or malaria record but no queue visit') ?> of the period (one patient, one day); age on the visit day.
    Fever = diagnosis "all fever cases", temperature &ge; 37.5&deg;C, a fever complaint or the IMCI fever tick. Malaria case = a malaria diagnosis or a positive blood smear / RDT.
    In pregnancy = a pregnancy diagnosis the same day. Referred = visit outcome Referred, IMCI outcome referred or a referral in the transfer module (b: severe malaria cases that were referred).
    Treatment = the antimalarial on the visit's orders; second line / treatment failure = an antimalarial already given in the 28 days before. CHW lines are not recorded in Medisoft.
    Printed by <?= $h($_SESSION['name'] ?? '') ?> on <?= date('d M Y H:i') ?>.</div>
</div>
</div>

<script>
(function () {
    var m = document.getElementById('hmMonth'), f = document.getElementById('hmFrom'), t = document.getElementById('hmTo');
    var last = function (y, mo) { return String(new Date(+y, +mo, 0).getDate()).padStart(2, '0'); };
    m.addEventListener('change', function () {
        if (!/^\d{4}-\d{2}$/.test(m.value)) return;
        var p = m.value.split('-');
        f.value = m.value + '-01';
        t.value = m.value + '-' + last(p[0], p[1]);
    });
    function syncMonth() {
        var p = (f.value || '').split('-');
        m.value = (p.length === 3 && p[2] === '01' && t.value === p[0] + '-' + p[1] + '-' + last(p[0], p[1])) ? p[0] + '-' + p[1] : '';
    }
    f.addEventListener('change', syncMonth);
    t.addEventListener('change', syncMonth);
})();
</script>
<?php ms_shell_close(); ?>
