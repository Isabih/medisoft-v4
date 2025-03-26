document.addEventListener("DOMContentLoaded", () => {
  loadData(); // Load services and patients when the page loads
});

let servicesList = [];

// ✅ Fetch services and store them in servicesList
async function fetchServices() {
  try {
    const response = await fetch("http://localhost/medisoft/app/api/get_services.php");
    const data = await response.json();
    if (data.status === "success") {
      servicesList = data.data;
      console.log("Services loaded:", servicesList);
    } else {
      console.error("Failed to fetch services:", data.message);
    }
  } catch (error) {
    console.error("Error fetching services:", error);
  }
}

// ✅ Fetch patients by search query
async function fetchPatients(query = "") {
  try {
    const response = await fetch(`http://localhost/medisoft/app/api/get_client_by_any.php?any=${query}`);
    const data = await response.json();
    if (data.status === "success") {
      displayPatients(data.data);
    } else {
      showNoPatientsMessage();
    }
  } catch (error) {
    console.error("Error fetching patients:", error);
  }
}

// ✅ Fetch patients by ID
async function fetchPatientsCode(query = "") {
  try {
    const response = await fetch(`http://localhost/medisoft/app/api/get_client_by_client_id.php?code=${query}`);
    const data = await response.json();
    if (data.status === "success") {
      displayPatients(data.data);
    } else {
      showNoPatientsMessage();
    }
  } catch (error) {
    console.error("Error fetching patients:", error);
  }
}

// ✅ Display message when no patients are found
function showNoPatientsMessage() {
  document.getElementById("patientsTableBody").innerHTML = `
    <tr>
      <td colspan="10" class="text-danger text-center">
        <span class="py-2 px-4">Click the + ADD New Patient button on your right</span>
      </td>
    </tr>
  `;
}

// ✅ Display patients in the table
function displayPatients(patients) {
  let tableBody = document.getElementById("patientsTableBody");
  tableBody.innerHTML = ""; // Clear previous data

  patients.forEach((patient) => {
    let today = new Date().toISOString().split("T")[0];

    // Create row
    let row = document.createElement("tr");
    row.innerHTML = `
      <td>${patient.patient_id}</td>
      <td>${patient.nida}</td>
      <td>${patient.beneficiary}</td>
      <td>${patient.upid}</td>
      <td>${patient.age}</td>
      <td>${patient.sex}</td>
      <td>${patient.insurance}</td>
      <td><input type='date' class='form-control visit-date' value='${today}'></td>
      <td>
        <select class='form-control service' data-id='${patient.insurance}'>
          <option value=''>Select Service</option>
        </select>
      </td>
      <td>
        <a href='#' class='btn btn-primary btn-sm go-btn' data-id='${patient.patient_id}'>OK</a>
        <button class="btn btn-warning btn-sm" onclick="updatePatient('${patient.patient_id}')">Update</button>
      </td>
    `;

    // Append row to table
    tableBody.appendChild(row);

    // Populate service dropdown
    let select = row.querySelector(".service");
    servicesList.forEach((service) => {
      let option = document.createElement("option");
      option.value = service.id;
      option.textContent = service.service;
      select.appendChild(option);
    });
  });
}

// ✅ Load services first, then fetch patients
async function loadData() {
  await fetchServices(); // Make sure services are ready before fetching patients
  fetchPatients(); // Now fetch and display patients
}

// Delegate event to dynamically created "Go" buttons
$(document).on("click", ".go-btn", function (e) {
  e.preventDefault();
  
  let row = $(this).closest("tr");
  let client_id = $(this).data("id"); // Get patient ID
  let date = row.find(".visit-date").val(); // Get selected date
  let service_id = row.find(".service").val(); // Get selected service

  if (!service_id || service_id === "") {
    alert("Please select a service before proceeding!");
    return;
  }

  // Redirect to details page with required parameters
  window.location.href = `details.php?code1=${client_id}&date=${date}&service=${service_id}`;
});

$(document).on("change", ".service", function () {
  let row = $(this).closest("tr");
  let client_id = row.find(".go-btn").data("id"); // Patient ID
  let service_id = $(this).val(); // Selected Service
  let date = row.find(".visit-date").val(); // Selected Date

  if (!service_id) {
    alert("Please select a valid service.");
    return;
  }

  // Send data to the backend via AJAX
  $.ajax({
    url: "http://localhost/medisoft/app/api/add_service.php",
    type: "POST",
    data: {
      client_id: client_id,
      service_id: service_id,
      date: date,
    },
    success: function (response) {
      let data = JSON.parse(response);
      if (data.status === "success") {
        // alert("Service added successfully!");
        
        // Store the selected service in localStorage to retain it
        localStorage.setItem(`service_${client_id}`, service_id);
        
      } else {
        alert("Failed to add service: " + data.message);
      }
    },
    error: function () {
      alert("Error connecting to the server.");
    },
  });
});

// On page load, restore the selected service from localStorage
$(document).ready(function () {
  $(".service").each(function () {
    let row = $(this).closest("tr");
    let client_id = row.find(".go-btn").data("id");
    let storedService = localStorage.getItem(`service_${client_id}`);

    if (storedService) {
      $(this).val(storedService); // Restore the service selection
    }
  });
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



