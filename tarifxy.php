<!DOCTYPE html PUBLIC "-//W3C//Dth XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/Dth/xhtml1-transitional.dth">
<html xmlns="http://www.w3.org/1999/xhtml">

<head>
  <meta http-equiv="refresh" content="">
  <link rel="shortcut icon" href="img/favicon.ico" type="image/x-icon" />
	<meta name="viewport" content="width=device-width, initial-scale=1.0">
	<link rel="stylesheet" href="https://cdn.datatables.net/1.13.5/css/jquery.dataTables.min.css">
  <script type="text/javascript" src="highslide/highslide-with-html.js"></script>
  <link rel="stylesheet" type="text/css" href="highslide/highslide.css" />
  <link href="dist/css/style.min.css" rel="stylesheet">
  <link href="dist/css/icons/font-awesome/css/fontawesome-all.min.css" rel="stylesheet">
  <link href="dist/css/icons/material-design-iconic-font/css/materialdesignicons.min.css" rel="stylesheet">
  <link href="dist/css/icons/themify-icons/themify-icons.css" rel="stylesheet">
  <script type="text/javascript">
    hs.graphicsDir = 'highslide/graphics/';
    hs.outlineType = 'rounded-white';
    hs.wrapperClassName = 'draggable-header';
  </script>
  <title>.::TARIFICATION</title>
  <?php
  session_start();
  if (!$_SESSION['valid_user']) {
    header("Location: login.php");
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
  include('link.php');
  if (isset($_POST['tarif'])) {
    $id = $_POST['pid'];
    $date = date('Y-m-d');
    $PA = $_POST['tarif'];
    $PV = $PA + (20 * $PA) / 100;
    mysqli_query($link, "UPDATE products SET unit_price =$PV, date='$date', verified=0 WHERE prod_id =$id");
  }
  if (isset($_POST['mid'])) {
    $mid = $_POST['mid'];
    $t = mysqli_query($link, "DELETE FROM products WHERE prod_id='$mid'");
    if (!$t) {
      die('Error: 21' . mysqli_error($link));
    }
  }
  if (isset($_POST['description']) && ($_POST['unit_price'])) {
    $item = $_POST['description'];
    $desc = $_POST['full_desc'];
    $code = $_POST['code'];
    $assure = $_POST['insured'];
    $type = $_POST['type'];
    $date = date('Y-m-d');
    $PA = $_POST['unit_price'];
    $PV = $PA + (20 * $PA) / 100;
    mysqli_query($link, "INSERT INTO products (description, type, full_desc,code,unit_price, date, insured) VALUES ('$item', '$type', '$item',$code,$PV, '$date', '$assure')");
  }
  ?>
</head>

<body>

  <table style="font-size:13px;padding-left:10px;" width="100%" border="1" cellspacing="0" cellpadding="0" class=" text-dark">
    <tr bgcolor="#AAD5FF">
      <th style="padding-left:10px;">NEW MEDICAMENT</th>
      <th style="padding-left:10px;">INSURED?</th>
      <th style="padding-left:10px;" colspan="2">BUYING PRICE</th>
      <form action="tarifxy.php" method="post">
    </tr>
    <tr>
      <td><input type="text" name="description" size="60" class="form-control" /></td>
      <input type="hidden" name="full_desc" size="60" class="form-control" />
      <input type="hidden" name="code" size="60" class="form-control" value="0000" />
      <td>
        <select name="insured" class="form-control">
          <option value="1">Yes</option>
          <option value="0">No</option>
        </select>
      </td>
      <td><input type="text" name="unit_price" size="10" class="form-control" value="" /></td>
      <td> <input type="hidden" name="type" value="med" /></td>
      <td><button class="" style="background:transparent;border:0;"><i class="mdi mdi-checkbox-marked-circle h3"></i></button></td>
    </tr>
  </table>
  </form>
  <br>
  <hr>
  <br>
  <div style="border:0px solid #f00;overflow:auto;">
    <table style="font-size:13px;" width="100%" id="tarifTable" class="display">
      <thead>
        <tr bgcolor="#AAD5FF">
          <th colspan="10">
            <center><b>MEDICAMENTS</b></center>
          </th>
        </tr>
        <tr bgcolor="#999">
          <td><b>No</b></td>
          <td><b>DESIGNATION</b></td>
          <td><b>INSURED?</b></td>
          <td><b>BUYING PRICE</b></td>
          <td><b>&nbsp;20%</b></td>
          <td width="200"><b>SELLING PRICE</td>
          <td><b>NEW BUYING PRICE</b></td>
          <td colspan=""><i class="mdi mdi-pencil h3"></i></td>
          <td colspan=""><i class="mdi mdi-checkbox-marked-circle h3"></i></td>
          <td colspan=""><i class="mdi mdi-close-circle-outline h3"></i></td>
        </tr>
      </thead>
      <tbody>
        <?php
        $i = 0;
        $tot = 0;
        $med = "SELECT * FROM products ORDER BY description ASC";
        $retvalmed = mysqli_query($link, $med);
        if (!$retvalmed) {
          die('Could not get data: ' . mysqli_error($link));
        }
        while ($rowmed = mysqli_fetch_array($retvalmed, MYSQLI_ASSOC)) {
          $itm = $rowmed['description'];
          $pid = $rowmed['prod_id'];
          $d = date('Y-m-d');
          $i++;
          if ($d == $rowmed['date'])
            echo '<tr bgcolor="#D9FFD9">';
          elseif ($i % 2 == 0)
            echo '<tr height="15" bgcolor="#D8D8D8">';
          else
            echo '<tr>';
          echo '<form  action="tarifxy.php" method="post">';
          echo '<td width="35">' . $i . '</td>';
          echo '<td width="300">' . $rowmed['description'] . '</td>';
          echo '<td width="100">';
          if ($rowmed['insured'] == '1')
            echo 'Yes';
          else
            echo 'No';
          echo '</td>';
          $pv = $rowmed['unit_price'];
          $pa = round($pv / 1.2, 0);
          $percent = round($pa * 0.2, 0);
          echo '<td width="130" bgcolor="">' . $pa . '</td>';
          echo '<td width="130" bgcolor="">' . $percent . '</td>';
          echo '<td width="130" bgcolor="">' . $rowmed['unit_price'] . '</td>';
          echo '<td><input type="text" size="15" name="tarif"></td>';
          echo '<input type="hidden" name="pid" value="' . $rowmed['prod_id'] . '">';
          echo '<td><a href="tarifx.php?itm=' . $itm . '&pid=' . $pid . '" onclick="return hs.htmlExpand(this,{objectType:\'iframe\',width:440,height:110})"><i class="mdi mdi-pencil h3"></i></a></td>';
          echo '<td><button style="background:transparent;border:0;height:20px;"><i class="mdi mdi-checkbox-marked-circle h3"></i></button></td>';
          echo '</form>';
          echo '<td><form action="tarifxy.php" method="post">';
          echo '<input type="hidden" name="mid" value="' . $rowmed['prod_id'] . '">';
          echo '<button style="background:transparent;border:0;height:20px;"><i class="mdi mdi-close-circle-outline text-danger h3"></i></button></form></td>';
          echo '</tr>';
        }
        ?>
      </tbody>
    </table><br />
  </div>
	<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
	<script src="https://cdn.datatables.net/1.13.5/js/jquery.dataTables.min.js"></script>
  <script>
    $(document).ready(function() {
      $('#tarifTable').DataTable();
    });
  </script>
</body>

</html>