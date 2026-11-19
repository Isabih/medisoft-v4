<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml">

<head>
  <meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
  <title>Untitled Document</title>
  <link rel="stylesheet" href="css/medisoft.css">

  <?php
  error_reporting(1 | 0);
  session_start();
  include(__DIR__ . '/link.php');
  if (isset($_GET['code'])) {
    $code = $_GET['code'];
    $user_id = $_GET['user_id'];
    $_SESSION['code1'] = $code;
  } else {
    $code = $_SESSION['code1'];
  }

  //echo $code;



  if (isset($_POST['req_id'])) {
    $req_id = $_POST['req_id'];
    $med = "SELECT * FROM req_consum, consommables WHERE req_consum.req_id='$req_id' AND req_consum.consum_id=consommables.id";
    $retvalmed = mysqli_query($link, $med);
    if (!$retvalmed) {
      die('Could not get data: 76 ' . mysqli_error($link));
    }


    while ($rowmed = mysqli_fetch_array($retvalmed, MYSQLI_ASSOC)) {
      $prod_id = $rowmed['id'];
      $qtty = $rowmed['qtty'];
      //$stock=$rowmed['stock'];
      $order = $rowmed['order_qtty'];
    }

    $newq = $qtty - $order;
    //$news=$stock+$order;
    $s = mysqli_query($link, "UPDATE consommables SET qtty =qtty-$order WHERE id =$prod_id"); //update the distribution qtty
    //mysql_query ("UPDATE products SET stock ='$news' WHERE prod_id =$prod_id");//update the distribution qtty
    if (!$s) {
      die('Could not Update data: 95 ' . mysqli_error($link));
    }
  }

  if (isset($_POST['reqid'])) {
    $reqid = $_POST['reqid'];
    $a = mysqli_query($link, "DELETE FROM req_consum WHERE consum_id =$reqid "); //update the distribution qtty				 	

    if (!$a) {
      die('Could not Delete data: 107' . mysqli_error($link));
    }
  }
  ?>



</head>



<body>
  <table class="table-hidden" style="font-size:13px; border-collapse: collapse;" width="100%" border="0" cellspacing="0" cellpadding="0">


    <tr bgcolor="">
      <td colspan="7"></td>

    </tr>
    <tr bgcolor="#CCCCCC">
      <td><b>No</b></td>
      <td><b>DESIGNATION</b></td>
      <td><b>PREVIOUS QTY</b></td>
      <td colspan=""><b>REQUESTED QTY</b></td>
      <td colspan=""><b>DELETE</b></td>


    </tr>

    <?php
    $i = 0;

    //find the month
    $retvalmed = mysqli_query($link, "SELECT DISTINCT req_consum.consum_id,prev_qtty,order_qtty  
		FROM  req_consum,req_code_consum WHERE req_code_consum.req_number=req_consum.req_number AND  
    req_code_consum.user_id=req_consum.user_id AND req_consum.req_number='$code' 
		AND req_code_consum.user_id='$user_id' 
		AND req_code_consum.confirm_dist=0 ");
    if (!$retvalmed) {
      die('Could not get data: ' . mysqli_error($link));
    }
    while ($rowmed = mysqli_fetch_array($retvalmed, MYSQLI_ASSOC)) {
      $i++;
      $prod = $rowmed['consum_id'];
      $med = mysqli_query($link, "SELECT *  FROM consommables WHERE id=$prod");
      if (!$med) {
        die('Could not get data: ' . mysqli_error($link));
      }
      while ($row = mysqli_fetch_array($med, MYSQLI_ASSOC)) {


        // $i++;
        if ($i % 2 == 0)
          echo '<tr bgcolor="#D9FFD9">';
        else
          echo '<tr>';

        echo '<form  action="cons-request.php" method="post">';
        echo '<td width="35">' . $i . '</td>';
        echo '<td width="">' . $row['name_consommable'] . '</td>';
        echo '<td width="" bgcolor="">' . $rowmed['prev_qtty'] . '</td>';
        echo '<td width="" bgcolor="">' . $rowmed['order_qtty'] . '</td>';
        echo '<input type="hidden" name="reqid" value="' . $row['id'] . '">';
        echo '<td><button class="button medi-btn-green" ><span>x</span></button></td>';

        echo '</form>';
        //echo '<td><form action="tarif.php" method="post">';
        //echo '<input type="hidden" name="mid" value="'.$rowmed['prod_id'].'">';
        //echo'<input type="submit" value="" style="background-image:url(img/del.png); background-repeat:no-repeat;" /></form>
        //</td>';

        echo '</tr>';
      }
    }
    ?>
  </table>
</body>

</html>