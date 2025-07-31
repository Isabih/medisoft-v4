<?php
include_once '../../link.php';

$client_id = $_GET['client_id'] ?? '';
?>

<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8">
  <title>Health Info Form</title>
  <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">
  <style>
    .feedback {
      /* margin-top: 10px 5px; */
      margin-left: 10px;
    }
  </style>
</head>

<body>
  <div class="container mt-2">
    <!-- Hidden for script usage -->
    <input type="hidden" id="client_id" value="<?= htmlspecialchars($client_id) ?>">

    <form id="healthInfoForm">
      <section class="questions">
        <div class="row">
          <div class="col-md-5">
            <form id="conductForm">
              <section class="form-section">
                <div class="row">
                  <div class="col-md-8">
                    <label for="contact" class="font-weight-bold">Conduct</label>
                    <select class="form-control mt-2" id="contact" name="contact" required>
                      <option value="">-- Select conduct --</option>
                      <option value="2">second conduct</option>
                      <option value="3">third conduct</option>
                      <option value="4">forth conduct</option>
                      <option value="5">fifth conduct</option>
                      <option value="6">sixth conduct</option>
                      <option value="7">seventh conduct</option>
                      <option value="8">eighth conduct</option>
                    </select>
                  </div>
                </div>
              </section>

              <div id="feedback" class="feedback"></div>
            </form>
          </div>

          <div class="col-md-4">
            <details>
              <summary style="border-radius: 2;">
                <br><label>
                  Risk factors
                </label><br>
                <textarea name="risk" id="risk" class="form-control" required></textarea>
              </summary>
            </details>
          </div>

          <div class="col-md-3">
            <details>
              <summary>
                Urinary infection<br>
                N <input type="radio" name="urinary" value="0" required>
                P <input type="radio" name="urinary" value="1"><br><br>

                <label style="font-size: medidum;">Provision of folic acid</label>
                <br>
                N <input type="radio" name="pofa" value="0" required>
                Y <input type="radio" name="pofa" value="1">
              </summary>
            </details>
          </div>
        </div>
      </section>
      <section class="form-section">
        <table style="width:100%" border="1" class="table table-bordered table-sm bg-white">

          <tr style="font-size: small;">
            <td><b>Contact number</b></td>
            <td><b>risk factor</b></td>
            <td><b>Provision of folic acid </b></td>
            <td><b>Urinary infection</b> </td>
          </tr>
          <tr style="font-size: small;">
            <td></td>
            <td></td>
            <td></td>
            <td></td>
          </tr>
          <tr style="font-size: small;">
            <td></td>
            <td></td>
            <td></td>
            <td></td>
          </tr>
        </table>
      </section>
      <div id="feedback" class="feedback"></div>
    </form>
  </div>

  <script>
  document.addEventListener("DOMContentLoaded", () => {
    const clientId = new URLSearchParams(window.location.search).get('client_id');
    const form = document.getElementById("healthInfoForm");
    const feedback = document.getElementById("feedback");

    if (!clientId) {
      feedback.innerHTML = `<div class="alert alert-danger">Missing client_id in URL</div>`;
      return;
    }

    // Get form data
    function collectFormData() {
      return {
        client_id: clientId,
        contact: document.getElementById("contact").value,
        risk: document.getElementById("risk").value,
        urinary: form.querySelector('input[name="urinary"]:checked')?.value || "",
        pofa: form.querySelector('input[name="pofa"]:checked')?.value || ""
      };
    }

    // Submit data to PHP
    function submitFormData() {
      const data = collectFormData();

      if (!data.contact || !data.risk || data.urinary === "" || data.pofa === "") {
        showFeedback("❌ Please complete all fields.", "danger");
        return;
      }

      fetch("http://localhost/hie/medisoft/app/api/cpn/save_obstrestic.php", {
        method: "POST",
        headers: { "Content-Type": "application/json" },
        body: JSON.stringify(data)
      })
        .then(res => res.json())
        .then(response => {
          if (response.success) {
            showFeedback("✅ " + response.message, "success");
            loadTableData(); // Refresh table
          } else {
            showFeedback("❌ " + response.message, "danger");
          }
        })
        .catch(error => {
          console.error("Error submitting:", error);
          showFeedback("❌ Submission failed.", "danger");
        });
    }

    // Load saved data
    function fetchFormData() {
      fetch(`http://localhost/hie/medisoft/app/api/cpn/obstretic_display.php?client_id=${clientId}`)
        .then(res => res.json())
        .then(response => {
          if (response.success && response.data) {
            const d = response.data;
            document.getElementById("contact").value = d.contact ?? "";
            document.getElementById("risk").value = d.risk ?? "";

            const urinary = form.querySelector(`input[name="urinary"][value="${d.urinary}"]`);
            if (urinary) urinary.checked = true;

            const pofa = form.querySelector(`input[name="pofa"][value="${d.pofa}"]`);
            if (pofa) pofa.checked = true;
          }
        })
        .catch(err => console.error("Fetch form data error:", err));
    }

    // Load table records
    function loadTableData() {
      fetch(`obstrestic.php?client_id=${clientId}&load=table`)
        .then(res => res.json())
        .then(response => {
          if (response.success && Array.isArray(response.tableData)) {
            const rows = response.tableData.map(row => `
              <tr style="font-size: small;">
                <td>${row.contact}</td>
                <td>${row.risk}</td>
                <td>${row.pofa == 1 ? "Yes" : "No"}</td>
                <td>${row.urinary == 1 ? "Yes" : "No"}</td>
              </tr>
            `).join("");

            const header = `
              <tr style="font-size: small;">
                <td><b>Contact number</b></td>
                <td><b>risk factor</b></td>
                <td><b>Provision of folic acid</b></td>
                <td><b>Urinary infection</b></td>
              </tr>
            `;

            const table = document.querySelector("section.form-section table");
            table.innerHTML = header + rows;
          }
        })
        .catch(err => console.error("Table load error:", err));
    }

    // Show feedback
    function showFeedback(message, type) {
      feedback.innerHTML = `<div class="alert alert-${type}">${message}</div>`;
      setTimeout(() => feedback.innerHTML = "", 3000);
    }

    // Attach change event
    const inputs = form.querySelectorAll("select, textarea, input[type=radio]");
    inputs.forEach(input => {
      input.addEventListener("change", submitFormData);
    });

    fetchFormData();    // Load existing form values
    loadTableData();    // Load table history
  });
</script>


</body>

</html>