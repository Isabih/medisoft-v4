<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Obstetric History</title>
  <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">
  <style>
    fieldset { border-radius: 5px; }
    .form-section { background: #f9f9f9; border: 1px solid #ddd; border-radius: 8px; padding: 15px; }
    .feedback { margin-top: 10px; }
  </style>
</head>
<body>

<div class="container mt-4">
  <h4 class="mb-4">Obstetric History</h4>

  <form id="obstetricForm">
    <section class="form-section">
      <div class="row">
        <!-- Column 1 -->
        <div class="col-md-3">
          <select class="form-control mb-2" id="martial_status" name="martial_status" required>
            <option value="" selected>-- Select marital status--</option>
            <option value="1">Single</option>
            <option value="2">Married</option>
            <option value="3">Divorced</option>
            <option value="4">Widower</option>
          </select>

          <input type="text" class="form-control mb-2" id="gestite" name="gestite" placeholder="Gestite" required>

          <input type="text" class="form-control" id="parite" name="parite" placeholder="Parite" required>
        </div>

        <!-- Column 2 -->
        <div class="col-md-3">
          <input type="text" class="form-control mb-2" id="alive" name="alive" placeholder="Child alive" required>

          <input type="text" class="form-control mb-2" id="stillbirth" name="stillbirth" placeholder="Stillbirth" required>

          <input type="text" class="form-control" id="abortion" name="abortion" placeholder="Abortion" required>
        </div>

        <!-- Column 3 -->
        <div class="col-md-3">
          <input type="text" class="form-control mb-2" id="caesarian" name="caesarian" placeholder="Caesarian" required>

          <fieldset class="border p-2 mb-2">
            <legend class="text-info" style="font-size: medium;">Last Born</legend>
            <input type="date" class="form-control mb-2" id="last_born_bd" name="last_born_bd" required>

            <div>
              Yes <input type="radio" name="last_born" value="yes" required>
              No <input type="radio" name="last_born" value="no">
            </div>
          </fieldset>
        </div>

        <!-- Column 4 -->
        <div class="col-md-3">
          <input type="text" class="form-control mb-2" id="ddr" name="ddr" placeholder="DDR" required>

          <input type="text" class="form-control mb-2" id="dpa" name="dpa" placeholder="DPA" required>

          <input type="text" class="form-control" id="age_gestation" name="age_gestation" placeholder="Age gestation" required>
        </div>
      </div>
    </section>

    <div id="feedback" class="feedback"></div>
  </form>
</div>

<script>
  const form = document.getElementById('obstetricForm');
  const feedback = document.getElementById('feedback');

  // Attach change listener to all inputs/selects/radios in the form
  form.querySelectorAll('input, select').forEach(element => {
    element.addEventListener('change', submitForm);
  });

  function submitForm() {
    const formData = new FormData(form);
    const jsonData = {};

    formData.forEach((value, key) => {
      jsonData[key] = value;
    });

    fetch('http://localhost/hie/medisoft/app/api/cpn/save_obstrestic.php', {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json'
      },
      body: JSON.stringify(jsonData)
    })
    .then(response => response.json())
    .then(data => {
      if (data.success) {
        showFeedback('✅ Data saved successfully.', 'success');
        console.log('Saved data:', data.data);
      } else {
        showFeedback(`❌ Failed to save data: ${data.message}`, 'danger');
      }
    })
    .catch(error => {
      console.error('Error submitting data:', error);
      showFeedback('❌ Error submitting data. Please try again.', 'danger');
    });
  }

  function showFeedback(message, type) {
    feedback.innerHTML = `<div class="alert alert-${type}">${message}</div>`;
    setTimeout(() => { feedback.innerHTML = ''; }, 3000);
  }
</script>

</body>
</html>
