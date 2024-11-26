<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml">
  <head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
    <title>Untitled Document</title>
  </head>
<body>
<?php
$med1 = "SELECT *  FROM address ";
                        $retvalmed1 = mysqli_query($link,$med1);
                        if(! $retvalmed1 )
                               {
                                  die('Could not get data: ' . mysqli_error($link));
                               }    
                              while($rowmed1 = mysqli_fetch_array($retvalmed1, MYSQLI_ASSOC))
                                      {
					                     $ds=$rowmed1['district'];
										 $hc=$rowmed1['hc'];
				                       }
?>

REPUBLIC OF RWANDA <br />
<img src="../img/header.JPG" /><br />
MINISTRY OF HEALTH<br />
<?php echo $ds; ?>  DISTRICT<br />
<?php echo $hc; ?>  HC<br />
  <h2> STOOL DU  <?php echo $date   ?></h2>
  <table style="font-size:13px; border-collapse: collapse;" width ="0" border="1" bordercolor="#999999" cellspacing="0" cellpadding="0">
    <tr bgcolor="#CCCCCC">
      <td colspan="3"><strong><center>N<sup><u>o</u></sup></center></strong></td>
      <td><strong><center>Names</center></strong></td>
      <td><strong>Age</strong></td>
      <td><strong>Sex</strong></td>
      <td ><strong>Sector</strong></td>
      <td><strong>Cell</strong></td>
      <td ><strong>Results</strong></td>
      <td ><strong>Init. Labo</strong></td>
    </tr>
    <tr bgcolor="#EFEFEF">
      <td><strong>Ann</strong></td>
      <td><strong>Mens</strong></td>
      <td><strong>Jr</strong></td>
      <td colspan="7"></td>
    </tr>
    <tr bgcolor="#FFF">
      <td>&nbsp;</td>
      <td>&nbsp;</td>
      <td>&nbsp;</td>
      <td>&nbsp;</td>
      <td>&nbsp;</td>
      <td>&nbsp;</td>
      <td>&nbsp;</td>
      <td >&nbsp;</td>
      <td >&nbsp;</td>
      <td >&nbsp;</td>
    </tr>
  </table>
</body>
</html>