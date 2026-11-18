<?php
// invoice-save-children-report.php

// Include auth & header
include("config/checkAuth.php");
checkAuthorization([
    "admin",
    "doctor",
    "manager",
    "titulaire",
    "pharmacist",
    "laboratin",
    "dentist",
    "midwife",
    "nurse",
    "babyl",
    "verification",
    "accountant"
]);

header("Content-Type: text/html; charset=utf-8");

// Validate period parameter
$period = $_GET['period'] ?? '';
if (!$period) {
    echo "<p class='text-red-600 p-4'>Missing period parameter.</p>";
    exit;
}

include("includes/header.php");
?>

<main class="mx-auto max-w-5xl p-6">
    <h1 class="text-2xl font-bold mb-4">
        ALIGHT/UNHCR Voucher Report &mdash; <?= htmlspecialchars($period, ENT_QUOTES, 'UTF-8') ?>
    </h1>

    <div class="mb-4">
        <input
            id="searchInput"
            type="text"
            placeholder="Search…"
            class="w-full border rounded px-3 py-2 text-sm" />
    </div>

    <div class="overflow-x-auto">
        <table
            class="min-w-full text-sm border-collapse"
            border="1"
            cellspacing="0"
            cellpadding="4">
            <thead class="bg-gray-100">
                <tr>
                    <th>No</th>
                    <th>Client ID</th>
                    <th>Date</th>
                    <th>Insurance Code</th>
                    <th>Age</th>
                    <th>Sex</th>
                    <th>Beneficiary</th>
                    <th>Phone</th>
                    <th>Consultation</th>
                    <th>Laboratory</th>
                    <th>Imaging</th>
                    <th>Hospitalisation</th>
                    <th>Procedures</th>
                    <th>Ambulance</th>
                    <th>Consumables</th>
                    <th>Medicines</th>
                    <th>Total Amount</th>
                </tr>
            </thead>
            <tbody id="tableBody" class="bg-white">
                <!-- JS will populate rows -->
            </tbody>
        </table>
    </div>
</main>

<script>
    document.addEventListener('DOMContentLoaded', () => {
        const period = <?= json_encode($period) ?>;
        const tableBody = document.getElementById('tableBody');
        const searchInput = document.getElementById('searchInput');

        // Fetch data
        fetch(`api/invoices/savechildren/getReport.php?period=${encodeURIComponent(period)}`)
            .then(r => r.json())
            .then(json => {
                if (json.status !== 'success') {
                    tableBody.innerHTML = `
                    <tr>
                        <td colspan="17" class="text-center text-red-600">
                            Error: ${json.data}
                        </td>
                    </tr>`;
                    return;
                }
                const rows = json.data;
                tableBody.innerHTML = rows.map(r => `
                <tr class="hover:bg-gray-50">
                    <td>${r.no}</td>
                    <td>${r.client_id}</td>
                    <td>${r.date}</td>
                    <td>${r.insurance_code}</td>
                    <td>${r.age}</td>
                    <td>${r.sex}</td>
                    <td>${r.beneficiary}</td>
                    <td>${r.phone}</td>
                    <td>${r.consultation}</td>
                    <td>${r.laboratory}</td>
                    <td>${r.imaging}</td>
                    <td>${r.hospitalisation}</td>
                    <td>${r.procedures}</td>
                    <td>${r.ambulance}</td>
                    <td>${r.consumables}</td>
                    <td>${r.medicines}</td>
                    <td>${r.total_amount}</td>
                </tr>
            `).join('');
            })
            .catch(err => {
                tableBody.innerHTML = `
                <tr>
                    <td colspan="17" class="text-center text-red-600">
                        Network error: ${err.message}
                    </td>
                </tr>`;
            });

        // Client-side filter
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