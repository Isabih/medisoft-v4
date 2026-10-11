$(document).ready(function () {
  $("#addPatientBtn").click(function () {
    $("#patientList").addClass("d-none"); // Hide existing patients
    $("#addPatientForm").removeClass("d-none"); // Show the form
  });

  $("#cancelBtn").click(function () {
    $("#addPatientForm").addClass("d-none"); // Hide form
    $("#patientList").removeClass("d-none"); // Show existing patients
  });
});

document.getElementById("famille").addEventListener("input", compareInputs);
document.getElementById("nida").addEventListener("input", compareInputs);

function compareInputs() {
  var insuranceValue = document.getElementById("insurance_id").value;

  if (insuranceValue === "1") {
    // Ensure it's a string comparison
    var familleValue = document.getElementById("famille").value;
    var nidaValue = document.getElementById("nida").value;

    // Check if the values match or not
    if (familleValue !== nidaValue) {
      document.getElementById("famille").classList.add("border-danger");
      document.getElementById("famille").classList.remove("border-secondary");
      document.getElementById("nida").classList.add("border-danger");
      document.getElementById("nida").classList.remove("border-secondary");
    } else {
      document.getElementById("famille").classList.add("border-secondary");
      document.getElementById("famille").classList.remove("border-danger");
      document.getElementById("nida").classList.add("border-secondary");
      document.getElementById("nida").classList.remove("border-danger");
    }
  }
}

function toggleInsurance() {
  let selectValue = parseInt(document.getElementById("insurance_id").value, 10);

  // Define all insurance elements
  let musa = [
    "musa",
    "leg_musa",
    "benes_eligibility",
    "categorie",
    "disability",
    "prisoner",
    "benes_chef",
    "insurance_code",
    "famille",
    "benes_name", // Only MUSA uses benes_name
  ];
  let rssb = [
    "leg_rssb",
    "rssb_percentages",
    "affiliation_rssb",
    "serie_rssb",
    "rssb_adherent",
    "departement_rssb",
  ];
  let prive = ["prive", "prive_percentages"];
  let mmi = [
    "mmi",
    "mmi_percentages",
    "affiliation_mmi",
    "serie_mmi",
    "mmi_adherent",
  ];
  let indigent = ["leg_indigent"];
  let prime = ["prime", "prime_percentages", "scheme_prime", "card_prime"];
  let ubf = ["ubf", "ubf_percentages", "card_ubf"];
  let eden = ["eden", "eden_percentages", "card_eden"];
  let ur = ["ur", "ur_percentages", "card_ur"];
  let sanlam = ["sanlam", "san_percentages", "serie_san", "affiliation_san"];
  let radiant = ["radiant", "rad_percentages", "serie_rad", "affiliation_rad"];
  let prisoner = ["prisoners"];
  let save = ["save"];
  let gbv = ["gbv", "gbv_percentages", "card_gbv"];

  let allElements = [
    ...musa,
    ...rssb,
    ...prive,
    ...mmi,
    ...indigent,
    ...prime,
    ...ubf,
    ...eden,
    ...ur,
    ...sanlam,
    ...radiant,
    ...prisoner,
    ...save,
    ...gbv,
    "bene", // Add the generic input to global hide
  ];

  // Hide all fields initially
  allElements.forEach((id) => {
    let el = document.getElementById(id);
    if (el) el.style.display = "none";
  });

  // Disable all musa-specific inputs by default
  setInputsEnabled("musa", false);

  // MUSA
  if (selectValue === 1) {
    musa.forEach((id) => {
      const el = document.getElementById(id);
      if (el) el.style.display = "block";
    });

    // Enable musa inputs
    setInputsEnabled("musa", true);

    // Use #benes_name for MUSA, disable #bene
    document.getElementById("benes_name").disabled = false;
    document.getElementById("bene").style.display = "none";
    document.getElementById("bene").disabled = true;
    document.getElementById("bene").removeAttribute("required");
  } else {
    // Non-MUSA insurances

    // Show the generic #bene input
    const bene = document.getElementById("bene");
    if (bene) {
      bene.style.display = "block";
      bene.disabled = false;
      bene.setAttribute("required", "required");
    }

    // Disable #benes_name for all other insurances
    const benesName = document.getElementById("benes_name");
    if (benesName) {
      benesName.disabled = true;
      benesName.style.display = "none";
    }

    // Show relevant inputs
    const showElements = (elements) => {
      elements.forEach((id) => {
        const el = document.getElementById(id);
        if (el) el.style.display = "block";
      });
    };

    if (selectValue === 2) showElements(rssb);
    else if (selectValue === 3) showElements(prive);
    else if (selectValue === 4) showElements(mmi);
    else if (selectValue === 5) showElements(indigent);
    else if (selectValue === 6) showElements(prime);
    else if (selectValue === 7) showElements(ubf);
    else if (selectValue === 8) showElements(eden);
    else if (selectValue === 9) showElements(ur);
    else if (selectValue === 16) showElements(sanlam);
    else if (selectValue === 17) showElements(radiant);
    else if (selectValue === 18) showElements(prisoner);
    else if (selectValue === 19) showElements(save);
    else if (selectValue === 20) showElements(gbv);
  }
}

// Helper function to enable/disable inputs inside a container
function setInputsEnabled(containerId, enabled) {
  const container = document.getElementById(containerId);
  if (!container) return;

  const inputs = container.querySelectorAll("input, select, textarea, button");
  inputs.forEach((input) => {
    input.disabled = !enabled;
  });
}

document.getElementById("telephone").addEventListener("input", function () {
  const telInput = this.value.trim();
  const regex = /^07[2-9][0-9]{7}$/;

  if (telInput === "00" || !regex.test(telInput)) {
    this.setCustomValidity(
      "Please enter a valid Rwandan phone number like 078xxxxxxx"
    );
  } else {
    this.setCustomValidity("");
  }
});

function handleDocumentTypeChange() {
  const type = document.getElementById("documentType").value.toLowerCase();
  const documentNumberInput = document.getElementById("documentNumber");
  const documentUPIDInput = document.getElementById("documentUPID");
  const nidaInput = document.getElementById("nida");
  const upidInput = document.getElementById("upid");
  const insuranceSelect = document.getElementById("insurance_id");

  // Reset
  documentNumberInput.style.display = "none";
  documentUPIDInput.style.display = "none";
  documentNumberInput.value = "";
  documentUPIDInput.value = "";
  nidaInput.value = "";
  upidInput.value = "";
  insuranceSelect.disabled = true;

  if (type === "nid") {
    documentNumberInput.style.display = "block";
    documentNumberInput.oninput = () => {
      nidaInput.value = documentNumberInput.value;
      upidInput.value = "";
      checkInsuranceEnable();
    };
  } else if (type === "upi") {
    documentUPIDInput.style.display = "block";
    documentUPIDInput.oninput = () => {
      nidaInput.value = documentUPIDInput.value;
      upidInput.value = "";
      checkInsuranceEnable();
    };
  } else if (type === "tempid") {
    // Enable insurance immediately
    insuranceSelect.disabled = false;

    nidaInput.value = "Generating...";
    upidInput.value = "Fetching...";

    fetch(base_url + "app/api/generate_upid_tempid.php")
      .then((res) => res.json())
      .then((data) => {
        if (data.success) {
          nidaInput.value = data.tempid;
          upidInput.value = data.upid;
        } else {
          alert(data.message || "Failed to generate UPID.");
          nidaInput.value = "";
          upidInput.value = "";
          insuranceSelect.disabled = true;
        }
      })
      .catch(() => {
        alert("Something went wrong. Try again.");
        nidaInput.value = "";
        upidInput.value = "";
        insuranceSelect.disabled = true;
      });
  }
}

function checkInsuranceEnable() {
  const documentNumber = document.getElementById("documentNumber").value.trim();
  const documentUPID = document.getElementById("documentUPID").value.trim();
  const insuranceSelect = document.getElementById("insurance_id");

  if (documentNumber !== "" || documentUPID !== "") {
    insuranceSelect.disabled = false;
  } else {
    insuranceSelect.disabled = true;
  }
}

// Fetch suggestions as the user types in the document number field
function fetchClientByAny(query) {
  let suggestionsClientByNida = document.getElementById(
    "suggestionsClientByNida"
  );
  suggestionsClientByNida.innerHTML = "";
  suggestionsClientByNida.style.display = "none";

  // Only fetch suggestions if input length is 3 or more
  if (query.length >= 1) {
    $.ajax({
      url: base_url + "app/api/get_client_by_any.php",
      method: "GET",
      data: { any: query },
      dataType: "json",
      success: function (response) {
        console.log("Response received:", response);
        // alert(response.data[0].nida.length);
        if (
          response &&
          response.status === "success" &&
          response.data[0].nida.length == 16
        ) {
          suggestionsClientByNida.style.display = "block";

          response.data.forEach((item) => {
            const li = document.createElement("li");
            li.className = "list-group-item list-group-item-action";
            li.textContent = `${item.client_id}-${item.nida} (${item.beneficiary}) [${item.upid}]`;
            li.onclick = () => selectSuggestionNida(item.client_id);
            suggestionsClientByNida.appendChild(li);
          });
        } else {
          const li = document.createElement("li");
          li.className = "list-group-item text-danger";
          li.textContent = "No client found";
          suggestionsClientByNida.appendChild(li);
          suggestionsClientByNida.style.display = "block";
        }
      },
      error: function (xhr, status, error) {
        console.error("AJAX Error:", error);
        alert("Error: " + error + "\nResponse: " + xhr.responseText);
      },
    });
  }
}

document.getElementById("documentNumber").addEventListener("blur", function () {
  let docNumber = this.value.trim();
  if (!/^\d{16}$/.test(docNumber)) return;

  fetch(
    base_url + `app/views/layouts/search_nid.php?documentNumber=${docNumber}`
  )
    .then((response) => response.json())
    .then((data) => handleFetchedDataFromNID(data))
    .catch((error) => console.error("NID fetch error:", error));
});

document.getElementById("documentUPID").addEventListener("blur", function () {
  let upid = this.value.trim();
  if (!/^\d{6}-\d{4}-\d{4}$/.test(upid)) return;

  fetch(base_url + `app/views/layouts/search_upi.php?documentUPID=${upid}`)
    .then((response) => response.json())
    .then((data) => handleFetchedDataUPID(data))
    .catch((error) => console.error("UPI fetch error:", error));
});

function handleFetchedDataa(data) {
  let nidaInput = document.getElementById("nida");
  let upidInput = document.getElementById("upid");
  let typeInput = document.getElementById("doctype");
  let fnameInput = document.getElementById("first_name");
  let lnameInput = document.getElementById("last_name");
  let genderInput = document.getElementById("gender");
  let dayInput = document.getElementById("d");
  let monthInput = document.getElementById("m");
  let yearInput = document.getElementById("y");

  if (data.error) {
    [
      nidaInput,
      upidInput,
      typeInput,
      fnameInput,
      lnameInput,
      dayInput,
      monthInput,
      yearInput,
    ].forEach((el) => (el.value = ""));
    genderInput.value = "";
    genderInput
      .querySelectorAll("option")
      .forEach((opt) => (opt.selected = false));
    return;
  }

  let isFHIR = data.entry !== undefined;
  let nid = isFHIR ? data.entry[0]?.resource?.gender : data.data?.nid;
  let upi = isFHIR ? data.entry[0]?.resource?.id : data.data?.upi;
  let doctype = isFHIR
    ? data.entry[0]?.resource?.identifier[0]?.system
    : data.data?.documentType;
  let name = isFHIR
    ? data.entry[0]?.resource?.name[0]?.family +
      " " +
      data.entry[0]?.resource?.name[0]?.given[0]
    : data.data?.postNames + " " + data.data?.surName;
  let gender = isFHIR ? data.entry[0]?.resource?.gender : data.data?.sex;
  let dob = isFHIR
    ? data.entry[0]?.resource?.birthDate
    : data.data?.dateOfBirth;

  if (dob) {
    let dobParts = dob.includes("/")
      ? dob.split("/")
      : dob.includes("-")
      ? dob.split("-")
      : [];
    if (dobParts.length === 3) {
      [dayInput.value, monthInput.value, yearInput.value] = dobParts;
    }
  }

  let genderValue = gender === "male" ? 1 : gender === "female" ? 2 : "";
  genderInput.value = genderValue;
  if (genderValue) {
    genderInput.querySelector(`option[value="${genderValue}"]`).selected = true;
  }

  nidaInput.value = nid || "";
  upidInput.value = upi || "";
  typeInput.value = doctype || "";
  fnameInput.value = name || "";
  lnameInput.value = name || "";
}

function handleFetchedData(data) {
  const container = document.getElementById("searchResult");
  container.innerHTML = ""; // Clear previous result

  if (data.error) {
    container.innerHTML = `
      <div class="alert alert-danger" role="alert">
        ${data.error}
      </div>
    `;
    return;
  }

  const isFHIR = data.entry !== undefined;
  const nid = isFHIR
    ? data.entry[0]?.resource?.identifier?.find((i) => i.system.includes("nid"))
        ?.value
    : data.data?.nid;
  const upi = isFHIR ? data.entry[0]?.resource?.id : data.data?.upi;
  const doctype = isFHIR
    ? data.entry[0]?.resource?.identifier[0]?.system
    : data.data?.documentType;
  const name = isFHIR
    ? `${data.entry[0]?.resource?.name[0]?.family} ${data.entry[0]?.resource?.name[0]?.given[0]}`
    : `${data.data?.postNames} ${data.data?.surName}`;
  const gender = isFHIR ? data.entry[0]?.resource?.gender : data.data?.sex;
  const dob = isFHIR
    ? data.entry[0]?.resource?.birthDate
    : data.data?.dateOfBirth;

  // Gender conversion
  const genderText =
    gender === "male" ? "Male" : gender === "female" ? "Female" : "N/A";

  // Bootstrap card content
  container.innerHTML = `
    <div class="card shadow-sm">
      <div class="card-header bg-light text-secondary">
        Search Result (${doctype})
      </div>
      <div class="card-body">
        <h5 class="card-title">${name}</h5>
        <p class="card-text">
          <strong>UPI:</strong> ${upi || "N/A"}<br>
          <strong>NID:</strong> ${nid || "N/A"}<br>
          <strong>Date of Birth:</strong> ${dob || "N/A"}<br>
          <strong>Gender:</strong> ${genderText}
        </p>
      </div>
    </div>
  `;

  // Optionally fill input fields if needed
  document.getElementById("nida").value = nid || "";
  document.getElementById("upid").value = upi || "";
  document.getElementById("doctype").value = doctype || "";
  document.getElementById("bene").value = name || "";

  if (dob) {
    const parts = dob.includes("/") ? dob.split("/") : dob.split("-");
    if (parts.length === 3) {
      document.getElementById("d").value = parts[0];
      document.getElementById("m").value = parts[1];
      document.getElementById("y").value = parts[2];
    }
  }

  const genderInput = document.getElementById("gender");
  genderInput.value = gender === "male" ? 1 : gender === "female" ? 2 : "";
  if (genderInput.value) {
    genderInput.querySelector(
      `option[value="${genderInput.value}"]`
    ).selected = true;
  }
}

function handleFetchedDataUPID(data) {
  const container = document.getElementById("searchResult");
  container.innerHTML = ""; // Clear previous
  let nidaInput = document.getElementById("nida");
  let upidInput = document.getElementById("upid");
  let typeInput = document.getElementById("doctype");
  let fnameInput = document.getElementById("first_name");
  let lnameInput = document.getElementById("last_name");
  let genderInput = document.getElementById("gender");
  let dayInput = document.getElementById("d");
  let monthInput = document.getElementById("m");
  let yearInput = document.getElementById("y");
  let phoneInput = document.getElementById("tel");

  if (data.error) {
    [
      nidaInput,
      upidInput,
      typeInput,
      fnameInput,
      lnameInput,
      dayInput,
      monthInput,
      yearInput,
      phoneInput,
    ].forEach((el) => (el.value = ""));
    genderInput.value = "";
    genderInput
      .querySelectorAll("option")
      .forEach((opt) => (opt.selected = false));
    return;
  }
  // Check if FHIR data exists
  const isFHIR = data.entry && data.entry.length > 0;
  if (!isFHIR) {
    container.innerHTML = `
      <div class="alert alert-danger" role="alert">
        No patient found or invalid UPI.
      </div>
    `;
    return;
  }

  const resource = data.entry[0].resource;

  // Extract identifiers
  const identifiers = resource.identifier || [];
  const getIdentifierValue = (system) => {
    const found = identifiers.find((id) => id.system === system);
    return found ? found.value : "N/A";
  };

  const nid = getIdentifierValue("NID");
  const upi = getIdentifierValue("UPI");
  const nidApp = getIdentifierValue("NID_APPLICATION_NUMBER");

  // Extract name
  const firstName = resource.name?.[0] ? `${resource.name[0].family}` : "N/A";
  const lastName = resource.name?.[0] ? `${resource.name[0].given[0]}` : "N/A";

  // Extract contact
  const phone = resource.telecom?.[0]?.value || "N/A";

  // Extract address
  const address = resource.address?.[0] || {};
  const addressLine = address.line?.[0] || "N/A";
  const city = address.city || "N/A";
  const district = address.district || "N/A";
  const state = address.state || "N/A";

  // DOB & Gender
  const dob = resource.birthDate || "N/A";
  const gender =
    resource.gender === "male"
      ? "Male"
      : resource.gender === "female"
      ? "Female"
      : "N/A";

  // Display in Bootstrap card
  container.innerHTML = `
    <div class="card shadow-sm ">
      <div class="card-header bg-light text-secondary">
        Patient Details (via UPI)
      </div>
      <div class="card-body">
        <h5 class="card-title">${firstName} ${lastName}</h5>
        <p class="card-text">
          <strong>UPI:</strong> ${upi}<br>
          <strong>NID:</strong> ${nid}<br>
          <strong>NID Application #:</strong> ${nidApp}<br>
          <strong>Date of Birth:</strong> ${dob}<br>
          <strong>Gender:</strong> ${gender}<br>
          <strong>Phone:</strong> ${phone}<br>
          <strong>Address:</strong><br>
          <span class="ms-3">
            <strong>Line:</strong> ${addressLine}<br>
            <strong>City:</strong> ${city}<br>
            <strong>District:</strong> ${district}<br>
            <strong>Province:</strong> ${state}
          </span>
        </p>
      </div>
    </div>
  `;

  // Fill input fields if needed
  if (dob) {
    let dobParts = dob.includes("/")
      ? dob.split("/")
      : dob.includes("-")
      ? dob.split("-")
      : [];
    if (dobParts.length === 3) {
      [dayInput.value, monthInput.value, yearInput.value] = dobParts;
    }
  }

  let genderValue = gender === "male" ? 1 : gender === "female" ? 2 : "";
  genderInput.value = genderValue;
  if (genderValue) {
    genderInput.querySelector(`option[value="${genderValue}"]`).selected = true;
  }

  nidaInput.value = nid || "";
  upidInput.value = upi || "";
  typeInput.value = doctype || "";
  fnameInput.value = `${firstName}` || "";
  lnameInput.value = `${lastName}` || "";
  phoneInput.value = `${phone}` || "";
}

function handleFetchedDataFromNID(data) {
  const container = document.getElementById("searchResult");
  container.innerHTML = ""; // Clear previous content
  let nidaInput = document.getElementById("nida");
  let upidInput = document.getElementById("upid");
  let typeInput = document.getElementById("doctype");
  let fnameInput = document.getElementById("first_name");
  let lnameInput = document.getElementById("last_name");
  let genderInput = document.getElementById("gender");
  let dayInput = document.getElementById("d");
  let monthInput = document.getElementById("m");
  let yearInput = document.getElementById("y");

  if (!data || data.status !== "ok") {
    container.innerHTML = `
      <div class="alert alert-danger" role="alert">
        Failed to fetch citizen data or invalid NID.
      </div>
    `;
    return;
  }

  if (data.error) {
    [
      nidaInput,
      upidInput,
      typeInput,
      fnameInput,
      lnameInput,
      dayInput,
      monthInput,
      yearInput,
    ].forEach((el) => (el.value = ""));
    genderInput.value = "";
    genderInput
      .querySelectorAll("option")
      .forEach((opt) => (opt.selected = false));
    return;
  }

  const citizen = data.data;

  const nid = citizen.nid || "N/A";
  const upi = citizen.upi || "N/A";
  const surname = citizen.surName || "N/A";
  const postname = citizen.postNames || "N/A";
  const gender = citizen.sex || "N/A";
  const dob = citizen.dateOfBirth || "N/A";

  const province = citizen.domicileProvince || "N/A";
  const district = citizen.domicileDistrict || "N/A";
  const sector = citizen.domicileSector || "N/A";
  const cell = citizen.domicileCell || "N/A";
  const village = citizen.domicileVillage || "N/A";

  // Display in Bootstrap card
  container.innerHTML = `
    <div class="card shadow-sm">
      <div class="card-header bg-light text-secondary">
        Citizen Details (via NID)
      </div>
      <div class="card-body">
        <h5 class="card-title">${postname} ${surname}</h5>
        <p class="card-text">
          <strong>NID:</strong> ${nid}<br>
          <strong>UPI:</strong> ${upi}<br>
          <strong>Date of Birth:</strong> ${dob}<br>
          <strong>Gender:</strong> ${gender}<br>
          <strong>Address:</strong><br>
          <span class="ms-3">
            <strong>Province:</strong> ${province}<br>
            <strong>District:</strong> ${district}<br>
            <strong>Sector:</strong> ${sector}<br>
            <strong>Cell:</strong> ${cell}<br>
            <strong>Village:</strong> ${village}
          </span>
        </p>
      </div>
    </div>
  `;

  // Fill input fields if needed
  if (dob) {
    let dobParts = dob.includes("/")
      ? dob.split("/")
      : dob.includes("-")
      ? dob.split("-")
      : [];
    if (dobParts.length === 3) {
      [dayInput.value, monthInput.value, yearInput.value] = dobParts;
    }
  }

  let genderValue = gender === "male" ? 1 : gender === "female" ? 2 : "";
  genderInput.value = genderValue;
  if (genderValue) {
    genderInput.querySelector(`option[value="${genderValue}"]`).selected = true;
  }

  nidaInput.value = nid || "";
  upidInput.value = upi || "";
  typeInput.value = doctype || "";
  fnameInput.value = `${postname}` || "";
  lnameInput.value = `${surname}` || "";
}
