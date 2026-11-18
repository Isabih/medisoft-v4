<?php
// invoice-compassion-report.php

// 1. Authentication & Authorization
include("config/checkAuth.php");
checkAuthorization([
    "admin","doctor","manager","titulaire","pharmacist",
    "laboratin","dentist","midwife","nurse","babyl",
    "verification","accountant"
]);

header("Content-Type: text/html; charset=utf-8");

// 2. Validate `period` parameter
$period = $_GET['period'] ?? '';
if (!$period) {
    echo "<p class='text-red-600 p-4'>Missing or invalid period parameter.</p>";
    exit;
}

include("includes/header.php");
?>
<main class="mx-auto max-w-4xl p-6">
  <h1 class="text-2xl font-bold mb-4">
    COMPASSION Tickets &mdash; <?php echo htmlspecialchars($period, ENT_QUOTES, 'UTF-8'); ?>
  </h1>

  <div class="mb-4">
    <input
      id="searchInput"
      type="text"
      placeholder="Filter by beneficiary or code…"
      class="w-full border rounded px-3 py-2 text-sm"
    />
  </div>

  <div class="overflow-x-auto">
    <table
      class="min-w-full text-sm border-collapse"
      border="1"
      cellspacing="0"
      cellpadding="4"
    >
      <thead class="bg-gray-100">
        <tr>
          <th>No</th>
          <th>Client ID</th>
          <th>Date</th>
          <th>Insurance Code</th>
          <th>Beneficiary</th>
          <th>Ticket Mod</th>
        </tr>
      </thead>
      <tbody id="tableBody" class="bg-white">
        <!-- Rows injected by JavaScript -->
      </tbody>
      <tfoot class="bg-gray-50 font-semibold">
        <tr>
          <td colspan="4" class="text-right">Total Tickets:</td>
          <td id="summaryCount">—</td>
          <td id="summaryAmount">—</td>
        </tr>
      </tfoot>
    </table>
  </div>
</main>

<script>
document.addEventListener('DOMContentLoaded', () => {
  const period = <?php echo json_encode($period); ?>;
  const body = document.getElementById('tableBody');
  const summaryCount = document.getElementById('summaryCount');
  const summaryAmount = document.getElementById('summaryAmount');
  const searchInput = document.getElementById('searchInput');

  // Fetch COMPASSION data
  fetch(`api/invoices/compassion/getReport.php?period=${encodeURIComponent(period)}`)
    .then(r => r.json())
    .then(json => {
      if (json.status !== 'success') {
        body.innerHTML = `<tr><td colspan="6" class="text-center text-red-600">Error: ${json.data}</td></tr>`;
        return;
      }
      const { rows, summary } = json.data;

      // Populate rows
      body.innerHTML = rows.map(r => `
        <tr class="hover:bg-gray-50">
          <td>${r.no}</td>
          <td>${r.client_id}</td>
          <td>${r.date}</td>
          <td>${r.insurance_code}</td>
          <td>${r.beneficiary}</td>
          <td>${r.ticket_mod}</td>
        </tr>
      `).join('');

      // Populate summary
      summaryCount.textContent = summary.count;
      summaryAmount.textContent = summary.total_amount;
    })
    .catch(err => {
      body.innerHTML = `<tr><td colspan="6" class="text-center text-red-600">Network error: ${err.message}</td></tr>`;
    });

  // Client‐side filter
  searchInput.addEventListener('input', () => {
    const term = searchInput.value.toLowerCase();
    document.querySelectorAll('#tableBody tr').forEach(tr => {
      const text = tr.textContent.toLowerCase();
      tr.style.display = text.includes(term) ? '' : 'none';
    });
  });
});
</script>

<?php include("includes/footer.php"); ?>
