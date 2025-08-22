<?php
require_once __DIR__ . '/../link2.php';
$db = new Database();
$conn = $db->connect();

// Fetch patients WITHOUT UPID (NO age filter)
$query1 = "SELECT p.*
    FROM patients p
    LEFT JOIN upid_patients u ON p.patient_id = u.patient_id
    WHERE u.patient_id IS NULL LIMIT 10
";
$patientsWithoutUPID = $conn->query($query1)->fetchAll(PDO::FETCH_ASSOC);

// Fetch patients WITH NIDA starting with 'TP' AND age > 18
$query2 = "SELECT * FROM patients WHERE TIMESTAMPDIFF(YEAR, age, CURDATE()) >= 18 AND nida LIKE 'TP%' ORDER BY age ASC LIMIT 10;
";
$patientsWithTPNIDA = $conn->query($query2)->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8">
  <title>Patient Management</title>
  <!-- <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet"> -->
</head>

<body class="p-4">

  <div class="container">
    <h3>🧾 Patients Without UPID</h3>

    <!-- Search box for no UPID -->

    <div class="mb-3">
      <input type="text" class="form-control" id="searchNoUpid" placeholder="Search patients without UPID...">
    </div>

    <table class="table table-bordered table-striped">
      <thead>
        <tr>
          <th>ID</th>
          <th>Name</th>
          <th>DOB</th>
          <th>NIDA</th>
          <th>Actions</th>
        </tr>
      </thead>
      <tbody id="tableNoUpid"></tbody>
    </table>


    <h3 class="mt-5">🧾 Patients With NIDA Starting With "TP" (Age ≥ 18)</h3>

    <!-- Search box for TP patients -->
    <div class="mb-3">
      <input type="text" class="form-control" id="searchWithTP" placeholder="Search TP-NIDA patients...">
    </div>

    <table class="table table-bordered table-striped">
      <thead>
        <tr>
          <th>ID</th>
          <th>Name</th>
          <th>DOB</th>
          <th>NIDA</th>
          <th>Actions</th>
        </tr>
      </thead>
      <tbody id="tableWithTP">
        <?php foreach ($patientsWithTPNIDA as $p): ?>
          <tr>
            <td><?= $p['patient_id'] ?></td>
            <td><?= htmlspecialchars($p['beneficiary']) ?></td>
            <td><?= $p['age'] ?? '' ?></td>
            <td><?= $p['nida'] ?></td>
            <td>
              <button class="btn btn-sm btn-primary" onclick='editPatient(<?= json_encode($p) ?>)'>Edit</button>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>

  <!-- Modal -->
  <div class="modal fade" id="patientModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg">
      <form id="patientForm" class="modal-content">
        <div class="modal-header">
          <h5 class="modal-title">Edit Patient Info</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>
        <div class="modal-body row">
          <input type="hidden" name="patient_id" id="patient_id">
          <div class="col-md-6 mb-3">
            <label>Name</label>
            <input type="text" class="form-control" name="beneficiary" id="beneficiary">
          </div>
          <div class="col-md-6 mb-3">
            <label>Date of Birth</label>
            <input type="date" class="form-control" name="age" id="age">
          </div>
          <div class="col-md-6 mb-3">
            <label>Sex</label>
            <select class="form-control" name="sex" id="sex">
              <option value="1">Male</option>
              <option value="2">Female</option>
            </select>
          </div>
          <div class="col-md-6 mb-3">
            <label>NIDA</label>
            <input type="text" class="form-control" name="nida" id="nida">
          </div>
          <div class="col-md-6 mb-3">
            <label>Phone</label>
            <input type="text" class="form-control" name="tel" id="tel">
          </div>
        </div>
        <div class="modal-footer">
          <button type="submit" class="btn btn-success">Save</button>
          <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
        </div>
      </form>
    </div>
  </div>

  <!-- Bootstrap + JS -->
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

  <script>
    function editPatient(data) {
      for (const key in data) {
        const el = document.getElementById(key);
        if (el) el.value = data[key];
      }
      new bootstrap.Modal(document.getElementById('patientModal')).show();
    }

    document.getElementById('patientForm').onsubmit = async function(e) {
      e.preventDefault();
      const formData = new FormData(this);
      const res = await fetch('http://localhost/hie/medisoft/kosora/update_patient.php', {
        method: 'POST',
        body: formData
      });
      const msg = await res.text();
      alert(msg);
      location.reload();
    };

    function generateUPID(patientID, nida) {
      // alert(nida + " : " + patientID);
      if (!patientID || !nida) {
        alert("❌ Missing patient ID or NIDA");
        return;
      }

      fetch(`http://localhost/hie/medisoft/kosora/generate_upid.php?patientID=${patientID}&nida=${nida}`)
        .then(res => res.text()) // first treat it as plain text
        .then(text => {
          console.log('Raw response:', text); // inspect what was returned

          let data;
          try {
            data = JSON.parse(text); // now try parsing
          } catch (e) {
            alert("❌ Failed to parse JSON: " + e.message);
            return;
          }
          console.log('Parsed data:', data); // inspect parsed data
          if (data.error) {
            alert("❌ " + data.error);
          } else {
            alert(`✅ UPID generated: ${data.upid}`);
          }
        })
        .catch(err => alert("❌ Request failed: " + err));

    }

    // Live search for both tables
    function liveSearch(inputId, tableId) {
      const input = document.getElementById(inputId);
      const table = document.getElementById(tableId);
      input.addEventListener('input', function() {
        const term = this.value.toLowerCase();
        const rows = table.getElementsByTagName('tr');
        for (let row of rows) {
          const text = row.innerText.toLowerCase();
          row.style.display = text.includes(term) ? '' : 'none';
        }
      });
    }

    function searchPatients(url, inputId, tableId) {
      const input = document.getElementById(inputId);
      const table = document.getElementById(tableId);

      input.addEventListener('input', function() {
        fetch(url + '?q=' + encodeURIComponent(this.value))
          .then(res => res.text())
          .then(html => {
            table.innerHTML = html;
          });
      });
    }

    // Initialize AJAX search
    searchPatients('http://localhost/hie/medisoft/kosora/search_no_upid.php', 'searchNoUpid', 'tableNoUpid');
    liveSearch('searchNoUpid', 'tableNoUpid');
    liveSearch('searchWithTP', 'tableWithTP');
  </script>
</body>

</html>