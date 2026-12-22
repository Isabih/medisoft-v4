<?php
// CPN patient banner, on the HEARTS360 shell (13 Sep 2026).
// UI only: same data source as before (all_patients.php?anc_code=), same
// variables ($gender drives the female-only ANC tabs in cpn.php, $district..
// $vill feed the address line, $years/$mons/$diff feed the care modal's age).
// The markup is the shared hz- header the care modal expects: .hz-patient-top,
// .hz-patient-name (band/rules chips attach here) and .hz-patient-strip.
function fetchAPIOPDNew($url)
{
  $ch = curl_init();
  curl_setopt($ch, CURLOPT_URL, $url);
  curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
  curl_setopt($ch, CURLOPT_TIMEOUT, 5); // Set timeout to 5 seconds
  $response = curl_exec($ch);
  curl_close($ch);
  return $response;
}

if ($code):
  // In-process load (no BASE_URL HTTP loopback — breaks on www/medisoft.rw vhosts).
  $__ph = dirname(__DIR__, 2) . '/app/helpers/patient_header_fetch.php';
  if (!is_file($__ph)) {
    $__ph = dirname(__DIR__) . '/app/helpers/patient_header_fetch.php';
  }
  require_once $__ph;
  $data = medisoft_patient_header_data($code, 'anc_code');

  if (!is_array($data) || (isset($data['error']) && $data['error'] === "Client not found")):
    echo '<div class="hz-patient-name">Client not found</div><div class="hz-patient-meta">Please check the patient came from reception.</div>';
    $district = 'none';
    $sector = 'none';
    $cell = 'none';
    $vill = 'none';
    $service_name = 'none';
  else:

    $dobDateTime = new DateTime(htmlspecialchars($data['age']));
    $currentDate = new DateTime();
    $diff = $currentDate->diff($dobDateTime);
    $nowyear = date('Y');

    $day = $dobDateTime->format('d');
    $mon = $dobDateTime->format('F');
    $year = $dobDateTime->format('Y');
    $years = $diff->y;
    $mons = $diff->m;
    $days = $diff->d;
    $genderRaw = strtoupper(trim((string) ($data['sex'] ?? '')));
    $gender = ($genderRaw === '1' || $genderRaw === 'M' || $genderRaw === 'MALE') ? 'M'
      : (($genderRaw === '2' || $genderRaw === 'F' || $genderRaw === 'FEMALE') ? 'F' : '');
    $nida = htmlspecialchars($data['nida']);
    $upid = $data['upid'];
    $insu = $data['insurance'];
    $insu_id = $data['insu_id'];
    $district = $data['district'];
    $sector = $data['sector'];
    $cell = $data['cell'];
    $vill = $data['village'];
    $service_name = $data['service'];
    $service_id = $data['service_id'];
    $date = $_GET['date'] ?? date('Y-m-d');
    $code = htmlspecialchars($data['client_id']);
    $period = date('F-Y', strtotime($date));
    $use_id = htmlspecialchars($data['user_id']);
    $name = htmlspecialchars($data['beneficiary']);
    $partner_id = htmlspecialchars($data['partner_id'] ?? '');
    $partner_name = htmlspecialchars($data['partner_fullname'] ?? '');
    if ($insu == 'MUSA') {
      $categorie = $data['categorie'];
      $cat = $data['categorie'];
    } else {
      $percentage = $data['percentage'];
      $cat = $data['percentage'];
    }

    // ---- age label (same rules as before) ----
    if ($years < 1 && $mons < 1) {
      $hz_age = $days . ' days';
    } elseif ($years < 1) {
      $hz_age = $mons . ' mons';
    } elseif ($years < 5) {
      $hz_age = (($years * 12) + $mons) . ' mons';
    } else {
      $hz_age = $years . ' yrs';
    }
    $hz_name  = strtoupper(htmlspecialchars($data['beneficiary']));
    $hz_parts = preg_split('/\s+/', trim($data['beneficiary']));
    $hz_ini   = strtoupper(substr($hz_parts[0] ?? '', 0, 1) . substr($hz_parts[1] ?? '', 0, 1));
    ?>
    <div class="hz-patient-top">
      <span class="hz-avatar"><?= htmlspecialchars($hz_ini) ?></span>
      <div>
        <div class="hz-patient-name">
          <?= $hz_name ?>
          <span class="hz-badge hz-badge-light"><i class="far fa-calendar"></i> <?= $date ?></span>
          <?php if (!empty($hz_rules_label)): ?>
            <span class="hz-badge hz-badge-light" title="Which vital limits apply to this patient"><?= htmlspecialchars($hz_rules_label) ?></span>
          <?php endif; ?>
        </div>
        <div class="hz-patient-meta">
          <span>Code <b><?= htmlspecialchars($data['client_id']); ?></b></span>
          <span><?= $hz_age ?> (<?= $day . ' ' . $mon . ' ' . $year ?>)</span>
          <span><?= $gender ?></span>
          <?php if (!empty($data['nida'])): ?><span>NIDA <?= htmlspecialchars($data['nida']); ?></span><?php endif; ?>
          <span>Tel <?= htmlspecialchars($data['tel']); ?></span>
        </div>
        <div class="hz-patient-meta">
          <span>UPID
            <?php if (!$upid) { echo '<b style="color:#FFD7B5;">No UPID</b>'; } else { echo '<b>' . htmlspecialchars($data['upid']) . '</b>'; } ?>
          </span>
          <span>Insurance <b><?= htmlspecialchars($data['insurance']) ?></b> &middot; <?= htmlspecialchars($data['insurance_code']) ?></span>
          <span>Partner
            <?php if (empty($partner_id)) { echo '<b style="color:#FFD7B5;">No partner</b>'; } else { echo '<b>' . $partner_id . '</b>' . ($partner_name ? ' &middot; ' . $partner_name : ''); } ?>
          </span>
        </div>
      </div>
      <div class="hz-patient-side">
        <button type="button" class="hz-btn hz-btn-ghost" onclick="openPopup()"><i class="fas fa-history"></i> Patient History (RHIE)</button>
      </div>
    </div>
    <?php require __DIR__ . "/../../care/sections/citizen-photo.php"; ?>
    <div class="hz-patient-strip">
      <div class="hz-kv"><div class="hz-k">Age</div><div class="hz-v"><?= $hz_age ?></div></div>
      <div class="hz-kv"><div class="hz-k">Sex</div><div class="hz-v"><?= $gender ?></div></div>
      <div class="hz-kv"><div class="hz-k">Insurance</div><div class="hz-v"><?= htmlspecialchars($data['insurance']) ?></div></div>
      <div class="hz-kv"><div class="hz-k"><?= $insu == 'MUSA' ? 'CAT' : '%' ?></div><div class="hz-v"><?= htmlspecialchars((string) $cat) ?></div></div>
      <div class="hz-kv"><div class="hz-k">Service</div><div class="hz-v"><?= htmlspecialchars($service_name) ?></div></div>
      <div class="hz-kv"><div class="hz-k">Prisoner</div><div class="hz-v <?= ($data['prisoner'] ?? '') === 'Yes' ? 'is-danger' : '' ?>"><?= htmlspecialchars($data['prisoner'] ?? '') ?></div></div>
      <div class="hz-kv"><div class="hz-k">Disability</div><div class="hz-v <?= ($data['disability'] ?? '') === 'Yes' ? 'is-danger' : '' ?>"><?= htmlspecialchars($data['disability'] ?? '') ?></div></div>
      <div class="hz-kv" style="flex:1 1 auto;"><div class="hz-k">Address</div><div class="hz-v"><?= htmlspecialchars("$district / $sector / $cell / $vill") ?></div></div>
    </div>
    <?php
  endif;
else:
  $district = 'none';
  $sector = 'none';
  $cell = 'none';
  $vill = 'none';
  echo '<div class="hz-patient-name">No patient selected</div><div class="hz-patient-meta">Open a patient from the worklist.</div>';
endif;
?>
