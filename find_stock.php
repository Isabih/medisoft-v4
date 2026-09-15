<?php
include(__DIR__ . '/link.php');
if (isset($_REQUEST['product'])) {
   $code = $_REQUEST['product'];
   $defper = "SELECT * FROM products WHERE description LIKE'%$code%'  LIMIT 1";
   $retvalper = mysqli_query($link, $defper);
   if (! $retvalper) {
      die('Could not get data: ' . mysqli_error($link));
   }
   while ($defrowper = mysqli_fetch_array($retvalper, MYSQLI_ASSOC)) {
      $sid = $defrowper['prod_id'];
   }
   if (!empty($sid)) {
      echo '<table width="80%" border="1" style="font-size:15px; border-collapse: collapse;" cellspacing="0" cellpadding="0">
                         <tr  style="font-size:18px !important; background-color: #CCCCCC;">
                           <td colspan="3" style="width:500px;"><center>MEDECINES</center></td>
                         </tr>
                         <tr  style="font-size:18px !important; background-color: #CCCCCC;">
                           <td>No</td>
                           <td>Description</td>
                           <td style="text-align: center;">Remaining QTY</td>
                         </tr>';
      $i = 0;
      $defper = "SELECT * FROM products WHERE description LIKE'%$code%'  ORDER BY description ASC LIMIT 50 ";
      $retvalper = mysqli_query($link, $defper);
      if (! $retvalper) {
         die('Could not get data: ' . mysqli_error($link));
      }
      while ($defrowper = mysqli_fetch_array($retvalper, MYSQLI_ASSOC)) {
         $pid = $defrowper['prod_id'];
         $qry_run = mysqli_query($link, "SELECT stock_id,date,from_to,batchno,expdate,received,issued,balance,observation FROM stock WHERE prod_id=$pid order by stock_id desc limit 1");
         if (!$qry_run) { die("Could not Select data: " . mysqli_error($link));}         
         while ($row = mysqli_fetch_assoc($qry_run)) {
         $i++;
         if ($i % 2 == 0)
            echo '<tr bgcolor="#D9FFD9">';
         else
            echo '<tr>';
         echo '<form action="" method="post" name="form1" >';
         echo '<td><a href="stockform/stock_form.php?product=' . $defrowper['prod_id'] . '" target="parent">' . $i . '</a></td>';
         echo '<td><a href="stockform/stock_form.php?product=' . $defrowper['prod_id'] . '" target="parent"> ' . $defrowper['description'] . '</a></td>';
         if ($row['balance'] <= 0) {
            echo '<td  style="text-align: right;padding-right: 10px;"><a href="stockform/stock_form.php?product=' . $defrowper['prod_id'] . '" target="parent"><font color="red">' . $row['balance'] . '</font></a></td>';
         } else {
            echo '<td  style="text-align: right;padding-right: 10px;"><a href="stockform/stock_form.php?product=' . $defrowper['prod_id'] . '" target="parent">' . $row['balance'] . '</a></td>';
         }            
         echo '</tr>';
      }
      }
      echo '</table>';
      echo '</form>';
   }
}
