<?php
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
  // echo $code;
  // In-process load (no BASE_URL HTTP loopback — breaks on www/medisoft.rw vhosts).
  $__ph = dirname(__DIR__, 2) . '/app/helpers/patient_header_fetch.php';
  if (!is_file($__ph)) {
    $__ph = dirname(__DIR__) . '/app/helpers/patient_header_fetch.php';
  }
  require_once $__ph;
  $data = medisoft_patient_header_data($code, 'code');

  // echo $response;
  // Check if the response contains an error
  if (!is_array($data) || (isset($data['error']) && $data['error'] === "Client not found")) :
    echo '<font size=+2 color=salmon>Client not found! Please check the patient come from reception.</font>';
    // exit; // Stop further execution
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
?>

    <div class="p-2 bd-highlight" style=""><b><?= strtoupper(htmlspecialchars($data['beneficiary'])); ?></b></div>
    <div class="p-2 bd-highlight d-none d-md-block">- <?= htmlspecialchars($data['nida']); ?></div>
    <div class="p-2 bd-highlight"><b>DATE:</b><?= $date; ?></div>
    <div class="p-2 bd-highlight"><b>AGE:</b>
      <font color=salmon size=+1>
        <?php
        if ($years < 1 && $mons < 1) {
          echo $days . ' days';
        } else if ($years < 1) {
          echo $mons . ' mons';
        } else {
          echo $years . ' yrs';
        }

        echo ' </font>(' . '' . $day . ' ' . $mon . ' ' . $year . ')'
        ?>&nbsp;
    </div>
    <div class="p-2 bd-highlight d-none d-md-block">
      <?php if ($insu == 'MUSA') {
        echo "<strong>CAT:</strong> " . $categorie;
      } else {
        echo $percentage . "<strong>%</strong>";
      } ?>&nbsp;
    </div>
    <div class="p-2 bd-highlight d-none d-md-block"><strong>Gender:</strong> <?= $gender ?>&nbsp;</div>
    <div class="p-2 bd-highlight"><strong>CODE:</strong><b
        style="color: salmon;"><?= htmlspecialchars($data['client_id']); ?></b></div>
    <div class="p-2 bd-highlight d-none d-md-block"><strong>Insurance:</strong>
      (<?= htmlspecialchars($data['insurance']) . ' : ' . htmlspecialchars($data['insurance_code']) ?>)&nbsp;</div>
    <div class="p-2 bd-highlight d-none d-md-block"><strong>Tel:</strong> <?= htmlspecialchars($data['tel']); ?>&nbsp;</div>
    <div class="p-2 bd-highlight d-none d-md-block">
      <strong>Prisoner:</strong><?= htmlspecialchars($data['prisoner']) ?>&nbsp;
    </div>
    <div class="p-2 bd-highlight d-none d-md-block"><strong>Disability:</strong>
      <?= htmlspecialchars($data['disability']) ?>&nbsp;</div>
    <div class="p-2 bd-highlight d-none d-md-block"><strong>UPID:</strong>
      <?php
      if (!$upid) {
        echo '<span style="color:salmon;">No UPID</span>';
      } else {
        echo htmlspecialchars($data['upid']);
      }
      ?>&nbsp;
    </div>
<?php
  endif;
else:
  $district = 'none';
  $sector = 'none';
  $cell = 'none';
  $vill = 'none';
  echo '<font color=salmon size=+3>Select Patient Please ..!!</font>';
endif;
?>