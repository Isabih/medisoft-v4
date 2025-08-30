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
    .feedback { margin-top: 10px; }
  </style>
</head>

<body>
  <div class="container mt-4">
    <!-- Hidden input to safely store client_id from PHP -->
    <input type="hidden" id="client_id" value="<?= htmlspecialchars($client_id ?? '') ?>">

    <form id="healthInfoForm">
      <section class="questions">
        <div class="row">
          <!-- Conduct and MUAC -->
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
                        echo "<option value=\"$contact\">$contact</option>";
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

          <!-- Risk Factors -->
          <div class="col-md-4">
            <details>
              <summary>
                <br>
                <label style="font-size: medium;font-weight:bold">Factors</label><br>
                <textarea name="risk" id="risk" class="form-control" required></textarea>
              </summary>
            </details>
          </div>

          <!-- Urinary & POFA -->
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

      <!-- Patient History Table -->
      <div class="form-section mt-3">
        <center>
          <label for="historyTable" class="form-label" style="font-size: small; font-weight: bold;">Patient History</label>
        </center>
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
    document.addEventListener("DOMContentLoaded", function () {
      const form = document.getElementById("healthInfoForm");
      const feedback = document.getElementById("feedback");
      const historyTableBody = document.querySelector("#historyTable tbody");

      const urlParams = new URLSearchParams(window.location.search);
      const hiddenClientIdEl = document.getElementById("client_id");

      // Prefer URL param, fall back to hidden input
      const clientId =
        urlParams.get("client_id")?.trim() ||
        (hiddenClientIdEl ? hiddenClientIdEl.value.trim() : "");

      // Prefer URL date, fall back to today (YYYY-MM-DD)
      const currentDate =
        urlParams.get("date")?.trim() ||
        new Date().toISOString().slice(0, 10);

      // Disable form if no client_id (date is safely defaulted)
      if (!clientId) {
        feedback.innerHTML = `<div class="alert alert-danger">❌ Missing client ID.</div>`;
        form.querySelectorAll("input, select, textarea").forEach(el => el.disabled = true);
        return;
      }

      // Load patient history
      function loadHistory() {
        // IMPORTANT: your uploaded file is "cpn_2_handler.php" (no "s")
        fetch(`http://localhost/hie/medisoft/app/api/cpn/cpn_2_handler.php?client_id=${encodeURIComponent(clientId)}`)
          .then(response => response.json())
          .then(data => {
            historyTableBody.innerHTML = "";

            if (!data || data.length === 0) {
              historyTableBody.innerHTML =
                `<tr><td colspan="5" class="text-center text-muted">No history found.</td></tr>`;
              return;
            }

            data.forEach(row => {
              historyTableBody.insertAdjacentHTML("beforeend", `
                <tr>
                  <td>${row.date || "-"}</td>
                  <td>${row.contact || "-"}</td>
                  <td>${row.risk || "-"}</td>
                  <td>${row.pofa == 1 ? "Yes" : "No"}</td>
                  <td>${row.urinary == 1 ? "Positive" : "Negative"}</td>
                </tr>
              `);
            });
          })
          .catch(err => {
            historyTableBody.innerHTML = `
              <tr><td colspan="5" class="text-danger text-center">Error loading history.</td></tr>`;
            console.error("Error fetching history:", err);
          });
      }

      // Initial history load
      loadHistory();

      // Handle form submission (Insert or Update)
      form.addEventListener("submit", function (e) {
        e.preventDefault();

        const formData = new FormData(form);
        formData.append("client_id", clientId);
        formData.append("date", currentDate);

        fetch("http://localhost/hie/medisoft/app/api/cpn/save_obstrestic.php", {
          method: "POST",
          body: formData,
          // Accept JSON so PHP returns proper JSON
          headers: { "Accept": "application/json" }
        })
          .then(response => response.json())
          .then(result => {
            if (result && result.success) {
              feedback.innerHTML = `<div class="alert alert-success">✅ ${result.message}</div>`;
              loadHistory();
              form.reset();
            } else {
              const msg = (result && result.message) ? result.message : "Save failed.";
              feedback.innerHTML = `<div class="alert alert-warning">⚠️ ${msg}</div>`;
            }
          })
          .catch(error => {
            feedback.innerHTML = `<div class="alert alert-danger">❌ Failed to save data.</div>`;
            console.error("Save error:", error);
          });
      });
    });
  </script>
</body>
</html>
