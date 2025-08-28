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
            <!-- Replace with actual client ID from PHP -->
            <!-- <input type="hidden" value="<?= $code ?>" id="client_id" name="client_id" required> -->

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
            <input type="date" class="form-control mb-2" id="dpa" name="dpa" required readonly>
            <input type="number" class="form-control mb-2" id="age_gestation" name="age_gestation" placeholder="Age gestation" required readonly>
          </div>
        </div>
      </section>

      <div id="feedback" class="feedback"></div>
    </form>
  </div>

  <script>
    document.addEventListener('DOMContentLoaded', function() {
      const form = document.getElementById('obstetricForm');
      const feedback = document.getElementById('feedback');

      const urlParams = new URLSearchParams(window.location.search);
      const clientId = urlParams.get('client_id');

      // Set hidden input (if exists)
      const clientInput = document.getElementById('client_id');
      if (clientInput && clientId) {
        clientInput.value = clientId;
      }

      // Auto-fetch and populate saved data
      if (clientId) {
        fetch(`http://localhost/hie/medisoft/app/api/cpn/save_obstrestic.php?client_id=${clientId}`)
          .then(res => res.json())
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
          });
      }

      // Submit on input change
      form.querySelectorAll('input, select').forEach(element => {
        element.addEventListener('change', submitForm);
      });

      function submitForm() {
        const formData = new FormData(form);
        const jsonData = {};

        formData.forEach((value, key) => {
          jsonData[key] = value;
        });

        if (!jsonData.client_id && clientId) {
          jsonData.client_id = clientId;
        }

        if (!jsonData.client_id) {
          showFeedback('❌ Missing client_id. Cannot submit.', 'danger');
          return;
        }

        fetch('http://localhost/hie/medisoft/app/api/cpn/save_obstrestic.php', {
            method: 'POST',
            headers: {
              'Content-Type': 'application/json'
            },
            body: JSON.stringify(jsonData)
          })
          .then(response => {
            if (!response.ok) throw new Error(`HTTP error! status: ${response.status}`);
            return response.text();
          })
          .then(text => {
            try {
              const data = JSON.parse(text);
              if (data.success) {
                showFeedback('✅ ' + data.message, 'success');
              } else {
                showFeedback('❌ ' + data.message, 'danger');
              }
            } catch (err) {
              showFeedback('❌ Invalid server response.', 'info');
            }
          })
          .catch(error => {
            showFeedback('❌ Error submitting data.', 'info');
          });
      }

      function showFeedback(message, type) {
        feedback.innerHTML = `<div class="alert alert-${type}">${message}</div>`;
        setTimeout(() => {
          feedback.innerHTML = '';
        }, 3000);
      }

      // -----------------------------
      // DPA & AGE GESTATION Calculation (with auto-save)
      // -----------------------------
      const ddrInput = document.getElementById('ddr'); // Date of last menstruation
      const dpaInput = document.getElementById('dpa'); // Due date
      const ageGestationInput = document.getElementById('age_gestation'); // Gestational age in weeks

     function calculateDates() {
    const ddrDate = new Date(ddrInput.value);
    if (isNaN(ddrDate)) return; // Invalid date

    // Start from DDR
    let dpaDate = new Date(ddrDate);

    const month = ddrDate.getMonth(); // 0 = January

    if (month >= 0 && month <= 2) {
        // Jan - Mar: Add 9 months, 7 days
        dpaDate.setMonth(dpaDate.getMonth() + 9);
    } else {
        // Apr - Dec: Subtract 3 months, add 7 days
        dpaDate.setMonth(dpaDate.getMonth() - 3);
        dpaDate.setFullYear(dpaDate.getFullYear() + 1);
    }

    dpaDate.setDate(dpaDate.getDate() + 7); // always add 7 days

    // ✅ Auto-handles next year rollover
    dpaInput.value = dpaDate.toISOString().split('T')[0];

    // Calculate Age Gestation in weeks
    const today = new Date();
    const diffWeeks = Math.floor((today - ddrDate) / (1000 * 60 * 60 * 24 * 7));
    ageGestationInput.value = diffWeeks;

    // Auto-save after calculating
    submitForm();
}

      ddrInput.addEventListener('change', calculateDates);

      // Auto-trigger if pre-filled (e.g., editing existing record)
      if (ddrInput.value) calculateDates();
    });
  </script>


</body>

</html>