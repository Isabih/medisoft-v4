<?php
require_once __DIR__ . '/../config/app_paths.php';
// invoice-musa-report-details.php — clean, production‑ready
// -----------------------------------------------------------------------------
// Shows detailed MUSA voucher data for a selected $period. Data are fetched via
// /api/musa/getReportDetails.php using an async/await pattern consistent with
// the rest of the front‑end.
// -----------------------------------------------------------------------------

require_once "config/checkAuth.php";
checkAuthorization([
    "admin", "doctor", "manager", "titulaire", "pharmacist",
    "laboratin", "dentist", "midwife", "nurse", "babyl",
    "verification", "accountant"
]);

header('Content-Type: text/html; charset=UTF-8');

$period = $_GET['period'] ?? '';
if ($period === '') {
    echo "<p class=\"text-red-600 p-4\">Missing period parameter.</p>";
    exit;
}

include "includes/header.php";
?>

<main class="mx-auto max-w-6xl p-6">
    <h1 class="text-2xl font-bold mb-4">
        MUSA Detailed Voucher Report &mdash; <?php echo htmlspecialchars($period, ENT_QUOTES, 'UTF-8'); ?>
    </h1>

    <div class="mb-6 overflow-x-auto">
        <table id="detailsTable" class="min-w-full text-sm border-collapse" border="1" cellspacing="0" cellpadding="4">
            <thead class="bg-gray-100">
                <tr>
                    <th>No</th><th>Code</th><th>Date</th><th>Cat</th><th>Code&nbsp;MUSA</th>
                    <th>Beneficiary</th><th>Consultation</th><th>Laboratory</th><th>Imaging</th>
                    <th>Hospitalisation</th><th>Procedures</th><th>Ambulance</th><th>Consumables</th>
                    <th>Medicines</th><th>Total</th><th>TM&nbsp;Break‑down</th><th>Net&nbsp;/ TM&nbsp;Fee</th>
                </tr>
            </thead>
            <tbody id="detailsBody" class="bg-white text-xs">
                <!-- rows injected by JS -->
            </tbody>
        </table>
    </div>
</main>

<script>
// -----------------------------------------------------------------------------
// Plain‑JS front‑end (no frameworks)
// -----------------------------------------------------------------------------

// Fixed JavaScript section for invoice-musa-report-details.php

document.addEventListener('DOMContentLoaded', async () => {
    const body   = document.getElementById('detailsBody');
    const period = <?php echo json_encode($period); ?>; // PHP ➝ JS

    /** Convert a value such as "1 518 FRW" to "1,518 FRW" for consistency */
    const fmtFrw = value => {
        const num = Number(String(value).replace(/[^\d.-]/g, '')) || 0;
        return num.toLocaleString('en-US', { maximumFractionDigits: 0 }) + ' FRW';
    };

    /** Render any list of cost‑line objects into <div> segments */
    const renderDetails = (items = []) => {
        if (!Array.isArray(items) || items.length === 0) return '';

        const lines = items.map(({ description = '', quantity = 1, unit_price = '', amount = '' }) =>
            `<div class="leading-tight">${description} (${quantity}×${unit_price} = ${amount})</div>`
        ).join('');

        const total = fmtFrw(items.reduce((s, i) => s + Number(String(i.amount).replace(/[^\d.-]/g, '')), 0));
        return `${lines}<div class="font-semibold">Total: ${total}</div>`;
    };

    try {
        // ---------- Fetch - Fixed API path --------------------------------------------------
        const res = await fetch(`<?= app_href('invoices/api/musa/getReportDetails.php') ?>?period=${encodeURIComponent(period)}`);
        if (!res.ok) throw new Error(`HTTP ${res.status}`);

        const json = await res.json();
        if (json.status !== 'success') throw new Error(json.data || 'Unknown server error');

        const rows = json.data || [];
        if (rows.length === 0) {
            body.innerHTML = '<tr><td colspan="17" class="text-center py-4">No data found for this period.</td></tr>';
            return;
        }

        // ---------- Build table rows --------------------------------------
        body.innerHTML = rows.map(r => {
            const grandTotal = (r.total_details || []).find(t => t.label === 'grand_total')?.amount || '';
            const tmDetails  = (r.tm_details || []).map(d => `<div>${d.label}: ${fmtFrw(d.amount)}</div>`).join('');

            return `
                <tr class="hover:bg-gray-50 align-top">
                    <td>${r.no}</td>
                    <td>${r.client_id}</td>
                    <td>${r.date}</td>
                    <td>${r.category}</td>
                    <td>${r.insurance_code}</td>
                    <td>${r.beneficiary}</td>
                    <td>${renderDetails(r.consultation_details)}</td>
                    <td>${renderDetails(r.laboratoire_details)}</td>
                    <td>${renderDetails(r.img_details)}</td>
                    <td>${renderDetails(r.hospitalisation_details)}</td>
                    <td>${renderDetails(r.procedures_details)}</td>
                    <td>${renderDetails(r.ambulance_details)}</td>
                    <td>${renderDetails(r.consommable_details)}</td>
                    <td>${renderDetails(r.med_details)}</td>
                    <td class="font-bold">${fmtFrw(grandTotal)}</td>
                    <td>${tmDetails}</td>
                    <td>
                        <div class="font-bold">${fmtFrw(r.tm_fee)}</div>
                        <div class="italic">Net: ${fmtFrw(r.net_payable)}</div>
                    </td>
                </tr>`;
        }).join('');

    } catch (err) {
        console.error(err);
        body.innerHTML = `<tr><td colspan="17" class="text-center text-red-600 py-4">${err.message}</td></tr>`;
    }
});
</script>

<?php include "includes/footer.php"; ?>