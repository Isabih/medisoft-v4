<?php
	error_reporting(E_ERROR | E_PARSE);
    include('../link.php');
	$id=$_GET['id'];
	$uid=$_GET['uid'];
	$insu=$_GET['insu'];
	$date=$_GET['date'];
	$service=$_GET['service'];	
 ?>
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
  content: '»';
  position: absolute;
  opacity: 0;
  top: 0;
  right: -20px;
  transition: 0.5s;
}
.button1 {	
  border:hidden;
  display: inline-block;
  border-radius: 4px;
  color: #FFFFFF;
  text-align: center;
  font-size: 16px;
  padding: 3px;
  width: auto;
  transition: all 0.5s;
  cursor: pointer;
  margin: 2px;
  background-image:url(img/print-button.png);
  background-repeat:no-repeat;
}
.button1 span {
  cursor: pointer;
  display: inline-block;
  position: relative;
  transition: 0.5s;
}
.button:hover span:after { opacity: 1; right: 0; }
.test:hover{ background-color:#F4F4F4;}
input, select{border: 1px solid #069;  height:22px; padding-left:30px;  font-size:16px;}
tr:hover{ border:1px solid #F00;}

@media screen and (max-width: 800px) {
                *{
                    width: 100%;
                }
               
                }
</style>
</head>
<body>
<center>   
   <form action="actadd.php" method="POST">
<table>
   <tr>
   <td>   
    <?php 
    $products = "SELECT* FROM acts WHERE type='consultation' ORDER BY act ASC  ";
    echo '<select style="width:300px;" name="product">';
    echo'<option  value="">...select consultation...</option>';
        $retval = mysqli_query($link,$products);
        if(! $retval )
           { die('Could not get data: ' . mysqli_error($link));  }                         
         while($row = mysqli_fetch_array($retval, MYSQLI_ASSOC))
         {echo'
          <option  value="'.$row['act_id'].'">'.$row['act'].'</option>
              ';}         
           echo '</select>'; 
     
   ?>     
	</td>
      <input type="hidden" value="<?php echo $id; ?>" name="id" />
      <input type="hidden" value="<?php echo $uid; ?>" name="uid" />
      <input type="hidden" value="<?php echo $insu; ?>" name="insu" />
      <input type="hidden" value="<?php echo $date; ?>" name="date" />
      <input type="hidden" value="<?php echo $service; ?>" name="service" />
     <!-- <td>
      <input type="radio" value="0" name="cases" required/>New Case
      <input type="radio" value="1" name="cases" />Old Case
     </td> -->
	<td><button class="button" ><span>+</span></button></td>
  </tr>  
</table>
</form>  
   </center>
</body>
</html>