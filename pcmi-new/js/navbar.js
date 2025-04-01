function showSearchPatient() {
  const popup = document.getElementById("searchPatient");
  if (popup) {
    popup.style.display = "block"; // Show the modal
  } else {
    alert("Search popup is not found. Please check your modal setup.");
  }
}

function showPatientNotcomplete() {
  const popup = document.getElementById("patientNotcomplete");
  if (popup) {
    popup.style.display = "block"; // Show the modal
  } else {
    alert("Not complete popup is not found. Please check your modal setup.");
  }
}

function showPatientLabresult() {
  const popup = document.getElementById("patientLabresult");
  if (popup) {
    popup.style.display = "block"; // Show the modal
  } else {
    alert("Lab result popup is not found. Please check your modal setup.");
  }
}

function closeSearchPatient() {
  const popup = document.getElementById("searchPatient");
  if (popup) {
    popup.style.display = "none"; // Hide the modal
  }
}
function closePatientNotcomplete() {
  const popup = document.getElementById("patientNotcomplete");
  if (popup) {
    popup.style.display = "none"; // Hide the modal
  }
}
function closePatientLabresult() {
  const popup = document.getElementById("patientLabresult");
  if (popup) {
    popup.style.display = "none"; // Hide the modal
  }
}
// serching patient to be seen
$(document).ready(function() {
  $('#search').on('keyup', function() {
    let query = $(this).val();
    if (query.length > 1) {
      $.ajax({
        url: 'http://localhost/medisoft/app/api/search_patients.php',
        method: 'GET',
        data: { search: query },
        dataType: "json",
        success: function (response) {
          console.log("Response received:", response);
          let output = "";

          if (response && response.status === "success") {
            response.data.forEach((client) => {
              let today = new Date().toISOString().split("T")[0];
              output += `<tr>
                <td>${client.client_id}</td>
                <td>${client.beneficiary}</td>
                <td>${client.upid}</td>
                <td>${client.nida}</td>
                <td>${client.sex}</td>
                <td><input type='date' class='form-control visit-date' value='${today}'></td>
                <td><a href='#' class='btn btn-primary go-btn-search' data-id='${client.client_id}'>Go</a></td>
              </tr>`;
            });
          } else {
            output = '<tr><td colspan="5" class="text-center">No Search results found</td></tr>';
          }
          $('#results-search').html(output);
        },
        error: function (xhr, status, error) {
          console.error("AJAX Error:", error);
          alert("Error: " + error + "\\nResponse: " + xhr.responseText);
        },
      });
    } else {
      $('#results-search').html('<tr><td colspan="5" class="text-center">Start typing to search...</td></tr>');
    }
  });

  // Delegate event to dynamically created "Go" buttons
  $(document).on('click', '.go-btn-search', function(e) {
    e.preventDefault();
    let client_id = $(this).data("id");
    let date = $(this).closest("tr").find(".visit-date").val(); // Get selected date
    window.location.href = `opd-adult.php?service=1&client_id=${client_id}&date=${date}`;
  });
});

// search patient that are not complete
function showPatientNotcomplete() {
  let serviceId = getQueryParam("service"); // Get the service ID from the URL

  if (!serviceId) {
    alert("No service ID found in the URL.");
    return;
  }

  $("#patientPopup").modal("show"); // Open the popup
  loadClientList(serviceId, ""); // Load all clients for the service
}

function getQueryParam(name) {
  const urlParams = new URLSearchParams(window.location.search);
  return urlParams.get(name);
}

$(document).ready(function () {
  $("#popupTrigger").on("click", function () {
    // When popup button is clicked
    let serviceId = getQueryParam("service"); // Fetch fresh service ID

    if (serviceId) {
      loadClientList(serviceId, ""); // Load patients on popup open
    }
  });

  $("#searchNotcomplete").on("keyup", function () {
    let query = $(this).val();
    let serviceId = getQueryParam("service"); // Ensure we have the correct service ID
    if (query.length > 0 && serviceId) {
      loadClientList(serviceId, query);
    }
  });

  function loadClientList(serviceId, searchQuery) {
    let today = new Date().toISOString().split("T")[0];

    $.ajax({
      url: "http://localhost/medisoft/app/api/search_patients_complete.php",
      method: "GET",
      data: { service: serviceId, search: searchQuery },
      dataType: "json",
      success: function (response) {
        let output = "";

        if (response && response.status === "success") {
          response.data.forEach((client) => {
            output += `<tr>
              <td>${client.client_id}</td>
              <td>${client.beneficiary}</td>
              <td>${client.upid}</td>
              <td>${client.nida}</td>
              <td>${client.sex}</td>
              <td><input type='date' class='form-control visit-date' value='${today}'></td>
              <td><a href='#' class='btn btn-primary go-btn' data-id='${client.client_id}'>Go</a></td>
            </tr>`;
          });
        } else {
          output =
            '<tr><td colspan="7" class="text-center">No results found</td></tr>';
        }
        $("#results").html(output);
      },
      error: function (xhr, status, error) {
        console.error("AJAX Error:", error);
        alert("Error: " + error + "\nResponse: " + xhr.responseText);
      },
    });
  }

  $(document).on("click", ".go-btn", function (e) {
    e.preventDefault();
    let client_id = $(this).data("id");
    let date = $(this).closest("tr").find(".visit-date").val();
    let serviceId = getQueryParam("service"); // Get latest service ID
    if (serviceId) {
      window.location.href = `opd-adult.php?service=${serviceId}&client_id=${client_id}&date=${date}`;
    } else {
      alert("Service ID missing! Cannot proceed.");
    }
  });
});

// search patient lab result
$(document).ready(function () {
  $("#searchLabresult").on("keyup", function () {
    let query = $(this).val();
    if (query.length > 1) {
      $.ajax({
        url: "http://localhost/medisoft/app/api/search_patients.php",
        method: "GET",
        data: { search: query },
        dataType: "json",
        success: function (response) {
          console.log("Response received:", response);
          let output = "";

          if (response && response.status === "success") {
            response.data.forEach((client) => {
              let today = new Date().toISOString().split("T")[0];
              output += `<tr>
                <td>${client.client_id}</td>
                <td>${client.beneficiary}</td>
                <td>${client.upid}</td>
                <td>${client.nida}</td>
                <td>${client.sex}</td>
                <td><input type='date' class='form-control visit-date' value='${today}'></td>
                <td><a href='#' class='btn btn-primary go-btn' data-id='${client.client_id}'>Go</a></td>
              </tr>`;
            });
          } else {
            output =
              '<tr><td colspan="5" class="text-center">No results found</td></tr>';
          }
          $("#results").html(output);
        },
        error: function (xhr, status, error) {
          console.error("AJAX Error:", error);
          alert("Error: " + error + "\\nResponse: " + xhr.responseText);
        },
      });
    } else {
      $("#results").html(
        '<tr><td colspan="5" class="text-center">Start typing to search...</td></tr>'
      );
    }
  });

  // Delegate event to dynamically created "Go" buttons
  $(document).on("click", ".go-btn", function (e) {
    e.preventDefault();
    let client_id = $(this).data("id");
    let date = $(this).closest("tr").find(".visit-date").val(); // Get selected date
    window.location.href = `opd-adult.php?service=1&client_id=${client_id}&date=${date}`;
  });
});

// search patient that are not complete
function showPatientNotcompletes() {
  let serviceId = getQueryParam('service'); // Get the service ID from the URL

  if (!serviceId) {
    alert("No service ID found in the URL.");
    return;
  }

  $('#patientNotcomplete').modal('show'); // Open the popup
  loadClientList(serviceId, ''); // Load all clients for the service
}

function getQueryParam(name) {
  const urlParams = new URLSearchParams(window.location.search);
  return urlParams.get(name);
}

$(document).ready(function() {
  $('#popupTrigger').on('click', function() { // When popup button is clicked
    let serviceId = getQueryParam('service'); // Fetch fresh service ID

    if (serviceId) {
      loadClientList(serviceId, ''); // Load patients on popup open
    }
  });

  $('#searchNotcomplete').on('keyup', function() {
    let query = $(this).val();
    let serviceId = getQueryParam('service'); // Ensure we have the correct service ID
    if (query.length > 0 && serviceId) {
      loadClientList(serviceId, query);
    }
  });

  function loadClientList(serviceId, searchQuery) {
    let today = new Date().toISOString().split('T')[0];

    $.ajax({
      url: 'http://localhost/medisoft/app/api/search_patients_complete.php',
      method: 'GET',
      data: { service: serviceId, search: searchQuery },
      dataType: 'json',
      success: function(response) {
        let output = '';

        if (response && response.status === 'success') {
          response.data.forEach(client => {
            output += `<tr>
              <td>${client.client_id}</td>
              <td>${client.beneficiary}</td>
              <td>${client.upid}</td>
              <td>${client.nida}</td>
              <td>${client.sex}</td>
              <td><input type='date' class='form-control visit-date' value='${today}'></td>
              <td><a href='#' class='btn btn-primary go-btn-complete' data-id='${client.client_id}'>Go</a></td>
            </tr>`;
          });
        } else {
          output = '<tr><td colspan="7" class="text-center">No results found</td></tr>';
        }
        $('#results-complete').html(output);
      },
      error: function(xhr, status, error) {
        console.error("AJAX Error:", error);
        alert("Error: " + error + "\nResponse: " + xhr.responseText);
      }
    });
  }

  $(document).on('click', '.go-btn-complete', function(e) {
    e.preventDefault();
    let client_id = $(this).data('id');
    let date = $(this).closest('tr').find('.visit-date').val();
    let serviceId = getQueryParam('service'); // Get latest service ID
    if (serviceId) {
      window.location.href = `opd-adult.php?service=${serviceId}&client_id=${client_id}&date=${date}`;
    } else {
      alert("Service ID missing! Cannot proceed.");
    }
  });
});



// search patient lab result
function showPatientLabresults() {
  let serviceId = 16; // Get the service ID from the URL

  if (!serviceId) {
    alert("No service ID found in the URL.");
    return;
  }

  $('#patientLabresult').modal('show'); // Open the popup
  loadClientList(serviceId, ''); // Load all clients for the service
}

function getQueryParam(name) {
  const urlParams = new URLSearchParams(window.location.search);
  return urlParams.get(name);
}

$(document).ready(function() {
  $('#popupLaboTrigger').on('click', function() { // When popup button is clicked
    let serviceId = 16; // Fetch fresh service ID

    if (serviceId) {
      loadClientList(serviceId, ''); // Load patients on popup open
    }
  });

  $('#patientLabresult').on('keyup', function() {
    let query = $(this).val();
    let serviceId = getQueryParam('service'); // Ensure we have the correct service ID
    if (query.length > 0 && serviceId) {
      loadClientList(serviceId, query);
    }
  });

  function loadClientList(serviceId, searchQuery) {
    let today = new Date().toISOString().split('T')[0];

    $.ajax({
      url: 'http://localhost/medisoft/app/api/search_patients_lab_results.php',
      method: 'GET',
      data: { service: serviceId, search: searchQuery },
      dataType: 'json',
      success: function(response) {
        let output = '';

        if (response && response.status === 'success') {
          response.data.forEach(client => {
            output += `<tr>
              <td>${client.client_id}</td>
              <td>${client.beneficiary}</td>
              <td>${client.upid}</td>
              <td>${client.nida}</td>
              <td>${client.sex}</td>
              <td><input type='date' class='form-control visit-date' value='${today}'></td>
              <td><a href='#' class='btn btn-primary go-btn-lab' data-id='${client.client_id}'>Go</a></td>
            </tr>`;
          });
        } else {
          output = '<tr><td colspan="7" class="text-center">No results found</td></tr>';
        }
        $('#results-lab').html(output);
      },
      error: function(xhr, status, error) {
        console.error("AJAX Error:", error);
        alert("Error: " + error + "\nResponse: " + xhr.responseText);
      }
    });
  }

  $(document).on('click', '.go-btn-lab', function(e) {
    e.preventDefault();
    let client_id = $(this).data('id');
    let date = $(this).closest('tr').find('.visit-date').val();
    let serviceId = getQueryParam('service'); // Get latest service ID
    if (serviceId) {
      window.location.href = `opd-adult.php?service=${serviceId}&client_id=${client_id}&date=${date}`;
    } else {
      alert("Service ID missing! Cannot proceed.");
    }
  });
});
