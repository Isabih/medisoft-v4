<?php
include('../link.php');
error_reporting(E_ERROR | E_PARSE);
session_start();
if (!$_SESSION['valid_user']) {
  header("Location: login.php");
  exit;
}

$id = $_GET['id'];
$date1 = $_GET['date'];
$date = date('Ymd', strtotime($date1));
$insu1 = $_GET['insu'];

switch ($insu1) {
  case "MUSA": $insu = 1; break;
  case "MEDIPLAN": $insu = 2; break;
  case "SANLAM": $insu = 3; break;
  case "RADIANT": $insu = 4; break;
  case "RSSB": $insu = 5; break;
  case "MMI": $insu = 6; break;
  case "UR": $insu = 7; break;
  case "INDIGENT": $insu = 8; break;
  case "COMPASSION": $insu = 9; break;
  case "PRIVE": $insu = 10; break;
  case "PRIME": $insu = 11; break;
  case "UBF": $insu = 12; break;
  case "Save the Children": $insu = 13; break;
  case "PRISONER": $insu = 14; break;
  case "EDEN CARE": $insu = 15; break;
  default: //echo "No Insurance";
}

$period = $_GET['period'];
$categorie = $_GET['categorie'];
$service = $_GET['service'];
$today = date('Y-m-d');
?>
