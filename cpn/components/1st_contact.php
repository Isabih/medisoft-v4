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
                  <label for="contact" style="font-size: medium;font-weight:bold">Conduct</label>
                  <select name="contact" id="contact" class="form-control">
                    <option value="">-- Select Contact --</option>
                    <?php
                    $contacts = ['1ere conduct', '2eme conduct', '3eme conduct', '4eme conduct', '5eme conduct', '6eme conduct', '7eme conduct', '8eme conduct'];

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
                <label style="font-size: small;font-weight:normal">N</label>
                <input type="radio" name="urinary" value="0" required>
                <label style="font-size: small;font-weight:normal">P</label>
                <input type="radio" name="urinary" value="1"><br>

                <label style="font-size: medium;font-weight:bold">Provision of folic acid</label><br>
                <label style="font-size: small;font-weight:normal">N</label>
                <input type="radio" name="pofa" value="0" required>
                <label style="font-size: small;font-weight:normal">Y</label>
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
    document.addEventListener('DOMContentLoaded', function() {
      const clientId = document.getElementById('client_id').value;
      if (clientId) {
        fetchSavedData(clientId); // From save_obstrestic.php
        fetchPatientHistory(clientId); // From cpns_2_handler.php
      }
    });

    document.addEventListener('change', function(e) {
      const form = document.getElementById('healthInfoForm');
      const formData = new FormData(form);
      const data = {};

      for (const [key, value] of formData.entries()) {
        data[key] = value;
      }

      data.client_id = document.getElementById('client_id').value;

      fetch('http://localhost/hie/medisoft/app/api/cpn/save_obstrestic.php', {
  method: 'POST',
  headers: { 'Content-Type': 'application/json' },
  body: JSON.stringify(data)
})
.then(res => res.json())
.then(response => {
  console.log(response); // Log the entire response object
  if (response.success) {
    showFeedback('✅ ' + response.message, 'success');
  } else {
    showFeedback('❌ ' + response.message, 'danger');
  }
})
.catch(error => {
  console.error('Error during data save:', error);
  showFeedback('❌ An error occurred while saving data. Please try again later.', 'danger');
});

    });

    function fetchSavedData(clientId) {
      fetch(`http://localhost/hie/medisoft/app/api/cpn/save_obstrestic.php?client_id=${clientId}`)
        .then(res => res.json())
        .then(data => {
          if (data && data.latest) {
            refillForm(data.latest);
          }
          // NOTE: This one loads from save_obstrestic.php
          if (data && data.history && Array.isArray(data.history)) {
            populateSavedDataHistory(data.history); // Renamed to avoid clash
          }
        })
        .catch(err => console.error('Error fetching data:', err));
    }

    function refillForm(data) {
      document.getElementById('contact').value = data.contact || '';
      document.getElementById('muac').value = data.muac || '';
      document.getElementById('risk').value = data.risk || '';

      if (data.urinary !== null) {
        const radio = document.querySelector(`input[name="urinary"][value="${data.urinary}"]`);
        if (radio) radio.checked = true;
      }

      if (data.pofa !== null) {
        const radio = document.querySelector(`input[name="pofa"][value="${data.pofa}"]`);
        if (radio) radio.checked = true;
      }
    }

    // ✅ From save_obstrestic.php history (uses date)
    function populateSavedDataHistory(history) {
      const tbody = document.querySelector('#historyTable tbody');
      tbody.innerHTML = '';

      history.forEach(row => {
        const tr = document.createElement('tr');
        tr.innerHTML = `
        <td>${row.date || ''}</td>
        <td>${row.contact || ''}</td>
        <td>${row.risk || ''}</td>
        <td>${row.pofa == 1 ? 'Yes' : 'No'}</td>
        <td>${row.urinary == 1 ? 'P' : 'N'}</td>
      `;
        tbody.appendChild(tr);
      });
    }

    // Fetch history from cpns_2
    function fetchPatientHistory(clientId) {
      fetch(`http://localhost/hie/medisoft/app/api/cpn/cpn_2_handler.php?client_id=${clientId}`)
        .then(res => res.json())
        .then(data => {
          if (data.success && Array.isArray(data.history)) {
            populatePatientHistory(data.history);
          }
        })
        .catch(error => {
          console.error('Error loading patient history:', error);
        });
    }

    // Populate history from cpns_2 (uses created_at)
    function populatePatientHistory(history) {
      const tbody = document.querySelector('#historyTable tbody');
      tbody.innerHTML = '';

      history.forEach(row => {
        const tr = document.createElement('tr');
        tr.innerHTML = `
        <td>${row.created_at || ''}</td>
        <td>${row.contact || ''}</td>
        <td>${row.risk || ''}</td>
        <td>${row.pofa == 1 ? 'Yes' : 'No'}</td>
        <td>${row.urinary == 1 ? 'Positive' : 'Negative'}</td>
      `;
        tbody.appendChild(tr);
      });
    }

    function showFeedback(message, type) {
      const el = document.getElementById('feedback');
      el.innerHTML = `<div class="alert alert-${type}">${message}</div>`;
    }
  </script>


</body>

</html>