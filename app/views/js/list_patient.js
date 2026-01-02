// app/views/js/list_patient.js
// ✅ Single-source script for: load services, search patients, OK(add service+redirect), Update modal, Permanent Delete

(function () {
  // ---- Safety: base_url must exist (declared in header.php)
  if (typeof base_url === "undefined") {
    console.error("base_url is not defined. Check header.php base_url script block.");
    return;
  }

  // ---- Globals
  let servicesList = [];

  // =========================
  // Boot
  // =========================
  document.addEventListener("DOMContentLoaded", () => {
    // Load services first, then load patients
    loadData();

    // Inject update modal once
    injectUpdatePatientModal();

    // Wire live search if inputs exist
    const searchAny = document.getElementById("searchInput");
    if (searchAny) {
      searchAny.addEventListener("keyup", function () {
        fetchPatients(this.value.trim());
      });
    }

    const searchCode = document.getElementById("searchInputCode");
    if (searchCode) {
      searchCode.addEventListener("keyup", function () {
        fetchPatientsCode(this.value.trim());
      });
    }
  });

  // =========================
  // Fetch Services
  // =========================
  async function fetchServices() {
    try {
      const response = await fetch(base_url + "app/api/get_services.php");
      const data = await response.json();
      if (data.status === "success") {
        servicesList = Array.isArray(data.data) ? data.data : [];
        console.log("Services loaded:", servicesList);
      } else {
        console.error("Failed to fetch services:", data.message);
      }
    } catch (error) {
      console.error("Error fetching services:", error);
    }
  }

  // =========================
  // Fetch Patients
  // =========================
  async function fetchPatients(query = "") {
    try {
      const response = await fetch(
        base_url + `app/api/get_client_by_any.php?any=${encodeURIComponent(query)}`
      );
      const data = await response.json();
      if (data.status === "success") {
        displayPatients(data.data || []);
      } else {
        showNoPatientsMessage();
      }
    } catch (error) {
      console.error("Error fetching patients:", error);
      showNoPatientsMessage("Network/server error.");
    }
  }

  async function fetchPatientsCode(query = "") {
    try {
      const response = await fetch(
        base_url +
          `app/api/get_client_by_client_id.php?code=${encodeURIComponent(query)}`
      );
      const data = await response.json();
      if (data.status === "success") {
        displayPatients(data.data || []);
      } else {
        showNoPatientsMessage();
      }
    } catch (error) {
      console.error("Error fetching patients:", error);
      showNoPatientsMessage("Network/server error.");
    }
  }

  function showNoPatientsMessage(customMsg) {
    const msg =
      customMsg ||
      "Click the + ADD New Patient button on your right";

    const body = document.getElementById("patientsTableBody");
    if (!body) return;

    body.innerHTML = `
      <tr>
        <td colspan="10" class="text-danger text-center">
          <span class="py-2 px-4">${msg}</span>
        </td>
      </tr>
    `;
  }

  // =========================
  // Render Table
  // =========================
  function displayPatients(patients) {
    const tableBody = document.getElementById("patientsTableBody");
    if (!tableBody) return;

    tableBody.innerHTML = "";

    patients.forEach((patient) => {
      const today = new Date().toISOString().split("T")[0];

      const row = document.createElement("tr");
      row.innerHTML = `
        <td>${escapeHtml(patient.patient_id ?? "")}</td>
        <td style="white-space: nowrap;">${escapeHtml(patient.nida ?? "")}</td>
        <td>${escapeHtml(patient.beneficiary ?? "")}</td>
        <td style="white-space: nowrap;">${escapeHtml(patient.upid ?? "")}</td>
        <td>${escapeHtml(patient.chef ?? "")}</td>
        <td>${escapeHtml(patient.age ?? "")}</td>
        <td>${escapeHtml(patient.sex ?? "")}</td>
        <td>${escapeHtml(patient.insurance ?? "")}</td>
        <td><input type="date" class="form-control visit-date" value="${today}"></td>
        <td>
          <select class="form-control service">
            <option value="">Select Service</option>
          </select>
        </td>
        <td style="white-space: nowrap;">
          <a href="#" class="btn btn-primary btn-sm go-btn" data-id="${escapeAttr(
            patient.patient_id ?? ""
          )}">OK</a>
          <button type="button" class="btn btn-warning btn-sm update-btn" data-id="${escapeAttr(
            patient.patient_id ?? ""
          )}">Update</button>
          <button type="button" class="btn btn-danger btn-sm delete-btn" data-id="${escapeAttr(
            patient.patient_id ?? ""
          )}">Delete</button>
        </td>
      `;

      tableBody.appendChild(row);

      // Populate services dropdown
      const select = row.querySelector(".service");
      if (select) {
        servicesList.forEach((service) => {
          const option = document.createElement("option");
          option.value = service.id;
          option.textContent = service.service;
          select.appendChild(option);
        });
      }
    });
  }

  // =========================
  // Load data
  // =========================
  async function loadData() {
    await fetchServices();
    fetchPatients();
  }

  // =========================
  // OK button (Add service + redirect)
  // =========================
  $(document).on("click", ".go-btn", function (e) {
    e.preventDefault();

    const row = $(this).closest("tr");
    const client_id = $(this).data("id");
    const service_id = row.find(".service").val();
    const date = row.find(".visit-date").val();

    if (!service_id) {
      alert("Please select a valid service.");
      return;
    }

    $.ajax({
      url: base_url + "app/api/add_service.php",
      type: "POST",
      data: { client_id, service_id, date },
      success: function (responseText) {
        let data;
        try {
          data =
            typeof responseText === "string"
              ? JSON.parse(responseText)
              : responseText;
        } catch (err) {
          alert("Could not parse response from server.");
          console.error("Parse error:", err, responseText);
          return;
        }

        if (data.status === "success") {
          window.location.href = `detail/details.php?client_id=${client_id}&date=${date}&service=${service_id}`;
        } else if (data.status === "exists") {
          window.location.href = `detail/details.php?client_id=${data.client_id}&date=${data.date}&service=${data.service_id}`;
        } else {
          alert("Failed: " + (data.message || "Unknown error"));
        }
      },
      error: function () {
        alert("Server error. Please try again later.");
      },
    });
  });

  // =========================
  // Update Button -> Open modal
  // =========================
  $(document).on("click", ".update-btn", function () {
    const patientId = $(this).data("id");
    if (!patientId) return;
    fetchPatientDetails(patientId);
  });

  async function fetchPatientDetails(patientId) {
    try {
      const response = await fetch(
        base_url + `app/api/get_patient_details.php?patient_id=${encodeURIComponent(patientId)}`
      );
      const text = await response.text();
      const data = JSON.parse(text);

      if (data.status === "success") {
        populateUpdateModal(data.data || {});
        const modalEl = document.getElementById("patientUpdateModal");
        if (modalEl && window.bootstrap) {
          const modal = new bootstrap.Modal(modalEl);
          modal.show();
        } else {
          // fallback for older bootstrap
          $("#patientUpdateModal").modal("show");
        }
      } else {
        alert("Failed to fetch patient details: " + (data.message || ""));
      }
    } catch (error) {
      console.error("Error fetching patient details:", error);
      alert("Network/server error.");
    }
  }

  function populateUpdateModal(patient) {
    // Basic fields
    setVal("updatePatientId", patient.patient_id || "");
    setVal("updateBeneficiary", patient.beneficiary || "");
    setVal("updateChef", patient.chef || "");
    setVal("updateFamille", patient.famille || "");
    setVal("updateAge", patient.age || "");
    setVal("updateSerie", patient.serie || "");
    setVal("updateAdherent", patient.adherent || "");
    setVal("updateNida", patient.nida || "");
    setVal("updateInsuranceCode", patient.insurance_code || "");
    setVal("updatePhone", patient.tel || "");

    // Sex select
    const sexEl = document.getElementById("updateSex");
    if (sexEl) {
      sexEl.value =
        patient.sex === 1 || patient.sex === "1"
          ? "Male"
          : patient.sex === 2 || patient.sex === "2"
          ? "Female"
          : "";
    }

    // Insurance select (load options then set)
    loadInsuranceOptions(patient.insurance_id || patient.insu_id || "");
  }

  function setVal(id, value) {
    const el = document.getElementById(id);
    if (el) el.value = value;
  }

  // =========================
  // Inject Update Modal + Submit
  // =========================
  function injectUpdatePatientModal() {
    // If already injected, stop
    if (document.getElementById("patientUpdateModal")) return;

    const modalHTML = `
      <div class="modal fade" id="patientUpdateModal" tabindex="-1" aria-labelledby="patientUpdateModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg" style="width: 80%; margin: auto;">
          <form id="updatePatientForm" class="modal-content">
            <div class="modal-header">
              <h5 class="modal-title" id="patientUpdateModalLabel">Update Patient</h5>
              <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>

            <div class="modal-body">
              <input type="hidden" id="updatePatientId" name="patient_id">

              <div class="row">
                <div class="col-md-6 mb-3">
                  <label class="form-label">Beneficiary</label>
                  <input type="text" class="form-control" id="updateBeneficiary" name="beneficiary">
                </div>
                <div class="col-md-6 mb-3">
                  <label class="form-label">Beneficiary ID</label>
                  <input type="text" class="form-control" id="updateFamille" name="famille">
                </div>
              </div>

              <div class="row">
                <div class="col-md-6 mb-3">
                  <label class="form-label">Chef</label>
                  <input type="text" class="form-control" id="updateChef" name="chef">
                </div>
                <div class="col-md-6 mb-3">
                  <label class="form-label">Insurance Code</label>
                  <input type="text" class="form-control" id="updateInsuranceCode" name="insurance_code">
                </div>
              </div>

              <div class="row">
                <div class="col-md-6 mb-3">
                  <label class="form-label">NIDA</label>
                  <input type="text" class="form-control" id="updateNida" name="nida">
                </div>
                <div class="col-md-6 mb-3">
                  <label class="form-label">Phone</label>
                  <input type="text" class="form-control" id="updatePhone" name="tel">
                </div>
              </div>

              <div class="row">
                <div class="col-md-6 mb-3">
                  <label class="form-label">Insurance</label>
                  <select class="form-control" id="updateInsurance" name="insu_id"></select>
                </div>
                <div class="col-md-6 mb-3">
                  <label class="form-label">Age</label>
                  <input type="date" class="form-control" id="updateAge" name="age">
                </div>
              </div>

              <div class="row">
                <div class="col-md-6 mb-3">
                  <label class="form-label">Sex</label>
                  <select class="form-control" id="updateSex" name="sex">
                    <option value="">Select</option>
                    <option value="Male">Male</option>
                    <option value="Female">Female</option>
                  </select>
                </div>
                <div class="col-md-6 mb-3">
                  <label class="form-label">Serie</label>
                  <input type="text" class="form-control" id="updateSerie" name="serie">
                </div>
              </div>

              <div class="row">
                <div class="col-md-6 mb-3">
                  <label class="form-label">Adherent</label>
                  <input type="text" class="form-control" id="updateAdherent" name="adherent">
                </div>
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

    document.body.insertAdjacentHTML("beforeend", modalHTML);

    // Submit handler (safe)
    const updateForm = document.getElementById("updatePatientForm");
    if (updateForm) {
      updateForm.onsubmit = async function (e) {
        e.preventDefault();

        const formData = new FormData(updateForm);

        // Convert sex back to numeric if your backend expects 1/2
        const sexValue = formData.get("sex");
        if (sexValue === "Male") formData.set("sex", 1);
        else if (sexValue === "Female") formData.set("sex", 2);

        try {
          const response = await fetch(base_url + "app/api/update_patient.php", {
            method: "POST",
            body: formData,
          });

          const text = await response.text();
          let data;
          try {
            data = JSON.parse(text);
          } catch {
            alert("Server returned invalid response:\n" + text);
            return;
          }

          if (data.status === "success") {
            $("#patientUpdateModal").modal("hide");
            fetchPatients();
          } else {
            alert("Failed to update patient: " + (data.message || "Unknown error"));
          }
        } catch (error) {
          console.error("Error updating patient:", error);
          alert("Network/server error.");
        }
      };
    }

    // Load insurance options initially
    loadInsuranceOptions("");
  }

  async function loadInsuranceOptions(selectedId = "") {
    try {
      const response = await fetch(base_url + "app/api/get_insurances.php");
      const insurances = await response.json();

      const insuranceSelect = document.getElementById("updateInsurance");
      if (!insuranceSelect) return;

      insuranceSelect.innerHTML = "";

      const placeholder = document.createElement("option");
      placeholder.textContent = "Select insurance";
      placeholder.disabled = true;
      placeholder.selected = !selectedId;
      insuranceSelect.appendChild(placeholder);

      if (Array.isArray(insurances)) {
        insurances.forEach((ins) => {
          const option = document.createElement("option");
          option.value = ins.id;
          option.textContent = `${ins.insurance} --> (${ins.percentage}%)`;
          if (String(ins.id) === String(selectedId)) {
            option.selected = true;
            placeholder.selected = false;
          }
          insuranceSelect.appendChild(option);
        });
      }
    } catch (err) {
      console.error("Failed to load insurances:", err);
    }
  }

  // =========================
  // ✅ Permanent Delete Patient (delegated)
  // =========================
  $(document).on("click", ".delete-btn", async function (e) {
    e.preventDefault();

    const patient_id = $(this).data("id");
    if (!patient_id) return;

    const ok = confirm(
      "PERMANENT DELETE!\n\nThis will remove the patient and related records.\nAre you sure?"
    );
    if (!ok) return;

    const btn = this;
    $(btn).prop("disabled", true).text("Deleting...");

    try {
      const res = await fetch(base_url + "app/api/ncds/delete_patient.php", {
        method: "POST",
        headers: {
          "Content-Type": "application/json",
          "X-CSRF-Token": window.CSRF_TOKEN || "",
        },
        body: JSON.stringify({ patient_id }),
      });

      const text = await res.text();
      let data;
      try {
        data = JSON.parse(text);
      } catch {
        alert("Server returned invalid response:\n" + text);
        $(btn).prop("disabled", false).text("Delete");
        return;
      }

      if (data.status === "success") {
        // remove row instantly
        $(btn).closest("tr").remove();
      } else {
        alert(data.message || "Delete failed.");
        $(btn).prop("disabled", false).text("Delete");
      }
    } catch (err) {
      console.error(err);
      alert("Network/server error.");
      $(btn).prop("disabled", false).text("Delete");
    }
  });

  // =========================
  // Helpers
  // =========================
  function escapeHtml(str) {
    return String(str)
      .replace(/&/g, "&amp;")
      .replace(/</g, "&lt;")
      .replace(/>/g, "&gt;")
      .replace(/"/g, "&quot;")
      .replace(/'/g, "&#039;");
  }
  function escapeAttr(str) {
    return String(str).replace(/"/g, "&quot;").replace(/'/g, "&#039;");
  }
})();
