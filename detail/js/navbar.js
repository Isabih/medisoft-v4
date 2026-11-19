/* ---- presentation helpers (care/worklist.php's own esc()/codeLine()) ----
   Patient names come from the register, which does not sanitise them, so
   everything interpolated into the rows below goes through hzBlEsc(). */
var HZ_BL_DASH = '<span class="hz-wl-none">&ndash;</span>';
function hzBlEsc(t) {
  return String(t === null || t === undefined ? "" : t).replace(/[&<>"']/g, function (c) {
    return { "&": "&amp;", "<": "&lt;", ">": "&gt;", '"': "&quot;", "'": "&#39;" }[c];
  });
}
function hzBlCodeLine(code, upid) {
  return '<span class="hz-wl-code">Code ' + hzBlEsc(code) + "</span>" + (upid ? " · " + hzBlEsc(upid) : "");
}

function showSearchPatient() {
  const popup = document.getElementById("searchPatient");
  if (popup) {
    popup.style.display = "block"; // Show the modal
  } else {
    alert("Search popup is not found. Please check your modal setup.");
  }
}

function closeSearchPatient() {
  const popup = document.getElementById("searchPatient");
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
        base_url +"../app/api/get_services.php"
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
    if (query.length > 0) {
      $.ajax({
        url: base_url +"../app/api/search_patients.php",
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

              // presentation: care/worklist.php's patient row (.hz-wl-r / .hz-wl-p)
              output += `<tr class="hz-wl-r">
                <td class="hz-wl-p"><b>${hzBlEsc(client.beneficiary)}</b>
                  <em>${hzBlCodeLine(client.patient_id, client.upid)}${client.sex ? " · " + hzBlEsc(client.sex) : ""}</em></td>
                <td class="hz-bl-nida">${client.nida ? hzBlEsc(client.nida) : HZ_BL_DASH}</td>
                <td><input type='date' class='form-control visit-date' value='${today}'></td>
                <td>
                  <select class='form-control service' data-id='${hzBlEsc(client.service)}'>
                    ${serviceOptions}
                  </select>
                </td>
                <td class="hz-wl-go"><a href='#' class='hz-btn hz-btn-sm hz-btn-primary go-btn-search' data-id='${hzBlEsc(client.patient_id)}'>Go</a></td>
              </tr>`;
            });
          } else {
            output =
              '<tr><td colspan="5" class="hz-wl-msg">No Search results found</td></tr>';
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
        '<tr><td colspan="5" class="hz-wl-msg">Start typing to search...</td></tr>'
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
      url: base_url +"../app/api/add_service.php",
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


function getQueryParam(name) {
  const urlParams = new URLSearchParams(window.location.search);
  return urlParams.get(name);
}

// 🔍 Helper: get URL parameter
function getUrlParam(name) {
  const urlParams = new URLSearchParams(window.location.search);
  return urlParams.get(name);
}

/* Search Patients also closes the way care/worklist.php's dialogs do: Escape,
   or a click on the backdrop - through the same close function as the x button. */
document.addEventListener("keydown", function (e) {
  if (e.key !== "Escape") return;
  // A Bootstrap dialog open on top (the client signature of
  // app/views/manage_reception.php) takes this Escape itself - closing the
  // popup underneath too would drop both layers. Same check as
  // reception/js/reception-modals.js.
  if ((e.target && e.target.closest && e.target.closest(".modal")) ||
      document.body.classList.contains("modal-open") ||
      document.querySelector(".modal.show")) return;
  closeSearchPatient();
});
document.addEventListener("click", function (e) {
  if (e.target.id === "searchPatient") closeSearchPatient();
});
