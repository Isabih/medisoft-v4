<?php
session_start();
if (!$_SESSION['valid_user']) {
  header("Location: login.php");
  exit;
}
?>
<?php
include('../link.php');
$id = $_GET['id'];
$service = $_GET['service'];
$date1 = $_GET['date'];
$date = date('Ymd', strtotime($date1));
$insu1 = $_GET['insu'];
switch ($insu1) {
  case "MUSA":
    $insu = 1;
    break;
  case "MEDIPLAN":
    $insu = 2;
    break;
  case "SANLAM":
    $insu = 3;
    break;
  case "RADIANT":
    $insu = 4;
    break;
  case "RSSB":
    $insu = 5;
    break;
  case "MMI":
    $insu = 6;
    break;
  case "UR":
    $insu = 7;
    break;
  case "INDIGENT":
    $insu = 8;
    break;
  case "COMPASSION":
    $insu = 9;
    break;
  case "PRIVE":
    $insu = 10;
    break;
  case "PRIME":
    $insu = 11;
    break;
  case "EDEN CARE":
    $insu = 12;
    break;
  default:
}
?>
<!DOCTYPE html
  PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml">

<head>
  <meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
  <title>Untitled Document</title>
  <script>
    function getVote(int, insu, id, date, service) {
      if (window.XMLHttpRequest) {
        // code for IE7+, Firefox, Chrome, Opera, Safari
        xmlhttp = new XMLHttpRequest();
      } else { // code for IE6, IE5
        xmlhttp = new ActiveXObject("Microsoft.XMLHTTP");
      }
      xmlhttp.onreadystatechange = function () {
        if (xmlhttp.readyState == 4 && xmlhttp.status == 200) {
          document.getElementById("poll").innerHTML = xmlhttp.responseText;
        }
      }
      xmlhttp.open("GET", "meddetails.php?product=" + int + "&insu=" + insu + "&id=" + id + "&date=" + date + "&service=" + service, true);
      xmlhttp.send();
    }
  </script>
  <style>
    .button {
      border: hidden;
      display: inline-block;
      border-radius: 4px;
      background-color: #FFF;
      color: #000;
      text-align: left;
      font-size: 16px;
      padding: 0px;
      width: 500px;
      transition: all 0.5s;
      cursor: pointer;
      margin: 2px;
    }

    .button span {
      cursor: pointer;
      display: inline-block;
      position: relative;
      transition: 0.5s;
    }

    .button span:after {
      content: '+';
      position: absolute;
      opacity: 0;
      top: 0;
      right: -20px;
      transition: 0.5s;
    }

    .button:hover span {
      /* padding-right: 25px; */
    }

    .button1 {
      border: hidden;
      display: inline-block;
      border-radius: 4px;
      color: #FFFFFF;
      text-align: center;
      font-size: 16px;
      padding: 3px;
      width: auto;
      transition: all 0.5s;
      cursor: pointer;
      margin: 2px;
      background-image: url(img/print-button.png);
      background-repeat: no-repeat;
    }

    .button1 span {
      cursor: pointer;
      display: inline-block;
      position: relative;
      transition: 0.5s;
    }

    .button:hover span:after {
      opacity: 1;
      right: 0;
    }

    .test:hover {
      background-color: #F4F4F4;
    }

    input,
    select {
      border: 1px solid #069;
      height: 22px;
      padding-left: 30px;
      font-size: 16px;
    }

    tr:hover {
      border: 1px solid #F00;
    }
  </style>
</head>

<body>
  <center>
    <form action="" method="POST">
      <table>
        <tr>
          <td>
            <?php
            $med = "SELECT * FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.client_id='$id' AND clients.insurance='$insu1' AND diag_client.date='$date1'";
            $rtvalmed = mysqli_query($link, $med);
            if (!$rtvalmed) {
              die('Could not get data: ' . mysqli_error($link));
            }
            if (mysqli_num_rows($rtvalmed) > 0) {
              $res = mysqli_fetch_array($rtvalmed, MYSQLI_ASSOC);
              $diag = $res['diag_id'];
              if ($service == 1 || $service == 3 || $service == 7 || $service == 9 || $service == 10 || $service == 11 || $service == 12) {
                if ($service != 7) {
                  $select = "SELECT * FROM evaluations_old WHERE client_id='$id' AND date='$date1' AND indicator_id=9";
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
                    $today = $date1;
                    $years = round((strtotime($today) - strtotime($agedate)) / 60 / 60 / 24 / 30 / 12, 0);
                    $months = round((strtotime($today) - strtotime($agedate)) / 60 / 60 / 24 / 30, 0);
                    $days = round((strtotime($today) - strtotime($agedate)) / 60 / 60 / 24, 0);

                    if ($days <= 7) {
                      $select = "SELECT * FROM evaluations_yellow WHERE client_id='$id' AND date='$date1' AND pcmid=309";
                    }

                    if ($days >= 7 && $months < 2) {
                      $select = "SELECT * FROM evaluations_red WHERE client_id='$id' AND date='$date1' AND pcmid=222";
                    }

                    if ($months >= 2 && $years < 5) {
                      $select = "SELECT * FROM evaluations WHERE client_id='$id' AND date='$date1' AND pcmid=215";
                    }
                  }
                }

                // if($service!=7 && $service!=1){
                // $select = "SELECT age FROM clients WHERE client_id='$id'";
                // }
                $retval_select = mysqli_query($link, $select);
                if (!$retval_select) {
                  die('Could not get data: n ' . mysqli_error($link));
                }
                if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
                  ?>
                  <iframe
                    style="position:absolute; left:1px; border: 0px solid #F00; width: 545px; height: 164px; background-color:#FFF;"
                    src="medoc.php"></iframe>
                  <?php
                } else {
                  echo '<font color="red" size="+2"><br><b>No Plainte Entered! </b></font>';
                  // echo'<iframe style="position:absolute; left:1px; border: 0px solid #F00; width: 545px; height: 164px; background-color:#FFF;" src="medoc.php"></iframe> ';
                }
              }
            } else {
              echo '<font color="red" size="+2"><br><b>No Diagnostics Entered! </b></font>';
            }
            ?>
    </form>
    </td>
    </tr>
    <tr>
      <td>
        <?php
        $med = "SELECT * FROM diag_client,clients WHERE clients.client_id=diag_client.client_id AND diag_client.client_id='$id' AND clients.insurance='$insu1' AND diag_client.date='$date1'";
        $rtvalmed = mysqli_query($link, $med);
        if (!$rtvalmed) {
          die('Could not get data: ' . mysqli_error($link));
        }
        if (mysqli_num_rows($rtvalmed) > 0) {
          $res = mysqli_fetch_array($rtvalmed, MYSQLI_ASSOC);
          $diag = $res['diag_id'];
          if ($service == 1 || $service == 3 || $service == 7 || $service == 9 || $service == 10 || $service == 11 || $service == 12) {
            if ($service != 7) {
              $select = "SELECT * FROM evaluations_old WHERE client_id='$id' AND date='$date1' AND indicator_id=9";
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
                $today = $date1;
                $years = round((strtotime($today) - strtotime($agedate)) / 60 / 60 / 24 / 30 / 12, 0);
                $months = round((strtotime($today) - strtotime($agedate)) / 60 / 60 / 24 / 30, 0);
                $days = round((strtotime($today) - strtotime($agedate)) / 60 / 60 / 24, 0);

                if ($days <= 7) {
                  $select = "SELECT * FROM evaluations_yellow WHERE client_id='$id' AND date='$date1' AND pcmid=309";
                }

                if ($days >= 7 && $months < 2) {
                  $select = "SELECT * FROM evaluations_red WHERE client_id='$id' AND date='$date1' AND pcmid=222";
                }

                if ($months >= 2 && $years < 5) {
                  $select = "SELECT * FROM evaluations WHERE client_id='$id' AND date='$date1' AND pcmid=215";
                }
              }
            }

            // if($service!=7 && $service!=1){
            //   // echo'<input  type="text" placeholder="Medicine name " style="position:absolute; left:12px; top:26px; border: 1px solid #069; width: 245px; height:22px; padding-left:30px;  font-size:16px;" autocomplete="off" name="product" size="30" onKeyUp="getVote(this.value,'.$insu.','.$id.','.$date.','.$service.')"/>';
            //   $select = "SELECT age FROM clients WHERE client_id='$id'";
            // }
            $retval_select = mysqli_query($link, $select);
            if (!$retval_select) {
              die('Could not get data: n ' . mysqli_error($link));
            }
            if ($qry_ret = mysqli_num_rows($retval_select) > 0) {
              ?>
              <!---------------------------------------------------------------------------------------->
              <form action="" method="post">
                <input type="text" placeholder="Medicine name "
                  style="position:absolute; left:12px; top:26px; border: 1px solid #069; width: 245px; height:22px; padding-left:30px;  font-size:16px;"
                  autocomplete="off" name="product" size="30"
                  onKeyUp="getVote(this.value,<?php echo $insu; ?>,<?php echo $id; ?>,<?php echo $date; ?>,<?php echo $service; ?>)" />
              </form>
              <!---------------------------------------------------------------------------------------->
              <?php
            } else { ?>
              <!-- <form action="" method="post">
<input  type="text" placeholder="Medicine name " style="position:absolute; left:12px; top:26px; border: 1px solid #069; width: 245px; height:22px; padding-left:30px;  font-size:16px;" autocomplete="off" name="product" size="30" onKeyUp="getVote(this.value,<?php echo $insu; ?>,<?php echo $id; ?>,<?php echo $date; ?>,<?php echo $service; ?>)"/>
</form> -->
            <?php }
          } else { ?>
            <form action="" method="post">
              <input type="text" placeholder="Medicine name "
                style="position:absolute;left:12px;top:31px;border: 1px solid #069;width: 245px;height:22px;padding-left:30px;font-size:16px;z-index:1;"
                autocomplete="off" name="product" size="30"
                onKeyUp="getVote(this.value,<?php echo $insu; ?>,<?php echo $id; ?>,<?php echo $date; ?>,<?php echo $service; ?>)" />
            </form>
            <iframe
              style="position:absolute; left:1px; border: 0px solid #F00; width: 545px; height: 164px; background-color:#FFF;"
              src="medoc.php"></iframe>
          <?php }
        } else {
          // echo 'No Diagnostics Entered! ';
        }
        ?>
      </td>
    </tr>
    </tr>
    </table>
    <form action="medoc.php" method="post" name="form1">
      <div id="poll" style="position:absolute; left:18px; top:80px;"></div>
    </form>
  </center>
</body>

</html>