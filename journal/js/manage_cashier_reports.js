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
      const globalTotal = musaTotal + totalDebt;

      $("#totalCaisse").text(formatMoney(musaTotal));
      $("#totalDebt").text(formatMoney(totalDebt));
      $("#globalTotal").text(formatMoney(globalTotal));
      $("#totalItems").text(totalItems);
      $("#printDistrict").text(data.address.district + " DISTRICT");
      $("#printHc").text(data.address.hc + " HC");
      $("#printRange").text(`From ${from} To ${to}`);

      // ✅ pass totals into the renderer
      renderIncomeDetails(data.rows || [], musaTotal, musaTotal);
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
    //     html += `
    // <tr class="table-success">
    //   <td colspan="3" class="text-end fw-bold">
    //     MUSA TOTAL
    //   </td>
    //   <td class="text-end fw-bold">
    //     ${formatMoney(musaTotal)}
    //   </td>
    // </tr>
    // `;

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
  // Derive the app root from the current page's own path (this file is
  // always loaded from a page under ".../journal/") instead of hardcoding
  // the install directory, so it still works after the app is moved.
  const journalMarker = "/journal/";
  const path = window.location.pathname;
  const markerIndex = path.indexOf(journalMarker);
  const appRoot = markerIndex !== -1 ? path.substring(0, markerIndex) : "";

  const basePath =
    window.location.origin +
    appRoot +
    "/app/views/journal/income_details.php";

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
let totalLoss = 0;
let currentKeyword = "";

$(document).ready(function () {
  const today = new Date().toISOString().split("T")[0];
  $("#analysisDate").val(today);

  loadAnalysis(today);

  $("#loadBtn").click(function () {
    loadAnalysis($("#analysisDate").val());
  });

  $("#searchInput").on("keyup", function () {
    currentKeyword = $(this).val().toLowerCase();
    filterPatients(currentKeyword);
  });
});

function loadAnalysis(date) {
  $("#analysisDateLabel").text(date);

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
  });
}

function renderPatients(patients) {
  let html = "";
  totalLoss = 0;

  if (!patients.length) {
    html = `
    <tr>
    <td colspan="8" class="text-center">
    No patients found
    </td>
    </tr>`;
  } else {
    let index = 1;

    patients.forEach((p) => {
      const due = parseFloat(p.total_to_pay || 0);

      if (due > 0) totalLoss += due;

      const canClear =
        USER_ACC === "accountant" ||
        USER_TITU === "titulaire" ||
        USER_ADM === "admin";

      const beneficiary = highlightText(p.beneficiary, currentKeyword);
      const patientId = highlightText(String(p.patient_id), currentKeyword);

      let itemsHtml = "";
      let usersSet = new Set();

      if (p.message) {
        itemsHtml = `
  <span class="bg-success">
  ${p.message}
  </span>`;
      } else {
        p.items.forEach((line) => {
          // extract user from "(MEDISOFT ADMIN)"
          const userMatch = line.match(/\(([^)]+)\)$/);
          const user = userMatch ? userMatch[1] : "";

          if (user) usersSet.add(user);

          // remove user from item text
          let itemText = line.replace(/\s*\([^)]+\)$/, "");

          itemsHtml += `<div>${itemText}</div>`;
        });
      }

      const userHtml = [...usersSet].map((u) => `<div>${u}</div>`).join("");

      html += `
<tr>

<td>${index++}</td>

<td>${patientId}</td>

<td>${beneficiary}</td>

<td>${p.insurance ?? "-"}</td>

<td>${itemsHtml}</td>

<td>${userHtml}</td>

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
  console.log(USER_ACC, USER_TITU, USER_ADM);
}

function filterPatients(keyword) {
  const filtered = patientsCache.filter((p) => {
    const name = (p.beneficiary || "").toLowerCase();
    const code = String(p.patient_id || "");

    return name.includes(keyword) || code.includes(keyword);
  });

  renderPatients(filtered);
}

function highlightText(text, keyword) {
  if (!keyword) return text;

  const regex = new RegExp(`(${keyword})`, "gi");

  return text.replace(regex, `<span class="bg-warning">$1</span>`);
}

function formatMoney(amount) {
  return new Intl.NumberFormat().format(amount) + " RWF";
}
/* ===== END OF ANALYSIS ===== */
/* ===== START OF INVOICE FINDER ===== */
let currentPage = 1;

/* ===============================
   LOAD RECEIPTS BY DATE
================================*/
function loadReceipts(page = 1) {
  currentPage = page;

  const date = document.getElementById("receiptDate").value;

  fetch(`${INVOICE_FINDER_URL}?action=list&date=${date}&page=${page}`)
    .then((res) => res.json())
    .then((data) => {
      const tbody = document.getElementById("receiptsBody");
      tbody.innerHTML = "";

      if (!data.data || data.data.length === 0) {
        tbody.innerHTML = `<tr><td colspan="8" class="text-center">No receipts found</td></tr>`;
        return;
      }

      data.data.forEach((r, index) => {
        tbody.innerHTML += `
        <tr>
            <td>${(page - 1) * data.limit + index + 1}</td>
            <td>${r.names ?? ""}</td>
            <td>${r.patient_id ?? ""}</td>
            <td>${r.receipt_id ?? ""}</td>
            <td>${r.insurance ?? ""}</td>
            <td>${r.items ?? ""}</td>
            <td>${r.total ?? ""}</td>
            <td>${r.receipt_date ?? ""}</td>
            <td>${r.user_id ?? ""}</td>
        </tr>`;
      });

      renderPagination(data.total, data.limit, page);
    })
    .catch((err) => {
      console.error("Error loading receipts:", err);
    });
}

/* ===============================
   FIND RECEIPT BY NUMBER
================================*/
function findReceipt() {
  const receipt = document.getElementById("receiptSearch").value.trim();
  if (!receipt) return;

  fetch(`${INVOICE_FINDER_URL}?action=find&receipt=${receipt}`)
    .then((res) => res.json())
    .then((data) => {
      const tbody = document.getElementById("receiptSearchResult");
      const headerDiv = document.getElementById("receiptHeader");
      const actionsDiv = document.getElementById("receiptActions");

      tbody.innerHTML = "";
      actionsDiv.innerHTML = "";

      if (!data || data.error) {
        headerDiv.innerHTML = "";
        tbody.innerHTML = `<tr><td colspan="5" class="text-center">Receipt not found</td></tr>`;
        return;
      }

      const header = data.header;
      const rows = data.items.rows;

      headerDiv.innerHTML = `
        Name: ${header.beneficiary ?? ""} |
        Client: ${header.patient_id ?? ""} |
        Date: ${header.receipt_date ?? ""} |
        Receipt#: ${header.receipt_id ?? ""}
      `;

      let i = 1;
      let total = 0;

      rows.forEach((r) => {
        if (!r.desc) return;

        const line = r.qty * r.unit;

        tbody.innerHTML += `
          <tr>
            <td>${i++}</td>
            <td>${r.desc}</td>
            <td>${r.qty}</td>
            <td>${r.unit}</td>
            <td>${line}</td>
          </tr>
        `;

        total += line;
      });

      tbody.innerHTML += `
        <tr class="table-light">
          <td colspan="4"><strong>Total</strong></td>
          <td><strong>${total}</strong></td>
        </tr>
      `;

      actionsDiv.innerHTML = `
        <button class="btn btn-primary btn-sm me-2"
          onclick="printReceipt(${header.receipt_id},'${header.patient_id}','${header.beneficiary}')">
          Print
        </button>

        <button class="btn btn-warning btn-sm me-2"
          onclick="showDebtForm(${header.receipt_id},${header.patient_id},${total})">
          Register Debt
        </button>

        <button class="btn btn-danger btn-sm"
          onclick="showCancelForm(${header.receipt_id},${total})">
          Cancel
        </button>
      `;
    })
    .catch((err) => {
      console.error("Error finding receipt:", err);
    });
  const form = document.getElementById("debtForm");

  form.addEventListener("submit", function (e) {
    e.preventDefault(); // stop page reload

    const formData = new FormData(form);

    fetch(`${INVOICE_FINDER_URL}?action=registerDebt`, {
      method: "POST",
      body: formData,
    })
      .then((res) => res.json())
      .then((data) => {
        if (data.success) {
          alert(data.message);
          document.getElementById("receiptForms").innerHTML = "";
          findReceipt(); // reload receipt view
        } else {
          alert(data.message || "Error saving debt");
        }
      })
      .catch((err) => {
        console.error(err);
      });
  });
}
function printReceipt(receipt, client_id, cname) {
  const url = `receipt_copy.php?receipt=${receipt}&client_id=${client_id}&cname=${encodeURIComponent(cname)}`;

  window.open(url, "receiptPrint", "width=800,height=700,scrollbars=yes");
}

function showDebtForm(receipt, client, total) {
  fetch(`${INVOICE_FINDER_URL}?action=getClientInfo&client_id=${client}`)
    .then((r) => r.json())
    .then((data) => {
      const container = document.getElementById("receiptForms");

      container.innerHTML = `
<form id="debtForm">

<table class="table table-borderless">

<tr>
<td>No.ID</td>
<td>
  <input type="text" name="nid" value="${data.nida ?? ""}" class="form-control" readonly>
  <input type="hidden" name="receipt" value="${receipt}">
  <input type="hidden" name="client_id" value="${client}">
</td>
</tr>

<tr>
<td>Tel</td>
<td>
  <input type="text" name="tel" value="${data.tel ?? ""}" class="form-control" readonly>
</td>
</tr>

<tr>
<td>District</td>
<td>
  <input type="text" name="district" value="${data.district ?? ""}" class="form-control" readonly>
</td>
</tr>

<tr>
<td>Secteur</td>
<td>
  <input type="text" name="sec" value="${data.sector ?? ""}" class="form-control" readonly>
</td>
</tr>

<tr>
<td>Cellule</td>
<td>
  <input type="text" name="cell" value="${data.cell ?? ""}" class="form-control" readonly>
</td>
</tr>

<tr>
<td>Village</td>
<td>
  <input type="text" name="village" value="${data.village ?? ""}" class="form-control" readonly>
</td>
</tr>

<tr>
<td>Montant total à payer</td>
<td>
  <input type="text" name="amount" id="amount" value="${total}" class="form-control" readonly>
</td>
</tr>

<tr>
<td>Montant disponible</td>
<td>
  <input type="number" name="dispo" id="dispo" required class="form-control">
  <div id="dispo-error" style="color:red;display:none;font-size:13px;">
    Montant disponible ne peut pas être supérieur au montant total.
  </div>
</td>
</tr>

<tr>
<td>Date</td>
<td>
  <input type="date" name="date" value="${new Date().toISOString().slice(0, 10)}" class="form-control">
</td>
</tr>

<tr>
<td>Date de payement</td>
<td>
  <input type="date" name="pdate" value="${new Date().toISOString().slice(0, 10)}" class="form-control">
</td>
</tr>

<tr>
<td></td>
<td>
  <button type="submit" class="btn btn-primary">Enregistrer</button>
</td>
</tr>

</table>

</form>
`;

      /* Attach submit handler */

      const form = document.getElementById("debtForm");

      form.addEventListener("submit", function (e) {
        e.preventDefault(); // stop page reload

        const totalAmount = parseFloat(document.getElementById("amount").value);
        const dispoAmount = parseFloat(document.getElementById("dispo").value);

        if (dispoAmount > totalAmount) {
          document.getElementById("dispo-error").style.display = "block";
          return;
        }

        const formData = new FormData(form);

        fetch(`${INVOICE_FINDER_URL}?action=registerDebt`, {
          method: "POST",
          body: formData,
        })
          .then((res) => res.json())
          .then((data) => {
            if (data.success) {
              alert(data.message || "Debt registered successfully");

              document.getElementById("receiptForms").innerHTML = "";

              findReceipt(); // reload receipt
            } else {
              alert(data.message || "Error saving debt");
            }
          })
          .catch((err) => {
            console.error("Debt save error:", err);
          });
      });
    });
}
function showCancelForm(receipt, total) {
  const container = document.getElementById("receiptForms");

  container.innerHTML = `
 <form id="cancelForm">

 <strong>REASON TO CANCEL (#${receipt}, Amount: ${total})</strong>
 <hr>

 <textarea name="why" class="form-control mb-2" required></textarea>

 <button class="btn btn-danger">Cancel Receipt</button>

 </form>

 `;
  const form = document.getElementById("cancelForm");

  if (form) {
    form.addEventListener("submit", function (e) {
      e.preventDefault();
      cancelReceipt();
    });
  }

  document.getElementById("cancelForm").onsubmit = function (e) {
    e.preventDefault();

    const why = this.why.value;

    fetch(`${INVOICE_FINDER_URL}?action=cancel`, {
      method: "POST",
      headers: { "Content-Type": "application/json" },
      body: JSON.stringify({ receipt, why }),
    })
      .then((r) => r.json())
      .then((d) => {
        alert(d.message || "Receipt canceled");
        findReceipt();
      });
  };
}

/* ===============================
   PAGINATION
================================*/
function renderPagination(total, limit, page) {
  const container = document.getElementById("pagination");
  if (!container) return;

  const pages = Math.ceil(total / limit);
  container.innerHTML = "";

  if (pages <= 1) return;

  for (let i = 1; i <= pages; i++) {
    container.innerHTML += `
      <button class="btn btn-sm ${
        i === page ? "btn-primary" : "btn-outline-primary"
      } me-1"
      onclick="loadReceipts(${i})">
      ${i}
      </button>
    `;
  }
}
/* ===============================
   END OF INVOICE FINDER
================================*/
/* ===============================
   DEBT PATIENTS ANALYSIS
================================*/
function loadDebts() {
  const tbody = document.getElementById("debtsBody");

  if (!tbody) {
    console.error("debtsBody element not found");
    return;
  }

  fetch(`${DEBTS_API_URL}?action=list`)
    .then((res) => res.json())
    .then((data) => {
      console.log("Debts API:", data);

      tbody.innerHTML = "";

      if (!data.success || !data.data || !data.data.length) {
        tbody.innerHTML = `
        <tr>
          <td colspan="15" class="text-center">No debts found</td>
        </tr>
        `;
        return;
      }

      data.data.forEach((row, index) => {
        const cname = (row.beneficiary || "").replace(/'/g, "\\'");

        tbody.innerHTML += `
<tr>

<td>${index + 1}</td>
<td>${row.client_id}</td>
<td>${row.beneficiary}</td>
<td>${row.nid ?? ""}</td>
<td>${row.tel ?? ""}</td>
<td>${row.district ?? ""}</td>
<td>${row.sector ?? ""}</td>
<td>${row.cell ?? ""}</td>
<td>${row.village ?? ""}</td>

<td>${Number(row.total).toLocaleString()}</td>
<td>${Number(row.paid).toLocaleString()}</td>

<td style="background:black;color:white;text-align:right;padding-right:10px;font-weight:bold">
${Number(row.reste).toLocaleString()}
</td>

<td>${row.pdate ?? ""}</td>

<td>
<input
type="number"
class="form-control form-control-sm"
id="pay_${row.dette_id}"
placeholder="amount"
max="${row.reste}"
min="1"
/>
</td>

<td>
<button 
class="btn btn-success btn-sm"
onclick="payDebt(${row.dette_id},${row.client_id},${row.receipt_id},'${cname}',${row.reste},${row.paid})">
Pay
</button>
</td>

</tr>
`;
      });
    })
    .catch((err) => {
      console.error("Error loading debts:", err);
    });
}

function payDebt(dette_id, client_id, receipt_id, cname, reste, paid) {
  const input = document.getElementById(`pay_${dette_id}`);

  if (!input) {
    console.error("Payment input not found");
    return;
  }

  const pay = parseFloat(input.value || 0);

  if (!pay || pay <= 0) {
    alert("Enter a valid payment amount");
    input.focus();
    return;
  }

  if (pay > reste) {
    alert("Payment cannot exceed remaining debt");
    input.focus();
    return;
  }

  if (!confirm(`Confirm payment of ${pay} RWF for ${cname}?`)) {
    return;
  }

  fetch(`${DEBTS_API_URL}?action=pay`, {
    method: "POST",
    headers: {
      "Content-Type": "application/json",
    },
    body: JSON.stringify({
      dette_id: dette_id,
      client_id: client_id,
      cname: cname,
      reste: reste,
      paid: paid,
      pay: pay,
    }),
  })
    .then((res) => res.json())
    .then((data) => {
      if (!data.success) {
        alert(data.message || "Payment failed");
        return;
      }

      alert("Payment registered successfully");

      // reload table
      loadDebts();
    })
    .catch((err) => {
      console.error("Payment error:", err);
      alert("Error processing payment");
    });
}

// auto load debts when page opens
document.addEventListener("DOMContentLoaded", function () {
  if (typeof loadDebts === "function") {
    loadDebts();
  }
});
/* ===============================
   AUTO LOAD TODAY RECEIPTS
================================*/
document.addEventListener("DOMContentLoaded", () => {
  loadReceipts();
});
