let servicesList = [];

async function fetchServices() {
  try {
    const response = await fetch(base_url + "../app/api/get_services.php");
    const data = await response.json();
    if (data.status === "success") {
      servicesList = data.data;
      console.log("Services loaded:", servicesList); // Debugging
    } else {
      console.error("Failed to fetch services:", data.message);
    }
  } catch (error) {
    console.error("Error fetching services:", error);
  }
}

async function fetchPatients(query = "") {
  try {
    const response = await fetch(
      base_url + `../app/api/get_client_by_any.php?any=${query}`
    );
    const data = await response.json();
    if (data.status === "success") {
      await fetchServices(); // Ensure services are loaded first
      displayPatients(data.data);
    } else {
      document.getElementById("receptionListTableBody").innerHTML = `
                <tr>
                    <td colspan="8" class="text-danger text-center">No patients found</td>
                </tr>`;
    }
  } catch (error) {
    console.error("Error fetching patients:", error);
  }
}

function displayPatients(patients) {
  let tableBody = document.getElementById("receptionListTableBody");
  tableBody.innerHTML = "";

  patients.forEach((patient) => {
    let today = new Date().toISOString().split("T")[0];
    let row = document.createElement("tr");

    row.innerHTML = `
            <td>${patient.patient_id}</td>
            <td>${patient.nida}</td>
            <td>${patient.beneficiary}</td>
            <td>${patient.upid}</td>
            <td>${patient.insurance}</td>
            <td><input type='date' class='form-control visit-date' value='${today}'></td>
            <td>
                <select class='form-control service'>
                    <option value=''>Select Service</option>
                </select>
            </td>
            <td>
                <a href='#' class='btn btn-primary btn-sm go-btn' data-id='${patient.patient_id}'>OK</a>
                <button class="btn btn-warning btn-sm" onclick="updatePatient('${patient.patient_id}')">Update</button>
            </td>
        `;

    let select = row.querySelector(".service");
    servicesList.forEach((service) => {
      let option = document.createElement("option");
      option.value = service.id;
      option.textContent = service.service;
      select.appendChild(option);
    });

    tableBody.appendChild(row);
  });

  $("#patientsTable").DataTable();
}

function updatePatient(id) {
  alert("Update patient: " + id);
}

fetchPatients(); // Fetch patients when the page loads
