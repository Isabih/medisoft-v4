<link rel="stylesheet" type="text/css" href="styles.css">

<div class="main-container">
  <div class="form-wrapper">
    <div class="header">
      <h1>Pregnancy and Delivery Info</h1>
      <p>Labor and Delivery Details</p>
    </div>

    <div class="form-container">
      <form action="##" method="post">
        <div class="form-grid">

          <div class="form-group">
            <label class="radio-group-label">
              Companion of choice during labor and delivery (Y/N)
            </label>
            <div class="radio-container">
              <label class="radio-option"><input type="radio" name="accompany" value="Y" required> Yes</label>
              <label class="radio-option"><input type="radio" name="accompany" value="N" required> No</label>
            </div>
          </div>

          <div class="form-group">
            <label for="onset_labour">
              Description du début du travail d’accouchement 
            </label>
            <input type="text" id="onset_labour" name="onset_labour" required>
          </div>

          <div class="form-group">
            <label class="radio-group-label">
              Prolonged or obstructed labour (Y/N)
            </label>
            <div class="radio-container">
              <label class="radio-option"><input type="radio" name="prolonged_labour" value="Y" required> Yes</label>
              <label class="radio-option"><input type="radio" name="prolonged_labour" value="N" required> No</label>
            </div>
          </div>

          <div class="form-group">
            <label class="radio-group-label">
              Use of Oxytocin for labour augmentation (Y/N)
            </label>
            <div class="radio-container">
              <label class="radio-option"><input type="radio" name="oxytocin_use" value="Y" required> Yes</label>
              <label class="radio-option"><input type="radio" name="oxytocin_use" value="N" required> No</label>
            </div>
          </div>

          <div class="form-group">
            <label for="delivery_date"> Date and time of delivery
              <br><small>En haut date, En bas heure</small>
            </label>
            <input type="datetime-local" id="delivery_date" name="delivery_date" required>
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
function getLaborDeliveryFormData() {
  const form = document.querySelector(".form-container form");

  const accompany = form.querySelector('input[name="accompany"]:checked');
  const prolonged_labour = form.querySelector('input[name="prolonged_labour"]:checked');
  const oxytocin_use = form.querySelector('input[name="oxytocin_use"]:checked');

  return {
    client_id: document.getElementById("client_id")?.value || "",
    accompany: accompany ? accompany.value : null,
    onset_labour: form.onset_labour.value || null,
    prolonged_labour: prolonged_labour ? prolonged_labour.value : null,
    oxytocin_use: oxytocin_use ? oxytocin_use.value : null,
    delivery_date: form.delivery_date.value || null
  };
}

// Submit form data
function submitLaborDeliveryForm() {
  const jsonData = getLaborDeliveryFormData();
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
    field.addEventListener("change", submitLaborDeliveryForm);
  });
});

</script>
