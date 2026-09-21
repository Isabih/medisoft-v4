<?php

if (isset($_POST['laboratory_id'])) {
  $labo_name = $_POST['act_name'];
  $labo_id = $_POST['laboratory_id'];
  $code = $_POST['code'];
  $date = $_POST['date'];
  if($labo_id!=234){
    mysqli_query($link, "DELETE FROM `lab_results` WHERE `act`='$labo_name' AND client_id=$code AND date='$date'");
  }else
  {
    mysqli_query($link, "DELETE FROM `lab_results` WHERE `act` IN ('234','286', '277', '276', '274', '269', '270', '315', '317', '316', '283', '278', '271') AND client_id=$code AND date='$date'");
  }
}
?>
<script src="./laboratory/js/manage_laboratory.js"></script>
<script src="js/manage_laboratory.js"></script>
<?php

function text_input($col, $placeholder, $label, $flex, $footer, $type, $insu, $code, $date, $service)
{
?>
  <div class="col-md-<?= $col; ?> my-2" style="display: <?= $flex; ?>;">
    <input type="text" class="form-control border border-success p-2" id="search-box-<?= $type; ?>" oninput="get<?= $type; ?>(this.value,'<?= $type; ?>',<?= $code; ?>,'<?= $insu; ?>','<?= $date; ?>',<?= $service; ?>)" name="<?= $type; ?>" placeholder="<?= $placeholder; ?>" required />   
    &nbsp;<label for="name" class="mt-2"><?= $label; ?></label>
    <input type="hidden" value="<?= $code; ?>" name="code" />
    <input type="hidden" value="<?= $insu; ?>" name="insu" />
    <input type="hidden" value="<?= $date; ?>" name="date" />
    <input type="hidden" value="<?= $service; ?>" name="service" />
  </div>
  <?php if ($footer == "footer") { ?>
    <div class="col-md-1 mt-2">
      <button type="submit" class="btn btn-primary">OK</button>
    </div>
  <?php } ?>
  &nbsp;<div id="suggesstion-box-<?= $type; ?>"></div>
<?php
}

function identification($code, $link, $date)
{
  if ($code == 0) {
    echo '<div class="row">
    <div class="col-md-4 col-lg-8 bd-highlight mb-3 border border-body rounded bg-name">
    <h5>Please select patient</>
    </div>
    </div>';
  } else {
    ?>
    <div class="row mx-3">
      <div class="col-md-4 col-lg-11 text-sm bg-light mb-3 border border-light rounded bg-name">
        <?php
        global $link;
        $client_identity = mysqli_query($link, "SELECT DISTINCT *  FROM patients WHERE client_id='$code'");
        if (!$client_identity) {
          die('Could not get data: 6' . mysqli_error($link));
        }
        while ($rowlast = mysqli_fetch_array($client_identity, MYSQLI_ASSOC)) {
          $day = date('d', strtotime($rowlast['age']));
          $mon = date('M', strtotime($rowlast['age']));
          $year = date('Y', strtotime($rowlast['age']));
          $nowyear = date('Y');
          $dobDateTime = new DateTime($rowlast['age']);
          $currentDate = new DateTime();
          $diff = $currentDate->diff($dobDateTime);
          $mons = $diff->m;
          $years = $diff->y;
          $sect=$rowlast['sector'];
          $cell=$rowlast['cellule'];
          $vil=$rowlast['village'];
          $sector = mysqli_query($link, "SELECT DISTINCT *  FROM sectors_client WHERE sector_id='$sect'");
          $rowsector = mysqli_fetch_array($sector, MYSQLI_ASSOC);
          $cell = mysqli_query($link, "SELECT DISTINCT *  FROM cells_client WHERE cell_id='$cell'");
          $rowcell = mysqli_fetch_array($cell, MYSQLI_ASSOC);
          $village = mysqli_query($link, "SELECT DISTINCT *  FROM villages WHERE village_id='$vil'");
          $rowvil = mysqli_fetch_array($village, MYSQLI_ASSOC)
          ?>
          <div class="row">
            <div class="col-md-4 border border-warning rounded m-1"  style="font-size:12px;">
              <div class="p-1 bd-highlight">
                &nbsp;<b>NAME</b>&nbsp;:&nbsp;<b><?= strtoupper($rowlast['beneficiary']); ?></b>
              </div>
              <div class="p-1 bd-highlight d-none d-md-block">
                &nbsp;<b>(<?= $rowlast['insurance']; ?></b>:&nbsp;- <?= $rowlast['famille']; ?>&nbsp;)
              </div>
              <div class="p-1 bd-highlight">
                &nbsp;<b>Chef de Famille</b>&nbsp;:&nbsp;<?= strtoupper($rowlast['chef']); ?>
              </div>
              <div class="p-1 bd-highlight">
                &nbsp;<b>AGE</b>&nbsp;:&nbsp;<font color="#F00">
                  <?php if (($nowyear - $year) <= 1 || $mons > 12) {
                    echo $mons . ' mons';
                  } else {
                    echo $years . ' yrs';
                  }
                  echo ' </font>' . '(' . $day . ' ' . $mon . ' ' . $year . ')';
                  ?>&nbsp;
              </div>
            </div>
            <div class="col-md-3 border border-warning rounded mx-4 my-1" style="font-size:12px;">
              <div class="p-1 bd-highlight">
                &nbsp;<b>District</b>&nbsp;:&nbsp;<?= strtoupper($rowlast['district']); ?>
              </div>
              <div class="p-1 bd-highlight">
                &nbsp;<b>Sector</b>&nbsp;:&nbsp;<?= strtoupper($rowsector['sector']); ?>
              </div>
              <div class="p-1 bd-highlight">
                &nbsp;<b>Cell</b>&nbsp;:&nbsp;<?= strtoupper($rowcell['cell']); ?>
              </div>
              <div class="p-1 bd-highlight">
                &nbsp;<b>Village</b>&nbsp;:&nbsp;<?= strtoupper($rowvil['village']); ?>
              </div>

            </div>
            <div class="col-md-3 border border-warning rounded m-1" style="font-size:10px;">
              <div class="p-1 bd-highlight">
                <b>CODE</b>:&nbsp;<font color="salmon" size=+2><?= $rowlast['client_id']; ?></font>
              </div>
              <div class="p-1 bd-highlight">
                &nbsp;<b>DATE</b>&nbsp;:&nbsp;<?= $date; ?>
              </div>
              <div class="p-1 bd-highlight">
                &nbsp;<b>PHONE</b>&nbsp;:&nbsp;<?= strtoupper($rowlast['tel']); ?>
              </div>
              <div class="p-1 bd-highlight d-none d-md-block">
                <b>CATEGORY</b>:&nbsp;<font color="salmon" size=+2><?= $rowlast['categorie']; ?></font>
              </div>
            </div>
          </div>
        <?php } ?>
      </div>
    </div>
    <?php
  }
}

function nfs_details($i, $code, $date)
{
  global $link;

  $retvalpricex = mysqli_query($link, "SELECT * FROM acts WHERE act_id IN ('184','185','186','187','188','189','315','317','316','283','278','271','318')");
  if (!$retvalpricex) {
    die('Could not get data: ' . mysqli_error($link));
  }
  while ($rowpx = mysqli_fetch_array($retvalpricex, MYSQLI_ASSOC)) {
    $act = $rowpx['act'];
    $com = "SELECT * FROM lab_results WHERE lab_results.client_id='$code' AND lab_results.date='$date' AND act='$act'";
    $com_run = mysqli_query($link, $com);
    if (!$com_run) {
      die('Could not get data:' . mysqli_error($link));
    }
    if (mysqli_num_rows($com_run) > 0) {
      while ($rws = mysqli_fetch_array($com_run, MYSQLI_ASSOC)) {
        $result = $rws['result'];
        $lab_id = $rws['result_id'];
        $lb = ($rws['unit_label'] == '0.0-0.0 unit') ? '' : $rws['unit_label'];
        $lu = ($rws['less_unit'] == 0) ? '' : $rws['less_unit'];
        $lg = ($rws['great_unit'] == 0) ? '' : $rws['great_unit'];
        if ($rowpx['act_id'] == '234') {
          echo "<div class=\"col-md-3 rounded bg-light m-1 p-2\" style='text-align: left'>";
          echo $rowpx['act'];
          echo "</div>";
        } else {
          echo "<div class=\"col-md-3 rounded bg-light m-1 p-2\" style='text-align: left;display:flex;'>";
          echo '-' . $rowpx['act'] . '(<font color="#0033FF">' . $result . '</font>) ' . $lb;
          // . $lu . ' - ' . $lg . ' ' 
          echo '<form action="" method="post">
          <input type="hidden" value="' . $code . '" name="code" />
          <input type="hidden" value="' . date('Y-m-d') . '" name="date" />
          ';
          echo '<input type="hidden" name="sympto_id" value="' . $lab_id . '">';
          echo '<input class="m-2" type="image" src="../img/del.png" style=" border:0px solid #FFF;">';
          echo '</form>';
          echo "</div>";
        }
      }
    } else {
      if ($rowpx['act_id'] == '234') {
        echo "<div class=\"col-md-3 rounded bg-light m-1 p-2\" style='text-align: left'>";
        echo $rowpx['act'];
        echo "</div>";
      } else {
        echo "<div class=\"col-md-3 rounded bg-light m-1 p-2\" style='text-align: left'>";
        echo '-' . $rowpx['act'];
        echo "</div>";
      }
      //   }
    }
  }
}

function card_laboratory($link, $insu, $code, $date, $service)
{
  $locked = isset($GLOBALS['laboratory_answers_locked'])
    ? (bool) $GLOBALS['laboratory_answers_locked']
    : false;
?>
  <div class="card-body">
    <?php if ($locked): ?>
      <div
        class="mx-3 my-4 p-4 text-center border border-warning rounded"
        style="background:#fff3cd;color:#664d03;min-height:220px;display:flex;align-items:center;justify-content:center;"
      >
        <div>
          <div style="font-size:42px;line-height:1;margin-bottom:14px;">&#9888;</div>
          <h4 style="font-weight:700;margin-bottom:12px;">Payment Required</h4>
          <p style="font-size:16px;margin-bottom:8px;">
            This is a private patient and the laboratory services have not been paid.
          </p>
          <p style="font-size:15px;margin:0;">
            Please send the patient to the cashier. Requested examinations and result fields will become available after payment is confirmed.
          </p>
        </div>
      </div>
    <?php else: ?>
      <form method="post" action="">
        <div class="row" id="laboratory_entry" style="font-size:12px;">
          <?php
          echo '<div class="col-md-11">';
          text_input(11, 'Examens de Labo', '', 'flex', '', 'consum', $insu, $code, $date, $service);
          echo '</div>';

          echo '<div class="col-md-11 border border-secondary rounded bg-light" id="laboratory_res">';
          examin($link, $code, $date, $service);
          echo '</div>';
          ?>
        </div>
      </form>
    <?php endif; ?>
  </div>
<?php
}

function pos_neg($i, $locked = false, $selected = null)
{
  // Reflect a previously saved lab_results.pos_neg_result value, the same way
  // result() below already reads it - otherwise this select always looks blank
  // on reload even when a result was successfully saved.
  $selected = ($selected === null || $selected === '') ? '' : (string) $selected;
?>
  <select class="form-control rounded border border-primary" id="dataResult<?= $i; ?>" name="dataResult"
    oninput="insertData(<?= $i; ?>)"
    <?= $locked ? 'disabled style="opacity:0.55;cursor:not-allowed;background:#e9ecef;" title="Payment required before entering results"' : 'required' ?>>
    <option value=""></option>
    <option value="1" <?= $selected === '1' ? 'selected' : '' ?>>Positif</option>
    <option value="3" <?= $selected === '3' ? 'selected' : '' ?>>Negatif</option>
    <option value="2" <?= $selected === '2' ? 'selected' : '' ?>>Others</option>
    <option value="4" <?= $selected === '4' ? 'selected' : '' ?>>Not Done</option>
  </select>
<?php
}

function groupe($i, $locked = false, $selected = null)
{
  // Same fix as pos_neg(): for exam_id 14/241, process.php stores the picked
  // blood group in both comment and pos_neg_result, so $selected (passed as
  // the saved pos_neg_result) is the group code itself, e.g. "A-".
  $selected = ($selected === null) ? '' : (string) $selected;
?>
  <select class="form-control rounded border border-primary" id="dataResult<?= $i; ?>" name="dataResult"
    oninput="insertData(<?= $i; ?>)"
    <?= $locked ? 'disabled style="opacity:0.55;cursor:not-allowed;background:#e9ecef;" title="Payment required before entering results"' : 'required' ?>>
    <option value=""></option>
    <option value="A-" <?= $selected === 'A-' ? 'selected' : '' ?>>A-</option>
    <option value="A+" <?= $selected === 'A+' ? 'selected' : '' ?>>A+</option>
    <option value="B-" <?= $selected === 'B-' ? 'selected' : '' ?>>B-</option>
    <option value="B+" <?= $selected === 'B+' ? 'selected' : '' ?>>B+</option>
    <option value="AB-" <?= $selected === 'AB-' ? 'selected' : '' ?>>AB-</option>
    <option value="AB+" <?= $selected === 'AB+' ? 'selected' : '' ?>>AB+</option>
    <option value="O-" <?= $selected === 'O-' ? 'selected' : '' ?>>O-</option>
    <option value="O+" <?= $selected === 'O+' ? 'selected' : '' ?>>O+</option>
  </select>
<?php
}

function result_blood_group($result)
{
  if ($result == 1) {
    echo '<font color="#0033FF">A-</font>)';
  }
  if ($result == 2) {
    echo '<font color="#0033FF">A+</font>)';
  }
  if ($result == 3) {
    echo '<font color="#0033FF">B-</font>)';
  }
  if ($result == 4) {
    echo '<font color="#0033FF">B+</font>)';
  }
  if ($result == 5) {
    echo '<font color="#0033FF">AB-</font>)';
  }
  if ($result == 6) {
    echo '<font color="#0033FF">AB+</font>)';
  }
  if ($result == 7) {
    echo '<font color="#0033FF">O-</font>)';
  }
  if ($result == 8) {
    echo '<font color="#0033FF">0+</font>)';
  }
}

function normal_input($row, $bg, $id, $date, $service, $nurse, $i, $item)
{
  $lb = ($row['unit_label'] == '0.0-0.0 unit') ? '' : $row['unit_label'];
  $lu = ($row['less_unit'] == 0) ? '' : $row['less_unit'];
  $lg = ($row['great_unit'] == 0) ? '' : $row['great_unit'];
  global $link;
  $locked = isset($GLOBALS['laboratory_answers_locked']) ? (bool) $GLOBALS['laboratory_answers_locked'] : false;

  // Look up any already-saved result for this exact client/date/exam so the
  // select and comment box below can reflect it instead of always starting blank.
  $existingResult = null;
  $existingComment = null;
  $existingRes = mysqli_query($link, "SELECT pos_neg_result, comment FROM lab_results WHERE client_id='$id' AND date='$date' AND exam_id=$item");
  if ($existingRes && ($existingRowData = mysqli_fetch_array($existingRes, MYSQLI_ASSOC))) {
    $existingResult = $existingRowData['pos_neg_result'];
    $existingComment = $existingRowData['comment'];
  }

  ?>
    <div class="row"  style="font-size:12px;">
      <div class="col m-1 d-inline-flex" style="background-color: <?= $bg; ?>;">
        <div class="col-md-5 pt-2">
          <label for="exampleInput" class="form-label" style="text-align:center;"><?= $row['act'] ?></label>
        </div>
        <!-- <div class="col-md-3 m-1"> -->
        <?php
          if ($item == '500'||$item == '501' || $item == '502' || $item == '503' || $item == '504' || $item == '505' 
          || $item == '506' || $item == '507' || $item == '508' || $item == '509' || $item == '510' || $item == '511' 
          || $item == '512' || $item == '513' || $item == '514' || $item == '515' || $item == '516' || $item == '517' 
          || $item == '518' || $item == '519' || $item == '520' || $item == '521' || $item == '522' || $item == '523' || $item == '524') {
            echo'<div class="col-md-2 m-1">';
            // groupe($i, $locked);
            ?>
            <input type="hidden" value="2"  id="dataResult<?= $i; ?>" name="dataResult" oninput="insertData(<?= $i; ?>)">

            <input value="" height="145" type="text" class="form-control rounded border border-primary" id="dataComment<?= $i; ?>" name="dataComment" placeholder="0.0-0.0 unit nn" oninput="insertData(<?= $i; ?>)" <?= $locked ? 'disabled readonly style="opacity:0.55;cursor:not-allowed;background:#e9ecef;" title="Payment required before entering results"' : '' ?>>
            </div>
            <div class="col-md-2 m-1">
            </div>

            <?php
          } elseif ($item == '14' || $item == '241') {
            echo'<div class="col-md-2 m-1">';
            groupe($i, $locked, $existingResult);
            ?>
            <input value="<?= htmlspecialchars((string) ($existingComment ?? '')) ?>" height="145" type="hidden" class="form-control rounded border border-primary" id="dataComment<?= $i; ?>" name="dataComment" placeholder="Comment" oninput="insertData(<?= $i; ?>)" <?= $locked ? 'disabled readonly style="opacity:0.55;cursor:not-allowed;background:#e9ecef;" title="Payment required before entering results"' : '' ?>>
            </div>
            <div class="col-md-2 m-1">
            </div>

            <?php
          } else {
            echo'<div class="col-md-2 m-1">';
            pos_neg($i, $locked, $existingResult);
            ?>
            </div>

            <div class="col-md-2 m-1">
            <input value="<?= htmlspecialchars((string) ($existingComment ?? '')) ?>" height="145" type="text" class="form-control rounded border border-primary" id="dataComment<?= $i; ?>" name="dataComment" placeholder="Comment" oninput="insertData(<?= $i; ?>)" <?= $locked ? 'disabled readonly style="opacity:0.55;cursor:not-allowed;background:#e9ecef;" title="Payment required before entering results"' : '' ?>>
            </div>
          <?php } ?>
          <input type="hidden" id="dataId" name="dataId" value="<?= $id ?>" oninput="insertData()">
          <input type="hidden" id="dataDate" name="dataDate" value="<?= $date ?>" oninput="insertData()">
          <input type="hidden" id="dataAct<?= $i; ?>" name="dataAct" value="<?= $item ?>" oninput="insertData()">
          <input type="hidden" id="dataService" name="dataService" value="<?= $service ?>" oninput="insertData()">
          <input type="hidden" id="dataUser" name="dataUser" value="<?= $nurse ?>" oninput="insertData()">

        <div class="col-md-2 bg-black mx-3 pt-2" id="cmt_result<?= $i; ?>">
          <?php 
          result($link,$id,$date,$item); 
          echo '&nbsp;('.$lu . ' - ' . $lg.')' ;
          ?>
        </div>
        <!-- <div class="col-md-3 bg-black mr-3 pt-2"> -->
          <?//=  $item;//$lu . ' - ' . $lg . ' ' . ?>
        <!-- </div> -->
      </div>
    </div>
  <?php
}

function diag_nurse($link,$code)
{
  if ($code == 0) {
    echo '<div class="col-md-2 col-lg-5 bd-highlight mb-3 border border-body rounded bg-name">
    <h5>...</h5>
    </div>';
  } else {
    ?>
    <div class="col-md-6 col-lg-4  bg-light m-2 border border-info rounded bg-name">
      <?php
      global $link;$today=date('Y-m-d');
      $client_identity = mysqli_query($link, "SELECT DISTINCT *  FROM diag_client,diags,users WHERE client_id='$code' AND date='$today' AND diag_client.diag_id=diags.id AND diag_client.user=users.id");
      if(mysqli_num_rows($client_identity)!=0){
        // $nurse=mysqli_fetch_array($client_identity, MYSQLI_ASSOC);
        while ($rowlast = mysqli_fetch_array($client_identity, MYSQLI_ASSOC)) {
          $nurse=$rowlast['fullname'];
          ?>
          <!-- <div class="p-2 bd-highlight d-none d-md-block">Diagnostic :&nbsp;(<font color=salmon size=+2><?php //$rowlast['french']; ?></font>)</div> -->
          <?php }?>
          <div class="p-2 bd-highlight">&nbsp;<b>Treated by</b>&nbsp;:&nbsp;<b><?= substr(strtoupper($nurse),0,25); ?></b></div>

          <?php
      }else{
        echo'<font color=salmon size=+2> No Diagnostic</font>';
      }
      ?>
    </div>     
    <?php
  }
}

function result($link,$code,$date,$item)
{
  $result = mysqli_query($link, "SELECT comment,pos_neg_result,exam_id FROM lab_results WHERE client_id='$code' AND date='$date' AND exam_id=$item");
  while ($rowres = mysqli_fetch_array($result, MYSQLI_ASSOC)) {
    // if($rowres['pos_neg_result']!=1 || $rowres['pos_neg_result']!=3)
    if($rowres['pos_neg_result']==3 || $rowres['pos_neg_result']==1){
      if($rowres['pos_neg_result'] == 3)
      echo '<font size=+1 color=#006600>Negatif</font>';
      elseif($rowres['pos_neg_result'] == 1)
      echo '<font size=+1 color=#FF0000>Positif</font>';
    }else{
      if($rowres['exam_id'] == 14 || $rowres['exam_id'] == 241)
      echo '<font size=+1 color=#FF00FF>'.$rowres['comment'].'</font>';
      elseif($rowres['pos_neg_result'] == 4)
      echo '<font size=+1 color=#0033FF>Not Done</font>';
      else
      echo '<font size=+1 color=#0033FF>'.$rowres['comment'].'</font>';
    }
  }
}

function sending_sms($link,$id, $date){
  if(isset($_POST['sms'])){
    $code = $_POST['code'];
    if(empty($date))
    $date = date("Y-m-d");
    $sql="UPDATE orders SET discharge=2 where date='$date' and client_id=$code";
    if ($link->query($sql) === TRUE) {
      echo "";
    } else {
      echo "Error updating record: " . $link->error;
    }
    $defper = "SELECT * FROM patients where patient_id = '$code'";
    $retvalper = mysqli_query($link,$defper);
    if(! $retvalper ){ die('Could not get data: ' . mysqli_error($link)); }                     
    $data = mysqli_fetch_array($retvalper, MYSQLI_ASSOC);
     $phone = "+25".$data['tel']; 
    $sender = "Remera HC";
    $name= $data['beneficiary'];
    $message = $name.", Ibisubizo byawe byabonetse wabisanga kwa muganga wakwakiriye. Murakoze!....."; //ASCII UTF-8
    include("../include/sms.php"); 
    $defper = "INSERT INTO sms (client_id,phone,date) VALUES ($code,$phone,'$date')";
    $retvalper = mysqli_query($link,$defper);
    if( !$retvalper ){ die('Could not get data:6 ' . mysqli_error($link)); }  
  }
  echo'<input type="hidden" name="sms">';
  echo'<input type="hidden" value="'.$id.'" name="code">';
  $defpera = "SELECT * FROM lab_results,patients where lab_results.client_id=patients.patient_id AND lab_results.client_id = '$id' AND lab_results.date='$date'";
  $retvalpera = mysqli_query($link,$defpera);
  if(! $retvalpera ){ die('Could not get data: ' . mysqli_error($link)); }  
  $dat = mysqli_fetch_array($retvalpera, MYSQLI_ASSOC);
  if(!empty($dat['exam_id']))
  $pho=$dat['tel'];
  if(mysqli_num_rows($retvalpera)>0){
    if(!$sock=@fsockopen('www.google.com',80)){
      echo '<button class="btn btn-danger m-1" type="submit"><del>no internet</del></button>';
    }else{
      if(strlen($pho)==10){
        $defp = "SELECT * FROM sms where client_id = '$id' AND date='$date'";
        $retvalp = mysqli_query($link,$defp);
        if(! $retvalp ){ die('Could not get data: ' . mysqli_error($link)); }  
        if(mysqli_num_rows($retvalp)>0){
          echo '<span class="btn btn-light text-info"><b>Message sent!</b></span>';
        }else{
          echo'<button class="btn btn-secondary m-1" name="submit" type="submit">SEND SMS</button>';
        }
      }else{
        echo '<span class="btn btn-light text-danger"><u>'.$pho.'</u> incorrect phone.</span>';
      }
    }
  } 
}

function discharge($link,$id, $date){
  $locked = isset($GLOBALS['laboratory_answers_locked']) ? (bool) $GLOBALS['laboratory_answers_locked'] : false;
  if(isset($_POST['discharge'])){
    if ($locked) {
      echo '<div class="alert alert-danger py-1 px-2">Payment is required before completing laboratory results.</div>';
    } else {
      $code = (int) $_POST['code'];
      $safeDate = mysqli_real_escape_string($link, (string) $_POST['date']);
      $sql="UPDATE orders SET discharge=2 where date='$safeDate' and client_id=$code";
      if ($link->query($sql) !== TRUE) {
        echo "Error updating record: " . $link->error;
      }
    }
  }
?>
  <input type="hidden" value="<?=$id?>" name="code">
  <input type="hidden" value="<?=htmlspecialchars((string)$date, ENT_QUOTES, 'UTF-8')?>" name="date">
  <button class="btn btn-warning m-1" name="discharge" type="submit"
    <?= $locked ? 'disabled style="opacity:0.6;cursor:not-allowed;" title="Payment required before completing laboratory results"' : '' ?>>Complete</button>
<?php
}
