<?php
require_once 'Database.php';

$db = new Database();
$conn = $db->connect();

$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        // Convert empty date/time fields to null to avoid PostgreSQL invalid datetime format errors
        $ruptured_membranes_date = !empty($_POST['ruptured_membranes_date']) ? $_POST['ruptured_membranes_date'] : null;
        $time_of_entry = !empty($_POST['time_of_entry']) ? $_POST['time_of_entry'] : null;
        $active_labour_date = !empty($_POST['active_labour_date']) ? $_POST['active_labour_date'] : null;

        $sql = "INSERT INTO labour_care_entries (
                    patient_id, ruptured_membranes_date, time_of_entry, labour_onset,
                    active_labour_date, gravida, para, live_children, abortions, stillbirths,
                    companions, pain_relief, oral_fluid, posture, baseline_fhr, fhr_accdec,
                    amniotic_fluid, fetal_position, assessment, plan, notes
                )
                VALUES (
                    :patient_id, :ruptured_membranes_date, :time_of_entry, :labour_onset,
                    :active_labour_date, :gravida, :para, :live_children, :abortions, :stillbirths,
                    :companions, :pain_relief, :oral_fluid, :posture, :baseline_fhr, :fhr_accdec,
                    :amniotic_fluid, :fetal_position, :assessment, :plan, :notes
                )";

        $stmt = $conn->prepare($sql);
        $stmt->execute([
            ':patient_id' => $_POST['patient_id'] ?? null,
            ':ruptured_membranes_date' => $ruptured_membranes_date,
            ':time_of_entry' => $time_of_entry,
            ':labour_onset' => $_POST['labour_onset'] ?? null,
            ':active_labour_date' => $active_labour_date,
            ':gravida' => $_POST['gravida'] ?? null,
            ':para' => $_POST['para'] ?? null,
            ':live_children' => $_POST['live_children'] ?? null,
            ':abortions' => $_POST['abortions'] ?? null,
            ':stillbirths' => $_POST['stillbirths'] ?? null,
            ':companions' => isset($_POST['companions']) ? 1 : 0,
            ':pain_relief' => isset($_POST['pain_relief']) ? 1 : 0,
            ':oral_fluid' => isset($_POST['oral_fluid']) ? 1 : 0,
            ':posture' => $_POST['posture'] ?? null,
            ':baseline_fhr' => $_POST['baseline_fhr'] ?? null,
            ':fhr_accdec' => $_POST['fhr_accdec'] ?? null,
            ':amniotic_fluid' => $_POST['amniotic_fluid'] ?? null,
            ':fetal_position' => $_POST['fetal_position'] ?? null,
            ':assessment' => $_POST['assessment'] ?? null,
            ':plan' => $_POST['plan'] ?? null,
            ':notes' => $_POST['notes'] ?? null
        ]);

        $message = "<div class='alert alert-success'>✅ Record inserted successfully!</div>";

    } catch (PDOException $e) {
        $message = "<div class='alert alert-danger'>❌ Error: " . htmlspecialchars($e->getMessage()) . "</div>";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Add Labour Care Entry</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
  <div class="container py-5">
    <div class="card shadow">
      <div class="card-header bg-primary text-white">
        <h4>Add Labour Care Entry</h4>
      </div>
      <div class="card-body">
        <?= $message ?>

        <form method="POST" class="row g-3">

          <div class="col-md-4">
            <label class="form-label">Patient ID</label>
            <input type="text" name="patient_id" class="form-control" required>
          </div>

          <div class="col-md-4">
            <label class="form-label">Ruptured Membranes Date</label>
            <input type="date" name="ruptured_membranes_date" class="form-control">
          </div>

          <div class="col-md-4">
            <label class="form-label">Time of Entry</label>
            <input type="time" name="time_of_entry" class="form-control">
          </div>

          <div class="col-md-6">
            <label class="form-label">Labour Onset</label>
            <input type="text" name="labour_onset" class="form-control">
          </div>

          <div class="col-md-6">
            <label class="form-label">Active Labour Date</label>
            <input type="date" name="active_labour_date" class="form-control">
          </div>

          <div class="col-md-3">
            <label class="form-label">Gravida</label>
            <input type="number" name="gravida" class="form-control">
          </div>

          <div class="col-md-3">
            <label class="form-label">Para</label>
            <input type="number" name="para" class="form-control">
          </div>

          <div class="col-md-3">
            <label class="form-label">Live Children</label>
            <input type="number" name="live_children" class="form-control">
          </div>

          <div class="col-md-3">
            <label class="form-label">Abortions</label>
            <input type="number" name="abortions" class="form-control">
          </div>

          <div class="col-md-4">
            <div class="form-check">
              <input class="form-check-input" type="checkbox" name="companions" id="companions">
              <label class="form-check-label" for="companions">Companions Present</label>
            </div>
            <div class="form-check">
              <input class="form-check-input" type="checkbox" name="pain_relief" id="pain_relief">
              <label class="form-check-label" for="pain_relief">Pain Relief</label>
            </div>
            <div class="form-check">
              <input class="form-check-input" type="checkbox" name="oral_fluid" id="oral_fluid">
              <label class="form-check-label" for="oral_fluid">Oral Fluid</label>
            </div>
          </div>

          <div class="col-12">
            <label class="form-label">Assessment</label>
            <textarea name="assessment" class="form-control"></textarea>
          </div>

          <div class="col-12">
            <label class="form-label">Plan</label>
            <textarea name="plan" class="form-control"></textarea>
          </div>

          <div class="col-12">
            <label class="form-label">Notes</label>
            <textarea name="notes" class="form-control"></textarea>
          </div>

          <div class="col-12 text-end">
            <button type="submit" class="btn btn-success px-4">Save Entry</button>
          </div>
        </form>
      </div>
    </div>
  </div>
</body>
</html>
