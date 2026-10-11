<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8">
  <title>Accompaniment Form</title>

  <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">
  <style>
    .form-section {
      background: #f9f9f9;
      border: 1px solid #ddd;
      padding: 10px;
    }

    .feedback {
      margin-top: 10px;
    }

    fieldset {
      border-radius: 5px;
    }
  </style>
</head>

<body>

  <div class="container mt-4">
    <form id="accompanimentForm">
      <input type="hidden" id="client_id" value="<?= $_GET['client_id'] ?? '' ?>">

      <section class="form-section">
        <div class="row">
          <!-- Accompany -->
          <div class="col-md-6">
            <fieldset class="border p-3">
              <legend>Accompaniment</legend>

              <label>Accompany:</label><br>

              <label for="accompany"><input type="radio" name="accompany" value="0">&nbsp; No</label>
              <label for="accompany"><input type="radio" name="accompany" value="1">&nbsp;Yes</label>
            </fieldset>
          </div>

          <!-- HIV Result and FP Selection -->
          <div class="col-md-6">
            <fieldset class="border p-3">
              <legend>HIV & FP Information</legend>

              <div class="form-group">
                <label for="accompany_hiv">HIV Result:</label>
                <select class="form-control" id="accompany_hiv" name="accompany_hiv" required>
                  <option value="">-- Select result --</option>
                  <option value="0">Negative</option>
                  <option value="1">Positive</option>
                  <option value="2">Not done</option>
                </select>
              </div>

              <label>FP Selection:</label><br>
              <label for="accompany_fp"><input type="radio" name="accompany_fp" value="0">&nbsp;F</label>
              <label for="accompany_fp"><input type="radio" name="accompany_fp" value="1">&nbsp;P</label>
            </fieldset>
          </div>
        </div>
      </section>

      <div class="feedback" id="feedback"></div>
    </form>
  </div>
  <script>
    document.addEventListener("DOMContentLoaded", async function() {
      const form = document.getElementById("accompanimentForm");
      const feedbackDiv = document.getElementById("feedback");
      const clientId = document.getElementById("client_id").value;

      // If no client_id, disable all inputs and radios
      if (!clientId) {
        feedbackDiv.innerHTML = `<div class="alert alert-danger">Missing client ID in URL.</div>`;
        const allInputs = form.querySelectorAll('input, select');
        allInputs.forEach(input => input.disabled = true);
        return;
      }

      // 1️⃣ Prefill form on page load
      try {
        const res = await fetch(base_url + `../app/api/cpn/save_obstrestic.php?client_id=${clientId}`);
        const data = await res.json();

        if (data && data.success && data.data) {
          const saved = data.data;

          // Accompany radio
          if (saved.accompany !== undefined) {
            const radio = form.querySelector(`input[name="accompany"][value="${saved.accompany}"]`);
            if (radio) radio.checked = true;
          }

          // HIV select
          if (saved.accompany_hiv !== undefined) {
            const hivSelect = document.getElementById("accompany_hiv");
            if (hivSelect) hivSelect.value = saved.accompany_hiv;
          }

          // FP radio
          if (saved.accompany_fp !== undefined) {
            const fpRadio = form.querySelector(`input[name="accompany_fp"][value="${saved.accompany_fp}"]`);
            if (fpRadio) fpRadio.checked = true;
          }
        }
      } catch (err) {
        console.error("Error preloading form data:", err);
      }

      // 2️⃣ Auto-save logic (debounced)
      const debounce = (fn, delay) => {
        let timer;
        return (...args) => {
          clearTimeout(timer);
          timer = setTimeout(() => fn.apply(this, args), delay);
        };
      };

      const autoSave = debounce(() => {
        const accompany = form.querySelector('input[name="accompany"]:checked')?.value;
        const accompany_hiv = document.getElementById("accompany_hiv")?.value;
        const accompany_fp = form.querySelector('input[name="accompany_fp"]:checked')?.value;

        // Require at least accompany to be selected
        if (accompany === undefined) return;

        const payload = {
          client_id: clientId,
          accompany,
          accompany_hiv,
          accompany_fp
        };

        fetch(base_url + "app/api/cpn/save_obstrestic.php", {
            method: "POST",
            headers: {
              "Content-Type": "application/json"
            },
            body: JSON.stringify(payload)
          })
          .then(res => res.json())
          .then(resp => {
            if (resp.success) {
              feedbackDiv.innerHTML = `<div class="alert alert-success">${resp.message || 'Data saved successfully ✔️'}</div>`;
            } else {
              feedbackDiv.innerHTML = `<div class="alert alert-danger">${resp.message || 'Failed to save data.'}</div>`;
            }
          })
          .catch(err => {
            console.error("Auto-save error:", err);
            feedbackDiv.innerHTML = `<div class="alert alert-danger">Connection error. Please try again.</div>`;
          });
      }, 1000);

      // Attach change event to all inputs
      const inputs = form.querySelectorAll('input, select');
      inputs.forEach(input => input.addEventListener('change', autoSave));
    });
  </script>

</body>

</html>