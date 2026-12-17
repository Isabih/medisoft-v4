document.addEventListener("DOMContentLoaded", () => {
  loadData(); // Load services and patients when the page loads
  injectUpdatePatientModal(); // Inject the update patient modal when the page loads
});
// Live search function
document.addEventListener("DOMContentLoaded", function () {
  // loadData() already loads patients after services are ready.
  document.getElementById("searchInput").addEventListener("keyup", function () {
    fetchPatients(this.value.trim());
  });
  document
    .getElementById("searchInputCode")
    .addEventListener("keyup", function () {
      fetchPatientsCode(this.value.trim());
    });
});
$(document).ready(function () {
  $(document).on("click", ".go-btn", function (e) {
    // alert("Go button clicked");
    e.preventDefault();

    const row = $(this).closest("tr");
    const client_id = $(this).data("id");
    const service_id = row.find(".service").val();
    const date = row.find(".visit-date").val();

    if (!service_id) {
      alert("Please select a valid service.");
      return;
    }

    console.log("Go Button Clicked", { client_id, service_id, date });
    $.ajax({
      url: base_url + "app/api/add_service.php",
      type: "POST",
      data: {
        client_id,
        service_id,
        date,
      },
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
        } else if (data.status === "updated") {
        alert("Response: " + data.status + " - " + (data.service_id) + " - " + (data.date) + " - " + (data.client_id));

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

/* -----------------------------------------------------------------------------
 * Pagination (11 Oct 2026). The two search APIs already page on the server
 * (?page=&limit=, answer { data, pagination: { current_page, limit, total_records,
 * total_pages } }) but the page never sent them, so only the first 30 patients
 * could ever be reached. The list now sends the page and the page size, and a
 * pager under the table (#patientsPager) drives it:
 *   mode 'any'  - the name / NIDA / UPID box (get_client_by_any.php, newest first)
 *   mode 'code' - the CODE box (get_client_by_client_id.php, code prefix)
 * fetchPatients() with no argument reloads the CURRENT query and page (used after an
 * update), a typed query goes back to page 1. Only the newest request may draw
 * (typing fast can no longer let a slow old answer overwrite a newer one).
 * ---------------------------------------------------------------------------*/
const PATIENT_PAGE_SIZES = [10, 20, 30, 50, 100];
const PATIENT_PAGE_KEY = "medisoft.reception.patientPageSize";
const patientList = { mode: "any", query: "", page: 1, size: 20, seq: 0, pages: 1, total: 0 };
try {
  const saved = parseInt(window.localStorage.getItem(PATIENT_PAGE_KEY), 10);
  if (PATIENT_PAGE_SIZES.includes(saved)) patientList.size = saved;
} catch (e) { /* storage blocked: keep the default */ }

async function loadPatientPage() {
  const mine = ++patientList.seq;
  const q = encodeURIComponent(patientList.query);
  const url = patientList.mode === "code"
    ? base_url + `app/api/get_client_by_client_id.php?code=${q}&page=${patientList.page}&limit=${patientList.size}`
    : base_url + `app/api/get_client_by_any.php?any=${q}&page=${patientList.page}&limit=${patientList.size}`;
  try {
    const response = await fetch(url, {
      credentials: "same-origin",
      cache: "no-store"
    });

    if (!response.ok) {
      throw new Error("Patient API HTTP " + response.status);
    }
    const data = await response.json();
    if (mine !== patientList.seq) return;               // a newer request is on its way
    if (data?.status === "success" && Array.isArray(data.data)) {
      const pg = data.pagination || {};
      patientList.total = parseInt(pg.total_records, 10) || data.data.length;
      patientList.pages = Math.max(1, parseInt(pg.total_pages, 10) || 1);
      if (patientList.page > patientList.pages) {         // e.g. the list got shorter: go to the last page
        patientList.page = patientList.pages;
        return loadPatientPage();
      }
      displayPatients(data.data);
      renderPatientPager(data.data.length);
    } else {
      patientList.total = 0;
      patientList.pages = 1;
      patientList.page = 1;
      showNoPatientsMessage();
      renderPatientPager(0);
    }
  } catch (error) {
    if (mine !== patientList.seq) return;

    const tbody = document.getElementById("patientsTableBody");

    if (tbody) {
      tbody.innerHTML =
        '<tr><td colspan="11" class="text-danger text-center">' +
        'Unable to load patients. Please retry.</td></tr>';
    }

    renderPatientPager(0);
  }
}

// ✅ Fetch patients by search query (no argument = reload the current query and page)
function fetchPatients(query) {
  if (query !== undefined) {
    patientList.mode = "any";
    patientList.query = String(query);
    patientList.page = 1;
  }
  return loadPatientPage();
}

// ✅ Fetch patients by ID (CODE box); an empty box goes back to the normal list
function fetchPatientsCode(query = "") {
  const q = String(query).trim();
  if (q === "") {
    const any = document.getElementById("searchInput");
    return fetchPatients(any ? any.value.trim() : "");
  }
  patientList.mode = "code";
  patientList.query = q;
  patientList.page = 1;
  return loadPatientPage();
}

// ✅ Display message when no patients are found
function showNoPatientsMessage() {
  document.getElementById("patientsTableBody").innerHTML = `
    <tr>
      <td colspan="11" class="text-danger text-center">
        <span class="py-2 px-4">Click the + ADD New Patient button on your right</span>
      </td>
    </tr>
  `;
}

/** The page numbers to show: 1 … (p-1) p (p+1) … last, with no gaps of a single page. */
function patientPageNumbers(page, pages) {
  const set = new Set([1, pages, page - 1, page, page + 1]);
  if (page <= 3) { set.add(2); set.add(3); }
  if (page >= pages - 2) { set.add(pages - 1); set.add(pages - 2); }
  const nums = [...set].filter((n) => n >= 1 && n <= pages).sort((a, b) => a - b);
  const out = [];
  nums.forEach((n, i) => {
    if (i && n - nums[i - 1] === 2) out.push(n - 1);       // a single missing page: show it, not "…"
    else if (i && n - nums[i - 1] > 2) out.push("…");
    out.push(n);
  });
  return out;
}

function renderPatientPager(shown) {
  const box = document.getElementById("patientsPager");
  if (!box) return;
  const { page, pages, size, total } = patientList;
  if (!shown || !total) { box.hidden = true; box.innerHTML = ""; return; }
  const from = (page - 1) * size + 1, to = from + shown - 1;
  const btn = (label, target, extra = "", aria = "") =>
    `<button type="button" class="hz-pg-btn${extra}" data-pg="${target}"${aria ? ` aria-label="${aria}"` : ""}${extra.includes("is-off") ? " disabled" : ""}>${label}</button>`;
  const nums = patientPageNumbers(page, pages).map((n) =>
    n === "…" ? `<span class="hz-pg-gap">…</span>` : btn(n, n, n === page ? " is-on" : "", `Page ${n}`)).join("");
  box.innerHTML = `
    <div class="hz-pg-info">Showing <b>${from.toLocaleString()}–${to.toLocaleString()}</b> of <b>${total.toLocaleString()}</b></div>
    <div class="hz-pg-nav" role="navigation" aria-label="Patient list pages">
      ${btn("&laquo;", 1, page === 1 ? " is-off" : "", "First page")}
      ${btn("&lsaquo;", page - 1, page === 1 ? " is-off" : "", "Previous page")}
      ${nums}
      ${btn("&rsaquo;", page + 1, page === pages ? " is-off" : "", "Next page")}
      ${btn("&raquo;", pages, page === pages ? " is-off" : "", "Last page")}
    </div>
    <label class="hz-pg-size">Rows
      <select id="patientsPageSize" aria-label="Rows per page">
        ${PATIENT_PAGE_SIZES.map((n) => `<option value="${n}"${n === size ? " selected" : ""}>${n}</option>`).join("")}
      </select>
    </label>`;
  box.hidden = false;
}

document.addEventListener("click", function (ev) {
  const b = ev.target.closest && ev.target.closest("#patientsPager [data-pg]");
  if (!b || b.disabled) return;
  const target = parseInt(b.dataset.pg, 10);
  if (!target || target === patientList.page) return;
  patientList.page = Math.min(Math.max(1, target), patientList.pages);
  loadPatientPage();
  const table = document.getElementById("patientsTableBody");
  if (table && table.scrollIntoView) table.closest(".table-responsive")?.scrollIntoView({ block: "start", behavior: "smooth" });
});
document.addEventListener("change", function (ev) {
  if (!ev.target || ev.target.id !== "patientsPageSize") return;
  const n = parseInt(ev.target.value, 10);
  if (!PATIENT_PAGE_SIZES.includes(n)) return;
  patientList.size = n;
  patientList.page = 1;
  try { window.localStorage.setItem(PATIENT_PAGE_KEY, String(n)); } catch (e) { /* not remembered */ }
  loadPatientPage();
});

/* -----------------------------------------------------------------------------
 * ADDED: services that should never be offered from this reception list.
 * Kept as a commented-out-by-config list (not deleted from the DB/services
 * table) - remove an entry here to bring that service back into the dropdown.
 * Matched case-insensitively against the `services.service` column text.
 * -------------------------------------------------------------------------- */
const EXCLUDED_SERVICES = ["BABYL", "LABORATORY"];

/* -----------------------------------------------------------------------------
 * ADDED: identifies the PCIME (pediatric IMCI) service so it can be the ONLY
 * option offered for patients under 5 years old. Matches either spelling used
 * elsewhere in the app for this same service - "PCMIE" in the $consltation
 * switch in vitals/triage-consult.php vs. "PCIME KIDS Consultation" in
 * getServiceName() in vitals/js/triage.js - so this doesn't silently produce
 * an empty dropdown if the `services` table uses one spelling over the other.
 * -------------------------------------------------------------------------- */
/* 17 Dec 2026: the PCIME age group is 5 years or less, counted from the birth date: a child is in it up to and
   including the day of the 5th birthday; from 5 years and 1 day (5.1) it is not. Without a usable birth date the
   whole-year age decides (5 or less). Returns true / false, or null when no age is known at all. */
function isPcimeAge(birthDate, wholeYears) {
  const m = String(birthDate || "").trim().match(/^(\d{4})-(\d{1,2})-(\d{1,2})/);
  if (m && +m[1] > 1900) {
    const fifth = new Date(+m[1] + 5, +m[2] - 1, +m[3]);           // the 5th birthday, local date
    const today = new Date(); today.setHours(0, 0, 0, 0);
    return today <= fifth;
  }
  const y = parseFloat(wholeYears);
  return isNaN(y) ? null : y <= 5;
}

function isUnder5ExtraService(serviceName) {
  /* 17 Dec 2026: the services a child under 5 may get besides PCIME KIDS (same list in registration.js and
     list_patient.js). Adult-only services - OPD ADULTS, CPN, PF, MATERNITY, ASRH, NCDs, PrEP, PEP, Discordant,
     KPOP, VMMC, CANCER SCREENING - are not offered. Matched by name, like the PCIME check. */
  const upper = String(serviceName || "").toUpperCase().trim();
  return upper === "ARV" || upper.includes("EMERGENCY") || upper.includes("NUTRITION") || upper.includes("EYE")
    || upper.includes("DENTIST") || upper.includes("HIV TESTING") || upper.includes("SURGERY") || upper.includes("PHYSIO")
    || upper.includes("ECHOGRAPH") || upper.includes("DOCTOR") || upper.includes("MENTAL");
}

function isPcimeService(serviceName) {
  const upper = String(serviceName || "").toUpperCase();
  return upper.includes("PCIME") || upper.includes("PCMIE");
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
      <td>${window.formatAgeDisplay ? window.formatAgeDisplay(patient.birth_date, patient.age) : patient.age}</td>
      <td>${patient.sex}</td>
      <td>${patient.insurance}</td>
      <td><input type='date' class='form-control visit-date' value='${today}'></td>
      <td>
        <select class='form-control service' data-id='${patient.service}'>
          <option value=''>Select Service</option>
        </select>
      </td>
      <td>
        
        <a href='#' class='btn btn-primary btn-sm go-btn h6' data-id='${patient.patient_id}'>Ok</a>

        ${/eden[\\s_-]*care/i.test(String(patient.insurance || "")) ?
          `<button type="button" class="btn btn-success btn-sm eden-existing-btn"
             data-patient="${patient.patient_id}"
             data-name="${String(patient.beneficiary || "").replace(/"/g, "&quot;")}"
             data-gender="${String(patient.sex || "").replace(/"/g, "&quot;")}">
             Verify Eden Care / Start Visit
           </button>` : ""}
        <button class="btn btn-warning btn-sm h6" onclick="updatePatient('${patient.patient_id}')">Update</button>
      </td>
    `;

    // Append row to table
    tableBody.appendChild(row);

    // Populate service dropdown
    let select = row.querySelector(".service");

    // ADDED: patients under 5 years old should only be offered PCIME KIDS -
    // see isPcimeService() above. `patient.age` is the whole-year count
    // already shown in the Age column, same source used for this check.
    const patientAge = parseFloat(patient.age);
    const pcimeAge = isPcimeAge(patient.birth_date || patient.dob, patient.age);   // 17 Dec 2026: 5 years or less, from the birth date
    const isUnder5 = pcimeAge === true;

    // MODIFIED: check UP FRONT whether a PCIME-ish service actually exists
    // in servicesList, instead of finding out only after the filter had
    // already dropped every option. Previously isUnder5 alone drove the
    // filter, so if the services table spells the pediatric service
    // differently than "PCIME"/"PCMIE", the dropdown for every under-5
    // patient came out empty except the placeholder - blocking reception
    // from assigning ANY service to that patient. Now the restriction only
    // kicks in when there's actually a matching service to restrict to
    // (fail OPEN to the normal full list, not fail closed to nothing).
    const hasPcimeService = servicesList.some((service) => isPcimeService(service.service));
    const restrictToPcime = isUnder5 && hasPcimeService;

    servicesList.forEach((service) => {
      // ADDED: BABYL / LABORATORY never appear in this list - see
      // EXCLUDED_SERVICES above.
      if (EXCLUDED_SERVICES.includes(String(service.service || "").toUpperCase())) {
        return;
      }

      // ADDED: under 5 (and a PCIME service is actually available) -> PCIME
      // KIDS only.
      /* 17 Dec 2026: PCIME KIDS is for children of 5 years or less: hidden from 5 years and 1 day (shown when the age is unknown) */
      if (pcimeAge === false && isPcimeService(service.service)) {
        return;
      }
      if (restrictToPcime && !isPcimeService(service.service) && !isUnder5ExtraService(service.service)) {
        return;
      }

      let option = document.createElement("option");
      option.value = service.id;
      option.textContent = service.service;
      select.appendChild(option);
    });

    // ADDED: surfaces the "no PCIME service matched" case in the console -
    // the dropdown itself now falls back to the full list instead of going
    // empty, but this still flags that the PCIME-only restriction didn't
    // apply for this patient.
    if (isUnder5 && !hasPcimeService) {
      console.warn(
        `No PCIME service found in servicesList for patient ${patient.patient_id} (age ${patient.age}) - showing the full service list instead. Check the services table's naming for the pediatric IMCI service.`,
      );
    }
  });
}

// ✅ Load services first, then fetch patients
async function loadData() {
  await fetchServices(); // Make sure services are ready before fetching patients
  fetchPatients(); // Now fetch and display patients
}

// Update & confirm functions (can be customized)
function updatePatient(clientId) {
  fetchPatientDetails(clientId); // Fetch the patient details
}

// Fetch patient details by ID for update
async function fetchPatientDetails(patientId) {
  try {
    const response = await fetch(
      base_url + `app/api/get_patient_details.php?patient_id=${patientId}`
    );
    const text = await response.text(); // Get raw response text
    const data = JSON.parse(text); // Try to parse the raw response into JSON

    if (data.status === "success") {
      for (const id of ["updateInsurance", "updateInsuranceCode", "updateNida"]) {
        const input = document.getElementById(id);
        if (input) input.disabled = false;
      }
      const updateSubmit = document.querySelector(
        "#updatePatientForm button[type='submit']"
      );
      if (updateSubmit) updateSubmit.disabled = true;

      populateUpdateModal(data.data); // Populate modal with data
      await loadEdenUpdateVisitStatus(patientId);
      if (updateSubmit) {
        updateSubmit.disabled =
          document.getElementById("edenUpdateVisitStatus")
            ?.textContent?.includes("Patient update is blocked.") === true;
      }
      const modal = new bootstrap.Modal(
        document.getElementById("patientUpdateModal")
      );
      modal.show(); // Show the modal
    } else {
      alert("Failed to fetch patient details: " + data.message);
    }
  } catch (error) {
    console.error("Error fetching patient details:", error);
  }
}

// Populate the modal with fetched patient data
function populateUpdateModal(patient) {
  document.getElementById("updatePatientId").value = patient.patient_id || "";
  document.getElementById("updateBeneficiary").value =
    patient.beneficiary || "";
  document.getElementById("updateChef").value = patient.chef || "";
  document.getElementById("updateFamille").value = patient.famille || "";
  document.getElementById("updateAge").value = patient.age || "";
  document.getElementById("updateSerie").value = patient.serie || "";
  document.getElementById("updateAdherent").value = patient.adherent || "";
  document.getElementById("updateSex").value =
    patient.sex === 1 ? "Male" : patient.sex === 2 ? "Female" : "";
  document.getElementById("updateNida").value = patient.nida || "";
  document.getElementById("updateInsuranceCode").value =
    patient.insurance_code || "";
  document.getElementById("updatePhone").value = patient.tel || "";
}

// Populate the modal with fetched patient data
function populateUpdateModal(patient) {
  // Check and populate each field
  document.getElementById("updatePatientId").value = patient.patient_id || "";
  document.getElementById("updateBeneficiary").value =
    patient.beneficiary || "";
  document.getElementById("updateChef").value = patient.chef || "";
  document.getElementById("updateFamille").value = patient.famille || "";
  document.getElementById("updateAge").value = patient.age || "";
  document.getElementById("updateSerie").value = patient.serie || "";
  document.getElementById("updateAdherent").value = patient.adherent || "";
  document.getElementById("updateSex").value =
    patient.sex === 1 ? "Male" : patient.sex === 2 ? "Female" : "";
  document.getElementById("updateNida").value = patient.nida || "";
  document.getElementById("updateInsuranceCode").value =
    patient.insurance_code || "";
  document.getElementById("updateInsurance").value = patient.insurance_id || "";
  document.getElementById("updatePhone").value = patient.tel || "";
}
// Submit the update form
const updatePatientForm = document.getElementById("updatePatientForm");
if (updatePatientForm) updatePatientForm.onsubmit = async function (e) {
  e.preventDefault();

  const formData = new FormData(this);
  const patientId = formData.get("patient_id");

  try {
    const response = await fetch(base_url + "app/api/update_patient.php", {
      method: "POST",
      body: formData,
    });

    const text = await response.text(); // read as text
    console.log("Raw response from server:", text);

    const data = JSON.parse(text); // then try to parse
    if (data.status === "success") {
      $("#patientUpdateModal").modal("hide");
      fetchPatients();
    } else {
      alert("Failed to update patient: " + (data.message || "Unknown error"));
    }
  } catch (error) {
    console.error("Error updating patient:", error);
    alert("Error updating patient.");
  }
};

function confirmPatient(clientId) {
  alert("Confirmed patient with ID: " + clientId);
}

// Modal HTML Injection
function injectUpdatePatientModal() {
  const modalHTML = `
    <div class="modal fade" id="patientUpdateModal" tabindex="-1" aria-labelledby="patientUpdateModalLabel"   aria-hidden="true">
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
                <label for="updateBeneficiary" class="form-label">Beneficiary</label>
                <input type="text" class="form-control" id="updateBeneficiary" name="beneficiary">
              </div>
              <div class="col-md-6 mb-3">
                <label for="updateFamille" class="form-label">Beneficiary ID</label>
                <input type="text" class="form-control" id="updateFamille" name="famille">
              </div>
              
            </div>

             <div class="row">
             <div class="col-md-6 mb-3">
                <label for="updateChef" class="form-label">Chef</label>
                <input type="text" class="form-control" id="updateChef" name="chef">
              </div>
              <div class="col-md-6 mb-3">
                <label for="updateInsuranceCode" class="form-label">Insurance Code</label>
                <input type="text" class="form-control" id="updateInsuranceCode" name="insurance_code">
              </div>
              
            </div>
            <div class="row">
              <div class="col-md-6 mb-3">
                <label for="updateNida" class="form-label">NIDA</label>
                <input type="text" class="form-control" id="updateNida" name="nida">
              </div>
              <div class="col-md-6 mb-3">
                <label for="updatePhone" class="form-label">Phone</label>
                <input type="text" class="form-control" id="updatePhone" name="tel">
              </div>
            </div>
            <div class="row">
            <div class="col-md-6 mb-3">
                <label for="updateInsurance" class="form-label">Insurance</label>
                <select class="form-control" id="updateInsurance" name="insu_id">
                  <!-- options populated via JavaScript -->
                </select>
              </div>
              <div class="col-md-6 mb-3">
                <label for="updateAge" class="form-label">Age</label>
                <input type="date" class="form-control" id="updateAge" name="age">
              </div>
            </div>
            <div class="row">
              <div class="col-md-6 mb-3">
                <label for="updateSex" class="form-label">Sex</label>
                <select class="form-control" id="updateSex" name="sex">
                  <option value="Male">Male</option>
                  <option value="Female">Female</option>
                </select>
              </div>
              <div class="col-md-6 mb-3">
                <label for="updateSerie" class="form-label">Serie</label>
                <input type="text" class="form-control" id="updateSerie" name="serie">
              </div>
            </div>
            <div class="row">
              <div class="col-md-6 mb-3">
                <label for="updateAdherent" class="form-label">Adherent</label>
                <input type="text" class="form-control" id="updateAdherent" name="adherent">
              </div>
            </div>
          </div>


          
            <div id="edenUpdateVisitStatus"
                 class="alert alert-info mx-3 d-none"
                 role="status" aria-live="polite">
              Checking Eden Care visit...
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
  document.body.insertAdjacentHTML("beforeend", modalHTML);
  const updateForm = document.getElementById("updatePatientForm");
  updateForm.onsubmit = async function (e) {
    e.preventDefault();

    const submitBtn = this.querySelector('button[type="submit"]');
    if (submitBtn) submitBtn.disabled = true;

    try {
      const formData = new FormData(this);

      const sex = formData.get("sex");
      if (sex === "Male") formData.set("sex", "1");
      if (sex === "Female") formData.set("sex", "2");

      const tokenResponse = await fetch(
        base_url + "app/api/update_patient.php?action=csrf",
        {credentials: "same-origin", cache: "no-store"}
      );
      const tokenData = await tokenResponse.json();

      if (!tokenResponse.ok || !tokenData.success) {
        throw new Error(tokenData.message || "Unable to verify session.");
      }

      const response = await fetch(
        base_url + "app/api/update_patient.php",
        {
          method: "POST",
          credentials: "same-origin",
          headers: {"X-CSRF-Token": tokenData.csrf_token},
          body: formData
        }
      );

      const result = await response.json();

      if (!response.ok || result.status !== "success") {
        throw new Error(result.message || "Patient update failed.");
      }

      bootstrap.Modal.getInstance(
        document.getElementById("patientUpdateModal")
      )?.hide();

      fetchPatients();

    } catch (error) {
      alert(error.message || "Patient update failed.");
    } finally {
      if (submitBtn) submitBtn.disabled = false;
    }
  };

  // Function to load insurance options into the select element
  async function loadInsuranceOptions(selectedId = "") {
    const response = await fetch(base_url + "app/api/get_insurances.php");
    const insurances = await response.json();
    const insuranceSelect = document.getElementById("updateInsurance");
    insuranceSelect.innerHTML = ""; // Clear any old options

    // 🔹 Add placeholder
    const placeholder = document.createElement("option");
    placeholder.textContent = "Select insurance";
    placeholder.disabled = true;
    placeholder.selected = !selectedId; // Only selected if nothing is pre-selected
    insuranceSelect.appendChild(placeholder);

    // 🔹 Add real options
    insurances.forEach((ins) => {
      const option = document.createElement("option");
      option.value = ins.id;
      option.textContent = `${ins.insurance} --> (${ins.percentage}%)`;

      if (String(ins.id) === String(selectedId)) {
        option.selected = true;
        placeholder.selected = false; // Override placeholder selection
      }

      insuranceSelect.appendChild(option);
    });
  }

  // Call the function to load insurance options
  loadInsuranceOptions();
}

// unpaid / new service
$(document).ready(function () {
  loadPaymentStatus(); // <-- automatically call it when page is ready
});

function loadPaymentStatus() {
  const selectedDate =
    getUrlParam("date") || new Date().toISOString().split("T")[0];
  $("#selected-date-label").text(selectedDate);

  $.ajax({
    url: base_url + "app/api/payment_status.php",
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


async function loadEdenUpdateVisitStatus(patientId) {
  const panel = document.getElementById("edenUpdateVisitStatus");
  if (!panel) return;

  panel.classList.add("d-none");
  panel.textContent = "";

  try {
    const url = base_url + "app/api/update_patient.php?" +
      new URLSearchParams({
        action: "eden_status",
        patient_id: String(patientId)
      });

    const response = await fetch(url, {
      credentials: "same-origin",
      cache: "no-store"
    });

    const result = await response.json();

    if (!response.ok || result.success !== true) {
      throw new Error(result.message || "Status unavailable.");
    }

    if (!result.has_reservation) return;

    const status = String(result.status || "unknown");
    const descriptions = {
      reserved: "Start Visit pending",
      sending: "Submission in progress — do not retry",
      uncertain: "Ginja outcome uncertain — reconciliation required",
      confirmed: "Ginja visit confirmed",
      rejected: "Visit rejected — administrator review required"
    };

    panel.classList.remove("d-none");
    panel.replaceChildren();

    const title = document.createElement("strong");
    title.textContent = "Eden Care Visit";

    const details = document.createElement("div");
    details.textContent =
      "Reservation #" + result.reservation_id +
      " — " + (descriptions[status] || status);

    const note = document.createElement("small");
    note.textContent = status === "reserved"
      ? "Existing registration preserved. Fresh verification is required before Ginja submission."
      : "The patient record is linked to this existing Eden Care reservation.";

    panel.append(title, details, note);

    panel.classList.toggle("alert-success", status === "confirmed");
    panel.classList.toggle("alert-warning", status !== "confirmed");
    panel.classList.remove("alert-info");

    // Lock fields that identify the Eden Care authorization.
    for (const id of ["updateInsurance", "updateInsuranceCode", "updateNida"]) {
      const input = document.getElementById(id);
      if (input) input.disabled = true;
    }

  } catch (error) {
    panel.classList.remove("d-none");
    panel.classList.remove("alert-success");
    panel.classList.add("alert-warning");
    panel.textContent =
      "Unable to verify Eden Care visit status. Patient update is blocked.";

    const submit = document.querySelector(
      "#updatePatientForm button[type='submit']"
    );
    if (submit) submit.disabled = true;
  }
}
