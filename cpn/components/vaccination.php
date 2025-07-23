<!-- Bootstrap CSS -->
<!-- <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet"> -->

<section class="questions p-4 border rounded bg-light">

  <form id="vaccinationForm" class="needs-validation" novalidate>
    <!-- Hidden client_id (must be set dynamically in production) -->
    <input type="hidden" name="client_id" id="client_id" value="123">

    <div class="row g-3">
      <div class="col-md-4">
        <label for="vac_date" class="form-label">TD1</label>
        <input type="date" class="form-control" id="vac_date" name="vac_date" required>
        <div class="invalid-feedback">Please provide the TD1 date.</div>
      </div>
      <div class="col-md-4">
        <label for="vac_date1" class="form-label">TD2</label>
        <input type="date" class="form-control" id="vac_date1" name="vac_date1" required>
        <div class="invalid-feedback">Please provide the TD2 date.</div>
      </div>
      <div class="col-md-4">
        <label for="vac_date2" class="form-label">TD3</label>
        <input type="date" class="form-control" id="vac_date2" name="vac_date2" required>
        <div class="invalid-feedback">Please provide the TD3 date.</div>
      </div>
    </div>
  </form>

  <div id="feedback" class="mt-4"></div>
</section>

<script>
document.addEventListener('DOMContentLoaded', () => {
  const form = document.getElementById('vaccinationForm');
  const feedback = document.getElementById('feedback');
  const inputFields = ['vac_date', 'vac_date1', 'vac_date2'];

  inputFields.forEach(fieldId => {
    const input = document.getElementById(fieldId);
    input.addEventListener('change', handleSubmit);
  });

  async function handleSubmit() {
    // Form validation UI
    if (!form.checkValidity()) {
      form.classList.add('was-validated');
      return;
    }

    // Build JSON manually to ensure hidden fields are included
    const jsonData = {
      client_id: document.getElementById('client_id').value,
      vac_date: document.getElementById('vac_date').value,
      vac_date1: document.getElementById('vac_date1').value,
      vac_date2: document.getElementById('vac_date2').value
    };

    try {
      const response = await fetch('http://localhost/hie/medisoft/app/api/cpn/save_obstrestic.php', {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json'
        },
        body: JSON.stringify(jsonData)
      });

      const result = await response.json();

      if (result.success) {
        showFeedback('✅ Vaccination data saved successfully.', 'success');
        console.log('Saved data:', result.data);
      } else {
        document.getElementById('vac_date1').disabled = true;
        showFeedback(`❌ Failed to save: ${result.message}`, 'danger');
      }

    } catch (error) {
      console.error('Fetch error:', error);
      showFeedback('❌ A network error occurred. Please try again later.', 'danger');
    }
  }

  function showFeedback(message, type) {
    feedback.innerHTML = `
      <div class="alert alert-${type} alert-dismissible fade show" role="alert">
        ${message}
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
      </div>
    `;
    setTimeout(() => feedback.innerHTML = '', 4000);
  }
});
</script>
