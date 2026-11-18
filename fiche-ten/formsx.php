<!DOCTYPE html PUBLIC "-//W3C//Dth XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/Dth/xhtml1-transitional.dth">
<html xmlns="http://www.w3.org/1999/xhtml">

<head>
  <meta http-equiv="refresh" content="">
  <link rel="shortcut icon" href="../img/favicon.ico" type="image/x-icon" />
  <meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
  <link href="../dist/css/style.min.css" rel="stylesheet">
  <link rel="stylesheet" href="../css/medisoft.css">
  <title>.::MEDICAMENTS</title>

  <?php
  error_reporting(E_ERROR | E_PARSE);
  include(__DIR__ . '/../link.php');
  session_start();
  if (!$_SESSION['valid_user']) {
    header("Location: ../login.php");
    exit;
  }

  include(__DIR__ . '/../sections/html_functions.php');

  ?>
</head>

<body>
  <center>
    <h3> Les copies des fiches par jour</h3>
    <hr>
    <table bgcolor="#CCC">
      <form action="form-copies.php" method="post" target="_blank">
        <tr>
          <td>
            <select class="form-control" style="width:230px;" name="item">';
              <option value="souche">COPIES DES FICHES</option>
            </select>
          </td>
          <td>&nbsp;Date</td>
          <td>
            <?php date_picker('date'); ?>
          </td>
          <td>
            <button class="button">
              <span>OK</span>
            </button>
          </td>
        </tr>
      </form>
    </table>
  </center>
</body>

</html>