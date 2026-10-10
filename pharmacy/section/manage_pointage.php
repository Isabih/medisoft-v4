<?php

function identification($code, $date, $pending, $link)
{
  if ($code == 0) {
    echo '<div class="row">
    <div class="col-md-4 col-lg-8 bd-highlight mb-3 border border-body rounded bg-name">
    <h5>Please select patient</>
    </div>
    </div>';
  } else {
?>
    <!-- <div class="card-header"> -->
    <div class="row">
      <div class="col-md-4 col-lg-8  bg-light mb-3 border border-info rounded bg-name">
        <?php
        global $link;
        $client_identity = mysqli_query($link, "SELECT DISTINCT *  
        FROM patients 
        LEFT JOIN insurance_patients ON patients.insurance_id = insurance_patients.id
        LEFT JOIN insurances ON insurance_patients.insu_id = insurances.id
        
        WHERE patient_id='$code'");
        if (!$client_identity) {
          die('Could not get data: 6' . mysqli_error($link));
        }
        while ($rowlast = mysqli_fetch_array($client_identity, MYSQLI_ASSOC)) {
          $day = date('d', strtotime($rowlast['age']));
          $mon = date('F', strtotime($rowlast['age']));
          $year = date('Y', strtotime($rowlast['age']));
          $nowyear = date('Y');
          $dobDateTime = new DateTime($rowlast['age']);
          $currentDate = new DateTime();
          $diff = $currentDate->diff($dobDateTime);
          $mons = $diff->m;
          $years = $diff->y;
        ?>
          <div class="p-2 bd-highlight">&nbsp;<b>NAME</b>&nbsp;:&nbsp;<b><?= strtoupper($rowlast['beneficiary']); ?></b>
          </div>
          <div class="p-2 bd-highlight d-none d-md-block">&nbsp;<b>(<?= $rowlast['insurance']; ?></b>:&nbsp;-
            <?= $rowlast['famille']; ?>&nbsp;)</div>
          <div class="p-2 bd-highlight">&nbsp;<b>DATE</b>&nbsp;:&nbsp;<?= $date; ?> ,
            &nbsp;<b>AGE</b>&nbsp;:&nbsp;<font color="#F00">
              <?php if (($nowyear - $year) <= 1 || $mons > 12) {
                echo $mons . ' mons';
              } else {
                echo $years . ' yrs';
              }
              echo ' </font>' //. '(' . $day . ' ' . $mon . ' ' . $year . ')' 
              ?>&nbsp;
          </div>
          <div class="p-2 bd-highlight d-none d-md-block"><b>PHONE</b>&nbsp;:&nbsp;<?= $rowlast['tel']; ?></div>
      </div>
      <div class="col-md-3">
        <div class="row">
          <div class="col-12 mx-2 border border-secondary rounded">
            <div class="p-2 bd-highlight"><b>CODE</b>:&nbsp;<font color="salmon" size=+2>
                <?= $code; ?></font>
            </div>
            <div class="p-2 bd-highlight d-none d-md-block">
              <font size=+2><b>CAT</b>:&nbsp;<?= $rowlast['insurance_id']; ?></font>
            </div>
            <div class="p-2 bd-highlight d-none d-md-block"><b>Pending</b>:<font color="salmon" size=+2><span
                  style="background:indigo;padding:3px;border-radius: 4px; margin:3px;"><?= $pending; ?></span>
              </font>
            </div>
          </div>
        </div>
      </div>
    <?php } ?>
    </div>
    <!-- </div> -->

  <?php
  }
}

function diag_nurse($code, $link)
{
  if ($code == 0) {
    echo '<div class="row">
    <div class="col-md-4 col-lg-8 bd-highlight mb-3 border border-body rounded bg-name">
    <h5>...</>
    </div>
    </div>';
  } else {
  ?>
    <!-- <div class="card-header"> -->
    <div class="row">
      <div class="col-md-12 col-lg-8  bg-light mb-3 border border-info rounded bg-name">
        <?php
        global $link;
        $today = date('Y-m-d');
        $client_identity = mysqli_query($link, "SELECT DISTINCT *  FROM diag_client,diags,users WHERE client_id='$code' AND date='$today' AND diag_client.diag_id=diags.id AND users.id = diag_client.user");
        if (mysqli_num_rows($client_identity) != 0) {
          // $nurse=mysqli_fetch_array($client_identity, MYSQLI_ASSOC);
          while ($rowlast = mysqli_fetch_array($client_identity, MYSQLI_ASSOC)) {
            $nurse = $rowlast['fullname'];
        ?>
            <div class="p-2 bd-highlight d-none d-md-block">Diagnostic :&nbsp;(<font color=salmon size=+2>
                <?= $rowlast['french']; ?></font>)</div>
          <?php } ?>
          <div class="p-2 bd-highlight">&nbsp;<b>Treated by:</b>&nbsp;&nbsp;<b><?= strtoupper($nurse); ?></b></div>

        <?php
        } else {
          echo '<font color=salmon size=+3> The Patient Have no Diagnostic</font>';
        }
        ?>
      </div>
    </div>
    <!-- </div> -->

<?php
  }
}
