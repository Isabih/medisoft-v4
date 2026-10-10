<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml">

<head>
  <meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
  <link href="dist/css/style.min.css" rel="stylesheet">
  <link href="dist/css/icons/font-awesome/css/fontawesome-all.min.css" rel="stylesheet">
  <link href="dist/css/icons/material-design-iconic-font/css/materialdesignicons.min.css" rel="stylesheet">
  <link href="dist/css/icons/themify-icons/themify-icons.css" rel="stylesheet">
  <title>consommation</title>
  <style>
    tr:hover {
      border: 1px solid #F00;
    }

    .button {
      border: hidden;
      display: inline-block;
      border-radius: 4px;
      background-color: #069;
      color: #FFF;
      text-align: center;
      font-size: 16px;
      padding: 7px;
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
      content: 'OK';
      position: absolute;
      opacity: 0;
      top: 0;
      right: -20px;
      transition: 0.5s;
    }

    /* .button:hover span {padding-right: 25px;} */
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
  </style>
</head>

<body>
  <?php
  include(__DIR__ . '/link.php');
  ?>
  <div style="width:100%; height:100%; box-shadow: 0px 0px 0px 0px #000; border: 1px solid #09F; overflow:auto;background-color:#FFF;">
    <table width="100%" bgcolor="#CCCCCC" border="0" style="font-size:15px;" cellspacing="0" cellpadding="0" class="text-dark">
      <form action="consommation-consum-rec.php" method="post">
        <tr>
          <td>Period:&nbsp;&nbsp;&nbsp; From</td>
          <td><input type="date" value="<?php echo date('Y-m-d') ?>" name="p1">
            &nbsp;&nbsp;To
            <input type="date" value="<?php echo date('Y-m-d'); ?>" name="p2"><button class="button"><span>OK</span></button>
          </td>
          <td></td>
        </tr>
      </form>
    </table><br>
    <table width="99.9%" border="0" style="font-size:15px;" cellspacing="0" cellpadding="0" class="text-dark table table-hover table-sm">
      <tr bgcolor="#AAD5FF">
        <?php
        if (isset($_POST['p1']) && ($_POST['p2'])) {
          $p1 = $_POST['p1'];
          $p2 = $_POST['p2'];
          echo '<td colspan="6" class="text-dark"><center><b>From <i><u>' . $p1 . '</i></u> To <i><u>' . $p2 . '</i></u></b></center></td>';
        }
        ?>
      </tr>
      <tr bgcolor="#CCCCCC">
        <td><strong>No&nbsp;&nbsp;</strong></td>
        <td><strong>|DESIGNATION&nbsp;</strong></td>
        <td><strong>|CONSUMED QUANTITY&nbsp;</strong></td>
        <td><strong>|AMOUNT&nbsp;</strong></td>
        <td><strong>|ACTUAL STOCK&nbsp;</strong></td>
        <td><strong>|VALUE OF STOCK&nbsp;</strong></td>
      </tr>
      <?php
      if (isset($_POST['p1']) && ($_POST['p2'])) {
        $i = 0;
        $firstprev = 0;
        //find the month
        $tot = 0;
        $totstock = 0;
        /*$med = "SELECT DISTINCT item  FROM orders WHERE type='consommable' AND date BETWEEN '$p1' AND '$p2'";
        $retvalmed = mysqli_query($link,$med);
        if(! $retvalmed )
           {
               die('Could not get data: ' . mysqli_error($link));
            }                         
         while($rowmed = mysqli_fetch_array($retvalmed, MYSQLI_ASSOC))
                 {
					 $i++;
					 if ($i%2==0)
					   echo'<tr bgcolor="#D9FFD9">';					
					 else
					  echo'<tr>';					  
					 $med=$rowmed['item'];
					 echo '<td>'.$i.'</td>';					 
					 echo'<td>'.$med.'</td>';					 						
					    $med1 = "SELECT SUM(orders.quantity), orders.unityp,consommables.id, consommables.qtty  FROM orders, consommables WHERE orders.type='consommable' AND orders.item='$med' AND orders.date BETWEEN '$p1' AND '$p2' AND consommables.name_consommable='$med'";
                        $retvalmed1 = mysqli_query($link,$med1);
                        if(! $retvalmed1 )
                               {
                                  die('Could not get data: ' . mysqli_error($link));
                               }                         
                              while($rowmed1 = mysqli_fetch_array($retvalmed1, MYSQLI_ASSOC))
                                      {
					                  $pro_id=$rowmed1['id'];
									  $conso=$rowmed1['SUM(orders.quantity)'];
				                   	 $medcost=$rowmed1['SUM(orders.quantity)']*$rowmed1['unityp'];
				                  	 echo '<td style="color:red;"><center><strong>'.$rowmed1['SUM(orders.quantity)'].'</strong></center></td>';
					                 echo '<td><center>'.$medcost.'</center></td>';									 
									 // get and display  the qtty remaining for products 													 
$section="SELECT SUM(order_qtty) AS totalreq FROM cons_req, cons_req_code WHERE cons_req.prod_id='$pro_id' AND cons_req_code.date BETWEEN '$p1' AND '$p2' ";
        $retval = mysqli_query($link,$section);
        if(! $retval )
           {
               die('Could not get data: ' . mysqli_error($link));
            }                         
         while($row = mysqli_fetch_array($retval, MYSQLI_ASSOC))
                 {
					 $totalreq=$row['totalreq'];
				 }																				
$section = "SELECT prev_qtty FROM cons_req, cons_req_code WHERE cons_req.prod_id='$pro_id' AND cons_req_code.date BETWEEN '$p1' AND '$p2' ORDER BY cons_req_code.time DESC LIMIT 1  ";
        $retval = mysqli_query($link,$section);
        if(! $retval )
           {
               die('Could not get data: ' . mysqli_error($link));
            }                         
         while($row = mysqli_fetch_array($retval, MYSQLI_ASSOC))
                 {
					 $firstprev=$row['prev_qtty'];
				 }		 						 													
					$a=$totalreq+$firstprev;		
					$rest=$a-$conso;																																																																
					                 echo '<td bgcolor=""><center>'.$rowmed1['qtty'].'</center></td>';
									 $stockcost=$rowmed1['qtty']*$rowmed1['unityp'];
									 echo '<td bgcolor=""><center>'.$stockcost.'</center></td>';
				                       }
					 $tot+=$medcost;
					 $totstock+=$stockcost;
					 echo '</tr>';
				 }	
*/

        $med = "SELECT DISTINCT name_consommable,item  FROM orders,consommables WHERE consommables.id=orders.item AND orders.type='consommable' AND consommables.type='non-med' AND orders.date BETWEEN '$p1' AND '$p2' ORDER BY name_consommable";
        $retvalmed = mysqli_query($link, $med);
        if (! $retvalmed) {
          die('Could not get data: ' . mysqli_error($link));
        }
        while ($rowmed = mysqli_fetch_array($retvalmed, MYSQLI_ASSOC)) {
          $i++;
          if ($i % 2 == 0)
            echo '<tr bgcolor="#D9FFD9">';
          else
            echo '<tr>';
          $ite = $rowmed['name_consommable'];
          $med = $rowmed['item'];
          echo '<td>' . $i . '</td>';
          echo '<td>' . $ite . '</td>';
          $med1 = "SELECT SUM(orders.quantity), orders.unityp,consommables.id, consommables.qtty  FROM orders, consommables WHERE consommables.id=orders.item AND orders.type='consommable' AND orders.item='$med' AND orders.date BETWEEN '$p1' AND '$p2' AND consommables.name_consommable='$ite'";
          $retvalmed1 = mysqli_query($link, $med1);
          if (! $retvalmed1) {
            die('Could not get data: ' . mysqli_error($link));
          }
          while ($rowmed1 = mysqli_fetch_array($retvalmed1, MYSQLI_ASSOC)) {
            $pro_id = $rowmed1['id'];
            $conso = $rowmed1['SUM(orders.quantity)'];
            $medcost = $rowmed1['SUM(orders.quantity)'] * $rowmed1['unityp'];
            echo '<td style="color:red;"><center><strong>' . $rowmed1['SUM(orders.quantity)'] . '</strong></center></td>';
            echo '<td><center>' . $medcost . '</center></td>';
            $section = "SELECT SUM(order_qtty) AS totalreq FROM cons_req, cons_req_code WHERE cons_req.prod_id='$pro_id' AND cons_req_code.date BETWEEN '$p1' AND '$p2' ";
            $retval = mysqli_query($link, $section);
            if (! $retval) {
              die('Could not get data: ' . mysqli_error($link));
            }
            while ($row = mysqli_fetch_array($retval, MYSQLI_ASSOC)) {
              $totalreq = $row['totalreq'];
            }
            $section = "SELECT prev_qtty FROM cons_req, cons_req_code WHERE cons_req.prod_id='$pro_id' AND cons_req_code.date BETWEEN '$p1' AND '$p2' ORDER BY cons_req_code.time DESC LIMIT 1  ";
            $retval = mysqli_query($link, $section);
            if (! $retval) {
              die('Could not get data: ' . mysqli_error($link));
            }
            while ($row = mysqli_fetch_array($retval, MYSQLI_ASSOC)) {
              $firstprev = $row['prev_qtty'];
            }
            $a = $totalreq + $firstprev;
            $rest = $a - $conso;
            echo '<td bgcolor=""><center>' . $rowmed1['qtty'] . '</center></td>';
            $stockcost = $rowmed1['qtty'] * $rowmed1['unityp'];
            echo '<td bgcolor=""><center>' . $stockcost . '</center></td>';
          }
          $tot += $medcost;
          $totstock += $stockcost;
          echo '</tr>';
        }

        echo '<tr bgcolor="#CCCCCC">
    <th colspan="3">TOTAL</th>    
    <td><strong><center>' . $tot . '</center></strong></td>
	<td><strong></strong></td>
	<td bgcolor="ccccc"><strong><center>' . $totstock . '</center></strong></td>
  </tr>
</table>';
      }
      ?>
      <br />
  </div>
  </div>
</body>

</html>