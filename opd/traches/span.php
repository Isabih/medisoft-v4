<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8">
  <title>Display Plaintes</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>

<body class="p-4">

  <h4>Client Plaintes</h4>

  <!-- SPAN where plaintes will appear -->
  <span id="plaintesSpan" class="d-block mb-3"></span>

  <script>
    // ---------------------------
    // LOAD PLAINTES ON PAGE LOAD
    // ---------------------------
    document.addEventListener("DOMContentLoaded", function() {
      const client_id = 19; // you can change if needed
      const date = "2025-11-27";

      const url = `http://localhost/hie/medisoft/app/api/plaintes/plaintes_api.php?mode=initial&client_id=${client_id}&date=${date}`;

      fetch(url)
        .then(res => res.json())
        .then(data => {
          const span = document.getElementById("plaintesSpan");

          if (!Array.isArray(data) || data.length === 0) {
            span.innerHTML = `<span class="badge bg-secondary">No plaintes</span>`;
            return;
          }

          // Build the badge list
          let html = "";
          data.forEach(item => {
            html += `<span class="badge bg-primary me-1 mb-1">${item.plainte}</span>`;
          });

          span.innerHTML = html;
        })
        .catch(err => {
          console.error("Error loading plaintes:", err);
          document.getElementById("plaintesSpan").innerHTML =
            `<span class="badge bg-danger">Failed to load</span>`;
        });
    });
  </script>

</body>

</html>