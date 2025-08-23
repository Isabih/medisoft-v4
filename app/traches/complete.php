<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8">
  <title>Complete Button</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>

<body class="bg-light p-5">

  <div class="container">
    <h3>Update Completion</h3>
    <div class="mb-3">
      <label for="clientId" class="form-label">Client ID</label>
      <input type="number" class="form-control" id="clientId" placeholder="Enter client ID">
    </div>
    <div class="mb-3">
      <label for="clientDate" class="form-label">Date</label>
      <input type="date" class="form-control" id="clientDate">
    </div>
    <button id="completeBtn" class="btn btn-success">Mark as Complete</button>

    <div id="result" class="mt-4"></div>
  </div>

  <script>
    document.getElementById('completeBtn').addEventListener('click', () => {
      const code = document.getElementById('clientId').value;
      const date = document.getElementById('clientDate').value;
      const resultDiv = document.getElementById('result');

      if (!code || !date) {
        resultDiv.innerHTML = '<div class="alert alert-warning">Please enter both Client ID and Date.</div>';
        return;
      }

      const formData = new URLSearchParams();
      formData.append('code', code);
      formData.append('date', date);

      fetch('http://localhost/hie/medisoft/app/api/update_complete.php', {
          method: 'POST',
          headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
          },
          body: formData.toString()
        })
        .then(response => response.json())
        .then(data => {
          const alertType = data.status === 'success' ? 'success' : 'danger';
          resultDiv.innerHTML = `<div class="alert alert-${alertType}">${data.message}</div>`;
        })
        .catch(error => {
          resultDiv.innerHTML = `<div class="alert alert-danger">Request failed: ${error}</div>`;
        });
    });
  </script>
</body>

</html>