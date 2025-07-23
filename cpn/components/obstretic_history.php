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
              <option value="1">Single</option>
              <option value="2">Married</option>
              <option value="3">Divorced</option>
              <option value="4">Widower</option>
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
            <input type="number" class="form-control mb-2" id="ddr" name="ddr" placeholder="DDR" required>
            <input type="number" class="form-control mb-2" id="dpa" name="dpa" placeholder="DPA" required>
            <input type="number" class="form-control mb-2" id="age_gestation" name="age_gestation" placeholder="Age gestation" required>
          </div>
        </div>
      </section>

      <div id="feedback" class="feedback"></div>
    </form>
  </div>

  <script>
    const form = document.getElementById('obstetricForm');
    const feedback = document.getElementById('feedback');

    // Get client_id from URL
    const urlParams = new URLSearchParams(window.location.search);
    const clientId = urlParams.get('client_id');

    console.log('Client ID from URL:', clientId);

    // Set client_id into the hidden input if it exists
    const clientInput = document.getElementById('client_id');
    if (clientInput && clientId) {
      clientInput.value = clientId;
    }

    form.querySelectorAll('input, select').forEach(element => {
      element.addEventListener('change', submitForm);
    });

    function submitForm() {
      const formData = new FormData(form);
      const jsonData = {};

      formData.forEach((value, key) => {
        jsonData[key] = value;
      });

      // Inject client_id from URL in case it's not in the formData
      if (!jsonData.client_id && clientId) {
        jsonData.client_id = clientId;
      }

      if (!jsonData.client_id) {
        showFeedback('❌ Missing client_id. Cannot submit.', 'danger');
        return;
      }

      console.log('Sending JSON:', jsonData);

      fetch('http://localhost/hie/medisoft/app/api/cpn/save_obstrestic.php', {
          method: 'POST',
          headers: {
            'Content-Type': 'application/json'
          },
          body: JSON.stringify(jsonData)
        })
        .then(response => {
          if (!response.ok) {
            throw new Error(`HTTP error! status: ${response.status}`);
          }
          return response.text();
        })
        .then(text => {
          try {
            const data = JSON.parse(text);
            console.log('Response:', data);
            if (data.success) {
              showFeedback('✅ ' + data.message, 'success');
            } else {
              showFeedback('❌ ' + data.message, 'danger');
            }
          } catch (err) {
            console.error('Invalid JSON response:', text);
            showFeedback('❌ Server returned invalid JSON.', 'info');
          }
        })
        .catch(error => {
          console.error('Fetch error:', error);
          showFeedback('❌ Error submitting data. Please try again.', 'info');
        });
    }

    function showFeedback(message, type) {
      feedback.innerHTML = `<div class="alert alert-${type}">${message}</div>`;
      setTimeout(() => {
        feedback.innerHTML = '';
      }, 3000);
    }
  </script>


</body>

</html>