$(document).ready(function(){
  $("#addPatientBtn").click(function(){
      $("#patientList").addClass("d-none");  // Hide existing patients
      $("#addPatientForm").removeClass("d-none");  // Show the form
  });

  $("#cancelBtn").click(function(){
      $("#addPatientForm").addClass("d-none");  // Hide form
      $("#patientList").removeClass("d-none");  // Show existing patients
  });
});

$(document).ready(function () {
  $("#insuranceSelect").change(function () {
    let selectedValue = $(this).val();

    if (selectedValue == "1") {
      $("#musa").show();
      $("#rssb").hide();
      $("#prive").hide();
      $("#mmi").hide();
      $("#indigents").hide();
      $("#prime").hide();
      $("#ubf").hide();
      $("#eden").hide();
      $("#ur").hide();
      $("#upidField").hide();
      $("#upidField").hide();
    } else if (selectedValue == "2") {
      $("#rssb").show();
      $("#musa").hide();
      $("#prive").hide();
      $("#mmi").hide();
      $("#indigents").hide();
      $("#prime").hide();
      $("#ubf").hide();
      $("#eden").hide();
      $("#ur").hide();
      $("#nidaField").hide();
      $("#nidaField").hide();
    } else if (selectedValue == "3") {
      $("#prive").show();
      $("#rssb").hide();
      $("#musa").hide();
      $("#mmi").hide();
      $("#indigents").hide();
      $("#prime").hide();
      $("#ubf").hide();
      $("#eden").hide();
      $("#ur").hide();
      $("#nidaField").hide();
      $("#nidaField").hide();
    }else if (selectedValue == "4") {
      $("#mmi").show();
      $("#rssb").hide();
      $("#musa").hide();
      $("#prive").hide();
      $("#indigents").hide();
      $("#prime").hide();
      $("#ubf").hide();
      $("#eden").hide();
      $("#ur").hide();
      $("#nidaField").hide();
      $("#nidaField").hide();
    }else if (selectedValue == "5") {
      $("#indigents").show();
      $("#mmi").hide();
      $("#rssb").hide();
      $("#musa").hide();
      $("#prive").hide();
      $("#prime").hide();
      $("#ubf").hide();
      $("#eden").hide();
      $("#ur").hide();
      $("#nidaField").hide();
      $("#nidaField").hide();
    }else if (selectedValue == "6") {
      $("#prime").show();
      $("#indigents").hide();
      $("#mmi").hide();
      $("#rssb").hide();
      $("#musa").hide();
      $("#prive").hide();
      $("#eden").hide();
      $("#ur").hide();
      $("#nidaField").hide();
      $("#nidaField").hide();
    }else if (selectedValue == "7") {
      $("#ubf").show();
      $("#prime").hide();
      $("#indigents").hide();
      $("#mmi").hide();
      $("#rssb").hide();
      $("#musa").hide();
      $("#prive").hide();
      $("#ur").hide();
      $("#nidaField").hide();
      $("#nidaField").hide();
    }else if (selectedValue == "8") {
      $("#eden").show();
      $("#ubf").hide();
      $("#prime").hide();
      $("#indigents").hide();
      $("#mmi").hide();
      $("#rssb").hide();
      $("#musa").hide();
      $("#prive").hide();
      $("#ur").hide();
      $("#nidaField").hide();
      $("#nidaField").hide();
    }else if (selectedValue == "9") {
      $("#ur").show();
      $("#eden").hide();
      $("#ubf").hide();
      $("#prime").hide();
      $("#indigents").hide();
      $("#mmi").hide();
      $("#rssb").hide();
      $("#musa").hide();
      $("#prive").hide();
      $("#nidaField").hide();
      $("#nidaField").hide();
    }else {
      $("#musa,#rssb,#prive,#mmi,#indigents,#prime,#ubf,#eden,#ur, #upidField").hide();
    }
  });
});

// Fetch suggestions as the user types in the document number field
function fetchClientByAny(query) {
  let suggestionsClientByNida = document.getElementById("suggestionsClientByNida");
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
        if (response && response.status === "success" && response.data[0].nida.length == 16) {
          suggestionsClientByNida.style.display = "block";

          response.data.forEach(item => {
            const li = document.createElement('li');
            li.className = 'list-group-item list-group-item-action';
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

document.getElementById('documentNumber').addEventListener('blur', function() {  
  let docNumber = this.value.trim();
  if (docNumber.length < 6) return; // Avoid unnecessary API calls for short input

  fetch(`app/views/layouts/search_patient.php?documentNumber=${docNumber}`)
  .then(response => response.json())
  .then(data => {
    let nidaInput = document.getElementById('nida');
    let upidInput = document.getElementById('upid');
    let nameInput = document.getElementById('name');
    let genderInput = document.getElementById('gender');
    let dobInput = document.getElementById('dob');

    if (data.error) {
      nidaInput.value = "";
      upidInput.value = "";
      nameInput.value = "";
      genderInput.value = "";
      dobInput.value = "";
    } else {
      let nida = data.entry ? data.entry[0]?.resource?.gender : data.data?.nid;
      let upid = data.entry ? data.entry[0]?.resource?.birthDate : data.data?.upi;
      let name = data.entry ? 
        (data.entry[0]?.resource?.name[0]?.family + " " + data.entry[0]?.resource?.name[0]?.given[0]) : 
        (data.data?.postNames + " " + data.data?.surName);
      let gender = data.entry ? data.entry[0]?.resource?.gender : data.data?.sex;
      let dob = data.entry ? data.entry[0]?.resource?.birthDate : data.data?.dateOfBirth;
      // Assign values to input fields
      nidaInput.value = nida || "";
      upidInput.value = upid || "";
      nameInput.value = name || "";
      genderInput.value = gender || "";
      dobInput.value = dob || "";
    }
  })
  .catch(error => console.error('Error fetching data:', error));
});


document.getElementById('documentNumberUipd').addEventListener('blur', function () {
  let docNumber = this.value.trim();
  if (!/^\d{6}-\d{4}-\d{4}$/.test(docNumber)) return; // Validate UPI format

  fetch(`app/views/layouts/search_upi_from_rhie.php?documentNumberUipd=${docNumber}`)
    .then(response => response.json())
    .then(data => {
      let upidInput = document.getElementById('upid');
      let nameInput = document.getElementById('name');
      let genderInput = document.getElementById('gender');
      let dobInput = document.getElementById('dob');

      if (data.error) {
        upidInput.value = "";
        nameInput.value = "";
        genderInput.value = "";
        dobInput.value = "";
      } else {
        let upid = docNumber;
        let name = data.entry
          ? data.entry[0]?.resource?.name[0]?.family + " " + data.entry[0]?.resource?.name[0]?.given[0]
          : data.data?.postNames + " " + data.data?.surName;
        let gender = data.entry ? data.entry[0]?.resource?.gender : data.data?.sex;
        let dob = data.entry ? data.entry[0]?.resource?.birthDate : data.data?.dateOfBirth;

        upidInput.value = upid || "";
        nameInput.value = name || "";
        genderInput.value = gender || "";
        dobInput.value = dob || "";
      }
    })
    .catch(error => console.error('Error fetching UPI data:', error));
});


document.getElementById('documentNumber').addEventListener('blur', function () {
  let docNumber = this.value.trim();
  if (!/^\d{16}$/.test(docNumber)) return; // Validate NID format

  fetch('app/views/layouts/search_nid.php', {
    method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify({ documentNumber: docNumber })
  })
    .then(response => response.json())
    .then(data => {
      let nidaInput = document.getElementById('nida');
      let nameInput = document.getElementById('name');
      let genderInput = document.getElementById('gender');
      let dobInput = document.getElementById('dob');

      if (data.error) {
        nidaInput.value = "";
        nameInput.value = "";
        genderInput.value = "";
        dobInput.value = "";
      } else {
        let nida = docNumber;
        let name = data.entry
          ? data.entry[0]?.resource?.name[0]?.family + " " + data.entry[0]?.resource?.name[0]?.given[0]
          : data.data?.postNames + " " + data.data?.surName;
        let gender = data.entry ? data.entry[0]?.resource?.gender : data.data?.sex;
        let dob = data.entry ? data.entry[0]?.resource?.birthDate : data.data?.dateOfBirth;

        nidaInput.value = nida || "";
        nameInput.value = name || "";
        genderInput.value = gender || "";
        dobInput.value = dob || "";
      }
    })
    .catch(error => console.error('Error fetching NID data:', error));
});
