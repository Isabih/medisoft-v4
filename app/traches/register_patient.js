$(document).ready(function () {
  $("#insuranceSelect").change(function () {
    let selectedValue = $(this).val();

    if (selectedValue == "1") {
      $("#musa").show();
      $("#rssb").hide();
      $("#mmi").hide();
      $("#upidField").hide();
      $("#upidField").hide();
    } else if (selectedValue == "2") {
      $("#rssb").show();
      $("#musa").hide();
      $("#mmi").hide();
      $("#nidaField").hide();
      $("#nidaField").hide();
    } else {
      $("#musa,#rssb,#mmi, #upidField").hide();
    }
  });
});

// Fetch suggestions as the user types in the document number field
function fetchClientByNida(query) {
  let suggestionsClientByNida = document.getElementById(
    "suggestionsClientByNida"
  );
  suggestionsClientByNida.innerHTML = "";
  suggestionsClientByNida.style.display = "none";

  // Only fetch suggestions if input length is 3 or more
  if (query.length >= 3) {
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

function fetchClientByName(query) {
  let suggestionsClientByName = document.getElementById(
    "suggestionsClientByName"
  );
  suggestionsClientByName.innerHTML = "";
  suggestionsClientByName.style.display = "none";

  // Only fetch suggestions if input length is 3 or more
  if (query.length >= 3) {
    $.ajax({
      url: base_url + "../app/api/get_client_by_name.php",
      method: "GET",
      data: { bene: query },
      dataType: "json",
      success: function (response) {
        console.log("Response received:", response);
        // alert(response.data[0].nida.length);
        if (response && response.status === "success") {
          suggestionsClientByName.style.display = "block";

          response.data.forEach((item) => {
            const li = document.createElement("li");
            li.className = "list-group-item list-group-item-action";
            li.textContent = `${item.client_id}-${item.nida} (${item.beneficiary}) [${item.upid}]`;
            li.onclick = () => selectSuggestionName(item.client_id);
            suggestionsClientByName.appendChild(li);
          });
        } else {
          const li = document.createElement("li");
          li.className = "list-group-item text-danger";
          li.textContent = "No client found";
          suggestionsClientByName.appendChild(li);
          suggestionsClientByName.style.display = "block";
        }
      },
      error: function (xhr, status, error) {
        console.error("AJAX Error:", error);
        alert("Error: " + error + "\nResponse: " + xhr.responseText);
      },
    });
  }
}

function fetchClientByUPID(query) {
  let suggestionsClientByUPID = document.getElementById(
    "suggestionsClientByUPID"
  );
  suggestionsClientByUPID.innerHTML = "";
  suggestionsClientByUPID.style.display = "none";

  // Only fetch suggestions if input length is 3 or more
  if (query.length >= 3) {
    $.ajax({
      url: base_url + "../app/api/get_client_by_upid.php",
      method: "GET",
      data: { upid: query },
      dataType: "json",
      success: function (response) {
        console.log("Response received:", response);
        // alert(response.data[0].nida.length);
        if (response && response.status === "success") {
          suggestionsClientByUPID.style.display = "block";

          response.data.forEach((item) => {
            const li = document.createElement("li");
            li.className = "list-group-item list-group-item-action";
            li.textContent = `${item.client_id}-${item.nida} (${item.beneficiary}) [${item.upid}]`;
            li.onclick = () => selectSuggestionUPID(item.client_id);
            suggestionsClientByUPID.appendChild(li);
          });
        } else {
          const li = document.createElement("li");
          li.className = "list-group-item text-danger";
          li.textContent = "No client found";
          suggestionsClientByUPID.appendChild(li);
          suggestionsClientByUPID.style.display = "block";
        }
      },
      error: function (xhr, status, error) {
        console.error("AJAX Error:", error);
        alert("Error: " + error + "\nResponse: " + xhr.responseText);
      },
    });
  }
}

function fetchClientByCode(query) {
  let suggestionsClientByCode = document.getElementById(
    "suggestionsClientByCode"
  );
  suggestionsClientByCode.innerHTML = "";
  suggestionsClientByCode.style.display = "none";

  // Only fetch suggestions if input length is 3 or more
  if (query.length >= 0) {
    $.ajax({
      url: base_url + "../app/api/get_client_by_client_id.php",
      method: "GET",
      data: { code: query },
      dataType: "json",
      success: function (response) {
        console.log("Response received:", response);
        // alert(response.data[0].nida.length);
        if (response && response.status === "success") {
          suggestionsClientByCode.style.display = "block";

          response.data.forEach((item) => {
            const li = document.createElement("li");
            li.className = "list-group-item list-group-item-action";
            li.textContent = `${item.client_id}-${item.nida} (${item.beneficiary}) [${item.Code}]`;
            li.onclick = () => selectSuggestionCode(item.client_id);
            suggestionsClientByCode.appendChild(li);
          });
        } else {
          const li = document.createElement("li");
          li.className = "list-group-item text-danger";
          li.textContent = "No client found";
          suggestionsClientByCode.appendChild(li);
          suggestionsClientByCode.style.display = "block";
        }
      },
      error: function (xhr, status, error) {
        console.error("AJAX Error:", error);
        alert("Error: " + error + "\nResponse: " + xhr.responseText);
      },
    });
  }
}

// Set the selected suggestion in the Document Number field
function selectSuggestionNida(nida) {
  document.getElementById("documentNumber").value = nida;
  document.getElementById("suggestionsClientByNida").style.display = "none";
}
function selectSuggestionName(nida) {
  document.getElementById("documentNumber").value = nida;
  document.getElementById("suggestionsClientByNida").style.display = "none";
}
function selectSuggestionUPID(nida) {
  document.getElementById("documentNumber").value = nida;
  document.getElementById("suggestionsClientByNida").style.display = "none";
}
function selectSuggestionCode(nida) {
  document.getElementById("documentNumber").value = nida;
  document.getElementById("suggestionsClientByNida").style.display = "none";
}
