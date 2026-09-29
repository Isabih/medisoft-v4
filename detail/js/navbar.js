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
      url: base_url +"../app/api/payment_status.php",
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

// View Payment Status Modal

$("#viewStatusBtn").on("click", function () {
  const selectedDate = getUrlParam("date") || new Date().toISOString().split("T")[0];
  $("#selected-date-label").text(selectedDate);
  hzBlStatus.loading();

  $.ajax({
    url: base_url +"../app/api/payment_status.php",
    method: "GET",
    data: { date: selectedDate },
    dataType: "json",
    success: function (response) {
      let paid = 0;
      let unpaid = 0;
      const list = [];

      // Add the search input (care/worklist.php's .hz-wl-search, same id as before)
      let searchInput = `
        <div class="hz-wl-searchwrap" id="hzBlStatusSearchWrap">
          <svg class="hz-wl-searchico" viewBox="0 0 20 20" aria-hidden="true"><circle cx="8.8" cy="8.8" r="5.4"/><path d="m12.8 12.8 4 4"/></svg>
          <input type="search" id="searchInput" class="hz-wl-search" autocomplete="off" spellcheck="false" placeholder="Search client...">
          <button type="button" class="hz-wl-clear" id="hzBlStatusClear" hidden aria-label="Clear search">&times;</button>
        </div>
      `;
      $("#search-container").html(searchInput); // You need a <div id="search-container"></div> in your modal

      if (Array.isArray(response)) {
        response.forEach((client, index) => {
          const isPaid = client.payment_status === "Paid";

          if (isPaid) paid++;
          else unpaid++;

          const servedAt = new Date(client.token_start).toLocaleTimeString([], {
            hour: "2-digit",
            minute: "2-digit",
            hour12: false,
          });

          list.push({ n: index + 1, client: client, isPaid: isPaid, servedAt: servedAt });
        });
      }

      // rows, summary chips, caption and pager: see hzBlStatus below
      hzBlStatus.load(list, paid, unpaid, selectedDate, Array.isArray(response));

      // Add live search functionality
      $("#searchInput").on("input", function () {
        hzBlStatus.search($(this).val());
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


/* ---- Payment status list, drawn as care/worklist.php's worklist ----------
   Presentation only. The rows are exactly what the #viewStatusBtn handler
   above fetched and counted (same Paid / Not Paid split, same "#", same
   served-at value, same Go link + hidden .visit-date); this only decides how
   they look: OPD's status chips (.hz-wl-fg), patient cell (.hz-wl-p),
   badges, search matching and pager (.hz-wl-foot), all client-side. */
var hzBlStatus = (function () {
  var st = { rows: [], paid: 0, unpaid: 0, ok: true, date: "", filter: "all", q: "", terms: [], page: 1, per: 10 };
  var ICO = {
    all: "M3.5 5.5h13M3.5 10h13M3.5 14.5h13",
    unpaid: "M10 3.2a6.8 6.8 0 1 0 0 13.6 6.8 6.8 0 0 0 0-13.6ZM10 6.4V10l2.4 1.6",
    paid: "M17.2 9.3V10a7.2 7.2 0 1 1-4.3-6.6M17.4 4.6 10 12l-2.2-2.2",
  };
  function $id(id) { return document.getElementById(id); }
  function ico(k) {
    return '<svg class="hz-wl-ico" viewBox="0 0 20 20" aria-hidden="true"><path d="' + ICO[k] + '"/></svg>';
  }
  /* same matching as the OPD worklist: accent-stripped, every word must appear */
  function norm(t) {
    return String(t == null ? "" : t).toLowerCase().normalize("NFD").replace(/[̀-ͯ]/g, "");
  }
  function many(n) { return n === 1 ? "patient" : "patients"; }

  function match(r) {
    if (st.filter === "paid" && !r.isPaid) return false;
    if (st.filter === "unpaid" && r.isPaid) return false;
    if (st.terms.length) {
      var c = r.client;
      var hay = norm([r.n, c.client_id, c.beneficiary, c.upid, c.insurance, c.service, r.servedAt].join(" "));
      for (var i = 0; i < st.terms.length; i++) if (hay.indexOf(st.terms[i]) === -1) return false;
    }
    return true;
  }

  function drawBar() {
    var bar = $id("payment-summary");
    if (!bar) return;
    if (!st.ok) { bar.innerHTML = ""; return; }
    var items = [
      { v: "all", label: "All", n: st.rows.length },
      { v: "unpaid", label: "Not Paid", n: st.unpaid, tone: st.unpaid > 0 ? "danger" : "" },
      { v: "paid", label: "Paid", n: st.paid },
    ];
    bar.innerHTML = '<div class="hz-wl-fg" data-g="status">' + items.map(function (it) {
      return '<button type="button" data-v="' + it.v + '"' + (st.filter === it.v ? ' class="is-on"' : "") + ">" +
        ico(it.v) + "<span>" + it.label + "</span><b" + (it.tone ? ' class="is-' + it.tone + '"' : "") + ">" + it.n + "</b></button>";
    }).join("") + "</div>";
  }

  function row(r) {
    var c = r.client;
    var served = r.servedAt && r.servedAt !== "Invalid Date" ? '<span class="hz-wl-wait">' + hzBlEsc(r.servedAt) + "</span>" : HZ_BL_DASH;
    var badge = r.isPaid
      ? '<span class="hz-badge hz-badge-success">Paid</span>'
      : '<span class="hz-badge hz-badge-danger">Not Paid</span>';
    return '<tr class="hz-wl-r">' +
      '<td class="hz-wl-tok"><span class="hz-wl-qn">' + r.n + "</span></td>" +
      '<td class="hz-wl-p"><b>' + hzBlEsc(c.beneficiary) + "</b><em>" + hzBlCodeLine(c.client_id, c.upid) + "</em></td>" +
      "<td>" + (c.insurance ? hzBlEsc(c.insurance) : HZ_BL_DASH) + "</td>" +
      "<td>" + (c.service ? hzBlEsc(c.service) : HZ_BL_DASH) + "</td>" +
      '<td class="hz-wl-waitc">' + served + "</td>" +
      "<td>" + badge + "</td>" +
      '<td class="hz-wl-go"><input type="hidden" class="visit-date" value="' + hzBlEsc(st.date) + '">' +
      '<a href="#" class="hz-btn hz-btn-sm hz-btn-primary go-btn-complete" data-id="' + hzBlEsc(c.client_id) + '">Go</a></td>' +
      "</tr>";
  }

  function drawPager(total, from, to, pages) {
    var foot = $id("hzBlStatusFoot");
    foot.hidden = false;
    var manyPages = pages > 1 && st.per !== 0;
    var btn = function (p, label, dis, on) {
      return '<button type="button" class="hz-wl-pg' + (on ? " is-on" : "") + '" data-p="' + p + '"' + (dis ? " disabled" : "") + ">" + label + "</button>";
    };
    var nums = "";
    if (manyPages) {
      var last = 0;
      for (var i = 1; i <= pages; i++) {
        if (!(i === 1 || i === pages || Math.abs(i - st.page) <= 1)) continue;
        if (last && i - last > 1) nums += '<span class="hz-wl-gap">…</span>';
        nums += btn(i, i, false, i === st.page);
        last = i;
      }
    }
    foot.innerHTML =
      '<div class="hz-wl-showing">Showing <b>' + from + "–" + to + "</b> of <b>" + total + "</b></div>" +
      '<div class="hz-wl-pages">' + (manyPages
        ? btn(st.page - 1, "← Prev", st.page <= 1, false) + nums + btn(st.page + 1, "Next →", st.page >= pages, false)
        : "") + "</div>" +
      '<label class="hz-wl-per">Rows <select id="hzBlStatusPer">' +
      [10, 25, 50, 100].map(function (n) { return '<option value="' + n + '"' + (st.per === n ? " selected" : "") + ">" + n + "</option>"; }).join("") +
      '<option value="0"' + (st.per === 0 ? " selected" : "") + ">All</option></select></label>";
  }

  function draw() {
    drawBar();
    var body = $id("payment-status-body"), foot = $id("hzBlStatusFoot"), cap = $id("hzBlStatusCaption");
    var meta = $id("hzBlStatusMeta");
    if (meta) meta.textContent = st.ok ? " · " + (st.rows.length ? st.rows.length + " " + many(st.rows.length) : "no patients") : "";
    var all = st.rows.filter(match), total = all.length;
    cap.innerHTML = !st.ok ? "" : total === st.rows.length
      ? "<b>" + total + "</b> " + many(total)
      : "<b>" + total + "</b> of " + st.rows.length + " shown";
    var empty = !st.ok ? "No data found"
      : !st.rows.length ? "No patients were queued on this date."
      : !total ? (st.q ? "Nothing in this list matches “" + hzBlEsc(st.q) + "”." : "Nothing matches this filter.")
      : "";
    if (empty) {
      foot.hidden = true; foot.innerHTML = "";
      body.innerHTML = '<tr><td colspan="7" class="hz-wl-msg">' + empty + "</td></tr>";
      return;
    }
    var pages = st.per === 0 ? 1 : Math.max(1, Math.ceil(total / st.per));
    st.page = Math.min(Math.max(1, st.page), pages);
    var start = st.per === 0 ? 0 : (st.page - 1) * st.per;
    var shown = st.per === 0 ? all : all.slice(start, start + st.per);
    body.innerHTML = shown.map(row).join("");
    drawPager(total, start + 1, start + shown.length, pages);
  }

  function loading() {
    var body = $id("payment-status-body");
    if (!body) return;
    body.innerHTML = '<tr><td colspan="7" class="hz-wl-msg">Loading the list&hellip;</td></tr>';
    $id("payment-summary").innerHTML = "";
    $id("hzBlStatusCaption").textContent = "Loading…";
    $id("hzBlStatusFoot").hidden = true;
  }

  function load(rows, paid, unpaid, date, ok) {
    st.rows = rows; st.paid = paid; st.unpaid = unpaid; st.date = date; st.ok = ok;
    st.filter = "all"; st.q = ""; st.terms = []; st.page = 1;
    draw();
  }

  function search(raw) {
    st.q = String(raw || "").trim();
    st.terms = norm(st.q).split(/\s+/).filter(Boolean);
    st.page = 1;
    var clear = $id("hzBlStatusClear"), wrap = $id("hzBlStatusSearchWrap");
    if (clear) clear.hidden = !st.q;
    if (wrap) wrap.classList.toggle("is-live", !!st.q);
    draw();
  }

  document.addEventListener("click", function (e) {
    var dlg = $id("patientNotcomplete");
    if (!dlg || !dlg.contains(e.target)) return;
    var chip = e.target.closest("#payment-summary button[data-v]");
    if (chip) { st.filter = chip.dataset.v; st.page = 1; draw(); return; }
    var pg = e.target.closest("#hzBlStatusFoot .hz-wl-pg");
    if (pg && !pg.disabled) { st.page = parseInt(pg.dataset.p, 10) || 1; draw(); return; }
    if (e.target.closest("#hzBlStatusClear")) {
      var inp = $id("searchInput");
      inp.value = ""; search(""); inp.focus();
    }
  });
  document.addEventListener("change", function (e) {
    if (e.target.id !== "hzBlStatusPer") return;
    st.per = parseInt(e.target.value, 10);
    st.page = 1;
    draw();
  });

  return { load: load, loading: loading, search: search };
})();

/* Both dialogs also close the way care/worklist.php's do: Escape, or a click
   on the backdrop - through the same close functions as the x button. */
document.addEventListener("keydown", function (e) {
  if (e.key !== "Escape") return;
  closeSearchPatient();
  closePatientNotcomplete();
});
document.addEventListener("click", function (e) {
  if (e.target.id === "searchPatient") closeSearchPatient();
  else if (e.target.id === "patientNotcomplete") closePatientNotcomplete();
});
