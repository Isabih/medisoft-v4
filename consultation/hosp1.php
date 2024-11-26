<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml">
<head>
<meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
<title>Untitled Document</title>
<style>
.button {
	border:hidden;
  display: inline-block;
  border-radius: 4px;
  background-color:#096;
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
  content: '+';
  position: absolute;
  opacity: 0;
  top: 0;
  right: -20px;
  transition: 0.5s;
}
.button:hover span {
  /* padding-right: 25px; */
}
.button:hover span:after {
  opacity: 1;
  right: 0;
}
input, select{border: 1px solid #069;  height:22px; padding-left:10px;  font-size:16px;}
tr:hover{ border:2px solid #BDF;}
</style>
</head>
<body>
<center>   
   <form action="actesadd.php" method="POST">
<table>
   <tr>
   <td>   
    <?php 
    $products = "SELECT* FROM acts WHERE type='hospitalisation' ORDER BY act DESC  ";
    echo '<select style="width:200px;" name="product">';
        $retval = mysqli_query($link,$products);
        if(! $retval )
           {
               die('Could not get data: ' . mysqli_error($link));
            }                         
         while($row = mysqli_fetch_array($retval, MYSQLI_ASSOC))
                 {					 
					 echo'<option  value="'.$row['act_id'].'">'.$row['act'].'</option>';					 					
				 }        
   echo '</select>';   
   ?>     
</td>
   <td>   
      <input type="text" size="3" style="width:40px;padding-left:5px;" placeholder='Days' name="qtty" /></td>
      <input type="hidden" value="<?php echo $id; ?>" name="id" />
      <input type="hidden" value="<?php echo $uid; ?>" name="uid" />
      <input type="hidden" value="<?php echo $insu; ?>" name="insu" />
      <input type="hidden" value="<?php echo $date; ?>" name="date" />
	  <input type="hidden" value="<?php echo $service; ?>" name="service" />   
   <td>Entry:<input type="date" size="7" value="<?php echo date('Y-m-d'); ?>" name="entry" required/></td>
   <td>exit:<input type="date" size="7" value="<?php echo date('Y-m-d'); ?>" name="exit" required/></td> 
   <td><button class="button" ><span>+</span></button></td>
   </tr>  
</table>
</form>   
   </center>
</body>
</html>