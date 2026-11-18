<?php
require_once __DIR__ . '/../config/app_paths.php';
// invoice-musa-report.php

// Include authentication and authorization
include("config/checkAuth.php");
checkAuthorization([
    "admin", "doctor", "manager", "titulaire", "pharmacist",
    "laboratin", "dentist", "midwife", "nurse", "babyl",
    "verification", "accountant"
]);

header("Content-Type: text/html; charset=utf-8");

// Get & validate period
$period = $_GET['period'] ?? '';
if (!$period) {
    echo "<p class='text-red-600 p-4'>Missing period parameter.</p>";
    exit;
}

include("includes/header.php");
?>

<main class="mx-auto max-w-5xl p-6">
    <h1 class="text-2xl font-bold mb-4">
        MUSA Voucher Summary &mdash; <?php echo htmlspecialchars($period, ENT_QUOTES, 'UTF-8'); ?>
    </h1>

    <div class="mb-4">
        <input
            id="searchInput"
            type="text"
            placeholder="Search…"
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
                    <th>Voucher No</th>
                    <th>Code</th>
                    <th>Date</th>
                    <th>Member's Category</th>
                    <th>Beneficiary's Names</th>
                    <th>ID/Application # (Beneficiary)</th>
                    <th>Beneficiary's Age</th>
                    <th>Beneficiary's Sex</th>
                    <th>Head Household's Name</th>
                    <th>ID/Application # (Household)</th>
                    <th>Cost for Consultation</th>
                    <th>Cost for Laboratory Tests</th>
                    <th>Cost for Medical Imaging</th>
                    <th>Cost for Hospitalisation</th>
                    <th>Cost for Procedures &amp; Materials</th>
                    <th>Cost for Ambulance</th>
                    <th>Cost for Other Consumables</th>
                    <th>Cost for Medicines</th>
                    <th>Total Amount</th>
                    <th>Deterrent Fees</th>
                    <th>Total to be Paid</th>
                </tr>
            </thead>
            <tbody id="tableBody" class="bg-white">
                <!-- rows will be injected here -->
            </tbody>
        </table>
    </div>
</main>

<script>
document.addEventListener('DOMContentLoaded', () => {
    const period = <?php echo json_encode($period); ?>;
    const body = document.getElementById('tableBody');
    const searchInput = document.getElementById('searchInput');

    // Fetch the MUSA report data - Fixed API path
    fetch(`<?= app_href('invoices/api/musa/getReport.php') ?>?period=${encodeURIComponent(period)}`)
        .then(response => response.json())
        .then(json => {
            if (json.status !== 'success') {
                body.innerHTML = `
                    <tr>
                        <td colspan="22" class="text-center text-red-600">
                            Error: ${json.data}
                        </td>
                    </tr>`;
                return;
            }
            const rows = json.data;
            body.innerHTML = rows.map(r => `
                <tr class="hover:bg-gray-50">
                    <td>${r.no}</td>
                    <td>${r.voucher_no}</td>
                    <td>${r.client_id}</td>
                    <td>${r.date}</td>
                    <td>${r.category}</td>
                    <td>${r.beneficiary}</td>
                    <td>${r.famille}</td>
                    <td>${r.age}</td>
                    <td>${r.sex}</td>
                    <td>${r.chef}</td>
                    <td>${r.insurance_code}</td>
                    <td>${r.consultation}</td>
                    <td>${r.laboratoire}</td>
                    <td>${r.imaging}</td>
                    <td>${r.hospitalisation}</td>
                    <td>${r.procedures}</td>
                    <td>${r.ambulance}</td>
                    <td>${r.consumables}</td>
                    <td>${r.medicines}</td>
                    <td>${r.total_amount}</td>
                    <td>${r.tm_fee}</td>
                    <td>${r.net_payable}</td>
                </tr>
            `).join('');
        })
        .catch(err => {
            body.innerHTML = `
                <tr>
                    <td colspan="22" class="text-center text-red-600">
                        Network error: ${err.message}
                    </td>
                </tr>`;
        });

    // Client-side search/filter
    searchInput.addEventListener('input', () => {
        const term = searchInput.value.toLowerCase();
        document.querySelectorAll('#tableBody tr').forEach(tr => {
            tr.style.display = Array.from(tr.cells).some(td =>
                td.textContent.toLowerCase().includes(term)
            ) ? '' : 'none';
        });
    });
});
</script>

<?php include("includes/footer.php"); ?>
