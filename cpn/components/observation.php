<!-- Bootstrap CSS (if not already included globally) -->
<!-- <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet"> -->

<!-- Observation Section -->
<section class="questions my-4">
  <div class="row justify-content-center">
    <div class="col-md-6">
      <div class="card shadow-sm border-0">
        <div class="card-body bg-light">
          <h6 class="card-title mb-3">Observation</h6>
          <!-- Hidden client_id (should be dynamic) -->
          <input type="hidden" id="client_id" value="123">
          <textarea id="observation" class="form-control" rows="4" placeholder="Enter your observation..."></textarea>
        </div>
      </div>
      <div id="obsFeedback" class="mt-3"></div>
    </div>
  </div>
</section>

<!-- JavaScript with fetch API -->
<script>
document.addEventListener('DOMContentLoaded', () => {
  const observationField = document.getElementById('observation');
  const clientIdField = document.getElementById('client_id');
  const feedbackContainer = document.getElementById('obsFeedback');

  observationField.addEventListener('blur', submitObservation);
  observationField.addEventListener('change', submitObservation);

  async function submitObservation() {
    const observation = observationField.value.trim();
    const clientId = clientIdField.value;

    if (!observation || !clientId) return;

    const data = {
      client_id: clientId,
      observation: observation
    };

    try {
      const response = await fetch('http://localhost/hie/medisoft/app/api/cpn/save_obstrestic.php', {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json'
        },
        body: JSON.stringify(data)
      });

      const result = await response.json();

      if (result.success) {
        showFeedback('✅ Observation saved successfully.', 'success');
        console.log('Saved:', result.data);
      } else {
        showFeedback(`❌ Failed to save: ${result.message}`, 'danger');
      }
    } catch (error) {
      console.error('Error saving observation:', error);
      showFeedback('❌ Network error occurred. Please try again later.', 'danger');
    }
  }

  function showFeedback(message, type) {
    feedbackContainer.innerHTML = `
      <div class="alert alert-${type} alert-dismissible fade show" role="alert">
        ${message}
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
      </div>
    `;
    setTimeout(() => feedbackContainer.innerHTML = '', 4000);
  }
});
</script>
