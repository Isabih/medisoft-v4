<!DOCTYPE html PUBLIC "-//W3C//Dth XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/Dth/xhtml1-transitional.dth">
<html xmlns="http://www.w3.org/1999/xhtml">

<head>
  <link rel="shortcut icon" href="img/favicon.ico" type="image/x-icon" />
  <meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
  <script type="text/javascript" src="../highslide/highslide-with-html.js"></script>
  <link rel="stylesheet" type="text/css" href="../highslide/highslide.css" />
  <script type="text/javascript">
    hs.graphicsDir = '../highslide/graphics/';
    hs.outlineType = 'rounded-white';
    hs.wrapperClassName = 'draggable-header';
  </script>
  <?php
  error_reporting(1 | 0);
  session_start();
  if (!$_SESSION['valid_user']) {
    header("Location: ../login.php");
    exit;
  }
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
  <?php
  include(__DIR__ . '/../link.php');
  $diagnostic = $_GET['diagnostic'];
  $diag_id = $_GET['diag_id'];
  if (isset($_POST['itemx'])) {
    $itemx = $_POST['itemx'];
    $pidx = $_POST['pidx'];
    $date = date('Y-m-d');
    $zs = "UPDATE diagnostic SET diagnostic='$itemx' WHERE id=$pidx ";
    $zr = mysqli_query($link, $zs);
    if (!$zr) {
      die('Error In The Update Query: ' . mysqli_error($link));
    } else {
      echo 'Updated Successfully!!!';
    }
  }
  ?>
</head>

<body>
  <table style="font-size:13px; border-collapse: collapse;" width="0" border="1" cellspacing="0" cellpadding="0">
    <tr bgcolor="#FBF">
      <th colspan="2">EDIT DIAGNOSTIC</th>
      <form action="duplicatex.php" method="post">
    </tr>
    <tr>
      <td><input type="hidden" value="<?php echo $diag_id; ?>" name="pidx" />
        <input type="text" value="<?php echo $diagnostic; ?>" name="itemx" size="50" />
      </td>
      <td><input type="submit" value="" style="background-image:url(../img/add.jpg); background-repeat:no-repeat;" /></td>
    </tr>
  </table>
  </form>
</body>

</html>