<?php
// pages/invoice/invoice-indigents-report.php

// Include authentication and authorization
include(__DIR__ . '/config/checkAuth.php');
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

include(__DIR__ . '/includes/header.php');
?>

<main class="mx-auto max-w-5xl p-6">
    <h1 class="text-2xl font-bold mb-4">
        INDIGENTS Voucher Summary &mdash; <?php echo htmlspecialchars($period, ENT_QUOTES, 'UTF-8'); ?>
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
                    <th>Client ID</th>
                    <th>Date</th>
                    <th>ID/Application #</th>
                    <th>Beneficiary's Name</th>
                    <th>Cost for Consultation</th>
                    <th>Cost for Laboratory Tests</th>
                    <th>Cost for Medical Imaging</th>
                    <th>Cost for Hospitalisation</th>
                    <th>Cost for Procedures &amp; Materials</th>
                    <th>Cost for Ambulance</th>
                    <th>Cost for Other Consumables</th>
                    <th>Cost for Medicines</th>
                    <th>Total Amount</th>
                </tr>
            </thead>
            <tbody id="tableBody" class="bg-white">
                <!-- rows injected by JS -->
            </tbody>
        </table>
    </div>
</main>

<script>
document.addEventListener('DOMContentLoaded', () => {
    const period = <?php echo json_encode($period); ?>;
    const body   = document.getElementById('tableBody');
    const search = document.getElementById('searchInput');

    // Fetch indigents data
    fetch(`api/invoices/indigents/getReport.php?period=${encodeURIComponent(period)}`)
        .then(r => r.json())
        .then(json => {
            if (json.status !== 'success') {
                body.innerHTML = `
                    <tr>
                        <td colspan="14" class="text-center text-red-600">
                            Error: ${json.data}
                        </td>
                    </tr>`;
                return;
            }
            body.innerHTML = json.data.map(r => `
                <tr class="hover:bg-gray-50">
                    <td>${r.no}</td>
                    <td>${r.client_id}</td>
                    <td>${r.date}</td>
                    <td>${r.id_number}</td>
                    <td>${r.beneficiary}</td>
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
            body.innerHTML = `
                <tr>
                    <td colspan="14" class="text-center text-red-600">
                        Network error: ${err.message}
                    </td>
                </tr>`;
        });

    // Client-side search
    search.addEventListener('input', () => {
        const term = search.value.toLowerCase();
        document.querySelectorAll('#tableBody tr').forEach(tr => {
            tr.style.display = Array.from(tr.cells).some(td =>
                td.textContent.toLowerCase().includes(term)
            ) ? '' : 'none';
        });
    });
});
</script>

<?php include(__DIR__ . '/includes/footer.php'); ?>
