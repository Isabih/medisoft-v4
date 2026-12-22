const CAREGIVER_NO_PHONE_MESSAGE =
  "This health care provider does not have a registered phone number. Please update the contact information before creating a referral.";
const CAREGIVER_PHONE_INVALID_MESSAGE =
  "Phone number must be 10 digits and start with 07 (e.g. 0781234567).";
const CAREGIVER_PHONE_PATTERN = /^07\d{8}$/;

document.addEventListener("DOMContentLoaded", function () {
  const BASE_URL = base_url;

  const saveBtn = document.getElementById("saveReferralBtn");
  const referralForm = document.getElementById("referralForm");
  const referralModalEl = document.getElementById("referralModal");
  const referralReasonSelect = document.getElementById("referral_reason_id");
  const receivingFacilitySelect = document.getElementById("receiving_facility_id");
  const providerFacilitySelect = document.getElementById("provider_facility_id");
  const caregiverSelect = document.getElementById("caregiver_id");
  const caregiverContact = document.getElementById("caregiver_contact");
  const caregiverPhoneBtn = document.getElementById("caregiverPhoneBtn");
  const caregiverPhoneModalEl = document.getElementById("caregiverPhoneModal");
  const caregiverPhoneInput = document.getElementById("caregiverPhoneInput");
  const caregiverPhoneProviderName = document.getElementById("caregiverPhoneProviderName");
  const caregiverPhoneAlert = document.getElementById("caregiverPhoneAlert");
  const saveCaregiverPhoneBtn = document.getElementById("saveCaregiverPhoneBtn");
  const referralTypeSelect = document.getElementById("referral_type");
  const editTransfer = window.REFERRAL_EDIT_DATA;
  const editLists = { reasons: false, facilities: false, caregivers: false };

  function applyEditTransfer() {
    if (!editTransfer || Object.values(editLists).some((loaded) => !loaded)) return;

    const form = referralForm;
    if (!form || form.dataset.editLoaded === "1") return;
    form.dataset.editLoaded = "1";

    const ensureOption = (select, value, label) => {
      if (!select) return;
      if (value == null || value === "" || Number(value) === 0) {
        select.value = "";
        return;
      }
      const optionValue = String(value);
      if (![...select.options].some((option) => option.value === optionValue)) {
        const option = document.createElement("option");
        option.value = optionValue;
        option.textContent = label || optionValue;
        select.appendChild(option);
      }
      select.value = optionValue;
    };
    const setValue = (name, value) => {
      const field = form.elements.namedItem(name);
      if (!field) return;
      const fieldValue =
        value == null || (field.tagName === "SELECT" && Number(value) === 0)
          ? ""
          : String(value);
      if (
        field.tagName === "SELECT" &&
        fieldValue !== "" &&
        ![...field.options].some((option) => option.value === fieldValue)
      ) {
        const option = document.createElement("option");
        option.value = fieldValue;
        option.textContent = fieldValue;
        field.appendChild(option);
      }
      field.value = fieldValue;
    };
    const dateTimeLocal = (value) => String(value || "").replace(" ", "T").slice(0, 16);

    setValue("referral_id", editTransfer.id);
    setValue("client_id", editTransfer.client_id);
    setValue("visit_date", String(editTransfer.referral_date || "").slice(0, 10));
    setValue("referral_type", Number(editTransfer.referral_type) > 0 ? editTransfer.referral_type : "");
    setValue("referral_date", dateTimeLocal(editTransfer.referral_date));
    ensureOption(receivingFacilitySelect, editTransfer.receiving_facility_id, editTransfer.destination_facility);
    ensureOption(referralReasonSelect, editTransfer.referral_reason_id, editTransfer.referral_reason);
    ensureOption(providerFacilitySelect, editTransfer.provider_facility_id, editTransfer.provider_facility_name);
    ensureOption(caregiverSelect, editTransfer.caregiver_id, editTransfer.caregiver_name);
    const caregiverOption = caregiverSelect?.selectedOptions?.[0];
    if (caregiverOption) {
      caregiverOption.dataset.contact = editTransfer.caregiver_contact || editTransfer.caregiver_phone || "";
      caregiverOption.dataset.fullname = editTransfer.caregiver_name || "";
      caregiverOption.dataset.license = editTransfer.caregiver_license || "";
      caregiverOption.dataset.qualification = editTransfer.caregiver_qualification || "";
      caregiverOption.dataset.specialty = editTransfer.caregiver_specialty || "";
    }
    setValue("rhie_transfer_type", editTransfer.rhie_transfer_type);
    setValue("parent_referral_id", editTransfer.parent_referral_id);
    setValue("transport_type", Number(editTransfer.transport_type) > 0 ? editTransfer.transport_type : "");
    setValue("ambulance_source", Number(editTransfer.ambulance_source) > 0 ? editTransfer.ambulance_source : "");
    setValue("private_provider_name", editTransfer.private_provider_name);
    setValue("provider_phone", editTransfer.provider_phone);
    setValue("ambulance_id", editTransfer.ambulance_id);
    setValue("vehicle_registration", editTransfer.vehicle_registration);
    setValue("transport_comments", editTransfer.transport_comments);
    setValue("referral_status", Number(editTransfer.referral_status) > 0 ? editTransfer.referral_status : "");
    setValue("insurance_type", Number(editTransfer.insurance_type) > 0 ? editTransfer.insurance_type : "");
    setValue("ambulance_call_time", dateTimeLocal(editTransfer.ambulance_call_time));
    setValue("departure_time", dateTimeLocal(editTransfer.departure_time));
    setValue("receiving_clinician_name", editTransfer.receiving_clinician_name);
    setValue("receiving_clinician_contact", editTransfer.receiving_clinician_contact);
    setValue("receiving_clinician_title", editTransfer.receiving_clinician_title);
    setValue("service_type", editTransfer.service_type);
    setValue("receiving_service", editTransfer.receiving_service);

    const transportRequired = form.elements.namedItem("transport_required");
    if (transportRequired) transportRequired.checked = Number(editTransfer.transport_required) === 1;
    referralTypeSelect?.dispatchEvent(new Event("change", { bubbles: true }));
    form.elements.namedItem("rhie_transfer_type")?.dispatchEvent(new Event("change", { bubbles: true }));
    form.elements.namedItem("transport_type")?.dispatchEvent(new Event("change", { bubbles: true }));
    caregiverSelect?.dispatchEvent(new Event("change", { bubbles: true }));
    window.ReferralDirtyGuard?.markClean();
  }

  ensureReferralModalsInBody();
  interceptReferralModalTriggers(referralModalEl);

  let caregiverPhoneModal = null;
  if (caregiverPhoneModalEl && typeof bootstrap !== "undefined") {
    ensurePhoneModalInBody();
    caregiverPhoneModal = bootstrap.Modal.getOrCreateInstance(caregiverPhoneModalEl);
    caregiverPhoneModalEl.addEventListener("show.bs.modal", stackCaregiverPhoneModal);
    caregiverPhoneModalEl.addEventListener("shown.bs.modal", focusCaregiverPhoneInput);
    caregiverPhoneModalEl.addEventListener("hidden.bs.modal", cleanupReferralModalOverlay);
  }

  initReferralPlainteGate({
    BASE_URL,
    referralForm,
    referralModalEl,
    saveBtn,
  });

  initReferralDirtyGuard({
    referralForm,
    referralModalEl,
    saveBtn,
  });

  updateRhiePreview();

  fetch(BASE_URL + "../transfert/api/get_reference_reason.php")
    .then((response) => response.json())
    .then((data) => {
      referralReasonSelect.innerHTML =
        '<option value="">Select referral reason</option>';

      data.forEach((reason) => {
        const option = document.createElement("option");
        option.value = reason.id;
        option.textContent = reason.name;
        referralReasonSelect.appendChild(option);
      });
      editLists.reasons = true;
      applyEditTransfer();
    })
    .catch((error) => {
      console.error("Failed to load referral reasons:", error);
      editLists.reasons = true;
      applyEditTransfer();
    });

  fetch(BASE_URL + "../transfert/api/get_facilities.php")
    .then((response) => response.json())
    .then((data) => {
      receivingFacilitySelect.innerHTML =
        '<option value="">Select receiving facility</option>';

      data.forEach((facility) => {
        const option = document.createElement("option");
        option.value = facility.id;
        option.textContent = facility.name;
        option.dataset.fosaid = facility.ref_fosaid ?? "";
        receivingFacilitySelect.appendChild(option);
      });

      if (providerFacilitySelect) {
        providerFacilitySelect.innerHTML =
          '<option value="">Select provider facility</option>';
        data.forEach((facility) => {
          const option = document.createElement("option");
          option.value = facility.id;
          option.textContent = facility.name;
          option.dataset.fosaid = facility.ref_fosaid ?? "";
          providerFacilitySelect.appendChild(option);
        });
      }
      editLists.facilities = true;
      applyEditTransfer();
    })
    .catch((error) => {
      console.error("Failed to load facilities:", error);
      editLists.facilities = true;
      applyEditTransfer();
    });

  fetch(BASE_URL + "../transfert/api/get_clinitian_post.php")
    .then((response) => response.json())
    .then((data) => {
      caregiverSelect.innerHTML =
        '<option value="">Select referring health care provider</option>';

      data.forEach((caregiver) => {
        const option = document.createElement("option");
        option.value = caregiver.id;
        option.textContent = caregiver.fullname;
        option.dataset.contact = normalizeContactValue(caregiver.contact ?? "");
        option.dataset.fullname = caregiver.fullname ?? "";
        option.dataset.license = caregiver.license_number ?? "";
        option.dataset.qualification = caregiver.qualification_code ?? "";
        option.dataset.specialty = caregiver.specialty_code ?? "";
        option.dataset.email = caregiver.email ?? "";
        caregiverSelect.appendChild(option);
      });

      const loggedIn = window.LOGGED_IN_PROVIDER;
      if (loggedIn?.id) {
        const match = caregiverSelect.querySelector('option[value="' + loggedIn.id + '"]');
        if (match) {
          caregiverSelect.value = String(loggedIn.id);
        }
      }
      syncCaregiverContactUI();
      updateRhiePreview();
      editLists.caregivers = true;
      applyEditTransfer();
    })
    .catch((error) => {
      console.error("Failed to load caregivers:", error);
      editLists.caregivers = true;
      applyEditTransfer();
    });

  caregiverSelect.addEventListener("change", () => {
    syncCaregiverContactUI();
    updateRhiePreview();
  });

  if (referralTypeSelect) {
    referralTypeSelect.addEventListener("change", updateEmergencyFieldRequirements);
    updateEmergencyFieldRequirements();
  }

  initTransportFieldVisibility();
  initRhieTransferTypeVisibility();
  initReferralFeedbackModal({ BASE_URL, referralForm });

  if (caregiverPhoneBtn) {
    caregiverPhoneBtn.addEventListener("click", openCaregiverPhoneModal);
  }

  if (saveCaregiverPhoneBtn) {
    saveCaregiverPhoneBtn.addEventListener("click", saveCaregiverPhone);
  }

  if (caregiverPhoneInput) {
    caregiverPhoneInput.addEventListener("input", function () {
      caregiverPhoneInput.value = caregiverPhoneInput.value.replace(/\D/g, "").slice(0, 10);
    });
  }

  saveBtn.addEventListener("click", function () {
    if (saveBtn.dataset.saving === "1") {
      return;
    }

    if (!referralModalEl || referralModalEl.dataset.plainteReady !== "1") {
      const alertBox = document.getElementById("referralAlert");
      if (alertBox) {
        alertBox.className = "alert alert-warning";
        alertBox.classList.remove("d-none");
        alertBox.textContent = "Complaint is required before referral.";
      }
      return;
    }

    if (referralModalEl.dataset.diagnosticReady !== "1") {
      const alertBox = document.getElementById("referralAlert");
      if (alertBox) {
        alertBox.className = "alert alert-warning";
        alertBox.classList.remove("d-none");
        alertBox.textContent = "Diagnostic is required before referral.";
      }
      return;
    }

    // Send-blocking data: the transfer is sent to HIE immediately on save, so
    // anything HIE would reject must be complete before saving. The server
    // (ReferralController::validateSendBlockingData) enforces the same list.
    const sendBlockingGates = [
      [
        "vitalsReady",
        "Same-day vital signs are required before transfer (complaint alone is not enough) — record the patient vitals for this visit date.",
      ],
      [
        "upidReady",
        "Patient UPID is missing or invalid — register the patient at reception (client registry number) before transfer.",
      ],
      [
        "visitReady",
        "A clinic visit with a service is required for this date before transfer — open/record the visit (with service) for the referral date.",
      ],
      [
        "patientReady",
        "Patient demographics/address are incomplete (name, birth date, gender, province/district/sector/cell) — complete patient registration at reception before transfer.",
      ],
    ];
    for (const [datasetKey, message] of sendBlockingGates) {
      if (referralModalEl.dataset[datasetKey] !== "1") {
        const alertBox = document.getElementById("referralAlert");
        if (alertBox) {
          alertBox.className = "alert alert-warning";
          alertBox.classList.remove("d-none");
          alertBox.textContent = message;
        }
        return;
      }
    }

    syncCaregiverContactUI();
    clearReferralFormErrors();

    const validationErrors = validateReferralForm(referralForm);
    if (validationErrors.length > 0) {
      showReferralValidationErrors(validationErrors);
      return;
    }

    const formData = new FormData(referralForm);
    saveBtn.dataset.saving = "1";
    saveBtn.disabled = true;

    fetch(BASE_URL + "../transfert/api/insert_referral.php", {
      method: "POST",
      body: formData,
    })
      .then(async (response) => {
        const rawText = await response.text();

        try {
          return JSON.parse(rawText);
        } catch (e) {
          throw new Error(
            "Invalid JSON returned from API.\n\n" + "RAW RESPONSE:\n" + rawText,
          );
        }
      })
      .then((data) => {
        const alertBox = document.getElementById("referralAlert");
        alertBox.classList.remove("d-none");

          if (data.status === "success") {
          alertBox.className = "alert alert-success";

          let msg = data.message;
          if (data.referral_id) {
            msg += "<br><small>Transfer ID will be assigned after save (TRF-YYYY-######).</small>";
            const feedbackBtn = document.getElementById("openReferralFeedbackBtn");
            if (feedbackBtn && data.referral_id) {
              feedbackBtn.classList.remove("d-none");
              feedbackBtn.dataset.referralId = String(data.referral_id);
            }
          }
          if (data.diag_warning) {
            msg +=
              "<br><small class='text-warning'>" + data.diag_warning + "</small>";
          }
          alertBox.innerHTML = msg;

          referralForm.reset();
          syncCaregiverContactUI();
          updateEmergencyFieldRequirements();
          updateTransportFieldVisibility();
          window.ReferralDirtyGuard?.markCleanAndClose();
        } else {
          alertBox.className = "alert alert-danger";

          if (data.errors) {
            showReferralValidationErrors(data.errors);
          } else {
            alertBox.innerHTML = data.message || "Unknown error occurred";
          }
        }
      })
      .catch((error) => {
        console.error("Referral save error:", error);

        const alertBox = document.getElementById("referralAlert");
        alertBox.className = "alert alert-danger";
        alertBox.classList.remove("d-none");
        alertBox.innerHTML = `
          <strong>Server Error</strong><br><br>
          <pre style="white-space: pre-wrap; font-size: 13px; margin:0;">${error.message}</pre>`;
      })
      .finally(() => {
        saveBtn.dataset.saving = "0";
        if (
          referralModalEl &&
          referralModalEl.dataset.plainteReady === "1" &&
          referralModalEl.dataset.diagnosticReady === "1"
        ) {
          saveBtn.disabled = false;
        }
      });
  });
});

function initReferralPlainteGate({ BASE_URL, referralForm, referralModalEl, saveBtn }) {
  const gate = document.getElementById("referralPlainteGate");
  const diagnosticGate = document.getElementById("referralDiagnosticGate");
  const searchInput = document.getElementById("referralPlainteSearch");
  const resultsBox = document.getElementById("referralPlainteResults");
  const errorBox = document.getElementById("referralPlainteError");
  const statusBox = document.getElementById("referralPlainteStatus");
  const diagnosticSearchInput = document.getElementById("referralDiagnosticSearch");
  const diagnosticResultsBox = document.getElementById("referralDiagnosticResults");
  const diagnosticErrorBox = document.getElementById("referralDiagnosticError");
  const diagnosticStatusBox = document.getElementById("referralDiagnosticStatus");
  const requirementsNote = document.getElementById("referralRequirementsNote");
  const savedComplaintsWrap = document.getElementById("referralSavedComplaintsWrap");
  const savedComplaintsBox = document.getElementById("referralSavedComplaints");
  const savedDiagnosticsWrap = document.getElementById("referralSavedDiagnosticsWrap");
  const savedDiagnosticsBox = document.getElementById("referralSavedDiagnostics");
  const deleteConfirmModalEl = document.getElementById("referralDeleteConfirmModal");
  const deleteConfirmTitle = document.getElementById("referralDeleteConfirmModalLabel");
  const deleteConfirmBody = document.getElementById("referralDeleteConfirmBody");
  const deleteConfirmBtn = document.getElementById("referralDeleteConfirmBtn");
  const deleteCancelBtn = document.getElementById("referralDeleteCancelBtn");

  if (!referralForm || !referralModalEl) {
    return;
  }

  const apiUrl = BASE_URL + "../transfert/api/referral_plainte.php";
  const diagnosticApiUrl = BASE_URL + "../transfert/api/referral_diagnostic.php";
  let searchTimer = null;
  let activeQuery = 0;
  let savingPlainte = false;
  let diagnosticSearchTimer = null;
  let diagnosticActiveQuery = 0;
  let savingDiagnostic = false;
  let deletingRequirement = false;
  let pendingDelete = null;
  const deleteConfirmModal =
    deleteConfirmModalEl && typeof bootstrap !== "undefined"
      ? bootstrap.Modal.getOrCreateInstance(deleteConfirmModalEl)
      : null;

  function getClientId() {
    return String(referralForm.querySelector('[name="client_id"]')?.value ?? "").trim();
  }

  function getVisitDate() {
    return String(referralForm.querySelector('[name="visit_date"]')?.value ?? "").trim();
  }

  function getService() {
    return String(referralForm.querySelector('[name="service"]')?.value ?? "5").trim();
  }

  function applyGateState(hasPlainte, hasDiagnostic, extras) {
    hasPlainte = !!hasPlainte;
    hasDiagnostic = !!(hasPlainte && hasDiagnostic);
    const ready = hasPlainte && hasDiagnostic;
    const complaints = Array.isArray(extras && extras.complaints) ? extras.complaints : [];
    const diagnostics = Array.isArray(extras && extras.diagnostics) ? extras.diagnostics : [];

    referralModalEl.dataset.plainteReady = hasPlainte ? "1" : "0";
    referralModalEl.dataset.diagnosticReady = hasDiagnostic ? "1" : "0";

    if (requirementsNote) {
      if (ready) {
        requirementsNote.classList.add("d-none");
      } else {
        requirementsNote.classList.remove("d-none");
        requirementsNote.className = "alert alert-warning mb-3";
        requirementsNote.textContent = hasPlainte
          ? "Please select a diagnostic before continuing with the referral."
          : "Please select the patient's complaint before continuing with the referral.";
      }
    }

    renderSavedComplaints(complaints);
    renderSavedDiagnostics(hasPlainte ? diagnostics : []);

    if (gate) {
      gate.classList.toggle("d-none", hasPlainte);
    }
    if (diagnosticGate) {
      diagnosticGate.classList.toggle("d-none", !hasPlainte || hasDiagnostic);
    }

    referralForm.classList.toggle("d-none", !ready);

    if (saveBtn) {
      saveBtn.classList.toggle("d-none", !ready);
      saveBtn.disabled = !ready || saveBtn.dataset.saving === "1";
    }

    referralModalEl.classList.toggle("referral-modal--requirements", !ready);
  }

  function setUnlocked(unlocked) {
    applyGateState(unlocked, unlocked && referralModalEl.dataset.diagnosticReady === "1");
  }

  function showPlainteError(message) {
    if (!errorBox) {
      return;
    }
    errorBox.textContent = message;
    errorBox.classList.remove("d-none");
    if (statusBox) {
      statusBox.classList.add("d-none");
    }
  }

  function hidePlainteError() {
    if (errorBox) {
      errorBox.classList.add("d-none");
      errorBox.textContent = "";
    }
  }

  function setStatus(message) {
    if (!statusBox) {
      return;
    }
    if (!message) {
      statusBox.classList.add("d-none");
      statusBox.textContent = "";
      return;
    }
    statusBox.textContent = message;
    statusBox.classList.remove("d-none");
  }

  function hideResults() {
    if (!resultsBox) {
      return;
    }
    resultsBox.classList.add("d-none");
    resultsBox.innerHTML = "";
  }

  function parseJsonResponse(rawText) {
    try {
      return JSON.parse(rawText);
    } catch (e) {
      throw new Error("Invalid JSON returned from complaint API.");
    }
  }

  function unlockReferral() {
    hideResults();
    hidePlainteError();
    refreshAllGateStatus();
  }

  async function checkHasDiagnostic() {
    const clientId = getClientId();
    const visitDate = getVisitDate();
    if (!clientId || !visitDate) {
      return { hasDiagnostic: false, diagnostics: [], complaints: [] };
    }

    const params = new URLSearchParams({
      action: "check",
      client_id: clientId,
      date: visitDate,
    });
    const response = await fetch(diagnosticApiUrl + "?" + params.toString());
    const data = parseJsonResponse(await response.text());
    return {
      hasDiagnostic: data.status === "success" && !!data.has_diagnostic,
      diagnostics: Array.isArray(data.diagnostics) ? data.diagnostics : [],
      complaints: Array.isArray(data.complaints) ? data.complaints : [],
      hasPlainte: data.status === "success" && !!data.has_plainte,
    };
  }

  async function refreshAllGateStatus() {
    const clientId = getClientId();
    const visitDate = getVisitDate();

    if (!clientId || !visitDate) {
      applyGateState(false, false, { complaints: [], diagnostics: [] });
      return;
    }

    try {
      const params = new URLSearchParams({
        action: "check",
        client_id: clientId,
        date: visitDate,
      });
      const response = await fetch(apiUrl + "?" + params.toString());
      const data = parseJsonResponse(await response.text());
      const hasPlainte = data.status === "success" && !!data.has_plainte;
      const complaints = Array.isArray(data.complaints) ? data.complaints : [];
      if (!hasPlainte) {
        applyGateState(false, false, { complaints: [], diagnostics: [] });
        return;
      }

      let hasDiagnostic = false;
      let diagnostics = [];
      try {
        const diagState = await checkHasDiagnostic();
        hasDiagnostic = diagState.hasDiagnostic;
        diagnostics = diagState.diagnostics;
      } catch (error) {
        console.error("Failed to check referral diagnostic:", error);
        hasDiagnostic = referralModalEl.dataset.diagnosticReady === "1";
      }
      applyGateState(true, hasDiagnostic, { complaints, diagnostics });
    } catch (error) {
      console.error("Failed to check referral complaint:", error);
      applyGateState(
        referralModalEl.dataset.plainteReady === "1",
        referralModalEl.dataset.diagnosticReady === "1",
      );
    }
  }

  async function refreshPlainteStatus() {
    await refreshAllGateStatus();
  }

  async function savePlainte({ plainteId, newPlainte }) {
    if (savingPlainte) {
      return;
    }

    hidePlainteError();
    savingPlainte = true;
    setStatus("Saving complaint...");

    const body = new FormData();
    body.append("action", "save");
    body.append("client_id", getClientId());
    body.append("date", getVisitDate());
    body.append("service", getService() || "5");
    if (plainteId) {
      body.append("plainte_id", String(plainteId));
    }
    if (newPlainte) {
      body.append("new_plainte", newPlainte);
    }

    try {
      const response = await fetch(apiUrl, {
        method: "POST",
        body,
      });
      const data = parseJsonResponse(await response.text());

      if (data.status !== "success") {
        showPlainteError(
          data.message || "Failed to save the complaint. Please try again.",
        );
        setStatus("");
        return;
      }

      hideResults();
      hidePlainteError();
      await refreshAllGateStatus();
      setStatus("");
      if (diagnosticSearchInput) {
        diagnosticSearchInput.focus();
      }
    } catch (error) {
      console.error("Failed to save referral complaint:", error);
      showPlainteError("Failed to save the complaint. Please try again.");
      setStatus("");
    } finally {
      savingPlainte = false;
    }
  }

  function renderResults(query, rows) {
    if (!resultsBox) {
      return;
    }

    resultsBox.innerHTML = "";
    const term = String(query || "").trim();
    const items = Array.isArray(rows) ? rows : [];
    let hasExact = false;

    items.forEach((row) => {
      const label = String(row.plainte ?? "");
      if (label.toLowerCase() === term.toLowerCase()) {
        hasExact = true;
      }

      const button = document.createElement("button");
      button.type = "button";
      button.className = "referral-plainte-item";
      button.textContent = label;
      button.addEventListener("click", function () {
        savePlainte({ plainteId: row.id });
      });
      resultsBox.appendChild(button);
    });

    if (term.length >= 2 && !hasExact) {
      const createBtn = document.createElement("button");
      createBtn.type = "button";
      createBtn.className = "referral-plainte-item is-create";
      createBtn.textContent = 'Create new complaint: "' + term + '"';
      createBtn.addEventListener("click", function () {
        savePlainte({ newPlainte: term });
      });
      resultsBox.appendChild(createBtn);
    }

    if (!resultsBox.childElementCount) {
      hideResults();
      return;
    }

    resultsBox.classList.remove("d-none");
  }

  async function runSearch(query) {
    const requestId = ++activeQuery;
    const term = String(query || "").trim();

    if (term.length < 1) {
      hideResults();
      return;
    }

    try {
      const params = new URLSearchParams({
        action: "search",
        q: term,
      });
      const response = await fetch(apiUrl + "?" + params.toString());
      const data = parseJsonResponse(await response.text());
      if (requestId !== activeQuery) {
        return;
      }
      renderResults(term, data.results || []);
    } catch (error) {
      console.error("Failed to search complaints:", error);
      if (requestId === activeQuery) {
        showPlainteError("Unable to search complaints. Please try again.");
        hideResults();
      }
    }
  }

  if (searchInput) {
    searchInput.addEventListener("input", function () {
      hidePlainteError();
      const value = searchInput.value;
      window.clearTimeout(searchTimer);
      searchTimer = window.setTimeout(function () {
        runSearch(value);
      }, 250);
    });

    searchInput.addEventListener("keydown", function (event) {
      if (event.key === "Escape") {
        hideResults();
      }
    });
  }

  document.addEventListener("click", function (event) {
    if (!resultsBox || resultsBox.classList.contains("d-none")) {
      return;
    }
    const wrap = searchInput ? searchInput.parentElement : null;
    if (wrap && wrap.contains(event.target)) {
      return;
    }
    hideResults();
  });

  referralModalEl.addEventListener("shown.bs.modal", function () {
    refreshAllGateStatus().then(function () {
      if (searchInput && referralModalEl.dataset.plainteReady !== "1") {
        searchInput.focus();
      } else if (
        diagnosticSearchInput &&
        referralModalEl.dataset.plainteReady === "1" &&
        referralModalEl.dataset.diagnosticReady !== "1"
      ) {
        diagnosticSearchInput.focus();
      }
    });
  });

  applyGateState(
    referralModalEl.dataset.plainteReady === "1",
    referralModalEl.dataset.diagnosticReady === "1",
  );

  function showDiagnosticError(message) {
    if (!diagnosticErrorBox) {
      return;
    }
    diagnosticErrorBox.textContent = message;
    diagnosticErrorBox.classList.remove("d-none");
    if (diagnosticStatusBox) {
      diagnosticStatusBox.classList.add("d-none");
    }
  }

  function hideDiagnosticError() {
    if (diagnosticErrorBox) {
      diagnosticErrorBox.classList.add("d-none");
      diagnosticErrorBox.textContent = "";
    }
  }

  function setDiagnosticStatus(message) {
    if (!diagnosticStatusBox) {
      return;
    }
    if (!message) {
      diagnosticStatusBox.classList.add("d-none");
      diagnosticStatusBox.textContent = "";
      return;
    }
    diagnosticStatusBox.textContent = message;
    diagnosticStatusBox.classList.remove("d-none");
  }

  function hideDiagnosticResults() {
    if (!diagnosticResultsBox) {
      return;
    }
    diagnosticResultsBox.classList.add("d-none");
    diagnosticResultsBox.innerHTML = "";
  }

  async function saveDiagnostic(diagId) {
    if (savingDiagnostic) {
      return;
    }
    if (referralModalEl.dataset.plainteReady !== "1") {
      showDiagnosticError("Complaint is required before referral.");
      return;
    }

    hideDiagnosticError();
    savingDiagnostic = true;
    setDiagnosticStatus("Saving diagnostic...");

    const body = new FormData();
    body.append("action", "save");
    body.append("client_id", getClientId());
    body.append("date", getVisitDate());
    body.append("service", getService() || "0");
    body.append("diag_id", String(diagId));

    try {
      const response = await fetch(diagnosticApiUrl, {
        method: "POST",
        body,
      });
      const data = parseJsonResponse(await response.text());

      if (data.status !== "success" || !data.has_diagnostic) {
        showDiagnosticError(
          data.message || "Failed to save the diagnostic. Please try again.",
        );
        setDiagnosticStatus("");
        await refreshAllGateStatus();
        return;
      }

      hideDiagnosticResults();
      hideDiagnosticError();
      setDiagnosticStatus("");
      await refreshAllGateStatus();
    } catch (error) {
      console.error("Failed to save referral diagnostic:", error);
      showDiagnosticError("Failed to save the diagnostic. Please try again.");
      setDiagnosticStatus("");
      await refreshAllGateStatus();
    } finally {
      savingDiagnostic = false;
    }
  }

  function renderDiagnosticResults(rows) {
    if (!diagnosticResultsBox) {
      return;
    }

    diagnosticResultsBox.innerHTML = "";
    const items = Array.isArray(rows) ? rows : [];

    items.forEach((row) => {
      const button = document.createElement("button");
      button.type = "button";
      button.className = "referral-plainte-item";
      button.textContent = row.label || ((row.english || "") + " / " + (row.french || ""));
      button.addEventListener("click", function () {
        saveDiagnostic(row.id);
      });
      diagnosticResultsBox.appendChild(button);
    });

    if (!diagnosticResultsBox.childElementCount) {
      hideDiagnosticResults();
      return;
    }

    diagnosticResultsBox.classList.remove("d-none");
  }

  async function runDiagnosticSearch(query) {
    const requestId = ++diagnosticActiveQuery;
    const term = String(query || "").trim();

    if (term.length < 1) {
      hideDiagnosticResults();
      return;
    }

    try {
      const params = new URLSearchParams({
        action: "search",
        q: term,
      });
      const response = await fetch(diagnosticApiUrl + "?" + params.toString());
      const data = parseJsonResponse(await response.text());
      if (requestId !== diagnosticActiveQuery) {
        return;
      }
      renderDiagnosticResults(data.results || []);
    } catch (error) {
      console.error("Failed to search diagnostics:", error);
      if (requestId === diagnosticActiveQuery) {
        showDiagnosticError("Unable to search diagnostics. Please try again.");
        hideDiagnosticResults();
      }
    }
  }

  if (diagnosticSearchInput) {
    diagnosticSearchInput.addEventListener("input", function () {
      hideDiagnosticError();
      const value = diagnosticSearchInput.value;
      window.clearTimeout(diagnosticSearchTimer);
      diagnosticSearchTimer = window.setTimeout(function () {
        runDiagnosticSearch(value);
      }, 250);
    });

    diagnosticSearchInput.addEventListener("keydown", function (event) {
      if (event.key === "Escape") {
        hideDiagnosticResults();
      }
    });
  }

  document.addEventListener("click", function (event) {
    if (!diagnosticResultsBox || diagnosticResultsBox.classList.contains("d-none")) {
      return;
    }
    const wrap = diagnosticSearchInput ? diagnosticSearchInput.parentElement : null;
    if (wrap && wrap.contains(event.target)) {
      return;
    }
    hideDiagnosticResults();
  });

  function renderSavedComplaints(complaints) {
    if (!savedComplaintsWrap || !savedComplaintsBox) {
      return;
    }
    savedComplaintsBox.innerHTML = "";
    if (!complaints.length) {
      savedComplaintsWrap.classList.add("d-none");
      return;
    }
    complaints.forEach(function (item) {
      savedComplaintsBox.appendChild(
        createRequirementRow(
          item.plainte || "Unknown complaint",
          "Delete complaint",
          function () {
            requestDeleteRequirement({
              type: "complaint",
              vitalSignId: item.vital_sign_id,
              plainteId: item.plainte_id,
              label: item.plainte || "this complaint",
            });
          },
        ),
      );
    });
    savedComplaintsWrap.classList.remove("d-none");
  }

  function renderSavedDiagnostics(diagnostics) {
    if (!savedDiagnosticsWrap || !savedDiagnosticsBox) {
      return;
    }
    savedDiagnosticsBox.innerHTML = "";
    if (!diagnostics.length) {
      savedDiagnosticsWrap.classList.add("d-none");
      return;
    }
    diagnostics.forEach(function (item) {
      savedDiagnosticsBox.appendChild(
        createRequirementRow(
          item.label || ((item.english || "") + " / " + (item.french || "")),
          "Delete diagnostic",
          function () {
            requestDeleteRequirement({
              type: "diagnostic",
              diagClientId: item.diag_client_id,
              label: item.label || "this diagnostic",
            });
          },
        ),
      );
    });
    savedDiagnosticsWrap.classList.remove("d-none");
  }

  function createRequirementRow(text, deleteLabel, onDelete) {
    const row = document.createElement("div");
    row.className = "referral-requirement-row";

    const label = document.createElement("div");
    label.className = "referral-requirement-text";
    label.textContent = text;

    const button = document.createElement("button");
    button.type = "button";
    button.className = "btn btn-sm btn-danger";
    button.textContent = "Delete";
    button.setAttribute("aria-label", deleteLabel);
    button.title = deleteLabel;
    button.addEventListener("click", function (event) {
      event.preventDefault();
      event.stopPropagation();
      onDelete();
    });

    row.appendChild(label);
    row.appendChild(button);
    return row;
  }

  function requestDeleteRequirement(payload) {
    pendingDelete = payload;
    if (deleteConfirmTitle) {
      deleteConfirmTitle.textContent =
        payload.type === "complaint" ? "Delete complaint?" : "Delete diagnostic?";
    }
    if (deleteConfirmBody) {
      deleteConfirmBody.textContent =
        payload.type === "complaint"
          ? 'Delete the complaint "' + payload.label + '" from this visit? The complaint will remain in the catalog.'
          : 'Delete the diagnostic "' + payload.label + '" from this visit? The diagnostic will remain in the catalog.';
    }
    if (deleteConfirmModal) {
      ensureConfirmModalInBody(deleteConfirmModalEl);
      deleteConfirmModal.show();
      return;
    }
    if (window.confirm(deleteConfirmBody ? deleteConfirmBody.textContent : "Delete this requirement?")) {
      performPendingDelete();
    }
  }

  async function performPendingDelete() {
    if (!pendingDelete || deletingRequirement) {
      return;
    }
    const current = pendingDelete;
    deletingRequirement = true;
    try {
      const body = new FormData();
      body.append("action", "delete");
      body.append("client_id", getClientId());
      body.append("date", getVisitDate());
      let url = apiUrl;
      if (current.type === "complaint") {
        body.append("vital_sign_id", String(current.vitalSignId || ""));
        body.append("plainte_id", String(current.plainteId || ""));
      } else {
        url = diagnosticApiUrl;
        body.append("diag_client_id", String(current.diagClientId || ""));
      }

      const response = await fetch(url, { method: "POST", body });
      const data = parseJsonResponse(await response.text());
      if (data.status !== "success") {
        const box = current.type === "complaint" ? errorBox : diagnosticErrorBox;
        if (box) {
          box.textContent = data.message || "Failed to delete. Please try again.";
          box.classList.remove("d-none");
        }
        return;
      }
      await refreshAllGateStatus();
    } catch (error) {
      console.error("Failed to delete referral requirement:", error);
    } finally {
      deletingRequirement = false;
      pendingDelete = null;
    }
  }

  deleteCancelBtn?.addEventListener("click", function () {
    pendingDelete = null;
    deleteConfirmModal?.hide();
  });

  deleteConfirmBtn?.addEventListener("click", function () {
    deleteConfirmModal?.hide();
    performPendingDelete();
  });

  deleteConfirmModalEl?.addEventListener("hidden.bs.modal", cleanupReferralModalOverlay);
}

/**
 * Dirty-form protection for the referral modal.
 * Prevents accidental close / navigation while unsaved fields exist.
 */
function initReferralDirtyGuard({ referralForm, referralModalEl, saveBtn }) {
  if (!referralForm || !referralModalEl || typeof bootstrap === "undefined") {
    window.ReferralDirtyGuard = {
      markCleanAndClose() {},
    };
    return;
  }

  const unsavedModalEl = document.getElementById("referralUnsavedModal");
  const cancelConfirmModalEl = document.getElementById("referralCancelConfirmModal");
  const closeBtn = document.getElementById("referralModalCloseBtn");
  const cancelBtn = document.getElementById("referralModalCancelBtn");
  const unsavedContinueBtn = document.getElementById("referralUnsavedContinueBtn");
  const unsavedDiscardBtn = document.getElementById("referralUnsavedDiscardBtn");
  const cancelContinueBtn = document.getElementById("referralCancelContinueBtn");
  const cancelConfirmBtn = document.getElementById("referralCancelConfirmBtn");

  const referralModal = bootstrap.Modal.getOrCreateInstance(referralModalEl);
  const unsavedModal = unsavedModalEl
    ? bootstrap.Modal.getOrCreateInstance(unsavedModalEl)
    : null;
  const cancelConfirmModal = cancelConfirmModalEl
    ? bootstrap.Modal.getOrCreateInstance(cancelConfirmModalEl)
    : null;

  let dirty = false;
  let baseline = "";
  let allowHide = false;
  let trackingEnabled = false;

  function serializeForm() {
    const data = new FormData(referralForm);
    const pairs = [];
    data.forEach((value, key) => {
      pairs.push(key + "=" + String(value ?? ""));
    });
    pairs.sort();
    return pairs.join("&");
  }

  function refreshDirtyFromForm() {
    if (!trackingEnabled) {
      return;
    }
    dirty = serializeForm() !== baseline;
  }

  function markClean() {
    dirty = false;
    baseline = serializeForm();
    trackingEnabled = true;
  }

  function resetFormToClean() {
    clearReferralFormErrors();
    referralForm.reset();
    syncCaregiverContactUI();
    updateEmergencyFieldRequirements();
    updateTransportFieldVisibility();
    markClean();
  }

  function closeReferralModalCleanly() {
    allowHide = true;
    dirty = false;
    trackingEnabled = false;
    referralModal.hide();
  }

  function showUnsavedWarning() {
    if (!unsavedModal) {
      return;
    }
    ensureConfirmModalInBody(unsavedModalEl);
    unsavedModal.show();
  }

  function showCancelConfirmation() {
    if (!cancelConfirmModal) {
      return;
    }
    ensureConfirmModalInBody(cancelConfirmModalEl);
    cancelConfirmModal.show();
  }

  function requestCloseWithGuards() {
    refreshDirtyFromForm();
    if (!dirty) {
      closeReferralModalCleanly();
      return;
    }
    showUnsavedWarning();
  }

  referralModalEl.addEventListener("shown.bs.modal", function () {
    clearReferralFormErrors();
    // Capture baseline after any caller prefill settles.
    window.setTimeout(markClean, 0);
  });

  referralModalEl.addEventListener("hide.bs.modal", function (event) {
    if (allowHide) {
      allowHide = false;
      return;
    }

    refreshDirtyFromForm();
    if (!dirty) {
      return;
    }

    event.preventDefault();
    showUnsavedWarning();
  });

  referralModalEl.addEventListener("hidden.bs.modal", function () {
    trackingEnabled = false;
    dirty = false;
    allowHide = false;
    cleanupReferralModalOverlay();
  });

  referralForm.addEventListener("input", refreshDirtyFromForm);
  referralForm.addEventListener("change", refreshDirtyFromForm);

  closeBtn?.addEventListener("click", function (event) {
    event.preventDefault();
    requestCloseWithGuards();
  });

  cancelBtn?.addEventListener("click", function (event) {
    event.preventDefault();
    requestCloseWithGuards();
  });

  unsavedContinueBtn?.addEventListener("click", function () {
    unsavedModal?.hide();
  });

  unsavedDiscardBtn?.addEventListener("click", function () {
    unsavedModal?.hide();
    // Intentional leave path: require second confirmation.
    window.setTimeout(showCancelConfirmation, 150);
  });

  cancelContinueBtn?.addEventListener("click", function () {
    cancelConfirmModal?.hide();
  });

  cancelConfirmBtn?.addEventListener("click", function () {
    cancelConfirmModal?.hide();
    resetFormToClean();
    closeReferralModalCleanly();
  });

  [unsavedModalEl, cancelConfirmModalEl].forEach(function (el) {
    el?.addEventListener("hidden.bs.modal", cleanupReferralModalOverlay);
  });

  window.addEventListener("beforeunload", function (event) {
    refreshDirtyFromForm();
    if (!dirty || !referralModalEl.classList.contains("show")) {
      return;
    }
    event.preventDefault();
    event.returnValue = "";
  });

  window.ReferralDirtyGuard = {
    markClean() {
      markClean();
    },
    markCleanAndClose() {
      markClean();
      closeReferralModalCleanly();
    },
    isDirty() {
      refreshDirtyFromForm();
      return dirty;
    },
  };

  // Silence unused lint for saveBtn in this scope (used by caller for double-submit).
  void saveBtn;
}

function ensureConfirmModalInBody(modalEl) {
  if (modalEl && modalEl.parentElement !== document.body) {
    document.body.appendChild(modalEl);
  }
}

function ensureReferralModalsInBody() {
  [
    "referralModal",
    "referralUnsavedModal",
    "referralCancelConfirmModal",
    "referralDeleteConfirmModal",
    "caregiverPhoneModal",
  ].forEach(function (id) {
    ensureConfirmModalInBody(document.getElementById(id));
  });
}

function interceptReferralModalTriggers(referralModalEl) {
  if (!referralModalEl || typeof bootstrap === "undefined") {
    return;
  }

  document.addEventListener(
    "click",
    function (event) {
      const trigger = event.target.closest('[data-bs-target="#referralModal"]');
      if (!trigger) {
        return;
      }
      event.preventDefault();
      event.stopPropagation();
      bootstrap.Modal.getOrCreateInstance(referralModalEl).show();
    },
    true,
  );
}

function cleanupReferralModalOverlay() {
  const openModal = document.querySelector(".modal.show");
  if (openModal) {
    return;
  }

  document.querySelectorAll(".modal-backdrop").forEach(function (backdrop) {
    backdrop.remove();
  });

  document.body.classList.remove("modal-open");
  document.body.style.removeProperty("overflow");
  document.body.style.removeProperty("padding-right");
}

function ensurePhoneModalInBody() {
  const modal = document.getElementById("caregiverPhoneModal");
  if (modal && modal.parentElement !== document.body) {
    document.body.appendChild(modal);
  }
}

function stackCaregiverPhoneModal() {
  const modal = document.getElementById("caregiverPhoneModal");
  if (!modal) {
    return;
  }

  modal.style.zIndex = "1065";
}

function focusCaregiverPhoneInput() {
  stackCaregiverPhoneModal();

  window.setTimeout(() => {
    const backdrops = document.querySelectorAll(".modal-backdrop");
    const topBackdrop = backdrops[backdrops.length - 1];
    if (topBackdrop) {
      topBackdrop.style.zIndex = "1060";
    }
  }, 0);

  const input = document.getElementById("caregiverPhoneInput");
  if (!input) {
    return;
  }

  input.readOnly = false;
  input.disabled = false;
  input.removeAttribute("readonly");
  input.removeAttribute("disabled");
  input.focus();
  input.select();
}

function normalizeContactValue(contact) {
  const value = String(contact ?? "").trim();
  return CAREGIVER_PHONE_PATTERN.test(value) ? value : "";
}

function isValidCaregiverPhone(contact) {
  return CAREGIVER_PHONE_PATTERN.test(String(contact ?? "").trim());
}

function getSelectedCaregiverOption() {
  const caregiverSelect = document.getElementById("caregiver_id");
  if (!caregiverSelect || caregiverSelect.selectedIndex < 0) {
    return null;
  }

  return caregiverSelect.options[caregiverSelect.selectedIndex];
}

function syncCaregiverContactUI() {
  const caregiverSelect = document.getElementById("caregiver_id");
  const caregiverContact = document.getElementById("caregiver_contact");
  const caregiverPhoneBtn = document.getElementById("caregiverPhoneBtn");
  const contactHint = document.getElementById("caregiverContactHint");
  const contactWarning = document.getElementById("caregiverContactWarning");

  if (!caregiverSelect || !caregiverContact || !caregiverPhoneBtn) {
    return;
  }

  const selectedOption = getSelectedCaregiverOption();
  const caregiverId = caregiverSelect.value;

  caregiverContact.classList.remove("is-invalid");
  contactHint?.classList.add("d-none");
  contactWarning?.classList.add("d-none");

  if (!caregiverId) {
    caregiverContact.value = "";
    caregiverContact.placeholder = "Select a health care provider";
    caregiverPhoneBtn.classList.add("d-none");
    return;
  }

  const contact = normalizeContactValue(selectedOption?.dataset.contact ?? "");
  caregiverContact.value = contact;

  if (contact) {
    caregiverContact.placeholder = "";
    contactHint?.classList.remove("d-none");
    caregiverPhoneBtn.textContent = "Edit Phone Number";
    caregiverPhoneBtn.classList.remove("d-none");
    return;
  }

  caregiverContact.placeholder = "No registered phone number";
  contactWarning?.classList.remove("d-none");
  caregiverPhoneBtn.textContent = "Update Phone Number";
  caregiverPhoneBtn.classList.remove("d-none");
}

function formatRhieProfileText(profile) {
  if (!profile) {
    return "No RHIE profile — add license and phone via Update Phone Number or User Control.";
  }
  const parts = [];
  if (profile.name) parts.push(profile.name);
  if (profile.license_number) parts.push("License: " + profile.license_number);
  if (profile.qualification_code) parts.push("Qualification: " + profile.qualification_code);
  if (profile.specialty_code) parts.push("Specialty: " + profile.specialty_code);
  if (profile.phone) parts.push("Phone: " + profile.phone);
  if (profile.email) parts.push("Email: " + profile.email);
  return parts.length ? parts.join(" · ") : "Profile incomplete — add license and phone.";
}

function getSelectedProviderProfile() {
  const selected = getSelectedCaregiverOption();
  const loggedIn = window.LOGGED_IN_PROVIDER;
  if (!selected?.value) {
    return loggedIn ?? null;
  }
  return {
    id: selected.value,
    name: selected.dataset.fullname ?? "",
    phone: selected.dataset.contact ?? "",
    license_number: selected.dataset.license ?? "",
    qualification_code: selected.dataset.qualification ?? "",
    specialty_code: selected.dataset.specialty ?? "",
    email: selected.dataset.email ?? "",
  };
}

function updateRhiePreview() {
  const preview = document.getElementById("caregiverRhiePreviewText");
  const box = document.getElementById("caregiverRhiePreview");
  if (!preview) return;

  const loggedIn = window.LOGGED_IN_PROVIDER;
  const selected = getSelectedProviderProfile();
  const isLoggedInUser =
    loggedIn?.id && selected?.id && String(loggedIn.id) === String(selected.id);

  let text = formatRhieProfileText(selected);
  if (loggedIn?.id && !isLoggedInUser) {
    text +=
      " · Logged-in user (" +
      (loggedIn.name || "you") +
      ") will also be recorded as transfer author";
    if (loggedIn.license_number) {
      text += " — author license: " + loggedIn.license_number;
    }
  } else if (isLoggedInUser) {
    text = "Logged-in provider · " + text;
  }

  preview.textContent = text;
  if (box) {
    const complete = selected?.license_number && selected?.phone;
    box.classList.toggle("alert-info", !!complete);
    box.classList.toggle("alert-warning", !complete);
  }
}

function openCaregiverPhoneModal() {
  const caregiverSelect = document.getElementById("caregiver_id");
  const caregiverPhoneInput = document.getElementById("caregiverPhoneInput");
  const caregiverPhoneProviderName = document.getElementById("caregiverPhoneProviderName");
  const caregiverPhoneAlert = document.getElementById("caregiverPhoneAlert");
  const caregiverPhoneModalEl = document.getElementById("caregiverPhoneModal");

  if (!caregiverSelect?.value || !caregiverPhoneModalEl) {
    return;
  }

  ensurePhoneModalInBody();

  const selectedOption = getSelectedCaregiverOption();
  const currentContact = normalizeContactValue(selectedOption?.dataset.contact ?? "");

  if (caregiverPhoneProviderName) {
    caregiverPhoneProviderName.textContent = selectedOption?.dataset.fullname
      ? "Provider: " + selectedOption.dataset.fullname
      : "";
  }

  if (caregiverPhoneInput) {
    caregiverPhoneInput.value = currentContact;
    caregiverPhoneInput.readOnly = false;
    caregiverPhoneInput.disabled = false;
    caregiverPhoneInput.classList.remove("is-invalid");
  }

  const licenseInput = document.getElementById("caregiverLicenseInput");
  const qualInput = document.getElementById("caregiverQualificationInput");
  const specInput = document.getElementById("caregiverSpecialtyInput");
  if (licenseInput) licenseInput.value = selectedOption?.dataset.license ?? "";
  if (qualInput) qualInput.value = selectedOption?.dataset.qualification ?? "";
  if (specInput) specInput.value = selectedOption?.dataset.specialty ?? "";

  if (caregiverPhoneAlert) {
    caregiverPhoneAlert.classList.add("d-none");
    caregiverPhoneAlert.textContent = "";
  }

  if (typeof bootstrap !== "undefined") {
    bootstrap.Modal.getOrCreateInstance(caregiverPhoneModalEl).show();
  }
}

function saveCaregiverPhone() {
  const BASE_URL = base_url;
  const caregiverSelect = document.getElementById("caregiver_id");
  const caregiverPhoneInput = document.getElementById("caregiverPhoneInput");
  const caregiverPhoneAlert = document.getElementById("caregiverPhoneAlert");
  const caregiverPhoneModalEl = document.getElementById("caregiverPhoneModal");
  const saveCaregiverPhoneBtn = document.getElementById("saveCaregiverPhoneBtn");

  const userId = caregiverSelect?.value ?? "";
  const contact = caregiverPhoneInput?.value.trim() ?? "";

  if (caregiverPhoneAlert) {
    caregiverPhoneAlert.classList.add("d-none");
    caregiverPhoneAlert.textContent = "";
  }

  if (!isValidCaregiverPhone(contact)) {
    if (caregiverPhoneAlert) {
      caregiverPhoneAlert.textContent = CAREGIVER_PHONE_INVALID_MESSAGE;
      caregiverPhoneAlert.classList.remove("d-none");
    }
    caregiverPhoneInput?.classList.add("is-invalid");
    return;
  }

  caregiverPhoneInput?.classList.remove("is-invalid");
  if (saveCaregiverPhoneBtn) {
    saveCaregiverPhoneBtn.disabled = true;
  }

  const formData = new FormData();
  formData.append("user_id", userId);
  formData.append("contact", contact);
  formData.append("license_number", document.getElementById("caregiverLicenseInput")?.value?.trim() ?? "");
  formData.append("qualification_code", document.getElementById("caregiverQualificationInput")?.value?.trim() ?? "");
  formData.append("specialty_code", document.getElementById("caregiverSpecialtyInput")?.value?.trim() ?? "");

  fetch(BASE_URL + "../transfert/api/update_caregiver_contact.php", {
    method: "POST",
    body: formData,
  })
    .then(async (response) => {
      const rawText = await response.text();
      return JSON.parse(rawText);
    })
    .then((data) => {
      if (data.status !== "success") {
        throw new Error(data.message || "Failed to update phone number");
      }

      const selectedOption = getSelectedCaregiverOption();
      if (selectedOption) {
        selectedOption.dataset.contact = normalizeContactValue(data.contact ?? contact);
        if (data.license_number !== undefined) {
          selectedOption.dataset.license = data.license_number ?? "";
        }
        if (data.qualification_code !== undefined) {
          selectedOption.dataset.qualification = data.qualification_code ?? "";
        }
        if (data.specialty_code !== undefined) {
          selectedOption.dataset.specialty = data.specialty_code ?? "";
        }
      }

      syncCaregiverContactUI();
      updateRhiePreview();

      if (caregiverPhoneModalEl && typeof bootstrap !== "undefined") {
        bootstrap.Modal.getOrCreateInstance(caregiverPhoneModalEl).hide();
      }
    })
    .catch((error) => {
      if (caregiverPhoneAlert) {
        caregiverPhoneAlert.textContent = error.message;
        caregiverPhoneAlert.classList.remove("d-none");
      }
    })
    .finally(() => {
      if (saveCaregiverPhoneBtn) {
        saveCaregiverPhoneBtn.disabled = false;
      }
    });
}

function initTransportFieldVisibility() {
  const transportType = document.getElementById("transport_type");
  const ambulanceSource = document.getElementById("ambulance_source");

  transportType?.addEventListener("change", updateTransportFieldVisibility);
  ambulanceSource?.addEventListener("change", updateTransportFieldVisibility);
  updateTransportFieldVisibility();
}

function initRhieTransferTypeVisibility() {
  const rhieType = document.getElementById("rhie_transfer_type");
  const parentWrap = document.querySelector(".referral-counter-parent");
  const parentInput = document.getElementById("parent_referral_id");

  const sync = () => {
    const isCounter = rhieType?.value === "3";
    parentWrap?.classList.toggle("d-none", !isCounter);
    if (parentInput) {
      parentInput.required = isCounter;
    }
  };

  rhieType?.addEventListener("change", sync);
  sync();
}

function updateTransportFieldVisibility() {
  const transportType = document.getElementById("transport_type");
  const ambulanceSource = document.getElementById("ambulance_source");
  const transportRequired = document.getElementById("transport_required");
  const ambulanceWrap = document.querySelector(".referral-transport-ambulance");
  const borrowedWrap = document.querySelector(".referral-transport-borrowed");
  const privateWrap = document.querySelector(".referral-transport-private");

  const isAmbulance = transportType?.value === "1";
  const needsTransport = ["1", "3", "4"].includes(transportType?.value ?? "");

  if (transportRequired) {
    transportRequired.checked = needsTransport;
  }

  ambulanceWrap?.classList.toggle("d-none", !isAmbulance);

  if (ambulanceSource) {
    ambulanceSource.required = isAmbulance;
  }

  if (!isAmbulance) {
    borrowedWrap?.classList.add("d-none");
    privateWrap?.classList.add("d-none");
    if (ambulanceSource) {
      ambulanceSource.value = "";
    }
    return;
  }

  const source = ambulanceSource?.value ?? "";
  borrowedWrap?.classList.toggle("d-none", source !== "2");
  privateWrap?.classList.toggle("d-none", source !== "3");

  const providerFacility = document.getElementById("provider_facility_id");
  const privateName = document.getElementById("private_provider_name");
  if (providerFacility) {
    providerFacility.required = source === "2";
  }
  if (privateName) {
    privateName.required = source === "3";
  }
}

function updateEmergencyFieldRequirements() {
  const referralTypeSelect = document.getElementById("referral_type");
  const ambulanceCallTime = document.getElementById("ambulance_call_time");
  const departureTime = document.getElementById("departure_time");

  if (!referralTypeSelect || !ambulanceCallTime || !departureTime) {
    return;
  }

  const isEmergency = referralTypeSelect.value === "1";

  ambulanceCallTime.required = isEmergency;
  departureTime.required = isEmergency;

  toggleEmergencyRequiredMarker(ambulanceCallTime, isEmergency);
  toggleEmergencyRequiredMarker(departureTime, isEmergency);
}

function toggleEmergencyRequiredMarker(field, isRequired) {
  const label = field.closest(".mb-3")?.querySelector(".form-label");
  if (!label) {
    return;
  }

  label.querySelector(".referral-required-emergency")?.remove();

  if (isRequired) {
    const mark = document.createElement("span");
    mark.className = "referral-required referral-required-emergency";
    mark.setAttribute("aria-hidden", "true");
    mark.textContent = "*";
    label.appendChild(mark);
  }
}

function validateReferralForm(form) {
  const errors = [];
  const referralType = form.referral_type?.value?.trim() ?? "";
  const referralDate = form.referral_date?.value?.trim() ?? "";
  const receivingFacility = form.receiving_facility_id?.value?.trim() ?? "";
  const referralReason = form.referral_reason_id?.value?.trim() ?? "";
  const ambulanceCallTime = form.ambulance_call_time?.value?.trim() ?? "";
  const departureTime = form.departure_time?.value?.trim() ?? "";

  if (referralType === "") {
    errors.push("Referral type is required");
  }

  if (referralDate === "") {
    errors.push("Referral date is required");
  }

  if (receivingFacility === "") {
    errors.push("Receiving facility is required");
  } else {
    const selectedFacility = form.receiving_facility_id?.selectedOptions?.[0];
    if (
      selectedFacility &&
      selectedFacility.dataset.fosaid !== undefined &&
      String(selectedFacility.dataset.fosaid).trim() === ""
    ) {
      errors.push("Receiving facility has no FOSA ID — choose a facility registered on HIE (with ref_fosaid)");
    }
  }

  if (referralReason === "") {
    errors.push("Referral reason is required");
  }

  const referralStatus = form.referral_status?.value?.trim() ?? "";
  const insuranceType = form.insurance_type?.value?.trim() ?? "";
  const serviceType = form.service_type?.value?.trim() ?? "";
  const caregiverId = form.caregiver_id?.value?.trim() ?? "";
  const transportType = form.transport_type?.value?.trim() ?? "";
  const ambulanceSource = form.ambulance_source?.value?.trim() ?? "";

  if (referralStatus === "") {
    errors.push("Referral status is required");
  }

  if (insuranceType === "") {
    errors.push("Insurance type is required");
  }

  if (serviceType === "") {
    errors.push("Service type is required");
  }

  if (caregiverId === "") {
    errors.push("Referring health care provider is required");
  } else {
    const selectedOption = getSelectedCaregiverOption();
    const contact = normalizeContactValue(selectedOption?.dataset.contact ?? "");
    if (!contact) {
      errors.push(CAREGIVER_NO_PHONE_MESSAGE);
    }
  }

  if (referralType === "1") {
    if (ambulanceCallTime === "") {
      errors.push("Ambulance call time is required for emergency referrals");
    }

    if (departureTime === "") {
      errors.push("Departure time is required for emergency referrals");
    }
  }

  if (transportType === "") {
    errors.push("Transport type is required");
  }

  if (transportType === "1") {
    if (ambulanceSource === "") {
      errors.push("Ambulance source is required when transport is ambulance");
    }
    if (ambulanceSource === "2" && (form.provider_facility_id?.value?.trim() ?? "") === "") {
      errors.push("Provider facility is required when ambulance is borrowed from another facility");
    }
    if (ambulanceSource === "3" && (form.private_provider_name?.value?.trim() ?? "") === "") {
      errors.push("Private provider name is required for private ambulance transport");
    }
    if (ambulanceSource === "3" && (form.provider_phone?.value?.trim() ?? "") === "") {
      errors.push("Provider phone is required for private ambulance transport");
    }
  }

  if (form.rhie_transfer_type?.value === "3" && (form.parent_referral_id?.value?.trim() ?? "") === "") {
    errors.push("Original referral ID is required for counter-referral");
  }

  return errors;
}

function initReferralFeedbackModal({ BASE_URL, referralForm }) {
  const modalEl = document.getElementById("referralFeedbackModal");
  const openBtn = document.getElementById("openReferralFeedbackBtn");
  const saveBtn = document.getElementById("saveReferralFeedbackBtn");
  const linesWrap = document.getElementById("feedbackTreatmentLines");
  const addLineBtn = document.getElementById("addFeedbackTreatmentBtn");
  const facilitySelect = document.getElementById("feedback_referred_back_facility_id");
  const alertBox = document.getElementById("referralFeedbackAlert");

  if (!modalEl || !saveBtn) {
    return;
  }

  fetch(BASE_URL + "../transfert/api/get_facilities.php")
    .then((r) => r.json())
    .then((data) => {
      if (!facilitySelect) {
        return;
      }
      facilitySelect.innerHTML = '<option value="">Select facility</option>';
      data.forEach((f) => {
        const opt = document.createElement("option");
        opt.value = f.id;
        opt.textContent = f.name;
        facilitySelect.appendChild(opt);
      });
    })
    .catch(() => {});

  openBtn?.addEventListener("click", () => {
    const rid = openBtn.dataset.referralId || "";
    const feedbackIdInput = document.getElementById("feedback_referral_id");
    if (feedbackIdInput && rid) {
      feedbackIdInput.value = rid;
    } else if (referralForm) {
      const clientId = referralForm.querySelector('[name="client_id"]')?.value ?? "";
      const visitDate = referralForm.querySelector('[name="visit_date"]')?.value ?? "";
      fetch(
        BASE_URL +
          "../transfert/api/get_referral_for_feedback.php?client_id=" +
          encodeURIComponent(clientId) +
          "&date=" +
          encodeURIComponent(visitDate),
      )
        .then((r) => r.json())
        .then((data) => {
          if (feedbackIdInput && data.referral_id) {
            feedbackIdInput.value = String(data.referral_id);
          }
        })
        .catch(() => {});
    }
    if (typeof bootstrap !== "undefined") {
      bootstrap.Modal.getOrCreateInstance(modalEl).show();
    }
  });

  addLineBtn?.addEventListener("click", () => {
    if (!linesWrap) {
      return;
    }
    const row = document.createElement("div");
    row.className = "row g-2 mb-2 feedback-treatment-row";
    row.innerHTML =
      '<div class="col-md-3"><select class="form-control feedback-treatment-type"><option value="1">Medication</option><option value="2">Procedure</option><option value="3">Other</option></select></div>' +
      '<div class="col-md-8"><input type="text" class="form-control feedback-treatment-desc" placeholder="Description"></div>' +
      '<div class="col-md-1"><button type="button" class="btn btn-outline-danger btn-sm w-100 remove-treatment-line">×</button></div>';
    linesWrap.appendChild(row);
    row.querySelector(".remove-treatment-line")?.addEventListener("click", () => row.remove());
  });

  saveBtn.addEventListener("click", () => {
    const form = document.getElementById("referralFeedbackForm");
    if (!form) {
      return;
    }

    const treatments = [];
    document.querySelectorAll(".feedback-treatment-row").forEach((row) => {
      const type = row.querySelector(".feedback-treatment-type")?.value ?? "";
      const desc = row.querySelector(".feedback-treatment-desc")?.value?.trim() ?? "";
      if (type && desc) {
        treatments.push({ treatment_type: type, description: desc });
      }
    });

    const body = new FormData(form);
    body.append("treatments", JSON.stringify(treatments));

    saveBtn.disabled = true;
    fetch(BASE_URL + "../transfert/api/save_referral_feedback.php", { method: "POST", body })
      .then(async (r) => ({ ok: r.ok, data: JSON.parse(await r.text()) }))
      .then(({ ok, data }) => {
        if (!alertBox) {
          return;
        }
        alertBox.classList.remove("d-none");
        if (ok && data.status === "success") {
          alertBox.className = "alert alert-success";
          alertBox.textContent = data.message || "Feedback saved.";
        } else {
          alertBox.className = "alert alert-danger";
          alertBox.textContent = data.message || "Failed to save feedback.";
        }
      })
      .catch((e) => {
        if (alertBox) {
          alertBox.className = "alert alert-danger";
          alertBox.classList.remove("d-none");
          alertBox.textContent = e.message;
        }
      })
      .finally(() => {
        saveBtn.disabled = false;
      });
  });
}

function clearReferralFormErrors() {
  document.querySelectorAll("#referralForm .is-invalid").forEach((el) => {
    el.classList.remove("is-invalid");
  });

  document
    .querySelectorAll("#referralForm .invalid-feedback")
    .forEach((el) => {
      el.remove();
    });

  const alertBox = document.getElementById("referralAlert");
  if (alertBox) {
    alertBox.classList.add("d-none");
    alertBox.innerHTML = "";
  }
}

function showReferralValidationErrors(errors) {
  const alertBox = document.getElementById("referralAlert");
  alertBox.className = "alert alert-danger";
  alertBox.classList.remove("d-none");
  alertBox.innerHTML = "Please correct the highlighted fields.";

  errors.forEach((error) => {
    if (error.includes("Client ID")) {
      showFieldError(document.querySelector('[name="client_id"]'), error);
    }

    if (error.includes("Referral type")) {
      showFieldError(document.querySelector('[name="referral_type"]'), error);
    }

    if (
      error.includes("Referral date") ||
      error.includes("referral created today") ||
      error.includes("Only one referral is allowed per patient per day")
    ) {
      showFieldError(document.querySelector('[name="referral_date"]'), error);
    }

    if (error.includes("Referral reason")) {
      showFieldError(document.querySelector('[name="referral_reason_id"]'), error);
    }

    if (error.includes("Receiving facility")) {
      showFieldError(
        document.querySelector('[name="receiving_facility_id"]'),
        error,
      );
    }

    if (error.includes("Referral status")) {
      showFieldError(document.querySelector('[name="referral_status"]'), error);
    }

    if (error.includes("Insurance type")) {
      showFieldError(document.querySelector('[name="insurance_type"]'), error);
    }

    if (error.includes("Service type")) {
      showFieldError(document.querySelector('[name="service_type"]'), error);
    }

    if (error.includes("Referring health care provider")) {
      showFieldError(document.querySelector('[name="caregiver_id"]'), error);
    }

    if (error.includes("registered phone number")) {
      showFieldError(document.querySelector('[name="caregiver_id"]'), error);
      showFieldError(document.querySelector('[name="caregiver_contact"]'), error);
      alertBox.innerHTML = error;
    }

    if (error.includes("Ambulance call time")) {
      showFieldError(
        document.querySelector('[name="ambulance_call_time"]'),
        error,
      );
    }

    if (error.includes("Departure time")) {
      showFieldError(document.querySelector('[name="departure_time"]'), error);
    }

    if (error.includes("Transport type")) {
      showFieldError(document.querySelector('[name="transport_type"]'), error);
    }

    if (error.includes("Ambulance source")) {
      showFieldError(document.querySelector('[name="ambulance_source"]'), error);
    }

    if (error.includes("Provider facility")) {
      showFieldError(document.querySelector('[name="provider_facility_id"]'), error);
    }

    if (error.includes("Private provider name")) {
      showFieldError(document.querySelector('[name="private_provider_name"]'), error);
    }

    if (
      error.includes("referral created today") ||
      error.includes("Only one referral is allowed per patient per day")
    ) {
      alertBox.innerHTML = error;
    }
  });
}

function showFieldError(field, message) {
  if (!field) {
    console.warn("Field not found for error:", message);
    return;
  }

  field.classList.add("is-invalid");

  const errorDiv = document.createElement("div");
  errorDiv.className = "invalid-feedback";
  errorDiv.innerText = message;
  field.parentNode.appendChild(errorDiv);
}
