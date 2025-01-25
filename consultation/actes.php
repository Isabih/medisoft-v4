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
      $("#search-box").keyup(function() {
        $.ajax({
          type: "POST",
          url: "../search-co/actsearch.php",
          data: 'keyword=' + $(this).val(),
          beforeSend: function() {
            $("#search-box").css("background", "#FFF url(LoaderIcon.gif) no-repeat 165px");
          },
          success: function(data) {
            $("#suggesstion-box").show();
            $("#suggesstion-box").html(data);
            $("#search-box").css("background", "#FFF");
          }
        });
      });
    });

    function selectCountry(val) {
      $("#search-box").val(val);
      $("#suggesstion-box").hide();
    }
  </script>
</head>

<body>
  <?php
  if (isset($_POST['qtty'])) {
    $act = $_POST['act'];
    $price = "SELECT act_id, ta,tb,tc,td,te,insured,type FROM acts WHERE act LIKE '%$act%' LIMIT 1";
    $retvalprice = mysqli_query($link, $price);
    if (!$retvalprice) {
      die('Could not get data: ' . mysqli_error($link));
    }
    while ($rowp = mysqli_fetch_array($retvalprice, MYSQLI_ASSOC)) {
      $item_id = $rowp['act_id'];
      $ta = $rowp['ta'];
      $tb = $rowp['tb'];
      $tc = $rowp['tc'];
      $td = $rowp['td'];
      $te = $rowp['te'];
      $insured = $rowp['insured'];
      $type = $rowp['type'];
      // echo'' . $item_id.'---'.$id.'+++'.$date;

      // }
      if ($insu == 'MUSA') {
        $tarif = $ta;
      } elseif ($insu == 'Save the Children') {
        $tarif = $ta;
      } elseif ($insu == 'MMI') {
        $tarif = $tb;
      } elseif ($insu == 'UR') {
        $tarif = $tb;
      } elseif ($insu == 'RSSB') {
        $tarif = $tc;
      } elseif ($insu == 'PRIVE') {
        $tarif = $te;
      } elseif ($insu == 'PRISONER') {
        $tarif = $te;
      } elseif ($insu == 'SANLAM') {
        $tarif = $td;
      } elseif ($insu == 'UBF') {
        $tarif = $td;
      } elseif ($insu == 'EDEN CARE') {
        $tarif = $td;
      }elseif ($tarif == 0) {
        $tarif = $ta;
        $insured = 0;
      }

      $qtty = $_POST['qtty'];
      $id = $_POST['id'];
      $date = $_POST['date'];
      $service = $_POST['service'];
      $period = date("F-Y", strtotime($date));
      $user_id = $_SESSION['user_id'];
      $status = 'finished';
      // echo '' . $item_id . '---' . $id . '+++' . $insu . '***' . $date . '==' . $te;
      $productsz = "SELECT * FROM orders WHERE orders.item = '$item_id' AND orders.type = '$type' AND  client_id=$id AND orders.date='$date'";
      $retval = mysqli_query($link, $productsz);
      if (!$retval) {
        die('Could not get data: ' . mysqli_error($link));
      }
      if (mysqli_num_rows($retval) > 0) {
        echo '<font color="red" size="+2">Item already added !</font>';
      } else {
        mysqli_query($link, "INSERT INTO orders(client_id,item,quantity,unityp,period,date,service,insured,status,type,user)VALUES($id,$item_id,$qtty,$tarif,'$period','$date',$service,$insured,'$status','$type',$user_id)");
        // $upids = mysqli_query($link, "SELECT upid FROM upids WHERE client_id='$id'");
        // $upid =  mysqli_fetch_array($upids, MYSQLI_ASSOC);
  
        // if ($upid == 0) {
        //   // echo '<script>alert("This Patient has no UPID")</script>';
        // } else if ($type == 'laboratoire') {
        //   $encountermain = "encounterlabo";
        //   $type_encounter = "servicerequestlabo";
        //   $item_id = $item_id;
        //   include "../encounters/create_encounters.php";
        
        // } else if ($type == 'soins') {
        //   $type_encounter = "soins";
        //   $item_id = $item_id;
        //   include "../encounters/create_encounters.php";
        // }
      }
    }
  }
  ?>
  <div class="container-fluid">
    <!-- <div class="card"> -->
    <div class="row ">
      <form action="actes.php?id=<?= $id; ?>&insu=<?= $insu; ?>&date=<?= $date; ?>&service=<?= $service; ?>" method="POST" style="width: 99%;">
        <div class="col-md-12 m-2" style="display: flex;">
          <div class="row col-md-5 mx-2">
            <input class="form-control border border-success" type="text" id="search-box" autocomplete="off" name="act" placeholder="Medical Acts" />
          </div>
          <div class="row col-md-1 mx-2">
            <input class="form-control border border-success" type="text" size="3" placeholder='Qtté' name="qtty" require />
          </div>
          <div class="row col-md-1 mx-2">
            <input type="hidden" value="<?= $id; ?>" name="id" />
            <input type="hidden" value="<?= $insu; ?>" name="insu" />
            <input type="hidden" value="<?= $date; ?>" name="date" />
            <input type="hidden" value="<?= $service; ?>" name="service" />
            <button class="btn btn-success"><span>+</span></button>
          </div>
        </div>
        <div class="col-md-7 mx-3">
          <div id="suggesstion-box"></div>
        </div>
      </form>
    </div>
    <!-- </div> -->
  </div>
</body>

</html>