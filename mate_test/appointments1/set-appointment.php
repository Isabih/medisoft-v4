<?php
require_once  __DIR__ . '/../link2.php'; // Make sure this path is correct

$database = new Database();
$conn = $database->connect();

$success = '';
$error = '';
$year = date('Y', strtotime($date));

function getAppointmentsByYear($client_id, $year)
{
  require_once  __DIR__ . '/../link2.php';
  $database = new Database();
  $conn = $database->connect();

  $sql = "SELECT app_date, service, status, `repeat` 
            FROM appointement 
            WHERE client_id = :client_id 
              AND YEAR(app_date) <= :year 
              AND deleted = 0";

  $stmt = $conn->prepare($sql);
  $stmt->execute([
    ':client_id' => $client_id,
    ':year' => $year
  ]);

  return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

$appointments = getAppointmentsByYear($code, $year);
$appointmentsByDate = [];
$monthlyRepeatStart = null;

foreach ($appointments as $appt) {
  $date = $appt['app_date'];
  $appointmentsByDate[$date] = $appt;

  if ($appt['repeat'] === 'monthly' && (!$monthlyRepeatStart || $appt['status'] == 1)) {
    $monthlyRepeatStart = new DateTime($appt['app_date']);
  }
}

$today = new DateTime();
$missedCounter = 0;

if ($monthlyRepeatStart) {
  $startDay = (int)$monthlyRepeatStart->format('d');

  for ($m = 1; $m <= 12; $m++) {
    $checkDate = DateTime::createFromFormat('Y-n-j', "$year-$m-$startDay");
    if (!$checkDate) continue;

    $formatted = $checkDate->format('Y-m-d');

    if (isset($appointmentsByDate[$formatted]) && isset($appointmentsByDate[$formatted]['status'])) {
      $status = (int)$appointmentsByDate[$formatted]['status'];
      if ($status === 1) {
        $missedCounter = 0;
      }
    } else {
      if ($checkDate < $today) {
        $missedCounter++;
        $appointmentsByDate[$formatted] = [
          'status' => null,
          'type' => 'repeat',
          'missed_after_success' => $missedCounter
        ];
      } else {
        $appointmentsByDate[$formatted] = [
          'status' => null,
          'type' => 'repeat',
          'missed_after_success' => 0
        ];
      }
    }
  }
}

function getStatusClass($appt, $date)
{
  global $today;

  if (!isset($appt['type']) || $appt['type'] !== 'repeat') {
    return match ((int)$appt['status']) {
      0 => 'bg-secondary text-white',
      1 => 'bg-success text-white',
      2 => 'bg-warning text-dark',
      3 => 'bg-danger text-white',
      default => ''
    };
  }

  $missed = $appt['missed_after_success'] ?? 0;

  if ($missed >= 2) return 'bg-danger text-white';
  if ($missed == 1) return 'bg-warning text-dark';
  return 'bg-secondary text-white';
}

function renderMonth($year, $month, $appointmentsByDate)
{
  $date = mktime(0, 0, 0, $month, 1, $year);
  $daysInMonth = date('t', $date);
  $firstDayOfWeek = date('w', $date);
  $monthName = date('F', $date);

  echo "<div class='col-md-4 mb-4'>";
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
    $content = $day;
    $class = "";

    if (isset($appointmentsByDate[$currentDate])) {
      $appt = $appointmentsByDate[$currentDate];
      $class = getStatusClass($appt, $currentDate);
      $content .= "*";
    }

    echo "<td class='$class'>$content</td>";

    if ((($day + $firstDayOfWeek) % 7) == 0) echo "</tr><tr>";
  }

  echo "</tr></tbody></table></div></div></div>";
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $client_id = $_POST['client_id'];
  $date = $_POST['date'];
  $repeat = $_POST['repeat'];
  $app_date = $_POST['app_date'];
  $service = $_POST['service'];
  $comorbidity = $_POST['comorbidity'];

  $sql = "INSERT INTO appointement (client_id, date, `repeat`, `app_date`, service, comorbidity, status, deleted, deleted_at) VALUES (:client_id, :date, :repeat, :app_date, :service, :comorbidity, 1, 0, '0000-00-00 00:00:00')";

  $stmt = $conn->prepare($sql);

  try {
    $stmt->execute([
      ':client_id' => $client_id,
      ':date' => $date,
      ':repeat' => $repeat,
      ':app_date' => $app_date,
      ':service' => $service,
      ':comorbidity' => $comorbidity
    ]);
    $success = "Appointment saved successfully!";
  } catch (PDOException $e) {
    $error = "Error: " . $e->getMessage();
  }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8">
  <title>Client Appointments Calendar - <?= $year ?></title>
  <!-- <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet"> -->
</head>

<body>
  <div class="container-fluid">
    <ul class="nav nav-tabs mb-4" id="appointmentTabs" role="tablist">
      <li class="nav-item" role="presentation">
        <button class="nav-link active" id="patient-tab" data-bs-toggle="tab" data-bs-target="#patient" type="button" role="tab"><b><?= strtoupper(htmlspecialchars($data['beneficiary'])); ?></b>Appointment</button>
      </li>
      <li class="nav-item" role="presentation">
        <button class="nav-link" id="set-tab" data-bs-toggle="tab" data-bs-target="#set" type="button" role="tab">Set Appointment</button>
      </li>
    </ul>

    <div class="tab-content" id="appointmentTabsContent">
      <!-- Patient Appointments -->
      <div class="tab-pane fade show active" id="patient" role="tabpanel">
        <?php
        // Count missed and upcoming repeated appointments
        $missedCount = 0;
        $upcomingCount = 0;

        foreach ($appointmentsByDate as $date => $appt) {
          if (($appt['type'] ?? '') === 'repeat') {
            $d = new DateTime($date);
            if ($d < $today) {
              $missedCount++;
            } else {
              $upcomingCount++;
            }
          }
        }
        ?>

        <div class="text-center m-4 d-flex">
          <!-- <div class="bg-light text-dark fs-6 me-4 p-2">Total: <?= count($appointmentsByDate) ?></div> -->
          <div class="bg-danger text-white fs-6 me-4 mx-3 p-2">Missed: <?= $missedCount ?></div>
          <div class="bg-secondary text-white fs-6 p-2">Left: <?= $upcomingCount ?></div>
        </div>

        <div class="row">
          <?php for ($m = 1; $m <= 12; $m++) {
            renderMonth($year, $m, $appointmentsByDate);
          } ?>
        </div>
      </div>

      <!-- Set Appointment -->
      <div class="tab-pane fade" id="set" role="tabpanel">
        <div class="text-center p-5">
          <!-- Month Filter -->
          <div class="d-flex align-items-center mb-4">
            <fieldset class="row col-md-4 border p-3 me-4 flex-grow-1 align-items-center">
              <legend class="h5 mb-0">Set Appointment for <b><?= strtoupper(htmlspecialchars($data['beneficiary'])); ?></b></legend>
              <?php if ($success): ?>
                <div class="alert alert-success"><?= $success ?></div>
              <?php elseif ($error): ?>
                <div class="alert alert-danger"><?= $error ?></div>
              <?php endif; ?>
              <form method="post">

                <input type="hidden" name="service" value="<?= $service ?>" class="form-control" required>
                <input type="hidden" name="date" value="<?= $date ?>" class="form-control" required>
                <input type="hidden" name="client_id" value="<?= $code ?>" class="form-control" required>

                <div class="mb-3 d-flex flex-wrap">
                  <label class="form-label">Appointment Date :</label>
                  <input type="date" name="app_date" value="<?= date('Y-m-d') ?>" class="form-control" required>
                </div>

                <div class="mb-3 d-flex flex-wrap">
                  <label class="form-label">Comorbidity :</label>
                  <select name="comorbidity" class="form-control" required>
                    <option value="1">Asthma</option>
                    <option value="2">Diabetes</option>
                    <option value="3">Hypertension</option>
                    <option value="4">Heart Failure</option>
                  </select>
                </div>

                <div class="mb-3 d-flex flex-wrap">
                  <label class="form-label">Repeat :</label>
                  <select name="repeat" class="form-control" required>
                    <option value="once">Once</option>
                    <option value="daily">Daily</option>
                    <option value="monthly" selected>Monthly</option>
                    <option value="yearly">Yearly</option>
                  </select>
                </div>
                <button type="submit" class="btn btn-primary">Save Appointment</button>
              </form>

            </fieldset>

          </div>
        </div>
      </div>
    </div>
  </div>

  <!-- Bootstrap JS -->
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>

</html>