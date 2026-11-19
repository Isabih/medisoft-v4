<?php
error_reporting(E_ERROR | E_PARSE);
include(__DIR__ . '/link.php');

if (isset($_POST['item'])) {
  $choice = $_POST['item'];
  $d1 = $_POST['date1'];
  $d2 = $_POST['date2'];

  if ($choice == 'hmis2') {
    include(__DIR__ . '/hmis2.php');
    exit;
  } elseif ($choice == 'hmis3') {
    include(__DIR__ . '/hmis3.php');
    exit;
  } elseif ($choice == 'hmis4') {
    include(__DIR__ . '/hmis4.php');
    exit;
  } else {
    include(__DIR__ . '/hmis5.php');
    exit;
  }
}
?>
<!DOCTYPE html PUBLIC "-//W3C//Dth XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/Dth/xhtml1-transitional.dth">
<html xmlns="http://www.w3.org/1999/xhtml">

<head>
  <meta http-equiv="refresh" content="">
  <link rel="shortcut icon" href="img/favicon.ico" type="image/x-icon" />
  <meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
  <link href="../css/medisoft.css" rel="stylesheet" type="text/css" media="screen" />
  <title>.::HMIS::.</title>

  <?php
  error_reporting(E_ERROR | E_PARSE);
  include(__DIR__ . '/link.php');
  session_start();
  if (!$_SESSION['valid_user']) {
    header("Location: login.php");
    exit;
  }
  ?>
</head>

<body bgcolor="">
  <h3> HMIS REPORTS</h3>
  <table width="0" bgcolor="#CCCCCC" border="0" style="font-size:15px; border-collapse: collapse;" cellspacing="0" cellpadding="0">
    <form action="hmis_report.php" method="POST" target="_blank">
      <tr>
        <td>
          <select style="width:300px;" name="item">
            <option value="hmis2">0 - 7 Days</option>
            <option value="hmis3">7 Days - 2 Months</option>
            <option value="hmis4">2 Months - 5 Years</option>
            <option value="hmis5">OPD</option>
          </select>
        </td>
        <td>&nbsp;&nbsp;Date From:&nbsp;</td>
        <td><input type="date" size="10" value="<?php echo date('Y-m-d') ?>" name="date1">&nbsp;&nbsp;To:&nbsp;</td>
        <td><input type="date" size="10" value="<?php echo date('Y-m-d') ?>" name="date2"></td>
        <td><button class="button"><span>OK</span></button></td>
      </tr>
    </form>
  </table>
</body>

</html>