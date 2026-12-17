// app/views/js/registration.js

document.addEventListener("DOMContentLoaded", function () {
  const documentType = document.getElementById("documentType");
  const insurance = document.getElementById("insurance");
  const nida = document.getElementById("nida");
  const cbhi_nida = document.getElementById("cbhi_nida");
  const upid = document.getElementById("upid");
  const controlled = document.querySelectorAll(".controlled");
  const familyName = document.getElementById("familyName");
  const givenName = document.getElementById("givenName");
  const beneficiary = document.getElementById("beneficiary");
  const chefHouseholdName = document.getElementById("chefHouseholdName");
  const insuranceNumber = document.getElementById("insuranceNumber");
  const form = document.getElementById("patientForm");
  const saveBtn = document.getElementById("savePatient");
  const identifierWrapper = document.getElementById("identifierWrapper");
  const identifierInput = document.getElementById("identifier");
  const schemeInput = document.getElementById("scheme");
  const membersWrapper = document.getElementById("membersWrapper");
  const membersSelect = document.getElementById("members");
  const statusBox = document.getElementById("statusBox");
  const resultsDiv = document.getElementById("results");
  const fosaInput = document.getElementById("fosa");
  const citizenPhotoWrap = document.getElementById("citizenPhotoWrap");
  const citizenPhoto = document.getElementById("citizenPhoto");
  let debounceTimer = null;

  function clearCitizenPhoto() {
    if (citizenPhoto) {
      citizenPhoto.removeAttribute("src");
    }
    if (citizenPhotoWrap) {
      citizenPhotoWrap.classList.add("d-none");
    }
  }

  /** Show base64 photo from getCitizen (or FHIR photo.data). */
  function showCitizenPhoto(rawPhoto) {
    if (!citizenPhoto || !citizenPhotoWrap) return;
    const photo = String(rawPhoto || "").trim();
    if (!photo) {
      clearCitizenPhoto();
      return;
    }
    const src = photo.startsWith("data:")
      ? photo
      : `data:image/jpeg;base64,${photo}`;
    citizenPhoto.src = src;
    citizenPhotoWrap.classList.remove("d-none");
  }

  function photoFromCitizenJson(json) {
    if (!json || typeof json !== "object") return "";
    if (typeof json.photo === "string" && json.photo.trim()) return json.photo;
    const d = json.data;
    if (!d || typeof d !== "object") return "";
    if (typeof d.photo === "string" && d.photo.trim()) return d.photo;
    if (d.photo?.[0]?.data) return d.photo[0].data;
    return "";
  }

  /** Existing local client: call the registry with NID, or UPID if there is no NID. */
  function requestCitizenPhoto(nida, upid) {
    const rawNida = String(nida || "").trim();
    const nidDigits = rawNida.replace(/\D/g, "");
    const upi = String(upid || "").trim();
    let documentType = "";
    let documentNumber = "";
    if (
      nidDigits.length === 16 &&
      !rawNida.toUpperCase().startsWith("TP")
    ) {
      documentType = "NID";
      documentNumber = nidDigits;
    } else if (upi && !upi.toUpperCase().startsWith("TP") && upi.length >= 8) {
      documentType = "UPI";
      documentNumber = upi;
    } else {
      clearCitizenPhoto();
      if (statusBox) {
        statusBox.className = "alert alert-warning";
        statusBox.textContent =
          "No National ID or UPID available to load this client's photo.";
        statusBox.classList.remove("d-none");
      }
      return;
    }

    clearCitizenPhoto();
    if (statusBox) {
      statusBox.className = "alert alert-info";
      statusBox.textContent = "Loading citizen photo...";
      statusBox.classList.remove("d-none");
    }

    fetch(base_url + "app/views/forms/fetch_citizen.php", {
      method: "POST",
      headers: { "Content-Type": "application/json" },
      /* 8 Dec 2026: purpose "photo" - kept on the server for 30 days, and never creates a TEMPID when the HIE is down */
      body: JSON.stringify({ documentType, documentNumber, purpose: "photo" }),
    })
      .then((res) => res.json())
      .then((json) => {
        const photo = photoFromCitizenJson(json);
        if (json.status === "ok" && photo) {
          showCitizenPhoto(photo);
          if (statusBox) {
            statusBox.className = "alert alert-success";
            statusBox.textContent = "Citizen photo loaded";
          }
          return;
        }
        clearCitizenPhoto();
        if (statusBox) {
          statusBox.className = "alert alert-warning";
          statusBox.textContent =
            json.message || "No photo found for this client";
        }
      })
      .catch(() => {
        clearCitizenPhoto();
        if (statusBox) {
          statusBox.className = "alert alert-danger";
          statusBox.textContent = "Failed to load citizen photo";
        }
      });
  }

  /* -----------------------------------------------------------------------
   * ADDED: services offered in the "Select Service" dropdown on each search
   * result card below (see renderResults). Same rule as the reception list
   * (app/views/js/list_patient.js) - BABYL and LABORATORY are never offered
   * here, kept as a commented-out-by-config list rather than removed from
   * the services table.
   * ---------------------------------------------------------------------- */
  const EXCLUDED_SERVICES = ["BABYL", "LABORATORY"];

  /* -----------------------------------------------------------------------
   * ADDED: identifies the PCIME (pediatric IMCI) service so it can be the
   * ONLY option offered for a patient under 5 years old. Matches either
   * spelling used elsewhere in the app for this same service - "PCMIE" in
   * the $consltation switch in vitals/triage-consult.php vs. "PCIME KIDS
   * Consultation" in getServiceName() in vitals/js/triage.js - so this
   * doesn't silently produce an empty dropdown if the `services` table uses
   * one spelling over the other.
   * ---------------------------------------------------------------------- */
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

  /* -----------------------------------------------------------------------
   * ADDED: services list used to build each result card's "Select Service"
   * dropdown below, fetched once and cached (same response shape as
   * get_services.php elsewhere: {status, data: [{id, service}, ...]}).
   * ---------------------------------------------------------------------- */
  let cardServicesList = [];
  let cardServicesPromise = null;
  function ensureCardServicesLoaded() {
    if (!cardServicesPromise) {
      cardServicesPromise = fetch(base_url + "app/api/get_services.php")
        .then((res) => res.json())
        .then((data) => {
          if (data.status === "success") {
            cardServicesList = data.data;
          }
        })
        .catch((error) => {
          console.error("Error fetching services for result cards:", error);
        });
    }
    return cardServicesPromise;
  }
  ensureCardServicesLoaded();

  /* -----------------------------------------------------------------------
   * ADDED: builds the <option> markup for one result card's Select Service
   * dropdown - excludes BABYL/LABORATORY, and restricts to PCIME KIDS only
   * for a patient under 5 years old. Fails OPEN to the full (excluded-minus)
   * list if no PCIME-ish service is found in cardServicesList, rather than
   * leaving the dropdown with nothing pickable - same fail-open fix applied
   * to list_patient.js after an empty-dropdown bug there.
   * ---------------------------------------------------------------------- */
  function buildCardServiceOptions(age, birthDate) {
    const patientAge = parseFloat(age);
    const pcimeAge = isPcimeAge(birthDate, age);   // 17 Dec 2026: 5 years or less, from the birth date
    const isUnder5 = pcimeAge === true;
    const hasPcimeService = cardServicesList.some((service) =>
      isPcimeService(service.service),
    );
    const restrictToPcime = isUnder5 && hasPcimeService;

    let optionsHtml = "";
    cardServicesList.forEach((service) => {
      if (
        EXCLUDED_SERVICES.includes(String(service.service || "").toUpperCase())
      ) {
        return;
      }
      /* 17 Dec 2026: PCIME KIDS is for children of 5 years or less: hidden from 5 years and 1 day (shown when the age is unknown) */
      if (pcimeAge === false && isPcimeService(service.service)) {
        return;
      }
      if (restrictToPcime && !isPcimeService(service.service) && !isUnder5ExtraService(service.service)) {
        return;
      }
      optionsHtml += `<option value="${service.id}">${service.service}</option>`;
    });

    if (isUnder5 && !hasPcimeService) {
      console.warn(
        `No PCIME service found in cardServicesList for a result card (age ${age}) - showing the full service list instead. Check the services table's naming for the pediatric IMCI service.`,
      );
    }

    return optionsHtml;
  }
  /* =============================
      RESET IDENTITY FIELDS
  ============================== */
  function resetIdentityFields() {
    nida.value = "";
    upid.value = "";
    nida.disabled = true;
    upid.disabled = true;
    clearCitizenPhoto();
  }

  /* ================= BENEFICIARY AUTO-FILL ================= */
  function updateBeneficiary() {
    beneficiary.value = (givenName.value + " " + familyName.value).trim();
  }
  familyName.addEventListener("input", updateBeneficiary);
  givenName.addEventListener("input", updateBeneficiary);
  /* ================= DOCUMENT TYPE CHANGE ================= */
  documentType.addEventListener("change", () => {
    resetIdentityFields(); // always reset first

    if (documentType.value === "NID") {
      // 🔥 Remove TEMPID everywhere
      nida.value = "";
      upid.value = "";
      cbhi_nida.value = "";

      nida.disabled = false;
      upid.disabled = true;

      nida.focus();
      return;
    }

    if (documentType.value === "UPI") {
      upid.disabled = false;
      upid.focus();
      return;
    }

    if (documentType.value === "TEMPID") {
      nida.disabled = false;
      upid.disabled = false;

      const fosaValue = fosaInput ? fosaInput.value : "0000";
      const YYMMDD = new Date().toISOString().slice(2, 10).replace(/-/g, "");
      const randomPart = Math.floor(Math.random() * 10000)
        .toString()
        .padStart(4, "0");
      // TP-YYMMDD-FOSA-RANDOM
      const tempId = `${YYMMDD}-${fosaValue}-${randomPart}`;

      // identifierInput.value = tempId;
      nida.value = tempId;
      upid.value = tempId;

      fetchCitizen("TEMPID", tempId, tempId, insurance.value);

      return;
    }
  });

  /* ================= INSURANCE LOGIC ======================== */
  insurance.addEventListener("change", function () {
    const val = this.value;
    const enable = val !== "";
    identifierInput.required = false;

    controlled.forEach((el) => (el.disabled = !enable));
    saveBtn.disabled = !enable;

    /* -----------------------------------------------------------------------
     * ADDED: Chef of Household is mandatory, but only for MUSA insurance -
     * its wrapper is musa-only/hidden for every other insurance type. The
     * blanket `.controlled` loop above re-enables it for ANY insurance
     * selected, so without this it would be enabled-but-hidden (and, once
     * required, would block Save) for RSSB/RSSB-like/prive/etc. registrations.
     * Reset to not-required/disabled here, then re-enable + require only in
     * the MUSA branch below - same pattern already used for identifierInput.
     * ---------------------------------------------------------------------- */
    chefHouseholdName.required = false;
    chefHouseholdName.disabled = true;

    document
      .querySelectorAll(".insurance-extra")
      .forEach((e) => e.classList.add("d-none"));
    document
      .querySelectorAll(".rssb-only")
      .forEach((e) => e.classList.add("d-none"));
    document
      .querySelectorAll(".musa-only")
      .forEach((e) => e.classList.add("d-none"));

    document
      .querySelectorAll(".prisoner-only")
      .forEach((e) => e.classList.add("d-none"));

    if (["sanlam", "radiant", "rssb", "mmi"].includes(val)) {
      document
        .querySelectorAll(".insurance-extra")
        .forEach((e) => e.classList.remove("d-none"));
    }

    if (val === "rssb") {
      document
        .querySelectorAll(".rssb-only")
        .forEach((e) => e.classList.remove("d-none"));
    }

    if (val === "musa") {
      document
        .querySelectorAll(".musa-only")
        .forEach((e) => e.classList.remove("d-none"));
    }

    if (val === "prisoner") {
      document
        .querySelectorAll(".prisoner-only")
        .forEach((e) => e.classList.remove("d-none"));
    }

    /* ================= INSURANCE ELIGIBILITY CHECK ================= */

    resetUI();

    if (insurance.value === "musa") {
      schemeInput.value = "cbhi";
      identifierWrapper.classList.remove("d-none");

      document.getElementById("identifierLabel").textContent =
        "Head of Household Identifier";
      document.getElementById("percentageLabel").textContent = "Category";

      identifierInput.placeholder = "Enter Head of Household Identifier";
      // identifierInput is required
      identifierInput.required = true;

      // Chef of Household is required for MUSA (see reset above)
      chefHouseholdName.disabled = false;
      chefHouseholdName.required = true;
    }

    if (insurance.value === "rssb") {
      schemeInput.value = "rama";
      identifierWrapper.classList.remove("d-none");

      document.getElementById("identifierLabel").textContent = "Card ID";

      identifierInput.placeholder = "Enter RSSB Card ID";
      // identifierInput is required
      identifierInput.required = true;
    }

    const percentageLabel = document.getElementById("percentageLabel");
    const percentageSelect = document.getElementById("percentage");

    /* ================= PERCENTAGE LOGIC ================= */

    if (insurance.value === "musa") {
      // MUSA uses categories
      percentageLabel.textContent = "Category";
      setPercentageOptions([1, 2, 3]);
    } else if (insurance.value === "rssb" || insurance.value === "mmi") {
      // RSSB / MMI fixed 15%
      percentageLabel.textContent = "Percentage";
      setPercentageOptions([15], 15);
      insuranceNumber.placeholder = "Num d'affiliation";
    } else if (
      insurance.value === "indigent" ||
      insurance.value === "prisoner"
    ) {
      // Fully covered
      percentageLabel.textContent = "Percentage";
      setPercentageOptions([100], 100);
    } else if (insurance.value === "GBV") {
      // GBV pays every insured item: the patient's share of insured lines is 0%
      // (only not-insured items are billed to the patient)
      percentageLabel.textContent = "Percentage";
      setPercentageOptions([0], 0);
      insuranceNumber.placeholder = "Card Nº";
    } else if (insurance.value === "prive") {
      // Fully covered
      percentageLabel.textContent = "Percentage";
      setPercentageOptions([0], 0);
    } else if (insurance.value !== "") {
      // Other insurances
      percentageLabel.textContent = "Percentage";
      setPercentageOptions([0, 5, 10, 15, 20, 25, 50, 100]);
      insuranceNumber.placeholder = "Card Number";
    } else {
      percentageSelect.disabled = true;
    }
  });

  /* ================= MEMBER SELECTION ======================== */
  membersSelect.addEventListener("change", () => {
    const selected = membersSelect.options[membersSelect.selectedIndex];
    if (!selected || !selected.value) return;

    const firstName = selected.dataset.firstName || "";
    const lastName = selected.dataset.lastName || "";
    const gender = selected.dataset.gender || "";
    const dob = selected.dataset.dob || "";
    const documentNumber = selected.dataset.document || "";

    /* =============================
        AUTOFILL FROM ELIGIBILITY
      ============================== */
    familyName.value = lastName;
    givenName.value = firstName;
    beneficiary.value = `${firstName} ${lastName}`.trim();

    // Chef of Household
    if (insurance.value === "musa") {
      const chefOption = Array.from(membersSelect.options).find(
        (opt) => opt.dataset.type === "HEAD",
      );

      if (chefOption) {
        chefHouseholdName.value = `${chefOption.dataset.lastName || ""} ${chefOption.dataset.firstName || ""}`.trim();
        insuranceNumber.value = chefOption.dataset.insuranceNumber || "";
      } else {
        chefHouseholdName.value = "";
        insuranceNumber.value = "";
      }

    }

    if (insurance.value === "rssb") {
      insuranceNumber.value = selected.dataset.insuranceNumber || "";
    }

    if (document.getElementById("sex")) {
      document.getElementById("sex").value = gender;
    }

    if (document.getElementById("age")) {
      document.getElementById("age").value = calculateAge(dob);
    }

    if (dob && dob.includes("-")) {
      const [year, month, day] = dob.split("-");
      document.getElementById("dob_day").value = day || "";
      document.getElementById("dob_month").value = month || "";
      document.getElementById("dob_year").value = year || "";
    }

    /* =============================
      DOCUMENT TYPE DECISION
    ============================== */

    if (documentNumber === "") {
      documentType.value = "TEMPID";
      documentType.dispatchEvent(new Event("change"));

      nida.value = "";
      nida.disabled = false;
      upid.disabled = false;

      // IMPORTANT: send a valid TEMPID placeholder
      fetchCitizen("TEMPID", tempId, tempId, "musa");

      statusBox.className = "alert alert-warning";
      statusBox.textContent = "No NID found — TEMPID required";
      statusBox.classList.remove("d-none");

      return;
    }

    /* =============================
        NID PRESENT → AUTOFILL + HIE
      ============================== */
    documentType.value = "NID";
    documentType.dispatchEvent(new Event("change")); // 🔥 trigger reset logic

    cbhi_nida.value = documentNumber;

    fetchCitizen("NID", documentNumber, identifierInput.value, "musa");
  });

  //
  identifierInput.addEventListener("input", () => {
    clearTimeout(debounceTimer);

    debounceTimer = setTimeout(() => {
      const insuranceSelect = insurance.value;
      const keyword = identifierInput.value.trim();

      if (!insuranceSelect || keyword.length < 3) {
        resultsDiv.innerHTML = "";
        return;
      }
      // if (insurance.value === "musa") {
      //   insuranceNumber.value = identifierInput.value;
      // }
      fetch(
        base_url + `app/api/patients/patient_search_api.php?insurance=${insuranceSelect}&keyword=${keyword}`,
      )
        .then((res) => res.json())
        .then((data) => renderResults(data))
        .catch((err) => {
          console.error(err);
          resultsDiv.innerHTML = `
            <div class="col-12">
              <div class="alert alert-danger">Failed to fetch patients</div>
            </div>`;
        });
    }, 350); // debounce
  });

  /* ================= DOCUMENT IDENTIFIER BLUR ================= */
  nida.addEventListener("input", () => {
    clearTimeout(debounceTimer);
    debounceTimer = setTimeout(() => {
      const insuranceSelect = insurance.value;
      const keyword = nida.value.trim();

      if (!insuranceSelect || keyword.length < 3) {
        resultsDiv.innerHTML = "";
        return;
      }

      fetch(
        base_url +
          `app/api/patients/patient_search_api.php?insurance=${insuranceSelect}&keyword=${keyword}`,
      )
        .then((res) => res.json())
        .then((data) => renderResults(data))
        .catch((err) => {
          console.error(err);
          resultsDiv.innerHTML = `
            <div class="col-12">
              <div class="alert alert-danger">Failed to fetch patients</div>
            </div>`;
        });
    }, 350); // debounce
    // Only for non-musa / non-rssb
    // if (!isOtherInsurance()) return;

    const value = nida.value.trim();

    /* =============================
      CASE 1: UNKNOWN → TEMPID
      🔥 DIRECT CALL (NO VALIDATION)
    ============================== */
    if (documentType.value === "TEMPID") {
      nida.disabled = false;
      upid.disabled = false;

      statusBox.className = "alert alert-warning";
      statusBox.textContent = "Registering unknown patient...";
      statusBox.classList.remove("d-none");

      fetchCitizen(
        "TEMPID",
        value || "0", // backend will generate if empty
        insuranceNumber.value || "",
        insurance.value,
      );
      return;
    }

    /* =============================
      CASE 2: NID
    ============================== */
    if (documentType.value === "NID") {
      // If empty, clear everything
      if (!value) {
        cbhi_nida.value = "";
        upid.value = "";
        return;
      }

      // 🔥 Always sync typed NID into CBHI field
      cbhi_nida.value = value;

      // Clear previous UPI (from TEMPID or old data)
      upid.value = "";
      upid.disabled = true;

      nida.disabled = false;

      // Only fetch when full NID length is reached
      if (value.length !== 16) return;

      statusBox.className = "alert alert-info";
      statusBox.textContent = "Fetching citizen by NID...";
      statusBox.classList.remove("d-none");

      fetchCitizen("NID", value, insuranceNumber.value || "", insurance.value);

      return;
    }
  });

  /* ================= UPID BLUR EVENT ========================== */
  upid.addEventListener("input", () => {
    clearTimeout(debounceTimer);
    debounceTimer = setTimeout(() => {
      const insuranceSelect = insurance.value;
      const keyword = upid.value.trim();

      if (!insuranceSelect || keyword.length < 3) {
        resultsDiv.innerHTML = "";
        return;
      }

      fetch(
        base_url +
          `app/api/patients/patient_search_api.php?insurance=${insuranceSelect}&keyword=${keyword}`,
      )
        .then((res) => res.json())
        .then((data) => renderResults(data))
        .catch((err) => {
          console.error(err);
          resultsDiv.innerHTML = `
            <div class="col-12">
              <div class="alert alert-danger">Failed to fetch patients</div>
            </div>`;
        });
    }, 350); // debounce
    // if (!isOtherInsurance()) return;

    const upidValue = upid.value.trim();

    if (!upidValue || upidValue.length < 16) return;

    documentType.value = "UPI";
    upid.disabled = false;
    nida.disabled = true;

    statusBox.className = "alert alert-info";
    // statusBox.textContent = 'Fetching citizen data...';
    statusBox.classList.remove("d-none");

    fetchCitizen(
      "UPI",
      upidValue,
      insuranceNumber.value || "",
      insurance.value,
    );
  });

  identifierInput.addEventListener("blur", () => {
    if (!identifierInput.value || !schemeInput.value) return;
    fetchEligibility();
  });

  function fetchEligibility() {
    statusBox.className = "alert alert-info";
    statusBox.textContent = "Checking eligibility...";
    statusBox.classList.remove("d-none");

    membersWrapper.classList.add("d-none");
    membersSelect.innerHTML = "";

    const url =
      base_url +
      `app/api/rssb_lookup.php?scheme=${schemeInput.value}&identifier=${identifierInput.value}`;

    fetch(url)
      .then((res) => res.json())
      .then((json) => {
        /* =========================
        HOUSEHOLD / AFFILIATE NOT FOUND
        ========================== */
        if (json.status === "error" && json.http === 404) {
          statusBox.className = "alert alert-warning";
          statusBox.innerHTML = `
          <strong>Not found.</strong><br>
          Please verify the Head of Household Identifier.
        `;
          return;
        }

        /* =========================
          GENERAL ERROR
        ========================== */
        if (json.status !== "success") {
          statusBox.className = "alert alert-danger";
          statusBox.textContent = json.message || "Eligibility check failed";
          return;
        }

        /* =========================
          NOT ELIGIBLE
        ========================== */
        if (!json.data.is_eligible) {
          statusBox.className = "alert alert-danger";
          statusBox.textContent = "Patient is not eligible";
          return;
        }

        /* =========================
          MUSA (CBHI) — MULTIPLE MEMBERS
        ========================== */
        if (schemeInput.value === "cbhi") {
          populateCbhiMembers(json.data.details.members);
          statusBox.className = "alert alert-success";
          statusBox.textContent = "CBHI eligibility confirmed";
        }

        /* =========================
          RSSB (RAMA) — SINGLE PERSON
        ========================== */
        if (schemeInput.value === "rama") {
          populateRssbMember(json.data.details);
          statusBox.className = "alert alert-success";
          statusBox.textContent = "RSSB eligibility confirmed";
        }
      })
      .catch(() => {
        statusBox.className = "alert alert-danger";
        statusBox.textContent = "Unable to reach insurance service";
      });
  }

  /* =========================
    CBHI MEMBERS
  ========================== */
  function populateCbhiMembers(members) {
    membersSelect.innerHTML = '<option value="">-- Select Member --</option>';

    members.forEach((m) => {
      const opt = document.createElement("option");
      opt.value = m.memberId;
      opt.textContent = `${m.firstName} ${m.lastName} (${m.type})`;

      /* STORE ELIGIBILITY DATA */
      opt.dataset.firstName = m.firstName || "";
      opt.dataset.lastName = m.lastName || "";
      opt.dataset.gender = m.gender || "";
      opt.dataset.dob = m.dateOfBirth || "";
      opt.dataset.document = m.documentNumber || "";
      opt.dataset.type = m.type || "";
      if (m.type === "HEAD") {
        opt.dataset.insuranceNumber = m.documentNumber || "";
      }

      membersSelect.appendChild(opt);
    });

    membersWrapper.classList.remove("d-none");
  }

  /* =========================
      RSSB SINGLE MEMBER
    ========================== */
  function populateRssbMember(d) {
    membersSelect.innerHTML = '<option value="">-- Select Member --</option>';

    const opt = document.createElement("option");
    opt.value = d.cardId;
    opt.textContent = `${d.firstName} ${d.lastName} (RSSB)`;
    // opt.selected = true;

    /* STORE ELIGIBILITY DATA */
    opt.dataset.firstName = d.firstName || "";
    opt.dataset.lastName = d.lastName || "";
    opt.dataset.gender = d.gender || "";
    opt.dataset.dob = d.dateOfBirth || "";
    opt.dataset.document = d.nationalId || "";
    opt.dataset.insuranceNumber = d.mainAffiliateId || "";

    membersSelect.appendChild(opt);
    membersWrapper.classList.remove("d-none");
  }

  /* =========================
      RESET UI
    ========================== */
  function resetUI() {
    identifierWrapper.classList.add("d-none");
    membersWrapper.classList.add("d-none");
    statusBox.classList.add("d-none");
    identifierInput.value = "";
    schemeInput.value = "";
    membersSelect.innerHTML = "";
  }

  /* =============================
      FETCH CITIZEN DATA FROM HIE
    ============================== */

  function fetchCitizen(
    documentTypeValue,
    documentNumberValue,
    identifierValue,
    insu,
  ) {
    if (!documentNumberValue) return;

    statusBox.className = "alert alert-info";
    statusBox.textContent = "Fetching citizen data...";
    statusBox.classList.remove("d-none");
    clearCitizenPhoto();

    fetch(base_url + "app/views/forms/fetch_citizen.php", {
      method: "POST",
      headers: {
        "Content-Type": "application/json",
      },
      body: JSON.stringify({
        documentType: documentTypeValue,
        documentNumber: documentNumberValue,
      }),
    })
      .then((res) => res.json())
      .then((json) => {
        if (json.status !== "ok") {
          clearCitizenPhoto();
          statusBox.className = "alert alert-warning";
          statusBox.textContent = json.message || "Citizen not found";
          return;
        }

        /* =================================================
          CASE 1: CLIENT REGISTRY (FHIR Patient)
          source = CLIENT_REGISTRY
        ================================================= */
        if (json.source === "CLIENT_REGISTRY") {
          const p = json.data; // FHIR Patient resource

          // alert(JSON.stringify(p));

          /* ---------- NAME ---------- */
          const family = p.name?.[0]?.family || "";
          const given = p.name?.[0]?.given?.[0] || "";

          familyName.value = family;
          givenName.value = given;
          beneficiary.value = `${given} ${family}`.trim();

          /* ---------- GENDER ---------- */
          if (document.getElementById("sex")) {
            setSelectByText("sex", p.gender);
          }

          /* ---------- PHONE ---------- */
          const phone = p.telecom?.find((t) => t.system === "phone");
          if (phone && document.getElementById("phone")) {
            document.getElementById("phone").value = phone.value || "";
          }

          /* ---------- IDENTIFIERS ---------- */
          let nidaValue = "";
          let upiValue = "";

          (p.identifier || []).forEach((id) => {
            if (id.system === "NID") nidaValue = id.value;
            if (id.system === "UPI") upiValue = id.value;
          });

          nida.disabled = false;
          /* ---------- NID / UPI ---------- */
          let nid = p.identifier?.[0]?.value?.[0] || "";

          // alert(nid);

          nida.value = nidaValue || "";
          // upid.value = upiValue || documentNumberValue;
          if (upiValue) {
            upid.value = upiValue;
            upid.disabled = false;
          } else {
            // ADDED: UPID is mandatory (see required attribute in HTML) - if
            // the registry lookup didn't return one, leave the field enabled
            // (not disabled) so staff must type it in manually rather than
            // it silently being left blank and exempt from validation.
            upid.value = "";
            upid.disabled = false;
          }

          /* ---------- AGE (FHIR often missing DOB) ---------- */
          if (p.birthDate && document.getElementById("age")) {
            document.getElementById("age").value = calculateAge(p.birthDate);
          }

          const fhirPhoto = p.photo?.[0]?.data || json.photo || "";
          showCitizenPhoto(fhirPhoto);

          statusBox.className = "alert alert-success";
          statusBox.textContent = "Citizen loaded from Client Registry";
          return;
        }

        /* =================================================
          CASE 2: HIE getCitizen (National ID Registry)
          source = HIE or LOCAL
        ================================================= */
        const d = json.data;

        /* ---------- NID / UPI ---------- */

        if (d.documentNumber.length > 16 || documentNumberValue.length > 16) {
          nida.disabled = false;
          nida.value = documentNumberValue || d.documentNumber;
        } else {
          nida.disabled = false;
          if (d.documentType === "NID") {
            nida.value = d.nid || "";
          } else {
            nida.value = d.documentNumber || "";
          }
        }

        if (d.upi && d.upi.length > 0) {
          upid.disabled = false;
          upid.value = d.upi;
        } else {
          // ADDED: same reasoning as the CLIENT_REGISTRY branch above - UPID
          // is mandatory, so a lookup that returns none must still leave the
          // field enabled for manual entry rather than disabled/exempt.
          upid.value = "";
          upid.disabled = false;
        }

        /* ---------- NAME ---------- */
        if (d.surName || d.postNames) {
          familyName.value = d.surName || "";
          givenName.value = d.postNames || "";
          beneficiary.value = `${givenName.value} ${familyName.value}`.trim();
        }

        /* ---------- GENDER ---------- */
        if (document.getElementById("sex")) {
          setSelectByText("sex", d.sex);
        }

        /* ---------- DOB & AGE ---------- */
        if (d.dateOfBirth && d.dateOfBirth.includes("/")) {
          const [day, month, year] = d.dateOfBirth.split("/");

          document.getElementById("dob_day").value = day || "";
          document.getElementById("dob_month").value = month || "";
          document.getElementById("dob_year").value = year || "";

          if (document.getElementById("age")) {
            document.getElementById("age").value = calculateAge(
              `${year}-${month}-${day}`,
            );
          }
        }

        /* ---------- FAMILY ---------- */
        document.getElementById("fatherName").value = d.fatherName || "";
        document.getElementById("motherName").value = d.motherName || "";
        document.getElementById("spouse").value = d.spouse || "";
        setSelectByText("marital", d.maritalStatus);

        /* ---------- PHOTO (getCitizen data.photo) ---------- */
        showCitizenPhoto(d.photo || "");

        /* ---------- INSURANCE NUMBER ---------- */
        // if (insurance.value !== "musa") {
        //   document.getElementById("insuranceNumber").value =
        //     identifierValue || "";
        // }

        statusBox.className = "alert alert-success";
        statusBox.textContent = "Citizen data loaded successfully";
      })
      .catch((err) => {
        console.error(err);
        clearCitizenPhoto();
        statusBox.className = "alert alert-danger";
        statusBox.textContent = "Failed to fetch citizen data";
        nida.value = "";
        nida.focus();
      });
  }

  function calculateAge(dob) {
    if (!dob) return "";
    const birth = new Date(dob);
    if (isNaN(birth)) return "";

    const today = new Date();
    let age = today.getFullYear() - birth.getFullYear();
    const m = today.getMonth() - birth.getMonth();
    if (m < 0 || (m === 0 && today.getDate() < birth.getDate())) {
      age--;
    }
    return age;
  }

  function isOtherInsurance() {
    return insurance.value !== "musa" && insurance.value !== "rssb";
  }

  function setSelectByText(selectId, incomingValue) {
    if (!incomingValue) return;

    const select = document.getElementById(selectId);
    if (!select) return;

    // Enable select before setting
    select.disabled = false;

    const normalized = incomingValue.toString().toLowerCase().trim();

    for (const option of select.options) {
      if (option.text.toLowerCase() === normalized) {
        select.value = option.text;
        select.dispatchEvent(new Event("change"));
        return;
      }
    }
  }

  /* ======================================================
    HELPER: SET PERCENTAGE OPTIONS
  ====================================================== */
  function setPercentageOptions(options, autoSelect = null) {
    const select = document.getElementById("percentage");
    if (!select) return;

    select.innerHTML = '<option value="">-- Select --</option>';
    select.disabled = false;

    options.forEach((val) => {
      const opt = document.createElement("option");
      opt.value = val;
      opt.textContent = val;
      select.appendChild(opt);
    });

    if (autoSelect !== null) {
      select.value = autoSelect.toString();
    }
  }

  async function renderResults(response) {
    resultsDiv.innerHTML = "";

    if (response.status !== "success" || response.count === 0) {
      resultsDiv.innerHTML = `
        <div class="col-12">
          <div class="alert alert-warning">No patient found</div>
        </div>`;
      return;
    }
    // date today
    date = new Date();
    today = `${date.getFullYear()}-${date.getMonth() + 1}-${date.getDate()}`;

    // ADDED: make sure the services list used to build each card's Select
    // Service dropdown has arrived before the cards are built - it was
    // already kicked off once above, this just waits for it.
    await ensureCardServicesLoaded();

    response.data.forEach((patient) => {
      // MODIFIED: the "View" link (which jumped straight to
      // detail/details.php with service hard-coded to 17/RECEPTION) is
      // replaced by a Select Service dropdown + Ok button, same
      // BABYL/LABORATORY-excluded, under-5-gets-PCIME-KIDS-only rule used
      // on the reception list (list_patient.js).
      const serviceOptions = buildCardServiceOptions(patient.age, patient.birth_date || patient.dob);
      const card = `
        <div class="col-md-12 col-lg-12 mb-3">
          <div class="card patient-card shadow-sm border border-info h-100">
            <div class="card-body">
              <div class="row">
                <div class="col-md-3 col-lg-3 text-left p-1 rounded">
                  <strong>${patient.patient_id} </strong> <br> ${patient.beneficiary}
                </div>
                <div class="col-md-1 col-lg-1 text-left p-1 rounded">
                  <strong>Sex:</strong> ${patient.sex} <br> <strong>Age:</strong> ${window.formatAgeDisplay ? window.formatAgeDisplay(patient.birth_date, patient.age) : patient.age}
                </div>
                <div class="col-md-2 col-lg-2 text-left p-1 rounded ">
                  <strong>NID:</strong> <br> ${patient.nida ?? "-"}
                </div>
                <div class="col-md-2 col-lg-2 text-left p-1 rounded ">
                  <strong>UPID:</strong> <br> ${patient.upid ?? "-"}
                </div>
                <div class="col-md-2 col-lg-2 text-left p-1 rounded ">
                  <strong>Insu:</strong> <br> ${patient.insurance_code ?? "-"}
                </div>
                <div class="col-md-2 col-lg-2 text-left p-1 rounded ">
                  <select class="form-control form-control-sm card-service-select mb-1" data-client-id="${patient.patient_id}">
                    <option value="">Select Service</option>
                    ${serviceOptions}
                  </select>
                  <button type="button" class="btn btn-primary btn-sm w-100 card-ok-btn" data-client-id="${patient.patient_id}">
                    Ok
                  </button>
                  <button type="button" class="btn btn-outline-secondary btn-sm w-100 mt-1 card-photo-btn" data-nida="${String(patient.nida ?? "").replace(/"/g, "&quot;")}" data-upid="${String(patient.upid ?? "").replace(/"/g, "&quot;")}">
                    Photo
                  </button>
                </div>
              </div>

            </div>
          </div>
        </div>
      `;

      resultsDiv.insertAdjacentHTML("beforeend", card);
    });
  }

  /* -----------------------------------------------------------------------
   * ADDED: handles the "Ok" button on a search result card (see
   * renderResults above). Delegated on resultsDiv since cards are rebuilt
   * on every search. Reads the matching card's Select Service dropdown by
   * client id and, same as the old "View" link, continues to
   * detail/details.php - now with whichever service was actually picked
   * instead of a hard-coded service=17.
   * ---------------------------------------------------------------------- */
  resultsDiv.addEventListener("click", function (e) {
    const photoBtn = e.target.closest(".card-photo-btn");
    if (photoBtn) {
      requestCitizenPhoto(photoBtn.dataset.nida, photoBtn.dataset.upid);
      return;
    }

    const btn = e.target.closest(".card-ok-btn");
    if (!btn) return;

    const clientId = btn.dataset.clientId;
    const select = resultsDiv.querySelector(
      `.card-service-select[data-client-id="${clientId}"]`,
    );
    const serviceId = select ? select.value : "";

    if (!serviceId) {
      alert("Please select a service.");
      return;
    }

    // MODIFIED: zero-pad month/day (e.g. "2026-08-18", not "2026-8-18") so
    // the date always parses correctly downstream, and always use "right
    // now" rather than a value computed when the search results loaded, in
    // case the list has been sitting open for a while.
    const now = new Date();
    const dateStr = `${now.getFullYear()}-${String(now.getMonth() + 1).padStart(2, "0")}-${String(now.getDate()).padStart(2, "0")}`;

    /* ---------------------------------------------------------------------
     * ADDED: create/update the visit (clientts row) for this client/date
     * BEFORE navigating to detail/details.php - same call the reception
     * list's own Ok button makes (see the go-btn handler + add_service.php
     * near the top of app/views/js/list_patient.js). Redirecting straight
     * to details.php without this step, as the card's Ok button used to,
     * skipped creating the visit record details.php expects to find.
     * -------------------------------------------------------------------- */
    btn.disabled = true;

    fetch(base_url + "app/api/add_service.php", {
      method: "POST",
      headers: {
        "Content-Type": "application/x-www-form-urlencoded",
      },
      body: new URLSearchParams({
        client_id: clientId,
        service_id: serviceId,
        date: dateStr,
      }),
    })
      .then((response) => response.json())
      .then((data) => {
        if (data.status === "success" || data.status === "updated") {
          window.location.href = `${base_url}detail/details.php?client_id=${data.client_id ?? clientId}&date=${data.date ?? dateStr}&service=${data.service_id ?? serviceId}`;
        } else {
          alert("Failed: " + (data.message || "Unknown error"));
          btn.disabled = false;
        }
      })
      .catch((error) => {
        console.error("Error creating visit:", error);
        alert("Server error. Please try again later.");
        btn.disabled = false;
      });
  });

  /* ================= AJAX SUBMIT ============================= */
  let registrationSubmitting = false;

  saveBtn.addEventListener("click", async function () {
    if (registrationSubmitting) return;

    form.classList.remove("was-validated");

    if (!form.checkValidity()) {
      form.classList.add("was-validated");
      return;
    }

    const payload = {
      documentType: documentType.value,
      nida: nida.value || null,
      upid: upid.value || null,
      familyName: familyName.value || null,
      givenName: givenName.value || null,
      beneficiary: beneficiary.value || null,
      cbhi_nida: document.getElementById("cbhi_nida")?.value || null,
      sex: document.getElementById("sex")?.value || null,
      marital: document.getElementById("marital")?.value || null,
      percentage: document.getElementById("percentage")?.value || null,
      insurance: insurance.value || null,
      insuranceNumber: insuranceNumber.value || null,
      phone: document.getElementById("phone")?.value || null,
      fatherName: document.getElementById("fatherName")?.value || null,
      motherName: document.getElementById("motherName")?.value || null,
      spouse: document.getElementById("spouse")?.value || null,
      dob_day: document.getElementById("dob_day")?.value || null,
      dob_month: document.getElementById("dob_month")?.value || null,
      dob_year: document.getElementById("dob_year")?.value || null,
      departement: document.getElementById("departement")?.value || null,
      disability: document.getElementById("disability")?.checked ? 1 : 0,
      prisoner: document.getElementById("prisoner")?.checked ? 1 : 0,
      chefHouseholdName:
        document.getElementById("chefHouseholdName")?.value || null,
      service_id: document.getElementById("service_id")?.value || 1,
      date: document.getElementById("date")?.value || null,
      district: document.getElementById("district")?.value || null,
      sector: document.getElementById("sector")?.value || null,
      section: document.getElementById("section")?.value || null,
      cell: document.getElementById("cell")?.value || null,
      village: document.getElementById("village")?.value || null,
      station: document.getElementById("station")?.value || null,
      zone: document.getElementById("zone")?.value || null,
    };

    const isEdenCare =
      String(payload.insurance || "").trim().toLowerCase() === "eden care";

    const cause = document.getElementById("edenCauseOfVisit")?.value || "";
    const gender = String(payload.sex || "").trim();

    if (isEdenCare) {
      if (!["Illness", "Injury", "Accident"].includes(cause)) {
        alert("Please select the Cause of Visit.");
        return;
      }

      if (!["Male", "Female"].includes(gender)) {
        alert("Please select the patient's gender.");
        return;
      }

      if (typeof window.medisoftEdenStartVisit !== "function") {
        alert("Eden Care Start Visit is not available.");
        return;
      }
    }

    registrationSubmitting = true;
    saveBtn.disabled = true;

    /*
     * Eden Care recovery check happens before patient registration.
     * Never start another patient save while an earlier visit is unresolved.
     */
    let allowNewEdenRegistration = false;

    if (isEdenCare) {
      try {
        const current = await window.medisoftEdenVisitStatus();
        const status = String(current?.status || "");

        if (["sending", "uncertain", "rejected", "integrity_error"].includes(status)) {
          alert(
            "An existing Eden Care registration requires investigation. " +
            "Status: " + status + ". Do not register the patient again."
          );
          return;
        }

        if (status === "confirmed") {
          const patientId = Number(current.patient_id);
          const serviceId = Number(current.service_id);
          const serviceDate = String(current.service_date || "");

          if (
            !Number.isInteger(patientId) || patientId <= 0 ||
            !Number.isInteger(serviceId) || serviceId <= 0 ||
            !serviceDate
          ) {
            throw new Error("Confirmed visit has incomplete registration details.");
          }

          window.location.href =
            base_url + "detail/details.php?" +
            new URLSearchParams({
              client_id: String(patientId),
              date: serviceDate,
              service: String(serviceId)
            }).toString();
          return;
        }

        if (status === "reserved" || status === "not_submitted") {
          alert(
            "A patient has already been saved for this Eden Care authorization. " +
            "Do not register the patient again. Resume the existing visit after " +
            "the integration is enabled and validated."
          );
          return;
        }

        if (status !== "no_registration") {
          throw new Error("Unexpected Eden Care registration status: " + status);
        }

        allowNewEdenRegistration = true;
      } catch (error) {
        console.error("Eden Care recovery check:", error);
        alert(
          "Unable to verify the existing Eden Care registration. " +
          "No new patient registration was submitted."
        );
        return;
      } finally {
        /*
         * Never unlock a blocked Eden Care registration
         * merely because the status check has completed.
         */
        if (!allowNewEdenRegistration) {
          registrationSubmitting = false;
          saveBtn.disabled = true;
        }
      }
    }

    let patientSaved = false;

    try {
      const res = await fetch(
        base_url + "app/controllers/PatientController.php",
        {
          method: "POST",
          headers: { "Content-Type": "application/json" },
          body: JSON.stringify(payload)
        }
      );

      const data = await res.json();

      /* 12 Dec 2026: signed out (idle 15 min / no session) -> go to the login page instead of an error */
      if (res.status === 401) {
        window.location.href = base_url + "logout.php?idle=1";
        return;
      }

      if (!res.ok || data.status !== "success") {
        throw new Error(data.message || "Failed to save patient.");
      }

      patientSaved = true;

      const patientId = Number(data.patient_id);
      const serviceId = data.service_id ?? payload.service_id;
      const serviceDate = data.date ?? payload.date;

      if (!Number.isInteger(patientId) || patientId <= 0) {
        throw new Error("Invalid registered patient ID.");
      }

      /* 12 Dec 2026: patient already in the database (same NIDA / UPID) - inform, no error.
         The visit is opened on the existing record. */
      if (data.patient_exists === true) {
        const who = data.existing_patient_name ? " (" + data.existing_patient_name + ")" : "";
        const by = data.existing_matched_by === "upid" ? "UPID" : "NIDA";
        alert(
          "This patient is already registered in the database" + who + ".\n\n" +
          "The same " + by + " was found, so no new patient was created. " +
          (data.service_exists === true
            ? "The patient is already registered for this service today."
            : "The visit was opened on the existing patient record.")
        );
      }

      if (isEdenCare && data.eden_start_visit_pending === true) {
        alert(
          "Patient saved in Medisoft. Eden Care visit reserved.\\n\\n" +
          "Ginja Start Visit is still pending. " +
          "Do not register this patient again. " +
          "Use Check Existing Visit to see the status."
        );
        return;
      }

      if (isEdenCare) {
        await window.medisoftEdenStartVisit({ cause, gender });
      }

      form.reset();
      beneficiary.value = "";

      window.location.href =
        base_url +
        "detail/details.php?" +
        new URLSearchParams({
          client_id: String(patientId),
          date: String(serviceDate || ""),
          service: String(serviceId || "")
        }).toString();

    } catch (err) {
      console.error("Registration / Start Visit:", err);

      if (patientSaved && isEdenCare) {
        alert(
          "Patient registration succeeded in Medisoft, but Eden Care " +
          "Start Visit was not confirmed.\n\n" +
          "Do not register the patient again or retry Start Visit " +
          "until its status is checked.\n\n" +
          (err.message || "")
        );

        // Do not permit another registration submission.
        return;
      }

      alert(err.message || "Unable to save patient.");
      registrationSubmitting = false;
      saveBtn.disabled = false;
    }
  });
});
