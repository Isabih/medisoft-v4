
<?php 
  if(isset($_GET["action"]) && $_GET["action"] == "search"){
      // showDate($_GET["date"]);
    searchPatient($_GET["date"], $_GET["tag"]);
  }
    
  if(isset($_GET["action"]) && $_GET["tag"] == "PATIENT_ID"){    
    searchPatientCode($_GET["id"], $_GET["tag"]);
  }

  if(isset($_GET['action']) && $_GET['action'] == "update_mutuel"){     
    updateMutuel($_GET['id'],$_GET['date']);
  }

  if(isset($_GET['action']) && $_GET['action'] == "update_voucher"){     
    updateVouch($_GET['id'],$_GET['date'],$_GET['voucher']);
  }

  function searchPatient($date, $column) {
    require "../../link1.php";
    if($con) {
      $seq_no = 0;
      if($column == "PATIENT_DATE"){
        $resultc = mysqli_query($con, "SELECT count(DISTINCT client_id ) as num FROM orders WHERE date = '$date' AND voucher_rssb !=0");
        while($row1 = mysqli_fetch_array($resultc)) {
          $cnt=$row1['num'];
        }

        $resultcd = mysqli_query($con, "SELECT count(DISTINCT client_id ) as num FROM orders WHERE date = '$date'  AND mutuel !=0");
        while($row1a = mysqli_fetch_array($resultcd)) {
          $cnta=$row1a['num'];
        }      

        $per = date('F-Y', strtotime($date));
        $resmon = mysqli_query($con, "SELECT count(DISTINCT client_id ) as num FROM orders WHERE period = '$per' AND voucher_rssb !=0");
        while($rowq = mysqli_fetch_array($resmon)) {
          $mon=$rowq['num'];
        }

        $resmona = mysqli_query($con, "SELECT count(DISTINCT client_id ) as num FROM orders WHERE period = '$per'  AND mutuel !=0");
        while($rowqa = mysqli_fetch_array($resmona)) {
          $mona=$rowqa['num'];
        }        
      }       
        
      $result = mysqli_query($con, "SELECT DISTINCT client_id,date,mutuel FROM orders WHERE date = '$date' AND mutuel = 0 AND voucher_rssb != 0 LIMIT 1");
      while($row = mysqli_fetch_array($result)) {
        $seq_no++;
        $id=$row['client_id'];
        $mutuel=$row['mutuel'];
        showDateRow($row,$cnt,$cnta,$mutuel,$mon,$mona);         
        $res = mysqli_query($con, "SELECT patient_id,insurance_code,beneficiary FROM patients WHERE patient_id =$id ");
        while($row11 = mysqli_fetch_array($res)) {
          showIdentifRow($row11); 
        }
        showNurseRow($con,$id,$date); 
        showDiagRow($con,$id,$date); 
        showConsultRow($con,$id,$date); 
        showLabRow($con,$id,$date); 
        showMedRow($con,$id,$date); 
        showConsumRow($con,$id,$date); 
        showActRow($con,$id,$date); 
        showReferRow($con,$id,$date); 
        showAmbulanceRow($con,$id,$date); 
        showButtons($id,$date);
      }
    }
  }

  function searchPatientCode($id, $column) {
    require "../../link1.php";
    if($con) {
      $seq_no = 0;
      if($column == "PATIENT_ID"){
        $resultc = mysqli_query($con, "SELECT count(DISTINCT client_id ) as num FROM orders WHERE client_id = '$id' ");
        while($row1 = mysqli_fetch_array($resultc)) {
          $cnt=$row1['num'];
        }

        $resultcd = mysqli_query($con, "SELECT count(DISTINCT client_id ) as num FROM orders WHERE client_id = '$id' AND mutuel =1");
        while($row1a = mysqli_fetch_array($resultcd)) {
          $cnta=$row1a['num'];
        }        
      }       
        
      $result = mysqli_query($con, "SELECT DISTINCT client_id,date,mutuel FROM orders WHERE client_id = '$id' ORDER BY date DESC LIMIT 1");
      while($row = mysqli_fetch_array($result)) {
        $seq_no++;
        $idd=$row['client_id'];
        $dated=$row['date'];
        $mutuel=$row['mutuel'];
        $per = date('F-Y', strtotime($dated));
        $resmon = mysqli_query($con, "SELECT count(DISTINCT client_id ) as num FROM orders WHERE period = '$per' AND voucher_rssb =0");
        while($rowq = mysqli_fetch_array($resmon)) {
          $mon=$rowq['num'];
        }

        $resmona = mysqli_query($con, "SELECT count(DISTINCT client_id ) as num FROM orders WHERE period = '$per' AND voucher_rssb !=0");
        while($rowqa = mysqli_fetch_array($resmona)) {
          $mona=$rowqa['num'];
        }
        showDateRow($row,$cnt,$cnta,$mutuel,$mon,$mona);         
        $res = mysqli_query($con, "SELECT patient_id,insurance_code,beneficiary FROM patients WHERE patient_id =$idd ");
        while($row11 = mysqli_fetch_array($res)) {
          showIdentifRow($row11); 
        }
        showNurseRow($con,$id,$dated); 
        showDiagRow($con,$id,$dated); 
        showConsultRow($con,$id,$dated); 
        showLabRow($con,$id,$dated); 
        showMedRow($con,$id,$dated); 
        showConsumRow($con,$id,$dated); 
        showActRow($con,$id,$dated); 
        showReferRow($con,$id,$date); 
        showAmbulanceRow($con,$id,$dated); 
        showButtons2($id,$dated,$column);
      }
    }
  }

  function showDateRow($row,$cnt,$cnta,$mutuel,$mon,$mona){
    ?>
    <tr>
      <td>Date: <?php if($row['date']){echo '<b>'.$row['date'].'</b>';} else { echo "Pick an other";} ?>&emsp;<?php if($mutuel==1){echo '<font color="green">Checked Out</font>';}else{echo '<font color="red">Not Checked Out</font>';} ?></td>
      <td>&emsp;&emsp;Patients Per Date: &emsp;<?php echo '<b style="color:#09f; font-size:34px">'.$cnta.'/'.$cnt.'</b>'; ?>&emsp;&emsp;Patients Per Month: &emsp;<?php echo '<b style="color:#09f; font-size:34px">'.$mona.'/'.$mon.'</b>'; ?></td>  
    </tr>
  
    <?php
  }

  function showIdentifRow($row11){
    ?>
    <tr>
      <td colspan="2">
        <div style="display:flex">
          <label class="font-weight-bold" for=""><b class="font-red"><?php echo $row11['client_id']; ?> </b>:&emsp;<?php echo strtoupper($row11['beneficiary']); ?></label>&emsp;&emsp;
          ID   :&emsp;<?php clonee(1,$row11['insurance_code']);?>
        </div>

      </td>
    </tr>
    <?php
  }

  function clonee($co,$text){
    ?>
    <div class="display_with_qtty" style="display:flex;">
      <div class="displayz">
        <input type="text" class="text"  id="cop<?=$co?>" value="<?=$text?>" disabled>&emsp;
        <button class="clonee" onclick="myFunction(<?php echo $co; ?>)" >
          <i class="fa fa-clone"></i>
        </button>
      </div>&emsp;
      <div class="displayz" style="border-color: white;">
        <input type="text" class="text" style="width:50px; background:white;" value="" disabled>&emsp;
      </div>
    </div>
    <?php
  }

  function clone_with_qtty($co,$text,$qtty){
    ?>
    <div class="display_with_qtty" style="display:flex;">
      <div class="displayz">
        <input type="text" id="cop<?=$co?>" class="text" value="<?=$text?>" disabled>&emsp;
        <button class="clonee" onclick="myFunction(<?php echo $co; ?>)">
          <i class="fa fa-clone"></i>
        </button>
      </div>&emsp;
      <!-- <div class="displayd"> -->
        <input type="text" class="text" style="width:60%;" value="<?=$qtty?>" disabled>&emsp;
      <!-- </div> -->
    </div>
    <?php
  }

  function showDiagRow($con,$id,$date){
    $d=3;

    echo'<tr><td><b>Diagnostics</b></td><td>';    
    $res = mysqli_query($con, "SELECT * FROM diag_client WHERE client_id = $id AND date='$date'");
    while($row_med = mysqli_fetch_array($res)) {
      $diagnos_id=$row_med['diag_id'];      
      $res_prod = mysqli_query($con, "SELECT diagnostic FROM diagnostic WHERE id = '$diagnos_id'");
      while($prod_row = mysqli_fetch_array($res_prod)) {
        $d++;
        clonee($d,$prod_row['diagnostic']);
      }
    }
    echo'</td></tr>';

  }

  function showConsultRow($con,$id,$date){
    $d=30;

    echo'<tr><td><b>Consultation </b></td><td>';    
    $res = mysqli_query($con, "SELECT item FROM orders WHERE client_id = $id AND type='consultation' AND date='$date' AND voucher_rssb !=0");
    while($row_med = mysqli_fetch_array($res)) {
      $prod=$row_med['item'];      
      if($prod){
        $res_prod = mysqli_query($con, "SELECT act FROM acts WHERE act_id = '$prod' AND insured = 1");
        while($prod_row = mysqli_fetch_array($res_prod)) {
          $d++;
          clonee($d,$prod_row['act']);
          
        }
      }
    }
    echo'</td></tr>';

  }

  function showLabRow($con,$id,$date){
    $d=35;

    echo'<tr><td><b>Laboratory </b></td><td>';    
    $res = mysqli_query($con, "SELECT item FROM orders WHERE client_id = $id AND type='laboratoire' AND date='$date' AND voucher_rssb !=0");
    while($row_med = mysqli_fetch_array($res)) {
      $prod=$row_med['item'];      
      if($prod){
        $res_prod = mysqli_query($con, "SELECT act FROM acts WHERE act_id = '$prod' AND insured = 1");
        while($prod_row = mysqli_fetch_array($res_prod)) {
          $d++;
          clonee($d,$prod_row['act']);

        }
      }
    }
    echo'</td></tr>';

  }

  function showMedRow($con,$id,$date){
    $d=45;

    echo'<tr><td><b>Medicines</b></td><td>';    
    $res = mysqli_query($con, "SELECT item,quantity FROM orders WHERE client_id = $id AND type='med' AND date='$date' AND voucher_rssb !=0");
    while($row_med = mysqli_fetch_array($res)) {
      $prod=$row_med['item'];      
      $res_prod = mysqli_query($con, "SELECT description FROM products WHERE prod_id = '$prod' AND insured = 1");
      while($prod_row = mysqli_fetch_array($res_prod)) {
        $d++;
        clone_with_qtty($d,$prod_row['description'],$row_med['quantity']);

      }
    }
    echo'</td></tr>';

  }

  function showConsumRow($con,$id,$date){
    $d=70;

    echo'<tr><td><b>Consommables</b></td><td>';    
    $res = mysqli_query($con, "SELECT item,quantity FROM orders WHERE client_id = $id AND type='consommable' AND date='$date' AND voucher_rssb !=0");
    while($row_med = mysqli_fetch_array($res)) {
      $prod=$row_med['item'];      
      $res_prod = mysqli_query($con, "SELECT name_consommable FROM consommables WHERE id = '$prod' AND insured = 1");
      while($prod_row = mysqli_fetch_array($res_prod)) {
        $d++;
        clone_with_qtty($d,$prod_row['name_consommable'],$row_med['quantity']);
      }

    }
    echo'</td></tr>';

  }

  function showActRow($con,$id,$date){
    $d=90;

    echo'<tr><td><b>Acts Medical</b></td><td>';    
    $res = mysqli_query($con, "SELECT item,quantity FROM orders WHERE client_id = $id AND type='soins' AND date='$date' AND cache =0");
    while($row_med = mysqli_fetch_array($res)) {
      $prod=$row_med['item'];      
      $res_prod = mysqli_query($con, "SELECT act FROM acts WHERE act_id = '$prod' AND insured = 1");
      while($prod_row = mysqli_fetch_array($res_prod)) {
        $d++;
        clone_with_qtty($d,$prod_row['act'],$row_med['quantity']);
      }
    }
    echo'</td></tr>';

  }

  function showAmbulanceRow($con,$id,$date){
    $d=40;

    echo'<tr><td><b>Ambulance</b></td><td>';    
    $res = mysqli_query($con, "SELECT item FROM orders WHERE client_id = $id AND type='ambulance' AND date='$date' AND voucher_rssb !=0");
    while($row_med = mysqli_fetch_array($res)) {
      $prod=$row_med['item'];      
      $res_prod = mysqli_query($con, "SELECT act FROM acts WHERE act_id = '$prod' AND insured = 1");
      while($prod_row = mysqli_fetch_array($res_prod)) {
        $d++;
        clonee($d,$prod_row['act']);
      }
    }
    echo'</td></tr>';

  }

  function showReferRow($con,$id,$date){
    $d=55;

    echo'<tr><td><b>References </b></td><td>';    
    $res = mysqli_query($con, "SELECT * FROM diag_client WHERE diag_client.client_id=$id AND diag_client.date='$date' AND ref <> ''");
    while($row_med = mysqli_fetch_array($res)) {
      $d++;
      clonee($d,$row_med['ref']);

    }
    echo'</td></tr>';

  }

  function showNurseRow($con,$id,$date){

    echo'<tr><td><b>Nurse name:</b></td><td>';    
    $products = "SELECT * FROM diag_client,diagnostic WHERE diag_client.diag_id=diagnostic.id 
    AND diag_client.client_id=$id AND diag_client.date='$date'";
    $retval = mysqli_query($con,$products);
    if(! $retval ){ die('Could not get data: ' . mysqli_error($con)); }                         
    while($row = mysqli_fetch_array($retval, MYSQLI_ASSOC))
    { 
      $nurses=$row['user'];
      echo'<label class="font-weight-bold" for="">'.strtoupper($nurses).'</label>';

    }  
    echo'</td></tr>';

  }

  function showButtons($id,$date){
    require "../../link1.php";
    $datez=date('Ymd',strtotime($date));
    ?>
    <tr>
      <td></td>
      <td colspan="">      
        <button class="save" onclick="updateMutuel(<?php echo $id; ?>,<?php echo $datez; ?>)">
          <img src="../img/verified.png" width="45" height="45" style="top:5px;">
        </button>&emsp;
        <?php 
          $resultc = mysqli_query($con, "SELECT voucher_rssb FROM orders WHERE date = '$date' AND client_id=$id");
          while($row_vouch = mysqli_fetch_array($resultc)) {
            $vouch=$row_vouch['voucher_rssb'];
          }
          if($vouch==0){
        ?>
        <input type="text" id="voucher" class="" placeholder="voucher" style="height:35px;width:75px;border-radius:4px;background:white;box-shadow: inset 0 2px 4px #ccc;"  value="">&emsp;          
        <button style="height:35px;width:45px;border-radius:4px;background:#09d;" onclick="updateVouch(<?php echo $id; ?>,<?php echo $datez;?>),searchPatient('<?php echo $date; ?>','PATIENT_DATE')">
          <i class="fa fa-save"></i>
        </button>
        <?php }else{?>
          <button class="print" onclick="searchPatient('<?php echo $date; ?>','PATIENT_DATE')">
            <i class="fa fa-arrow-right"></i>&emsp;Next
          </button>
        <?php } ?>
        <button class="print">        
          <?php          
            require('../../link1.php');
            $retval = mysqli_query($con,"SELECT MAX(voucher_no) AS voucher FROM orders WHERE client_id=$id AND date='$date'");
            if(! $retval ){ die('Could not get data: ' . mysqli_error($con)); }                         
            while($row = mysqli_fetch_array($retval, MYSQLI_ASSOC))
            {
              $vn=$row['voucher'];            
              echo '&nbsp;<a href="../form_copy_nurse.php?client_id='.$id.'&date='.$date.'&vn='.$vn.'" target="_blank"><i class="fa fa-print"></i>&emsp;FICHE</a>';
            }
          ?>
        </button>
        
      </td>
    </tr>
    <tr>
      <td><label class="font-weight-bold" for=""><b style="font-size: large;">Voucher From RSSB</b></label></td>
      <td colspan=""><label class="font-weight-bold" for=""><b style="color:#07B029; font-size:34px"><?=$vouch?></b></label></td>
    </tr>
    <?php 
  }

  function showButtons2($id,$date,$column){
    require "../../link1.php";
    $datez=date('Ymd',strtotime($date));
    ?>
    <tr>
      <td></td>
      <td colspan="">
        <button class="save" onclick="updateMutuel(<?php echo $id; ?>,<?php echo $datez; ?>)">
          <img src="../img/verified.png" width="45" height="45" >
        </button>&emsp;
        <?php 
          $resultc = mysqli_query($con, "SELECT voucher_rssb FROM orders WHERE date = '$date' AND client_id=$id");
          while($row_vouch = mysqli_fetch_array($resultc)) {
            $vouch=$row_vouch['voucher_rssb'];
          }
          if($vouch==0){
        ?>
        <input type="text" id="voucher" class="" placeholder="voucher" style="height:35px;width:75px;border-radius:4px;background:white;box-shadow: inset 0 2px 4px #ccc;"  value="">&emsp;          
        <button style="height:35px;width:45px;border-radius:4px;background:#09d;" onclick="updateVouch(<?php echo $id; ?>,<?php echo $datez;?>),searchPatient('<?php echo $date; ?>','PATIENT_DATE')">
          <i class="fa fa-save"></i>
        </button>
        <?php }else{?>
          <button class="print" onclick="searchPatient('<?php echo $date; ?>','PATIENT_DATE')">
            <i class="fa fa-arrow-right"></i>&emsp;Next
          </button>
        <?php } ?>
        <button class="print">        
          <?php          
            require('../../link1.php');
            $retval = mysqli_query($con,"SELECT MAX(voucher_rssb) AS voucher FROM orders WHERE client_id=$id AND date='$date'");
            if(! $retval ){ die('Could not get data: ' . mysqli_error($con)); }                         
            while($row = mysqli_fetch_array($retval, MYSQLI_ASSOC))
            {
              $vn=$row['voucher'];            
              echo '&nbsp;<a href="../form_copy_nurse.php?client_id='.$id.'&date='.$date.'&vn='.$vn.'" target="_blank"><i class="fa fa-print"></i>&emsp;FICHE</a>';
            }
          ?>
        </button>
      </td>
    </tr>
    <tr>
      <td><label class="font-weight-bold" for=""><b style="font-size: large;">Voucher From RSSB</b></label></td>
      <td colspan=""><label class="font-weight-bold" for=""><b style="color:#07B029; font-size:34px"><?=$vouch?></b></label></td>
    </tr>
    <?php 
  }

  function updateMutuel($id,$date) {
    require "../../link1.php";
    if($con) {
      $query = "UPDATE orders SET mutuel = 1 WHERE client_id = '$id' AND date='$date'";
      $result = mysqli_query($con, $query);
      echo ($result) ? "mutuel updated" : "failed to update mutuel";
    }
  }

  function updateVouch($id,$date,$vou) {
    require "../../link1.php";
    if($con) {
      $query = "UPDATE orders SET voucher_rssb = '$vou' WHERE client_id = '$id' AND date ='$date'";
      $result = mysqli_query($con, $query);
      echo ($result) ? "mutuel updated" : "failed to update mutuel";
    }
  }
?>
<script>

  function myFunction(co) {
    var copyText = document.getElementById("cop"+co);
    copyText.select();
    copyText.setSelectionRange(0, 99999);
    navigator.clipboard.writeText(copyText.value);
    copyText.style.backgroundColor='#80F998';
    
  }
</script>
