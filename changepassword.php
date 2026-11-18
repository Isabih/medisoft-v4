<?php
include(__DIR__ . '/link.php');
session_start();
if (!$_SESSION['name']) {
	header("Location: login.php");
	exit;
}


if (isset($_POST['user_id']) && ($_POST['pw'])) {

	$user_id = $_POST['user_id'];
	$currentpsw1 = $_POST['currentpsw'];
	$currentpsw = md5($currentpsw1);
	$pw2 = $_POST['pw2'];
	$pw1 = $_POST['pw'];
	$pw = md5($pw1);

	//$PassWord=0;
	$quer = mysqli_query($link, "SELECT DISTINCT password FROM users WHERE id='$user_id'");
	if (!$quer) {
		die('Could not Select data:' . mysqli_error($link));
	}
	while ($ss = mysqli_fetch_array($quer, MYSQLI_ASSOC)) {
		$PassWord = $ss['password'];
	}
	if ($PassWord != $currentpsw) {
		$msg = '<font color="red"><b>Wrong Current Password</b></font>';
		header('location:userprofile.php?user=' . $_SESSION['name'] . '&msg=' . $msg . '');
		/*echo "<script>alert('Incorrect Current Password')</script>";*/
		//header('location:userprofile.php?user='.$_SESSION['name'].'');
	} elseif ($pw1 != $pw2) {
		$msg = '<font color="red"><b>New Password does not match with the confirm Password !!</b></font>';
		header('location:userprofile.php?user=' . $_SESSION['name'] . '&msg=' . $msg . '');
		/*echo "<script>alert('New Password does not match with the confirm Password !!')</script>";*/
	} else {

		$query = ("UPDATE users SET password='$pw' WHERE id='$user_id'");
		$query_rn = mysqli_query($link, $query);
		if (!$query_rn) {
			die('Could not Update data: ' . mysqli_error($link));
		}
		if ($query) {
			$msg = '<font color="green"><b>Password Updated</b></font>';
			header('location:userprofile.php?user=' . $_SESSION['name'] . '&msg=' . $msg . '');
			/*echo "<script>alert('Password Updated')</script>";*/
		} else {
			$msg = '<font color="yellow"><b>No Password Updated</b></font>';
			header('location:userprofile.php?user=' . $_SESSION['name'] . '&msg=' . $msg . '');
			/*echo "<script>alert('No Password Updated')</script>";*/
		}
	}
}


if (isset($_POST['1stAns']) && ($_POST['2ndAns'])) {
	$qts_1 = $_POST['1stQts'];
	$ans_1 = $_POST['1stAns'];
	$qts_2 = $_POST['2ndQts'];
	$ans_2 = $_POST['2ndAns'];

	$query = "UPDATE users SET 1qts='$qts_1' , 2qts='$qts_2' , 1ans='$ans_1' , 2ans='$ans_2' WHERE id='$user_id'";
	$query_run = mysqli_query($link, $query);
	if (!$query_run) {
		die('Could not Update the data: ' . mysqli_error($link));
	}
	if ($query_run) {
		$msg = '<font color="green"><b>Secret Question Updated</b></font>';
		header('location:userprofile.php?user=' . $_SESSION['name'] . '&msg=' . $msg . '');
		/*echo "<script>alert('Password Updated')</script>";*/
	} else {
		$msg = '<font color="yellow"><b>No Secret Question Updated</b></font>';
		header('location:userprofile.php?user=' . $_SESSION['name'] . '&msg=' . $msg . '');
		/*echo "<script>alert('No Password Updated')</script>";*/
	}
}
?>

</html>