<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8">
  <title>Obstetric Form</title>
  <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">
  <style>
    fieldset {
      border-radius: 5px;
    }

    .form-section {
      background: #f9f9f9;
      border: 1px solid #ddd;
      border-radius: 8px;
      padding: 15px;
    }

    .feedback {
      margin-top: 10px;
    }
  </style>
</head>

<body>

  <div class="container mt-4">
    <form id="obstetricForm">
      <section class="form-section">
        <div class="row">
          <div class="col-md-3">
            <select class="form-control mb-2" id="martial_status" name="martial_status" required>
              <option value="" selected>-- Select marital status--</option>
              <option value="0">Single</option>
              <option value="1">Married</option>
              <option value="2">Divorced</option>
              <option value="3">Widower</option>
            </select>

            <input type="null" class="form-control mb-2" id="gestite" name="gestite" placeholder="Gestite" required>
            <input type="text" class="form-control mb-2" id="parite" name="parite" placeholder="Parite" required>
          </div>

          <div class="col-md-3">
            <input type="text" class="form-control mb-2" id="alive" name="alive" placeholder="Child alive" required>
            <input type="text" class="form-control mb-2" id="stillbirth" name="stillbirth" placeholder="Stillbirth" required>
            <input type="text" class="form-control mb-2" id="abortion" name="abortion" placeholder="Abortion" required>
          </div>

          <div class="col-md-3">
            <input type="text" class="form-control mb-2" id="caesarian" name="caesarian" placeholder="Caesarian" required>

            <fieldset class="border p-2 mb-2">
              <legend class="text-info" style="font-size: medium;">Last Born</legend>
              <input type="date" class="form-control mb-2" id="last_born_bd" name="last_born_bd" required>

              <div>
                Alive <input type="radio" name="last_born" value="0" required>
                Dead <input type="radio" name="last_born" value="1">
              </div>
            </fieldset>
          </div>

          <div class="col-md-3">
            <label for="ddr">DDR</label>
            <input type="date" class="form-control mb-2" id="ddr" name="ddr" required>
            <label for="dpa">DPA</label>
            <input type="date" class="form-control mb-2" id="dpa" name="dpa" readonly>
            <label for="age_gestation">age gestation</label>
            <input type="number" class="form-control mb-2" id="age_gestation" name="age_gestation" readonly>
          </div>
        </div>
      </section>

      <div id="feedback" class="feedback"></div>
    </form>
  </div>

<script>
  document.addEventListener('DOMContentLoaded', function () {
    const form = document.getElementById('obstetricForm');
    const feedback = document.getElementById('feedback');

    const ddrInput = document.getElementById("ddr");
    const dpaInput = document.getElementById("dpa");
    const ageGestationInput = document.getElementById("age_gestation");

    // Get client_id from URL
    const urlParams = new URLSearchParams(window.location.search);
    const clientId = urlParams.get('client_id');

    // Disable form if no client_id
    if (!clientId) {
      feedback.innerHTML = `<div class="alert alert-danger">❌ Missing client ID in URL.</div>`;
      form.querySelectorAll("input, select").forEach(el => el.disabled = true);
      return;
    }

    // 1️⃣ Fetch previously saved data
    fetch(`http://localhost/hie/medisoft/app/api/cpn/save_obstrestic.php?client_id=${clientId}`)
      .then(res => {
        if (!res.ok) throw new Error(`HTTP error ${res.status}`);
        return res.json();
      })
      .then(data => {
        if (data.success && data.data) {
          const savedData = data.data;
          Object.entries(savedData).forEach(([key, value]) => {
            const input = form.querySelector(`[name="${key}"]`);
            if (input) {
              if (input.type === 'radio' || input.type === 'checkbox') {
                const match = form.querySelector(`[name="${key}"][value="${value}"]`);
                if (match) match.checked = true;
              } else {
                input.value = value;
              }
            }
          });
        }
      })
      .catch(err => console.error("Fetch error:", err));

    // Submit on input change
    form.querySelectorAll('input, select').forEach(element => {
      element.addEventListener('change', submitForm);
    });

    // 2️⃣ Restore form data from localStorage if exists
    const storedFormData = localStorage.getItem(`obstetricForm_${clientId}`);
    if (storedFormData) {
      const formObject = JSON.parse(storedFormData);
      Object.entries(formObject).forEach(([key, value]) => {
        const input = form.querySelector(`[name="${key}"]`);
        if (!input) return;
        if (input.type === "radio" || input.type === "checkbox") {
          const match = form.querySelector(`[name="${key}"][value="${value}"]`);
          if (match) match.checked = true;
        } else {
          input.value = value;
        }
      });
    }

    // 3️⃣ Auto-save on any form input
    form.addEventListener("input", () => {
      const formData = new FormData(form);
      const formObject = {};
      formData.forEach((value, key) => formObject[key] = value);

      // Save locally
      localStorage.setItem(`obstetricForm_${clientId}`, JSON.stringify(formObject));

      // Auto-save to server
      submitForm();
    });

    // 4️⃣ DDR change -> calculate DPA & age gestation
    ddrInput.addEventListener("change", calculateDates);

    function calculateDates() {
      const ddrDate = new Date(ddrInput.value);
      if (isNaN(ddrDate)) return;

      // Naegele's rule: DPA = DDR + 1 year - 3 months + 7 days
      const dpaDate = new Date(ddrDate);
      dpaDate.setFullYear(dpaDate.getFullYear() + 1);
      dpaDate.setMonth(dpaDate.getMonth() - 3);
      dpaDate.setDate(dpaDate.getDate() + 7);
      dpaInput.value = dpaDate.toISOString().split('T')[0];

      // Age gestation in weeks
      const today = new Date();
      const diffWeeks = Math.floor((today - ddrDate) / (1000 * 60 * 60 * 24 * 7));
      ageGestationInput.value = diffWeeks;

      // Auto-save after calculation
      submitForm();
    }

    // 5️⃣ Function to submit form to API
    function submitForm() {
      if (!clientId) {
        feedback.innerHTML = `<div class="alert alert-danger">❌ Invalid or missing client_id. Cannot save.</div>`;
        return;
      }

      const formData = new FormData(form);
      formData.append("client_id", clientId);

      fetch("http://localhost/hie/medisoft/app/api/cpn/save_obstrestic.php", {
        method: "POST",
        body: formData
      })
        .then(res => res.json())
        .then(data => {
          if (data.success) {
            feedback.innerHTML = `<div class="alert alert-success">Form saved ✔️</div>`;
          } else {
            feedback.innerHTML = `<div class="alert alert-danger">${data.message || "Save failed"}</div>`;
          }
        })
        .catch(err => {
          console.error("Save error:", err);
          feedback.innerHTML = `<div class="alert alert-danger">Connection error. Please try again later.</div>`;
        });
    }
  });
</script>






</body>

</html>