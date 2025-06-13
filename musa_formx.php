<!DOCTYPE html
    PUBLIC "-//W3C//Dth XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/Dth/xhtml1-transitional.dth">
<html xmlns="http://www.w3.org/1999/xhtml">

<head>
    <meta http-equiv="refresh" content="">
    <link rel="shortcut icon" href="img/favicon.ico" type="image/x-icon" />
    <script type="text/javascript" src="highslide/highslide-with-html.js"></script>
    <link rel="stylesheet" type="text/css" href="highslide/highslide.css" />
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
    <link href="dist/css/style.min.css" rel="stylesheet">
    <link href="css/medisoft.css" rel="stylesheet" type="text/css" media="screen" />
    <title>.::MEDICAMENTS</title>

    <?php
  error_reporting(E_ERROR | E_PARSE);
  include('link.php');
  session_start();
  if (!$_SESSION['valid_user']) {
    header("Location: login.php");
    exit;
  }
  ?>

</head>

<body>
    <div class="row">
        <div class="col-lg-6">
            <h3> Find a Form</h3>
            <table bgcolor="#CCC">
                <form action="musa_form1.php" method="post">
                    <tr>
                        <th>CLIENT ID:</th>
                        <td><input type="text" value="" name="client"></td>
                        <td><button class="button"><span>OK</span></button></td>
                    </tr>
                </form>
            </table>
        </div>
        <div class="col-lg-6">
            <div class="coment" style=" padding: 5px; border-radius: 10px; box-shadow: 20px;">
                <?php
        echo '<center><table style="font-size:11px; border-collapse: collapse;" widtd ="0" border="1" bordercolor="#999" cellspacing="0" cellpadding="0">
          <tr bgcolor="#CCCCCC">
            <td><strong>No</strong></td>
            <td><strong>CODE</strong></td>
            <td><strong>VOUCHER#</strong></td>    
            <td><strong>NAME</strong></td>
            <td><strong>Status</strong></td>
            <td ><strong>PRINT</strong></td>	
          </tr>';
        $today = date('Y-m-d');
        //$today='2020-05-26';
        $j = 1;
        $products = "SELECT DISTINCT voucher_no FROM orders WHERE date='$today' AND voucher_no != 0 ORDER BY voucher_no DESC";
        $retval = mysqli_query($link, $products);
        if (!$retval) {
          die('Could not get data: ' . mysqli_error($link));
        }
        while ($row = mysqli_fetch_array($retval, MYSQLI_ASSOC)) {
          if ($j % 2 == 0) {
            echo '<tr bgcolor="#D9FFD9">';
          } else {
            echo '<tr>';
          }
          echo '<td>' . $j++ . '</td>';
          //include('copy2.php');                  
          ///////////////////////////////////////////////////////////////////////////////////////////////					 
          $vn = $row['voucher_no'];
          $products3 = "SELECT orders.date,orders.client_id,patients.beneficiary,printed FROM orders,patients WHERE patients.patient_id=orders.client_id AND orders.voucher_no=$vn ";
          $retval3 = mysqli_query($link, $products3);
          if (!$retval3) {
            die('Could not get data: ' . mysqli_error($link));
          }
          while ($row3 = mysqli_fetch_array($retval3, MYSQLI_ASSOC)) {
            $date = $row3['date'];
            $client_id = $row3['patient_id'];
            $cname = $row3['beneficiary'];
            $printed = $row3['printed'];
          }
        ?>
                <font size="-2" face="Tahoma, Geneva, sans-serif">
                    <td>
                        <center> <?php echo $client_id; ?></center>
                    </td>
                    <td>
                        <center> <?php echo $vn; ?></center>
                    </td>
                    <td> <?php echo strtoupper($cname); ?></td>
                    <td>
                        <center><?php if ($printed == 0) {
                        echo '<font color="#FF0000"><b>Not Printed</b></font>';
                      } else {
                        echo '<font color="#00C"><b>Printed</b></font>';
                      } ?></center>
                    </td>
                    <!--<td> <?php echo $date; ?></td>   -->
                    <td><?php echo '<a href="form_copy.php?date=' . $date . ' &client_id=' . $client_id . '&vn=' . $vn . '" onclick="return hs.htmlExpand(this,{objectType:' . 'iframe' . '})" target="_blank"><img src="img/print-button.png" width="24" height="24" /></a>'; ?>
                    </td>

                    <?php
          ///////////////////////////////////////////////////////////////////////////////////////////////                  
        }
        echo '</tr></table></center>';
          ?>
            </div>
        </div>
    </div>
</body>

</html>