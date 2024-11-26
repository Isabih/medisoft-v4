<?php
if (isset($_POST['reset_rssb_code'])) {
  include "../link1.php";
  $cid = $_POST['code'];
  $datec = $_POST['dat'];  
    $result = mysqli_query($con, "UPDATE orders SET voucher_rssb = '0' WHERE client_id = '$cid' AND date ='$datec'");    
    if(!$result){die("Error: " . mysqli_error($con));}
}
?>

<!DOCTYPE html>
<html lang="en" dir="ltr">
  <head>
    <meta charset="utf-8">
    <!-- <link rel="stylesheet" href="../bootstrap/css/bootstrap.min.css"> -->
		<script src="../jquery.js"></script>
		<script src="../bootstrap/js/bootstrap.min.js"></script>
    <link rel="stylesheet" href="../dist/css/icons/font-awesome/css/fontawesome-all.css" crossorigin="anonymous">
    <link rel="shortcut icon" href="../img/favicon.ico" type="image/x-icon">
    <link rel="stylesheet" href="../dist/css/icons/font-awesome/css/fontawesome-all.min.css">
    <link rel="stylesheet" href="kwivuza.css">
    <script src="js/manage_kwivuza.js"></script>
 
  </head>
  <body>
    <div class="row">
      <div class="col col-md-12">
        <hr class="col-md-12" style="padding: 0px; border-top: 2px solid  #02b6ff;">
      </div>

      <div class="col-md-12 form-group form-inline">
        &emsp;<label class="font-weight-bold" for="">Client Id :&emsp;</label>
        <input type="number" class="form-control" id="by_patient_number" placeholder="Search By CODE / ID" onkeyup="searchDatePatientCode(this.value, 'PATIENT_ID'),searchPatientCode(this.value, 'PATIENT_ID');">
        
        <div id="by_date_and_id" style="border:0px solid #f00;width:150px;position:relative;left:350px;top:-36px;"></div>
        <!-- <select name="date_code" class="form-control" id="by_date_and_id" style="width: 140px;" onchange="searchPatientDate(this.value, 'PATIENT_DATE');"> -->
            <?php
              // $iddate=$row['client_id']; 

              // $resultdate = mysqli_query($con, "SELECT DISTINCT date FROM orders WHERE client_id = '$iddate'");
              // while ($rowdate = mysqli_fetch_array($resultdate)) {
              //   echo'<option value="'.$rowdate['date'].'">';
              //   echo $rowdate['date'];
              //   echo'</option>';
              // }
              ?>
          <!-- </select> -->

        <!-- <input type="number" class="form-control" id="by_patient_number" placeholder="Search By CODE / ID" onkeyup="searchPatientCode(this.value, 'PATIENT_ID');"> -->

        <!-- <input type="date" class="form-control" value="<?=date('Y-m-d')?>" id="by_date" onchange="searchPatient(this.value, 'PATIENT_DATE');">
        &emsp; -->
        
        <!-- &emsp;<button class="refresh" onclick="location.reload();"><i class="fa fa-refresh"></i></button> -->
        <iframe src="../scrape_login/get_error.php" frameborder="0" style="background-color: #ccc;width:800px;height: 35px;border-radius:15px;"></iframe>
      </div>
      <div class="col col-md-12">
        <hr class="col-md-12" style="padding: 0px; border-top: 2px solid  #02b6ff;">
      </div>
      
      <div class="col col-md-12 table-responsive">
        <div class="table-responsive">
          <?php
            require 'php/manage_kwivuza.php'; 
          ?>
          <table class="table table-bordered table-striped table-hover" border="1">
            <thead>
             
            </thead>
            <tbody id="patients_div">
             
            </tbody>
            <tfoot>
             
            </tfoot>
          </table>
        </div>
      </div>
    </div>
  </body>

</html>