<?php
require_once __DIR__ . '/../../link2.php'; // adjust path as needed

$database = new Database();
$dbh = $database->connect();

$clientId = $_GET['client_id'] ?? null;
$today = date('Y-m-d');
$savedContacts = [];

if ($clientId) {
  $stmt = $dbh->prepare("SELECT contact, DATE(created_at) as date_saved FROM cpns_2 WHERE client_id = ?" );
  $stmt->execute([$clientId]);
  $results = $stmt->fetchAll(PDO::FETCH_ASSOC);

  foreach ($results as $row) {
    $savedContacts[$row['contact']] = $row['date_saved'];
  }
}
?>
<?php
require_once __DIR__ . '/../../link.php';

$client_id = $_GET['client_id'] ?? '';
// $age_gestation = "";
?>

<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8">
  <title>Health Info Form</title>
  <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">
  <style>
    .feedback {
      margin-top: 10px;
    }
     body {
        background-color: #f4f4f4;
        font-family: Arial, sans-serif;
        font-size: 1rem;
        color: #333;
        padding: 20px;
        height: 500px;
    }
  </style>
</head>

<body>
  <div class="container mt-4">
    <input type="hidden" id="client_id" value="<?= htmlspecialchars($client_id) ?>">

    <form id="healthInfoForm">
      <section class="questions">
        <div class="row">
          <div class="col-md-4">
            <details open>
              <summary>
                
                <div class="col-md-8">
                  <label for="contact" style="font-size: medium;font-weight:bold">Contact</label>
                  <select name="contact" id="contact" class="form-control">
                    <option value="">-- Select Contact --</option>
                    <?php
                    $contacts = ['1ere contact', '2eme contact', '3eme contact', '4eme contact', '5eme contact', '6eme contact', '7eme contact', '8eme contact'];

                    foreach ($contacts as $contact) {
                      $isDisabled = '';
                      if (isset($savedContacts[$contact]) && $savedContacts[$contact] !== $today) {
                        $isDisabled = 'disabled';
                      }
                      echo "<option value=\"$contact\" $isDisabled>$contact</option>";
                    }
                    ?>
                  </select>
                </div>
                <br>
                <div class="col-md-8">
                  <input type="text" class="form-control" id="muac" name="muac" placeholder="Insert MUAC" required>
                </div>
              </summary>
            </details>
          </div>

          <div class="col-md-4">
            <details>
              <summary>
                <!-- <label style="font-size: medium;font-weight:bold">Utrasound</label><br>
                <label style="font-size: small;font-weight:normal">N</label>
                <input type="radio" name="pofa" value="0" required>
                <label style="font-size: small;font-weight:normal">Y</label>
                <input type="radio" name="pofa" value="1"> -->
                <br>
                <label style="font-size: medium;font-weight:bold">Factors</label><br>
                <textarea name="risk" id="risk" class="form-control" required></textarea>
              </summary>
            </details>
          </div>

          <div class="col-md-4">
            <details>
              <summary>
                <label style="font-size: medium;font-weight:bold">Urinary infection</label><br>
                <label style="font-size: small;font-weight:normal" for="urinary">N</label>
                <input type="radio" name="urinary" value="0" required>
                <label style="font-size: small;font-weight:normal" for="urinary">P</label>
                <input type="radio" name="urinary" value="1"><br>

                <label style="font-size: medium;font-weight:bold">Provision of folic acid</label><br>
                <label style="font-size: small;font-weight:normal" for="pofa">N</label>
                <input type="radio" name="pofa" value="0" required>
                <label style="font-size: small;font-weight:normal" for="pofa">Y</label>
                <input type="radio" name="pofa" value="1">
              </summary>
            </details>
          </div>
        </div>
      </section>


      <div class="form-section mt-3">
        <center>
          <label for="historyTable" class="form-label" style="font-size: small; font-weight: bold;">
            Patient History</label>
        </center>

        <!-- patient history table -->
        <div style="max-height: 200px; overflow-y: auto;">
          <table id="historyTable" class="table table-bordered table-sm bg-white mb-0">
            <thead class="thead-light" style="position: sticky; top: 0; background-color: white; z-index: 1;">
              <tr style="font-size: small;">
                <th>Date</th>
                <th>Contact number</th>
                <th>Risk factor</th>
                <th>Provision of folic acid</th>
                <th>Urinary infection</th>
              </tr>
            </thead>
            <tbody></tbody>
          </table>
        </div>
      </div>


      <div id="feedback" class="feedback"></div>
    </form>
  </div>

  <script>
  document.addEventListener('DOMContentLoaded', function () {
    const clientId = document.getElementById('client_id').value;

    if (!clientId) {
      showFeedback('❌ No client selected. Please select a client first.', 'danger');
      disableFormInputs(true);
      return;
    }

    disableFormInputs(false);

    // Load recent data on page load
    fetchSavedData(clientId);
    fetchPatientHistory(clientId);

    // Auto-refresh history every 10 seconds
    setInterval(() => fetchPatientHistory(clientId), 10000);
  });

  // Detect changes and auto-save
  document.addEventListener('change', function (e) {
    const clientId = document.getElementById('client_id').value;
    if (!clientId) {
      showFeedback('❌ Cannot save: No client selected.', 'danger');
      return;
    }

    const form = document.getElementById('healthInfoForm');
    const formData = new FormData(form);
    const data = {};

    for (const [key, value] of formData.entries()) {
      data[key] = value;
    }
    data.client_id = clientId;

    fetch(base_url + 'app/api/cpn/save_obstrestic.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify(data)
    })
      .then(res => res.json())
      .then(response => {
        if (response.success) {
          showFeedback('✅ ' + response.message, 'success');
          fetchSavedData(clientId); // refresh visible form data
          fetchPatientHistory(clientId); // refresh table
        } else {
          showFeedback('❌ ' + response.message, 'danger');
        }
      })
      .catch(error => {
        console.error('Save Error:', error);
        showFeedback('❌ Failed to save data. Try again.', 'danger');
      });
  });

  function fetchSavedData(clientId) {
    fetch(base_url + `app/api/cpn/save_obstrestic.php?client_id=${clientId}`)
      .then(res => res.json())
      .then(data => {
        if (data && data.latest) {
          refillForm(data.latest);
        }
        if (data && Array.isArray(data.history)) {
          populateSavedDataHistory(data.history);
        }
      })
      .catch(err => console.error('Fetch saved data error:', err));
  }

  function fetchPatientHistory(clientId) {
    fetch(base_url + `app/api/cpn/cpn_2_handler.php?client_id=${clientId}`)
      .then(res => res.json())
      .then(data => {
        if (data.success && Array.isArray(data.history)) {
          populatePatientHistory(data.history);
        }
      })
      .catch(error => {
        console.error('Fetch patient history error:', error);
      });
  }

  function refillForm(data) {
    document.getElementById('contact').value = data.contact || '';
    document.getElementById('muac').value = data.muac || '';
    document.getElementById('risk').value = data.risk || '';

    if (data.urinary !== null) {
      const urinaryRadio = document.querySelector(`input[name="urinary"][value="${data.urinary}"]`);
      if (urinaryRadio) urinaryRadio.checked = true;
    }

    if (data.pofa !== null) {
      const pofaRadio = document.querySelector(`input[name="pofa"][value="${data.pofa}"]`);
      if (pofaRadio) pofaRadio.checked = true;
    }
  }

  function populateSavedDataHistory(history) {
    const tbody = document.querySelector('#historyTable tbody');
    tbody.innerHTML = '';
    history.forEach(row => {
      tbody.insertAdjacentHTML('beforeend', `
        <tr>
          <td>${row.date || ''}</td>
          <td>${row.contact || ''}</td>
          <td>${row.risk || ''}</td>
          <td>${row.pofa == 1 ? 'Yes' : 'No'}</td>
          <td>${row.urinary == 1 ? 'P' : 'N'}</td>
        </tr>
      `);
    });
  }

  function populatePatientHistory(history) {
    const tbody = document.querySelector('#historyTable tbody');
    tbody.innerHTML = '';
    history.forEach(row => {
      tbody.insertAdjacentHTML('beforeend', `
        <tr>
          <td>${row.created_at || ''}</td>
          <td>${row.contact || ''}</td>
          <td>${row.risk || ''}</td>
          <td>${row.pofa == 1 ? 'Yes' : 'No'}</td>
          <td>${row.urinary == 1 ? 'Positive' : 'Negative'}</td>
        </tr>
      `);
    });
  }

  function showFeedback(message, type) {
    const el = document.getElementById('feedback');
    el.innerHTML = `<div class="alert alert-${type}">${message}</div>`;
  }

  function disableFormInputs(disable) {
    const inputs = document.querySelectorAll('#healthInfoForm input, #healthInfoForm select, #healthInfoForm textarea');
    inputs.forEach(input => input.disabled = disable);
  }
</script>




</body>

</html>