<?php
require_once '../link2.php';
$database = new Database();
$conn     = $database->connect();


$year = date('Y');

$success = '';
$error   = '';


function getAppointmentsByYear($client_id, $year) {
  require_once '../link2.php';        // Make sure link2.php gives you a working PDO connection
  $database = new Database();
  $conn     = $database->connect();

  // Only select app_date (no more “date” column)
  $sql = "
    SELECT 
      app_date, 
      service, 
      status, 
      `repeat`
    FROM appointement
    WHERE client_id = :client_id
      AND YEAR(app_date) <= :year
      AND deleted = 0
  ";

  $stmt = $conn->prepare($sql);
  $stmt->execute([
    ':client_id' => $client_id,
    ':year'      => $year
  ]);

  return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// ----------------------------------------------------------------------------
// 2) Build up $appointmentsByDate and figure out “monthly repeat” logic
// ----------------------------------------------------------------------------
// (Assuming $code and $data['beneficiary'] are defined elsewhere, e.g. in the
// parent script or via a GET parameter.)
$appointments     = getAppointmentsByYear($code, $year);
$appointmentsByDate = [];
$monthlyRepeatStart = null;

// Build an associative array keyed by the string “YYYY-MM-DD”
foreach ($appointments as $appt) {
  $dateString = $appt['app_date'];
  $appointmentsByDate[$dateString] = $appt;

  // If this row is a “monthly” appointment and either we don’t have a start yet
  // or this row’s status == 1, mark it as the new monthly repeat start
  if ($appt['repeat'] === 'monthly' && (!$monthlyRepeatStart || $appt['status'] == 1)) {
    $monthlyRepeatStart = new DateTime($appt['app_date']);
  }
}

$today = new DateTime();
$missedCounter = 0;

if ($monthlyRepeatStart) {
    $startDay   = (int)$monthlyRepeatStart->format('d');
    $startMonth = (int)$monthlyRepeatStart->format('n'); // e.g. “6” for June

    // Only loop from the saved appointment’s month through December
    for ($m = $startMonth; $m <= 12; $m++) {
        $checkDate = DateTime::createFromFormat('Y-n-j', "$year-$m-$startDay");
        if (!$checkDate) continue;

        $formatted = $checkDate->format('Y-m-d');

        if (isset($appointmentsByDate[$formatted]) && isset($appointmentsByDate[$formatted]['status'])) {
            $status = (int)$appointmentsByDate[$formatted]['status'];
            if ($status === 1) {
                // Reset missed counter upon a successful visit
                $missedCounter = 0;
            }
        } else {
            if ($checkDate < $today) {
                $missedCounter++;
                $appointmentsByDate[$formatted] = [
                    'status'               => null,
                    'type'                 => 'repeat',
                    'missed_after_success' => $missedCounter
                ];
            } else {
                $appointmentsByDate[$formatted] = [
                    'status'               => null,
                    'type'                 => 'repeat',
                    'missed_after_success' => 0
                ];
            }
        }
    }
}


// ----------------------------------------------------------------------------
// 3) Helper: Map appointment status → CSS class
// ----------------------------------------------------------------------------
function getStatusClass($appt, $date) {
  global $today;

  // If it’s not a “repeat placeholder,” use the status directly
  if (!isset($appt['type']) || $appt['type'] !== 'repeat') {
    return match ((int)$appt['status']) {
      0 => 'bg-secondary text-white',
      1 => 'bg-success text-white',
      2 => 'bg-warning text-dark',
      3 => 'bg-danger text-white',
      default => ''
    };
  }

  // If it’s a “repeat” placeholder, color based on how many were missed
  $missed = $appt['missed_after_success'] ?? 0;
  if ($missed >= 2) {
    return 'bg-danger text-white';
  } elseif ($missed == 1) {
    return 'bg-warning text-dark';
  }
  return 'bg-secondary text-white';
}

// ----------------------------------------------------------------------------
// 4) Helper: Render one month’s mini-calendar
// ----------------------------------------------------------------------------
function renderMonth($year, $month, $appointmentsByDate) {
  $firstOfMonth = mktime(0, 0, 0, $month, 1, $year);
  $daysInMonth   = date('t', $firstOfMonth);
  $firstDayOfWeek = date('w', $firstOfMonth);
  $monthName = date('F', $firstOfMonth);

  echo "<div class='col-md-4 mb-4'>";
  echo "  <div class='card h-100'>";
  echo "    <div class='card-header text-center fw-bold'>{$monthName} {$year}</div>";
  echo "    <div class='card-body p-2'>";
  echo "      <table class='table table-bordered text-center mb-0'>";
  echo "        <thead><tr class='table-light'>
                <th>Sun</th><th>Mon</th><th>Tue</th>
                <th>Wed</th><th>Thu</th><th>Fri</th><th>Sat</th>
              </tr></thead>";
  echo "        <tbody><tr>";

  // Print blank <td> until we reach the correct weekday for day 1
  for ($i = 0; $i < $firstDayOfWeek; $i++) {
    echo "<td></td>";
  }

  // Print each day of the month
  for ($day = 1; $day <= $daysInMonth; $day++) {
    $currDate = sprintf("%04d-%02d-%02d", $year, $month, $day);
    $content  = $day;
    $class    = "";

    if (isset($appointmentsByDate[$currDate])) {
      $appt  = $appointmentsByDate[$currDate];
      $class = getStatusClass($appt, $currDate);
      $content .= "*";  // asterisk signals “appointment” or “repeat placeholder”
    }

    echo "<td class='{$class}'>{$content}</td>";

    // If we’ve just printed Saturday, close this row and start a new one
    if ((($day + $firstDayOfWeek) % 7) === 0) {
      echo "</tr><tr>";
    }
  }

  echo "</tr></tbody>";
  echo "</table>";
  echo "</div>";
  echo "</div>";
  echo "</div>";
}

// ----------------------------------------------------------------------------
// 5) Handle the “Save Appointment” form submission
// ----------------------------------------------------------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $client_id   = $_POST['client_id'];
  $app_date    = $_POST['app_date'];    // doctor-picked date
  $repeat      = $_POST['repeat'];
  $service     = $_POST['service'];
  $comorbidity = $_POST['comorbidity'];

  // Only insert into app_date (no “date” column at all)
  $sql = "
    INSERT INTO appointement
      ( client_id, app_date, `repeat`, service, comorbidity, status, deleted, deleted_at )
    VALUES
      ( :client_id, :app_date, :repeat, :service, :comorbidity, 1, 0, '0000-00-00 00:00:00' )
  ";

  $stmt = $conn->prepare($sql);
  try {
    $stmt->execute([
      ':client_id'   => $client_id,
      ':app_date'    => $app_date,
      ':repeat'      => $repeat,
      ':service'     => $service,
      ':comorbidity' => $comorbidity
    ]);
    $success = "Appointment saved successfully!";
  } catch (PDOException $e) {
    $error = "Error: " . $e->getMessage();
  }

  // Immediately re-fetch so the newly saved row appears in the calendar
  $appointments = getAppointmentsByYear($client_id, $year);

  // (Optionally re-run the “rebuild missing repeats” logic here for instant UX.)
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Client Appointments Calendar &ndash; <?= $year ?></title>
  <!-- If you want Bootstrap styling, uncomment the line below:
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet"> -->
</head>
<body>
  <div class="container-fluid">
    <ul class="nav nav-tabs mb-4" id="appointmentTabs" role="tablist">
      <li class="nav-item" role="presentation">
        <button
          class="nav-link active"
          id="patient-tab"
          data-bs-toggle="tab"
          data-bs-target="#patient"
          type="button"
          role="tab"
        >
          <b><?= strtoupper(htmlspecialchars($data['beneficiary'])); ?></b>'s Appointment
        </button>
      </li>
      <li class="nav-item" role="presentation">
        <button
          class="nav-link"
          id="set-tab"
          data-bs-toggle="tab"
          data-bs-target="#set"
          type="button"
          role="tab"
        >
          Set Appointment
        </button>
      </li>
    </ul>

    <div class="tab-content" id="appointmentTabsContent">
      <!-- ── 6) Patient Appointments Calendar ── -->
      <div class="tab-pane fade show active" id="patient" role="tabpanel">
        <?php
        // Count how many “repeat” placeholders were missed vs. are still upcoming
        $missedCount   = 0;
        $upcomingCount = 0;
        foreach ($appointmentsByDate as $dateString => $appt) {
          if (($appt['type'] ?? '') === 'repeat') {
            $d = new DateTime($dateString);
            if ($d < $today) {
              $missedCount++;
            } else {
              $upcomingCount++;
            }
          }
        }
        ?>
        <div class="text-center m-4 d-flex justify-content-center">
          <div class="bg-danger text-white fs-6 mx-3 p-2">Missed: <?= $missedCount ?></div>
          <div class="bg-secondary text-white fs-6 p-2">Left: <?= $upcomingCount ?></div>
        </div>

        <div class="row">
          <?php
          // Render all 12 months’ mini-calendars
          for ($m = 1; $m <= 12; $m++) {
            renderMonth($year, $m, $appointmentsByDate);
          }
          ?>
        </div>
      </div>

      <!-- ── 7) Set Appointment Form ── -->
      <div class="tab-pane fade" id="set" role="tabpanel">
        <div class="text-center p-5">
          <fieldset class="row col-md-4 border p-3 mx-auto">
            <legend class="h5 mb-3">
              Set Appointment for 
              <b><?= strtoupper(htmlspecialchars($data['beneficiary'])); ?></b>
            </legend>

            <?php if ($success): ?>
              <div class="alert alert-success"><?= $success ?></div>
            <?php elseif ($error): ?>
              <div class="alert alert-danger"><?= $error ?></div>
            <?php endif; ?>

            <form method="post">
              <!-- Service ID (doctor enters) -->
              <div class="mb-3 text-start">
                <label class="form-label">Service ID:</label>
                <input
                  type="number"
                  name="service"
                  value="<?= htmlspecialchars($service ?? '') ?>"
                  class="form-control"
                  required
                >
              </div>

              <!-- Appointment Date (doctor-picked; no hidden “date” input) -->
              <div class="mb-3 text-start">
                <label class="form-label">Appointment Date:</label>
                <input
                  type="date"
                  name="app_date"
                  value="<?= date('Y-m-d') ?>"
                  class="form-control"
                  required
                >
              </div>

              <!-- Comorbidity -->
              <div class="mb-3 text-start">
                <label class="form-label">Comorbidity:</label>
                <select name="comorbidity" class="form-control" required>
                  <option value="1">Asthma</option>
                  <option value="2">Diabetes</option>
                  <option value="3">Hypertension</option>
                  <option value="4">Heart Failure</option>
                </select>
              </div>

              <!-- Repeat interval -->
              <div class="mb-3 text-start">
                <label class="form-label">Repeat:</label>
                <select name="repeat" class="form-control" required>
                  <option value="once">Once</option>
                  <option value="daily">Daily</option>
                  <option value="monthly" selected>Monthly</option>
                  <option value="yearly">Yearly</option>
                </select>
              </div>

              <!-- client_id (hidden) -->
              <input
                type="hidden"
                name="client_id"
                value="<?= htmlspecialchars($code) ?>"
              >

              <button type="submit" class="btn btn-primary w-100">Save Appointment</button>
            </form>
          </fieldset>
        </div>
      </div>
    </div>
  </div>

  <!-- If you do want Bootstrap JS for the tabs, uncomment below:
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
  -->
</body>
</html>
