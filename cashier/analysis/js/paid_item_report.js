$(document).ready(function () {
  // Get today's date in YYYY-MM-DD format
  const today = new Date().toISOString().split("T")[0];

  // Prefill inputs
  $("#fromDate").val(today);
  $("#toDate").val(today);

  // Load today's report automatically
  loadReport(today, today);

  // Filter button click
  $("#filterBtn").click(function () {
    const from = $("#fromDate").val();
    const to = $("#toDate").val();

    if (!from || !to) {
      alert("Please select date range");
      return;
    }

    loadReport(from, to);
  });
});

function loadReport(from, to) {
  $("#selectedRange").text(`Report from ${from} to ${to}`);

  $.ajax({
    url: API_PAID_ITEM_REPORT_URL,
    type: "GET",
    data: { p1: from, p2: to },
    dataType: "json",
    success: function (response) {
      if (!response.ok) {
        alert(response.message || "Error loading data");
        return;
      }

      const data = response.data;

      renderSummary(data);
      renderTable(data.rows || []);
    },
    error: function () {
      alert("Error loading report");
    },
  });
}

function renderSummary(data) {
  const totalCaisse = parseFloat(data.total_en_caisse || 0);
  const totalDebt = parseFloat(data.total_debt || 0); // if exists
  const globalTotal = totalCaisse + totalDebt;

  $("#totalCaisse").text(formatMoney(totalCaisse));
  $("#totalDebt").text(formatMoney(totalDebt));
  $("#globalTotal").text(formatMoney(globalTotal));
}

// function renderTable(details) {
//   let html = "";

//   if (details.length === 0) {
//     html = `<tr><td colspan="5" class="text-center">No data found</td></tr>`;
//   } else {
//     details.forEach((item) => {
//       html += `
//                 <tr>
//                     <td>${item.type}</td>
//                     <td>${item.item}</td>
//                     <td>${formatMoney(item.unityp)}</td>
//                     <td>${item.quantity}</td>
//                     <td>${formatMoney(item.total)}</td>
//                 </tr>
//             `;
//     });
//   }

//   $("#reportTable").html(html);
// }

function formatMoney(amount) {
  return new Intl.NumberFormat().format(amount) + " RWF";
}
