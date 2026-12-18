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

	// 19 Nov 2026: a deactivated account cannot sign in
	if ($result && isset($result['is_active']) && (int) $result['is_active'] === 0) {
		header("Location: login.php?disabled=1");
		exit;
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
		// 14 Dec 2026: a new session for each sign-in, with a fresh "last active" stamp, so nothing left from the previous
		// session (an old idle stamp) can sign the user out on the first page after the login.
		@session_regenerate_id(true);
		if (function_exists('ms_idle_cookie_set') && function_exists('ms_idle_sign')) {
			$msNow = time();
			ms_idle_cookie_set($msNow . '.' . ms_idle_sign($msNow, session_id()), 0);
		}
		$_SESSION['user_id'] = $user_id;
		$_SESSION['valid_user'] = $user2;
		$_SESSION['name'] = $name;
		$_SESSION['post'] = $post;
		// 18 Dec 2026: Paramedical and Social worker work as nurses. users.post keeps what they are ("paramedical",
		// "social"); the session gets "nurse" so every screen and privilege gives them a nurse's access.
		$_SESSION['post_real'] = $post;
		if (in_array($post, ['paramedical', 'social'], true)) {
			$_SESSION['post'] = 'nurse';
		}
		$_SESSION['levels'] = $levels;


		$_SESSION['percentage'] = $address_result['percentage'];

		// 8 Dec 2026: on Ubuntu, ask the root helper to check the server speed settings (at most every 12 h; nothing on Windows).
		// One small file write, never an error: config/server_speed.php
		if (is_file(__DIR__ . '/config/server_speed.php')) { require_once __DIR__ . '/config/server_speed.php'; medisoft_server_speed_on_login((string) $user2); }

		if ($_SESSION['post'] == 'Verification') {
			$_SESSION['veri'] = 'Verification';
			header("Location: cbhi/cbhi_dash.php"); // Verification users land on the CBHI dashboard (old landing page: applications-fichex.php)
			exit;
		}

		if ($_SESSION['post'] == 'admin') {
			$_SESSION['adm'] = 'admin';
			header("Location: reception/index.php");
			exit;
		}

		if ($_SESSION['post'] == 'accountant') {
			$_SESSION['acc'] = 'accountant';
			header("Location: reception/index.php"); // accountants and titulaires start at reception (11 Nov 2026)
			exit;
		}

		if ($_SESSION['post'] == 'titulaire') {
			$_SESSION['titu'] = 'titulaire';
			header("Location: reception/index.php"); // titulaires start at reception (11 Nov 2026); old landing page: dashboard.php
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



		header("Location: reception/index.php");
		exit;
	}
} else {
	include "login.php";
}
