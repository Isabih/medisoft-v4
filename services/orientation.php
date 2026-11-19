<?php
// Guard: prevent infinite self-redirects
$currentFile = basename($_SERVER['PHP_SELF']);

function redirectIfNotSame($target, $currentFile)
{
  $targetFile = basename(parse_url($target, PHP_URL_PATH));
  if ($currentFile !== $targetFile) {
    header("Location: $target");
    exit;
  }
}
echo $groupe = $client['age_group'];
echo $service;

if ($service == 7) {
  if ($client['age_group'] === 'White') {
    $date = $client['date'] ?? date('Y-m-d');
    redirectIfNotSame("../pcmi/pcmi.php?service=7&client_id=$code&date=$date&groupe=$groupe", $currentFile);
  } elseif ($client['age_group'] === 'Yellow') {
    $date = $client['date'] ?? date('Y-m-d');
    redirectIfNotSame("../pcmi/pcmi-yellow.php?service=7&client_id=$code&date=$date", $currentFile);
  } elseif ($client['age_group'] === 'Red') {
    $date = $client['date'] ?? date('Y-m-d');
    redirectIfNotSame("../pcmi/pcmi-red.php?service=7&client_id=$code&date=$date", $currentFile);
  }
} else {
  $date = $client['date'] ?? date('Y-m-d');

  if (!empty($code)) {
    switch ($service) {
      case 1:
      case 3:
      case 9:
      case 11:
      case 13:
      case 15:
      case 19:
        redirectIfNotSame("../opd/opd-adult.php?service=$service&client_id=$code&date=$date", $currentFile);
        break;
      case 10:
        redirectIfNotSame("../ncds/ncds.php?service=10&client_id=$code&date=$date", $currentFile);
        break;
      default:
        redirectIfNotSame("../consultation/consultation.php?service=$service&client_id=$code&date=$date", $currentFile);
    }
  } else {
    switch ($service) {
      case 1:
      case 3:
      case 9:
      case 11:
      case 13:
      case 15:
      case 19:
        redirectIfNotSame("../opd/opd-adult.php?service=$service", $currentFile);
        break;
      case 10:
        redirectIfNotSame("../ncds/ncds.php?service=10", $currentFile);
        break;
      default:
        redirectIfNotSame("../consultation/consultation.php?service=$service", $currentFile);
    }
  }
}
