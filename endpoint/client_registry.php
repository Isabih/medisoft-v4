<!DOCTYPE html>
<html lang="en">
<?php include __DIR__ . '/../encounters/hie_credential.php'; ?>

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Patient Lookup</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>

<body>
  <div class="container mt-5">
    <h2 class="text-center">Patient Registry Lookup</h2>
    <div class="card p-4 shadow-sm">
      <form id="lookupForm">
        <div class="mb-3">
          <label for="identifier" class="form-label">Enter Identifier:</label>
          <input type="text" id="identifier" class="form-control" placeholder="e.g., 241124-0029-7766" required>
        </div>
        <button type="submit" class="btn btn-primary w-100">Search</button>
      </form>
    </div>
    <div id="result" class="mt-4 d-none">
      <h3>Patient Details</h3>
      <table class="table table-striped">
        <tbody>
          <tr>
            <th>Full Name</th>
            <td id="fullName"></td>
          </tr>
          <tr>
            <th>Gender</th>
            <td id="gender"></td>
          </tr>
          <tr>
            <th>Birth Date</th>
            <td id="birthDate"></td>
          </tr>
          <tr>
            <th>Address</th>
            <td id="address"></td>
          </tr>
          <tr>
            <th>NID</th>
            <td id="nid"></td>
          </tr>
          <tr>
            <th>UPID</th>
            <td id="upid"></td>
          </tr>
        </tbody>
      </table>
    </div>
  </div>
  <script>
    document.getElementById('lookupForm').addEventListener('submit', function(event) {
      event.preventDefault();

      const identifier = document.getElementById('identifier').value;
      const url = `${hie_url}/clientregistry/Patient?identifier=${identifier}`;

      fetch(url, {
          method: 'GET',
          headers: {
            'Authorization': 'Basic ' + btoa('$hie_username:$hie_password')
          }
        })
        .then(response => response.json())
        .then(data => {
          if (data.total === 1) {
            const patient = data.entry[0].resource;
            document.getElementById('fullName').textContent = patient.name[0].family;
            document.getElementById('gender').textContent = patient.gender;
            document.getElementById('birthDate').textContent = patient.birthDate;
            document.getElementById('address').textContent = patient.address[0].line[0];
            document.getElementById('nid').textContent = patient.identifier.find(id => id.system === "NID").value;
            document.getElementById('upid').textContent = patient.identifier.find(id => id.system === "UPID").value;
            document.getElementById('result').classList.remove('d-none');
          } else {
            alert('Patient not found!');
          }
        })
        .catch(error => {
          console.error('Error:', error);
          alert('An error occurred while fetching data. Please try again.');
        });
    });
  </script>
  <script src="../bootstrap/js/bootstrap.bundle.min.js"></script>
</body>

</html>