<?php
/**
 * Birth certificate — PDF download for one newborn, layout per
 * maternity/Birth Certicicate template.docx.
 *   GET birth_certificate.php?id=<newborn_details.id>
 * Gated on payment: the mother's billable maternity orders must all be paid
 * (orders.status = 1 — the cashier/Irembo paid stamp). Insured clients are exempt.
 */
require_once __DIR__ . '/../../../api_auth_guard.php';
require_once __DIR__ . '/../../../link2.php';
require_once __DIR__ . '/../../../vendor/autoload.php';

$id = (int) ($_GET['id'] ?? 0);
if ($id <= 0) { http_response_code(400); exit('missing newborn id'); }

$db = (new Database())->connect();

// ---- newborn ---------------------------------------------------------------
$nb = $db->prepare('SELECT * FROM newborn_details WHERE id = ?');
$nb->execute([$id]);
$nb = $nb->fetch(PDO::FETCH_ASSOC);
if (!$nb) { http_response_code(404); exit('newborn not found'); }

$patientId = (int) $nb['patient_id'];

// ---- mother -----------------------------------------------------------------
$m = $db->prepare('SELECT beneficiary, chef, insurance_code, insurance_id FROM patients WHERE patient_id = ?');
$m->execute([$patientId]);
$mother = $m->fetch(PDO::FETCH_ASSOC) ?: [];
$motherName = $nb['patient_name'] ?: ($mother['beneficiary'] ?? '');
// no fallback to patients.chef: an unrecorded father stays blank on the certificate
$fatherName = trim((string) ($nb['father_name'] ?? ''));

// ---- maternity row: place of delivery ---------------------------------------
$mat = $db->prepare('SELECT delivery_location FROM maternity WHERE patient_id = ? ORDER BY id DESC LIMIT 1');
$mat->execute([$patientId]);
$mat = $mat->fetch(PDO::FETCH_ASSOC) ?: [];
$placeMap = ['1' => 'Home', '2' => 'Health facility', '3' => 'District hospital', '4' => 'Referral hospital'];
$placeOfDelivery = $placeMap[(string) ($mat['delivery_location'] ?? '')] ?? '';

// ---- delivery team (nurse / midwife who attended the birth) ------------------
$team = $db->prepare('SELECT provider_name, provider_title FROM delivery_provider WHERE patient_id = ? ORDER BY id');
$team->execute([$patientId]);
$teamNames = [];
foreach ($team->fetchAll(PDO::FETCH_ASSOC) as $p) {
    $teamNames[] = trim($p['provider_name'] . ($p['provider_title'] ? ' (' . $p['provider_title'] . ')' : ''));
}
$teamLine = implode(', ', array_filter($teamNames));

// ---- facility (address) ------------------------------------------------------
$addr = $db->query('SELECT * FROM address ORDER BY address_id LIMIT 1')->fetch(PDO::FETCH_ASSOC) ?: [];

// ---- payment gate ------------------------------------------------------------
$unpaid = $db->prepare("SELECT COUNT(*) FROM orders WHERE client_id = :cid AND service = 5
                        AND (status IS NULL OR status NOT IN ('1','1'))");
$unpaid->execute([':cid' => $patientId]);
$unpaidCount = (int) $unpaid->fetchColumn();

$insured = strtoupper(trim((string) ($mother['insurance_id'] ?? $mother['insurance_code'] ?? '')));
$isInsured = $insured !== '' && $insured !== '0' && $insured !== 'NONE' && $insured !== 'CASH';

if (!$isInsured && $unpaidCount > 0) {
    http_response_code(402);
    ?>
    <!doctype html><html><head><meta charset="utf-8"><title>Payment required</title>
    <style>body{font-family:Arial,sans-serif;margin:60px auto;max-width:520px;color:#333}
    .box{border:1px solid #e0b4b4;background:#fdf3f3;border-radius:8px;padding:24px}
    h2{color:#a33;margin:0 0 8px;font-size:18px}</style></head><body>
    <div class="box"><h2>Birth certificate not available</h2>
    <p>The maternity bill for this client is not fully paid
    (<?= $unpaidCount ?> unpaid item<?= $unpaidCount > 1 ? 's' : '' ?>).
    The certificate can be generated once payment is complete.</p></div>
    </body></html>
    <?php
    exit;
}

// ---- certificate number: year / facility code / annual sequence --------------
// Assigned once per newborn on first generation and frozen in
// birth_certificate_registry — reprinting always yields the same number.
$fosa = str_pad(preg_replace('/\D+/', '', (string) ($addr['fosaid'] ?? '0')), 4, '0', STR_PAD_LEFT);

$reg = $db->prepare('SELECT cert_no FROM birth_certificate_registry WHERE newborn_id = ?');
$reg->execute([(int) $nb['id']]);
$certNo = $reg->fetchColumn();

if (!$certNo) {
    // year of birth (not issue) — fall back to current year only if unrecorded
    $year = $nb['date_time_delivery'] ? (int) date('Y', strtotime($nb['date_time_delivery'])) : (int) date('Y');
    $db->beginTransaction();
    try {
        $seq = (int) $db->query("SELECT COALESCE(MAX(seq), 0) + 1 FROM birth_certificate_registry WHERE cert_year = $year FOR UPDATE")->fetchColumn();
        $certNo = $year . '/' . $fosa . '/' . str_pad((string) $seq, 4, '0', STR_PAD_LEFT);
        $ins = $db->prepare('INSERT INTO birth_certificate_registry (newborn_id, cert_year, seq, cert_no) VALUES (?, ?, ?, ?)');
        $ins->execute([(int) $nb['id'], $year, $seq, $certNo]);
        $db->commit();
    } catch (Throwable $e) {
        $db->rollBack();
        http_response_code(500);
        exit('could not assign certificate number');
    }
}
$birthD  = $nb['date_time_delivery'] ? date('d / m / Y', strtotime($nb['date_time_delivery'])) : '…. / …. / ……';
$sexWord = $nb['sex'] == 1 ? 'girl' : ($nb['sex'] == 2 ? 'boy' : 'child');
$hc      = $addr['hc'] ?? '';
$hospital = $addr['hospital'] ?? '';
$issueDate = date('d F Y');

$h = fn($v) => htmlspecialchars((string) $v);
$fill = fn($v, $dots) => trim((string) $v) !== '' ? '<b>' . $h($v) . '</b>' : $dots;

$html = '<!doctype html><html><head><meta charset="utf-8">
<style>
  @page { margin: 40px 55px; }
  body { font-family: DejaVu Sans, sans-serif; color: #111; font-size: 12px; }
  .country { text-align: center; font-size: 16px; font-weight: bold; letter-spacing: 2px; margin-bottom: 22px; }
  .fac { text-align: center; line-height: 1.7; font-size: 12px; margin-bottom: 4px; }
  .fac .hosp { font-weight: bold; font-size: 13px; text-transform: uppercase; }
  .rule { border-top: 1.5px solid #000; margin: 10px 0 18px; }
  h1 { text-align: center; font-size: 16px; letter-spacing: 3px; margin: 6px 0 26px; text-decoration: underline; }
  .certno { text-align: right; font-size: 9px; color: #666; }
  .body { font-size: 12.5px; line-height: 2.1; text-align: justify; }
  .meas { margin: 18px 0 6px; }
  .meas td { padding: 4px 14px 4px 0; font-size: 12.5px; }
  .line { margin: 14px 0; font-size: 12.5px; }
  .done { margin: 26px 0 8px; }
  .sigrow { width: 100%; margin-top: 60px; }
  .sigrow td { width: 50%; font-size: 12px; vertical-align: bottom; }
  .foot { margin-top: 40px; text-align: center; font-size: 8px; color: #888; }
</style></head><body>

<div class="certno">' . $h($certNo) . '</div>
<div class="country">REPUBLIC OF RWANDA</div>
<div class="fac">
  ' . $h($addr['province'] ?? '') . '<br>
  ' . $h($addr['district'] ?? '') . ' DISTRICT<br>
  <span class="hosp">' . $h($hospital) . '</span><br>
  ' . $h($hc) . '<br>
  TELEPHONE: ' . $h($addr['titulaire'] ?? '') . '
</div>
<div class="rule"></div>

<h1>BIRTH CERTIFICATE</h1>

<div class="body">
  This is to certify that Mrs. ' . $fill($motherName, '…………………………………………') . '
  delivered a <b>' . $sexWord . '</b> at ' . $h($hc) . '
  on ' . '<b>' . $h($birthD) . '</b>' . '
  (' . $fill($nb['names'], '……………………………………………………………………') . ')
</div>

<table class="meas"><tr>
  <td>Weight: <b>' . $h($nb['weight'] ?: '……') . '</b> gr</td>
  <td>Height: <b>' . $h($nb['height'] ?: '……') . '</b> cm</td>
  <td>Head circumference: <b>' . $h($nb['head_circumference'] ?: '……') . '</b> cm</td>
</tr></table>

<div class="line">Name of Father: ' . $fill($fatherName, '……………………………………………………') . '</div>
<div class="line">Place of delivery: ' . $fill($placeOfDelivery, '………………………………') . '</div>

<div class="done">Done at ' . $h($hc) . ', on ' . $h($issueDate) . '</div>
<div class="line">Name of Nurse / Midwife: ' . $fill($teamLine, '……………………………………………………') . '</div>

<table class="sigrow"><tr>
  <td>Signature of Nurse / Midwife:<br><br>………………………………</td>
  <td style="text-align:right">Stamp of Institution<br><br><br></td>
</tr></table>

<div class="foot">Generated by Medisoft &middot; ' . $h($certNo) . '</div>
</body></html>';

$dompdf = new Dompdf\Dompdf(['isRemoteEnabled' => false, 'defaultFont' => 'DejaVu Sans']);
$dompdf->loadHtml($html);
$dompdf->setPaper('A4', 'portrait');
$dompdf->render();
$fname = 'birth-certificate-' . preg_replace('/[^A-Za-z0-9]+/', '-', trim($nb['names'] ?: 'newborn')) . '.pdf';
$dompdf->stream($fname, ['Attachment' => true]);
