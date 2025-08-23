<?php
require_once '../link2.php';
$database = new Database();
$conn     = $database->connect();
error_reporting(E_ALL);
$year = date('Y');

$success = '';
$error   = '';

$isAjax = !empty($_SERVER['HTTP_X_REQUESTED_WITH']) &&
  strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest';

$isAjax = !empty($_SERVER['HTTP_X_REQUESTED_WITH']) &&
          strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest';

function getAppointmentsByYear($client_id, $year) {
  require_once '../link2.php';
  $database = new Database();
  $conn     = $database->connect();

  $sql = "SELECT app_date,service,status FROM appointement WHERE client_id = :client_id AND app_date <= :year_end AND deleted = 0";

  $stmt = $conn->prepare($sql);
  $stmt->execute([
    ':client_id' => $client_id,
    ':year_end'  => $year . '-12-31'
  ]);




  return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// Handle form submission (same code but no full page refresh if AJAX)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $client_id   = $_POST['client_id'];
  $app_date    = $_POST['app_date'];
  $service     = $_POST['service'];
  $diagnosis = $_POST['diagnosis'];

  $sql = " INSERT INTO appointement( client_id, app_date, service, diagnosis, status, deleted, deleted_at )
    VALUES( :client_id, :app_date, :service, :diagnosis, 1, 0, now() )
  ";

  $stmt = $conn->prepare($sql);
  try {
    $stmt->execute([
      ':client_id'   => $client_id,
      ':app_date'    => $app_date,
      ':service'     => $service,
      ':diagnosis' => $diagnosis
    ]);
    $success = "Appointment saved successfully!";
  } catch (PDOException $e) {
    $error = "Error: " . $e->getMessage();
  }
}

$appointments = getAppointmentsByYear($code, $year);

$appointmentsByDate = [];

foreach ($appointments as $appt) {
  $dateString = $appt['app_date'];
  $appointmentsByDate[$dateString] = $appt;
}

function getStatusClass($appt, $date)
{
  return match ((int)$appt['status']) {
    0 => 'bg-secondary text-white',
    1 => 'bg-success text-white',
    2 => 'bg-warning text-dark',
    3 => 'bg-danger text-white',
    default => ''
  };
}

function renderMonth($year, $month, $appointmentsByDate)
{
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

  for ($i = 0; $i < $firstDayOfWeek; $i++) {
    echo "<td></td>";
  }

  for ($day = 1; $day <= $daysInMonth; $day++) {
    $currDate = sprintf("%04d-%02d-%02d", $year, $month, $day);
    $content  = $day;
    $class    = "";

    if (isset($appointmentsByDate[$currDate])) {
      $appt  = $appointmentsByDate[$currDate];
      $class = getStatusClass($appt, $currDate);
      $content .= "*";
    }

    echo "<td class='{$class}'>{$content}</td>";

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

if (!$isAjax):
?>
  <!DOCTYPE html>
  <html lang="en">

  <head>
    <meta charset="UTF-8">
    <title>Client Appointments Calendar &ndash; <?= $year ?></title>
    <!-- <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet"> -->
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
            role="tab">
            <b><?= strtoupper(htmlspecialchars($name))??'No Patient'; ?></b>'s Appointment
          </button>
        </li>
        <li class="nav-item" role="presentation">
          <button
            class="nav-link"
            id="set-tab"
            data-bs-toggle="tab"
            data-bs-target="#set"
            type="button"
            role="tab">
            Set Appointment
          </button>
        </li>
      </ul>

      <div class="tab-content" id="appointmentTabsContent">
      <?php endif; ?>
      <!-- ── 6) Patient Appointments Calendar ── -->
      <div class="tab-pane fade <?= $isAjax ? 'show active' : 'show active' ?>" id="patient" role="tabpanel">
        <?php
        $missedCount   = 0;
        $upcomingCount = 0;
        $today = new DateTime();
        foreach ($appointmentsByDate as $dateString => $appt) {
          $d = new DateTime($dateString);
          if ($d < $today) {
            $missedCount++;
          } else {
            $upcomingCount++;
          }
        }
        ?>
        <div class="text-center m-4 d-flex justify-content-center">
          <div class="bg-danger text-white fs-6 mx-3 p-2">Missed: <?= $missedCount ?></div>
          <div class="bg-secondary text-white fs-6 p-2">Left: <?= $upcomingCount ?></div>
        </div>

        <div class="row">
          <?php
          for ($m = 1; $m <= 12; $m++) {
            renderMonth($year, $m, $appointmentsByDate);
          }
          ?>
        </div>
      </div>

      <!-- ── 7) Set Appointment Form ── -->
      <div class="tab-pane fade" id="set" role="tabpanel">
        <div class="text-center p-5">
          <fieldset class="row col-md-4 border p-3 mx-auto" style="  background: linear-gradient(135deg, #e0f7fa 0%, #b2ebf2 100%);
  border: 2px solid #00bcd4 !important;
  border-radius: 12px;
  box-shadow: 0 8px 25px rgba(0, 188, 212, 0.15);
  margin-top: 30px;
  position: relative;
  overflow: hidden;
  width: 1000px;
">
            <!-- Decorative top border -->
            <div style="
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    height: 4px;
    background: linear-gradient(90deg, #00bcd4, #26c6da, #4dd0e1);
  "></div>

            <legend class="h5 mb-3" style="
    color: #006064;
    font-weight: 700;
    text-align: center;
    font-size: 18px;
    margin-bottom: 20px !important;
    padding: 10px 20px;
    background: rgba(255, 255, 255, 0.9);
    border-radius: 8px;
    border: 1px solid #4dd0e1;
    box-shadow: 0 2px 8px rgba(0, 188, 212, 0.1);
  ">
              Set Appointment for
              <b style="color: #00838f; font-size: 16px;"><?= strtoupper(htmlspecialchars($name))??'No Patient'; ?></b>
            </legend>

            <?php if (!$isAjax): ?>
              <?php if ($success): ?>
                <div class="alert alert-success" style="
        background: linear-gradient(135deg, #e8f5e8 0%, #c8e6c9 100%);
        border: 1px solid #4caf50;
        border-radius: 8px;
        color: #2e7d32;
        padding: 12px 16px;
        margin-bottom: 20px;
        font-weight: 500;
        box-shadow: 0 2px 8px rgba(76, 175, 80, 0.1);
      "><?= $success ?></div>
              <?php elseif ($error): ?>
                <div class="alert alert-danger" style="
        background: linear-gradient(135deg, #ffebee 0%, #ffcdd2 100%);
        border: 1px solid #f44336;
        border-radius: 8px;
        color: #c62828;
        padding: 12px 16px;
        margin-bottom: 20px;
        font-weight: 500;
        box-shadow: 0 2px 8px rgba(244, 67, 54, 0.1);
      "><?= $error ?></div>
              <?php endif; ?>
            <?php endif; ?>

            <form method="post">
              <input
                type="hidden"
                name="service"
                value="<?= htmlspecialchars($service ?? '') ?>">

              <div class="mb-3 text-start" style="margin-bottom: 25px;">
                <label class="form-label" style="
        color: #00695c;
        font-weight: 600;
        font-size: 14px;
        margin-bottom: 8px;
        display: block;
        text-transform: uppercase;
        letter-spacing: 0.5px;
      "> Appointment Date:</label>
                <input
                  type="date"
                  name="app_date"
                  value="<?= date('Y-m-d') ?>"
                  class="form-control"
                  required
                  style="
          width: 100%;
          padding: 12px 16px;
          border: 2px solid #b2dfdb;
          border-radius: 8px;
          font-size: 15px;
          background: rgba(255, 255, 255, 0.9);
          color: #00695c;
          transition: all 0.3s ease;
          box-shadow: 0 2px 4px rgba(0, 150, 136, 0.08);
        "
                  onFocus="this.style.borderColor='#00bcd4'; this.style.background='#ffffff'; this.style.boxShadow='0 0 0 3px rgba(0, 188, 212, 0.1)'; this.style.transform='translateY(-1px)'"
                  onBlur="this.style.borderColor='#b2dfdb'; this.style.background='rgba(255, 255, 255, 0.9)'; this.style.boxShadow='0 2px 4px rgba(0, 150, 136, 0.08)'; this.style.transform='translateY(0)'">
              </div>

              <div class="mb-3 text-start" style="margin-bottom: 25px;">
                <label class="form-label" style="
        color: #00695c;
        font-weight: 600;
        font-size: 14px;
        margin-bottom: 8px;
        display: block;
        text-transform: uppercase;
        letter-spacing: 0.5px;
      "> Diagnostic:</label>
                <select
                  name="diagnosis"
                  class="form-control"
                  required
                  style="
          width: 100%;
          border: 2px solid #b2dfdb;
          border-radius: 8px;
          font-size: 15px;
          background: rgba(255, 255, 255, 0.9);
          color: #00695c;
          cursor: pointer;
          transition: all 0.3s ease;
          box-shadow: 0 2px 4px rgba(0, 150, 136, 0.08);
          appearance: none;
          background-repeat: no-repeat;
          background-position: right 12px center;
          background-size: 12px;
          padding-right: 40px;
        "
                  onFocus="this.style.borderColor='#00bcd4'; this.style.background='#ffffff'; this.style.boxShadow='0 0 0 3px rgba(0, 188, 212, 0.1)'; this.style.transform='translateY(-1px)'"
                  onBlur="this.style.borderColor='#b2dfdb'; this.style.background='rgba(255, 255, 255, 0.9)'; this.style.boxShadow='0 2px 4px rgba(0, 150, 136, 0.08)'; this.style.transform='translateY(0)'">
                  <option value="" style="color: #757575;">Select a condition...</option>
                  <option value="1">Asthma</option>
                  <option value="2">Diabetes</option>
                  <option value="3">Heart Failure</option>
                  <option value="4">Hypertension</option>
                </select>
              </div>

              <input
                type="hidden"
                name="client_id"
                value="<?= htmlspecialchars($code) ?>">

              <button
                type="submit"
                class="btn btn-primary w-100"
                style="
        width: 100%;
        padding: 14px 20px;
        border: none;
        border-radius: 8px;
        background: linear-gradient(135deg, #00bcd4 0%, #0097a7 100%);
        color: white;
        font-size: 16px;
        font-weight: 600;
        text-transform: uppercase;
        letter-spacing: 1px;
        cursor: pointer;
        transition: all 0.3s ease;
        box-shadow: 0 4px 15px rgba(0, 188, 212, 0.3);
        position: relative;
        overflow: hidden;
      "
                onMouseOver="
        this.style.transform='translateY(-2px)';
        this.style.boxShadow='0 6px 20px rgba(0, 188, 212, 0.4)';
        this.style.background='linear-gradient(135deg, #26c6da 0%, #00acc1 100%)';
      "
                onMouseOut="
        this.style.transform='translateY(0)';
        this.style.boxShadow='0 4px 15px rgba(0, 188, 212, 0.3)';
        this.style.background='linear-gradient(135deg, #00bcd4 0%, #0097a7 100%)';
      "
                onMouseDown="this.style.transform='translateY(-1px)'"
                onMouseUp="this.style.transform='translateY(-2px)'">
                Save Appointment
              </button>
            </form>
          </fieldset>
        </div>
      </div>
      <?php if (!$isAjax): ?>
      </div> <!-- tab-content -->
    </div> <!-- container-fluid -->

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>

    <script>
      document.addEventListener('DOMContentLoaded', () => {
        const form = document.querySelector('#set form');
        const successDiv = document.createElement('div');
        const errorDiv = document.createElement('div');
        successDiv.className = 'alert alert-success';
        errorDiv.className = 'alert alert-danger';

        form.addEventListener('submit', async (e) => {
          e.preventDefault();

          // Clear previous messages
          successDiv.textContent = '';
          errorDiv.textContent = '';
          form.prepend(successDiv);
          form.prepend(errorDiv);

          const formData = new FormData(form);

          try {
            const response = await fetch(window.location.href, {
              method: 'POST',
              body: formData,
              headers: {
                'X-Requested-With': 'XMLHttpRequest'
              }
            });

            if (response.ok) {
              successDiv.textContent = 'Appointment saved successfully!';
              errorDiv.textContent = '';

              // Fetch updated calendar HTML
              const calendarResponse = await fetch(window.location.href, {
                headers: {
                  'X-Requested-With': 'XMLHttpRequest'
                }
              });
              const html = await calendarResponse.text();

              const parser = new DOMParser();
              const doc = parser.parseFromString(html, 'text/html');
              const newPatientTabContent = doc.querySelector('#patient').innerHTML;
              document.querySelector('#patient').innerHTML = newPatientTabContent;

              // Switch to Appointments tab
              const appointmentTabTrigger = document.querySelector('#patient-tab');
              if (appointmentTabTrigger) {
                const tab = new bootstrap.Tab(appointmentTabTrigger);
                tab.show();
              }

              form.reset();
            } else {
              errorDiv.textContent = 'Failed to save appointment. Try again.';
              successDiv.textContent = '';
            }
          } catch (err) {
            errorDiv.textContent = 'Network error: ' + err.message;
            successDiv.textContent = '';
          }
        });
      });
    </script>

  </body>

  </html>
<?php endif; ?>
