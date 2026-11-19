document.addEventListener("DOMContentLoaded", function () {
  /*
  |--------------------------------------------------------------------------
  | INJECT SCOPED BOOTSTRAP CSS FOR MODAL
  |--------------------------------------------------------------------------
  */
  const style = document.createElement('style');
  style.innerHTML = `
    #referralModal {
        position: fixed; top: 0; left: 0; z-index: 10550;
        width: 100%; height: 100%;
        overflow-x: hidden; overflow-y: auto;
        outline: 0;
        background: rgba(0,0,0,0.6);
        display: none;
    }
    #referralModal.show { display: block !important; }
    #referralModal .modal-dialog {
        position: relative; width: auto; margin: 1.75rem auto; max-width: 800px;
    }
    #referralModal .modal-content {
        position: relative; display: flex; flex-direction: column;
        width: 100%; pointer-events: auto;
        background-color: #fff; background-clip: padding-box;
        border: 1px solid rgba(0,0,0,.2); border-radius: .5rem; outline: 0;
        box-shadow: 0 0.5rem 1rem rgba(0,0,0,.15);
    }
    #referralModal .row { display: flex; flex-wrap: wrap; margin-right: -15px; margin-left: -15px; }
    #referralModal .col-md-6, #referralModal .col-md-4, #referralModal .col-md-8, #referralModal .col-md-12 {
        position: relative; width: 100%; padding-right: 15px; padding-left: 15px;
    }
    @media (min-width: 768px) {
        #referralModal .col-md-4 { flex: 0 0 33.333333%; max-width: 33.333333%; }
        #referralModal .col-md-6 { flex: 0 0 50%; max-width: 50%; }
        #referralModal .col-md-8 { flex: 0 0 66.666667%; max-width: 66.666667%; }
        #referralModal .col-md-12 { flex: 0 0 100%; max-width: 100%; }
    }
    #referralModal .mb-3 { margin-bottom: 1rem; }
    #referralModal .d-none { display: none !important; }
    #referralModal .form-control, #referralModal .select-consultation {
        display: block; width: 100%; padding: .375rem .75rem; font-size: 1rem;
        font-weight: 400; line-height: 1.5; color: #212529; background-color: #fff;
        background-clip: padding-box; border: 1px solid #ced4da;
        appearance: auto; border-radius: .25rem;
    }
    #referralModal .form-control.is-invalid { border-color: #dc3545; }
    #referralModal .invalid-feedback { display: block; width: 100%; margin-top: .25rem; font-size: .875em; color: #dc3545; }
    #referralModal .form-label { margin-bottom: .5rem; display: inline-block; font-weight: 600; font-size: 0.9rem; color: #495057; }
    #referralModal .modal-header { display: flex; flex-shrink: 0; align-items: center; justify-content: space-between; padding: 1rem; border-bottom: 1px solid #dee2e6; }
    #referralModal .modal-title { margin-bottom: 0; line-height: 1.5; font-size: 1.25rem; font-weight: 600; color: #212529; }
    #referralModal .btn-close { box-sizing: content-box; width: 1em; height: 1em; padding: .25em; color: #000; border: 0; border-radius: .25rem; opacity: .5; background: transparent url("data:image/svg+xml,%3csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 16 16' fill='%23000'%3e%3cpath d='M.293.293a1 1 0 011.414 0L8 6.586 14.293.293a1 1 0 111.414 1.414L9.414 8l6.293 6.293a1 1 0 01-1.414 1.414L8 9.414l-6.293 6.293a1 1 0 01-1.414-1.414L6.586 8 .293 1.707a1 1 0 010-1.414z'/%3e%3c/svg%3e") center/1em auto no-repeat; cursor: pointer; }
    #referralModal .modal-body { position: relative; flex: 1 1 auto; padding: 1.5rem; }
    #referralModal .modal-footer { display: flex; flex-wrap: wrap; flex-shrink: 0; align-items: center; justify-content: flex-end; padding: .75rem; border-top: 1px solid #dee2e6; gap: .5rem;}
    #referralModal .btn { display: inline-block; font-weight: 400; line-height: 1.5; color: #212529; text-align: center; cursor: pointer; background-color: transparent; border: 1px solid transparent; padding: .375rem .75rem; font-size: 1rem; border-radius: .25rem; }
    #referralModal .btn-primary { color: #fff; background-color: #0d6efd; border-color: #0d6efd; }
    #referralModal .btn-secondary { color: #fff; background-color: #6c757d; border-color: #6c757d; }
    #referralModal .form-check { display: block; min-height: 1.5rem; padding-left: 1.5em; }
    #referralModal .form-check-input { float: left; margin-left: -1.5em; }
  `;
  document.head.appendChild(style);

  const BASE_URL = "../transfert/api/";
  const CAREGIVER_NO_PHONE_MESSAGE =
    "This health care provider does not have a registered phone number. Please update the contact information before creating a referral.";

  const saveBtn = document.getElementById("saveReferralBtn");
  const referralReasonSelect = document.getElementById("referral_reason_id");
  const receivingFacilitySelect = document.getElementById("receiving_facility_id");
  const providerFacilitySelect = document.getElementById("provider_facility_id");
  const caregiverSelect = document.getElementById("caregiver_id");
  const caregiverContact = document.getElementById("caregiver_contact");
  const referralForm = document.getElementById("referralForm");

  function todayYmd() {
    const d = new Date();
    return d.getFullYear() + "-" + String(d.getMonth() + 1).padStart(2, "0") + "-" + String(d.getDate()).padStart(2, "0");
  }

  function fillFacilitySelect(selectEl, placeholder) {
    if (!selectEl) return;
    fetch(BASE_URL + "get_facilities.php")
      .then((response) => response.json())
      .then((data) => {
        selectEl.innerHTML = `<option value="">${placeholder}</option>`;
        (Array.isArray(data) ? data : []).forEach((facility) => {
          const option = document.createElement("option");
          option.value = facility.id;
          option.textContent = facility.name;
          selectEl.appendChild(option);
        });
      })
      .catch((err) => console.warn("Could not load facilities:", err));
  }

  if (referralReasonSelect) {
    fetch(BASE_URL + "get_reference_reason.php")
      .then((response) => response.json())
      .then((data) => {
        referralReasonSelect.innerHTML = '<option value="">Select referral reason</option>';
        (Array.isArray(data) ? data : []).forEach((reason) => {
          const option = document.createElement("option");
          option.value = reason.id;
          option.textContent = reason.name;
          referralReasonSelect.appendChild(option);
        });
      })
      .catch((err) => console.warn("Could not load referral reasons:", err));
  }

  fillFacilitySelect(receivingFacilitySelect, "Select receiving facility");
  fillFacilitySelect(providerFacilitySelect, "Select provider facility");

  if (caregiverSelect) {
    fetch(BASE_URL + "get_clinitian_post.php")
      .then((response) => response.json())
      .then((data) => {
        caregiverSelect.innerHTML = '<option value="">Select referring health care provider</option>';
        (Array.isArray(data) ? data : []).forEach((provider) => {
          const option = document.createElement("option");
          option.value = provider.id;
          option.textContent = provider.fullname;
          option.dataset.contact = provider.contact || "";
          caregiverSelect.appendChild(option);
        });
      })
      .catch((err) => console.warn("Could not load health care providers:", err));

    caregiverSelect.addEventListener("change", function () {
      const selectedOption = caregiverSelect.options[caregiverSelect.selectedIndex];
      if (caregiverContact) {
        caregiverContact.value = selectedOption?.dataset?.contact || "";
      }
    });
  }

  function clearFieldErrors() {
    document.querySelectorAll("#referralForm .is-invalid").forEach((el) => el.classList.remove("is-invalid"));
    document.querySelectorAll("#referralForm .invalid-feedback").forEach((el) => el.remove());
  }

  function showFieldError(field, message) {
    if (!field) return;
    field.classList.add("is-invalid");
    const errorDiv = document.createElement("div");
    errorDiv.className = "invalid-feedback";
    errorDiv.innerText = message;
    field.parentNode.appendChild(errorDiv);
  }

  function getSelectedCaregiverOption() {
    if (!caregiverSelect || caregiverSelect.selectedIndex < 0) return null;
    return caregiverSelect.options[caregiverSelect.selectedIndex];
  }

  function normalizeContactValue(value) {
    return String(value || "").trim();
  }

  function toggleEmergencyRequiredMarker(field, isRequired) {
    const label = field.closest(".mb-3")?.querySelector(".form-label");
    if (!label) return;
    let star = label.querySelector(".text-danger.emergency-req");
    if (isRequired) {
      if (!star) {
        star = document.createElement("span");
        star.className = "text-danger emergency-req";
        star.textContent = " *";
        label.appendChild(star);
      }
    } else if (star) {
      star.remove();
    }
  }

  function updateEmergencyFieldRequirements() {
    const referralTypeSelect = document.getElementById("referral_type");
    const ambulanceCallTime = document.getElementById("ambulance_call_time");
    const departureTime = document.getElementById("departure_time");
    if (!referralTypeSelect || !ambulanceCallTime || !departureTime) return;

    const isEmergency = referralTypeSelect.value === "1";
    ambulanceCallTime.required = isEmergency;
    departureTime.required = isEmergency;
    toggleEmergencyRequiredMarker(ambulanceCallTime, isEmergency);
    toggleEmergencyRequiredMarker(departureTime, isEmergency);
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
      if (ambulanceSource) ambulanceSource.value = "";
      return;
    }

    const source = ambulanceSource?.value ?? "";
    borrowedWrap?.classList.toggle("d-none", source !== "2");
    privateWrap?.classList.toggle("d-none", source !== "3");

    const providerFacility = document.getElementById("provider_facility_id");
    const privateName = document.getElementById("private_provider_name");
    if (providerFacility) providerFacility.required = source === "2";
    if (privateName) privateName.required = source === "3";
  }

  function updateRhieTransferTypeVisibility() {
    const rhieType = document.getElementById("rhie_transfer_type");
    const parentWrap = document.querySelector(".referral-counter-parent");
    const parentInput = document.getElementById("parent_referral_id");
    const isCounter = rhieType?.value === "3";
    parentWrap?.classList.toggle("d-none", !isCounter);
    if (parentInput) parentInput.required = isCounter;
  }

  function validateReferralForm(form) {
    const errors = [];
    const referralType = form.referral_type?.value?.trim() ?? "";
    const referralDate = form.referral_date?.value?.trim() ?? "";
    const receivingFacility = form.receiving_facility_id?.value?.trim() ?? "";
    const referralReason = form.referral_reason_id?.value?.trim() ?? "";
    const ambulanceCallTime = form.ambulance_call_time?.value?.trim() ?? "";
    const departureTime = form.departure_time?.value?.trim() ?? "";
    const referralStatus = form.referral_status?.value?.trim() ?? "";
    const insuranceType = form.insurance_type?.value?.trim() ?? "";
    const serviceType = form.service_type?.value?.trim() ?? "";
    const caregiverId = form.caregiver_id?.value?.trim() ?? "";
    const transportType = form.transport_type?.value?.trim() ?? "";
    const ambulanceSource = form.ambulance_source?.value?.trim() ?? "";
    const clientId = form.client_id?.value?.trim() ?? "";

    if (clientId === "") errors.push("Client ID is required");
    if (referralType === "") errors.push("Referral type is required");
    if (referralDate === "") errors.push("Referral date is required");
    if (receivingFacility === "") errors.push("Receiving facility is required");
    if (referralReason === "") errors.push("Referral reason is required");
    if (referralStatus === "") errors.push("Referral status is required");
    if (insuranceType === "") errors.push("Insurance type is required");
    if (serviceType === "") errors.push("Service type is required");

    if (caregiverId === "") {
      errors.push("Referring health care provider is required");
    } else {
      const contact = normalizeContactValue(getSelectedCaregiverOption()?.dataset.contact ?? "");
      if (!contact) errors.push(CAREGIVER_NO_PHONE_MESSAGE);
    }

    if (referralType === "1") {
      if (ambulanceCallTime === "") errors.push("Ambulance call time is required for emergency referrals");
      if (departureTime === "") errors.push("Departure time is required for emergency referrals");
    }

    if (transportType === "") {
      errors.push("Transport type is required");
    }

    if (transportType === "1") {
      if (ambulanceSource === "") errors.push("Ambulance source is required when transport is ambulance");
      if (ambulanceSource === "2" && (form.provider_facility_id?.value?.trim() ?? "") === "") {
        errors.push("Provider facility is required when ambulance is borrowed from another facility");
      }
      if (ambulanceSource === "3" && (form.private_provider_name?.value?.trim() ?? "") === "") {
        errors.push("Private provider name is required for private ambulance transport");
      }
    }

    if (form.rhie_transfer_type?.value === "3" && (form.parent_referral_id?.value?.trim() ?? "") === "") {
      errors.push("Original referral ID is required for counter-referral");
    }

    return errors;
  }

  function highlightValidationErrors(errors) {
    const fieldMap = {
      "Client ID": "client_id",
      "Referral type": "referral_type",
      "Referral date": "referral_date",
      "Referral reason": "referral_reason_id",
      "Receiving facility": "receiving_facility_id",
      "Referral status": "referral_status",
      "Insurance type": "insurance_type",
      "Service type": "service_type",
      "Referring health care provider": "caregiver_id",
      "registered phone": "caregiver_id",
      "Ambulance call time": "ambulance_call_time",
      "Departure time": "departure_time",
      "Transport type": "transport_type",
      "Ambulance source": "ambulance_source",
      "Provider facility": "provider_facility_id",
      "Private provider": "private_provider_name",
      "Original referral": "parent_referral_id",
      Complaint: "referral_visit_date",
      Diagnostic: "referral_visit_date",
    };

    errors.forEach((error) => {
      for (const [key, name] of Object.entries(fieldMap)) {
        if (error.toLowerCase().includes(key.toLowerCase())) {
          showFieldError(document.querySelector(`#referralForm [name="${name}"]`), error);
          break;
        }
      }
    });
  }

  document.getElementById("referral_type")?.addEventListener("change", updateEmergencyFieldRequirements);
  document.getElementById("transport_type")?.addEventListener("change", updateTransportFieldVisibility);
  document.getElementById("ambulance_source")?.addEventListener("change", updateTransportFieldVisibility);
  document.getElementById("rhie_transfer_type")?.addEventListener("change", updateRhieTransferTypeVisibility);
  updateEmergencyFieldRequirements();
  updateTransportFieldVisibility();
  updateRhieTransferTypeVisibility();

  /* 16 Nov 2026: the e-transfer is the OPD one. window.openReferralModal() shows transfert/referral_embed.php (the real
     transfert/referral.php + referral.js, with the complaint / diagnostic step and the patient's name) in a full-window frame.
     It answers true when it opened; without a Medisoft patient it answers false and the older trimmed form below is used. */
  function hzRefClose() {
    var ov = document.getElementById("hzRefOv");
    if (ov) ov.remove();
    document.body.style.overflow = "";
  }
  window.addEventListener("message", function (ev) {
    if (ev.origin !== window.location.origin || !ev.data || !ev.data.hzReferral) return;
    if (ev.data.hzReferral === "closed") hzRefClose();
  });
  /* The Medisoft number of the patient in the care window: the patient record, else the care header ("Patient ID: 1215"),
     else the server (api/medisoft-id.php, from the HEARTS360 patient). Answers a promise of the number or "". */
  function hzMedisoftId() {
    var p = window.currentCarePatient || {};
    var known = p.medisoftPatientId || p.medisoft_patient_id || "";
    if (known) return Promise.resolve(String(known));
    var hd = document.getElementById("c-client-id");
    var mm = hd && /(\d+)\s*$/.exec(hd.textContent || "");
    if (mm) return Promise.resolve(mm[1]);
    if (!p.id && !p.code) return Promise.resolve("");
    var q = p.id ? "patient_id=" + encodeURIComponent(p.id) : "patient_code=" + encodeURIComponent(p.code);
    return fetch("api/medisoft-id.php?" + q, { credentials: "same-origin" })
      .then(function (r) { return r.json(); })
      .then(function (j) {
        var v = j && j.medisoft_patient_id ? String(j.medisoft_patient_id) : "";
        if (v && window.currentCarePatient) window.currentCarePatient.medisoftPatientId = v;
        return v;
      })
      .catch(function () { return ""; });
  }
  window.hzMedisoftId = hzMedisoftId;

  /* 16 Nov 2026: the patient's name in the care header opens the patient's profile (everything on file, editable), like in
     the OPD care window: care/patient-profile.php for the Medisoft patient, in a full-window frame. */
  function hzProfileClose() {
    var ov = document.getElementById("hzProfileOv");
    if (ov) ov.remove();
    document.body.style.overflow = "";
  }
  window.openPatientProfile = function () {
    hzProfileClose();
    hzMedisoftId().then(function (client) {
      if (!client) {
        alert("This patient is not linked to a Medisoft client, so the Medisoft profile cannot be opened.");
        return;
      }
      var ov = document.createElement("div");
      ov.id = "hzProfileOv";
      ov.style.cssText = "position:fixed;inset:0;z-index:10001;background:rgba(15,23,42,.55);display:flex;align-items:center;justify-content:center;padding:24px;";
      ov.innerHTML = '<div style="width:min(1020px,100%);height:min(780px,100%);background:#fff;border-radius:12px;overflow:hidden;box-shadow:0 20px 60px rgba(0,0,0,.35);">' +
        '<iframe title="Patient profile" src="../care/patient-profile.php?client_id=' + encodeURIComponent(client) + '" style="width:100%;height:100%;border:0;display:block;"></iframe></div>';
      ov.addEventListener("click", function (ev) { if (ev.target === ov) hzProfileClose(); });
      document.body.appendChild(ov);
      document.body.style.overflow = "hidden";
    });
  };
  document.addEventListener("click", function (e) {
    var t = e.target;
    if (t && t.closest && t.closest("#c-name")) window.openPatientProfile();
  });
  document.addEventListener("keydown", function (e) {
    if ((e.key === "Enter" || e.key === " ") && document.activeElement && document.activeElement.id === "c-name") { e.preventDefault(); window.openPatientProfile(); }
    if (e.key === "Escape" && document.getElementById("hzProfileOv")) { hzProfileClose(); e.stopImmediatePropagation(); }
  }, true);
  window.addEventListener("message", function (ev) {
    if (ev.origin !== window.location.origin || !ev.data || !ev.data.hzProfile) return;
    if (ev.data.hzProfile === "close") hzProfileClose();
    if (ev.data.hzProfile === "saved") setTimeout(hzProfileClose, 700);
  });
  window.openReferralModal = function () {
    var p = window.currentCarePatient || {};
    var date = (typeof window.getWorklistDate === "function" && window.getWorklistDate()) || p.visit_date || p.date || todayYmd();
    hzRefClose();
    hzMedisoftId().then(function (client) {
      if (!client) {
        alert("This patient is not linked to a Medisoft client, so the e-transfer (the Medisoft referral form) cannot be opened. Link the patient to Medisoft first.");
        return;
      }
      var ov = document.createElement("div");
      ov.id = "hzRefOv";
      ov.style.cssText = "position:fixed;inset:0;z-index:10000;background:rgba(15,23,42,.55);";
      var fr = document.createElement("iframe");
      fr.title = "E-transfer";
      fr.src = "../transfert/referral_embed.php?client_id=" + encodeURIComponent(client) + "&date=" + encodeURIComponent(date) + "&service=10";
      fr.style.cssText = "width:100%;height:100%;border:0;background:transparent;";
      ov.appendChild(fr);
      document.body.appendChild(ov);
      document.body.style.overflow = "hidden";
    });
    return true;   // the OPD form is the only e-transfer form; the older trimmed copy is no longer opened
  };
  const transferTypeSelect = document.getElementById("transferType");
  if (transferTypeSelect) {
    transferTypeSelect.addEventListener("change", function () {
      if (this.value !== "Referral to hospital") return;
      window.openReferralModal();   // the OPD form (transfert/referral_embed.php); nothing below this line opens any more
      return;

      if (window.currentCarePatient) {
        const form = document.getElementById("referralForm");
        if (form?.elements?.client_id) {
          form.elements.client_id.value = window.currentCarePatient.id;
        }
        const visitDateInput = document.getElementById("referral_visit_date");
        if (visitDateInput) {
          visitDateInput.value =
            window.currentCarePatient.visit_date ||
            window.currentCarePatient.date ||
            todayYmd();
        }
        const referralDateInput = document.getElementById("referral_date");
        if (referralDateInput && !referralDateInput.value) {
          const now = new Date();
          const local = new Date(now.getTime() - now.getTimezoneOffset() * 60000)
            .toISOString()
            .slice(0, 16);
          referralDateInput.value = local;
        }

        const modalTitle = document.getElementById("referralModalTitle");
        if (modalTitle) {
          const medisoftId = window.currentCarePatient.medisoft_patient_id || window.currentCarePatient.id;
          const patientName = window.currentCarePatient.full_name || window.currentCarePatient.patient_name || "Unknown";
          modalTitle.innerText = `Code: ${medisoftId} - Patient: ${patientName} service: 10`;
        }
      }

      const referralModalEl = document.getElementById("referralModal");
      if (!referralModalEl) return;

      clearFieldErrors();
      updateEmergencyFieldRequirements();
      updateTransportFieldVisibility();
      updateRhieTransferTypeVisibility();

      referralModalEl.removeAttribute("aria-hidden");
      referralModalEl.setAttribute("aria-modal", "true");

      if (typeof bootstrap !== "undefined" && bootstrap.Modal) {
        try {
          const modalInstance = new bootstrap.Modal(referralModalEl, { backdrop: "static", keyboard: false });
          modalInstance.show();
        } catch (err) {
          referralModalEl.classList.add("show");
          referralModalEl.style.display = "block";
          referralModalEl.style.zIndex = "10550";
          document.body.style.overflow = "hidden";
        }
      } else {
        referralModalEl.classList.add("show");
        referralModalEl.style.display = "block";
        referralModalEl.style.visibility = "visible";
        referralModalEl.style.zIndex = "10550";
        document.body.style.overflow = "hidden";
      }
    });
  }

  document.querySelectorAll('#referralModal [data-bs-dismiss="modal"]').forEach((btn) => {
    btn.addEventListener("click", () => {
      const modal = document.getElementById("referralModal");
      if (modal) {
        modal.classList.remove("show");
        modal.style.display = "none";
        modal.setAttribute("aria-hidden", "true");
        document.body.style.overflow = "";
      }
    });
  });

  window.closeReferralModal = function () {
    if (document.getElementById("hzRefOv")) { hzRefClose(); return; }
    const modal = document.getElementById("referralModal");
    if (!modal) return;
    if (typeof bootstrap !== "undefined" && bootstrap.Modal) {
      const instance = bootstrap.Modal.getInstance(modal);
      if (instance) instance.hide();
      else {
        modal.classList.remove("show");
        modal.style.display = "none";
      }
    } else {
      modal.classList.remove("show");
      modal.style.display = "none";
    }
    modal.setAttribute("aria-hidden", "true");
    document.body.style.overflow = "";
  };

  if (saveBtn) {
    saveBtn.addEventListener("click", function () {
      const form = document.getElementById("referralForm");
      if (!form) return;

      clearFieldErrors();

      if (window.currentCarePatient?.id) {
        form.elements.client_id.value = window.currentCarePatient.id;
      }

      const visitDateInput = form.elements.visit_date;
      if (visitDateInput && !String(visitDateInput.value || "").trim()) {
        const rd = String(form.elements.referral_date?.value || "").trim();
        visitDateInput.value = rd ? rd.slice(0, 10) : todayYmd();
      }

      form.elements.service.value = "10";

      const clientErrors = validateReferralForm(form);
      if (clientErrors.length) {
        const alertBox = document.getElementById("referralAlert");
        alertBox.className = "alert alert-danger";
        alertBox.classList.remove("d-none");
        alertBox.innerHTML = "Please correct highlighted fields:<br>" + clientErrors.map((e) => "• " + e).join("<br>");
        highlightValidationErrors(clientErrors);
        return;
      }

      const formData = new FormData(form);

      function parseApiJson(rawText) {
        try {
          return JSON.parse(rawText);
        } catch (e) {
          const s = String(rawText || "");
          const start = s.indexOf("{");
          const end = s.lastIndexOf("}");
          if (start !== -1 && end !== -1 && end > start) {
            return JSON.parse(s.slice(start, end + 1));
          }
          throw e;
        }
      }

      fetch("api/transfer-referral.php", {
        method: "POST",
        body: formData,
      })
        .then(async (response) => {
          const rawText = await response.text();
          try {
            return parseApiJson(rawText);
          } catch (e) {
            throw new Error("Invalid JSON returned from API.\n\nRAW RESPONSE:\n" + rawText);
          }
        })
        .then((data) => {
          const alertBox = document.getElementById("referralAlert");
          alertBox.classList.remove("d-none");

          if (data.status === "success") {
            alertBox.className = "alert alert-success";
            let msg = data.message;
            if (data.diag_warning) {
              msg += "<br><small class='text-warning'>" + data.diag_warning + "</small>";
            }
            alertBox.innerHTML = msg;
            form.reset();
            document.getElementById("referral_service").value = "10";
            updateEmergencyFieldRequirements();
            updateTransportFieldVisibility();
            updateRhieTransferTypeVisibility();

            setTimeout(() => {
              const modal = document.getElementById("referralModal");
              if (modal?.classList.contains("show")) {
                modal.classList.remove("show");
                modal.style.display = "none";
              }
            }, 2000);
          } else {
            alertBox.className = "alert alert-danger";
            if (data.errors && Array.isArray(data.errors)) {
              alertBox.innerHTML = "Please correct highlighted fields:<br>" + data.errors.map((e) => "• " + e).join("<br>");
              highlightValidationErrors(data.errors);
            } else {
              alertBox.innerHTML = data.message || "Unknown error occurred";
            }
          }
        })
        .catch((error) => {
          const alertBox = document.getElementById("referralAlert");
          alertBox.className = "alert alert-danger";
          alertBox.classList.remove("d-none");
          alertBox.innerHTML = `<strong>Server Error</strong><br><br><pre style="white-space: pre-wrap; font-size: 13px; margin:0;">${error.message}</pre>`;
        });
    });
  }
});
