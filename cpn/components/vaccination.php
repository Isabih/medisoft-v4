<?php
$client_id = $_GET['client_id'] ?? '';
?>
<html>
<head></head>
  <body>
<section class="questions p-4 border rounded bg-light">
  <form id="vaccinationForm" class="needs-validation" novalidate>
    <input type="hidden" name="client_id" id="client_id">

    <div class="row g-3">
      <div class="col-md-4" id="td1-wrapper">
        <label for="vac_date" class="form-label">TD1</label>
        <input type="date" class="form-control" id="vac_date" name="vac_date" required>
        <div class="invalid-feedback">Please provide the TD1 date.</div>
      </div>

      <div class="col-md-4" id="td2-wrapper" style="display: none;">
        <label for="vac_date1" class="form-label">TD2</label>
        <input type="date" class="form-control" id="vac_date1" name="vac_date1" required>
        <div class="invalid-feedback">Please provide the TD2 date.</div>
      </div>

      <div class="col-md-4" id="td3-wrapper" style="display: none;">
        <label for="vac_date2" class="form-label">TD3</label>
        <input type="date" class="form-control" id="vac_date2" name="vac_date2" required>
        <div class="invalid-feedback">Please provide the TD3 date.</div>
      </div>
    </div>
  </form>

  <div id="feedback" class="mt-4"></div>
</section>

<script>
document.addEventListener('DOMContentLoaded', async () => {
  const td1 = document.getElementById('vac_date');
  const td2 = document.getElementById('vac_date1');
  const td3 = document.getElementById('vac_date2');

  const td2Wrapper = document.getElementById('td2-wrapper');
  const td3Wrapper = document.getElementById('td3-wrapper');
  const feedback = document.getElementById('feedback');

  const today = new Date().toISOString().split('T')[0];
  [td1, td2, td3].forEach(input => input.setAttribute('min', today));

  const clientId = new URLSearchParams(window.location.search).get('client_id');
  if (!clientId) {
    showFeedback('❌ client_id not found in URL.', 'danger');
    return;
  }
  document.getElementById('client_id').value = clientId;

  // Load saved values
  try {
    const response = await fetch(`http://localhost/hie/medisoft/app/api/cpn/save_obstrestic.php?client_id=${clientId}`);
    const result = await response.json();

    if (result.success && result.data) {
      const data = result.data;

      if (data.vac_date) {
        td1.value = data.vac_date;
        td2Wrapper.style.display = 'block';
      }
      if (data.vac_date1) {
        td2.value = data.vac_date1;
        td3Wrapper.style.display = 'block';
      }
      if (data.vac_date2) {
        td3.value = data.vac_date2;
      }
    }
  } catch (err) {
    console.error(err);
    showFeedback('❌ Could not load saved data.', 'danger');
  }

  // Event listeners for saving fields independently
  td1.addEventListener('change', async () => {
    const saved = await saveField('vac_date', td1.value, clientId);
    if (saved) td2Wrapper.style.display = 'block';
  });

  td2.addEventListener('change', async () => {
    const saved = await saveField('vac_date1', td2.value, clientId);
    if (saved) td3Wrapper.style.display = 'block';
  });

  td3.addEventListener('change', async () => {
    await saveField('vac_date2', td3.value, clientId);
  });

  async function saveField(field, value, clientId) {
    if (!value) return false;

    const data = {
      client_id: clientId,
      [field]: value
    };

    try {
      const response = await fetch('http://localhost/hie/medisoft/app/api/cpn/save_obstrestic.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(data)
      });

      const result = await response.json();
      if (result.success) {
        showFeedback(`✅ ${field.toUpperCase()} saved.`, 'success');
        return true;
      } else {
        showFeedback(`❌ Failed to save: ${result.message}`, 'danger');
        return false;
      }
    } catch (err) {
      console.error(err);
      showFeedback('❌ Network error occurred.', 'danger');
      return false;
    }
  }

  function showFeedback(message, type) {
    feedback.innerHTML = `
      <div class="alert alert-${type} alert-dismissible fade show" role="alert">
        ${message}
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
      </div>
    `;
    setTimeout(() => feedback.innerHTML = '', 4000);
  }
});
</script>
  </body>
  </html>
