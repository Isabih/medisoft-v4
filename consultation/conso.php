<?php
error_reporting(1 | 0);
session_start();
if (!$_SESSION['valid_user']) {
  header("Location: login.php");
  exit;
}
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
      } else {  // code for IE6, IE5
        xmlhttp = new ActiveXObject("Microsoft.XMLHTTP");
      }
      xmlhttp.onreadystatechange = function () {
        if (xmlhttp.readyState == 4 && xmlhttp.status == 200) {
          document.getElementById("poll").innerHTML = xmlhttp.responseText;
        }
      }
      xmlhttp.open("GET", "consdetails.php?product=" + int + "&insu=" + insu + "&id=" + id + "&date=" + date + "&service=" + service, true);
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
      content: '»';
      position: absolute;
      opacity: 0;
      top: 0;
      right: -20px;
      transition: 0.5s;
    }

    .button:hover span {
      padding-right: 25px;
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
            <iframe
              style="position:absolute; left:1px; border: 0px solid #F00; width: 500px; height: 64px; background-color:#FFF;"
              src="consoc.php"></iframe>
    </form>
    </td>
    </tr>
    <tr>
      <td>
        <!---------------------------------------------------------------------------------------->
        <form action="" method="post">
          <input type="text" placeholder="Consumable name "
            style="position:absolute; left:17px; top:25px; border: 1px solid #069; width: 301px; height:23px; padding-left:30px;  font-size:16px;"
            autocomplete="off" name="product" size="30"
            onKeyUp="getVote(this.value,<?php echo $insu; ?>,<?php echo $id; ?>,<?php echo $date; ?>,<?php echo $service; ?>)" />
        </form>
        <!---------------------------------------------------------------------------------------->
      </td>
    </tr>
    </tr>
    </table>
    <!--</form>-->
    <form action="consoc.php" method="post" name="form1">
      <div id="poll" style="position:absolute; left:18px; top:80px;"></div>
    </form>
  </center>
</body>

</html>