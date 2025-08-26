<?php
require_once __DIR__ . '/../../link2.php'; // adjust path as needed

$database = new Database();
$dbh = $database->connect();

$clientId = $_GET['client_id'] ?? null;
$today = date('Y-m-d');
$savedContacts = [];

if ($clientId) {
  $stmt = $dbh->prepare("SELECT contact, DATE(created_at) as date_saved FROM cpns_2 WHERE client_id = ?");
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
document.addEventListener('DOMContentLoaded', function () {
  const form = document.getElementById('healthInfoForm');
  const feedback = document.getElementById('feedback');
  const historyTableBody = document.querySelector('#historyTable tbody');
  const urlParams = new URLSearchParams(window.location.search);
  const clientId = urlParams.get('client_id');
  const today = new Date().toISOString().split('T')[0]; // Format YYYY-MM-DD

  // Helper function: show feedback message
  function showFeedback(message, isSuccess = false) {
    feedback.innerText = message;
    feedback.style.color = isSuccess ? 'green' : 'red';
  }

  // Check if client_id exists
  if (!clientId) {
    showFeedback('❌ No client selected. Add ?client_id=123 to URL to proceed.');
    form.querySelectorAll('input, select, textarea').forEach(el => el.disabled = true);
    return;
  }

  // Fetch and populate history table
  async function loadHistory() {
    try {
      const res = await fetch(`http://localhost/hie/medisoft/app/api/cpn/cpns_2_handler.php?client_id=${clientId}`);
      const data = await res.json();

      historyTableBody.innerHTML = '';
      if (data.length === 0) {
        historyTableBody.innerHTML = `<tr><td colspan="5" class="text-center text-muted">No history available</td></tr>`;
        return;
      }

      data.forEach(row => {
        const tr = document.createElement('tr');
        tr.innerHTML = `
          <td>${row.created_at}</td>
          <td>${row.contact}</td>
          <td>${row.risk}</td>
          <td>${row.pofa}</td>
          <td>${row.urinary}</td>
        `;
        historyTableBody.appendChild(tr);
      });
    } catch (error) {
      console.error('Error loading history:', error);
      showFeedback('❌ Failed to load history. Please try again.');
    }
  }

  // Save form data to server
  async function saveData(formData) {
    formData.append('client_id', clientId);
    formData.append('date', today);

    try {
      const res = await fetch('http://localhost/hie/medisoft/app/api/cpn/save_obstrestic.php', {
        method: 'POST',
        body: formData
      });

      const result = await res.json();

      if (result.success) {
        showFeedback(result.message, true);
        loadHistory();
      } else {
        showFeedback(`❌ ${result.message}`);
      }
    } catch (error) {
      console.error('Error saving data:', error);
      showFeedback('❌ Error saving data. Check server logs.');
    }
  }

  // Validate form before saving
  function validateForm() {
    const contact = document.getElementById('contact').value;
    const muac = document.getElementById('muac').value.trim();
    const risk = document.getElementById('risk').value.trim();
    const urinary = form.querySelector('input[name="urinary"]:checked');
    const pofa = form.querySelector('input[name="pofa"]:checked');

    if (!contact || !muac || !risk || !urinary || !pofa) {
      showFeedback('❌ Please fill in all fields before saving.');
      return false;
    }
    return true;
  }

  // Auto-save on change
  form.addEventListener('change', function () {
    if (validateForm()) {
      const formData = new FormData(form);
      saveData(formData);
    }
  });

  // Manual submit (optional)
  form.addEventListener('submit', function (e) {
    e.preventDefault();
    if (validateForm()) {
      const formData = new FormData(form);
      saveData(formData);
    }
  });

  // Load initial history
  loadHistory();
});
</script>



</body>

</html>