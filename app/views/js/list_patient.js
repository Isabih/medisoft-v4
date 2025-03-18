// Function to fetch and display patients
function fetchPatients(query = "") {
  fetch(`http://localhost/medisoft/app/api/get_client_by_any.php?any=${query}`)
    .then((response) => response.json())
    .then((data) => {
      if (data.status === "success") {
        displayPatients(data.data);
      } else {
        document.getElementById("patientsTableBody").innerHTML = `
        <tr>
        <td colspan="9" class="text-danger text-center">
        <span class="py-2 px-4">Click the + ADD New Patient button on your right</span>
        </td>
        </tr>
        `;
      }
    })
    .catch((error) => console.error("Error fetching patients:", error));
}
function fetchPatientsCode(query = "") {
  fetch(
    `http://localhost/medisoft/app/api/get_client_by_client_id.php?code=${query}`
  )
    .then((response) => response.json())
    .then((data) => {
      if (data.status === "success") {
        displayPatients(data.data);
      } else {
        document.getElementById("patientsTableBody").innerHTML = `
        <tr>
        <td colspan="9" class="text-danger text-center">
        <span class="py-2 px-4">Click the + ADD New Patient button on your right</span>
        </td>
        </tr>
        `;
      }
    })
    .catch((error) => console.error("Error fetching patients:", error));
}

// Function to display patients in table
function displayPatients(patients) {
  let tableBody = document.getElementById("patientsTableBody");
  tableBody.innerHTML = "";

  patients.forEach((patient) => {
    let today = new Date().toISOString().split("T")[0];
    let row = `
    <tr>
    <td>${patient.client_id}</td>
    <td>${patient.patient_id}</td>
    <td>${patient.nida}</td>
    <td>${patient.beneficiary}</td>
    <td>${patient.upid}</td>
    <td>${patient.age}</td>
    <td>${patient.sex}</td>
    <td>${patient.insurance}</td>
    <td><input type='date' class='form-control visit-date' value='${today}'></td>
    <td>
    <a href='#' class='btn btn-primary btn-sm go-btn' data-id='${patient.patient_id}'>OK</a>
    <button class="btn btn-warning btn-sm" onclick="updatePatient('${patient.patient_id}')">Update</button>
    </td>
    </tr>
    `;
    tableBody.innerHTML += row;
  });
}

// Delegate event to dynamically created "Go" buttons
$(document).on("click", ".go-btn", function (e) {
  e.preventDefault();
  let client_id = $(this).data("id");
  let date = $(this).closest("tr").find(".visit-date").val(); // Get selected date
  window.location.href = `details.php?code=${client_id}&date=${date}`;
});
// Update & confirm functions (can be customized)
function updatePatient(clientId) {
  alert("Updating patient with ID: " + clientId);
}

function confirmPatient(clientId) {
  alert("Confirmed patient with ID: " + clientId);
}

// Live search function
document.addEventListener("DOMContentLoaded", function () {
  fetchPatients(); // Load patients on page load
  document.getElementById("searchInput").addEventListener("keyup", function () {
    fetchPatients(this.value.trim());
  });
  document
    .getElementById("searchInputCode")
    .addEventListener("keyup", function () {
      fetchPatientsCode(this.value.trim());
    });
});
