
<?php
if ($client['age_group'] == 'White') {
  $service = $client['service_id'];
  $date    = $client['date'] ?? date('Y-m-d');
  if ($service != 7) { // PCMI Maternity
    header("Location: ../opd/opd-adult.php?service=$service&client_id=$code&date=$date");
    exit;
  } else {
    header("Location: ../pcmi/pcmi.php?service=$service&client_id=$code&date=$date");
    exit;
  }
} elseif ($client['age_group'] == 'Yellow') {
  $service = $client['service_id'];
  $date    = $client['date'] ?? date('Y-m-d');
  if ($service != 7) { // PCMI Maternity
    header("Location: ../opd/opd-paed.php?service=$service&client_id=$code&date=$date");
    exit;
  } else {
    header("Location: ../pcmi/pcmi-yellow.php?service=$service&client_id=$code&date=$date");
    exit;
  }
} elseif ($client['age_group'] == 'Red') {
  $service = $client['service_id'];
  $date    = $client['date'] ?? date('Y-m-d');
  if ($service != 7) { // PCMI Maternity
    header("Location: ../opd/opd-orientation.php?service=$service&client_id=$code&date=$date");
    exit;
  } else {
    header("Location: ../pcmi/pcmi-red.php?service=$service&client_id=$code&date=$date");
    exit;
  }
}
