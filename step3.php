<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml">

<head>
	<meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
	<link rel="shortcut icon" href="img/icon.jpg" type="image/x-icon" />
	<!--<link href="css.css" rel="stylesheet" type="text/css" media="screen" />-->
	<title>.::Password Recovery::.</title>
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
<?php
include(__DIR__ . '/link.php');
session_start();
error_reporting(E_ERROR | E_PARSE);


$user = $_GET['user'];


if (isset($_POST['pw']) && ($_POST['pw2'])) {
	$pw2 = $_POST['pw2'];
	$pw1 = $_POST['pw'];
	$pw = md5($pw1);

	if ($pw1 != $pw2) {
		$msg = '<font color="red"><b>New Password does not match with the confirm Password !!</b></font>';
		//header('location:userprofile.php?user='.$_SESSION['name'].'&msg='.$msg.'');
		/*echo "<script>alert('New Password does not match with the confirm Password !!')</script>";*/
	} else {
		$query = ("UPDATE users SET password='$pw' WHERE username='$user'");
		$query_rn = mysqli_query($link, $query);
		if (!$query_rn) {
			die('Could not Update data: ' . mysqli_error($link));
		} else {
			$msg = '<font color="green"><b>Password Renewed Successfully!!</b></font>';
			header('location:login.php?msg=' . $msg . '');
			/*echo "<script>alert('Password Updated')</script>";*/
		}
	}
}
/*$msg=$_GET['msg'];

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

		}*/

?>

<body>

	<div class="show">
		<div style="position:absolute;">




			<!-- <div class="menu1"><a href="home.php"><img  style="position:absolute; left: 210px; top: -13px;" src="img/home.png"  alt="Saisie"  /></a></div>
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


	<div style="width: 452px; height: 260px; box-shadow: 2px 2px 0px 0px #000; border: 1px solid #09F; border-radius: 9px 9px 9px 9px; overflow: auto;background-color: #FFF; margin:auto; margin-top: 101px; opacity:0.8;	">

		<table width="0" border="0" cellspacing="10" cellpadding="0">
			<form action="step3.php?user=<?php echo $user; ?>" method="post" autocomplete="off">
				<th colspan="2">
					<font size=+2>
						<center><u>Password Recovery</u></center>
					</font>
				</th>
				<tr><br /></tr>
				<!-- <tr>
    <td>Name</td>
    <td>
    <input type="hidden" value=<?php echo $user_id; ?> name="user_id" />
    <input type="text" placeholder="Enter your name..." style="border: 1px solid #069;  height:30px; padding-left:30px;  font-size:16px;" name="nom" size="30"  required /></td>
  </tr>
  <tr>
    <td>Role</td>
    <td>
    
    <input type="text" placeholder="Enter your role..." style="border: 1px solid #069;  height:30px; padding-left:30px;  font-size:16px;" name="post" size="30"  required />
    
     </td>
  </tr>
  <tr>
    <td>Username</td>
    <td><input type="text" placeholder="Enter your username..." style="border: 1px solid #069;  height:30px; padding-left:30px;  font-size:16px;" name="username" size="30" required autocomplete="off"/></td>
  </tr>
  
  <tr>
  <td colspan="2"><font size=+1><center><b>Change Password</b></center></font></td>
  </tr>
  
  
  <tr>
    <td>Current Password</td>
    <td><input type="password" placeholder="Enter Your Password..." style="border: 1px solid #069;  height:30px; padding-left:30px;  font-size:16px;" name="currentpsw" size="30" required autocomplete="off"/></td>
  </tr>-->
				<tr>
					<td>New Password</td>
					<td><input type="password" placeholder="Enter New Password..." style="border: 1px solid #069;  height:30px; padding-left:30px;  font-size:16px;" name="pw" size="30" required /></td>
				</tr>
				<tr>
					<td>Confirm </td>
					<td><input type="password" placeholder="Confirm New Password..." style="border: 1px solid #069;  height:30px; padding-left:30px;  font-size:16px;" name="pw2" size="30" required /></td>
				</tr>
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