<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Progress Note Form</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <style>
    body {
      background-color: #f8f9fa;
      padding: 30px;
    }

    .card {
      border-radius: 10px;
      box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
    }

    textarea {
      resize: vertical;
    }
  </style>
</head>

<body>

  <div class="container">
    <div class="card p-4 mb-4">
      <form id="progressForm">
        <div class="row mb-3">
          <!-- <div class="col-md-6">
          <label for="patient_id" class="form-label">ID <span class="text-danger">*</span></label>
          <input type="number" id="patient_id" class="form-control" required>
        </div> -->

          <div class="col-md-6">
            <label for="practitioner" class="form-label">Healthcare Practitioner <span class="text-danger">*</span></label>
            <input type="text" id="practitioner" class="form-control" required>
          </div>
          <div class="col-md-6">
            <label for="datetime" class="form-label">Datetime <span class="text-danger">*</span></label>
            <input type="datetime-local" id="datetime" class="form-control" required>
          </div>
        </div>


        <div class="col-md-6">
          <label for="consultation" class="form-label">Type of Consultation <span class="text-danger">*</span></label>
          <input type="text" id="consultation" class="form-control" required>
        </div>

        <h5 class="mt-4 mb-3">Notes</h5>
        <div class="row mb-3">
          <div class="col-md-6">
            <label for="subjective" class="form-label">Subjective <span class="text-danger">*</span></label>
            <textarea id="subjective" class="form-control" rows="3" required></textarea>
          </div>
          <div class="col-md-6">
            <label for="assessment" class="form-label">Assessment <span class="text-danger">*</span></label>
            <textarea id="assessment" class="form-control" rows="3" required></textarea>
          </div>
        </div>

        <div class="row mb-4">
          <div class="col-md-6">
            <label for="objective" class="form-label">Objective <span class="text-danger">*</span></label>
            <textarea id="objective" class="form-control" rows="3" required></textarea>
          </div>
          <div class="col-md-6">
            <label for="plan" class="form-label">Plan <span class="text-danger">*</span></label>
            <textarea id="plan" class="form-control" rows="3" required></textarea>
          </div>
        </div>

        <!-- <button type="submit" class="btn btn-primary">Submit</button> -->
      </form>
    </div>

    <!-- Progress Note Table -->
    <!-- Add this to <head> if not already there -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">

    <div class="table-responsive">
      <table class="table table-bordered align-middle text-center">
        <thead class="table-light">
          <tr>
            <th scope="col">No.</th>
            <th scope="col">Datetime</th>
            <th scope="col">Practitioner Name</th>
            <th scope="col">Subjective</th>
            <th scope="col">Objective</th>
            <th scope="col"><i class="bi bi-gear-fill"></i></th>
          </tr>
        </thead>
        <tbody id="progressTableBody"></tbody>
      </table>

    </div>
    <script>
      document.addEventListener("DOMContentLoaded", function() {
        const clientId = new URLSearchParams(window.location.search).get('client_id');
        if (!clientId) {
          alert("Client ID missing in URL");
          return;
        }

        const tableBody = document.getElementById("progressTableBody");
        const form = document.getElementById("progressForm");
        const inputs = form.querySelectorAll("input, textarea");

        // Load existing progress notes
        function loadProgressNotes() {
          fetch(`progress_api.php?client_id=${clientId}`)
            .then(res => res.json())
            .then(data => {
              tableBody.innerHTML = "";
              if (!Array.isArray(data)) return;

              data.forEach((row, index) => {
                const tr = document.createElement("tr");
                tr.innerHTML = `
                        <td>${index + 1}</td>
                        <td>${row.date_time || ''}</td>
                        <td>${row.practitionel || ''}</td>
                        <td>${row.subjective || ''}</td>
                        <td>${row.objective || ''}</td>
                        <td>
                          <button class="btn btn-sm btn-outline-primary">
                            <i class="bi bi-pencil-square"></i>
                          </button>
                        </td>
                    `;
                tableBody.appendChild(tr);
              });
            })
            .catch(err => console.error("Fetch error:", err));
        }

        loadProgressNotes();

        // Auto-save when a field loses focus
        inputs.forEach(input => {
          input.addEventListener("blur", () => {
            const formData = {
              client_id: clientId,
              practitionel: document.getElementById("practitioner").value,
              consultation: document.getElementById("consultation").value,
              date_time: document.getElementById("datetime").value,
              subjective: document.getElementById("subjective").value,
              objective: document.getElementById("objective").value,
              assessement: document.getElementById("assessment").value,
              plan: document.getElementById("plan").value,
              user_id: "1" // or get from session/user context
            };

            // Skip saving if nothing is filled
            if (!formData.practitionel && !formData.subjective && !formData.objective) return;

            fetch("progress_api.php", {
                method: "POST",
                headers: {
                  "Content-Type": "application/json"
                },
                body: JSON.stringify(formData)
              })
              .then(res => res.json())
              .then(data => {
                console.log(data.message);
                if (data.status === "success") loadProgressNotes();
              })
              .catch(err => console.error("Save error:", err));
          });
        });
      });
    </script>


</body>

</html>