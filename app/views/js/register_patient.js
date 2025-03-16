$(document).ready(function () {
  $("#insuranceSelect").change(function () {
    let selectedValue = $(this).val();

    if (selectedValue == "1") {
      $("#nidaField").show();
      $("#upidField").hide();
    } else if (selectedValue == "2") {
      $("#upidField").show();
      $("#nidaField").hide();
    } else {
      $("#nidaField, #upidField").hide();
    }
  });
});

// Fetch suggestions as the user types in the document number field
function fetchSuggestions(query) {
  let suggestionsList = document.getElementById("suggestionsList");
  suggestionsList.innerHTML = "";
  suggestionsList.style.display = "none";

  // Only fetch suggestions if input length is 3 or more
  if (query.length >= 3) {
    $.ajax({
      url: "http://localhost/medisoft/app/api/get_client_by_nida.php",
      method: "GET",
      data: { nida: query },
      dataType: "json",
      success: function (response) {
        console.log("Response received:", response);

        if (response && response.status === "success" && response.data.nida.length == 16) {
          suggestionsList.style.display = "block";

          response.data.forEach(item => {
            const li = document.createElement('li');
            li.className = 'list-group-item list-group-item-action';
            li.textContent = `${item.nida} (${item.name})`;
            li.onclick = () => selectSuggestion(item.nida);
            suggestionsList.appendChild(li);
          });
        } else {
          const li = document.createElement("li");
          li.className = "list-group-item text-danger";
          li.textContent = "No client found";
          suggestionsList.appendChild(li);
          suggestionsList.style.display = "block";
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
function selectSuggestion(nida) {
  document.getElementById("documentNumber").value = nida;
  document.getElementById("suggestionsList").style.display = "none";
}

