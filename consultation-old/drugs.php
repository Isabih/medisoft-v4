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
<!DOCTYPE html
  PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml">

<head>
  <meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
  <link rel="stylesheet" href="../bootstrap/css/bootstrap.min.css">
  <script src="../search-co/jquery.js" type="text/javascript"></script>
  <script>
    $(document).ready(function () {
      $("#search-box-drug").keyup(function () {
        $.ajax({
          type: "POST",
          url: "../search-co/drugsearch.php",
          data: 'keyword=' + $(this).val(),
          beforeSend: function () {
            $("#search-box-drug").css("background", "#FFF url(LoaderIcon.gif) no-repeat 165px");
          },
          success: function (data) {
            $("#suggesstion-box-drug").show();
            $("#suggesstion-box-drug").html(data);
            $("#search-box-drug").css("background", "#FFF");
          }
        });
      });
    });

    function selectCountry(val,qtty) {
      $("#search-box-drug").val(val);
      $("#alert-box").html(`<b><span style="color:#058f05;">Available qty: </span>` + qtty + `</b>`);
      $("#suggesstion-box-drug").hide();
    }
  </script>
</head>

<body>
  <?php
  if (isset($_POST['qtty'])) {
    $act = $_POST['consum'];
    $price = "SELECT prod_id,insured,type,unit_price,description,qtty FROM products WHERE description = '$act' LIMIT 1";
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
    $id = $_POST['id'];
    $date = $_POST['date'];
    $poso = $_POST['poso'];
    $dure = $_POST['dure'];
    $service = $_POST['service'];
    $period = date("F-Y", strtotime($date));
    $user_id = $_SESSION['user_id'];
    $status = 'finished';
    if ($quantity < $qtty) {
      $s = $quantity <= 1 ? '' : 's';
      echo '<font color="salmon">We have only </font><font color="blue" >' . $description . '</font> <font color="salmon"> (<font color="#111" size="+2">&nbsp;' . $quantity . ' </font>drug';
      echo $s . '&nbsp;)!</font>';
    } else {
      $newq = $quantity - $qtty;
      // echo'--'.$act.'--'.$qtty.'--'.$id.'--'.$user_id.'--'.$item_id.'-id-'."\n";
      $productsz = "SELECT * FROM orders WHERE orders.item = '$item_id' AND orders.type = '$type' AND  client_id=$id AND orders.date='$date'";
      $retval = mysqli_query($link, $productsz);
      if (!$retval) {
        die('Could not get data: ' . mysqli_error($link));
      }
      if (mysqli_num_rows($retval) > 0) {
        echo '<font color="red" size="+2">Item already added !</font>';
      } else {
        mysqli_query($link, "INSERT INTO orders(client_id,item,quantity,unityp,period,date,service,insured,status,type,user)VALUES($id,$item_id,$qtty,$tarif,'$period','$date',$service,$insured,'$status','$type',$user_id)");
        //last id
        $last_order_id = mysqli_insert_id($link);
        $xz = mysqli_query($link, "INSERT INTO posologie (client_id,order_id,prod_id, date,item, posologie,duration) VALUES ($id,'$last_order_id','$item_id', '$date','$description','$poso','$dure')");
        $b = mysqli_query($link, "UPDATE products SET qtty =$newq  WHERE description ='$description'"); //update the stock qtty
        $upids = mysqli_query($link, "SELECT upid FROM upids WHERE client_id='$id'");
        $upid = mysqli_fetch_array($upids, MYSQLI_ASSOC);

        if ($upid == 0) {
          // echo '<script>alert("This Patient has no UPID")</script>';
        } else if ($type == 'med') {
          $type_encounter = "medication";
          $item_id = $item_id;
          include "../encounters/create_encounters.php";
        }
      }
    }
  }
  ?>
  <?php
  if ($id) {
    if ($service == 1 || $service == 2 || $service == 3 || $service == 4 || $service == 5 || $service == 6 || $service == 7 || $service == 8 || $service == 9 || $service == 10 || $service == 11 || $service == 12) {
      $select = "";

      if ($service != 7) {
        $select = "SELECT * FROM diag_client WHERE client_id='$id' AND date='$date'";
      } else {
        $clients = "SELECT age FROM clients WHERE client_id='$id'";
        $qry_run = mysqli_query($link, $clients);
        if (!$qry_run) {
          die('Could not get data: ' . mysqli_error($link));
        }
        $rows = mysqli_fetch_array($qry_run, MYSQLI_ASSOC);
        if ($rows) {
          // $agedate = $rows['age'];
          // $age = strtotime($agedate);
          // $today = $date;
          // $years = round((strtotime($today) - strtotime($agedate)) / (60 * 60 * 24 * 30 * 12), 0);
          // $months = round((strtotime($today) - strtotime($agedate)) / (60 * 60 * 24 * 30), 0);
          // $days = round((strtotime($today) - strtotime($agedate)) / (60 * 60 * 24), 0);
          $age = $rows['age'];
          if ($age instanceof DateTime) {
            $birthDate = $age;
          } elseif (is_string($age)) {
            $birthDate = new DateTime($age);
          } else {
            echo "Error: Age must be a valid date string or DateTime object.";
            exit;
          }
          $today = new DateTime();
          $interval = $birthDate->diff($today);

          $ageInDays = $interval->days;

          if ($ageInDays <= 31) {
            $ageInDays . ' Days';
          } else {
            $ageInMonths = ($interval->y * 12) + $interval->m;
            $ageInMonths . ' Months';
          }

          if ($ageInDays <= 7) {
            $select = "SELECT * FROM evaluations_yellow WHERE client_id='$id' AND date='$date' AND pcmid=309";

            // $select = "SELECT * FROM evaluations_yellow WHERE client_id='$id' AND date='$date1' AND pcmid IN (307,309)";
          }

          if ($ageInDays > 7 && $ageInMonths <= 2) {
            $select = "SELECT * FROM evaluations_red WHERE client_id='$id' AND date='$date' AND pcmid=222";

            // $select = "SELECT * FROM evaluations_red WHERE client_id='$id' AND date='$date1' AND pcmid IN (218,219,220,221, 222) AND comment != '' ";
          }

          if ($ageInMonths > 2 && $ageInMonths <= 60) {
            $select = "SELECT * FROM evaluations WHERE client_id='$id' AND date='$date' AND pcmid=215";

            // $select = "SELECT * FROM evaluations WHERE client_id='$id' AND date='$date1' AND pcmid = 215 AND comment != ''";
          }
        }
      }

      if ($select) {
        $retval_select = mysqli_query($link, $select);
        if (!$retval_select) {
          die('Could not get data: ' . mysqli_error($link));
        }

        $selectd = "SELECT * FROM diag_client WHERE client_id='$id' AND date='$date'";
        $retval_selectd = mysqli_query($link, $selectd);
        if (!$retval_selectd) {
          die('Could not get data from diag_client: ' . mysqli_error($link));
        }

        if (mysqli_num_rows($retval_selectd) > 0) {
          ?>
          <div class="container-fluid">
            <div class="row">
              <form
                action="drugs.php?id=<?= htmlspecialchars($id); ?>&insu=<?= htmlspecialchars($insu); ?>&date=<?= htmlspecialchars($date); ?>&service=<?= htmlspecialchars($service); ?>"
                method="POST" style="width: 99%;">
                <div class="col-md-12 m-2" style="display: flex;">
                  <div class="row col-md-5 mx-1">
                    <input class="form-control border border-success" type="text" id="search-box-drug" autocomplete="off"
                      name="consum" placeholder="Medicines" />
                      <span id="alert-box"></span>
                  </div>
                  <div class="row col-md-1">
                    <input class="form-control border border-success" type="text" size="3" placeholder='Qtté' name="qtty"
                      required />
                  </div>
                  <div class="row col-md-2">
                    <input class="form-control border border-success mx-2" type="text" size="3" placeholder='Posologie' name="poso" required />
                  </div>
                  <div class="row col-md-2">
                    <input class="form-control border border-success mx-2" type="number" size="3" placeholder='duration' name="dure" required />
                  </div>
                  <div class="row col-md-1">
                    <input type="hidden" value="<?= htmlspecialchars($id); ?>" name="id" />
                    <input type="hidden" value="<?= htmlspecialchars($insu); ?>" name="insu" />
                    <input type="hidden" value="<?= htmlspecialchars($date); ?>" name="date" />
                    <input type="hidden" value="med" name="type" readonly />
                    <input type="hidden" value="<?= htmlspecialchars($service); ?>" name="service" />
                    <button class="btn btn-success"><span>+</span></button>
                  </div>
                </div>
                <div class="col-md-5 mx-3">
                  <div id="suggesstion-box-drug"></div>
                </div>
              </form>
            </div>
          </div>
          <?php
        } else {
          echo '<font color="red" size="+2"><br><b>Enter Diagnostic First</b></font>';
        }
      } else {
        echo '<font color="red" size="+2"><br><b>Enter Diagnostic First</b></font>';
      }
    } else {
      ?>
      <div class="container-fluid">
        <div class="row">
          <form
            action="drugs.php?id=<?= htmlspecialchars($id); ?>&insu=<?= htmlspecialchars($insu); ?>&date=<?= htmlspecialchars($date); ?>&service=<?= htmlspecialchars($service); ?>"
            method="POST" style="width: 99%;">
            <div class="col-md-12 m-2" style="display: flex;">
              <div class="row col-md-5 mx-1">
                <input class="form-control border border-success" type="text" id="search-box-drug" autocomplete="off"
                  name="consum" placeholder="Medicines" />
                  <span id="alert-box"></span>
              </div>
              <div class="row col-md-1">
                <input class="form-control border border-success" type="text" size="3" placeholder='Qtté' name="qtty"
                  required />
              </div>
              <div class="row col-md-1">
                <input class="form-control border border-success mx-2" type="text" size="3" placeholder='Posologie'
                  name="poso" required />
              </div>
              <div class="row col-md-1">
                <input class="form-control border border-success mx-2" type="text" size="3" placeholder='duration' name="dure" required />
              </div>
              <div class="row col-md-1">
                <input type="hidden" value="<?= htmlspecialchars($id); ?>" name="id" />
                <input type="hidden" value="<?= htmlspecialchars($insu); ?>" name="insu" />
                <input type="hidden" value="<?= htmlspecialchars($date); ?>" name="date" />
                <input type="hidden" value="med" name="type" readonly />
                <input type="hidden" value="<?= htmlspecialchars($service); ?>" name="service" />
                <button class="btn btn-success"><span>+</span></button>
              </div>
            </div>
            <div class="col-md-5 mx-3">
              <div id="suggesstion-box-drug"></div>
            </div>
          </form>
        </div>
      </div>
      <?php
    }
  } else {
    echo '<font color="Salmon" size="+2">Select a Patient</font>';
  }
  ?>


</body>

</html>