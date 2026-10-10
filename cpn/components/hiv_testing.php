<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8">
  <title>HIV Form</title>
  <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">
  <style>
    .feedback {
      margin-top: 15px;
      font-weight: bold;
    }
  </style>
</head>

<body>
  <div class="container mt-4">
    <form id="hivForm">
      <section class="questions">
        <div class="row">
          <div class="col-md-4">
            <details>
              <summary>
                Si positive, femme deja sous ARV<br>
                <label for="arv">N
                  <input type="radio" name="arv" value="0"></label>
                <label for="arv">P
                  <input type="radio" name="arv" value="1"></label><br>
              </summary>
            </details><br>

            <details>
              <summary>
                Test VIH du partenaire<br>
                <label for="hiv_part">N <input type="radio" name="hiv_part" value="0"></label>
                <label for="hiv_part">P <input type="radio" name="hiv_part" value="1"></label><br>
                <input type="date" class="form-control" name="hiv_date">
              </summary>
            </details>
          </div>

          <div class="col-md-4">
            <details>
              <summary>
                Refere dans le service de PMTCT<br>
                <label for="tmptcp">No <input type="radio" name="tmptcp" value="0"></label>
                <label for="tmptcp">Yes<input type="radio" name="tmptcp" id="tmptct" value="1"></label><br>
              </summary>
            </details><br>

            <details>
              <summary>
                Test Syphillis partenaire<br>
                <label for="syphillis">N <input type="radio" name="syphillis" value="0"></label>
                <label for="syphillis">P <input type="radio" name="syphillis" value="1"></label><br>
                <input type="date" class="form-control" name="syphillis_date">
              </summary>
            </details>
          </div>

          <div class="col-md-4">
            <details>
              <summary>
                2 eme test HIV<br>
                <label for="2nd_test">N
                  <input type="radio" name="2nd_test" value="0"></label>
                <label for="2nd_test">P
                  <input type="radio" name="2nd_test" value="1"></label><br>
                <input type="date" class="form-control" name="2nd_test_date">
              </summary>
            </details>

            <details>
              <summary>
                3 eme test HIV<br>
                <label for="3rd_test">N
                  <input type="radio" name="3rd_test" value="0"></label>
                <label for="3rd_test">P
                  <input type="radio" name="3rd_test" value="1"></label><br>
                <input type="date" class="form-control" name="3rd_test_date">
              </summary>
            </details>
          </div>
        </div>
      </section>
      <div id="feedback" class="feedback text-info"></div>
    </form>
  </div>

  <script>
    document.addEventListener("DOMContentLoaded", () => {
      const clientId = new URLSearchParams(window.location.search).get("client_id");
      const feedback = document.getElementById("feedback");
      const form = document.getElementById("hivForm");
      let saveTimer;

      // List of all fields that must be filled
      const requiredFields = ["arv", "hiv_part", "hiv_date", "tmptcp", "syphillis", "syphillis_date", "2nd_test", "2nd_test_date", "3rd_test", "3rd_test_date"];

      if (!clientId) {
        feedback.innerHTML = `<div class="text-danger">❌ Nta murwayi wahisemo</div>`;
        form.querySelectorAll("input").forEach(el => el.disabled = true);
        return;
      }

      // -------- Load Saved Data --------
      function loadSavedData() {
        fetch(base_url + `../app/api/cpn/save_obstrestic.php?client_id=${clientId}`)
          .then(res => res.json())
          .then(data => {
            if (data.success && data.data) {
              const savedData = data.data;
              for (const key in savedData) {
                const value = savedData[key];
                if (value === null || value === undefined) continue;

                // Fill inputs with existing values
                const inputs = form.querySelectorAll(`[name="${key}"]`);
                if (inputs.length > 0) {
                  if (inputs[0].type === "radio") {
                    const radioToCheck = form.querySelector(`input[name="${key}"][value="${value}"]`);
                    if (radioToCheck) radioToCheck.checked = true;
                  } else {
                    inputs[0].value = value;
                  }
                }
              }
            }
          })
          .catch(() => {
            feedback.innerHTML = `<div class="text-danger">❌ Failed to load saved data.</div>`;
          });
      }

      // -------- Check if all fields are filled --------
      function allFieldsFilled() {
        for (let field of requiredFields) {
          const elements = form.querySelectorAll(`[name="${field}"]`);
          if (elements.length === 0) continue;

          if (elements[0].type === "radio") {
            // Check if any radio is checked
            const checked = Array.from(elements).some(el => el.checked);
            if (!checked) return false;
          } else if (!elements[0].value.trim()) {
            return false;
          }
        }
        return true;
      }

      // -------- Save Data --------
      function saveData() {
        const formData = Object.fromEntries(new FormData(form).entries());
        formData.client_id = clientId;

        fetch(base_url + "/app/api/cpn/save_obstrestic.php", {
            method: "POST",
            headers: {
              "Content-Type": "application/json"
            },
            body: JSON.stringify(formData)
          })
          .then(res => res.json())
          .then(response => {
            if (response.success) {
              if (allFieldsFilled()) {
                feedback.innerHTML = `<div class="text-success">✅ amakuru yabistwe.</div>`;
              } else {
                feedback.innerHTML = `<div class="text-warning">⚠️ hari amakuru abura.</div>`;
              }
            } else {
              feedback.innerHTML = `<div class="text-danger">❌ ${response.message}</div>`;
            }
          })
          .catch(() => {
            feedback.innerHTML = `<div class="text-danger">❌ Network error while saving.</div>`;
          });
      }

      // -------- Auto-Save on Change --------
      form.querySelectorAll("input").forEach(input => {
        input.addEventListener("change", () => {
          clearTimeout(saveTimer);
          saveTimer = setTimeout(saveData, 800);
        });
      });

      // Load existing data on page load
      loadSavedData();
    });
  </script>



</body>

</html>