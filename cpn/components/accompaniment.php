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
      <!-- <input type="hidden" id="visit_date" value="<?= $date ?>"> -->

      <section class="form-section">
        <div class="row">
          <!-- Accompany and Visit on Conduct -->
          <div class="col-md-6">
            <fieldset class="border p-3">
              <legend>Accompaniment</legend>

              <label>Accompany:</label><br>
              <input type="radio" name="accompany" value="0"> No
              <input type="radio" name="accompany" value="1"> Yes
<!-- 
              <div class="form-group mt-3">
                <label for="accompany_on">Visit on Conduct:</label>
                <select class="form-control" id="accompany_on" name="accompany_on" required>
                  <option value="">-- Select conduct --</option>
                  <option value="0">1st conduct</option>
                  <option value="1">2nd conduct</option>
                  <option value="2">3rd conduct</option>
                </select>
              </div> -->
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
              <input type="radio" name="accompany_fp" value="0"> F
              <input type="radio" name="accompany_fp" value="1"> P
            </fieldset>
          </div>
        </div>
      </section>

      <div class="feedback" id="feedback"></div>
    </form>
  </div>

<script>
  // Collect data from the form and return a JSON object
  function getAccompanimentData() {
    const form = document.getElementById("accompanimentForm");

    const accompany = form.querySelector('input[name="accompany"]:checked');
    const accompany_fp = form.querySelector('input[name="accompany_fp"]:checked');

    return {
      client_id: document.getElementById("client_id")?.value || "",
      accompany: accompany ? accompany.value : "",
      accompany_on: form.accompany_on.value,
      accompany_hiv: form.accompany_hiv.value,
      accompany_fp: accompany_fp ? accompany_fp.value : ""
    };
  }

  // Submit the data to your API using fetch
  function submitAccompanimentForm() {
    const jsonData = getAccompanimentData();

    // Optional validation
    if (!jsonData.accompany || !jsonData.accompany_on || !jsonData.accompany_hiv || !jsonData.accompany_fp) {
      showFeedback("❌ Please complete all fields.", "danger");
      return;
    }

    fetch("http://localhost/hie/medisoft/app/api/cpn/save_obstrestic.php", {
      method: "POST",
      headers: {
        "Content-Type": "application/json"
      },
      body: JSON.stringify(jsonData)
    })
    .then(response => response.json())
    .then(data => {
      if (data.success) {
        showFeedback("✅ " + data.message, "success");
      } else {
        showFeedback("❌ " + data.message, "danger");
      }
    })
    .catch(error => {
      console.error("Fetch error:", error);
      showFeedback("❌ Error submitting data. Please try again.", "info");
    });
  }

  // Fetch previously saved data and prefill the form
  function fetchAndPopulateForm() {
    const clientId = document.getElementById("client_id")?.value || "";
    if (!clientId) return;

    fetch(`http://localhost/hie/medisoft/app/api/cpn/save_obstrestic.php?client_id=${clientId}`)
      .then(response => response.json())
      .then(result => {
        if (result.success && result.data) {
          const data = result.data;

          if (data.accompany !== undefined) {
            const radio = document.querySelector(`input[name="accompany"][value="${data.accompany}"]`);
            if (radio) radio.checked = true;
          }

          if (data.accompany_fp !== undefined) {
            const radio = document.querySelector(`input[name="accompany_fp"][value="${data.accompany_fp}"]`);
            if (radio) radio.checked = true;
          }

          document.getElementById("accompany_on").value = data.accompany_on ?? "";
          document.getElementById("accompany_hiv").value = data.accompany_hiv ?? "";
        }
      })
      .catch(error => {
        console.error("Error fetching data:", error);
      });
  }

  // Display feedback to user
  function showFeedback(message, type) {
    const feedback = document.getElementById("feedback");
    feedback.innerHTML = `<div class="alert alert-${type}">${message}</div>`;
    setTimeout(() => {
      feedback.innerHTML = "";
    }, 3000);
  }

  // Attach event listeners on page load
  document.addEventListener("DOMContentLoaded", function () {
    const form = document.getElementById("accompanimentForm");
    const fields = form.querySelectorAll('input[name="accompany"], input[name="accompany_fp"], #accompany_on, #accompany_hiv');

    fields.forEach(field => {
      field.addEventListener("change", submitAccompanimentForm);
    });

    fetchAndPopulateForm(); // ⬅️ Fetch existing data on load
  });
</script>






</body>

</html>
