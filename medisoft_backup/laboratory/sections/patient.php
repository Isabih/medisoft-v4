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
  $response = fetchAPIOPDNew(BASE_URL . "../app/api/all_patients.php?code=" . $code);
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
    // we need posted date and get date

    $date = $_POST['date'] ??  $_GET['date'] ?? date('Y-m-d');
    $code = htmlspecialchars($data['client_id']);
    $period = date('F-Y', strtotime($date));
    $use_id = htmlspecialchars($data['user_id']);
    $categorie = 0;
    $name = htmlspecialchars($data['beneficiary']);
?>
    <div class="row mx-3">
      <div class="col-md-4 col-lg-11 text-sm bg-light mb-3 border border-light rounded bg-name">
        <div class="row">
          <div class="col-md-4 border border-warning rounded m-1" style="font-size:12px;">
            <div class="p-1 bd-highlight">
              &nbsp;<b>NAME</b>&nbsp;:&nbsp;<b><?= strtoupper($name); ?></b>
            </div>
            <div class="p-1 bd-highlight d-none d-md-block">
              &nbsp;<b>(<?= $data['insurance']; ?></b>:&nbsp;- <?= $data['famille']; ?>&nbsp;)
            </div>
            <div class="p-1 bd-highlight">
              &nbsp;<b>Chef de Famille</b>&nbsp;:&nbsp;<?= strtoupper($data['chef']); ?>
            </div>
            <div class="p-1 bd-highlight">
              &nbsp;<b>AGE</b>&nbsp;:&nbsp;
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
          </div>
          <div class="col-md-3 border border-warning rounded mx-4 my-1" style="font-size:12px;">
            <div class="p-1 bd-highlight">
              &nbsp;<b>District</b>&nbsp;:&nbsp;<?= strtoupper($data['district']); ?>
            </div>
            <div class="p-1 bd-highlight">
              &nbsp;<b>Sector</b>&nbsp;:&nbsp;<?= strtoupper($data['sector']); ?>
            </div>
            <div class="p-1 bd-highlight">
              &nbsp;<b>Cell</b>&nbsp;:&nbsp;<?= strtoupper($data['cell']); ?>
            </div>
            <div class="p-1 bd-highlight">
              &nbsp;<b>Village</b>&nbsp;:&nbsp;<?= strtoupper($data['village']); ?>
            </div>

          </div>
          <div class="col-md-3 border border-warning rounded m-1" style="font-size:10px;">
            <div class="p-1 bd-highlight">
              <b>CODE</b>:&nbsp;<font color="salmon" size=+2><?= $data['client_id']; ?></font>
            </div>
            <div class="p-1 bd-highlight">
              &nbsp;<b>DATE</b>&nbsp;:&nbsp;<?= $date; ?>
            </div>
            <div class="p-1 bd-highlight">
              &nbsp;<b>PHONE</b>&nbsp;:&nbsp;<?= strtoupper($data['tel']); ?>
            </div>
            <div class="p-1 bd-highlight d-none d-md-block">
              <b>CATEGORY</b>:&nbsp;<font color="salmon" size=+2><?= $data['categorie'] ?? ''; ?></font>
            </div>
          </div>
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
  echo '<font color=salmon size=+3>Select Patient Please ..!!</font>';
endif;
?>