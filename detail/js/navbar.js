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

// serching patient to be seen
$(document).ready(function () {
  let servicesList = [];

  // ✅ Fetch services and store in servicesList
  async function fetchServices() {
    try {
      const response = await fetch(
        "http://localhost/hie/medisoft/app/api/get_services.php"
      );
      const data = await response.json();
      if (data.status === "success") {
        servicesList = data.data;
        console.log("Services loaded:", servicesList);
      } else {
        console.error("Failed to fetch services:", data.message);
      }
    } catch (error) {
      console.error("Error fetching services:", error);
    }
  }

  // Call it on page load
  fetchServices();

  // ✅ Search patients
  $("#search").on("keyup", function () {
    let query = $(this).val();
    if (query.length > 1) {
      $.ajax({
        url: "http://localhost/hie/medisoft/app/api/search_patients.php",
        method: "GET",
        data: { search: query },
        dataType: "json",
        success: function (response) {
          console.log("Response received:", response);
          let output = "";

          if (response && response.status === "success") {
            response.data.forEach((client) => {
              let today = new Date().toISOString().split("T")[0];

              // ✅ Dynamically build service options
              let serviceOptions = "<option value=''>Select Service</option>";
              servicesList.forEach((service) => {
                serviceOptions += `<option value='${service.id}'>${service.service}</option>`;
              });

              output += `<tr>
                <td>${client.patient_id}</td>
                <td>${client.beneficiary}</td>
                <td>${client.upid}</td>
                <td>${client.nida}</td>
                <td>${client.sex}</td>
                <td><input type='date' class='form-control visit-date' value='${today}'></td>
                <td>
                  <select class='form-control service' data-id='${client.service}'>
                    ${serviceOptions}
                  </select>
                </td>
                <td><a href='#' class='btn btn-primary go-btn-search' data-id='${client.patient_id}'>Go</a></td>
              </tr>`;
            });
          } else {
            output =
              '<tr><td colspan="8" class="text-center">No Search results found</td></tr>';
          }

          $("#results-search").html(output);
        },
        error: function (xhr, status, error) {
          console.error("AJAX Error:", error);
          alert("Error: " + error + "\nResponse: " + xhr.responseText);
        },
      });
    } else {
      $("#results-search").html(
        '<tr><td colspan="8" class="text-center">Start typing to search...</td></tr>'
      );
    }
  });

  // ✅ Handle Go button click (combined)
  $(document).on("click", ".go-btn-search", function (e) {
    e.preventDefault();

    let row = $(this).closest("tr");
    let client_id = $(this).data("id");
    let service_id = row.find(".service").val();
    let date = row.find(".visit-date").val();

    if (!service_id) {
      alert("Please select a valid service.");
      return;
    }

    // Add service via API
    $.ajax({
      url: "http://localhost/hie/medisoft/app/api/add_service.php",
      type: "POST",
      data: {
        client_id: client_id,
        service_id: service_id,
        date: date,
      },
      success: function (response) {
        let data = JSON.parse(response);
        if (data.status === "success") {
          if (data.status === "exists") {
            alert("Service already exists!");
          } else {
            if (data.service_id) {
              window.location.href = `details.php?client_id=${client_id}&service=${data.service_id}&date=${date}`;
            } else {
              alert("Service ID missing in response!");
            }
          }
        } else {
          alert("Failed to add service: " + data.message);
        }
      },
      error: function () {
        alert("Error connecting to the server.");
      },
    });
  });
});

// search patient that are not complete
function showPatientNotcompletes() {
  let serviceId = getQueryParam("service"); // Get the service ID from the URL

  if (!serviceId) {
    alert("No service ID found in the URL.");
    return;
  }

  $("#patientNotcomplete").modal("show"); // Open the popup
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
      url: "http://localhost/hie/medisoft/app/api/payment_status.php",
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
              <td>
              <span class="badge bg-success text-light p-2 rounded">
                <font size=+1>💰</font> Paid
              </span>
              </td>
              <td>
              <span class="badge bg-light border border-danger text-danger p-2 rounded">
                <font color=salmon size=+1>⏰ 05:34</font>
              </span>
              </td>
              <td><input type='date' class='form-control visit-date' value='${today}'></td>
              <td><a href='#' class='btn btn-primary go-btn-complete' data-id='${client.client_id}'>Go</a></td>
            </tr>`;
          });
        } else {
          output =
            '<tr><td colspan="7" class="text-center">No results found</td></tr>';
        }
        $("#results-complete").html(output);
      },
      error: function (xhr, status, error) {
        console.error("AJAX Error:", error);
        alert("Error: " + error + "\nResponse: " + xhr.responseText);
      },
    });
  }

  $(document).on("click", ".go-btn-complete", function (e) {
    e.preventDefault();
    let client_id = $(this).data("id");
    let date = $(this).closest("tr").find(".visit-date").val();
    let serviceId = getQueryParam("service"); // Get latest service ID
    if (serviceId) {
      window.location.href = `details.php?service=${serviceId}&client_id=${client_id}&date=${date}`;
    } else {
      alert("Service ID missing! Cannot proceed.");
    }
  });
});


function getQueryParam(name) {
  const urlParams = new URLSearchParams(window.location.search);
  return urlParams.get(name);
}

// 🔍 Helper: get URL parameter
function getUrlParam(name) {
  const urlParams = new URLSearchParams(window.location.search);
  return urlParams.get(name);
}

// 🧠 On click of button, load data and open modal
// $("#viewStatusBtn").on("click", function () {
//   const selectedDate = getUrlParam("date") || new Date().toISOString().split("T")[0];
//   $("#selected-date-label").text(selectedDate);

//   $.ajax({
//     url: "http://localhost/hie/medisoft/app/api/payment_status.php",
//     method: "GET",
//     data: { date: selectedDate },
//     dataType: "json",
//     success: function (response) {
//       let paid = 0;
//       let unpaid = 0;
//       let rows = "";

//       if (Array.isArray(response)) {
//         response.forEach((client, index) => {
//           const isPaid = client.payment_status === "Paid";
//           const badge = isPaid
//             ? "<span class='badge bg-success'>Paid</span>"
//             : "<span class='badge bg-danger'>Not Paid</span>";

//           if (isPaid) paid++;
//           else unpaid++;

//           const servedAt = new Date(client.token_start).toLocaleTimeString([], {
//             hour: "2-digit",
//             minute: "2-digit",
//             hour12: false,
//           });

//           rows += `<tr>
//             <td>${index + 1}</td>
//             <td>${client.client_id}</td>
//             <td>${client.beneficiary}</td>
//             <td>${client.upid}</td>
//             <td>${client.token}</td>
//             <td>${servedAt}</td>
//             <td>${badge}</td><input type='hidden' class='form-control visit-date' value='${selectedDate}'>
//             <td><a href='#' class='btn btn-primary go-btn-complete' data-id='${client.client_id}'>Go</a></td>

//           </tr>`;
//         });
//       } else {
//         rows = `<tr><td colspan="6" class="text-center text-muted">No data found</td></tr>`;
//       }

//       $("#payment-status-body").html(rows);
//       $("#payment-summary").html(
//         `<span class="badge bg-success me-2">Paid: ${paid}</span>
//          <span class="badge bg-danger">Not Paid: ${unpaid}</span>`
//       );

//       // Show modal
//       const modal = new bootstrap.Modal(document.getElementById("paymentStatusModal"));
//       modal.show();
//     },
//     error: function (xhr, status, error) {
//       alert("Failed to load payment status.\n" + xhr.responseText);
//     },
//   });

//   $(document).on("click", ".go-btn-complete", function (e) {
//     e.preventDefault();
//     let client_id = $(this).data("id");
//     let date = $(this).closest("tr").find(".visit-date").val();
//     let serviceId = getQueryParam("service"); // Get latest service ID
//     if (serviceId) {
//       window.location.href = `details.php?service=${serviceId}&client_id=${client_id}&date=${date}`;
//     } else {
//       alert("Service ID missing! Cannot proceed.");
//     }
//   });
// });

$("#viewStatusBtn").on("click", function () {
  const selectedDate = getUrlParam("date") || new Date().toISOString().split("T")[0];
  $("#selected-date-label").text(selectedDate);

  $.ajax({
    url: "http://localhost/hie/medisoft/app/api/payment_status.php",
    method: "GET",
    data: { date: selectedDate },
    dataType: "json",
    success: function (response) {
      let paid = 0;
      let unpaid = 0;
      let rows = "";

      // Add the search input
      let searchInput = `
        <input type="text" id="searchInput" class="form-control mb-3" placeholder="Search client...">
      `;
      $("#search-container").html(searchInput); // You need a <div id="search-container"></div> in your modal

      if (Array.isArray(response)) {
        response.forEach((client, index) => {
          const isPaid = client.payment_status === "Paid";
          const badge = isPaid
            ? "<span class='badge bg-success p-2 text-white'>Paid</span>"
            : "<span class='badge bg-danger p-2 text-white'>Not Paid</span>";

          if (isPaid) paid++;
          else unpaid++;

          const servedAt = new Date(client.token_start).toLocaleTimeString([], {
            hour: "2-digit",
            minute: "2-digit",
            hour12: false,
          });

          rows += `
            <tr>
              <td>${index + 1}</td>
              <td>${client.client_id}</td>
              <td>${client.beneficiary}</td>
              <td>${client.upid}</td>
              <td>${client.insurance}</td>
              <td>${client.service}</td>
              <td>${servedAt}</td>
              <td>${badge}</td><input type='hidden' class='form-control visit-date' value='${selectedDate}'>
              <td><a href='#' class='btn btn-info go-btn-complete' data-id='${client.client_id}'>Go</a></td>
            </tr>
          `;
        });
      } else {
        rows = `
          <tr>
            <td colspan="9" class="text-center text-muted">No data found</td>
          </tr>
        `;
      }

      $("#payment-status-body").html(rows);
      $("#payment-summary").html(`
        <span class="badge bg-success me-2 p-2 text-white">Paid: <font size=+1>${paid}</font></span>
        <span class="badge bg-danger p-2 text-white">Not Paid: <font size=+1>${unpaid}</font></span>
      `);

      // Add live search functionality
      $("#searchInput").on("keyup", function () {
        const value = $(this).val().toLowerCase();
        $("#payment-status-body tr").filter(function () {
          $(this).toggle($(this).text().toLowerCase().indexOf(value) > -1);
        });
      });

      // Show modal
      const modal = new bootstrap.Modal(document.getElementById("paymentStatusModal"));
      modal.show();
    },
    error: function (xhr, status, error) {
      alert("Failed to load payment status.\n" + xhr.responseText);
    },
  });

  // Event delegation for the Go button
  $(document).off("click", ".go-btn-complete").on("click", ".go-btn-complete", function (e) {
    e.preventDefault();
    let client_id = $(this).data("id");
    let date = $(this).closest("tr").find(".visit-date").val();
    let serviceId = getQueryParam("service");

    if (serviceId) {
      window.location.href = `details.php?service=${serviceId}&client_id=${client_id}&date=${date}`;
    } else {
      alert("Service ID missing! Cannot proceed.");
    }
  });
});

