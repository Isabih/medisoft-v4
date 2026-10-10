<?php
// invoice-musa-report-details.php

// Include authentication and authorization
include("config/checkAuth.php");
checkAuthorization([
    "admin","doctor","manager","titulaire","pharmacist",
    "laboratin","dentist","midwife","nurse","babyl",
    "verification","accountant"
]);

header("Content-Type: text/html; charset=utf-8");

// Get & validate period
$period = $_GET['period'] ?? '';
if (!$period) {
    echo "<p class='text-red-600 p-4'>Missing period parameter.</p>";
    exit;
}

// Make BASE_URL available in JS
require_once __DIR__ . '/../../config/db.php';  // to get BASE_URL constant

include("includes/header.php");
?>

<main class="mx-auto max-w-4xl p-6">
  <h1 class="text-2xl font-bold mb-4">
    MUSA Detailed Voucher Report &mdash; <?php echo htmlspecialchars($period, ENT_QUOTES, 'UTF-8'); ?>
  </h1>

  <div class="mb-6 overflow-x-auto">
    <table
      id="detailsTable"
      class="min-w-full text-sm border-collapse"
      border="1"
      cellspacing="0"
      cellpadding="4"
    >
      <thead class="bg-gray-100">
        <tr>
          <th>No</th>
          <th>Code</th>
          <th>Date</th>
          <th>Cat</th>
          <th>Code MUSA</th>
          <th>Beneficiary</th>
          <th>Consultation</th>
          <th>Laboratory</th>
          <th>Imaging</th>
          <th>Hospitalisation</th>
          <th>Procedures</th>
          <th>Ambulance</th>
          <th>Consumables</th>
          <th>Medicines</th>
          <th>Total</th>
          <th>Deterrent Fees</th>
          <th>Net Payable</th>
        </tr>
      </thead>
      <tbody id="detailsBody" class="bg-white">
        <!-- injected by JS -->
      </tbody>
    </table>
  </div>
</main>

<script>
document.addEventListener('DOMContentLoaded', () => {
  const period = <?php echo json_encode($period); ?>;
  // Use the BASE_URL constant so we always hit the correct API path
  const baseUrl = <?php echo json_encode(BASE_URL); ?>;
  const body = document.getElementById('detailsBody');

  fetch(`${baseUrl}/api/invoices/getReportDetails.php?period=${encodeURIComponent(period)}`)
    .then(res => {
      if (!res.ok) throw new Error(`HTTP ${res.status}`);
      return res.json();
    })
    .then(json => {
      if (json.status !== 'success') {
        body.innerHTML = `
          <tr><td colspan="17" class="text-center text-red-600">
            Error: ${json.data}
          </td></tr>`;
        return;
      }

      const renderDetails = arr => {
        if (!arr || arr.length === 0) return '';
        const items = arr.map(d =>
          `<div>${d.description} (${d.quantity}×${d.unit_price} = ${d.amount})</div>`
        ).join('');
        const total = arr
          .reduce((sum, d) => sum + parseInt(d.amount.replace(/\D/g,'')), 0)
          .toLocaleString() + ' FRW';
        return items + `<div class="font-semibold">Total: ${total}</div>`;
      };

      body.innerHTML = json.data.map(r => {
        const consult = renderDetails(r.consultation_details);
        const labo    = renderDetails(r.laboratoire_details);
        const img     = renderDetails(r.img_details);
        const hosp    = renderDetails(r.hospitalisation_details);
        const proc    = renderDetails(r.procedures_details);
        const amb     = renderDetails(r.ambulance_details);
        const consom  = renderDetails(r.consommable_details);
        const meds    = renderDetails(r.med_details);

        const grand = r.total_details.find(t => t.label === 'grand_total')?.amount || '';
        const tmFee = r.tm_fee;
        const tmDet = (r.tm_details || [])
          .map(d => `<div>${d.label}: ${d.amount}</div>`)
          .join('');

        return `
          <tr class="hover:bg-gray-50 align-top">
            <td>${r.no}</td>
            <td>${r.client_id}</td>
            <td>${r.date}</td>
            <td>${r.category}</td>
            <td>${r.insurance_code}</td>
            <td>${r.beneficiary}</td>
            <td>${consult}</td>
            <td>${labo}</td>
            <td>${img}</td>
            <td>${hosp}</td>
            <td>${proc}</td>
            <td>${amb}</td>
            <td>${consom}</td>
            <td>${meds}</td>
            <td>${grand}</td>
            <td>${tmDet}</td>
            <td>
              <div class="font-bold">${tmFee}</div>
              <div class="italic">Net: ${r.net_payable}</div>
            </td>
          </tr>
        `;
      }).join('');
    })
    .catch(err => {
      body.innerHTML = `
        <tr><td colspan="17" class="text-center text-red-600">
          Network error: ${err.message}
        </td></tr>`;
    });
});
</script>

<?php include("includes/footer.php"); ?>
