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


<div class="container">
  <div id="upidPhotoWrap" class="d-none my-3 text-center">
    <div class="d-inline-block p-3 border rounded bg-white shadow-sm">
      <img id="upidPhoto" alt="Citizen photo" class="rounded border"
           style="width: 180px; height: 230px; object-fit: cover; background: #eee; display: block;">
      <div id="upidPhotoCaption" class="small text-muted mt-2">Citizen photo (National ID Registry)</div>
    </div>
  </div>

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
            <button type="button" class="btn btn-sm btn-outline-secondary" onclick='showClientPhoto(<?= json_encode($p['nida'] ?? '') ?>, "")'>Photo</button>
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
    const res = await fetch(base_url + 'kosora/update_patient.php', {
      method: 'POST',
      body: formData
    });
    const msg = await res.text();
    alert(msg);
    location.reload();
  };

  function renderUpidPhoto(rawPhoto, caption) {
    const wrap = document.getElementById('upidPhotoWrap');
    const img = document.getElementById('upidPhoto');
    const cap = document.getElementById('upidPhotoCaption');
    if (!wrap || !img) return;
    const photo = String(rawPhoto || '').trim();
    if (!photo) {
      wrap.classList.add('d-none');
      img.removeAttribute('src');
      return;
    }
    img.src = photo.startsWith('data:') ? photo : ('data:image/jpeg;base64,' + photo);
    if (cap) cap.textContent = caption || 'Citizen photo (National ID Registry)';
    wrap.classList.remove('d-none');
    wrap.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
  }

  function showClientPhoto(nida, upid) {
    const rawNida = String(nida || '').trim();
    const nidDigits = rawNida.replace(/\D/g, '');
    const upi = String(upid || '').trim();
    let documentType = '';
    let documentNumber = '';
    if (nidDigits.length === 16 && !rawNida.toUpperCase().startsWith('TP')) {
      documentType = 'NID';
      documentNumber = nidDigits;
    } else if (upi && !upi.toUpperCase().startsWith('TP') && upi.length >= 8) {
      documentType = 'UPI';
      documentNumber = upi;
    } else {
      alert('No National ID or UPID available to load this client photo.');
      return;
    }

    fetch(base_url + 'app/views/forms/fetch_citizen.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ documentType, documentNumber })
    })
      .then(res => res.json())
      .then(json => {
        let photo = '';
        if (typeof json.photo === 'string') photo = json.photo;
        else if (json.data && typeof json.data.photo === 'string') photo = json.data.photo;
        else if (json.data && json.data.photo && json.data.photo[0] && json.data.photo[0].data) {
          photo = json.data.photo[0].data;
        }
        if (json.status === 'ok' && photo) {
          renderUpidPhoto(photo);
        } else {
          renderUpidPhoto('');
          alert(json.message || 'No photo found for this client.');
        }
      })
      .catch(() => alert('Failed to load citizen photo.'));
  }

  function generateUPID(patientID, nida) {
    // alert(nida + " : " + patientID);
    if (!patientID || !nida) {
      alert("❌ Missing patient ID or NIDA");
      return;
    }

    fetch(base_url + `kosora/generate_upid.php?patientID=${patientID}&nida=${nida}`)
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
        if (data.photo) {
          renderUpidPhoto(data.photo, data.upid ? ('UPID: ' + data.upid) : 'Citizen photo (National ID Registry)');
        } else {
          showClientPhoto(nida, '');
        }
        if (data.error) {
          alert("❌ " + data.error + (data.upid ? ('\nUPID: ' + data.upid) : ''));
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
  searchPatients(base_url + 'kosora/search_no_upid.php', 'searchNoUpid', 'tableNoUpid');
  liveSearch('searchNoUpid', 'tableNoUpid');
  liveSearch('searchWithTP', 'tableWithTP');
</script>