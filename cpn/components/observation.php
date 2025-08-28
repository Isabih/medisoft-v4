<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Observation Form</title>
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">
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
document.addEventListener("DOMContentLoaded", () => {
    const clientId = new URLSearchParams(window.location.search).get('client_id');
    const obsField = document.getElementById("observation");
    const feedback = document.getElementById("obsFeedback");
    let saveTimer;

    if (!clientId) {
        feedback.innerHTML = `<div class="alert alert-danger">❌ No client ID found in URL</div>`;
        obsField.disabled = true;
        return;
    }

    // Load existing observation
    fetch(`http://localhost/hie/medisoft/app/api/cpn/save_obstrestic.php?client_id=${clientId}&date=${today}`)
        .then(res => res.json())
        .then(data => {
            if (data.success && data.data) {
                obsField.value = data.data.observation || '';
            }
        })
        .catch(() => {
            feedback.innerHTML = `<div class="alert alert-danger">❌ Could not load observation.</div>`;
        });

    // Auto-save when typing
    obsField.addEventListener("input", () => {
        clearTimeout(saveTimer);
        saveTimer = setTimeout(() => {
            fetch("http://localhost/hie/medisoft/app/api/cpn/save_obstrestic.php", {
                method: "POST",
                headers: { "Content-Type": "application/json" },
                body: JSON.stringify({
                    client_id: clientId,
                    observation: obsField.value
                })
            })
            .then(res => res.json())
            .then(data => {
                if (data.success) {
                    feedback.innerHTML = `<div class="alert alert-success">✅ Saved successfully</div>`;
                } else {
                    feedback.innerHTML = `<div class="alert alert-danger">❌ ${data.message || 'Save failed'}</div>`;
                }
            })
            .catch(() => {
                feedback.innerHTML = `<div class="alert alert-danger">❌ Error saving data</div>`;
            });
        }, 800);
    });
});
</script>

</body>
</html>
