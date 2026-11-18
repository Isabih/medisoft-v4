<?php
$client_id = 296; // Example client ID
$year = date('Y'); // Current year

function getAppointmentsByYear($client_id, $year)
{
  require_once '../link2.php'; // adjust path if needed
  $database = new Database();
  $conn = $database->connect();

  $sql = "SELECT app_date, service, status 
            FROM appointement 
            WHERE client_id = :client_id 
              AND YEAR(app_date) = :year 
              AND deleted = 0";

  $stmt = $conn->prepare($sql);
  $stmt->execute([
    ':client_id' => $client_id,
    ':year' => $year
  ]);

  return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

$appointments = getAppointmentsByYear($client_id, $year);

// Convert to a lookup array for fast access
$appointmentsByDate = [];
foreach ($appointments as $appt) {
  $appointmentsByDate[$appt['app_date']] = $appt;
}

function renderMonth($year, $month, $appointmentsByDate)
{
  $date = mktime(0, 0, 0, $month, 1, $year);
  $daysInMonth = date('t', $date);
  $firstDayOfWeek = date('w', $date);

  $monthName = date('F', $date);

  echo "<div class='col-md-3 mb-4'>";
  echo "<div class='card h-100'>";
  echo "<div class='card-header text-center fw-bold'>$monthName $year</div>";
  echo "<div class='card-body p-2'>";
  echo "<table class='table table-bordered text-center mb-0'>";
  echo "<thead><tr class='table-light'>
          <th>Sun</th><th>Mon</th><th>Tue</th>
          <th>Wed</th><th>Thu</th><th>Fri</th><th>Sat</th>
        </tr></thead><tbody><tr>";

  for ($i = 0; $i < $firstDayOfWeek; $i++) {
    echo "<td></td>";
  }

  for ($day = 1; $day <= $daysInMonth; $day++) {
    $currentDate = "$year-" . str_pad($month, 2, "0", STR_PAD_LEFT) . "-" . str_pad($day, 2, "0", STR_PAD_LEFT);

    $class = "";
    $content = $day;

    if (isset($appointmentsByDate[$currentDate])) {
      $status = $appointmentsByDate[$currentDate]['status'];

      switch ($status) {
        case 0:
          $class = "bg-warning text-dark";
          break;
        case 1:
          $class = "bg-success text-white";
          break;
        case 3:
          $class = "bg-danger text-white";
          break;
        default:
          $class = "";
      }

      $content .= "*"; // Add marker
    }

    echo "<td class='$class'>$content</td>";

    if ((($day + $firstDayOfWeek) % 7) == 0) {
      echo "</tr><tr>";
    }
  }

  echo "</tr></tbody></table></div></div></div>";
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8">
  <title>Client Appointments Calendar - <?= $year ?></title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
</head>

<body>
  <div class="container-fluid mt-5">
    <h2 class="text-center mb-4">Appointments for Client ID <?= $client_id ?> in <?= $year ?></h2>

    <div class="row">
      <?php
      for ($m = 1; $m <= 12; $m++) {
        renderMonth($year, $m, $appointmentsByDate);
      }
      ?>
    </div>
  </div>
</body>

</html>
