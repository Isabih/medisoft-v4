<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml">

<head>
	<meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
	<link rel="shortcut icon" href="img/favicon.ico" type="image/x-icon" />
	<!--<link href="css.css" rel="stylesheet" type="text/css" media="screen" />-->
	<title>.::Password Recovery::.</title>

	<?php
	include(__DIR__ . '/link.php');
	session_start();
	error_reporting(E_ERROR | E_PARSE);

	$user = $_GET['user'];


	$select_query = "SELECT * FROM users WHERE username='$user'";
	$select_query_run = mysqli_query($link, $select_query);

	if ($select_query_run) {
		if (mysqli_num_rows($select_query_run) > 0) {
			$row = mysqli_fetch_array($select_query_run, MYSQLI_ASSOC);

			$user_id = $row['id'];
			$fullname = $row['fullname'];
			$post = $row['post'];
			$username = $row['username'];
			$password = $row['password'];
			$qts1 = $row['1qts'];
			$ans1 = $row['1ans'];
			$qts2 = $row['2qts'];
			$ans2 = $row['2ans'];
			$levels = $row['levels'];
		} else {
			die('Error in the SELECT query' . mysqli_error($link));
		}
	}


	if (isset($_POST['1stAns']) && ($_POST['2ndAns'])) {

		$user1 = $_POST['user1'];
		$qts_1 = $_POST['1stQts'];
		$ans_1 = $_POST['1stAns'];
		$qts_2 = $_POST['2ndQts'];
		$ans_2 = $_POST['2ndAns'];
		//echo'Hello'.$qts2;						


		if (empty($qts1) && empty($qts2)) {
			$query = "UPDATE users SET 1qts='$qts_1' , 2qts='$qts_2' , 1ans='$ans_1' , 2ans='$ans_2' WHERE username='$user1'";
			$query_run = mysqli_query($link, $query);
			if (!$query_run) {
				die('Could not Update the data: ' . mysqli_error($link));
			}
			header('location:step3.php?user=' . $user . '');
		}


		if ($ans_1 != $ans1 || $ans_2 != $ans2) {
			$msg = '<font color="red"><b>The answers are not correct!!</b></font>';
		}


		if ($ans_1 == $ans1 && $ans_2 == $ans2) {
			header('location:step3.php?user=' . $user . '');
		}
	}
	?>

	<style>
		body {
			background-image: url(img/31.jpg);
		}

		.button {
			border: hidden;
			display: inline-block;
			border-radius: 4px;
			background-color: #069;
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

		.menu1 {
			color: #000;
			background-color: #999;
			font-family: Verdana, Geneva, sans-serif;
			border: 1px solid #000;
			position: absolute;
			left: 851px;
			top: 31px;
		}

		.menu1:hover {
			box-shadow: 0px 0px 10px 0px #000;
		}

		.show {
			top: -7px;
			position: fixed;
			width: 100%;
			color: white;
			height: 50px;
			background: rgba(0%, 50%, 75%, 0.4);
			border-bottom: 0px solid #A6E2FF;

			box-shadow: 0px 0px 5px 0px #000;
			left: 0px;
		}

		a {
			color: #009;
			text-decoration: none;
			text-shadow: #666;
		}
	</style>
</head>


<body>

	<div class="show">
		<div style="position:absolute;">




			<!--  <div class="menu1"><a href="home.php"><img  style="position:absolute; left: 210px; top: -13px;" src="img/home.png"  alt="Saisie"  /></a></div>
<div class="menu1"><a href="applications.php"><img  style="position:absolute; left: 250px; top: -13px; " src="img/app.png"  /></a></div>
      <div class="menu1"><a href="logout.php"><img  style="position:absolute; left: 280px; top: -13px; " src="img/logout.png" /></a></div>-->

			<?php
			$noon = date('12:00:00');
			$evening = date('17:30:00');
			$now = date('H:i:s');
			if ($now > $noon && $now < $evening) {
				echo '<br>&nbsp;&nbsp;&nbsp;Good Afternoon ' . ucwords($user) . '</a> !';
			} elseif ($now > $evening) {
				echo '<br>&nbsp;&nbsp;&nbsp;Good Evening ' . ucwords($user) . '</a> !';
			} else {
				echo '<br>&nbsp;&nbsp;&nbsp;Good Morning ' . ucwords($user) . '</a> !';
			}

			?>

		</div>
	</div>


	<div style="width: 502px; height: 280px; box-shadow: 2px 2px 0px 0px #000; border: 1px solid #09F; border-radius: 9px 9px 9px 9px; overflow: auto; background-color: #FFF; margin:auto; margin-top: 101px; opacity:0.8;	">

		<table width="100%" border="0" cellspacing="10" cellpadding="0">
			<form action="step2.php?user=<?php echo $username; ?>" method="post" autocomplete="off">
				<th colspan="2">
					<font size=+2>
						<center><u>Password Recovery</u></center>
					</font>
				</th>
				<tr></tr>
				<tr>
					<td>First Secret Question<br />
						<input type="hidden" name="user1" value="<?php echo $username; ?>" />
						<input type="text" placeholder="Enter your Secret Question..." id="div1" style="border: 1px solid #069;  height:30px; padding-left:30px;  font-size:14px;" name="1stQts" size="20" value="<?php echo $qts1; ?>" required />
					</td>
					<td>Answer:<br />
						<input type="text" placeholder="Enter your Answer..." style="border: 1px solid #069;  height:30px; padding-left:30px;  font-size:14px;" name="1stAns" size="20" required autocomplete="off" />
					</td>
				</tr>
				<tr>
					<td>Second Secret Question<br />
						<input type="text" placeholder="Enter your Secret Question..." style="border: 1px solid #069;  height:30px; padding-left:30px;  font-size:14px;" name="2ndQts" size="20" value="<?php echo $qts2; ?>" required />
					</td>
					<td>Answer:<br />
						<input type="text" placeholder="Enter your Answer..." style="border: 1px solid #069;  height:30px; padding-left:30px;  font-size:14px;" name="2ndAns" size="20" required autocomplete="off" />
					</td>
				</tr>
				<tr>
					<td></td>
					<td></td>
				</tr>

				<!--  <tr>
  <td colspan="2"><font size=+1><center><b>Change Password</b></center></font></td>
  </tr>
  
  
  <tr>
    <td>Current Password</td>
    <td><input type="password" placeholder="Enter Your Password..." style="border: 1px solid #069;  height:30px; padding-left:30px;  font-size:16px;" name="currentpsw" size="30" required autocomplete="off"/></td>
  </tr>
  <tr>
    <td>Password</td>
    <td><input type="password" placeholder="Enter New Password..." style="border: 1px solid #069;  height:30px; padding-left:30px;  font-size:16px;" name="pw" size="30" required /></td>
  </tr>
  <tr>
    <td>Confirm </td>
    <td><input type="password" placeholder="Confirm New Password..." style="border: 1px solid #069;  height:30px; padding-left:30px;  font-size:16px;" name="pw2" size="30" required /></td>
  </tr>-->
				<tr>
					<td></td>

					<td>
						<button class="button"><span>Next </span></button>
					</td>
				</tr>
			</form>
		</table>
		<?php echo '<center>' . $msg . '</center>'; ?>


		<?php
		/*

if(isset($_POST['user'])&&($_POST['pw']))
{
	$fname=$_POST['nom'];
	$post=$_POST['post'];
	$user=$_POST['user'];
	//$pw=$_POST['pw'];
	$hpw=md5($_POST['pw']);
	
	

if($_POST['pw']==$_POST['pw2'])
   {
	   // $i=0;
		//  $i++;
		
		// Query to find the last inserted id number
		
		$select_query = "SELECT MAX(id) AS last_id FROM users";
		$select_query_run = mysqli_query($link,$select_query);
		
		if($select_query_run)
		{
			if(mysqli_num_rows($select_query_run) > 0)
			{
				$row = mysqli_fetch_array($select_query_run,MYSQLI_ASSOC);
				
				$last_id=$row['last_id'];
			}
			else
			{
				die('Error in the SELECT query' . mysqli_error($link));
			}
		}
		$last_id++;
			   
		// End of the Query to find the last inserted id number
			   
	   $query = "INSERT INTO users (id,fullname, post, username, password,levels) 
                               VALUES ($last_id,'$fname', '$post','$user','$hpw','0')";
	  $query_run = mysqli_query ($link,$query); 
							   
							    if(! $query_run)
           {
               die('Could not get data: ' . mysqli_error($link));
            }    
				else			   
    	  echo '<p style="background-color:green;"><strong>Utilisateur crée avec succès!</strong><p/>';
	     }
	 else
	  echo '<p style="background-color:red;"><strong>Les deux mots de pass sont differents.</strong><p/>';
//$i++;
  }
*/
		?>
		<br />
	</div>
	<!--</div>-->
</body>

</html>