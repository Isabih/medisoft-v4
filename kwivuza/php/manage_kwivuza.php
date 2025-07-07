
<?php
error_reporting(1|0);

if (isset($_GET["action"]) && $_GET["action"] == "search") {
  searchPatient($_GET["date"], $_GET["tag"]);
}

if (isset($_GET["action"]) && $_GET["action"] == "searchDate") {
  searchPatientDate($_GET["date"], $_GET["id"], $_GET["tag"]);
}

if (isset($_GET["action"]) && $_GET["tag"] == "PATIENT_ID") {
  searchPatientCode($_GET["id"], $_GET["tag"]);
}

if (isset($_GET['action']) && $_GET['action'] == "update_cache") {
  updateCache($_GET['id'], $_GET['date']);
}

if (isset($_GET['action']) && $_GET['action'] == "update_voucher") {
  updateVouch($_GET['id'], $_GET['date'], $_GET['voucher']);
}

if (isset($_POST['datecode'])) {
  searchPatientCode($_POST["date_id"],'PATIENT_ID');
}

if (isset($_GET['action']) && $_GET['action'] == "searchdatecode") {
  $id=$_GET['id'];
  require('../../link1.php');
  echo '<select name="date_code" style="width: 140px;padding: 6px 6px;border-radius:5px;" onchange="searchPatientDate(this.value, '.$id.' ,\'PATIENT_DATE\');">';
  $result = mysqli_query($con, "SELECT DISTINCT date FROM orders WHERE client_id = '$id' ORDER BY date DESC");
    while ($row = mysqli_fetch_array($result)) {      
      $dated = $row['date'];
      echo '<option>'.$dated.'</option>';
      // exit;
    }
    echo '</select>';
}

function searchPatient($date, $column)
{
  require "../../link1.php";
  if ($con) {
    $seq_no = 0;
    if ($column == "PATIENT_DATE") {
      $resultc = mysqli_query($con, "SELECT count(DISTINCT client_id ) as num FROM orders WHERE date = '$date'");
      while ($row1 = mysqli_fetch_array($resultc)) {
        $cnt = $row1['num'];
      }

      $resultcd = mysqli_query($con, "SELECT count(DISTINCT client_id ) as num FROM orders WHERE date = '$date' AND voucher_rssb !=0");
      while ($row1a = mysqli_fetch_array($resultcd)) {
        $cnta = $row1a['num'];
      }

      $per = date('F-Y', strtotime($date));
      $resmon = mysqli_query($con, "SELECT count(DISTINCT client_id ) as num FROM orders WHERE period = '$per'");
      while ($rowq = mysqli_fetch_array($resmon)) {
        $mon = $rowq['num'];
      }

      $resmona = mysqli_query($con, "SELECT count(DISTINCT client_id ) as num FROM orders WHERE period = '$per' AND voucher_rssb !=0");
      while ($rowqa = mysqli_fetch_array($resmona)) {
        $mona = $rowqa['num'];
      }
    }

    $result = mysqli_query($con, "SELECT DISTINCT client_id,date,voucher_rssb FROM orders WHERE date = '$date' LIMIT 1");
    while ($row = mysqli_fetch_array($result)) {
      $seq_no++;
      $id = $row['client_id'];
      $vou_rssb = $row['voucher_rssb'];
      showDateRow($row, $cnt, $cnta, $vou_rssb, $mon, $mona,1);
      $res = mysqli_query($con, "SELECT client_id,insurance_code,beneficiary FROM clients WHERE client_id =$id AND insurance='MUSA' ");
      while ($row11 = mysqli_fetch_array($res)) {
        showIdentifRow($row11);
      }
      showNurseRow($con, $id, $date);
      showDiagRow($con, $id, $date);
      showConsultRow($con, $id, $date);
      showLabRow($con, $id, $date);
      showMedRow($con, $id, $date);
      showConsumRow($con, $id, $date);
      showActRow($con, $id, $date);
      showHospRow($con, $id, $date);
      showReferRow($con, $id, $date);
      showAmbulanceRow($con, $id, $date);
      showButtons($id, $date);
    }
  }
}

function searchPatientDate($date, $ids, $column)
{
  require "../../link1.php";
  if ($con) {
    $seq_no = 0;
    if ($column == "PATIENT_DATE") {
      $resultc = mysqli_query($con, "SELECT count(DISTINCT client_id ) as num FROM orders WHERE date = '$date'");
      while ($row1 = mysqli_fetch_array($resultc)) {
        $cnt = $row1['num'];
      }

      $resultcd = mysqli_query($con, "SELECT count(DISTINCT client_id ) as num FROM orders WHERE date = '$date' AND voucher_rssb !=0");
      while ($row1a = mysqli_fetch_array($resultcd)) {
        $cnta = $row1a['num'];
      }

      $per = date('F-Y', strtotime($date));
      $resmon = mysqli_query($con, "SELECT count(DISTINCT client_id ) as num FROM orders WHERE period = '$per'");
      while ($rowq = mysqli_fetch_array($resmon)) {
        $mon = $rowq['num'];
      }

      $resmona = mysqli_query($con, "SELECT count(DISTINCT client_id ) as num FROM orders WHERE period = '$per' AND voucher_rssb !=0");
      while ($rowqa = mysqli_fetch_array($resmona)) {
        $mona = $rowqa['num'];
      }
    }

    $result = mysqli_query($con, "SELECT DISTINCT client_id,date,voucher_rssb FROM orders WHERE date = '$date' AND client_id='$ids' LIMIT 1");
    while ($row = mysqli_fetch_array($result)) {
      $seq_no++;
      $id = $row['client_id'];
      $vou_rssb = $row['voucher_rssb'];
      showDateRow($row, $cnt, $cnta, $vou_rssb, $mon, $mona,1);
      $res = mysqli_query($con, "SELECT client_id,insurance_code,beneficiary FROM clients WHERE client_id =$id AND insurance='MUSA' ");
      while ($row11 = mysqli_fetch_array($res)) {
        showIdentifRow($row11);
      }
      showNurseRow($con, $id, $date);
      showDiagRow($con, $id, $date);
      showConsultRow($con, $id, $date);
      showLabRow($con, $id, $date);
      showMedRow($con, $id, $date);
      showConsumRow($con, $id, $date);
      showActRow($con, $id, $date);
      showHospRow($con, $id, $date);
      showReferRow($con, $id, $date);
      showAmbulanceRow($con, $id, $date);
      showButtons($id, $date);
    }
  }
}

function searchPatientCode($id, $column)
{
  require "../../link1.php";
  if ($con) {
    $seq_no = 0;
    if ($column == "PATIENT_ID") {
      $resultc = mysqli_query($con, "SELECT count(DISTINCT client_id ) as num FROM orders WHERE client_id = '$id'");
      while ($row1 = mysqli_fetch_array($resultc)) {
        $cnt = $row1['num'];
      }

      $resultcd = mysqli_query($con, "SELECT count(DISTINCT client_id ) as num FROM orders WHERE client_id = '$id' AND voucher_rssb !=0");
      while ($row1a = mysqli_fetch_array($resultcd)) {
        $cnta = $row1a['num'];
      }
    }

    $result = mysqli_query($con, "SELECT DISTINCT client_id,date,voucher_rssb FROM orders WHERE client_id = '$id' ORDER BY date DESC LIMIT 1");
    while ($row = mysqli_fetch_array($result)) {
      $seq_no++;
      $idd = $row['client_id'];
      $dated = $row['date'];
      $vou_rssb = $row['voucher_rssb'];
      $per = date('F-Y', strtotime($dated));
      $resmon = mysqli_query($con, "SELECT count(DISTINCT client_id ) as num FROM orders WHERE period = '$per'");
      while ($rowq = mysqli_fetch_array($resmon)) {
        $mon = $rowq['num'];
      }

      $resmona = mysqli_query($con, "SELECT count(DISTINCT client_id ) as num FROM orders WHERE period = '$per' AND voucher_rssb !=0");
      while ($rowqa = mysqli_fetch_array($resmona)) {
        $mona = $rowqa['num'];
      }

      showDateRow($row, $cnt, $cnta, $vou_rssb, $mon, $mona,2);
      $res = mysqli_query($con, "SELECT client_id,insurance_code,beneficiary FROM clients WHERE client_id =$idd  AND insurance='MUSA' ");
      while ($row11 = mysqli_fetch_array($res)) {
        showIdentifRow($row11);
      }
      showNurseRow($con, $id, $dated);
      showDiagRow($con, $id, $dated);
      showConsultRow($con, $id, $dated);
      showLabRow($con, $id, $dated);
      showMedRow($con, $id, $dated);
      showConsumRow($con, $id, $dated);
      showActRow($con, $id, $dated);
      showHospRow($con, $id, $dated);
      showReferRow($con, $id, $dated);
      showAmbulanceRow($con, $id, $dated);
      showButtons2($id, $dated, $column);
    }
  }
}

function searchPatientCodeAndDate($id, $dat, $column)
{
  require "../../link1.php";
  if ($con) {
    $seq_no = 0;
    if ($column == "PATIENT_ID") {
      $resultc = mysqli_query($con, "SELECT count(DISTINCT client_id ) as num FROM orders WHERE client_id = '$id'");
      while ($row1 = mysqli_fetch_array($resultc)) {
        $cnt = $row1['num'];
      }

      $resultcd = mysqli_query($con, "SELECT count(DISTINCT client_id ) as num FROM orders WHERE client_id = '$id' AND voucher_rssb !=0");
      while ($row1a = mysqli_fetch_array($resultcd)) {
        $cnta = $row1a['num'];
      }
    }

    $result = mysqli_query($con, "SELECT DISTINCT client_id,date,voucher_rssb FROM orders WHERE client_id = '$id' ORDER BY date DESC LIMIT 1");
    while ($row = mysqli_fetch_array($result)) {
      $seq_no++;
      $idd = $row['client_id'];
      $dated = $row['date'];
      $vou_rssb = $row['voucher_rssb'];
      $per = date('F-Y', strtotime($dated));
      $resmon = mysqli_query($con, "SELECT count(DISTINCT client_id ) as num FROM orders WHERE period = '$per'");
      while ($rowq = mysqli_fetch_array($resmon)) {
        $mon = $rowq['num'];
      }

      $resmona = mysqli_query($con, "SELECT count(DISTINCT client_id ) as num FROM orders WHERE period = '$per' AND voucher_rssb !=0");
      while ($rowqa = mysqli_fetch_array($resmona)) {
        $mona = $rowqa['num'];
      }

      showDateRow($row, $cnt, $cnta, $vou_rssb, $mon, $mona,2);
      $res = mysqli_query($con, "SELECT client_id,insurance_code,beneficiary FROM clients WHERE client_id =$idd  AND insurance='MUSA' ");
      while ($row11 = mysqli_fetch_array($res)) {
        showIdentifRow($row11);
      }
      showNurseRow($con, $id, $dat);
      showDiagRow($con, $id, $dat);
      showConsultRow($con, $id, $dat);
      showLabRow($con, $id, $dat);
      showMedRow($con, $id, $dat);
      showConsumRow($con, $id, $dat);
      showActRow($con, $id, $dat);
      showHospRow($con, $id, $dat);
      showReferRow($con, $id, $dat);
      showAmbulanceRow($con, $id, $dat);
      showButtons2($id, $dat, $column);
    }
  }
}

function showDateRow($row, $cnt, $cnta, $vou_rssb, $mon, $mona,$fn)
{
  ?>
    <tr>
      <td>
        <div style="display: flex;">
        Date:&emsp; 
        <?php 
        require '../../link1.php';

        // if ($row['date'] && $fn == 1) {
        if ($row['date']) {
          echo '<b>' . $row['date'] . '</b>';

        // }elseif ($fn == 2) {
          
        //   ?>
           <!-- <form action="showReception.php" method="post">
           <select name="date_code" class="text" id="by_date_and_id" style="width: 140px;"> -->
             <?php
        //       $iddate=$row['client_id']; 

        //       $resultdate = mysqli_query($con, "SELECT DISTINCT date FROM orders WHERE client_id = '$iddate'");
        //       while ($rowdate = mysqli_fetch_array($resultdate)) {
        //         echo'<option value="'.$rowdate['date'].'">';
        //         echo $rowdate['date'];
        //         echo'</option>';
        //       }
               ?>
           <!-- </select>
           <input name="date_id" type="hidden" value="<?= $iddate?>">
           &emsp;<button name="datecode" class="refresh" onclick="location.reload();">ok</button>
           </form> -->
           <?php 
          
        } else {
          echo "Pick an other";
        } ?>&emsp;<?php if ($vou_rssb != 0) {
          echo '<font color="green">Recorded</font>';
        } else {
          echo '<font color="red">Not Recorded</font>';
        } ?>
        </div>
      </td>
      <td>
        &emsp;&emsp;Patients Per Date: &emsp;
        <?php echo '<b style="color:#09f; font-size:34px">' . $cnta . '/' . $cnt . '</b>'; ?>
        &emsp;&emsp;Patients Per Month: &emsp;
        <?php echo '<b style="color:#09f; font-size:34px">' . $mona . '/' . $mon . '</b>'; ?>
      </td>
    </tr>

  <?php
}

function showIdentifRow($row11)
{
  ?>
    <tr>
      <td colspan="2">
        <div style="display:flex">
          <label class="font-weight-bold" for="">
            <b class="font-red"><?php echo $row11['client_id']; ?> </b>:
            &emsp;<?php echo strtoupper($row11['beneficiary']);            
            ?>
          </label>
          &emsp;&emsp;ID :&emsp;<?php clonee(1, $row11['insurance_code']); ?>
        </div>
      </td>
    </tr>

  <?php
}

function clonee($co, $text)
{
  ?>
    <div class="display_with_qtty" style="display:flex;">
      <div class="displayz">
        <input type="text" class="text" id="cop<?= $co ?>" value="<?= $text ?>" disabled>&emsp;
        <button class="clonee" onclick="myFunction(<?php echo $co; ?>)">
          <i class="fa fa-clone"></i>
        </button>
      </div>&emsp;
      <div class="displayz" style="border-color: white;">
        <input type="text" class="text" style="width:50px; background:white;" value="" disabled>&emsp;
      </div>
    </div>
  <?php
}

function clone_with_qtty($co, $text, $qtty)
{
  ?>
    <div class="display_with_qtty" style="display:flex;">
      <div class="displayz">
        <input type="text" id="cop<?= $co ?>" class="text" value="<?= $text ?>" disabled>&emsp;
        <button class="clonee" onclick="myFunction(<?php echo $co; ?>)">
          <i class="fa fa-clone"></i>
        </button>
      </div>&emsp;
      <!-- <div class="displayd"> -->
      <input type="text" class="text" style="width:60%;" value="<?= $qtty ?>" disabled>&emsp;
      <!-- </div> -->
    </div>
  <?php
}

function clone_with_hosp($co, $text, $entry, $exit)
{
  ?>
    <div class="display_with_qtty" style="display:flex;">
      <div class="displayz">
        <input type="text" id="cop<?= $co ?>" class="text" value="<?= $text ?>" disabled>&emsp;
        <button class="clonee" onclick="myFunction(<?php echo $co; ?>)">
          <i class="fa fa-clone"></i>
        </button>
      </div>&emsp;
      <!-- <div class="displayd"> -->
      <div class="displayz">
        <input type="text" id="cop800" class="text" style="width:45%;" value="<?= $entry ?>" disabled>&emsp;
        <button class="clonee" onclick="myFunction(800)">
          <i class="fa fa-clone"></i>
        </button>
      </div>&emsp;
      <div class="displayz">
        <input type="text" id="cop900" class="text" style="width:45%;" value="<?= $exit ?>" disabled>&emsp;
        <button class="clonee" onclick="myFunction(900)">
          <i class="fa fa-clone"></i>
        </button>
      </div>&emsp;
      <!-- </div> -->
    </div>
  <?php
}

function showDiagRow($con, $id, $date)
{
  $d = 3;
  echo '<tr><td><b>Diagnostics</b></td><td>';
  $res = mysqli_query($con, "SELECT * FROM diag_client WHERE client_id = $id AND date='$date'");
  while ($row_med = mysqli_fetch_array($res)) {
    $diagnos_id = $row_med['diag_id'];
    $res_prod = mysqli_query($con, "SELECT english FROM diags WHERE id = '$diagnos_id'");
    while ($prod_row = mysqli_fetch_array($res_prod)) {
      $d++;
      clonee($d, $prod_row['english']);
    }
  }
  $diagnostics = mysqli_query($con,"SELECT english,date FROM diag_client,diags WHERE diag_client.client_id ='$id' AND diag_client.diag_id=diags.id AND diag_client.date ='$date'");
  $diagnostic = mysqli_fetch_array($diagnostics);
  if ($diagnostic['english']) 
  echo'&nbsp;';
  else
  echo'<b style="color:salmon">No Diagnostic</b>';
  echo '</td></tr>';
}

function showConsultRow($con, $id, $date)
{
  $d = 30;
  echo '<tr><td><b>Consultation </b></td><td>';
  $res = mysqli_query($con, "SELECT item FROM orders WHERE client_id = $id AND type='consultation' AND date='$date'");
  while ($row_med = mysqli_fetch_array($res)) {
    $prod = $row_med['item'];
    if ($prod) {
      $res_prod = mysqli_query($con, "SELECT act FROM acts WHERE act_id = '$prod' AND insured = 1");
      while ($prod_row = mysqli_fetch_array($res_prod)) {
        $d++;
        clonee($d, $prod_row['act']);
      }
    }
  }
  echo '</td></tr>';
}

function showLabRow($con, $id, $date)
{
  $d = 35;

  echo '<tr><td><b>Laboratory </b></td><td>';
  $res = mysqli_query($con, "SELECT item FROM orders WHERE client_id = $id AND type='laboratoire' AND date='$date'");
  while ($row_med = mysqli_fetch_array($res)) {
    $prod = $row_med['item'];
    if ($prod) {
      $res_prod = mysqli_query($con, "SELECT act FROM acts WHERE act_id = '$prod' AND insured = 1");
      while ($prod_row = mysqli_fetch_array($res_prod)) {
        $d++;
        clonee($d, $prod_row['act']);
      }
    }
  }
  echo '</td></tr>';
}

function showMedRow($con, $id, $date)
{
  $d = 45;

  echo '<tr><td><b>Medicines</b></td><td>';
  $res = mysqli_query($con, "SELECT item,quantity FROM orders WHERE client_id = $id AND type='med' AND date='$date'");
  while ($row_med = mysqli_fetch_array($res)) {
    $prod = $row_med['item'];
    $res_prod = mysqli_query($con, "SELECT description FROM products WHERE prod_id = '$prod' AND insured = 1");
    while ($prod_row = mysqli_fetch_array($res_prod)) {
      $d++;
      clone_with_qtty($d, $prod_row['description'], $row_med['quantity']);
    }
  }
  echo '</td></tr>';
}

function showConsumRow($con, $id, $date)
{
  $d = 70;

  echo '<tr><td><b>Consommables</b></td><td>';
  $res = mysqli_query($con, "SELECT item,quantity FROM orders WHERE client_id = $id AND type='consommable' AND date='$date'");
  while ($row_med = mysqli_fetch_array($res)) {
    $prod = $row_med['item'];
    $res_prod = mysqli_query($con, "SELECT name_consommable FROM consommables WHERE id = '$prod' AND insured = 1");
    while ($prod_row = mysqli_fetch_array($res_prod)) {
      $d++;
      clone_with_qtty($d, $prod_row['name_consommable'], $row_med['quantity']);
    }
  }
  echo '</td></tr>';
}

function showActRow($con, $id, $date)
{
  $d = 90;

  echo '<tr><td><b>Acts Medical</b></td><td>';
  $res = mysqli_query($con, "SELECT item,quantity FROM orders WHERE client_id = $id AND type='soins' AND date='$date'");
  while ($row_med = mysqli_fetch_array($res)) {
    $prod = $row_med['item'];
    $res_prod = mysqli_query($con, "SELECT act FROM acts WHERE act_id = '$prod' AND insured = 1");
    while ($prod_row = mysqli_fetch_array($res_prod)) {
      $d++;
      clone_with_qtty($d, $prod_row['act'], $row_med['quantity']);
    }
  }
  echo '</td></tr>';
}

function showHospRow($con,$id,$date){
  $d=100;

  echo'<tr><td><b>Hospitalisation</b></td><td>';    
  $res = mysqli_query($con, "SELECT item,quantity FROM orders WHERE client_id = $id AND type='hospitalisation' AND date='$date'");
  while($row_med = mysqli_fetch_array($res)) {
    $prod=$row_med['item']; 
    $res_hosp = mysqli_query($con, "SELECT act FROM acts WHERE act_id = '$prod' AND insured = 1");
    while ($hosp_row = mysqli_fetch_array($res_hosp)) {
      $d++;
      $res_prod = mysqli_query($con, "SELECT * FROM hospital WHERE client_id=$id AND date='$date' ");
      while($prod_row = mysqli_fetch_array($res_prod)) {
        clone_with_hosp($d,$hosp_row['act'],$prod_row['entry_date'],$prod_row['exit_date']);
      }
    }     
  }
  echo'</td></tr>';

}

function showAmbulanceRow($con, $id, $date)
{
  $d = 40;

  echo '<tr><td><b>Ambulance</b></td><td>';
  $res = mysqli_query($con, "SELECT item FROM orders WHERE client_id = $id AND type='ambulance' AND date='$date'");
  while ($row_med = mysqli_fetch_array($res)) {
    $prod = $row_med['item'];
    $res_prod = mysqli_query($con, "SELECT act FROM acts WHERE act_id = '$prod' AND insured = 1");
    while ($prod_row = mysqli_fetch_array($res_prod)) {
      $d++;
      clonee($d, $prod_row['act']);
    }
  }
  echo '</td></tr>';
}

function showReferRow($con, $id, $date)
{
  $d = 55;

  echo '<tr><td><b>References </b></td><td>';
  $res = mysqli_query($con, "SELECT * FROM diag_client WHERE diag_client.client_id=$id AND diag_client.date='$date' AND ref <> ''");
  while ($row_med = mysqli_fetch_array($res)) {
    $d++;
    clonee($d, $row_med['ref']);
  }
  echo '</td></tr>';
}

function showNurseRow($con, $id, $date)
{
  echo '<tr><td><b>Nurse name:</b></td><td>';
  $products = "SELECT * FROM diag_client,diags WHERE diag_client.diag_id=diags.id 
    AND diag_client.client_id=$id AND diag_client.date='$date' LIMIT 1";
  $retval = mysqli_query($con, $products);
  if (!$retval) {
    die('Could not get data: ' . mysqli_error($con));
  }
  while ($row = mysqli_fetch_array($retval, MYSQLI_ASSOC)) {
    $nurses = $row['user'];
    echo '<label class="font-weight-bold" for="">' . strtoupper($nurses) . '</label>';
  }

  echo '</td></tr>';
}

function showButtons($id, $date)
{
  require "../../link1.php";
  $datez = date('Ymd', strtotime($date));
  ?>
    <tr>
      <td></td>
      <td colspan="">
        <button class="save" onclick="updateCache(<?php echo $id; ?>,<?php echo $datez; ?>)">
          <!-- <i class="fa fa-check"></i>&emsp; -->
          <!-- <img src="../img/verified.png" width="45" height="45"> -->
        </button>&emsp;
        <?php
        $resultc = mysqli_query($con, "SELECT voucher_rssb FROM orders WHERE date = '$date' AND client_id=$id");
        while ($row_vouch = mysqli_fetch_array($resultc)) {
          $vouch = $row_vouch['voucher_rssb'];
        }
        if ($vouch == 0) {
        ?>
          <input type="text" id="voucher" class="" placeholder="voucher" style="height:35px;width:75px;border-radius:4px;background:white;box-shadow: inset 0 2px 4px #ccc;" value="">&emsp;
          <button style="height:35px;width:45px;border-radius:4px;background:#09d;" onclick="updateVouch(<?php echo $id; ?>,<?php echo $datez; ?>),searchPatient('<?php echo $date; ?>','PATIENT_DATE')">
            <i class="fa fa-save"></i>
          </button>
        <?php } else { ?>
          <button class="print" onclick="searchPatient('<?php echo $date; ?>','PATIENT_DATE')">
            <i class="fa fa-arrow-right"></i>&emsp;Next
          </button>
        <?php } ?>
        <button class="print">
          <?php
          require('../../link1.php');
          $retval = mysqli_query($con, "SELECT MAX(voucher_no) AS voucher FROM orders WHERE client_id=$id AND date='$date'");
          if (!$retval) {
            die('Could not get data: ' . mysqli_error($con));
          }
          while ($row = mysqli_fetch_array($retval, MYSQLI_ASSOC)) {
            $vn = $row['voucher'];
            echo '&nbsp;<a href="../form_copy_nurse.php?client_id=' . $id . '&date=' . $date . '&vn=' . $vn . '" target="_blank"><i class="fa fa-print"></i>&emsp;FICHE</a>';

            // echo '&nbsp;<a href="../fiche/fishe-musa_pdf.php?client_id=' . $id . '&date=' . $date . '&vn=' . $vn . '" target="_blank"><i class="fa fa-print"></i>&emsp;FICHE</a>';
          }
          ?>
        </button>
        <?php
        require('../../link.php');
        // Web Scraping 
        $his_name = [];
        $sel = "SELECT * FROM clients WHERE client_id = $id";
        $qry = mysqli_query($link, $sel);
        $my_row = mysqli_fetch_array($qry);

        $his_phone_nbr = $my_row['police'];
        $his_na = $my_row['beneficiary'];
        if(strpos(strtoupper($his_na),'BEBE ') !== false){$his_nam = substr($his_na,5);}else{$his_nam = $his_na;}
        $his_id = $my_row['insurance_code'];
        $agedate = $my_row['age'];
        $hisDate = date("Y/d/m", strtotime($agedate));
        $today = date('Y-m-d');
        $years = round((strtotime($today) - strtotime($agedate)) / 60 / 60 / 24 / 30, 0);
        array_push($his_name, $his_nam);

        if (!empty($id)) {
          //line 522
          $diag = [];
          $nurse = [];
          $products = "SELECT * FROM diag_client,diags WHERE diag_client.diag_id=diags.id AND diag_client.client_id=$id AND diag_client.date='$date'";
          $retval = mysqli_query($link, $products);
          if (!$retval) { die('Could not get data: ' . mysqli_error($link)); }
          while ($row = mysqli_fetch_array($retval, MYSQLI_ASSOC)) {
            $nurs = $row['user'];
            $diag1 = $row['english'];
            array_push($diag, $diag1);
          }
          array_push($nurse,$nurs);
          //545

          $ref = [];
          $products = "SELECT * FROM diag_client WHERE diag_client.client_id=$id AND diag_client.date='$date' AND ref <> ''";
          $retval = mysqli_query($link, $products);
          if (!$retval) { die('Could not get data: ' . mysqli_error($link)); }
          while ($row = mysqli_fetch_array($retval, MYSQLI_ASSOC)) {
            $refe = $row['ref'];
            array_push($ref, $refe);
          }

          $lab = [];
          $products = "SELECT * FROM orders,acts WHERE orders.item=acts.act_id AND client_id=$id AND orders.type='laboratoire' AND orders.date='$date' AND orders.insured=1";
          $retval = mysqli_query($link, $products);
          if (!$retval) { die('Could not get data: ' . mysqli_error($link)); }
          while ($row = mysqli_fetch_array($retval, MYSQLI_ASSOC)) {
            $itm = $row['item'];
            $ab = $row['act'];
            $qttyl = $row['quantity'];
            // $lab.=' '.$ab;
            array_push($lab, $ab);
          }
          // print_r($lab);

          $act = [];
          $products = "SELECT * FROM orders,acts WHERE orders.item=acts.act_id AND client_id=$id AND orders.type='soins' AND orders.date='$date' AND orders.insured=1";
          $retval = mysqli_query($link, $products);
          if (!$retval) { die('Could not get data: ' . mysqli_error($link)); }
          while ($row = mysqli_fetch_array($retval, MYSQLI_ASSOC)) {
            $act1 = $row['act'];
            $qttya = $row['quantity'];
            array_push($act, $act1);
          }
        

          $hosp = [];
          $dats = [];
          $products = "SELECT act,quantity FROM orders,acts WHERE orders.item=acts.act_id AND client_id=$id AND orders.type='hospitalisation' AND orders.date='$date' AND orders.insured=1";
          $retval = mysqli_query($link, $products);
          if (!$retval) { die('Could not get data: ' . mysqli_error($link)); }
          while ($row = mysqli_fetch_array($retval, MYSQLI_ASSOC)) {
            $hosp1 = $row['act'];
            $qttya = $row['quantity'];
              $res_prod = mysqli_query($link, "SELECT entry_date,exit_date FROM hospital WHERE client_id=$id AND date='$date' ");
                while($prod_row = mysqli_fetch_array($res_prod)) {
                  $entry = $prod_row['entry_date'];
                  $exit = $prod_row['exit_date'];
                  array_push($dats, $entry, $exit);
                }
                array_push($hosp, $row, $dats);
          }

          //924
          $conso_c2 = [];
          $products_c2 = "SELECT consommables.name_consommable,orders.quantity FROM orders,consommables WHERE orders.client_id=$id AND orders.item=consommables.id AND orders.date='$date' AND orders.type='consommable' AND orders.insured=1";
          $retval_c2 = mysqli_query($link, $products_c2);
          if (!$retval_c2) { die('Could not get data: ' . mysqli_error($link)); }
          while ($row_c2 = mysqli_fetch_array($retval_c2, MYSQLI_ASSOC)) {
            array_push($conso_c2,$row_c2);
          }

          $consu = [];
          $res = mysqli_query($link, "SELECT * FROM orders,acts WHERE orders.item=acts.act_id AND client_id=$id AND orders.type='consultation' AND orders.date='$date' AND orders.insured=1");
          while ($row_med = mysqli_fetch_array($res)) {
            $consu1 = $row_med['act'];
            $qttycu = $row_med['quantity'];
            array_push($consu, $consu1);
          }

          $amb_a2 = [];
          $products_a2 = "SELECT acts.act,orders.quantity FROM orders,acts WHERE orders.item=acts.act_id AND client_id=$id AND orders.type='ambulance' AND orders.date='$date' AND orders.insured=1";
          $retval_a2 = mysqli_query($link, $products_a2);
          if (!$retval_a2) { die('Could not get data: ' . mysqli_error($link)); }
          while ($row_a2 = mysqli_fetch_array($retval_a2, MYSQLI_ASSOC)) {
            array_push($amb_a2,$row_a2);
          }

          $med_m2 = [];
          $products_m2 = "SELECT products.description,orders.quantity FROM orders,products WHERE orders.item=products.prod_id AND client_id=$id AND orders.type='med' AND orders.date='$date' AND orders.insured=1";
          $retval_m2 = mysqli_query($link, $products_m2);
          if (!$retval_m2) { die('Could not get data: ' . mysqli_error($link)); }
          while ($row_m2 = mysqli_fetch_array($retval_m2, MYSQLI_ASSOC)) {
            array_push($med_m2,$row_m2);
          }
        }

        // //sendig to JSON
        // class Package
        // {
        // }
        // class Env
        // {
        // }
        // class Dep
        // {
        // }

        // $dep = new Dep();
        // $dep->puppeteer = "^19.8.3";

        // $env = new Env();
        // $env = "
        // ID=" . $his_id . " 
        // AGE=" . $years . " 
        // NAME=" . json_encode($his_name) . " 
        // DATE=" . $date . " 
        // NURSE=" . json_encode($nurse) . " 
        // MED=" . json_encode($med_m2) . " 
        // DIAG=" . json_encode($diag) . " 
        // CONSU=" . json_encode($consu) . " 
        // LAB=" . json_encode($lab) . " 
        // ACT=" . json_encode($act) . " 
        // CONSO=" . json_encode($conso_c2) . " 
        // REF=" . json_encode($ref) . " 
        // HOSP=" . json_encode($hosp) . " 
        // AMB=" . json_encode($amb_a2) . "";
        // // $jenv = json_encode($env);

        // $package = new Package();
        // $package->name = "scraping_clients";
        // $package->version = "1.0.0";
        // $package->description = "";
        // $package->main = "index.js";
        // $package->scripts = $env;
        // $package->keywords = [];
        // $package->author = "";
        // $package->license = "ISC";
        // $package->dependencies = $dep;

        // $json = json_encode($package, JSON_PRETTY_PRINT);
        // $file = '../../scraping_clients/.env';
        // file_put_contents($file, $env);
        //  $output = exec("npm start");
        ?>
        <button class="print" onclick="scrape_rssb('<?= htmlspecialchars($id)?>','<?= htmlspecialchars($his_id)?>','<?= $years ?>','<?= htmlspecialchars(json_encode($his_name)) ?>','<?= $date ?>','<?= htmlspecialchars(json_encode($nurse)) ?>','<?= htmlspecialchars(json_encode($med_m2)) ?>','<?= htmlspecialchars(addslashes(json_encode($diag))) ?>','<?= htmlspecialchars(json_encode($consu)) ?>','<?= htmlspecialchars(json_encode($lab)) ?>','<?= htmlspecialchars(json_encode($act)) ?>','<?= htmlspecialchars(json_encode($conso_c2)) ?>','<?= htmlspecialchars(json_encode($ref)) ?>','<?= htmlspecialchars(json_encode($hosp)) ?>','<?= htmlspecialchars(json_encode($amb_a2)) ?>');alert('RSSB Data clicked..!');">RSSB DATA</button>
        <iframe src="../scrape_login/get_voucher.php" frameborder="0" style="background-color: #ccc;width:60px;height: 40px;border-radius:15px;"></iframe>
        <?php
        // if(file_exists('../../scraping_clients/voucher.txt')){ 
        //   $vouc = file_get_contents('../../scraping_clients/voucher.txt');         
        //   echo $vouc;
        //   }else{            
        //     echo 'No Voucher !';
        //     }
        ?>
      </td>
    </tr>
    <tr>
      <td><label class="font-weight-bold" for=""><b style="font-size: large;">Voucher From RSSB</b></label></td>
      <td colspan="">
        <div style="display: flex;">
          <label class="font-weight-bold" for="">
            <b style="color:#07B029; font-size:34px"><?= $vouch ?></b>
          </label>
          <form action="" method="post" style="margin: 8px;">
            <input type="hidden" name="code" value="<?= $id ?>">
            <input type="hidden" name="dat" value="<?= $date ?>">
            <input type="submit" name="reset_rssb_code" value="reset" style="padding: 5px;">
          </form>
        </div>
      </td>
    </tr>
  <?php
}

function showButtons2($id, $date, $column)
{
  require "../../link1.php";
  $datez = date('Ymd', strtotime($date));
  ?>
    <tr>
      <td></td>
      <td colspan="">
        <button class="save" onclick="updateCache(<?php echo $id; ?>,<?php echo $datez; ?>)">
          <!-- <i class="fa fa-check"></i>&emsp; -->
          <!-- <img src="../img/verified.png" width="45" height="45"> -->
        </button>&emsp;

        <?php
        $resultc = mysqli_query($con, "SELECT voucher_rssb FROM orders WHERE date = '$date' AND client_id=$id");
        while ($row_vouch = mysqli_fetch_array($resultc)) {
          $vouch = $row_vouch['voucher_rssb'];
        }
        if ($vouch == 0) {
          ?>
          <input type="text" id="voucher" class="" placeholder="voucher" style="height:35px;width:75px;border-radius:4px;background:white;box-shadow: inset 0 2px 4px #ccc;" value="">&emsp;
          <button style="height:35px;width:45px;border-radius:4px;background:#09d;" onclick="updateVouch(<?php echo $id; ?>,<?php echo $datez; ?>),searchPatient('<?php echo $date; ?>','PATIENT_DATE')">
            <i class="fa fa-save"></i>
          </button>
          <?php 
        } else { 
          ?>
          <button class="print" onclick="searchPatient('<?php echo $date; ?>','PATIENT_DATE')">
            <i class="fa fa-arrow-right"></i>&emsp;Next
          </button>
          <?php 
        } 
        ?>

        <button class="print">
          <?php
          require('../../link1.php');
          $retval = mysqli_query($con, "SELECT MAX(voucher_no) AS voucher FROM orders WHERE client_id=$id AND date='$date'");
          if (!$retval) {
            die('Could not get data: ' . mysqli_error($con));
          }
          while ($row = mysqli_fetch_array($retval, MYSQLI_ASSOC)) {
            $vn = $row['voucher'];
            echo '&nbsp;<a href="../form_copy_nurse.php?client_id=' . $id . '&date=' . $date . '&vn=' . $vn . '" target="_blank"><i class="fa fa-print"></i>&emsp;FICHE</a>';
          }
          ?>
        </button>
        <?php
        require('../../link.php');
        // Web Scraping 
        $his_name = [];
        $sel = "SELECT * FROM clients WHERE client_id = $id";
        $qry = mysqli_query($link, $sel);
        $my_row = mysqli_fetch_array($qry);

        $his_phone_nbr = $my_row['police'];
        $his_na = $my_row['beneficiary'];
        if(strpos(strtoupper($his_na),'BEBE ') !== false){$his_nam = substr($his_na,5);}else{$his_nam = $his_na;}
        $his_id = $my_row['insurance_code'];
        $agedate = $my_row['age'];
        $hisDate = date("Y/d/m", strtotime($agedate));
        $today = date('Y-m-d');
        $years = round((strtotime($today) - strtotime($agedate)) / 60 / 60 / 24 / 30, 0);
        array_push($his_name, $his_nam);

        if (!empty($id)) {
          //line 522
          $diag = [];
          $nurse = [];
          $products = "SELECT * FROM diag_client,diags WHERE diag_client.diag_id=diags.id AND diag_client.client_id=$id AND diag_client.date='$date'";
          $retval = mysqli_query($link, $products);
          if (!$retval) { die('Could not get data: ' . mysqli_error($link)); }
          while ($row = mysqli_fetch_array($retval, MYSQLI_ASSOC)) {
            $nurs = $row['user'];
            $diag1 = $row['english'];
            array_push($diag, $diag1);
          }
          array_push($nurse,$nurs);
          //545

          $ref = [];
          $products = "SELECT * FROM diag_client WHERE diag_client.client_id=$id AND diag_client.date='$date' AND ref <> ''";
          $retval = mysqli_query($link, $products);
          if (!$retval) { die('Could not get data: ' . mysqli_error($link)); }
          while ($row = mysqli_fetch_array($retval, MYSQLI_ASSOC)) {
            $refe = $row['ref'];
            array_push($ref, $refe);
          }

          $lab = [];
          $products = "SELECT * FROM orders,acts WHERE orders.item=acts.act_id AND client_id=$id AND orders.type='laboratoire' AND orders.date='$date' AND orders.insured=1";
          $retval = mysqli_query($link, $products);
          if (!$retval) { die('Could not get data: ' . mysqli_error($link)); }
          while ($row = mysqli_fetch_array($retval, MYSQLI_ASSOC)) {
            $itm = $row['item'];
            $ab = $row['act'];
            $qttyl = $row['quantity'];
            // $lab.=' '.$ab;
            array_push($lab, $ab);
          }
          // print_r($lab);

          $act = [];
          $products = "SELECT * FROM orders,acts WHERE orders.item=acts.act_id AND client_id=$id AND orders.type='soins' AND orders.date='$date' AND orders.insured=1";
          $retval = mysqli_query($link, $products);
          if (!$retval) { die('Could not get data: ' . mysqli_error($link)); }
          while ($row = mysqli_fetch_array($retval, MYSQLI_ASSOC)) {
            $act1 = $row['act'];
            $qttya = $row['quantity'];
            array_push($act, $act1);
          }


          $hosp = [];
          $dats = [];
          $products = "SELECT act,quantity FROM orders,acts WHERE orders.item=acts.act_id AND client_id=$id AND orders.type='hospitalisation' AND orders.date='$date' AND orders.insured=1";
          $retval = mysqli_query($link, $products);
          if (!$retval) { die('Could not get data: ' . mysqli_error($link)); }
          while ($row = mysqli_fetch_array($retval, MYSQLI_ASSOC)) {
            $hosp1 = $row['act'];
            $qttya = $row['quantity'];
              $res_prod = mysqli_query($link, "SELECT entry_date,exit_date FROM hospital WHERE client_id=$id AND date='$date' ");
                while($prod_row = mysqli_fetch_array($res_prod)) {
                  $entry = $prod_row['entry_date'];
                  $exit = $prod_row['exit_date'];
                  array_push($dats, $entry, $exit);
                }            
                array_push($hosp, $row, $dats);
          }

          //924
          $conso_c1 = [];
          $products_c1 = "SELECT consommables.name_consommable,orders.quantity FROM orders,consommables WHERE orders.client_id=$id AND orders.item=consommables.id AND orders.date='$date' AND orders.type='consommable' AND orders.insured=1";
          $retval_c1 = mysqli_query($link, $products_c1);
          if (!$retval_c1) { die('Could not get data: ' . mysqli_error($link)); }
          while ($row_c1 = mysqli_fetch_array($retval_c1, MYSQLI_ASSOC)) {
            array_push($conso_c1,$row_c1);
          }

          $consu = [];
          $res = mysqli_query($link, "SELECT * FROM orders,acts WHERE orders.item=acts.act_id AND client_id=$id AND orders.type='consultation' AND orders.date='$date' AND orders.insured=1");
          while ($row_med = mysqli_fetch_array($res)) {
            $consu1 = $row_med['act'];
            $qttycu = $row_med['quantity'];
            array_push($consu, $consu1);
            // $prod=$row_med['user'];      
            // $res_prod = mysqli_query($link, "SELECT fullname FROM users WHERE id = '$prod'");
            // while($prod_row = mysqli_fetch_array($res_prod)) {
            // $nurse = $prod_row['fullname'];
            // }
          }

          $amb_a1 = [];
          $products_a1 = "SELECT acts.act,orders.quantity FROM orders,acts WHERE orders.item=acts.act_id AND client_id=$id AND orders.type='ambulance' AND orders.date='$date' AND orders.insured=1";
          $retval_a1 = mysqli_query($link, $products_a1);
          if (!$retval_a1) { die('Could not get data: ' . mysqli_error($link)); }
          while ($row_a1 = mysqli_fetch_array($retval_a1, MYSQLI_ASSOC)) {
            array_push($amb_a1,$row_a1);
          }

          $med_m1 = [];
          $products_m1 = "SELECT products.description,orders.quantity FROM orders,products WHERE orders.item=products.prod_id AND client_id=$id AND orders.type='med' AND orders.date='$date' AND orders.insured=1";
          $retval_m1 = mysqli_query($link, $products_m1);
          if (!$retval_m1) { die('Could not get data: ' . mysqli_error($link)); }
          while ($row_m1 = mysqli_fetch_array($retval_m1, MYSQLI_ASSOC)) {
            array_push($med_m1,$row_m1);
          }
        }

        // //sendig to JSON
        // class Package
        // {
        // }
        // class Env
        // {
        // }
        // class Dep
        // {
        // }

        // $dep = new Dep();
        // $dep->puppeteer = "^19.8.3";

        // $env = new Env();
        // $env->start = "set ID=" . $his_id . " && set AGE=" . $years . " && set NAME=" . json_encode($his_name) . " && set DATE=" . $date . " && set NURSE=" . json_encode($nurse) . " && set MED=" . json_encode($med_m1) . " && set DIAG=" . json_encode($diag) . " && set CONSU=" . json_encode($consu) . " && set LAB=" . json_encode($lab) . " && set ACT=" . json_encode($act) . " && set CONSO=" . json_encode($conso_c1) . " && set REF=" . json_encode($ref) . " && set HOSP=" . json_encode($hosp) . " && set AMB=" . json_encode($amb_a1) . " && node index.js";
        // $env = "
        // ID=" . $his_id . " 
        // AGE=" . $years . " 
        // NAME=" . json_encode($his_name) . " 
        // DATE=" . $date . " 
        // NURSE=" . json_encode($nurse) . " 
        // MED=" . json_encode($med_m1) . " 
        // DIAG=" . json_encode($diag) . " 
        // CONSU=" . json_encode($consu) . " 
        // LAB=" . json_encode($lab) . " 
        // ACT=" . json_encode($act) . " 
        // CONSO=" . json_encode($conso_c1) . " 
        // REF=" . json_encode($ref) . " 
        // HOSP=" . json_encode($hosp) . " 
        // AMB=" . json_encode($amb_a1) . "";
        // // $jenv = json_encode($env);

        // $package = new Package();
        // $package->name = "scraping_clients";
        // $package->version = "1.0.0";
        // $package->description = "";
        // $package->main = "index.js";
        // $package->scripts = $env;
        // $package->keywords = [];
        // $package->author = "";
        // $package->license = "ISC";
        // $package->dependencies = $dep;

        // $json = json_encode($package, JSON_PRETTY_PRINT);
        // $file = '../../scraping_clients/.env';
        // file_put_contents($file, $env);
        //  $output = exec("npm start");
        ?>
        <button class="print" onclick="scrape_rssb('<?= htmlspecialchars($id)?>','<?= htmlspecialchars($his_id)?>','<?= $years ?>','<?= htmlspecialchars(json_encode($his_name)) ?>','<?= $date ?>','<?= htmlspecialchars(json_encode($nurse)) ?>','<?= htmlspecialchars(json_encode($med_m1)) ?>','<?= htmlspecialchars(addslashes(json_encode($diag))) ?>','<?= htmlspecialchars(json_encode($consu)) ?>','<?= htmlspecialchars(json_encode($lab)) ?>','<?= htmlspecialchars(json_encode($act)) ?>','<?= htmlspecialchars(json_encode($conso_c1)) ?>','<?= htmlspecialchars(json_encode($ref)) ?>','<?= htmlspecialchars(json_encode($hosp)) ?>','<?= htmlspecialchars(json_encode($amb_a1)) ?>');alert('RSSB Data clicked..!');">RSSB DATA</button>
        <iframe src="../scrape_login/get_voucher.php" frameborder="0" style="background-color: #ccc;width:60px;height: 40px;border-radius:15px;"></iframe>
        <?php
        // if(file_exists('../../scraping_clients/voucher.txt')){ 
        //   $vouc = file_get_contents('../../scraping_clients/voucher.txt');         
        //   echo $vouc;
        //   }else{            
        //     echo 'No Voucher !';
        //     }
        ?>
      </td>
    </tr>
    <tr>
      <td><label class="font-weight-bold" for=""><b style="font-size: large;">Voucher From RSSB</b></label></td>
      <td colspan="">
        <div style="display: flex;">
          <label class="font-weight-bold" for="">
            <b style="color:#07B029; font-size:34px"><?= $vouch ?></b>
          </label>
          <form action="" method="post" style="margin: 8px;">
            <input type="hidden" name="code" value="<?= $id ?>">
            <input type="hidden" name="dat" value="<?= $date ?>">
            <input type="submit" name="reset_rssb_code" value="reset" style="padding: 5px;">
          </form>
        </div>
      </td>
    </tr>
  <?php
}

function updateCache($id, $date)
{
  require "../../link1.php";
  if ($con) {
    $query = "UPDATE orders SET voucher_rssb !=0 WHERE client_id = '$id' AND date='$date'";
    $result = mysqli_query($con, $query);
    echo ($result) ? "cache updated" : "failed to update cache";
  }
}

function updateVouch($id, $date, $vou)
{
  require "../../link1.php";
  if ($con) {
    $query = "UPDATE orders SET voucher_rssb = '$vou' WHERE client_id = '$id' AND date ='$date'";
    $result = mysqli_query($con, $query);
    echo ($result) ? "cache updated" : "failed to update cache";
    // header('location:../show.php');/
  }
}
?>
<script>
  function myFunction(co) {
    var copyText = document.getElementById("cop" + co);
    copyText.select();
    copyText.setSelectionRange(0, 99999);
    navigator.clipboard.writeText(copyText.value);
    copyText.style.backgroundColor = '#80F998';

  }
</script>
<script>
  function scrape_rssb(cid,id,age,name,date,nurse,med,diag,consu,lab,act,conso,ref,hosp,amb) {
    // const name = JSON.stringify(nam);
    console.info(cid,id,age,name,date,nurse,med,diag,consu,lab,act,conso,ref,hosp,amb);
    // console.info(name);
    var vouch = document.getElementById('voucher').value;
    var xhttp = new XMLHttpRequest();
    xhttp.onreadystatechange = function() {
      if (xhttp.readyState = 4 && xhttp.status == 200)
        console.log(xhttp.responseText);
    };
    xhttp.open("GET", "../scrape_login/sending.php?client_id="+cid+"&id="+id+"&age="+age+"&name="+name+"&date="+date+"&nurse="+nurse+"&med="+med+"&diag="+diag+"&consu="+consu+"&lab="+lab+"&act="+act+"&conso="+conso+"&ref="+ref+"&hosp="+hosp+"&amb="+amb, true);
    xhttp.send();
  }
</script>