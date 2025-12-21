<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8">
  <title>Vital Signs</title>

  <!-- Bootstrap 5 -->
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">

  <style>
    body {
      background: #f5f6f8;
    }

    .vital-card {
      border-radius: 16px;
      box-shadow: 0 4px 10px rgba(0, 0, 0, .05);
      margin-bottom: 15px;
    }

    .badge-normal {
      background: #28a745;
    }

    .badge-warning {
      background: #dc3545;
    }

    .latest-vital {
      border-left: 6px solid #0d6efd;
      background: #f0f6ff;
    }
  </style>
</head>

<body>

  <div class="container py-4">

    <h4 class="mb-4">Vital Signs</h4>

    <!-- ================= FORM ================= -->
    <div class="card mb-4">
      <div class="card-header fw-bold">Add Vital Sign</div>
      <div class="card-body">

        <form id="vitalForm">

          <!-- Patient -->
          <div class="row mb-3">
            <div class="col-md-3">
              <label class="form-label">Patient ID</label>
              <input type="number" id="patient_id" class="form-control" required>
            </div>

            <div class="col-md-4">
              <label class="form-label">Beneficiary</label>
              <input type="text" id="beneficiary" class="form-control" readonly>
            </div>
          </div>

          <!-- Vital Fields -->
          <fieldset id="vitalFields" disabled>

            <div class="row mb-3">
              <div class="col-md-6">
                <label class="form-label">Vital Name</label>
                <select id="vital_name" class="form-control" required>
                  <option value="">-- Select --</option>
                  <option>Blood Pressure</option>
                  <option>Heart Rate</option>
                  <option>Respiration Rate</option>
                  <option>Temperature</option>
                </select>
              </div>

              <div class="col-md-6">
                <label class="form-label">Vital Value</label>
                <input type="text" id="vital_value" class="form-control" required>
              </div>
            </div>

            <div class="row mb-3">
              <div class="col-md-6">
                <label class="form-label">Measurement Time</label>
                <input type="datetime-local" id="measurement_time" class="form-control" required>
              </div>

              <div class="col-md-6">
                <label class="form-label">Status</label>
                <input type="text" id="status_text" class="form-control" readonly>
                <input type="hidden" id="status">
              </div>
            </div>

            <button class="btn btn-primary">Save Vital</button>

          </fieldset>
        </form>

      </div>
    </div>

    <!-- ================= VITALS ================= -->
    <h5 class="mb-3">Recorded Vitals</h5>

    <div id="vitalLoader" class="text-center my-3 d-none">
      <div class="spinner-border text-primary"></div>
      <p class="mt-2 text-muted">Loading vitals...</p>
    </div>

    <div id="vitalCards"></div>

  </div>

  <!-- Bootstrap -->
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>

  <script>
    const API_GET = "https://medisoft.rw/app/api/zakhealth/display_vital_sign_online.php?patient_id=";
    const API_INSERT = "https://medisoft.rw/vitals/vital_sign_insert.php";

    let typingTimer;

    /* ================= PATIENT LOOKUP ================= */
    document.getElementById("patient_id").addEventListener("input", function() {
      clearTimeout(typingTimer);
      const pid = this.value;

      if (pid.length < 3) {
        resetPatient();
        return;
      }

      typingTimer = setTimeout(() => fetchPatient(pid), 500);
    });

    function fetchPatient(pid) {
      fetch(API_GET + pid)
        .then(res => res.json())
        .then(data => {
          if (data.status !== "success") {
            resetPatient();
            return;
          }

          beneficiary.value = data.data.length > 0 ?
            data.data[0].beneficiary || "" :
            "";

          vitalFields.disabled = false;
          loadVitals(pid);
        })
        .catch(resetPatient);
    }

    function resetPatient() {
      beneficiary.value = "";
      vitalFields.disabled = true;
      document.getElementById("vitalCards").innerHTML = "";
    }

    /* ================= AUTO STATUS ================= */
    vital_name.addEventListener("change", autoStatus);
    vital_value.addEventListener("input", autoStatus);

    function autoStatus() {
      let s = 1;
      let t = "NORMAL";

      const v = vital_name.value;
      const val = parseFloat(vital_value.value);

      if (v === "Heart Rate" && val > 100) s = 2;
      if (v === "Temperature" && val >= 38) s = 2;
      if (v === "Respiration Rate" && val > 20) s = 2;

      if (s === 2) t = "NEEDS ATTENTION";

      status.value = s;
      status_text.value = t;
    }

    /* ================= INSERT ================= */
    vitalForm.addEventListener("submit", function(e) {
      e.preventDefault();

      const payload = {
        patient_id: patient_id.value,
        vital_name: vital_name.value,
        vital_value: vital_value.value,
        measurement_time: measurement_time.value.replace("T", " "),
        beneficiary: beneficiary.value,
        status: status.value
      };

      fetch(API_INSERT, {
          method: "POST",
          headers: {
            "Content-Type": "application/json",
            "Authorization": "Basic emFraGVhbHRoOlpha2hlYWx0aF8yMDI2"
          },
          body: JSON.stringify(payload)
        })
        .then(res => res.json())
        .then(r => {
          if (r.status === "success") {
            vitalForm.reset();
            vitalFields.disabled = true;
            fetchPatient(patient_id.value);
          } else {
            alert("Save failed");
          }
        });
    });

    /* ================= LOAD VITALS ================= */
    function loadVitals(pid) {
      const box = document.getElementById("vitalCards");
      const loader = document.getElementById("vitalLoader");

      box.innerHTML = "";
      loader.classList.remove("d-none");

      fetch(API_GET + pid)
        .then(res => res.json())
        .then(data => {
          loader.classList.add("d-none");

          if (!data.data || data.data.length === 0) {
            box.innerHTML = "<p class='text-muted'>No vitals recorded.</p>";
            return;
          }

          const grouped = {};
          data.data.forEach(v => {
            const d = v.measurement_time.split(" ")[0];
            if (!grouped[d]) grouped[d] = [];
            grouped[d].push(v);
          });

          let isFirst = true;

          Object.keys(grouped).forEach(date => {
            box.innerHTML += `<h6 class="text-secondary mt-3">${date}</h6>`;

            grouped[date].forEach(v => {
              const badge = v.status == 2 ? "badge-warning" : "badge-normal";
              const text = v.status == 2 ? "NEEDS ATTENTION" : "NORMAL";
              const latest = isFirst ? "latest-vital" : "";
              isFirst = false;

              box.innerHTML += `
                <div class="card vital-card ${latest}">
                  <div class="card-body d-flex justify-content-between align-items-center">
                    <div>
                      <h6 class="mb-1">${v.vital_name}</h6>
                      <h4 class="fw-bold">${v.vital_value}</h4>
                      <small class="text-muted">${v.measurement_time}</small>
                    </div>
                    <div class="text-end">
                      <span class="badge ${badge} mb-2">${text}</span><br>
                      <button class="btn btn-sm btn-outline-primary me-1"
                        onclick="editVital(${v.id})">Edit</button>
                      <button class="btn btn-sm btn-outline-danger"
                        onclick="deleteVital(${v.id})">Delete</button>
                    </div>
                  </div>
                </div>
              `;
            });
          });
        })
        .catch(() => {
          loader.classList.add("d-none");
          box.innerHTML = "<p class='text-danger'>Failed to load vitals.</p>";
        });
    }

    /* ================= ACTIONS ================= */
    function editVital(id) {
      alert("Edit Vital ID: " + id + " (API ready)");
    }

    function deleteVital(id) {
      if (!confirm("Delete this vital?")) return;

      fetch("https://medisoft.rw/vitals/delete_vital.php?id=" + id, {
          method: "DELETE",
          headers: {
            "Authorization": "Basic emFraGVhbHRoOlpha2hlYWx0aF8yMDI2"
          }
        })
        .then(res => res.json())
        .then(r => {
          if (r.status === "success") {
            loadVitals(patient_id.value);
          } else {
            alert("Delete failed");
          }
        });
    }
  </script>

</body>

</html>