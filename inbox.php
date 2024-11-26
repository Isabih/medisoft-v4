<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml">
<head>
<meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
<link rel="shortcut icon" href="img/favicon.ico" type="image/x-icon"/>
<link href="dist/css/style.min.css" rel="stylesheet">
<!--<link href="css.css" rel="stylesheet" type="text/css" media="screen" />-->
<title>.::Inbox::.</title>
<style>
body{ background-image:url(img/31.jpg);}
.button {
	border:hidden;
  display: inline-block;
  border-radius: 4px;
  background-color:#069;
  color: #FFFFFF;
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
  content: '»';
  position: absolute;
  opacity: 0;
  top: 0;
  right: -20px;
  transition: 0.5s;
}

.button:hover span {
  padding-right: 25px;
}

.button:hover span:after {
  opacity: 1;
  right: 0;
}
.menu1{
	color:#000;
	background-color:#999;
	font-family:Verdana, Geneva, sans-serif;
	border: 1px solid #000;
	position:absolute;
	left: 851px;
	top: 31px;
      }
.menu1:hover
   {
	   box-shadow: 0px 0px 10px 0px #000;	
	}
	.show 
    {
	top:-7px;
	position:fixed;
	width:100%;
	color:white;
	height:50px;
	background: rgba(0%,50%,75%,0.4);
	border-bottom: 0px solid #A6E2FF;

	box-shadow: 0px 0px 5px 0px #000;
	left: 0px;
    }
	a {
		color:#009;
		text-decoration:none; 
		text-shadow:#666;
		}
	.forma{
	color:#000;	
	}
	.blink{
	animation:blinkingText 1.2s infinite;
}
@keyframes blinkingText{
		0%{background-color:#ff0;}
		49%{background-color:#ff0;}
		60%{background-color:transparent;}
		99%{background-color:transparent;}
		100%{background-color:#ff0;}
	}
</style>
</head>
<?php 
include('link.php');
session_start();
error_reporting(E_ERROR | E_PARSE);
if(!$_SESSION['valid_user']){
    header("Location: login.php");
    exit;
} 

$user=$_SESSION['name'];
//$msg=$_GET['msg'];

$select_query = "SELECT * FROM users WHERE fullname='$user'";
		$select_query_run = mysqli_query($link,$select_query);
		
		if($select_query_run)
		{
			if(mysqli_num_rows($select_query_run) > 0)
			{
				$row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC);
				
				$user_id=$row['id'];
				$fullname=$row['fullname'];
				$post=$row['post'];
				$username=$row['username'];
				$password=$row['password'];
				$levels=$row['levels'];
			}
			else
			{
				die('Error in the SELECT query' . mysqli_error($link));
			}

		}
		
?>

<body>

<div class="show" >
<div style="position:absolute;">
    
    
      
      <!--<div class="menu1"><a href="home.php"><img  style="position:absolute; left: 210px; top: -13px;" src="img/home.png"  alt="Saisie"  /></a></div>
<div class="menu1"><a href="applications.php"><img  style="position:absolute; left: 250px; top: -13px; " src="img/app.png"  /></a></div>
      <div class="menu1"><a href="logout.php"><img  style="position:absolute; left: 280px; top: -13px; " src="img/logout.png" /></a></div>-->
            <!-- <div class="menu1"><a href="inbox.php"><img style="position:absolute; left: 160px; top: -13px; " src="img/coment2.png" /> -->
            
            <?php
		// 	$products = "SELECT count(msg) AS msgs FROM messages,users WHERE users.id=messages.from_id AND messages.to_id = '$user_id' AND ifread=0 ORDER BY msg_id DESC  ";
        // $retval = mysqli_query($link,$products);
        // if(! $retval )
        //    {
        //        die('Could not get data: ' . mysqli_error($link));
        //     }    
          
           
        //  while($row = mysqli_fetch_array($retval, MYSQLI_ASSOC))
        //          {								 			 
		// 				$msgs=$row['msgs'];
		// 				if($msgs>0)
		// 				{
		// 					echo'<span class="blink" style="position:absolute; left: 180px; top: -22px; background-color:#FF0; border-radius:60%; ">';
		// 					echo $msgs;
		// 					echo'</span>';
		// 				}
						
		// 		 }
			?>
            <!-- </a></div> -->

    <?php 
	$noon=date('12:00:00');
$evening=date('17:30:00');
$now=date('H:i:s');
if($now>$noon && $now<$evening)
{
echo'<br>Good Afternoon '.ucwords($_SESSION['name']).' !'; 
}
elseif($now>$evening)
{
echo'<br>Good Evening '.ucwords($_SESSION['name']).' !'; 
}
else
{
echo'<br>Good Morning '.ucwords($_SESSION['name']).' !'; 
 } 

	?>

    </div>
</div>


<div  style="width: 90%; height: 430px; box-shadow: 2px 2px 0px  #000; opacity:0.8; border: 1px solid #09F; border-radius: 9px 9px 9px 9px; overflow: auto; background-color: #FFF; margin:auto; margin-top: 50px;	">

<form action="ckeditor/compose.php" method="post" autocomplete="off">
 <button class="button" ><span>Compose </span></button>
</form>

<table border="0" cellspacing="0" cellpadding="0" class="table table-sm table-hover table-bordered text-dark">

<!--<th colspan="2"><font size=+2><center><u>User Profile</u></center></font></th>-->
<tr style="background-color:#111;color:#ccc;text-align:center;">
<th>#</th>
<th>From</th>
<th>Subject</th>
<th>Date</th>
</tr>
 <tr>
 
 
 <?php 
	$i=0;
    $products = "SELECT * FROM messages,users WHERE users.id=messages.from_id AND messages.to_id = '$user_id' ORDER BY msg_id DESC  ";
        $retval = mysqli_query($link,$products);
        if(! $retval )
           {
               die('Could not get data: ' . mysqli_error($link));
            }    
          
           
         while($row = mysqli_fetch_array($retval, MYSQLI_ASSOC))
                 {				
				 		$i++;	 
						$read=$row['ifread'];
						$msg_id=$row['msg_id'];
						if($read==0)
						{
							echo'<td><center><b><a href="ckeditor/show_msg.php?msg_id='.$msg_id.'">'.$i.'</a></b></center></td>';
							 echo'<td><center><b><a href="ckeditor/show_msg.php?msg_id='.$msg_id.'">'.$row['fullname'].'</a></b></center></td>';
							 echo'<td><center><b><a href="ckeditor/show_msg.php?msg_id='.$msg_id.'">'.$row['subject'].'</a></b></center></td>';
							echo'<td><center><b><a href="ckeditor/show_msg.php?msg_id='.$msg_id.'">'.$row['msg_date'].'</a></b></center></td>';
							echo'</tr>';
						}
							else
								{
								echo'<td><center><a class="forma" href="ckeditor/show_msg.php?msg_id='.$msg_id.'">'.$i.'</a></center></td>';
								echo'<td><center><a class="forma" href="ckeditor/show_msg.php?msg_id='.$msg_id.'">'.$row['fullname'].'</a></center></td>';
								echo'<td><center><a class="forma" href="ckeditor/show_msg.php?msg_id='.$msg_id.'">'.$row['subject'].'</a></center></td>';
								echo'<td><center><a class="forma" href="ckeditor/show_msg.php?msg_id='.$msg_id.'">'.$row['msg_date'].'</a></center></td>';
									echo'</tr>';
								}
				 }
  
   
   
  
   
   ?>
 
  

</table>
<?php echo '<center>'.$msg.'</center>';?>



<br />
</div>
<!--</div>-->
</body>
</html>