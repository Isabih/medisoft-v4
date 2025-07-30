<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8">
  <title>Antenatal Check Form</title>

  <link rel="stylesheet" href="styles.css">
  <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">

  <style>
    .feedback {
      margin-top: 10px;
    }
  </style>
</head>

<body>

  <div class="main-container container mt-4">
    <div class="form-wrapper">
      <div class="header">
        <h1>🩺 Antenatal Check Form</h1>
        <p>Maternal Assessment and Observations</p>
      </div>

      <div class="form-container">
        <form id="antenatalForm">
          <input type="hidden" id="client_id" value="<?= htmlspecialchars($client_id) ?>">

          <div class="form-grid">
            <div class="form-group">
              <label for="weight">Weight in Kg</label>
              <input type="number" id="weight" name="weight" required>
            </div>

            <div class="form-group">
              <label for="gestity">Gestité/Gestity</label>
              <select id="gestity" name="gestity" required>
                <option value="" disabled selected>-- Select Gestité --</option>
                <?php for ($k = 0; $k <= 20; $k++) echo "<option value='$k'>$k</option>"; ?>
              </select>
            </div>

            <div class="form-group">
              <label for="parity">Parité/Parity</label>
              <select id="parity" name="parity" required>
                <option value="" disabled selected>-- Select Parité --</option>
                <?php for ($b = 0; $b <= 20; $b++) echo "<option value='$b'>$b</option>"; ?>
              </select>
            </div>

            <div class="form-group">
              <label for="DDR">DDR/LMP</label>
              <input type="date" id="DDR" name="DDR" required>
            </div>

            <div class="form-group">
              <label for="DPA">DPA/EDD</label>
              <input type="date" id="DPA" name="DPA" required>
            </div>

            <div class="form-group">
              <label for="gest_age">Gestational age in weeks</label>
              <input type="text" id="gest_age" name="gest_age" pattern="^([7-9]|[1-8][0-9]|90)$" required placeholder="Enter weeks (7-90)">
            </div>

            <div class="form-group">
              <label for="bp">Blood pressure</label>
              <input type="text" id="bp" name="bp" required>
            </div>

            <div class="form-group">
              <label for="bpm">Fetal Heart Rate (bpm)</label>
              <select id="bpm" name="bpm" required>
                <option value="">-- Select Heart Rate --</option>
                <?php for ($i = 60; $i <= 200; $i++) echo "<option value='$i'>$i</option>"; ?>
              </select>
            </div>

            <div class="form-group">
              <label class="radio-group-label">Foetus presentation</label>
              <div class="radio-container">
                <label><input type="radio" name="foetus_presentation" value="C" required> C</label>
                <label><input type="radio" name="foetus_presentation" value="B" required> B</label>
                <label><input type="radio" name="foetus_presentation" value="T" required> T</label>
              </div>
            </div>

            <div class="form-group">
              <label for="cs_count">Number of C/section</label>
              <select id="cs_count" name="cs_count" required>
                <option value="" disabled selected>-- Select Number of C/Sections --</option>
                <?php for ($j = 0; $j <= 10; $j++) echo "<option value='$j'>$j</option>"; ?>
              </select>
            </div>

            <div class="form-group">
              <label for="last_birth_date">Date of birth for last born</label>
              <input type="date" id="last_birth_date" name="last_birth_date" required>
            </div>

            <div class="form-group">
              <label for="term">Term of Pregnancy</label>
              <select id="term" name="term" required>
                <option value="">-- Select Term --</option>
                <option value="Term delivery">Term delivery (37-42 weeks)</option>
                <option value="Premature">Premature (&lt;37 weeks)</option>
                <option value="Post term">Post term (&gt;42 weeks)</option>
              </select>
            </div>
          </div>
        </form>

        <div class="feedback" id="feedback"></div>
      </div>

      <div class="border border-secondary mt-4 rounded p-3 bg-white shadow">
        <?php require __DIR__ . '/../app/views/manage_invoice.php'; ?>
      </div>
    </div>
  </div>

 <script>
  // Function to collect data from Antenatal Form
  function getAntenatalFormData() {
    const form = document.getElementById("antenatalForm");
    const foetus_presentation = form.querySelector('input[name="foetus_presentation"]:checked');

    return {
      client_id: document.getElementById("client_id")?.value || "",
      weight: form.weight.value || null,
      gestity: form.gestity.value || null,
      parity: form.parity.value || null,
      DDR: form.DDR.value || null,
      DPA: form.DPA.value || null,
      gest_age: form.gest_age.value || null,
      blood_pressure: form.bp.value || null,
      fetal_heart_rate: form.bpm.value || null,
      foetus_presentation: foetus_presentation ? foetus_presentation.value : null,
      cs_count: form.cs_count.value || null,
      last_birth_date: form.last_birth_date.value || null,
      pregnancy_term: form.term.value || null
    };
  }

  // Submit form data
  function submitAntenatalForm() {
    const jsonData = getAntenatalFormData();

    if (!jsonData.client_id) {
      showFeedback("❌ Client ID is required.", "danger");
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
          showFeedback("✅ " + data.message, "success");
        } else {
          showFeedback("❌ " + data.message, "danger");
        }
      } catch (err) {
        console.error("Invalid JSON response:", text);
        showFeedback("❌ Server returned invalid JSON.", "info");
      }
    })
    .catch(error => {
      console.error("Fetch error:", error);
      showFeedback("❌ Error submitting data. Please try again.", "info");
    });
  }

  // Feedback message handler
  function showFeedback(message, type) {
    const feedback = document.getElementById("feedback");
    feedback.innerHTML = `<div class="alert alert-${type}">${message}</div>`;
    setTimeout(() => {
      feedback.innerHTML = "";
    }, 3000);
  }

  // Auto-submit on field change
  document.addEventListener("DOMContentLoaded", function () {
    const form = document.getElementById("antenatalForm");
    const fields = form.querySelectorAll('input, select');

    fields.forEach(field => {
      field.addEventListener("change", submitAntenatalForm);
    });
  });
</script>



</body>
</html>