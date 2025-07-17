<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Conduct Form</title>
  <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">
  <style>
    .form-section { background: #f9f9f9; border: 1px solid #ddd; border-radius: 8px; padding: 15px; }
    .feedback { margin-top: 10px; }
  </style>
</head>
<body>

<div class="container mt-4">
  <form id="conductForm">
    <section class="form-section">
      <div class="row">
        <div class="col-md-4">
          <label for="term" class="font-weight-bold">Conduct</label>
          <select class="form-control mt-2" id="term" name="term" required>
            <option value="" selected>-- Select conduct --</option>
            <option value="2">2nd conduct</option>
            <option value="3">3rd conduct</option>
            <option value="4">4th conduct</option>
            <option value="5">5th conduct</option>
            <option value="6">6th conduct</option>
            <option value="7">7th conduct</option>
            <option value="8">8th conduct</option>
          </select>
        </div>
      </div>
    </section>

    <div id="feedback" class="feedback"></div>
  </form>
</div>

<script>
  const form = document.getElementById('conductForm');
  const feedback = document.getElementById('feedback');
  

  form.querySelectorAll('select').forEach(element => {
    element.addEventListener('change', submitForm);
  });

  function submitForm() {
    const formData = new FormData(form);
    const jsonData = {};

    formData.forEach((value, key) => {
      jsonData[key] = value;
    });

    fetch('http://localhost/hie/medisoft/app/api/cpn/save_obstrestic.php', {  // replace endpoint as needed
      method: 'POST',
      headers: {
        'Content-Type': 'application/json'
      },
      body: JSON.stringify(jsonData)
    })
    .then(response => response.json())
    .then(data => {
      if (data.success) {
        showFeedback('✅ Conduct saved successfully.', 'success');
        console.log('Saved data:', data.data);
      } else {
        showFeedback(`❌ Failed to save conduct: ${data.message}`, 'danger');
      }
    })
    .catch(error => {
      console.error('Error submitting conduct:', error);
      showFeedback('❌ Error submitting conduct. Please try again.', 'danger');
    });
  }

  function showFeedback(message, type) {
    feedback.innerHTML = `<div class="alert alert-${type}">${message}</div>`;
    setTimeout(() => { feedback.innerHTML = ''; }, 3000);
  }
</script>

</body>
</html>
