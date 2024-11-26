<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml">
<head>
<meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
<link href="dist/css/style.min.css" rel="stylesheet">
<link href="dist/css/icons/font-awesome/css/fontawesome-all.min.css" rel="stylesheet">
<link href="dist/css/icons/material-design-iconic-font/css/materialdesignicons.min.css" rel="stylesheet">
<link href="dist/css/icons/themify-icons/themify-icons.css" rel="stylesheet">
<title>Untitled Document</title>
</head>

<body>
   <form action="actadd.php" method="POST">
<table>
   <tr>
   <td>   
    <?php 
    $products = "SELECT* FROM acts WHERE type='laboratoire' ORDER BY act ASC  ";
    echo '<select style="width:250px;" name="product">';
        $retval = mysqli_query($link,$products);
        if(! $retval )
           {   die('Could not get data: ' . mysqli_error($link));  }                         
         while($row = mysqli_fetch_array($retval, MYSQLI_ASSOC))
                 {					 
					 echo'<option  value="'.$row['act_id'].'">'.$row['act'].'</option>';
				 }
   echo '</select>';
   ?>
</td>
      <input type="hidden" value="<?php echo $id; ?>" name="id" />
      <input type="hidden" value="<?php echo $insu; ?>" name="insu" />
      <input type="hidden" value="<?php echo $date; ?>" name="date" />
      <input type="hidden" value="<?php echo $service; ?>" name="service" />
      <input type="hidden" value="<?php echo $uid; ?>" name="uid" />   
   <td><button class="" style="background:transparent;border:1px solid;padding:0 2px;border-radius:50%"><i class="mdi mdi-checkbox-marked-circle h3"></i></button></td>
   </tr>
</table>
</form>
</body>
</html>