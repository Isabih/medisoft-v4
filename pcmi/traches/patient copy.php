<?php
if ($code):
  $stmt = $link->prepare("SELECT * FROM clients WHERE client_id = ? LIMIT 1");
  $stmt->bind_param("i", $code);
  $stmt->execute();
  $client_identity = $stmt->get_result();

  if ($rowlast = $client_identity->fetch_assoc()) :
    $dobDateTime = new DateTime($rowlast['age']);
    $currentDate = new DateTime();
    $diff = $currentDate->diff($dobDateTime);
    $nowyear= date('Y');

    $day = $dobDateTime->format('d');
    $mon = $dobDateTime->format('F');
    $year = $dobDateTime->format('Y');
    $years = $diff->y;
    $mons = $diff->m;
    $gender = $rowlast['sex'];
    $nida = $rowlast['nida'];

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
    $stmt->close();
    if (isset($stmt_upid)) {
      $stmt_upid->close();
    }
?>

    <div class="p-2 bd-highlight"><b><?= strtoupper($rowlast['beneficiary']); ?></b></div>
    <div class="p-2 bd-highlight d-none d-md-block">- <?= $rowlast['famille']; ?></div>
    <div class="p-2 bd-highlight"><b>DATE:</b><?= $date; ?></div>
    <div class="p-2 bd-highlight"><b>AGE:</b>
      <font color=salmon size=+1><?php if (($nowyear - $year) < 1) { echo $mons . ' mons'; } else { echo $years . ' yrs'; }echo ' </font>(' . '' . $day . ' ' . $mon . ' ' . $year . ')' ?>&nbsp;
    </div>
    <div class="p-2 bd-highlight d-none d-md-block"><strong>Gender:</strong> <?= $gender ?>&nbsp;</div>
    <div class="p-2 bd-highlight"><strong>CODE:</strong><b style="color: salmon;"><?= $rowlast['client_id']; ?></b></div>
    <div class="p-2 bd-highlight d-none d-md-block"><strong>Insurance:</strong> (<?= $rowlast['insurance'] . ' : ' . $rowlast['insurance_code'] ?>)&nbsp;</div>
    <div class="p-2 bd-highlight d-none d-md-block"><strong>Tel:</strong> <?= $rowlast['tel']; ?>&nbsp;</div>
    <div class="p-2 bd-highlight d-none d-md-block"><strong>Prisoner:</strong><?= $rowlast['prisoner'] ?>&nbsp;</div>
    <div class="p-2 bd-highlight d-none d-md-block"><strong>Disabilty:</strong> <?= $rowlast['disability'] ?>&nbsp;</div>
    <div class="p-2 bd-highlight d-none d-md-block"><strong>UPID:</strong> 
      <?php 
          if (!$upid) {
            echo '<span style="color:salmon;">No UPID</span>';
          } else {
            $upid = $upid['upid'];
          }
      ?>&nbsp;
    </div>
<?php endif;
else:
  echo '<span color=salmon>This Patient has no UPID</span>';
endif;
?>