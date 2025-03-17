<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Patient List</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
  <script>
    // Function to fetch and display patients
    function fetchPatients(query = "") {
      fetch(`http://localhost/medisoft/app/api/get_client_by_any.php?any=${query}`)
        .then(response => response.json())
        .then(data => {
          if (data.status === "success") {
            displayPatients(data.data);
          } else {
            document.getElementById("patientsTableBody").innerHTML =
              `<tr><td colspan="8" class="text-danger text-center">${data.message}</td></tr>`;
          }
        })
        .catch(error => console.error("Error fetching patients:", error));
    }
    function fetchPatientsCode(query = "") {
      fetch(`http://localhost/medisoft/app/api/get_client_by_client_id.php?code=${query}`)
        .then(response => response.json())
        .then(data => {
          if (data.status === "success") {
            displayPatients(data.data);
          } else {
            document.getElementById("patientsTableBody").innerHTML =
              `<tr><td colspan="8" class="text-danger text-center">${data.message}</td></tr>`;
          }
        })
        .catch(error => console.error("Error fetching patients:", error));
    }

    // Function to display patients in table
    function displayPatients(patients) {
      let tableBody = document.getElementById("patientsTableBody");
      tableBody.innerHTML = "";

      patients.forEach(patient => {
        let row = `
                    <tr>
                        <td>${patient.client_id}</td>
                        <td>${patient.patient_id}</td>
                        <td>${patient.nida}</td>
                        <td>${patient.beneficiary}</td>
                        <td>${patient.age}</td>
                        <td>${patient.sex}</td>
                        <td>${patient.insurance}</td>
                        <td>
                            <button class="btn btn-primary btn-sm" onclick="updatePatient('${patient.client_id}')">Update</button>
                            <button class="btn btn-success btn-sm" onclick="confirmPatient('${patient.client_id}')">OK</button>
                        </td>
                    </tr>
                `;
        tableBody.innerHTML += row;
      });
    }

    // Update & confirm functions (can be customized)
    function updatePatient(clientId) {
      alert("Updating patient with ID: " + clientId);
    }

    function confirmPatient(clientId) {
      alert("Confirmed patient with ID: " + clientId);
    }

    // Live search function
    document.addEventListener("DOMContentLoaded", function() {
      fetchPatients(); // Load patients on page load
      document.getElementById("searchInput").addEventListener("keyup", function() {
        fetchPatients(this.value.trim());
      });
      document.getElementById("searchInputCode").addEventListener("keyup", function() {
        fetchPatientsCode(this.value.trim());
      });
    });
  </script>
</head>

<body class="bg-light p-4">

  <div class="container">
    <h2 class="text-center mb-4">Patient List</h2>

    <!-- Live Search -->
    <div class="mb-3 d-flex">
      <input type="text" id="searchInput" class="form-control mr-2" placeholder="Search by NIDA, UPID, or Name...">
      <input type="text" id="searchInputCode" class="form-control mx-2" placeholder="Search by CODE...">
    </div>

    <!-- Patient Table -->
    <div class="table-responsive">
      <table class="table table-bordered table-striped">
        <thead class="table-dark">
          <tr>
            <th>Cl.ID</th>
            <th>Code</th>
            <th>NIDA</th>
            <th>Beneficiary</th>
            <th>Age</th>
            <th>Sex</th>
            <th>Insurance</th>
            <th>Actions</th>
          </tr>
        </thead>
        <tbody id="patientsTableBody">
          <tr>
            <td colspan="8" class="text-center">Loading...</td>
          </tr>
        </tbody>
      </table>
    </div>
  </div>

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>

</html>