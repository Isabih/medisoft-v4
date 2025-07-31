<?php
include_once '../../link.php';

$client_id = $_GET['client_id'] ?? '';
$age_gestation = "";

if ($client_id && $created_at) {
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
            <td>first contact</td>
            <td>nothing</td>
            <td>yes</td>
            <td>no</td>
          </tr>
        </table>
      </section>
      <div id="feedback" class="feedback"></div>
    </form>
  </div>

  <script>
  function getHealthInfoData() {
    const form = document.getElementById("healthInfoForm");

    return {
      client_id: document.getElementById("client_id")?.value || "",
      contact: document.getElementById("contact")?.value || "",
      risk: document.getElementById("risk")?.value || "",
      urinary: form.querySelector('input[name="urinary"]:checked')?.value || "",
      pofa: form.querySelector('input[name="pofa"]:checked')?.value || ""
    };
  }

  function showFeedback(message, type) {
    const feedback = document.getElementById("feedback");
    feedback.innerHTML = `<div class="alert alert-${type}">${message}</div>`;
    setTimeout(() => {
      feedback.innerHTML = "";
    }, 3000);
  }

  function submitHealthInfo() {
    const jsonData = getHealthInfoData();

    if (!jsonData.contact || !jsonData.risk || jsonData.urinary === "" || jsonData.pofa === "") {
      showFeedback("❌ Please complete all fields.", "danger");
      return;
    }

    fetch("obstrestic.php", {
      method: "POST",
      headers: {
        "Content-Type": "application/json"
      },
      body: JSON.stringify(jsonData)
    })
      .then(res => res.json())
      .then(response => {
        if (response.success) {
          showFeedback("✅ " + response.message, "success");
          loadHealthInfoTable(); // Refresh table with latest data
        } else {
          showFeedback("❌ " + response.message, "danger");
        }
      })
      .catch(err => {
        console.error("Fetch Error:", err);
        showFeedback("❌ Submission failed. Please try again.", "danger");
      });
  }

  function populateHealthInfo() {
    const clientId = document.getElementById("client_id")?.value || "";
    if (!clientId) return;

    fetch(`http://localhost/hie/medisoft/app/api/cpn/save_obstrestic.php?client_id=${clientId}`)
      .then(res => res.json())
      .then(response => {
        if (response.success && response.data) {
          const data = response.data;

          document.getElementById("contact").value = data.contact ?? "";
          document.getElementById("risk").value = data.risk ?? "";

          const urinary = document.querySelector(`input[name="urinary"][value="${data.urinary}"]`);
          if (urinary) urinary.checked = true;

          const pofa = document.querySelector(`input[name="pofa"][value="${data.pofa}"]`);
          if (pofa) pofa.checked = true;
        }
      })
      .catch(err => console.error("Fetch error:", err));
  }

  function loadHealthInfoTable() {
    const clientId = document.getElementById("client_id")?.value || "";
    if (!clientId) return;

    fetch(`http://localhost/hie/medisoft/app/api/cpn/save_obstrestic.php?client_id=${clientId}&load=table`)
      .then(res => res.json())
      .then(response => {
        if (response.success && response.tableData && Array.isArray(response.tableData)) {
          const tableHTML = response.tableData.map(row => `
            <tr style="font-size: small;">
              <td>${row.contact}</td>
              <td>${row.risk}</td>
              <td>${row.pofa == "1" ? "Yes" : "No"}</td>
              <td>${row.urinary == "1" ? "Yes" : "No"}</td>
            </tr>
          `).join("");

          const tableBody = `
            <tr style="font-size: small;">
              <td><b>Contact number</b></td>
              <td><b>risk factor</b></td>
              <td><b>Provision of folic acid</b></td>
              <td><b>Urinary infection</b></td>
            </tr>
            ${tableHTML}
          `;

          document.querySelector("section.form-section table").innerHTML = tableBody;
        }
      })
      .catch(err => console.error("Table fetch error:", err));
  }

  document.addEventListener("DOMContentLoaded", () => {
    const form = document.getElementById("healthInfoForm");
    const fields = form.querySelectorAll('select, textarea, input[type=radio]');

    fields.forEach(field => {
      field.addEventListener("change", submitHealthInfo);
    });

    populateHealthInfo(); // Prefill saved data
    loadHealthInfoTable(); // Load saved table
  });
</script>

</body>
</html>