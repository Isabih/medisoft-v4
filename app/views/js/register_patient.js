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
