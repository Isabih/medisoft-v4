<?php include(__DIR__ . '/link.php');
error_reporting(E_ERROR | E_PARSE);
session_start();
if (!$_SESSION['valid_user']) {
  header("Location: login.php");
  exit;
}
$id = $_GET['id'];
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
  case "MIS.UR":
    $insu = 12;
    break;
  case "ALIGHT/UNHCR":
    $insu = 13;
    break;
  case "UBF":
    $insu = 14;
    break;
  case "PRISONER":
    $insu = 15;
    break;
  case "EDEN CARE":
    $insu = 16;
    break;
  default:
    //echo "No Insurance";
}

$period = $_GET['period'];
$categorie = $_GET['categorie'];
$service = $_GET['service'];
$today = date('Y-m-d');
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
      xmlhttp.onreadystatechange = function() {
        if (xmlhttp.readyState == 4 && xmlhttp.status == 200) {
          document.getElementById("poll").innerHTML = xmlhttp.responseText;
        }
      }
      xmlhttp.open("GET", "find_lab.php?product=" + int + "&insu=" + insu + "&id=" + id + "&date=" + date + "&service=" + service, true);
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

    .button:hover span:after {
      opacity: 1;
      right: 0;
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
    <form action="actadd-co.php" method="POST">
      <table>
        <tr>
          <td>
            <!---------------------------------------------------------------------------------------->
            <form action="" method="post">
              <input type="text" placeholder="Exam name "
                style="border: 1px solid #069;  height:30px; padding-left:30px;  font-size:16px;" autocomplete="off"
                name="product" size="30"
                onKeyUp="getVote(this.value,<?php echo $insu; ?>,<?php echo $id; ?>,<?php echo $date; ?>,<?php echo $service; ?>)" />
            </form>
            <!---------------------------------------------------------------------------------------->
          </td>
          <td>


          </td>
        </tr>
      </table>
    </form>
    <div id="poll"></div>
  </center>
</body>

</html>