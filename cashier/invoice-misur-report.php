<?php
// invoice-misur-report.php

// Include authentication & authorization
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

include("includes/header.php");
?>

<main class="mx-auto max-w-5xl p-6">
    <h1 class="text-2xl font-bold mb-4">
        MIS.UR Voucher Summary &mdash; <?php echo htmlspecialchars($period, ENT_QUOTES, 'UTF-8'); ?>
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
                    <th>Affiliation Code</th>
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
                <!-- data injected here -->
            </tbody>
        </table>
    </div>
</main>

<script>
document.addEventListener('DOMContentLoaded', () => {
    const period = <?php echo json_encode($period); ?>;
    const body = document.getElementById('tableBody');
    const searchInput = document.getElementById('searchInput');

    // Fetch MIS.UR report
    fetch(`api/invoices/misur/getReport.php?period=${encodeURIComponent(period)}`)
        .then(res => res.json())
        .then(json => {
            if (json.status !== 'success') {
                body.innerHTML = `
                    <tr>
                        <td colspan="17" class="text-center text-red-600">
                            Error: ${json.data}
                        </td>
                    </tr>`;
                return;
            }
            body.innerHTML = json.data.map(row => `
                <tr class="hover:bg-gray-50">
                    <td>${row.no}</td>
                    <td>${row.client_id}</td>
                    <td>${row.date}</td>
                    <td>${row.affiliation}</td>
                    <td>${row.age}</td>
                    <td>${row.sex}</td>
                    <td>${row.beneficiary}</td>
                    <td>${row.phone}</td>
                    <td>${row.consultation}</td>
                    <td>${row.laboratory}</td>
                    <td>${row.imaging}</td>
                    <td>${row.hospitalisation}</td>
                    <td>${row.procedures}</td>
                    <td>${row.ambulance}</td>
                    <td>${row.consumables}</td>
                    <td>${row.medicines}</td>
                    <td>${row.total_amount}</td>
                </tr>
            `).join('');
        })
        .catch(err => {
            body.innerHTML = `
                <tr>
                    <td colspan="17" class="text-center text-red-600">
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
