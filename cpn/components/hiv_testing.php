<?php
$client_id = $_GET['client_id'] ?? '';
?>

<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8">
  <title>Obstetric Info</title>
  <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">
  <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
  <style>
    .feedback {
      margin-top: 15px;
    }
  </style>
</head>

<body>
<div class="container mt-4">
  <input type="hidden" id="client_id" value="<?= htmlspecialchars($client_id) ?>">

  <form id="obstetricForm">
    <section class="questions">
      <div class="row">

        <div class="col-md-4">
          <details>
            <summary>
              Si positive, femme deja sous ARV<br>
              yes <input type="radio" name="arv" value="1" required>
              no <input type="radio" name="arv" value="0"><br>
            </summary>
          </details><br>

          <details>
            <summary>
              Test VIH du partenaire<br>
              N <input type="radio" name="hiv_part" value="0" required>
              P <input type="radio" name="hiv_part" value="1"><br>
              <input type="date" class="form-control" id="hiv_date" name="hiv_date" required>
            </summary>
          </details>
        </div>

        <div class="col-md-4">
          <details>
            <summary>
              Refere dans le service de PMTCT<br>
              yes <input type="radio" name="tmptct" value="1" required>
              no <input type="radio" name="tmptct" value="0"><br>
            </summary>
          </details><br>

          <details>
            <summary>
              Test Syphillis partenaire<br>
              N <input type="radio" name="syphillis" value="0" required>
              P <input type="radio" name="syphillis" value="1"><br>
              <input type="date" class="form-control" id="syphillis_date" name="syphillis_date" required>
            </summary>
          </details>
        </div>

        <div class="col-md-4">
          <details>
            <summary>
              2 eme test HIV<br>
              N <input type="radio" name="2nd_test" value="1" required>
              P <input type="radio" name="2nd_test" value="0"><br>
              <input type="date" class="form-control" id="2nd_test_date" name="2nd_test_date" required>
            </summary>
          </details>

          <details>
            <summary>
              3 eme test HIV<br>
              N <input type="radio" name="3rd_test" value="0" required>
              P <input type="radio" name="3rd_test" value="1"><br>
              <input type="date" class="form-control" id="3rd_test_date" name="3rd_test_date" required>
            </summary>
          </details>
        </div>

      </div>
    </section>
    <div id="feedback" class="feedback"></div>
  </form>
</div>

<script>
  document.addEventListener('change', function () {
    const form = document.getElementById('obstetricForm');
    const formData = new FormData(form);
    const data = {};

    for (const [key, value] of formData.entries()) {
      data[key] = value;
    }

    data.client_id = document.getElementById('client_id').value;

    if (!data.client_id) {
      showFeedback("❌ Client ID is missing from URL", "danger");
      return;
    }

    fetch('http://localhost/hie/medisoft/app/api/cpn/save_obstrestic.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify(data)
    })
      .then(res => res.json())
      .then(response => {
        if (response.success) {
          showFeedback('✅ ' + response.message, 'success');
        } else {
          showFeedback('❌ ' + response.message, 'danger');
        }
      })
      .catch(error => {
        console.error('Saving failed:', error);
        showFeedback('❌ Error saving data.', 'danger');
      });
  });

  function showFeedback(message, type) {
    const el = document.getElementById('feedback');
    el.innerHTML = `<div class="alert alert-${type}">${message}</div>`;
  }
</script>

</body>
</html>
