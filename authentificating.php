<?php
// error_reporting(E_ERROR | E_PARSE);

error_reporting(E_ALL);
ini_set('display_errors', 1);

session_start();


include "link.php";
$username = $_POST['username'];
$password = $_POST['password'];
$hash = md5($password);



if ($username != NULL && $password != NULL) {

	$query = mysqli_query($link, "SELECT * FROM users WHERE username='$username' AND password='$hash'");
	while ($result = mysqli_fetch_array($query)) {
		$user_id = $result['id'];
		$name = $result['fullname'];
		$post = $result['post'];
		$user2 = $result['username'];
		$levels = $result['levels'];
	}
	$query = mysqli_query($link, "SELECT percentage FROM address");
	$result = mysqli_fetch_array($query);

	if ($user2 == NULL) {
		$null = 'yes';
		header("Location: login.php"); // Modify to go to the page you would like
		exit;
	}

	if ($user2 != NULL) {
		$_SESSION['user_id'] = $user_id;
		$_SESSION['valid_user'] = $user2;
		$_SESSION['name'] = $name;
		$_SESSION['post'] = $post;
		$_SESSION['levels'] = $levels;
		$_SESSION['percentage'] = $result['percentage'];

		if ($_SESSION['post'] == 'Verification') {
			$_SESSION['veri'] = 'Verification';
		}

		if ($_SESSION['post'] == 'admin') {
			$_SESSION['adm'] = 'admin';
			header("Location: homex.php"); // Modify to go to the page you would like
			exit;
		}

		if ($_SESSION['post'] == 'accountant') {
			$_SESSION['acc'] = 'accountant';
		}

		if ($_SESSION['post'] == 'titulaire') {
			$_SESSION['titu'] = 'titulaire';
			header("Location: dashboard.php"); // Modify to go to the page you would like
			exit;
		}
		if ($_SESSION['post'] == 'pharmacist') {
			$_SESSION['phar'] = 'pharmacist';
			header("Location: pharmacy/pointage.php"); // Modify to go to the page you would like
			exit;
		}
		if ($_SESSION['post'] == 'laboratin') {
			$_SESSION['lab'] = 'laboratin';
			header("Location: laboratory/laboratory.php"); // Modify to go to the page you would like
			exit;
		}
		if ($_SESSION['post'] == 'doctor') {
			$_SESSION['doc'] = 'doctor';
			header("Location: applicationsx.php"); // Modify to go to the page you would like
			exit;
		}
		if ($_SESSION['post'] == 'manager') {
			$_SESSION['manager'] = 'manager';
			header("Location: applicationsx.php"); // Modify to go to the page you would like
			exit;
		}
		if ($_SESSION['post'] == 'dentist') {
			$_SESSION['den'] = 'dentist';
			header("Location: applicationsx.php"); // Modify to go to the page you would like
			exit;
		}
		if ($_SESSION['post'] == 'midwife') {
			$_SESSION['mid'] = 'midwife';
			header("Location: applicationsx.php"); // Modify to go to the page you would like
			exit;
		}

		if ($_SESSION['post'] == 'nurse') {
			$_SESSION['nurse'] = 'nurse';
			header("Location: applicationsx.php"); // Modify to go to the page you would like
			exit;
		}
		if ($_SESSION['post'] == 'babyl') {
			$_SESSION['babyl'] = 'babyl';
			header("Location: homeb.php"); // Modify to go to the page you would like
			exit;
		}



		header("Location: homex.php"); // Modify to go to the page you would like
		exit;
	}
} else {
	include "login.php";
}
