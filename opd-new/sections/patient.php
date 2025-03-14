<?php
function fetchAPI($url)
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
  $response = fetchAPI("http://localhost/medisoft-API/APIs/all_patients.php?code=" . $code);
  // $response = file_get_contents("http://localhost/medisoft-API/APIs/all_patients.php?code=" . $code);
  $data = json_decode($response, true);

  $dobDateTime = new DateTime(htmlspecialchars($data['age']));
  $currentDate = new DateTime();
  $diff = $currentDate->diff($dobDateTime);
  $nowyear = date('Y');

  $day = $dobDateTime->format('d');
  $mon = $dobDateTime->format('F');
  $year = $dobDateTime->format('Y');
  $years = $diff->y;
  $mons = $diff->m;
  $gender = htmlspecialchars($data['sex']);
  $nida = htmlspecialchars($data['nida']);
  // Determine query based on NIDA length
  if (strlen($nida) >= 16) {
    $query = "SELECT upid FROM upids WHERE document_number = ?";
    $stmt_upid = $link->prepare($query);
    $stmt_upid->bind_param("s", $nida);
  } else {
    $query = "SELECT upid FROM upids WHERE document_type = 'TEMPID' AND client_id = ?";
    $stmt_upid = $link->prepare($query);
    $stmt_upid->bind_param("i", $code);
  }

  $stmt_upid->execute();
  $upids = $stmt_upid->get_result();
  $upid = $upids->fetch_assoc();

  // Close statements
?>

  <div class="p-2 bd-highlight"><b><?= strtoupper(htmlspecialchars($data['beneficiary'])); ?></b></div>
  <div class="p-2 bd-highlight d-none d-md-block">- <?= htmlspecialchars($data['famille']); ?></div>
  <div class="p-2 bd-highlight"><b>DATE:</b><?= $date; ?></div>
  <div class="p-2 bd-highlight"><b>AGE:</b>
    <font color=salmon size=+1><?php if (($nowyear - $year) < 1) {
                                  echo $mons . ' mons';
                                } else {
                                  echo $years . ' yrs';
                                }
                                echo ' </font>(' . '' . $day . ' ' . $mon . ' ' . $year . ')' ?>&nbsp;
  </div>
  <div class="p-2 bd-highlight d-none d-md-block"><strong>Gender:</strong> <?= $gender ?>&nbsp;</div>
  <div class="p-2 bd-highlight"><strong>CODE:</strong><b style="color: salmon;"><?= htmlspecialchars($data['client_id']); ?></b></div>
  <div class="p-2 bd-highlight d-none d-md-block"><strong>Insurance:</strong> (<?= htmlspecialchars($data['insurance']) . ' : ' . htmlspecialchars($data['insurance_code']) ?>)&nbsp;</div>
  <div class="p-2 bd-highlight d-none d-md-block"><strong>Tel:</strong> <?= htmlspecialchars($data['tel']); ?>&nbsp;</div>
  <div class="p-2 bd-highlight d-none d-md-block"><strong>Prisoner:</strong><?= htmlspecialchars($data['prisoner']) ?>&nbsp;</div>
  <div class="p-2 bd-highlight d-none d-md-block"><strong>Disabilty:</strong> <?= htmlspecialchars($data['disability']) ?>&nbsp;</div>
  <div class="p-2 bd-highlight d-none d-md-block"><strong>UPID:</strong>
    <?php
    if (!$upid) {
      echo '<span style="color:salmon;">No UPID</span>';
    } else {
      $upid = $upid['upid'];
    }
    ?>&nbsp;
  </div>
<?php
else:
  echo '<span color=salmon>This Patient has no UPID</span>';
endif;
?>