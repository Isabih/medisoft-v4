<?php
// Get client_id from URL
$client_id = $_GET['client_id'] ?? '';
if (!$client_id) {
  exit('Missing client_id.');
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Conducts Form</title>
  <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">
  <style>
    .form-section { background: #f9f9f9; border: 1px solid #ddd; border-radius: 8px; padding: 15px; }
    .feedback { margin-top: 10px; }
  </style>
</head>
<body>

<div class="container mt-4">
  <form id="conductForm">
    <!-- Hidden client_id -->
    <input type="hidden" id="client_id" value="<?= htmlspecialchars($client_id) ?>">

    <section class="form-section">
      <div class="row">
        <div class="col-md-4">
          <label for="contact" class="font-weight-bold">Conduct</label>
          <select class="form-control mt-2" id="contact" name="contact" required>
            <option value="">-- Select conduct --</option>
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
  document.addEventListener('DOMContentLoaded', function () {
    const form = document.getElementById('conductForm');
    const feedbackEl = document.getElementById('feedback');

    form.addEventListener('change', () => {
      const clientId = document.getElementById('client_id').value;
      const contact = document.getElementById('contact').value;

      if (!clientId || !contact) return;

      const payload = JSON.stringify({ client_id: clientId, contact });

      fetch('http://localhost/hie/medisoft/app/api/cpn/save_obstrestic.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: payload
      })
      .then(res => res.text())
      .then(text => {
        try {
          const data = JSON.parse(text);
          if (data.success) {
            showFeedback(`✅ ${data.message}`, 'success');
          } else {
            showFeedback(`❌ ${data.message}`, 'danger');
          }
        } catch (err) {
          console.error('Invalid JSON:', text);
          showFeedback('❌ Server returned invalid JSON.', 'warning');
        }
      })
      .catch(err => {
        console.error('Fetch error:', err);
        showFeedback('❌ Error submitting form. Try again.', 'danger');
      });
    });

    function showFeedback(message, type) {
      feedbackEl.innerHTML = `<div class="alert alert-${type}">${message}</div>`;
    }
  });
</script>

</body>
</html>
