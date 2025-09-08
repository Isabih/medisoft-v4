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
              <input type="radio" name="accompany" value="0">&nbsp;<label for="accompany"> No</label>
              <input type="radio" name="accompany" value="1">&nbsp;<label for="accompany">Yes</label>  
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
              <input type="radio" name="accompany_fp" value="0">&nbsp;F 
              <input type="radio" name="accompany_fp" value="1">&nbsp;P
            </fieldset>
          </div>
        </div>
      </section>

      <div class="feedback" id="feedback"></div>
    </form>
  </div>

<script>
document.addEventListener('DOMContentLoaded', function () {
  const form = document.getElementById('accompanimentForm');
  const clientId = document.getElementById('client_id').value;
  const feedback = document.getElementById('feedback');
  const today = new Date().toISOString().split('T')[0];

  if (!clientId) {
    feedback.innerHTML = `<div class="alert alert-danger">⚠️ sunira inyuma uhitemo uwivuza.</div>`;
    form.querySelectorAll('input, select').forEach(el => el.disabled = true);
    return;
  }

  function showFeedback(message, type = 'success') {
    feedback.innerHTML = `<div class="alert alert-${type}">${message}</div>`;
    setTimeout(() => { feedback.innerHTML = ''; }, 4000);
  }

  // Load saved data (prefill)
  fetch(`http://localhost/hie/medisoft/app/api/cpn/save_obstrestic.php?client_id=${clientId}&date=${today}`)
    .then(res => res.json())
    .then(data => {
      console.log('Load response:', data); // 👈 debug
      if (data.success && data.data) {
        const saved = data.data;
        if (saved.accompany !== null) {
          form.querySelector(`input[name="accompany"][value="${saved.accompany}"]`)?.click();
        }
        if (saved.accompany_hiv !== null) {
          form.querySelector('#accompany_hiv').value = saved.accompany_hiv;
        }
        if (saved.accompany_fp !== null) {
          form.querySelector(`input[name="accompany_fp"][value="${saved.accompany_fp}"]`)?.click();
        }
      }
    })
    .catch(() => showFeedback('⚠️ Failed to load saved data.', 'danger'));

  // Auto-save data when user changes input
  form.addEventListener('change', function () {
    const formData = {
      client_id: clientId,
      date: today,
      accompany: form.querySelector('input[name="accompany"]:checked')?.value || null,
      accompany_hiv: form.querySelector('#accompany_hiv').value || null,
      accompany_fp: form.querySelector('input[name="accompany_fp"]:checked')?.value || null
    };

    if (!formData.accompany_hiv) {
      showFeedback('⚠️ banza uhitemo HIV result.', 'warning');
      return;
    }

    fetch('http://localhost/hie/medisoft/app/api/cpn/save_obstrestic.php', {
      method: 'POST',
      headers: { "Content-Type": "application/json" },
      body: JSON.stringify(formData)
    })
      .then(res => res.json())
      .then(data => {
        console.log('Save response:', data); // 👈 debug
        if (data.success) {
          showFeedback('✅ Data saved successfully!');
        } else {
          showFeedback(`⚠️ ${data.message || 'Failed to save data.'}`, 'danger');
        }
      })
      .catch(() => showFeedback('⚠️ Server error while saving data.', 'danger'));
  });
});
</script>





</body>

</html>
