<?php

function client_identity($code,$date){
  global $link;
  $client_identity = mysqli_query($link, "SELECT DISTINCT *  FROM clients WHERE client_id=$code");
  if (!$client_identity) {
    die('Could not get data: 6' . mysqli_error($link));
  }
  while ($rowlast = mysqli_fetch_array($client_identity, MYSQLI_ASSOC)) {
    $day = date('d', strtotime($rowlast['age']));
    $mon = date('F', strtotime($rowlast['age']));
    $year = date('Y', strtotime($rowlast['age']));
    $nowyear= date('Y');
    $dobDateTime = new DateTime($rowlast['age']);
    $currentDate = new DateTime();
    $diff = $currentDate->diff($dobDateTime);
    $mons = $diff->m;
    $years = $diff->y;
    $gender = $rowlast['sex'];
    $nida = $rowlast['nida'];

    if(strlen($nida) >= 16)
    $upids = mysqli_query($link, "SELECT upid FROM upids WHERE document_number='$nida'");
    else
    $upids = mysqli_query($link, "SELECT upid FROM upids WHERE document_type='TEMPID' AND client_id = $code");
    $upid = mysqli_fetch_array($upids, MYSQLI_ASSOC);
    if ($upid == 0) {
      echo '<span color=salmon>This Patient has no UPID</span>';
    } else {
      $upid = $upid['upid'];
    }
  ?> 
     <div class="row h5 bg-light border border-light p-2 rounded">
       <div class="p-2 bd-highlight"><b><?= strtoupper($rowlast['beneficiary']);?></b></div>
       <div class="p-2 bd-highlight d-none d-md-block">- <?= $rowlast['famille'];?></div>
       <div class="p-2 bd-highlight"><b>DATE:</b><?= $date;?></div>
       <div class="p-2 bd-highlight"><b>AGE:</b><font color=salmon size=+1><?php if(($nowyear-$year)<1) {echo $mons.' mons';}else{echo $years.' yrs';}  echo' </font>(' . '' . $day . ' ' . $mon . ' ' . $year . ')' ?>&nbsp;</div>
       <div class="p-2 bd-highlight d-none d-md-block"><strong>Gender:</strong> <?= $gender ?>&nbsp;</div>
       <!-- <div class="p-2 bd-highlight d-none d-md-block"><strong>Phone:</strong> <?= $rowlast['tel'] ?>&nbsp;</div> -->
       <div class="p-2 bd-highlight"><strong>CODE:</strong><b style="color: salmon;"><?= $rowlast['client_id'];?></b></div>
       <div class="p-2 bd-highlight d-none d-md-block"><strong>Insurance:</strong> (<?= $rowlast['insurance'].' : '.$rowlast['insurance_code'] ?>)&nbsp;</div>
       <div class="p-2 bd-highlight d-none d-md-block"><strong>Tel:</strong> <?= $rowlast['tel']; ?>&nbsp;</div>
       <div class="p-2 bd-highlight d-none d-md-block"><strong>Prisoner:</strong><?= $rowlast['prisoner'] ?>&nbsp;</div>
       <div class="p-2 bd-highlight d-none d-md-block"><strong>Disabilty:</strong> <?= $rowlast['disability'] ?>&nbsp;</div>
       <div class="p-2 bd-highlight d-none d-md-block"><strong>UPID:</strong> <?= $upid ?>&nbsp;</div>

       <!-- <div class="p-2 bd-highlight d-none d-md-block">UPDATE</div> -->

     </div>
  <?php
  }
}
