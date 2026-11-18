<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>UPID Batch Dashboard</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>
  <div class="container py-5">
    <h2 class="mb-4">UPID Batch Dashboard</h2>

    <div class="card shadow rounded-4">
      <div class="card-body">
        <p>Click the button below to process UPID generation and insertion.</p>
        <button id="runBatch" class="btn btn-primary mb-3">
          Run UPID Batch
        </button>
        <div id="resultArea" class="alert alert-info d-none"></div>
      </div>
    </div>
  </div>

  <script>
    document.getElementById("runBatch").addEventListener("click", function () {
      const resultArea = document.getElementById("resultArea");
      resultArea.classList.add("d-none");
      resultArea.classList.remove("alert-success", "alert-danger");
      resultArea.textContent = "Processing...";
      resultArea.classList.remove("d-none");

      fetch(base_url + "app/api/process_upids.php")
        .then(response => response.json())
        .then(data => {
          resultArea.textContent = data.message || "No response received.";
          resultArea.classList.add(data.status === "success" ? "alert-success" : "alert-danger");
        })
        .catch(error => {
          resultArea.textContent = "Error: " + error;
          resultArea.classList.add("alert-danger");
        });
    });
  </script>
</body>
</html>
