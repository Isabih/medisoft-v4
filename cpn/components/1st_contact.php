<?php
// This is the same file as the Health Info Form, with PHP prefetch
include_once '../../link.php';

$client_id = $_GET['client_id'] ?? null;
$age_gestation = "";

if ($client_id && $visit_date) {
    $stmt = $conn->prepare("SELECT age_gestation FROM cpns WHERE client_id = ? LIMIT 1");
    $stmt->bind_param("s", $client_id);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($row = $result->fetch_assoc()) {
        $age_gestation = $row['age_gestation'];
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Health Info Form</title>
  <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">
  <style>
    .feedback { margin-top: 10px; }
  </style>
</head>

<body>
<div class="container mt-4">
  <!-- Hidden for script usage -->
  <input type="hidden" id="client_id" value="<?= htmlspecialchars($client_id) ?>">
  <!-- <input type="hidden" id="visit_date" value="<?= htmlspecialchars($visit_date) ?>"> -->

  <form id="healthInfoForm">
    <section class="questions">
      <div class="row">
        <div class="col-md-4">
          <details open>
            <summary>
              <br>
              <!-- Prefilled and readonly -->
              <input type="text" class="form-control mb-2" id="age_gestation" name="age_gestation"
                     placeholder="Age Gestation" readonly value="<?= htmlspecialchars($age_gestation) ?>">

              <input type="text" class="form-control" id="muac" name="muac" placeholder="Insert MUAC" required><br>
            </summary>
          </details>
        </div>

        <div class="col-md-4">
          <details>
            <summary>
              <br>Risk factors<br>
              <textarea name="risk" id="risk" class="form-control" required></textarea>
            </summary>
          </details>
        </div>

        <div class="col-md-4">
          <details>
            <summary>
              Urinary infection<br>
              N <input type="radio" name="urinary" value="0" required>
              P <input type="radio" name="urinary" value="1"><br><br>

              Provision of folic acid<br>
              N <input type="radio" name="pofa" value="0" required>
              Y <input type="radio" name="pofa" value="1">
            </summary>
          </details>
        </div>
      </div>
    </section>

    <div id="feedback" class="feedback"></div>
  </form>
</div>

<script>
  document.addEventListener('change', function (e) {
    const form = document.getElementById('healthInfoForm');
    const formData = new FormData(form);
    const data = {};

    for (const [key, value] of formData.entries()) {
      data[key] = value;
    }

    // Include hidden client_id
    data.client_id = document.getElementById('client_id').value;

    fetch('http://localhost/hie/medisoft/app/api/cpn/save_obstrestic.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify(data)
    })
      .then(res => res.json())
      .then(response => {
        if (response.success) {
          showFeedback('✅ ' + response.message, 'success');
        } else {
          showFeedback('❌ ' + response.message, 'danger');
        }
      })
      .catch(error => {
        console.error('Saving failed:', error);
        showFeedback('❌ Error saving data.', 'danger');
      });
  });

  function showFeedback(message, type) {
    const el = document.getElementById('feedback');
    el.innerHTML = `<div class="alert alert-${type}">${message}</div>`;
  }
</script>
</body>
</html>
