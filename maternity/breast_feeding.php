
<link rel="stylesheet" type="text/css" href="styles.css">
<div class="main-container">
  <div class="form-wrapper">
    <div class="form-container">
      <form action="##" method="post">
        <h5 class="text-primary mb-3">Post-Delivery & Discharge Info</h5>
        
        <div class="form-grid">
          <div class="form-group">
            <label for="malformations">Malformations congénitales / Congenital malformations (Y/N)</label>
            <select id="malformations" name="malformations" class="form-select" required>
              <option value="" disabled selected>-- Select --</option>
              <option value="Y">Yes</option>
              <option value="N">No</option>
            </select>
          </div>

          <div class="form-group">
            <label for="breastfed">Allaitement dans une heure / Breastfed within 1 hour after delivery (Y/N)</label>
            <select id="breastfed" name="breastfed" class="form-select" required>
              <option value="" disabled selected>-- Select --</option>
              <option value="Y">Yes</option>
              <option value="N">No</option>
            </select>
          </div>

          <div class="form-group">
            <label for="observation">Placée sous observation / Placed under observation for 24 hours (Y/N)</label>
            <select id="observation" name="observation" class="form-select" required>
              <option value="" disabled selected>-- Select --</option>
              <option value="Y">Yes</option>
              <option value="N">No</option>
            </select>
          </div>

          <div class="form-group">
            <label for="discharge_newborn">Date de sortie du nouveau-né / Newborn Discharge Date</label>
            <input type="date" class="form-control" id="discharge_newborn" name="discharge_newborn">
          </div>

          <div class="form-group">
            <label for="discharge_mother">Date de sortie de la mère / Mother Discharge Date</label>
            <input type="date" class="form-control" id="discharge_mother" name="discharge_mother">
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
function getDischargeInfoFormData() {
  const form = document.querySelector(".form-container form");

  return {
    client_id: document.getElementById("client_id")?.value || "",
    malformations: form.malformations.value || null,
    breastfed: form.breastfed.value || null,
    observation: form.observation.value || null,
    discharge_newborn: form.discharge_newborn.value || null,
    discharge_mother: form.discharge_mother.value || null
  };
}

// Submit form data
function submitDischargeInfoForm() {
  const jsonData = getDischargeInfoFormData();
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
    field.addEventListener("change", submitDischargeInfoForm);
  });
});


</script>
