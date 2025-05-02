<?php
error_reporting(E_ERROR | E_PARSE);
session_start();
include('../link.php');

////////////////////////
$idletime = 900;
if (isset($_SESSION['timeout'])) {
  $session_life = time() - $_SESSION['timeout'];
  if ($session_life > $idletime) {
    header("Location: logout.php");
  }
}
$_SESSION['timeout'] = time();
/////////////////////
$id = $_GET['id'];
$insu = $_GET['insu'];
$date1 = $_GET['date'];
?>
<!DOCTYPE html
  PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml">

<head>
  <meta http-equiv="refresh" content="">
  <meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
  <title>Untitled Document</title>
  <style>
    .button {
      border: hidden;
      display: inline-block;
      border-radius: 4px;
      background-color: #096;
      color: #FFFFFF;
      text-align: center;
      font-size: 16px;
      padding: 10px;
      width: auto;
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
      border: 2px solid #BDF;
    }
  </style>
</head>

<body>
  <form action="tabs1.php" method="POST">
    <?php
    $defper = "SELECT age	FROM clients WHERE client_id='$id'  ";
    $retvalper = mysqli_query($link, $defper);
    if (!$retvalper) {
      die('Could not get data: ' . mysqli_error($link));
    }
    while ($defrowper = mysqli_fetch_array($retvalper, MYSQLI_ASSOC)) {
      $agedate = $defrowper['age'];
      $birthDate = new DateTime($agedate);
      $currentDate = new DateTime();
      $ageDifference = $currentDate->diff($birthDate);
      $years = $ageDifference->y;
      $months = $ageDifference->m;
      $ageInYears = $years + ($months / 12);
      $imyaka = number_format($ageInYears, 1);
    }
    // $today=date('Y-m-d');
    // $years = round((strtotime($today) - strtotime($imyaka)) / 60 / 60 / 24 / 30 / 12, 0);   
    ?>
    <table>
      <tr>
        <td>
          <select style="width:300px;" name="service">
            <option value="">Select Service...</option>
          <?php if ($imyaka <= 5) { ?>
          <option value="7">PCIME KIDS</option>
          <option value="9">DENTISTRY</option>
          <option value="3">OPHTALMOLOGY</option>
          <option value="15">PHYSIOTHERAPY</option>
          <option value="8">SURGERY</option>
            <?php } else { ?>
              <option value="1">OPD ADULTS</option>
              <option value="2">CPN</option>
              <option value="3">OPHTALMOLOGY</option>
              <option value="4">PF</option>
              <option value="5">MATERNITY</option>
              <option value="6">ARV</option>
              <option value="8">SURGERY</option>
              <option value="9">DENTISTRY</option>
              <option value="10">NCDs</option>
              <option value="11">MENTAL HEALTH</option>
              <!-- <option value="12">BABYL</option> -->
              <option value="13">EMERGENCY</option>
              <option value="14">ECHOGRAPHY</option>
              <option value="15">PHYSIOTHERAPY</option>
            <?php } ?>
          </select>
        </td>
        <td><input type="hidden" value="<?php echo $id; ?>" name="id" />
          <input type="hidden" value="<?php echo $insu; ?>" name="insu" />
          <input type="hidden" value="<?php echo $date1; ?>" name="date" />
          <button class="button"><span>+</span></button>
        </td>
      </tr>
    </table>
  </form>
</body>

</html>