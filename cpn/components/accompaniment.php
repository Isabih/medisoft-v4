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
              <input type="radio" name="accompany" value="0"> No
              <input type="radio" name="accompany" value="1"> Yes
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
window.addEventListener("DOMContentLoaded", async () => {
  const textarea = document.getElementById("observation");
  const feedbackDiv = document.getElementById("obsFeedback");
  const urlParams = new URLSearchParams(window.location.search);
  const clientId = urlParams.get("client_id");

  if (!clientId) {
    feedbackDiv.innerHTML = `<div class="alert alert-danger">Missing client ID in URL.</div>`;
    textarea.disabled = true;
    return;
  }

  let lastValue = "";

  // 1️⃣ Prefill saved observation on page load
  try {
    const res = await fetch(`http://localhost/hie/medisoft/app/api/cpn/save_obstrestic.php?client_id=${clientId}&action=get`);
    if (!res.ok) throw new Error(`HTTP error ${res.status}`);
    const data = await res.json();

    if (data && data.success && data.observation) {
      textarea.value = data.observation;
      lastValue = data.observation.trim();
    }
  } catch (err) {
    console.error("Error loading observation:", err);
  }

  // Utility: debounce
  const debounce = (func, delay) => {
    let timer;
    return (...args) => {
      clearTimeout(timer);
      timer = setTimeout(() => func.apply(this, args), delay);
    };
  };

  // 2️⃣ Auto-save on change
  const autoSave = debounce(() => {
    const currentValue = textarea.value.trim();
    if (currentValue === "" || currentValue === lastValue) return;

    fetch("http://localhost/hie/medisoft/app/api/cpn/save_obstrestic.php", {
        method: "POST",
        headers: {
          "Content-Type": "application/json"
        },
        body: JSON.stringify({
          client_id: clientId,
          observation: currentValue
        })
      })
      .then(response => {
        if (!response.ok) throw new Error("HTTP error " + response.status);
        return response.json();
      })
      .then(data => {
        if (data.success) {
          lastValue = currentValue;
          feedbackDiv.innerHTML = `<div class="alert alert-success">Observation saved successfully ✔️</div>`;
        } else {
          feedbackDiv.innerHTML = `<div class="alert alert-danger">${data.message || "Saving failed."}</div>`;
        }
      })
      .catch(error => {
        console.error("Auto-save error:", error);
        feedbackDiv.innerHTML = `<div class="alert alert-danger">Connection error. Please try again later.</div>`;
      });
  }, 1500);

  textarea.addEventListener("input", autoSave);
});
</script>


</body>

</html>
