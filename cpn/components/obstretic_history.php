<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8">
  <title>Obstetric Form</title>
  <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">
  <style>
     body {
    font-size: 16px; 
  }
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
    select{
      font-size: 16px;
    }
  </style>
</head>

<body>




				
  


  <div class="">
    <form id="obstetricForm">
      <section class="form-section">
        <div class="row">
          <div class="col-md-3">
            <select class="form-control mb-2" id="martial_status" name="martial_status" required>
              <option value="" selected>-- Select martial status--</option>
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
            <input type="text" class="form-control mb-2" id="caesarian" name="caesarian" placeholder="Cesarien" required>

            <fieldset class="border p-2 mb-2">
              <legend class="text-info" style="font-size: medium;">Last Born</legend>
              <input type="date" class="form-control mb-2" id="last_born_bd" name="last_born_bd" required>

              <div>
                <label for="last_born">Alive</label>
                <input type="radio" name="last_born" value="0" required>
                <label for="last_born">Dead</label>
                <input type="radio" name="last_born" value="1">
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
         <div class="row">
          <div class="col-md-3">
 <label for="ddr">patient's religion</label>
          
    <select select class="form-control mb-2" id="religion" name="religion" required>
        <option value="Catholic">Catholic</option>
        <option value="Protestant">Protestant</option>
        <option value="Adventist">Adventist</option>
        <option value="Muslim">Muslim</option>
        <option value="Traditional">Traditional</option>
        <option value="Jehovahs Witness">Jehovah’s Witness</option>
        <option value="Other">Other</option>
        <option value="No Religion">No religion</option>
    </select>
    </div>
        </div>
      </section>

      

      <div id="feedback" class="feedback"></div>
    </form>
  </div>

  <script>
    window.addEventListener("DOMContentLoaded", async () => {
      const form = document.getElementById("obstetricForm");
      const feedbackDiv = document.getElementById("feedback");
      const urlParams = new URLSearchParams(window.location.search);
      const clientId = urlParams.get("client_id");

      // Inputs for DDR/DPA/Age
      const ddrInput = document.getElementById("ddr");
      const dpaInput = document.getElementById("dpa");
      const ageGestationInput = document.getElementById("age_gestation");

      // Disable form if no client_id
      if (!clientId) {
        feedbackDiv.innerHTML = `<div class="alert alert-danger">❌ Missing client ID in URL.</div>`;
        form.querySelectorAll("input, select").forEach(el => el.disabled = true);
        return;
      }

      // 1️⃣ Fetch previously saved data
      try {
        const res = await fetch(base_url + `app/api/cpn/save_obstrestic.php?client_id=${clientId}`);
        if (!res.ok) throw new Error(`HTTP error ${res.status}`);
        const result = await res.json();

        if (result.success && result.data) {
          const savedData = result.data;
          Object.entries(savedData).forEach(([key, value]) => {
            const input = form.querySelector(`[name="${key}"]`);
            if (!input) return;
            if (input.type === "radio" || input.type === "checkbox") {
              const match = form.querySelector(`[name="${key}"][value="${value}"]`);
              if (match) match.checked = true;
            } else {
              input.value = value;
            }
          });
          // ✅ Recalculate DPA & age_gestation after restoring data
          if (ddrInput.value) {
            calculateDates();
          }
        } else {
          feedbackDiv.innerHTML = `<div class="alert alert-info">ℹ No previous data found for this client.</div>`;
        }
      } catch (err) {
        console.error("Error loading obstetric data:", err);
        feedbackDiv.innerHTML = `<div class="alert alert-danger">❌ Could not load saved data.</div>`;
      }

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
        // If DDR was changed, recalc first
        if (event.target.id === "ddr") {
          calculateDates();
        }

        const formData = new FormData(form);
        const formObject = {};
        formData.forEach((value, key) => formObject[key] = value);

        localStorage.setItem(`obstetricForm_${clientId}`, JSON.stringify(formObject));

        submitForm();
      });


      // 4️⃣ DDR change -> calculate DPA & age gestation
      ddrInput.addEventListener("change", calculateDates);

      function calculateDates() {
        const ddrDate = new Date(ddrInput.value);
        if (isNaN(ddrDate)) return;

        // DPA = DDR + 280 days (40 weeks)
        const dpaDate = new Date(ddrDate);
        dpaDate.setDate(dpaDate.getDate() + 280);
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
        // Guard: prevent submission if client_id missing
        if (!clientId) {
          feedbackDiv.innerHTML = `<div class="alert alert-danger">❌ Invalid or missing client_id. Cannot save.</div>`;
          return;
        }

        const formData = new FormData(form);
        formData.append("client_id", clientId);

        fetch(base_url + "app/api/cpn/save_obstrestic.php", {
            method: "POST",
            body: formData
          })
          .then(res => res.json())
          .then(data => {
            if (data.success) {
              feedbackDiv.innerHTML = `<div class="alert alert-success">Form saved ✔️</div>`;
            } else {
              feedbackDiv.innerHTML = `<div class="alert alert-danger">${data.message || "Save failed"}</div>`;
            }
          })
          .catch(err => {
            console.error("Save error:", err);
            feedbackDiv.innerHTML = `<div class="alert alert-danger">Connection error. Please try again later.</div>`;
          });
      }
    });
  </script>






</body>

</html>