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
  <img src="img/header.JPG" /><br />
  MINISTRY OF HEALTH<br />
  <?php echo $ds; ?>  DISTRICT<br />
  <?php echo $hc; ?>  HC<br />
</body>
</html>