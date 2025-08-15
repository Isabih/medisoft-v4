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
    window.addEventListener("DOMContentLoaded", async () => {
      const textarea = document.getElementById("observation");
      const feedbackDiv = document.getElementById("obsFeedback");
      const urlParams = new URLSearchParams(window.location.search);
      const clientId = urlParams.get("client_id");

      // Format today's date as YYYY-MM-DD
      // const today = new Date().toISOString().split("T")[0];

      if (!clientId) {
        feedbackDiv.innerHTML = `<div class="alert alert-danger">Missing client ID in URL.</div>`;
        textarea.disabled = true;
        return;
      }

      let lastValue = "";

      // 1️⃣ Prefill saved observation on page load
      try {
        const res = await fetch(`http://localhost/hie/medisoft/app/api/cpn/save_obstrestic.php?client_id=${clientId}`);
        if (!res.ok) throw new Error(`HTTP error ${res.status}`);
        const data = await res.json();

        if (data && data.observation) {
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
          headers: { "Content-Type": "application/json" },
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
