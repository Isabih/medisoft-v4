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
<<<<<<< HEAD
  $response = fetchAPIOPDNew("http://localhost/hie/medisoft/app/api/all_patients.php?code=" . $code);
=======
  $response = fetchAPIOPDNew(BASE_URL . "app/api/all_patients.php?anc_code=" . $code);
>>>>>>> febee735744b725ca994111e6d77e85bd7e9d89b
  $data = json_decode($response, true);
  // echo $response;
  // Check if the response contains an error
  if (isset($data['error']) && $data['error'] === "Client not found") :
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
<<<<<<< HEAD
=======
    $partner_id = htmlspecialchars($data['partner_id']);
    $partner_name = htmlspecialchars($data['partner_fullname']);
>>>>>>> febee735744b725ca994111e6d77e85bd7e9d89b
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
<<<<<<< HEAD
=======
    <div class="p-2 bd-highlight d-none d-md-block"><strong>Partner Code:</strong> 
    <b style="color: salmon;">
      <?php
      if (empty($data['partner_id'])) {
        echo '<span style="color:salmon;">No Partner</span>';
      } else {
        echo htmlspecialchars($data['partner_id']);
      }
      ?></b>
    &nbsp;</div>
    <div class="p-2 bd-highlight d-none d-md-block"><strong>Partner:</strong>
      <?php
      if (empty($data['partner_fullname'])) {
        echo '<span style="color:salmon;">No Partner</span>';
      } else {
        echo htmlspecialchars($data['partner_fullname']);
      }
      ?>&nbsp;
>>>>>>> febee735744b725ca994111e6d77e85bd7e9d89b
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