<?php
  error_reporting(1|0);
  require '../link.php'; 
  if (isset($_POST['code'])) {
    $date = $_POST['date'];
  }else{
    $date = date('Y-m-d');
  }
  $query= mysqli_query($link,"SELECT DISTINCT client_id,voucher_rssb FROM orders WHERE date = '$date' ORDER BY voucher_rssb");
?>
<!DOCTYPE html>
<html lang="en" dir="ltr">
  <head>
    <meta charset="utf-8">
    <!-- <link rel="stylesheet" href="../bootstrap/css/bootstrap.min.css"> -->
		<script src="../jquery.js"></script>
		<script src="../bootstrap/js/bootstrap.min.js"></script>
    <link rel="stylesheet" href="../dist/css/icons/font-awesome/css/fontawesome-all.css" integrity="sha384-mzrmE5qonljUremFsqc01SB46JvROS7bZs3IO2EmfFsd15uHvIt+Y8vEf7N7fWAU" crossorigin="anonymous">
    <link rel="shortcut icon" href="../img/favicon.ico" type="image/x-icon">
    <link rel="stylesheet" href="../dist/css/icons/font-awesome/css/fontawesome-all.min.css">
    <link rel="stylesheet" href="kwivuza.css">
    <script src="js/manage_mutuel.js"></script>
  </head>
  <body>
    <div class="row">
      <div class="col col-md-12">
        <hr class="col-md-12" style="padding: 0px; border-top: 2px solid  #02b6ff;">
      </div>

      <div class="col-md-12 form-group form-inline">
        <form action="" method="post">
          <div class="form-group form-inline">
            &emsp;<label class="font-weight-bold" for="">Date :&emsp;</label>
            <input type="date" class="form-control" value="<?=date('Y-m-d')?>" name="date">
            &emsp;
            <button type="submit" name="code" class="refresh">OK</button> &nbsp;&nbsp;&nbsp;Date: <?= $date; ?>
          </div>
        </form>
      </div>
      <div class="col col-md-12">
        <hr class="col-md-12" style="padding: 0px; border-top: 2px solid  #02b6ff;">
      </div>
      
      <div class="col col-md-12 table-responsive">
        <div class="table-responsive">
          <table class="table table-bordered table-striped table-hover" border="1">
            <thead>
              <tr>
                <th>No</th>
                <th>Patient ID</th>
                <th>Patient Name</th>
                <th>Voucher</th>
                <th>Diagnostic</th>
                <th>Service</th>
                <th>Recorded</th>
                <th>Printed</th>
                <th>Status</th>
                <!-- <th>Action</th> -->
              </tr>
            </thead>
            <tbody>
              <?php 
                $i=0;
                while($row = mysqli_fetch_array($query)){
                  $i++;
                  $id = $row['client_id'];
                  $client_infos = mysqli_query($link,"SELECT beneficiary,insurance FROM patients WHERE patient_id = '$id'");
                  $services = mysqli_query($link,"SELECT service FROM orders WHERE client_id = '$id' AND item=288");
                  $diagnostics = mysqli_query($link,"SELECT english,date FROM diag_client,diags WHERE diag_client.client_id ='$id' AND diag_client.diag_id=diags.id AND diag_client.date ='$date'");
                  $diagnostic = mysqli_fetch_array($diagnostics);
                  $client = mysqli_fetch_array($client_infos);
                  $service = mysqli_fetch_array($services);
                  // $service = $_GET['service'];
                  
                  if($client['insurance'] == 'MUSA'):
                    if ($diagnostic['english'])
                    { 
                      // echo'All have Diagnostic';
                    }else{

                      if($i%2==0)
                      echo "<tr class='bg-light'>";
                      else
                      echo "<tr class='bg-dark'>";
                    // }
                    ?>
                    <td><?=$i;?></td>
                    <td><?=$row['client_id'];?></td>
                    <td style="width:310px;"><?=strtoupper($client['beneficiary']);?></td>
                    <td><?=$row['voucher_rssb'];?></td>
                    <td>
                      <?php 
                        if ($diagnostic['english']) 
                        echo'&nbsp;';
                        else
                        echo'<b style="color: #000;">No Diagnostic</b>';
                      ?>
                    </td>
                    <td>
                      <?php 
                          $sql = "SELECT service FROM orders WHERE client_id = '$id' AND item=288 AND date='$date'";
                          $result = $link->query($sql);

                          if ($result) {
                              
                              
                              
                              while ($row = $result->fetch_assoc()) {
                                  $service2 = $row["service"];

                                  
                                  switch ($service2) {
                                    
                                      case "1":
                                          echo 'OPD ADULTS';
                                          break;
                                      case "2":
                                          echo 'CPN';
                                          break;
                                      case "3":
                                            echo 'IPD';
                                            break;
                                      case "4":
                                            echo 'PF';
                                            break;
                                      case "5":
                                            echo 'Maternity';
                                            break;
                                      case "6":
                                            echo 'ARV';
                                            break;
                                      case "7":
                                            echo 'OPD KIDS';
                                            break;
                                      case "8":
                                            echo 'SURGERY';
                                            break;
                                      case "9": 
                                            echo 'DENTISTRY';
                                            break;
                                      case "10":
                                            echo 'NCDs';
                                            break;
                                      case "11":
                                            echo 'MENTAL HEALTH';
                                            break;
                                      case "12":
                                            echo 'BABYL';
                                            break;
                                      
                                      default:
                                          
                                  }
                              }
                              
                          } ?>
</td>
                    <td>
                      <?php 
                        if ($row['voucher_rssb'] == 0) 
                        echo'<b style="color:salmon">Not Recorded</b>';
                        else
                        echo'<b style="color:green">Recorded</b>';
                        
                      ?>
                    </td>
                    <td>
                        <?php
                          $query5= mysqli_query($link,"SELECT printed FROM orders WHERE date = '$date' AND client_id = '$id' AND printed=0");
                          if(!$query5){die('Error here: ' . mysqli_error($link));}
                          if($row = mysqli_num_rows($query5)>0){
                            echo'<b style="color:salmon">Not Printed</b>';
                          }else{
                            echo'<b style="color:blue">Printed</b>';
                          }
                        ?>                  
                    </td>
                    <td>
                        <?php
                          $query5= mysqli_query($link,"SELECT cache FROM orders WHERE date = '$date' AND client_id = '$id' AND (cache=0 OR cache=2)");
                          if(!$query5){die('Error here: ' . mysqli_error($link));}
                          if($row = mysqli_num_rows($query5)>0){
                            echo'<b style="color:salmon">Not Completed</b>';
                          }else{
                            echo'<b style="color:#5ca3d3">Completed</b>';
                          }
                        ?> 
                    </td>
                  </tr>
                  
                  <?php 
                    }
                      endif;
                } 
              ?>
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </body>

</html>