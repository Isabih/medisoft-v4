<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Observation Form</title>
  <meta name="viewport" content="width=device-width, initial-scale=1">
</head>
<body>

  <section class="questions my-4">
    <div class="container">
      <div class="row justify-content-center">
        <div class="col-md-6">
          <div class="card shadow-sm border-0">
            <div class="card-body bg-light">
              <h6 class="card-title mb-3">Observation</h6>
              <textarea id="observation" class="form-control" rows="4" placeholder="Enter your observation..."></textarea>
            </div>
          </div>
          <div id="obsFeedback" class="mt-3"></div>
        </div>
      </div>
    </div>
  </section>


  <script>
    window.addEventListener("DOMContentLoaded", () => {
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

      // Utility to debounce input activity
      const debounce = (func, delay) => {
        let timer;
        return (...args) => {
          clearTimeout(timer);
          timer = setTimeout(() => func.apply(this, args), delay);
        };
      };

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
              feedbackDiv.innerHTML = `<div class="alert alert-success">observation saved successfully ✔️</div>`;
            } else {
              feedbackDiv.innerHTML = `<div class="alert alert-danger">${data.message || "Saving failed."}</div>`;
            }
          })
          .catch(error => {
            console.error("Auto-save error:", error);
            feedbackDiv.innerHTML = `<div class="alert alert-danger">Connection error. Please try again later.</div>`;
          });
      }, 1500);

      // Trigger auto-save on input
      textarea.addEventListener("input", autoSave);
    });
  </script>

</body>
</html>
