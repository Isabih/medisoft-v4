<?php
// Patient banner. Read from this page's database connection so the name and
// identifiers match the registry used by Reception, without an HTTP lookup.
if ($code):
  $hz_code_keep = trim((string) $code);
  $date = $_GET['date'] ?? date('Y-m-d');
  $hz_patient_sql = "
    SELECT
      p.nida,
      p.patient_id AS client_id,
      p.beneficiary,
      p.insurance_code,
      p.age,
      CASE WHEN p.sex = 1 THEN 'M' ELSE 'F' END AS sex,
      p.tel,
      i.id AS insu_id,
      i.insurance,
      u.upid,
      s.service,
      ip.categorie,
      ip.percentage,
      CASE WHEN p.prisoner = 1 THEN 'Yes' ELSE 'No' END AS prisoner,
      CASE WHEN p.disability = 1 THEN 'Yes' ELSE 'No' END AS disability,
      c.service_id,
      dc.district,
      cc.cell,
      sc.sector,
      v.village,
      c.user_id
    FROM patients p
    LEFT JOIN insurance_patients ip ON p.insurance_id = ip.id
    LEFT JOIN insurances i ON ip.insu_id = i.id
    LEFT JOIN districts_client dc ON p.district = dc.district_id
    LEFT JOIN sectors_client sc ON p.sector = sc.sector_id
    LEFT JOIN cells_client cc ON p.cellule = cc.cell_id
    LEFT JOIN villages v ON p.village = v.village_id
    LEFT JOIN upid_patients u ON p.patient_id = u.patient_id
    LEFT JOIN clientts c ON c.client_id = p.patient_id AND c.date = :visit_date
      " . ($service > 0 ? "AND c.service_id = :service_id" : "") . "
    LEFT JOIN services s ON c.service_id = s.id
    WHERE p.patient_id = :patient_id
    ORDER BY c.time DESC
    LIMIT 1
  ";
  $hz_patient_stmt = $dbh->prepare($hz_patient_sql);
  $hz_patient_stmt->bindValue(':visit_date', $date, PDO::PARAM_STR);
  $hz_patient_stmt->bindValue(':patient_id', $hz_code_keep, PDO::PARAM_STR);
  if ($service > 0) {
    $hz_patient_stmt->bindValue(':service_id', $service, PDO::PARAM_INT);
  }
  $hz_patient_stmt->execute();
  $data = $hz_patient_stmt->fetch(PDO::FETCH_ASSOC);
  if (!is_array($data) || empty($data['beneficiary'])):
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