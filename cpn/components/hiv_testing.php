<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8">
  <title>HIV Form</title>
  <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">
  <style>
    .feedback {
      margin-top: 15px;
      font-weight: bold;
    }
  </style>
</head>

<body>
  <div class="container mt-4">
    <form id="hivForm">
      <section class="questions">
        <div class="row">
          <div class="col-md-4">
            <details>
              <summary>
                Si positive, femme deja sous ARV<br>
                N <input type="radio" name="arv" value="0">
                P <input type="radio" name="arv" value="1"><br>
              </summary>
            </details><br>

            <details>
              <summary>
                Test VIH du partenaire<br>
                N <input type="radio" name="hiv_part" value="0">
                P <input type="radio" name="hiv_part" value="1"><br>
                <input type="date" class="form-control" name="hiv_date">
              </summary>
            </details>
          </div>

          <div class="col-md-4">
            <details>
              <summary>
                Refere dans le service de PMTCT<br>
                    <label for="tmptcp">no</label>
                <input type="radio" name="tmptcp" value="0">
                <label for="tmptcp">Yes</label>
                <input type="radio" name="tmptcp" id="tmptct" value="1"><br>
              </summary>
            </details><br>

            <details>
              <summary>
                Test Syphillis partenaire<br>
                N <input type="radio" name="syphillis" value="0">
                P <input type="radio" name="syphillis" value="1"><br>
                <input type="date" class="form-control" name="syphillis_date">
              </summary>
            </details>
          </div>

          <div class="col-md-4">
            <details>
              <summary>
                2 eme test HIV<br>
                N <input type="radio" name="second_test" value="0">
                P <input type="radio" name="second_test" value="1"><br>
                <input type="date" class="form-control" name="second_test_date">
              </summary>
            </details>

            <details>
              <summary>
                3 eme test HIV<br>
                N <input type="radio" name="third_test" value="0">
                P <input type="radio" name="third_test" value="1"><br>
                <input type="date" class="form-control" name="third_test_date">
              </summary>
            </details>
          </div>
        </div>
      </section>
      <div id="feedback" class="feedback text-info"></div>
    </form>
  </div>
  
<script>
  function getClientId() {
    const params = new URLSearchParams(window.location.search);
    return params.get("client_id");
  }

  function populateFormWithSavedData() {
    const client_id = getClientId();
    if (!client_id) return;

    fetch(`http://localhost/hie/medisoft/app/api/cpn/save_obstrestic.php?client_id=${client_id}`)
      .then(response => response.json())
      .then(result => {
        if (result.success && result.data) {
          const data = result.data;
          const form = document.getElementById('hivForm');

          for (const key in data) {
            const value = data[key];
            if (value === null || value === undefined) continue;

            const field = form.elements.namedItem(key);
            if (!field) continue;

            if (field.type === "radio") {
              const radio = form.querySelector(`input[name="${key}"][value="${value}"]`);
              if (radio) radio.checked = true;
            } else {
              field.value = value;
            }
          }
        }
      })
      .catch(error => {
        console.error("Error loading saved data:", error);
      });
  }

  function sendFormData() {
    const client_id = getClientId();
    const feedback = document.getElementById('feedback');

    if (!client_id) {
      feedback.innerHTML = '<span class="text-danger">⚠️ Missing client ID in URL</span>';
      return;
    }

    const form = document.getElementById('hivForm');
    const data = Object.fromEntries(new FormData(form).entries());
    data.client_id = client_id;

    fetch("http://localhost/hie/medisoft/app/api/cpn/save_obstrestic.php", {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json'
      },
      body: JSON.stringify(data)
    })
    .then(res => res.json())
    .then(response => {
      if (response.success) {
        feedback.innerHTML = '<span class="text-success">✅ ' + response.message + '</span>';
      } else {
        feedback.innerHTML = '<span class="text-danger">❌ ' + response.message + '</span>';
      }
    })
    .catch(() => {
      feedback.innerHTML = '<span class="text-danger">❌ Network error occurred.</span>';
    });
  }

  document.addEventListener("DOMContentLoaded", function () {
    populateFormWithSavedData();

    // Attach change listeners after form loads
    const formInputs = document.querySelectorAll('#hivForm input');
    formInputs.forEach(input => {
      input.addEventListener('change', sendFormData);
    });
  });
</script>

</body>

</html>
