<?php
require_once __DIR__ . '/../php/lab_view_helpers.php';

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
  $data = medisoft_patient_header_data($code, 'code');

  // Check if the response contains an error
  if (!is_array($data) || (isset($data['error']) && $data['error'] === "Client not found")) :
    $district = 'none';
    $sector = 'none';
    $cell = 'none';
    $vill = 'none';
    $service_name = 'none';
?>
    <div class="lab-patient is-error">
      <div class="ava-lg">?</div>
      <div class="hd-body">
        <div class="pat-name">Client not found</div>
        <div class="pat-sub">Code <?= lab_h($code) ?> has no reception record for today. Please check that the patient came through reception.</div>
      </div>
    </div>
<?php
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
    // we need posted date and get date

    $date = $_POST['date'] ??  $_GET['date'] ?? date('Y-m-d');
    $code = htmlspecialchars($data['client_id']);
    $period = date('F-Y', strtotime($date));
    $use_id = htmlspecialchars($data['user_id']);
    $categorie = 0;
    $name = htmlspecialchars($data['beneficiary']);

    if ($years < 1 && $mons < 1) {
      $ageText = $days . ' days';
    } else if ($years < 1) {
      $ageText = $mons . ' months';
    } else {
      $ageText = $years . ' yrs';
    }
    $genderText = ($gender === 'M' || strtoupper($gender) === 'MALE') ? 'Male' : (($gender === 'F' || strtoupper($gender) === 'FEMALE') ? 'Female' : $gender);
    $locked = !empty($GLOBALS['laboratory_answers_locked']);
?>
    <div class="lab-patient">
      <div class="ava-lg"><?= lab_h(lab_initials($data['beneficiary'])) ?></div>
      <div class="hd-body">
        <div class="pat-name-row">
          <div class="pat-name"><?= strtoupper($name) ?></div>
          <span class="care-visit-date">#<?= lab_h($data['client_id']) ?></span>
          <?php if ($locked): ?><span class="care-visit-date is-locked"><span class="h-icon" data-icon="lock"></span> Not paid</span><?php endif; ?>
          <!-- 2026-09-27: moved here from header-meta below, per request, so it
               sits on the same line as the name instead of wrapping onto its own
               row (it was simply the longest of six header-meta items, so it was
               the one flex-wrap pushed down alone). Same markup, same .mt class,
               just relocated - lab.css adds a small left margin for it here. -->
        </div>
        <div class="pat-sub">
          <?= lab_h($genderText) ?> · <?= lab_h($ageText) ?> (<?= $day . ' ' . $mon . ' ' . $year ?>)
          <?php if (!empty($data['insurance'])): ?> · <?= lab_h($data['insurance']) ?><?php if (!empty($data['famille'])): ?> / <?= lab_h($data['famille']) ?><?php endif; ?><?php endif; ?>
        </div>
        <div class="header-meta">
          <div class="mt"><span>Visit date</span><b><?= lab_h($date) ?></b></div>
          <div class="mt"><span>Service</span><b><?= lab_h($service_name ?: '-') ?></b></div>
          <div class="mt"><span>Category</span><b><?= lab_h($data['categorie'] ?? '-') ?></b></div>
          <div class="mt"><span>Chef de famille</span><b><?= strtoupper(lab_h($data['chef'] ?? '-')) ?></b></div>
          <div class="mt"><span>Phone</span><b><?= lab_h($data['tel'] ?: '-') ?></b></div>
          <div class="mt mt-address"><span>Address</span><b><?= strtoupper(lab_h(implode(' · ', array_filter([$data['district'] ?? '', $data['sector'] ?? '', $data['cell'] ?? '', $data['village'] ?? ''])))) ?></b></div>
        </div>
      </div>
    </div>
<?php
  endif;
else:
  $district = 'none';
  $sector = 'none';
  $cell = 'none';
  $vill = 'none';
endif;
?>
