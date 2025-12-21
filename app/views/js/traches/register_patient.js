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
    "bene",
    "leg_musa",
    "benes_eligibility",
    "categorie",
    "disability",
    "prisoner",
    "benes_chef",
    "insurance_code",
  ];
  let rssb = [
    "leg_rssb",
    "rssb_percentages",
    "bene",
    "affiliation_rssb",
    "serie_rssb",
    "rssb_adherent",
    "departement_rssb",
  ];
  let prive = ["prive", "bene", "prive_percentages"];
  let mmi = [
    "mmi",
    "bene",
    "mmi_percentages",
    "affiliation_mmi",
    "serie_mmi",
    "mmi_adherent",
  ];
  let indigent = ["bene", "leg_indigent"];
  let prime = [
    "prime",
    "bene",
    "prime_percentages",
    "scheme_prime",
    "card_prime",
  ];
  let ubf = ["ubf", "bene", "ubf_percentages", "card_ubf"];
  let eden = ["eden", "bene", "eden_percentages", "card_eden"];
  let ur = ["ur", "bene", "ur_percentages", "card_ur"];
  let sanlam = [
    "sanlam",
    "bene",
    "san_percentages",
    "serie_san",
    "affiliation_san",
  ];
  let radiant = [
    "radiant",
    "bene",
    "rad_percentages",
    "serie_rad",
    "affiliation_rad",
  ];
  let prisoner = ["prisoners", "bene"];
  let save = ["save", "bene"];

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
  ];

  // Hide all fields initially
  allElements.forEach((id) => {
    let el = document.getElementById(id);
    if (el) el.style.display = "none";
  });

  if (selectValue === 1)
    musa.forEach((id) => (document.getElementById(id).style.display = "block"));
  else if (selectValue === 2)
    rssb.forEach((id) => (document.getElementById(id).style.display = "block"));
  else if (selectValue === 3)
    prive.forEach(
      (id) => (document.getElementById(id).style.display = "block")
    );
  else if (selectValue === 4)
    mmi.forEach((id) => (document.getElementById(id).style.display = "block"));
  else if (selectValue === 5)
    indigent.forEach(
      (id) => (document.getElementById(id).style.display = "block")
    );
  else if (selectValue === 6)
    prime.forEach(
      (id) => (document.getElementById(id).style.display = "block")
    );
  else if (selectValue === 7)
    ubf.forEach((id) => (document.getElementById(id).style.display = "block"));
  else if (selectValue === 8)
    eden.forEach((id) => (document.getElementById(id).style.display = "block"));
  else if (selectValue === 9)
    ur.forEach((id) => (document.getElementById(id).style.display = "block"));
  else if (selectValue === 16)
    sanlam.forEach(
      (id) => (document.getElementById(id).style.display = "block")
    );
  else if (selectValue === 17)
    radiant.forEach(
      (id) => (document.getElementById(id).style.display = "block")
    );
  else if (selectValue === 18)
    prisoner.forEach(
      (id) => (document.getElementById(id).style.display = "block")
    );
  else if (selectValue === 19)
    save.forEach((id) => (document.getElementById(id).style.display = "block"));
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
      url: base_url + "../app/api/get_client_by_any.php",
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
  if (docNumber.length < 6) return; // Avoid unnecessary API calls for short input

  fetch(
    base_url +
      `../app/views/layouts/search_patient.php?documentNumber=${docNumber}`
  )
    .then((response) => response.json())
    .then((data) => {
      let nidaInput = document.getElementById("nida");
      let upidInput = document.getElementById("upid");
      let typeInput = document.getElementById("doctype");
      let nameInput = document.getElementById("bene");
      let genderInput = document.getElementById("gender");
      let dayInput = document.getElementById("d");
      let monthInput = document.getElementById("m");
      let yearInput = document.getElementById("y");

      if (data.error) {
        nidaInput.value = "";
        upidInput.value = "";
        typeInput.value = "";
        nameInput.value = "";
        genderInput.value = "";
        dayInput.value = "";
        monthInput.value = "";
        yearInput.value = "";
      } else {
        let nida = data.entry
          ? data.entry[0]?.resource?.gender
          : data.data?.nid;
        let upid = data.entry ? data.entry[0]?.resource?.id : data.data?.upi;
        let doctype = data.entry
          ? data.entry[0]?.resource?.identifier[0]?.system
          : data.data?.documentType;
        let name = data.entry
          ? data.entry[0]?.resource?.name[0]?.family +
            " " +
            data.entry[0]?.resource?.name[0]?.given[0]
          : data.data?.postNames + " " + data.data?.surName;
        let gender = data.entry
          ? data.entry[0]?.resource?.gender
          : data.data?.sex;
        let dob = data.entry
          ? data.entry[0]?.resource?.birthDate
          : data.data?.dateOfBirth;

        // Separate the DOB (date of birth) into day, month, and year, handling both formats
        if (dob) {
          let dobParts;

          // Check if the date is in DD/MM/YYYY or DD-MM-YYYY format
          if (dob.includes("/")) {
            dobParts = dob.split("/"); // For DD/MM/YYYY
          } else if (dob.includes("-")) {
            dobParts = dob.split("-"); // For DD-MM-YYYY
          }

          if (dobParts && dobParts.length === 3) {
            let day = dobParts[0];
            let month = dobParts[1];
            let year = dobParts[2];

            // Assign separated DOB values to input fields
            dayInput.value = day || ""; // Set the day
            monthInput.value = month || ""; // Set the month
            yearInput.value = year || ""; // Set the year
          }
        }

        // Handle gender: 1 for male, 2 for female, and update the gender dropdown
        let genderValue = gender === "male" ? 1 : gender === "female" ? 2 : "";

        // Set the gender value in the input field
        genderInput.value = genderValue;

        // Set the gender option based on the gender value
        if (genderValue === 1) {
          genderInput.querySelector('option[value="1"]').selected = true;
        } else if (genderValue === 2) {
          genderInput.querySelector('option[value="2"]').selected = true;
        }

        // Assign values to other input fields
        nidaInput.value = nida || "";
        upidInput.value = upid || "";
        typeInput.value = doctype || "";
        nameInput.value = name || "";
      }
    })

    .catch((error) => console.error("Error fetching data:", error));
});
