<?php
error_reporting(E_ERROR | E_PARSE);
session_start();
if (!$_SESSION['valid_user']) {
    header("Location: login.php");
    exit;
}
////////////////////////
$idletime = 900;
if (isset($_SESSION['timeout'])) {
    $session_life = time() - $_SESSION['timeout'];
    if ($session_life > $idletime) {
        header("Location: ../logout.php");
    }
}
$_SESSION['timeout'] = time();
/////////////////////
if ($_SESSION['nurse'] == 'nurse' || $_SESSION['phar'] == 'pharmacist' || $_SESSION['acc'] == 'accountant' || $_SESSION['titu'] == 'titulaire' || $_SESSION['adm'] == 'admin') {
    $service = $_GET['service'];
    switch ($service) {
        case "1":
            $service1 = 'OPD ADULTS';
            break;
        case "2":
            $service1 = 'CPN';
            break;
        case "3":
            $service1 = 'IPD';
            break;
        case "4":
            $service1 = 'PF';
            break;
        case "5":
            $service1 = 'Maternity';
            break;
        case "6":
            $service1 = 'ARV';
            break;
        case "7":
            $service1 = 'OPD KIDS';
            break;
        case "8":
            $service1 = 'SURGERY';
            break;
        case "9":
            $service1 = 'DENTISTRY';
            break;
        case "10":
            $service1 = 'NCDs';
            break;
        case "11":
            $service1 = 'MENTAL HEALTH'; 
            break;
        default:
            //echo "No Insurance";
    }
    $name = $_SESSION['name'];
    $usr = $_SESSION['name'];
    $select_query = "SELECT * FROM users WHERE fullname='$usr'";
    $select_query_run = mysqli_query($link, $select_query);
    if ($select_query_run) {
        if (mysqli_num_rows($select_query_run) > 0) {
            $row = mysqli_fetch_array($select_query_run, MYSQLI_ASSOC);
            $use_id = $row['id'];
            $fullname = $row['fullname'];
            $post = $row['post'];
            $username = $row['username'];
            $password = $row['password'];
            $levels = $row['levels'];
        } else {
            die('Error in the SELECT query' . mysqli_error($link));
        }
    }
} 

if (isset($_POST['client'])) {
    $code = $_POST['client'];
    $defper = "SELECT * FROM clients WHERE insurance_code='$code' OR client_id='$code' OR beneficiary LIKE'%$code%'  LIMIT 1";
    $retvalper = mysqli_query($link, $defper);
    if (!$retvalper) {
        die('Could not get data: ' . mysqli_error($link));
    }
    while ($defrowper = mysqli_fetch_array($retvalper, MYSQLI_ASSOC)) {
        $id = $defrowper['client_id'];
    }
}
