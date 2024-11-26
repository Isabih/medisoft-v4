<?php
error_reporting(E_ERROR | E_PARSE);
session_start();
if (!$_SESSION['valid_user']) {
  header("Location: login.php");
  exit;
}

include('../link.php');

$id = $_GET['id'];
$insu = $_GET['insu'];
$date = $_GET['date'];
$service = $_GET['service'];

// mysqli_query($link, "DROP VIEW labo");

// mysqli_query($link, "CREATE VIEW labo AS SELECT act FROM  acts WHERE active=1");

?>
<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml">

<head>
  <meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
  <link rel="stylesheet" href="../bootstrap/css/bootstrap.min.css">
  <script src="../search-co/jquery.js" type="text/javascript"></script>
  <script>
    $(document).ready(function() {
      $("#search-box-drug").keyup(function() {
        $.ajax({
          type: "POST",
          url: "../search-co/drugsearch-suggest.php",
          data: 'keyword=' + $(this).val(),
          beforeSend: function() {
            $("#search-box-drug").css("background", "#FFF url(LoaderIcon.gif) no-repeat 165px");
          },
          success: function(data) {
            $("#suggesstion-box-drug").show();
            $("#suggesstion-box-drug").html(data);
            $("#search-box-drug").css("background", "#FFF");
          }
        });
      });
    });

    function selectCountry(val) {
      $("#search-box-drug").val(val);
      $("#suggesstion-box-drug").hide();
    }
  </script>
</head>

<body>
<?php
  if (isset($_POST['qtty'])) {
    $act = $_POST['consum'];
    $price = "SELECT prod_id,insured,type,unit_price,description,qtty FROM products WHERE description LIKE '%$act%' LIMIT 1";
    $retvalprice = mysqli_query($link, $price);
    if (!$retvalprice) {
      die('Could not get data: ' . mysqli_error($link));
    }
    while ($rowp = mysqli_fetch_array($retvalprice, MYSQLI_ASSOC)) {
      $item_id = $rowp['prod_id'];
      $insured = $rowp['insured'];
      $type = $rowp['type'];
      $tarif = $rowp['unit_price'];
      $description = $rowp['description'];
      $quantity = $rowp['qtty'];
    }

    $qtty = $_POST['qtty'];
    $idd = $_POST['id'];
    $date = $_POST['date'];
    $poso = $_POST['poso'];
    $service = $_POST['service'];
    $period = date("F-Y", strtotime($date));
    $user_id = $_SESSION['user_id'];
    $status='finished';

      // $newq=$quantity-$qtty;
      // // echo'--'.$act.'--'.$qtty.'--'.$id.'--'.$user_id.'--'.$item_id.'-id-'."\n";
      // $productsz = "SELECT * FROM orders WHERE orders.item = '$item_id' AND client_id=$id AND orders.date='$date'";
      // $retval = mysqli_query($link, $productsz);
      // if (!$retval) {
      //   die('Could not get data: ' . mysqli_error($link));
      // }
      // if (mysqli_num_rows($retval) > 0) {
      //   echo '<font color="red" size="+2">Item already added !</font>';
      // } else {
        mysqli_query($link, "INSERT INTO sugestion(client_id,description,qtty,date,service,posologie,user)VALUES($id,'$act',$qtty,'$date',$service,'$poso',$user_id)");
        // $xz = mysqli_query($link, "INSERT INTO posologie (client_id,prod_id, date,item, posologie) VALUES ($id,'$item_id', '$date','$description','$poso')");
        // $b = mysqli_query($link, "UPDATE products SET qtty =$newq  WHERE description ='$description'"); //update the stock qtty
  
      // }
    // }
  }

  if($id){
  if ($service == 1 || $service == 3 || $service == 7 || $service == 9 || $service == 10 || $service == 11 || $service == 12) {
    if ($service != 7) {
      $select = "SELECT * FROM evaluations_old WHERE client_id='$id' AND date='$date' AND indicator_id=9";
    }

    if ($service == 7) {
      $clients = "SELECT age FROM clients WHERE client_id='$id'";
      $qry_run = mysqli_query($link, $clients);
      if (!$qry_run) {
        die('Could not get data:' . mysqli_error($link));
      }
      while ($rows = mysqli_fetch_array($qry_run, MYSQLI_ASSOC)) {
        $agedate = $rows['age'];
        $age = strtotime($agedate);
        $today = date('Y-m-d');
        $today = $date;
        $years = round((strtotime($today) - strtotime($agedate)) / 60 / 60 / 24 / 30 / 12, 0);
        $months = round((strtotime($today) - strtotime($agedate)) / 60 / 60 / 24 / 30, 0);
        $days = round((strtotime($today) - strtotime($agedate)) / 60 / 60 / 24, 0);

        if ($days <= 7) {
          $select = "SELECT * FROM evaluations_yellow WHERE client_id='$id' AND date='$date' AND pcmid=309";
        }

        if ($days >= 7 && $months < 2) {
          $select = "SELECT * FROM evaluations_red WHERE client_id='$id' AND date='$date' AND pcmid=222";
        }

        if ($months >= 2 && $years < 5) {
          $select = "SELECT * FROM evaluations WHERE client_id='$id' AND date='$date' AND pcmid=215";
        }
      
      }
    }

    $retval_select = mysqli_query($link, $select);
    if (!$retval_select) {
      die('Could not get data: n ' . mysqli_error($link));
    }
    if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
  ?>
  <div class="container-fluid">
    <!-- <div class="card"> -->
      <div class="row ">
        <form action="drugs-suggest.php?id=<?= $id; ?>&insu=<?= $insu; ?>&date=<?= $date; ?>&service=<?= $service; ?>" method="POST" style="width: 99%;">
          <div class="col-md-12 m-2" style="display: flex;">
            <div class="row col-md-5 mx-1">
              <input class="form-control border border-success" type="text" id="search-box-drug" autocomplete="off" name="consum" placeholder="Medecines" />
            </div>
            <div class="row col-md-1 ">
              <input class="form-control border border-success" type="text" size="3" placeholder='Qtté' name="qtty" require />
            </div>
            <div class="row col-md-2 ">
              <input class="form-control border border-success mx-2" type="text" size="3" placeholder='Posologie' name="poso" require />
            </div>
            <div class="row col-md-1 ">
              <input type="hidden" value="<?= $id; ?>" name="id" />
              <input type="hidden" value="<?= $insu; ?>" name="insu" />
              <input type="hidden" value="<?= $date; ?>" name="date" />
              <input type="hidden" value="med" name="type" readonly/>
              <input type="hidden" value="<?= $service; ?>" name="service" />
              <button class="btn btn-success"><span>+</span></button>
            </div>
          </div>
          <div class="col-md-5 mx-3">
            <div id="suggesstion-box-drug"></div>
          </div>
        </form>
      </div>
    <!-- </div> -->
  </div>
  <?php
			} else {
				echo '<font color="red" size="+2"><br><b>Enter the missing infoss (Plaint, T<sup>o</sup>,...) </b></font>';
			}
		} else { ?>
      <div class="container-fluid">
    <!-- <div class="card"> -->
      <div class="row ">
        <form action="drugs-suggest.php?id=<?= $id; ?>&insu=<?= $insu; ?>&date=<?= $date; ?>&service=<?= $service; ?>" method="POST" style="width: 99%;">
          <div class="col-md-12 m-2" style="display: flex;">
            <div class="row col-md-5 mx-1">
              <input class="form-control border border-success" type="text" id="search-box-drug" autocomplete="off" name="consum" placeholder="Medecines" />
            </div>
            <div class="row col-md-1 ">
              <input class="form-control border border-success" type="text" size="3" placeholder='Qtté' name="qtty" require />
            </div>
            <div class="row col-md-2 ">
              <input class="form-control border border-success mx-2" type="text" size="3" placeholder='Posologie' name="poso" require />
            </div>
            <div class="row col-md-1 ">
              <input type="hidden" value="<?= $id; ?>" name="id" />
              <input type="hidden" value="<?= $insu; ?>" name="insu" />
              <input type="hidden" value="<?= $date; ?>" name="date" />
              <input type="hidden" value="med" name="type" readonly/>
              <input type="hidden" value="<?= $service; ?>" name="service" />
              <button class="btn btn-success"><span>+</span></button>
            </div>
          </div>
          <div class="col-md-5 mx-3">
            <div id="suggesstion-box-drug"></div>
          </div>
        </form>
      </div>
    <!-- </div> -->
  </div>
		<?php }}else echo '<font color="Salmon" size="+2">Select a Patient</font>';	?>

</body>

</html>

