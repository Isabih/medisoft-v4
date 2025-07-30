<div class="main-container">
  <div class="form-wrapper">
    <div class="header">
      <h1>Pregnancy and Delivery Info</h1>
      <p>Maternal History and Labor Details</p>
    </div>

    <div class="form-container">
      <form id="pregnancyDeliveryForm" action="##" method="post">
        <div class="form-group">
          <label for="term">Term of Pregnancy</label>
          <input type="hidden" id="client_id" name="client_id" value="<?php echo htmlspecialchars($client_id); ?>">

          <select id="term" name="term" required>
            <option value="" disabled selected>-- Select Term --</option>
            <option value="term">Term delivery (37-42 weeks)</option>
            <option value="premature">Premature (&lt;37 weeks)</option>
            <option value="post">Post term (&gt;42 weeks)</option>
          </select>
        </div>
      </form>

      <div id="feedback" class="mt-3"></div>

      <?php
      $client_id = $_GET['client_id'] ?? null;
      $service = $_GET['service'] ?? 5;
      $date = $_GET['date'] ?? date('Y-m-d');
      ?>

      <div class="border border-secondary mt-4 rounded p-3 bg-white shadow">
        <?php require __DIR__ . '/../app/views/manage_invoice.php'; ?>
      </div>
    </div>
  </div>
</div>

<script>
  // Function to collect data from Pregnancy and Delivery Info Form
function getPregnancyDeliveryFormData() {
  const form = document.getElementById("pregnancyDeliveryForm");

  return {
    client_id: document.getElementById("client_id")?.value || "",
    pregnancy_term: form.term.value || null
  };
}

// Submit form data
function submitPregnancyDeliveryForm() {
  const jsonData = getPregnancyDeliveryFormData();
  console.log("Form field changed. Submitting data...", jsonData);

  // Only validate client_id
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

// Feedback message handler (styled like screenshot)
function showInlineAlert(message, type = "danger") {
  let feedback = document.getElementById("feedback");
  if (!feedback) {
    feedback = document.createElement("div");
    feedback.id = "feedback";
    feedback.className = "alert-container mt-3";
    document.querySelector(".form-container").prepend(feedback);
  }
  feedback.innerHTML = `<div class="alert alert-${type} text-danger bg-red-100 border border-red-400 text-sm px-4 py-2 rounded">${message}</div>`;
}

// Auto-submit on field change
document.addEventListener("DOMContentLoaded", function () {
  const form = document.getElementById("pregnancyDeliveryForm");
  const fields = form.querySelectorAll('input, select');

  fields.forEach(field => {
    field.addEventListener("change", submitPregnancyDeliveryForm);
  });
});

</script>
