document.addEventListener("DOMContentLoaded", () => {
  loadData(); // Load services and patients when the page loads
});

let servicesList = [];

// ✅ Fetch services and store them in servicesList
async function fetchServices() {
  try {
    const response = await fetch(
      "http://localhost/hie/medisoft/app/api/get_services.php"
    );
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
    const response = await fetch(
      `http://localhost/hie/medisoft/app/api/get_client_by_any.php?any=${query}`
    );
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
    const response = await fetch(
      `http://localhost/hie/medisoft/app/api/get_client_by_client_id.php?code=${query}`
    );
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
      <td>${patient.chef}</td>
      <td>${patient.age}</td>
      <td>${patient.sex}</td>
      <td>${patient.insurance}</td>
      <td><input type='date' class='form-control visit-date' value='${today}'></td>
      <td>
        <select class='form-control service' data-id='${patient.service}'>
          <option value=''>Select Service</option>
        </select>
      </td>
      <td>
        <a href='#' class='btn btn-primary btn-sm go-btn h6' data-id='${patient.patient_id}'>OK</a>
        <button class="btn btn-warning btn-sm h6" onclick="updatePatient('${patient.patient_id}')">Update</button>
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
// $(document).on("click", ".go-btn", function (e) {
//   e.preventDefault();
//   let client_id = $(this).data("id"); // Get patient ID
//   let date = $(this).closest("tr").find(".visit-date").val(); // Get selected date
//   let service_id = $(this).closest("tr").find(".service").val(); // Get selected service
//   if (!service_id) {
//     alert("Please select a service before proceeding!");
//     return;
//   }
//   window.location.href = `detail/details.php?client_id=${client_id}&date=${date}&service=${service_id}`;
// });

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

$(document).on("click", ".go-btn", function (e) {
  e.preventDefault();

  let row = $(this).closest("tr");
  let client_id = $(this).data("id"); // Patient ID
  let service_id = row.find(".service").val(); // Selected Service
  let date = row.find(".visit-date").val(); // Selected Date

  if (!service_id) {
    alert("Please select a valid service.");
    return;
  }

  // First, insert the service via AJAX
  $.ajax({
    url: "http://localhost/hie/medisoft/app/api/add_service.php",
    type: "POST",
    data: {
      client_id: client_id,
      service_id: service_id,
      date: date,
    },
    success: function (response) {
      // let data = JSON.parse(response);
      if (response.status === "success") {
        // Redirect to details page after successful insert
        window.location.href = `detail/details.php?client_id=${client_id}&date=${date}&service=${service_id}`;
      } else if (response.status === "exists") {
        // redirect manually or show a message
        window.location.href = `detail/details.php?client_id=${response.client_id}&date=${response.date}&service=${response.service_id}`;
      } else {
        alert("Failed to add service: " + data.message);
      }
    },
    error: function () {
      alert("Error connecting to the server.");
    },
  });
});

// unpaid / new service
$(document).ready(function () {
  loadPaymentStatus(); // <-- automatically call it when page is ready
});

function loadPaymentStatus() {
  const selectedDate =
    getUrlParam("date") || new Date().toISOString().split("T")[0];
  $("#selected-date-label").text(selectedDate);

  $.ajax({
    url: "http://localhost/hie/medisoft/app/api/payment_status.php",
    method: "GET",
    data: {
      date: selectedDate,
    },
    dataType: "json",
    success: function (response) {
      let paid = 0;
      let unpaid = 0;
      let rows = "";

      if (Array.isArray(response)) {
        response.forEach((client, index) => {
          const isPaid = client.payment_status === "Paid";
          const badge = isPaid
            ? "<span class='badge bg-success p-2 text-white'>Paid</span>"
            : "<span class='badge bg-danger p-2 text-white'>Not Paid</span>";

          if (isPaid) paid++;
          else unpaid++;

          const servedAt = new Date(client.token_start).toLocaleTimeString([], {
            hour: "2-digit",
            minute: "2-digit",
            hour12: false,
          });

          rows += `
            <tr>
              <td>${index + 1}</td>
              <td>${client.client_id}</td>
              <td>${client.beneficiary}</td>
              <td>${client.upid}</td>
              <td>${client.service}</td>
              <td>${servedAt}</td>
              <td>${badge}</td>
              
            </tr>
          `;
        });
      } else {
        rows = `
          <tr>
            <td colspan="8" class="text-center text-muted">No data found</td>
          </tr>
        `;
      }

      $("#payment-status-body").html(rows);
      $("#payment-summary").html(`
        <span class="badge bg-success me-2 p-2 text-white">Paid: <font size="+1">${paid}</font></span>
        <span class="badge bg-danger p-2 text-white">Not Paid: <font size="+1">${unpaid}</font></span>
      `);
    },
    error: function (xhr, status, error) {
      alert("Failed to load payment status.\n" + xhr.responseText);
    },
  });
}

function getUrlParam(key) {
  const urlParams = new URLSearchParams(window.location.search);
  return urlParams.get(key);
}

function getQueryParam(key) {
  const urlParams = new URLSearchParams(window.location.search);
  return urlParams.get(key);
}
