<?php
ini_set('memory_limit', '500M');
ini_set('max_execution_time', 0);
?>
<?php
error_reporting(E_ERROR | E_PARSE);
session_start();
include(__DIR__ . '/../link.php');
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
?>
<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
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

    td {
      padding-left: 10px;
    }
  </style>
</head>

<body>
  <center>
    <h3> Les copies des fiches par jour</h3>
    <hr>
    <table bgcolor="#CCC">
      <form action="../fiche/fishe-musa_pdf.php" method="post" target="_blank">
        <tr>
          <td>
            <select class="form-control" style="width:230px;" name="item">';
              <option value="souche">COPIES DES FICHES</option>
            </select>
          </td>
          <td>&nbsp;Date</td>
          <td>
            <input class="form-control" type="date" size="10" value="<?php echo date('Y-m-d') ?>" name="date">
          </td>
          <td><button class="button"><span>OK</span></button></td>
        </tr>
      </form>
    </table>
  </center>
</body>

</html>