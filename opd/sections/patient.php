<?php
// Patient banner. Same file as pcmi/sections/patient.php apart from the age badge:
// the adult page shows which triage limits apply instead of the IMCI band.
function fetchAPIOPDNew($url)
{
  $ch = curl_init();
  curl_setopt($ch, CURLOPT_URL, $url);
  curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
  curl_setopt($ch, CURLOPT_TIMEOUT, 5); // Set timeout to 5 seconds
  curl_setopt($ch, CURLOPT_FOLLOWLOCATION, 1);
  // Demo/prod hosts often cannot hairpin their public HTTPS name; allow self-signed/local TLS.
  curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, 0);
  curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 0);
  $response = curl_exec($ch);
  curl_close($ch);
  return $response;
}

if ($code):
  $hz_code_keep = $code; // never lose the URL client_id if the patient API fails
  // Prefer app-root URL (not /cancer/...) so nested care pages resolve APIs correctly.
  $hz_app_base = preg_replace('#/[^/]+/$#', '/', rtrim(BASE_URL, '/') . '/');
  if (!is_string($hz_app_base) || $hz_app_base === '') {
    $hz_app_base = BASE_URL;
  }
  $response = fetchAPIOPDNew($hz_app_base . "app/api/all_patients.php?code=" . urlencode($code));
  $data = json_decode((string) $response, true);
  if (!is_array($data) || (isset($data['error']) && $data['error'] === "Client not found") || empty($data['beneficiary'])):
    echo '<div class="hz-patient-name">Client not found</div><div class="hz-patient-meta">Please check the patient came from reception.</div>';
    // exit; // Stop further execution
    $district = 'none';
    $sector = 'none';
    $cell = 'none';
    $vill = 'none';
    $service_name = 'none';
    $code = $hz_code_keep;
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
    $gender = htmlspecialchars($data['sex']);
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
    $code = htmlspecialchars((string) ($data['client_id'] !== '' && $data['client_id'] !== null ? $data['client_id'] : $hz_code_keep));
    $period = date('F-Y', strtotime($date));
    $use_id = htmlspecialchars($data['user_id']);
    $categorie = 0;
    $name = htmlspecialchars($data['beneficiary']);
    ?>

    <?php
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
            <span class="hz-badge hz-badge-light" title="Which triage limits apply to this patient"><?= htmlspecialchars($hz_rules_label) ?></span>
          <?php elseif (!empty($client['age_group'])): ?>
            <span class="hz-badge hz-badge-light"><?= htmlspecialchars($client['age_group']) ?></span>
          <?php endif; ?>
        </div>
        <div class="hz-patient-meta">
          <span>Code <b><?= htmlspecialchars($data['client_id']); ?></b></span>
          <span><?= $hz_age ?> (<?= $day . ' ' . $mon . ' ' . $year ?>)</span>
          <span><?= $gender ?></span>
          <?php if (!empty($data['nida'])): ?><span>NIDA <?= htmlspecialchars($data['nida']); ?></span><?php endif; ?>
          <span>Tel <?= htmlspecialchars($data['tel']); ?></span>
          <!-- 2026-10-11: UPID / Insurance used to be a second .hz-patient-meta line under this one;
               now the same line (it still wraps by itself when the header is narrow). The "·"
               separators come from the .hz-patient-meta span + span rule, so nothing else changes. -->
          <span>UPID
            <?php if (!$upid) { echo '<b style="color:#FFD7B5;">No UPID</b>'; } else { echo '<b>' . htmlspecialchars($data['upid']) . '</b>'; } ?>
          </span>
          <span>Insurance <b><?= htmlspecialchars($data['insurance']) ?></b> &middot; <?= htmlspecialchars($data['insurance_code']) ?></span>
        </div>
      </div>
      <div class="hz-patient-side">
        <button type="button" class="hz-btn hz-btn-ghost" onclick="openPopup()"><i class="fas fa-history"></i> Patient History (RHIE)</button>
      </div>
    </div>
    <?php require __DIR__ . '/../../care/sections/citizen-photo.php'; ?>

    <div class="hz-patient-strip">
      <div class="hz-kv"><div class="hz-k">Age</div><div class="hz-v"><?= $hz_age ?></div></div>
      <div class="hz-kv"><div class="hz-k">Sex</div><div class="hz-v"><?= $gender ?></div></div>
      <div class="hz-kv"><div class="hz-k">Insurance</div><div class="hz-v"><?= htmlspecialchars($data['insurance']) ?></div></div>
      <div class="hz-kv"><div class="hz-k">Service</div><div class="hz-v"><?= htmlspecialchars($service_name) ?></div></div>
      <div class="hz-kv"><div class="hz-k">Prisoner</div><div class="hz-v <?= $data['prisoner'] === 'Yes' ? 'is-danger' : '' ?>"><?= htmlspecialchars($data['prisoner']) ?></div></div>
      <div class="hz-kv"><div class="hz-k">Disability</div><div class="hz-v <?= $data['disability'] === 'Yes' ? 'is-danger' : '' ?>"><?= htmlspecialchars($data['disability']) ?></div></div>
      <div class="hz-kv" style="flex:1 1 auto;"><div class="hz-k">Address</div><div class="hz-v"><?= htmlspecialchars("$district / $sector / $cell / $vill") ?></div></div>
    </div>
    <?php
  endif;
else:
  $district = 'none';
  $sector = 'none';
  $cell = 'none';
  $vill = 'none';
  echo '<div class="hz-patient-name">No patient selected</div><div class="hz-patient-meta">Use Search patient or the Not completed list.</div>';
endif;
?>