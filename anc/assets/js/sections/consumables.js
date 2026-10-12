/* =============================================================================
   anc/assets/js/sections/consumables.js — the consumables step (woman and partner).
   Moved out of anc/sections/consumables.php on 7 Oct 2026 (code quality pass, phase 4): the 1 inline
   script block of the section, unchanged and in their order, loaded where the last one stood.
   Needs nothing from PHP.
   Relies on anc/assets/js/anc.js (ancSave / ancList / ancBindForm …) and jQuery, loaded earlier on cpn.php.
   ========================================================================== */
// HZ fix: these globals were never defined on the host page (treatment/consumables never auto-loaded).
window.patientId = window.patientId || (typeof ancGetPatientId === 'function' ? ancGetPatientId() : null);
window.partnerId = window.partnerId || (document.getElementById('partner_id') ? (document.getElementById('partner_id').value || null) : null);
$(function() {
    ancGuardPatientDetails(() => {});
    $('input[name=consultation_id]').val(ancGetConsultationId() || '');
    ancBindForm('form-cons-woman', 'anc_consumables');
    ancBindForm('form-cons-partner', 'anc_consumables');

    // Load both on page load
    if (patientId) {
        loadConsommables(patientId, 'woman');
    } else {
        $("#tbl-cons-woman").html(
            `<tr><td colspan="9" class="text-center text-warning">No woman selected</td></tr>`
        );
    }

    if (partnerId) {
        loadConsommables(partnerId, 'partner');
    } else {
        $("#tbl-cons-partner").html(
            `<tr><td colspan="9" class="text-center text-warning">No partner linked yet</td></tr>`
        );
    }
});

/**
 * Loads consommables for woman or partner.
 * @param {number} id - patient_id or partner_id
 * @param {'woman'|'partner'} who - which table to populate
 */
function loadConsommables(id, who) {
    if (!id) return;

    const apiUrl = who === 'woman' ?
        base_url + "../app/api/anc/get_woman_consommables.php" :
        base_url + "../app/api/anc/get_partner_consommables.php";

    const dataParam = who === 'woman' ? {
        patient_id: id
    } : {
        partner_id: id
    };

    const tableBody = who === 'woman' ? "#tbl-cons-woman" : "#tbl-cons-partner";

    $.ajax({
        url: apiUrl,
        method: "GET",
        data: dataParam,
        dataType: "json",
        success: function(response) {
            if (!Array.isArray(response) || response.length === 0) {
                $(tableBody).html(
                    `<tr><td colspan="9" class="text-center text-muted">No consommables found</td></tr>`
                );
                return;
            }

            let rows = "";
            response.forEach((row, i) => {
                const dateStr = row.date ? new Date(row.date).toLocaleDateString() : "-";
                rows += `
                    <tr>
                        <td>${i + 1}</td>
                        <td>${row.item || ""}</td>
                        <td>${row.name_consommable || ""}</td>
                        <td>${row.quantity || ""}</td>
                        <td>${row.uom || row.unit || "–"}</td>
                        <td>${dateStr}</td>
                        <td class="text-end">
                        </td>
                    </tr>`;
            });

            $(tableBody).html(rows);
        },
        error: function(xhr) {
            console.error("Error loading consommables:", xhr.responseText);
            $(tableBody).html(
                `<tr><td colspan="9" class="text-center text-danger">Failed to load consommables</td></tr>`
            );
        }
    });
}

/** Show/hide forms */
function ancShowConsForm(which) {
    const sel = which === 'woman' ? '#form-cons-woman' : '#form-cons-partner';
    const $f = $(sel);
    if ($f[0] && $f[0].reset) $f[0].reset();
    $f.show();
}

function ancHideConsForm(which) {
    const sel = which === 'woman' ? '#form-cons-woman' : '#form-cons-partner';
    $(sel).hide();
}
