<link rel="stylesheet" type="text/css" href="styles.css">

<div class="main-container">
  <div class="form-wrapper">
    <div class="header">
      <h1>Syphilis and HIV Information</h1>
      <p>Maternal HIV & Syphilis Info Entry</p>
    </div>

    <div class="form-container">
      <form action="##" method="post">
        <div class="form-grid">

          <div class="form-group">
            <label for="rpr_result">Résultat RPR / RPR Result</label>
            <select id="rpr_result" name="rpr_result" required>
              <option value="" disabled selected>-- Select --</option>
              <option value="P">Positive</option>
              <option value="N">Negative</option>
              <option value="ND">Not done</option>
            </select>
          </div>

          <div class="form-group">
            <label for="hiv_status">Statut VIH à l'admission / HIV Status on Admission</label>
            <select id="hiv_status" name="hiv_status" required>
              <option value="" disabled selected>-- Select --</option>
              <option value="P">Positive</option>
              <option value="N">Negative</option>
            </select>
          </div>

          <div class="form-group">
            <label for="hiv_testing_labor">Test VIH pendant le travail / HIV Testing During Labor</label>
            <select id="hiv_testing_labor" name="hiv_testing_labor" required>
              <option value="" disabled selected>-- Select --</option>
              <option value="P">Positive</option>
              <option value="N">Negative</option>
              <option value="ND">Not done</option>
            </select>
          </div>

          <div class="form-group">
            <label for="tracnet">TRACNET de la mère / Mother's TracNet ID</label>
            <input type="text" id="tracnet" name="tracnet" placeholder="TracNet ID" required>
          </div>

          <div class="form-group">
            <label for="art_regimen">ARV Regimen (e.g., ABC+3TC/DTG)</label>
            <input type="text" id="art_regimen" name="art_regimen" placeholder="Regimen">
          </div>

          <div class="form-group">
            <label class="radio-group-label">ARV started during labor?</label>
            <div class="radio-container">
              <label class="radio-option"><input type="radio" name="arv_started" value="Y" required> Yes</label>
              <label class="radio-option"><input type="radio" name="arv_started" value="N" required> No</label>
            </div>
          </div>

          <div class="form-group">
            <label for="arv_date">Date ARV Started</label>
            <input type="date" id="arv_date" name="arv_date">
          </div>

          <div class="form-group">
            <label class="radio-group-label">DTG 3D given during labor?</label>
            <div class="radio-container">
              <label class="radio-option"><input type="radio" name="dtg_given" value="Y" required> Yes</label>
              <label class="radio-option"><input type="radio" name="dtg_given" value="N" required> No</label>
            </div>
          </div>

          <div class="form-group">
            <label for="azt_syrup_date">AZT+NVP syrup given</label>
            <input type="date" id="azt_syrup_date" name="azt_syrup_date">
            <input type="time" id="azt_syrup_time" name="azt_syrup_time" class="mt-2">
          </div>

          <div class="form-group">
            <label for="followup_location">Lieu de suivi postnatal / Infant follow-up location</label>
            <input type="text" id="followup_location" name="followup_location">
          </div>

          <div class="form-group">
            <label class="radio-group-label">Service de suivi notifié / Follow-up service notified?</label>
            <div class="radio-container">
              <label class="radio-option"><input type="radio" name="notified" value="Y" required> Yes</label>
              <label class="radio-option"><input type="radio" name="notified" value="N" required> No</label>
            </div>
          </div>

        </div>
      </form>
    </div>
     <?php
// Ensure these are set
$client_id = $_GET['client_id'] ?? null;
$service = $_GET['service'] ?? 5;
$date = $_GET['date'] ?? date('Y-m-d');
?>

<!-- Then include the invoice -->
<div class="border border-secondary mt-4 rounded p-3 bg-white shadow">
    
    <?php
    require __DIR__ . '/../app/views/manage_invoice.php';
    ?>
</div>
  </div>
</div>

<script>
  // Function to collect data from Antenatal Form
  // Function to collect data from Labor and Delivery Form
// Function to collect data from Post-Delivery & Discharge Info Form
// Function to collect data from Syphilis and HIV Info Form
function getHivSyphilisInfoFormData() {
  const form = document.querySelector(".form-container form");

  const arv_started = form.querySelector('input[name="arv_started"]:checked');
  const dtg_given = form.querySelector('input[name="dtg_given"]:checked');
  const notified = form.querySelector('input[name="notified"]:checked');

  return {
    client_id: document.getElementById("client_id")?.value || "",
    rpr_result: form.rpr_result.value || null,
    hiv_status: form.hiv_status.value || null,
    hiv_testing_labor: form.hiv_testing_labor.value || null,
    tracnet: form.tracnet.value || null,
    art_regimen: form.art_regimen.value || null,
    arv_started: arv_started ? arv_started.value : null,
    arv_date: form.arv_date.value || null,
    dtg_given: dtg_given ? dtg_given.value : null,
    azt_syrup_date: form.azt_syrup_date.value || null,
    azt_syrup_time: form.azt_syrup_time.value || null,
    followup_location: form.followup_location.value || null,
    notified: notified ? notified.value : null
  };
}

// Submit form data
function submitHivSyphilisInfoForm() {
  const jsonData = getHivSyphilisInfoFormData();
  console.log("Form field changed. Submitting data...", jsonData);

  if (!jsonData.client_id) {
    showInlineAlert("❌ Please provide a valid Client ID.");
    return;
  }

  fetch("http://localhost/hie/medisoft/app/api/maternity/save_maternity_record.php", {
    method: "POST",
    headers: { "Content-Type": "application/json" },
    body: JSON.stringify(jsonData)
  })
    .then(response => response.text())
    .then(text => {
      try {
        const data = JSON.parse(text);
        console.log("Response:", data);
        if (data.success) {
          showInlineAlert("✅ " + data.message, "success");
        } else {
          showInlineAlert("❌ " + data.message, "danger");
        }
      } catch (err) {
        console.error("Invalid JSON response:", text);
        showInlineAlert("❌ Server returned invalid JSON.", "info");
      }
    })
    .catch(error => {
      console.error("Fetch error:", error);
      showInlineAlert("❌ Error submitting data. Please try again.", "info");
    });
}

// Feedback message handler (always visible under the form)
function showInlineAlert(message, type = "danger") {
  let feedback = document.getElementById("feedback");

  if (!feedback) {
    feedback = document.createElement("div");
    feedback.id = "feedback";
    feedback.className = "mt-3";

    const form = document.querySelector(".form-container form");
    form.parentNode.insertBefore(feedback, form.nextSibling);
  }

  feedback.innerHTML = `<div class="alert alert-${type} text-danger bg-red-100 border border-red-400 text-sm px-4 py-2 rounded">${message}</div>`;
}

// Auto-submit on field change
document.addEventListener("DOMContentLoaded", function () {
  const form = document.querySelector(".form-container form");
  const fields = form.querySelectorAll('input, select');

  fields.forEach(field => {
    field.addEventListener("change", submitHivSyphilisInfoForm);
  });
});


</script>

