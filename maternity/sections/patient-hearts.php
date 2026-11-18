<?php
// Maternity patient banner, on the HEARTS360 shell (25 Sep 2026).
// UI only: same data source as the old sections/patient.php (all_patients.php?code=),
// same variables ($gender, $insu, $district..$vill for the address, $years/$mons/$diff
// and $name for the care modal). The markup is the shared hz- header the care modal
// expects: .hz-patient-top, .hz-patient-name (band/rules chips attach here) and
// .hz-patient-strip -- so the modal header is one compact strip, not a vertical dump.
// Staging copy: on promotion this replaces sections/patient.php (back it up first).
function fetchAPIOPDNew($url)
{
  $ch = curl_init();
  curl_setopt($ch, CURLOPT_URL, $url);
  curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
  curl_setopt($ch, CURLOPT_TIMEOUT, 5);
  $response = curl_exec($ch);
  curl_close($ch);
  return $response;
}

if ($code):
  $response = fetchAPIOPDNew(BASE_URL . "../app/api/all_patients.php?code=" . $code);
  $data = json_decode($response, true);
  if (isset($data['error']) && $data['error'] === "Client not found"):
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

    $day = $dobDateTime->format('d');
    $mon = $dobDateTime->format('F');
    $year = $dobDateTime->format('Y');
    $years = $diff->y;
    $mons = $diff->m;
    $days = $diff->d;
    $gender = htmlspecialchars($data['sex']);
    $nida = htmlspecialchars($data['nida']);
    $upid = $data['upid'];
    if (preg_match('/fetching|pending|generating/i', (string) $upid)) $upid = '';   // 6 Oct: the host's 'Fetching...' placeholder is not a UPID
    $insu = $data['insurance'];
    $insu_id = $data['insu_id'];
    $district = $data['district'];
    $sector = $data['sector'];
    $cell = $data['cell'];
    $vill = $data['village'];
    $service_name = $data['service'];
    $service_id = $data['service_id'];
    // 28 Sep: the strip must name the service this VISIT is queued to (?service=), not the
    // patient's default service from all_patients.php (showed "OPD ADULTS"/"CPN" on a maternity admission)
    if (!empty($_GET['service']) && ctype_digit((string) $_GET['service']) && class_exists('Database')) {
      try {
        $hzSvc = (new Database())->connect()->prepare("SELECT service FROM services WHERE id = ?");
        $hzSvc->execute([(int) $_GET['service']]);
        if ($n = $hzSvc->fetchColumn()) { $service_name = $n; $service_id = (int) $_GET['service']; }
      } catch (Throwable $e) { /* keep the patient's default */ }
    }
    $date = $_GET['date'] ?? date('Y-m-d');
    $code = htmlspecialchars($data['client_id']);
    $period = date('F-Y', strtotime($date));
    $use_id = htmlspecialchars($data['user_id']);
    $name = htmlspecialchars($data['beneficiary']);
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
        </div>
      </div>
      <div class="hz-patient-side">
        <a href="sections/labour_care_guide-hearts.php?client_id=<?= htmlspecialchars($data['client_id']) ?>" class="hz-btn hz-btn-ghost" onclick="return (typeof hzOpenLcg === 'function') ? hzOpenLcg(this.href) : true" target="_blank" title="WHO Labour Care Guide (partogram) for this admission"><i class="far fa-file-alt"></i> LCG Partogram</a>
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
