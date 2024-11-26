<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml">
<head>
<meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
<title>Untitled Document</title>
</head>
<?php 

session_start();
if(!$_SESSION['name']){
    header("Location: login.php");
    exit;
} 
$name=$_SESSION['name'];
include('../link.php');
?>
<body>
<!--9999999999999999999999999999999999999999999999999999999999999999999999999999999999999999999999999999999999999999999999999999999999999999999-->

<?php
/*$query="SELECT max(check_date) AS lastday FROM date_open_close WHERE status=0";
$query_run=(mysqli_query($link,$query));
			if(!$query_run)
				{
					die('Could not get data: ' . mysqli_error($link));		
				}
			while($row=mysqli_fetch_assoc($query_run))
			{
				$lastday=$row['lastday'];
			}

$today=date('Y-m-d', strtotime("+1 day", strtotime($lastday)));
$tomorrow=date('Y-m-d', strtotime("+1 day", strtotime($today)));

////////8888888888888888888////////////

//$yester_date=date('Y-m-d',strtotime("-1 day"));
//$today=date('Y-m-d');
$user=$_SESSION['name'];
$closing_time=date('H:i:s',strtotime('23:30:00'));
$current_time=date('H:i:s');

if($current_time >= $closing_time)
{
//echo 'Yes';
//$query="INSERT INTO date_open_close VALUES ('','$today',0)";
$query="UPDATE date_open_close SET status=0 WHERE check_date='$today'";
$query_run=mysqli_query($link,$query);

	if(! $query_run)
		{
		die('Could not insert data: ' . mysqli_error($link));	
		}
		///--------------------------------------------------------------------------------		
		
										$query1="INSERT into date_open_close values('', '$tomorrow', 0,'')";
										$query_run1=mysqli_query($link,$query1);
	
											if(! $query_run1)
												{
													die('Could not insert data: ' . mysqli_error($link));	
												}
		///-----------------------------------------------------------------------------		

}
else
{
//echo 'No';	
}*/
?>
<!--//$$$$$$$$$$$$$$$$$$$$$$$$$$$$$$$4444-->



<?php

//include('link.php');
$date =$_REQUEST['date'];
$sysdate=date('Y-m-d');

////////8888888888888888888////////////
$query="SELECT max(check_date) AS lastday FROM date_open_close WHERE status=0";
$query_run=(mysqli_query($link,$query));
			if(!$query_run)
				{
					die('Could not get data: ' . mysqli_error($link));		
				}
			while($row=mysqli_fetch_assoc($query_run))
			{
				$lastday=$row['lastday'];
			}

$today=date('Y-m-d', strtotime("+1 day", strtotime($lastday)));
//echo $today;
////////8888888888888888888////////////

$products = "SELECT  * FROM date_open_close  WHERE check_date='$date'";
					
        $retval = mysqli_query($link,$products);
		////
					///****
						   
					if($date > $today)  /////Z>X+1  Z=selected date,  X=closed lastly,  X+1=$today
					{
					echo '<font color="#0F0F0F">';
					echo '<strong>This date is in the future!<input type="hidden" name="abc" value="abc" /></strong>&nbsp;&nbsp;&nbsp;';
					echo'</font>';
					}
					///****
					elseif(mysqli_num_rows($retval)==0)
					{
					echo '<font color="#0F0F0F">';
					echo '<strong>Invalid Date!<input type="hidden" name="abc" value="abc" /></strong>&nbsp;&nbsp;&nbsp;';
					echo'</font>';
					}
					
					/////
					else
					   {///
      					  if(! $retval )
          						  {
              					 die('Could not get data: ' . mysqli_error($link));
          	 			  		  }    
					   }///
          
          while($row = mysqli_fetch_array($retval, MYSQLI_ASSOC))
                 {  
					$chkdate=$row['check_date'];
					$status=$row['status'];
					
				if($date==$chkdate && $status==0)
					{
					echo '<font color="#FF0000">';
					echo '<strong>Closed : '.$chkdate.'<input type="hidden" name="abc" value="abc" /></strong>&nbsp;&nbsp;&nbsp;';
					echo'</font>'; 
					}
					else
					{
					echo '<font color="green">';
					echo '<strong>Opened :'.$chkdate.'</strong>&nbsp;&nbsp;&nbsp;';
					echo'</font>';
					}
				
				 }

?>


   </body>
</html>