document.addEventListener("DOMContentLoaded", () => {
  loadData(); // Load services and patients when the page loads
  injectUpdatePatientModal(); // Inject the update patient modal when the page loads
});

let servicesList = [];

// ✅ Fetch services and store them in servicesList
async function fetchServices() {
  try {
    const response = await fetch(base_url + "app/api/get_services.php");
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
      base_url + `app/api/get_client_by_any.php?any=${query}`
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
      <td style="white-space: nowrap;">${patient.nida}</td>
      <td>${patient.beneficiary}</td>
      <td style="white-space: nowrap;">${patient.upid}</td>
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

// Update & confirm functions (can be customized)
function updatePatient(patientId) {
  // Step 1: Fetch patient details by ID to populate the modal
  fetchPatientDetails(patientId);
}

// Fetch patient details by ID for update
async function fetchPatientDetails(patientId) {
  try {
    const response = await fetch(base_url + `app/api/get_patient_details.php?patient_id=${patientId}`);
    const text = await response.text(); // Get raw response text

    console.log("Response text:", text); // Log the response text

    const data = JSON.parse(text); // Now try to parse the raw response into JSON

    if (data.status === "success") {
      // Populate modal with fetched data
      populateUpdateModal(data.data);
      // Show modal
      const modal = new bootstrap.Modal(document.getElementById('patientUpdateModal'));
      modal.show();
    } else {
      alert("Failed to fetch patient details: " + data.message);
    }
  } catch (error) {
    console.error("Error fetching patient details:", error);
  }
}

// Populate the modal with fetched patient data
function populateUpdateModal(patient) {
  // Check and populate each field
  document.getElementById("updatePatientId").value = patient.patient_id || '';
  document.getElementById("updateBeneficiary").value = patient.beneficiary || '';
  document.getElementById("updateAge").value = patient.age || '';
  document.getElementById("updateSex").value = patient.sex === 1 ? "Male" : patient.sex === 2 ? "Female" : '';
  document.getElementById("updateNida").value = patient.nida || '';
  document.getElementById("updatePhone").value = patient.tel || '';
}

// Submit the update form
document.getElementById("updatePatientForm").onsubmit = async function (e) {
  e.preventDefault();

  const formData = new FormData(this);
  const patientId = formData.get("patient_id");

  try {
    const response = await fetch(base_url + "app/api/update_patient.php", {
      method: "POST",
      body: formData
    });

    const data = await response.json();
    if (data.status === "success") {
      alert("Patient updated successfully!");
      $('#patientUpdateModal').modal('hide'); // Hide the modal
      fetchPatients(); // Reload patients
    } else {
      alert("Failed to update patient.");
    }
  } catch (error) {
    console.error("Error updating patient:", error);
    alert("Error updating patient.");
  }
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

// Modal HTML Injection
function injectUpdatePatientModal() {
  const modalHTML = `
    <!-- Update Patient Modal -->
    <div class="modal fade" id="patientUpdateModal" tabindex="-1" aria-labelledby="patientUpdateModalLabel" aria-hidden="true">
      <div class="modal-dialog modal-lg" style="max-width: 800px; margin: auto;">
        <form id="updatePatientForm" class="modal-content">
          <div class="modal-header">
            <h5 class="modal-title" id="patientUpdateModalLabel">Update Patient</h5>
            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
          </div>
          <div class="modal-body">
            <input type="hidden" id="updatePatientId" name="patient_id">
            <div class="mb-3">
              <label for="updateBeneficiary" class="form-label">Beneficiary</label>
              <input type="text" class="form-control" id="updateBeneficiary" name="beneficiary">
            </div>
            <div class="mb-3">
              <label for="updateAge" class="form-label">Age</label>
              <input type="number" class="form-control" id="updateAge" name="age">
            </div>
            <div class="mb-3">
              <label for="updateSex" class="form-label">Sex</label>
              <select class="form-select" id="updateSex" name="sex">
                <option value="Male">Male</option>
                <option value="Female">Female</option>
              </select>
            </div>
            <div class="mb-3">
              <label for="updateNida" class="form-label">NIDA</label>
              <input type="text" class="form-control" id="updateNida" name="nida">
            </div>
            <div class="mb-3">
              <label for="updatePhone" class="form-label">Phone</label>
              <input type="text" class="form-control" id="updatePhone" name="tel">
            </div>
          </div>
          <div class="modal-footer">
            <button type="submit" class="btn btn-success">Save Changes</button>
            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
          </div>
        </form>
      </div>
    </div>
  `;
  
  // Append modal to the body of the document
  document.body.insertAdjacentHTML('beforeend', modalHTML);
}
