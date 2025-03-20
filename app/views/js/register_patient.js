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

function toggleInsurance() {
  let selectValue = document.getElementById("insurance_id").value;
  // Define element groups
  let musa = ["musa","leg_musa","categorie","disability","prisoner","chef","insurance_code","famille"];
  let rssb = [ "leg_rssb","rssb_percentages","affiliation_rssb","serie_rssb","rssb_adherent","departement_rssb"];
  let prive = [""];
  let mmi = [""];
  let indigent = [""];
  let prime = [""];
  let ubf = [""];
  let eden = [""];
  let ur = [""];
  // let prive = [""];
  if (selectValue == 1) {
    musa.forEach((id) => (document.getElementById(id).style.display = "block"));
    rssb.forEach((id) => (document.getElementById(id).style.display = "none"));
    prive.forEach((id) => (document.getElementById(id).style.display = "none"));
  } else if (selectValue == 2) {
    rssb.forEach((id) => (document.getElementById(id).style.display = "block"));
    musa.forEach((id) => (document.getElementById(id).style.display = "none"));
    prive.forEach((id) => (document.getElementById(id).style.display = "none"));
  } else if (selectValue == 3) {
    [...musa, ...rssb, ...prive].forEach(
      (id) => (document.getElementById(id).style.display = "none")
    );
  } else if (selectValue == 4) {
    rssb.forEach((id) => (document.getElementById(id).style.display = "block"));
    musa.forEach((id) => (document.getElementById(id).style.display = "none"));
    prive.forEach((id) => (document.getElementById(id).style.display = "none"));
  } else if (selectValue == 5) {
    rssb.forEach((id) => (document.getElementById(id).style.display = "block"));
    musa.forEach((id) => (document.getElementById(id).style.display = "none"));
    prive.forEach((id) => (document.getElementById(id).style.display = "none"));
  } else if (selectValue == 6) {
    rssb.forEach((id) => (document.getElementById(id).style.display = "block"));
    musa.forEach((id) => (document.getElementById(id).style.display = "none"));
    prive.forEach((id) => (document.getElementById(id).style.display = "none"));
  } else if (selectValue == 7) {
    rssb.forEach((id) => (document.getElementById(id).style.display = "block"));
    musa.forEach((id) => (document.getElementById(id).style.display = "none"));
    prive.forEach((id) => (document.getElementById(id).style.display = "none"));
  } else if (selectValue == 8) {
    rssb.forEach((id) => (document.getElementById(id).style.display = "block"));
    musa.forEach((id) => (document.getElementById(id).style.display = "none"));
    prive.forEach((id) => (document.getElementById(id).style.display = "none"));
  } else if (selectValue == 9) {
    rssb.forEach((id) => (document.getElementById(id).style.display = "block"));
    musa.forEach((id) => (document.getElementById(id).style.display = "none"));
    prive.forEach((id) => (document.getElementById(id).style.display = "none"));
  } else if (selectValue === "showAll") {
    [...musa, ...rssb, ...prive].forEach(
      (id) => (document.getElementById(id).style.display = "block")
    );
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
      url: "http://localhost/medisoft/app/api/get_client_by_any.php",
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

  fetch(`app/views/layouts/search_patient.php?documentNumber=${docNumber}`)
    .then((response) => response.json())
    .then((data) => {
      let nidaInput = document.getElementById("nida");
      let upidInput = document.getElementById("upid");
      let typeInput = document.getElementById("doctype");
      let nameInput = document.getElementById("bene");
      let genderInput = document.getElementById("gender");
      let dobInput = document.getElementById("dob");

      if (data.error) {
        nidaInput.value = "";
        upidInput.value = "";
        typeInput.value = "";
        nameInput.value = "";
        genderInput.value = "";
        dobInput.value = "";
      } else {
        let nida = data.entry
          ? data.entry[0]?.resource?.gender
          : data.data?.nid;
        let upid = data.entry
          ? data.entry[0]?.resource?.id
          : data.data?.upi;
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
        // Assign values to input fields
        nidaInput.value = nida || "";
        upidInput.value = upid || "";
        typeInput.value = doctype || "";
        nameInput.value = name || "";
        genderInput.value = gender || "";
        dobInput.value = dob || "";
      }
    })
    .catch((error) => console.error("Error fetching data:", error));
});
