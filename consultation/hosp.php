<?php include('../link.php');
$id = $_GET['id'];
$uid = $_GET['uid'];
$insu = $_GET['insu'];
$date = $_GET['date'];
$service = $_GET['service'];
?>
<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml">

<head>
   <meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
   <link rel="stylesheet" href="../bootstrap/css/bootstrap.min.css">
   <title>Untitled Document</title>
</head>

<body>
   <center>
      <form action="actesadd.php" method="POST">
         <table>
            <tr>
               <td>&nbsp;
                  <?php
                  $products = "SELECT* FROM acts WHERE type='hospitalisation' ORDER BY act DESC  ";
                  echo '<select class="form-control border border-success" style="width:300px;" name="product">
                        <option value="">--Select--</option>';
                  $retval = mysqli_query($link, $products);
                  if (!$retval) { die('Could not get data: ' . mysqli_error($link)); }
                  while ($row = mysqli_fetch_array($retval, MYSQLI_ASSOC)) {
                     echo '<option  value="' . $row['act_id'] . '">' . $row['act'] . '</option>';
                  }
                  echo '</select>';
                  ?>
               </td>
               <td>&nbsp;
                  <input class="form-control border border-success" type="text" style="width:60px;padding-left:5px;" placeholder='Days' name="qtty" />
               </td>
               <input type="hidden" value="<?= $id; ?>" name="id" />
               <input type="hidden" value="<?= $uid; ?>" name="uid" />
               <input type="hidden" value="<?= $insu; ?>" name="insu" />
               <input type="hidden" value="<?= $date; ?>" name="date" />
               <input type="hidden" value="<?= $service; ?>" name="service" />
               <td>Entry:<input class="form-control border border-success" type="date" value="<?= date('Y-m-d'); ?>" name="entry" required /></td>
               <td>Exit:<input class="form-control border border-success" type="date" value="<?= date('Y-m-d'); ?>" name="exit" required /></td>
               <td>&nbsp;<button class="form-control btn btn-success my-1"><span>+</span></button></td>
            </tr>
         </table>
      </form>
   </center>
</body>

</html>