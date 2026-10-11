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
$(document).ready(function () {
  $("#search").on("keyup", function () {
    let query = $(this).val();
    if (query.length > 1) {
      $.ajax({
        url: base_url + "../app/api/search_patients.php",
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
                <td>${client.patient_id}</td>
                <td>${client.beneficiary}</td>
                <td>${client.upid}</td>
                <td>${client.nida}</td>
                <td>${client.age}</td>
                <td>${client.sex}</td>
                <td><input type='date' class='form-control visit-date' value='${today}'></td>
                <td><a href='#' class='btn btn-primary go-btn-search' data-id='${client.patient_id}'>Go</a></td>
              </tr>`;
            });
          } else {
            output =
              '<tr><td colspan="5" class="text-center">No Search results found</td></tr>';
          }
          $("#results-search").html(output);
        },
        error: function (xhr, status, error) {
          console.error("AJAX Error:", error);
          alert("Error: " + error + "\\nResponse: " + xhr.responseText);
        },
      });
    } else {
      $("#results-search").html(
        '<tr><td colspan="5" class="text-center">Start typing to search...</td></tr>'
      );
    }
  });

  // Delegate event to dynamically created "Go" buttons
  $(document).on("click", ".go-btn-search", function (e) {
    e.preventDefault();
    let client_id = $(this).data("id");
    let date = $(this).closest("tr").find(".visit-date").val(); // Get selected date
    let serviceId = getQueryParam("service"); // Get the service ID from the URL

    // Only open the patient's OPD record directly if they already have a
    // completed vitals record for the selected date - otherwise send them
    // to triage first, same as before this check existed. If the check
    // itself fails (network/server error), fail safe to triage rather than
    // risk opening OPD for a patient with no vitals on file.
    $.ajax({
      url: base_url + "../app/api/vitals/check_patient_vitals.php",
      method: "GET",
      data: { client_id: client_id, date: date },
      dataType: "json",
      success: function (response) {
        if (response && response.ok && response.hasVitals) {
          window.location.href = `opd-adult.php?service=${serviceId}&client_id=${client_id}&date=${date}`;
        } else {
          window.location.href = `../vitals/triage-consult.php?service=${serviceId}&client_id=${client_id}&date=${date}`;
        }
      },
      error: function () {
        window.location.href = `../vitals/triage-consult.php?service=${serviceId}&client_id=${client_id}&date=${date}`;
      },
    });
  });
});

// search patient that are not complete
function showPatientNotcompletes() {
  let serviceId = getQueryParam("service"); // Get the service ID from the URL
  let query = $(this).val();
  let date = getQueryParam("date"); // Ensure we have the correct service ID

  if (!serviceId) {
    alert("No service ID found in the URL.");
    return;
  }

  $("#patientNotcomplete").modal("show"); // Open the popup
  loadClientList(serviceId, date, query);
}

function getQueryParam(name) {
  const urlParams = new URLSearchParams(window.location.search);
  return urlParams.get(name);
}

$(document).ready(function () {
  $("#popupTrigger").on("click", function () {
    // When popup button is clicked
    let serviceId = getQueryParam("service"); // Fetch fresh service ID
    let date = getQueryParam("date"); // Ensure we have the correct service ID

    if (serviceId) {
      loadClientList(serviceId, date, ""); // Load patients on popup open
    }
  });

  $("#searchNotcomplete").on("keyup", function () {
    let query = $(this).val();
    let serviceId = getQueryParam("service"); // Ensure we have the correct service ID
    let date = getQueryParam("date"); // Ensure we have the correct service ID
    if (query.length > 0 && serviceId) {
      // alert(query  + "-- " + serviceId + "--" + date);
      loadClientList(serviceId, date, query);
    }
  });

  function loadClientList(serviceId, date, searchQuery) {
    let today = new Date().toISOString().split("T")[0];

    $.ajax({
      url: base_url + "../app/api/search_patients_complete.php",
      method: "GET",
      data: { service: serviceId, date: date, search: searchQuery },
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
              <td>${client.age}</td>
              <td>${client.sex}</td>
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
      window.location.href = `../vitals/triage-consult.php?service=${serviceId}&client_id=${client_id}&date=${date}`;
    } else {
      alert("Service ID missing! Cannot proceed.");
    }
  });
});

// search patient lab result
function showPatientLabresults() {
  let serviceId = getQueryParam("service"); // Get the service ID from the URL

  if (!serviceId) {
    alert("No service ID found in the URL.");
    return;
  }

  $("#patientLabresult").modal("show"); // Open the popup
  loadClientList(serviceId, ""); // Load all clients for the service
}

function getQueryParam(name) {
  const urlParams = new URLSearchParams(window.location.search);
  return urlParams.get(name);
}

$(document).ready(function () {
  $("#popupLaboTrigger").on("click", function () {
    // When popup button is clicked
    let serviceId = getQueryParam("service"); // Get the service ID from the URL

    if (serviceId) {
      loadClientList(serviceId, ""); // Load patients on popup open
    }
  });

  // FIXED: was bound to "#patientLabresult" (the modal's outer <div>), which
  // never receives keyup and has no .val() - so typing in the search box did
  // nothing. The actual input is "#searchLabresult" (see sections/navbar.php),
  // same pattern already used correctly by the Not Completed modal's
  // "#searchNotcomplete" handler above.
  $("#searchLabresult").on("keyup", function () {
    let query = $(this).val();
    let serviceId = getQueryParam("service"); // Ensure we have the correct service ID
    if (query.length > 0 && serviceId) {
      loadClientList(serviceId, query);
    }
  });

  function loadClientList(serviceId, searchQuery) {
    let today = new Date().toISOString().split("T")[0];

    $.ajax({
      url: base_url + "../app/api/search_patients_lab_results.php",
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
              <td>${client.age}</td>
              <td>${client.sex}</td>
              <td><input type='date' class='form-control visit-date' value='${today}'></td>
              <td><a href='#' class='btn btn-primary go-btn-lab' data-id='${client.client_id}'>Go</a></td>
            </tr>`;
          });
        } else {
          output =
            '<tr><td colspan="7" class="text-center">No results found</td></tr>';
        }
        $("#results-lab").html(output);
      },
      error: function (xhr, status, error) {
        console.error("AJAX Error:", error);
        alert("Error: " + error + "\nResponse: " + xhr.responseText);
      },
    });
  }

  $(document).on("click", ".go-btn-lab", function (e) {
    e.preventDefault();
    let client_id = $(this).data("id");
    let date = $(this).closest("tr").find(".visit-date").val();
    let serviceId = getQueryParam("service"); // Get latest service ID
    if (serviceId) {
      window.location.href = `../vitals/triage-consult.php?service=${serviceId}&client_id=${client_id}&date=${date}`;
    } else {
      alert("Service ID missing! Cannot proceed.");
    }
  });
});

/* =================================================================
 * ADDED: NEW LAB RESULT NOTIFICATION
 * Polls app/api/opd/lab_results_count.php for this service/date every
 * LAB_POLL_INTERVAL_MS. When the count goes up since the last check, a
 * small message pops up next to the Lab Results button for
 * LAB_POPUP_DURATION_MS (1 minute), then fades out on its own. The
 * button's badge is kept in sync with the polled count either way.
 * ================================================================= */
(function () {
  const LAB_POLL_INTERVAL_MS = 30000; // check twice a minute
  const LAB_POPUP_DURATION_MS = 60000; // popup stays visible for 1 minute

  const labButton = document.getElementById("popupLaboTrigger");
  const labBadge = document.getElementById("labResultsBadge");
  if (!labButton || !labBadge) return; // not on a page with this button

  let lastCount = parseInt(labBadge.textContent.trim(), 10);
  if (isNaN(lastCount)) lastCount = 0;

  let popupEl = null;
  let popupTimer = null;

  function showNewResultPopup(newCount, previousCount) {
    // Replace any popup already showing so its fade-out timer doesn't
    // cut the new one short.
    if (popupEl) {
      popupEl.remove();
      clearTimeout(popupTimer);
    }

    const diff = newCount - previousCount;
    const message =
      diff === 1
        ? "1 new lab result is ready"
        : `${diff} new lab results are ready`;

    popupEl = document.createElement("div");
    popupEl.textContent = "🔬 " + message;
    popupEl.style.cssText = `
      position: fixed;
      z-index: 2000;
      background-color: #198754;
      color: #fff;
      padding: 10px 16px;
      border-radius: 8px;
      font-weight: bold;
      box-shadow: 0 4px 12px rgba(0,0,0,0.25);
      transition: opacity 0.4s ease;
      opacity: 0;
    `;
    document.body.appendChild(popupEl);

    // Anchor it just under the Lab Results button.
    const rect = labButton.getBoundingClientRect();
    popupEl.style.top = rect.bottom + 8 + "px";
    popupEl.style.left = rect.left + "px";

    requestAnimationFrame(() => {
      popupEl.style.opacity = "1";
    });

    popupTimer = setTimeout(() => {
      if (!popupEl) return;
      popupEl.style.opacity = "0";
      setTimeout(() => {
        if (popupEl) {
          popupEl.remove();
          popupEl = null;
        }
      }, 400);
    }, LAB_POPUP_DURATION_MS);
  }

  function pollLabResultsCount() {
    const serviceId = getQueryParam("service");
    const date = getQueryParam("date");
    if (!serviceId) return;

    $.ajax({
      url: base_url + "../app/api/opd/lab_results_count.php",
      method: "GET",
      data: { service: serviceId, date: date },
      dataType: "json",
    })
      .done(function (response) {
        if (!response || response.status !== "success") return;
        const newCount = parseInt(response.count, 10) || 0;

        labBadge.textContent = newCount;

        if (newCount > lastCount) {
          showNewResultPopup(newCount, lastCount);
        }
        lastCount = newCount;
      })
      .fail(function (xhr, status, error) {
        console.error("Lab results poll failed:", error);
      });
  }

  setInterval(pollLabResultsCount, LAB_POLL_INTERVAL_MS);
})();
