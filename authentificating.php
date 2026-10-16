<?php
// error_reporting(E_ERROR | E_PARSE);

error_reporting(E_ALL & ~E_WARNING & ~E_NOTICE);
ini_set('display_errors', 1);


session_start();


include "link2.php";
$username = $_POST['username'];
$password = $_POST['password'];
$hash = md5($password);

$database = new Database();
$conn = $database->connect();

if ($username != NULL && $password != NULL) {

	$stmt = $conn->prepare("SELECT * FROM users WHERE username = ? LIMIT 1");
        $stmt->execute([$username]);
        $result = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($result) {
            $storedPassword = $result['password'];

            $validPassword = password_verify($password, $storedPassword);

            if (!$validPassword && preg_match('/^[a-f0-9]{32}$/i', $storedPassword)) {
                $validPassword = hash_equals(
                    strtolower($storedPassword),
                    md5($password)
                );
            }

            if (!$validPassword) {
                $result = false;
            }
        }
	
	if ($result) {
		$user_id = $result['id'];
		$name = $result['fullname'];
		$post = $result['post'];
		$user2 = $result['username'];
		$levels = $result['levels'];
	} else {
		$user2 = NULL;
	}
	
	$stmt = $conn->prepare("SELECT percentage FROM address");
	$stmt->execute();
	$address_result = $stmt->fetch(PDO::FETCH_ASSOC);

	if ($user2 == NULL) {
		$null = 'yes';
		header("Location: login.php"); 
		exit;
	}

	if ($user2 != NULL) {
		$_SESSION['user_id'] = $user_id;
		$_SESSION['valid_user'] = $user2;
		$_SESSION['name'] = $name;
		$_SESSION['post'] = $post;
		$_SESSION['levels'] = $levels;


		$_SESSION['percentage'] = $address_result['percentage'];

		if ($_SESSION['post'] == 'Verification') {
			$_SESSION['veri'] = 'Verification';
			header("Location: applications-fichex.php"); // Modify to go to the page you would like
			exit;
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
			header("Location: pharmacy/dispense/index.php"); // new dispensing screen (old one: pharmacy/pointage.php)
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
