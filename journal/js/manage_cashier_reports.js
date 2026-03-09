$(document).ready(function () {
  // ===== TOP TOTALS SECTION =====

  const today = getLocalDate();

  $("#fromDate").val(today);
  $("#toDate").val(today);

  loadReport(today, today);

  // ✅ ADD THIS LINE
  loadPeriods();

  $("#filterBtn").click(function () {
    const from = $("#fromDate").val();
    const to = $("#toDate").val();

    if (!from || !to) {
      alert("Please select date range");
      return;
    }

    loadReport(from, to);
  });

  // ===== INCOME DETAILS SECTION =====

  $("#detailsFromDate").val(today);
  $("#detailsToDate").val(today);

  $("#detailsFilterBtn").click(function () {
    const from = $("#detailsFromDate").val();
    const to = $("#detailsToDate").val();

    if (!from || !to) {
      alert("Please select date range");
      return;
    }

    $("#detailsSelectedRange").text(`Details from ${from} to ${to}`);

    const detailsUrl = buildDetailsUrl(from, to);

    $("#viewDetailsBtn").attr("href", detailsUrl);

    $("#detailsActionArea").fadeIn();
  });

  // ===== LOAD MONTHS =====
  function loadPeriods() {
    $.ajax({
      url: API_PAID_ITEM_REPORT_URL,
      type: "GET",
      data: { action: "periods" },
      dataType: "json",
      success: function (response) {
        console.log("PERIOD RESPONSE:", response);
        const select = $("#periodSelect");
        select.empty();

        if (!response.ok) {
          select.append(`<option value="">Error loading months</option>`);
          return;
        }

        select.append(`<option value="">-- Select Month --</option>`);

        response.data.forEach((period) => {
          const formatted = formatPeriod(period);

          select.append(`
            <option value="${period}">
              ${formatted}
            </option>
          `);
        });
      },
      error: function () {
        $("#periodSelect").html(`<option value="">Failed to load</option>`);
      },
    });
  }
});

// ===== LOAD TOTALS =====

function loadReport(from, to) {
  $.ajax({
    url: API_PAID_ITEM_REPORT_URL,
    type: "GET",
    data: { p1: from, p2: to },
    dataType: "json",
    success: function (response) {
      if (!response.ok) {
        alert(response.message);
        return;
      }

      const data = response.data;

      const totalCaisse = parseFloat(data.total_en_caisse || 0);
      const totalDebt = parseFloat(data.total_debt || 0);
      const musaTotal = parseFloat(data.musa_total || 0);
      const totalItems = parseInt(data.total_items || 0);
      const globalTotal = totalCaisse + totalDebt;

      $("#totalCaisse").text(formatMoney(totalCaisse));
      $("#totalDebt").text(formatMoney(totalDebt));
      $("#globalTotal").text(formatMoney(globalTotal));
      $("#totalItems").text(totalItems);
      $("#printDistrict").text(data.address.district + " DISTRICT");
      $("#printHc").text(data.address.hc + " HC");
      $("#printRange").text(`From ${from} To ${to}`);

      // ✅ pass totals into the renderer
      renderIncomeDetails(data.rows || [], musaTotal, totalCaisse);
    },
  });
}

function renderIncomeDetails(rows, musaTotal, totalEnCaisse) {
  let html = "";

  if (!rows.length) {
    html = `
      <tr>
        <td colspan="4" class="text-center">
          No data found
        </td>
      </tr>`;
  } else {
    rows.forEach((row, index) => {
      html += `
        <tr>
          <td>${index + 1}</td>
          <td>${row.item_name}</td>
          <td class="text-center">${row.quantity}</td>
          <td class="text-end fw-bold">
            ${formatMoney(row.total)}
          </td>
        </tr>`;
    });

    // MUSA TOTAL row
    html += `
<tr class="table-success">
  <td colspan="3" class="text-end fw-bold">
    MUSA TOTAL
  </td>
  <td class="text-end fw-bold">
    ${formatMoney(musaTotal)}
  </td>
</tr>
`;

    // GLOBAL TOTAL row
    html += `
<tr class="table-primary">
  <td colspan="3" class="text-end fw-bold">
    TOTAL EN CAISSE
  </td>
  <td class="text-end fw-bold">
    ${formatMoney(totalEnCaisse)}
  </td>
</tr>
`;
  }

  $("#incomeDetailsTable").html(html);
}

// ===== BUILD EXTERNAL PAGE URL =====

function buildDetailsUrl(from, to) {
  const basePath =
    window.location.origin +
    "/hie/medisoft/app/views/journal/income_details.php";

  return `${basePath}?p1=${from}&p2=${to}`;
}

// ===== HELPERS =====

function formatMoney(amount) {
  return new Intl.NumberFormat().format(amount) + " RWF";
}

function formatPeriod(period) {
  const date = new Date(period + "-01");

  return date.toLocaleDateString("en-US", {
    month: "long",
    year: "numeric",
  });
}

function getLocalDate() {
  const now = new Date();
  now.setMinutes(now.getMinutes() - now.getTimezoneOffset());
  return now.toISOString().split("T")[0];
}
function printIncomeDetails() {
  window.print();
}
/* ===== START OF ANALYSIS ===== */

let patientsCache = [];
let currentDate = "";
let totalLoss = 0;

$(document).ready(function () {
  const today = new Date().toISOString().split("T")[0];

  $("#analysisDate").val(today);

  loadAnalysis(today);

  $("#loadBtn").click(function () {
    const date = $("#analysisDate").val();
    loadAnalysis(date);
  });

  $("#searchInput").on("keyup", function () {
    filterPatients($(this).val());
  });
});

function loadAnalysis(date) {
  currentDate = date;
  totalLoss = 0;

  $.ajax({
    url: ANALYSIS_REPORT_URL,
    type: "GET",
    data: { d: date },
    dataType: "json",

    success: function (res) {
      if (!res.ok) {
        alert(res.message);
        return;
      }

      patientsCache = res.data.patients || [];

      renderPatients(patientsCache);
    },

    error: function () {
      alert("Failed to load analysis data");
    },
  });
}

function renderPatients(patients) {
  let html = "";

  if (!patients.length) {
    html = `
        <tr>
        <td colspan="7" class="text-center">
        No patients found
        </td>
        </tr>`;
  } else {
    let index = 1;

    patients.forEach((p) => {
      const due = parseFloat(p.total_to_pay || 0);

      totalLoss += due;

      const canClear =
        USER_ACC === "accountant" ||
        USER_TITU === "titulaire" ||
        USER_ADM === "admin";

      html += `

        <tr>

        <td>${index++}</td>

        <td>${p.patient_id}</td>

        <td>${p.beneficiary}</td>

        <td>${p.insurance ?? "-"}</td>

        <td id="items-${p.patient_id}">
        <span class="text-muted">Loading...</span>
        </td>

        <td class="text-end fw-bold">
        ${formatMoney(due)}
        </td>

<td>
${
  canClear
    ? `
<form action="details.php" method="post" target="_blank">
<input type="hidden" name="code" value="${p.patient_id}">
<input type="hidden" name="date" value="${p.date}">
<input type="hidden" name="loss" value="1">
<button class="btn btn-info btn-sm">
CLEAR
</button>
</form>
`
    : ""
}
</td>

</tr>

`;
    });
  }

  $("#analysisTable").html(html);

  $("#lossTotal").text(formatMoney(totalLoss));

  patients.forEach((p) => {
    loadPatientItems(p.patient_id);
  });
}

function loadPatientItems(patientId) {
  $.ajax({
    url: ANALYSIS_REPORT_URL,
    type: "GET",
    data: {
      d: currentDate,
      patient_id: patientId,
    },
    dataType: "json",

    success: function (res) {
      if (!res.ok) return;

      const rows = res.data.orders_resolved || [];
      const due = parseFloat(res.data.total_to_pay || 0);

      let itemsHtml = "";

      if (rows.length === 0 || due === 0) {
        itemsHtml = `
<span class="text-success">
<b>Insurance covered (no extra payment)</b>
</span>`;
      } else {
        // ✅ NOW count loss correctly
        totalLoss += due;
        $("#lossTotal").text(formatMoney(totalLoss));

        rows.forEach((r) => {
          const label = r.label ?? r.item ?? "Unknown item";

          itemsHtml += `
<div>
- ${label}
(${r.quantity}x${r.unityp})
=${formatMoney(r.total)}
(<span class="text-primary">${(r.user_fullname || "").toUpperCase()}</span>)
</div>`;
        });
      }

      $("#items-" + patientId).html(itemsHtml);
    },
  });
}

function filterPatients(keyword) {
  keyword = keyword.toLowerCase();

  const filtered = patientsCache.filter((p) =>
    (p.beneficiary || "").toLowerCase().includes(keyword),
  );

  renderPatients(filtered);
}

function formatMoney(amount) {
  return new Intl.NumberFormat().format(amount) + " RWF";
}
