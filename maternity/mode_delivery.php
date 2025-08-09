<link rel="stylesheet" type="text/css" href="styles.css">

<div class="main-container">
  <div class="form-wrapper">
    <div class="header">
      <h1>Maternal Health Record</h1>
      <p>Delivery Information</p>
    </div>

    <div class="form-container">
      <form action="##" method="post">
        <div class="form-grid">
          
          <div class="form-group">
            <label for="delivery_mode">
              Mode of delivery:<br>
              <small>en haut 1er né, en bas 2ème né</small>
            </label>
            <input type="text" id="delivery_mode" name="delivery_mode" required>
          </div>

          <div class="form-group">
            <label class="radio-group-label">
               Delivery location
              <br><small>H: Home; F: Fosa/Facility</small>
            </label>
            <div class="radio-container">
              <label class="radio-option"><input type="radio" name="delivery_place" value="H" required> Home</label>
              <label class="radio-option"><input type="radio" name="delivery_place" value="F" required> Facility</label>
            </div>
          </div>

          <div class="form-group">
            <label for="complications">
            
              Complications to mother or to newborn during labor, delivery or 24 hours after delivery
            </label>
            <input type="text" id="complications" name="complications" required>
          </div>

          <div class="form-group">
            <label class="radio-group-label">
              Accouchement avec episiotomie (Y/N) / Delivery with episiotomy
            </label>
            <div class="radio-container">
              <label class="radio-option"><input type="radio" name="episiotomy" value="Y" required> Yes</label>
              <label class="radio-option"><input type="radio" name="episiotomy" value="N" required> No</label>
            </div>
          </div>

          <div class="form-group">
            <label class="radio-group-label">
            
              Qualification of provider who conducted delivery
              <br><small>(D = Doctor, M = Midwife, N = Nurse)</small>
            </label>
            <div class="radio-container">
              <label class="radio-option"><input type="radio" name="provider" value="D" required> Doctor</label>
              <label class="radio-option"><input type="radio" name="provider" value="M" required> Midwife</label>
              <label class="radio-option"><input type="radio" name="provider" value="N" required> Nurse</label>
            </div>
          </div>

          <div class="form-group">
            <label class="radio-group-label">
          
              Oxytocin immediately after birth
            </label>
            <div class="radio-container">
              <label class="radio-option"><input type="radio" name="oxytocin_post" value="Y" required> Yes</label>
              <label class="radio-option"><input type="radio" name="oxytocin_post" value="N" required> No</label>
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
function getDeliveryInfoFormData() {
  const form = document.querySelector(".form-container form");

  const delivery_place = form.querySelector('input[name="delivery_place"]:checked');
  const episiotomy = form.querySelector('input[name="episiotomy"]:checked');
  const provider = form.querySelector('input[name="provider"]:checked');
  const oxytocin_post = form.querySelector('input[name="oxytocin_post"]:checked');

  return {
    client_id: document.getElementById("client_id")?.value || "",
    delivery_mode: form.delivery_mode.value || null,
    delivery_place: delivery_place ? delivery_place.value : null,
    complications: form.complications.value || null,
    episiotomy: episiotomy ? episiotomy.value : null,
    provider: provider ? provider.value : null,
    oxytocin_post: oxytocin_post ? oxytocin_post.value : null
  };
}

// Submit form data
function submitDeliveryInfoForm() {
  const jsonData = getDeliveryInfoFormData();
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
    field.addEventListener("change", submitDeliveryInfoForm);
  });
});

</script>
