const insuranceForm = document.getElementById("insuranceForm");
const insuranceDropdown = document.getElementById("insuranceDropdown");
const searchInput = document.getElementById("searchInput");
const tableBody = document.getElementById("tableBody");
let currentPage = 1;
const resultsPerPage = 5;

function goToHome(client_id, beneficiary, nida, upid, inputId) {
  let date = document.getElementById(inputId).value;
  if (!date) {
    alert("Please select a date before proceeding!");
    return;
  }
  window.location.href = `details.php?code1=${client_id}&date=${date}`;
}

function goToInsurance() {
  window.location.href = "insurance.php";
}

function fetchResults(query, page = 1) {
  if (query.length > 1) {
    $.ajax({
      url: "insurances/search.php",
      method: "GET",
      data: { query: query, page: page },
      dataType: "json",
      success: function (response) {
        let data = response.clients;
        let output = "";
        let paginationOutput = "";
        let today = new Date().toISOString().split('T')[0]; // Get today's date

        if (data.length > 0) {
          data.forEach((client, index) => {
            let inputId = `date-input-${index}`;
            output += `
                  <div class="result-item">
                    <div class="d-flex h4">${index + 1}. ${client.beneficiary} (Client ID: ${client.client_id})</div>
                    <div class="d-flex">
                       <div class="mx-2" style="width:14%;"><b>UPID</b>: ${client.upid}</div> | <div class="mx-2" style="width:13%;">INSURANCE: ${client.insurance}</div>| <div  style="width:14%;" class="mx-2">NIDA: ${client.nida}</div>| <div class="mx-2" style="width:10%;">AGE: ${client.age}</div> | <div style="width:7%;" class="mx-2">SEX: ${client.sex}</div>
                      <div class="mx-2"><input class="form-control" type="date" id="${inputId}" value="${today}" /></div>
                      <div class="">
                      <button class="btn btn-info" onclick="goToHome('${client.client_id}', '${client.beneficiary}', '${client.nida}', '${client.upid}', '${inputId}')">
                        OK
                      </button>
                      </div>
                    </div>
                  </div>`;
          });

          // Pagination
          
          paginationOutput += `<button onclick="prevPage()">Previous</button>`;
          paginationOutput += `<span> Page ${page} </span>`;
          paginationOutput += `<button onclick="nextPage()">Next</button>`;
        } else {
          output = `<p>No results found</p>
                    <button onclick="goToInsurance()" style="padding: 10px; margin-top: 10px; cursor: pointer;">Go to Insurance</button>`;
        }

        $("#results").html(output);
        $("#pagination").html(paginationOutput);
        currentPage = page;
      },
      error: function (xhr, status, error) {
        console.error("AJAX Error:", error);
      },
    });
  } else {
    $("#results").html("");
    $("#pagination").html("");
  }
}

function prevPage() {
  if (currentPage > 1) {
    fetchResults($("#search").val(), currentPage - 1);
  }
}

function nextPage() {
  fetchResults($("#search").val(), currentPage + 1);
}

$("#search").on("keyup", function () {
  fetchResults($(this).val(), 1);
});

document
  .getElementById("insuranceForm")
  .addEventListener("submit", function (e) {
    e.preventDefault();
    const selectedLink = document.getElementById("insuranceDropdown").value;
    if (selectedLink) {
      this.action = selectedLink;
      // alert(this.action);
      this.method = "POST";
      this.submit();
    } else {
      alert("Please select an insurance option.");
    }
  });

searchInput.addEventListener("input", function () {
  const searchValue = this.value.toLowerCase();

  // Loop through each row in the table body
  const rows = tableBody.getElementsByTagName("tr");
  for (let i = 0; i < rows.length; i++) {
    const row = rows[i];
    const cells = row.getElementsByTagName("td");

    // Check if any cell in the row contains the search value
    let found = false;
    for (let j = 0; j < cells.length; j++) {
      const cellValue = cells[j].textContent.toLowerCase();
      if (cellValue.includes(searchValue)) {
        found = true;
        break;
      }
    }

    // Show or hide the row based on search result
    if (found) {
      row.style.display = "";
    } else {
      row.style.display = "none";
    }
  }
});

function handleDocumentTypeChange() {
  const documentType = document.getElementById("documentType").value;
  const documentNumberContainer = document.getElementById(
    "documentNumberContainer"
  );
  const documentNumberInput = document.getElementById("documentNumber");

  if (documentType === "TEMPID") {
    // Hide the input and set its value to 0
    documentNumberContainer.style.display = "none";
    documentNumberInput.value = "0";
  } else {
    // Show the input and clear its value
    documentNumberContainer.style.display = "block";
    documentNumberInput.value = "";
  }
}

function validateForm() {
  const documentType = document.getElementById("documentType").value;
  const documentNumberInput = document.getElementById("documentNumber");

  // Skip validation if 'No Document' is selected
  if (documentType === "TEMPID") {
    return true;
  }

  // Ensure document number is 16 characters
  if (documentNumberInput.value.length !== 16) {
    alert("Document Number must be exactly 16 characters.");
    return false;
  }

  return true;
}

// Fetch suggestions as the user types in the document number field
function fetchSuggestions(query) {
  const suggestionsList = document.getElementById("suggestionsList");
  suggestionsList.innerHTML = "";
  suggestionsList.style.display = "none";

  if (query.length < 3) return; // Fetch suggestions only after 3 characters

  fetch(`?action=fetch_suggestions&q=${encodeURIComponent(query)}`)
    .then((response) => response.json())
    .then((data) => {
      if (data.length > 0) {
        suggestionsList.style.display = "block";
        data.forEach((item) => {
          const li = document.createElement("li");
          li.className = "list-group-item list-group-item-action";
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
    })
    .catch((err) => console.error("Error fetching suggestions:", err));
}

// Set the selected suggestion in the Document Number field
function selectSuggestion(nida) {
  document.getElementById("documentNumber").value = nida;
  document.getElementById("suggestionsList").style.display = "none";
}
