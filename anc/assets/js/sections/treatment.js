/* =============================================================================
   anc/assets/js/sections/treatment.js — the treatment step (medicines for the woman and the partner).
   Moved out of anc/sections/treatment.php on 7 Oct 2026 (code quality pass, phase 4): the 1 inline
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

    if (patientId) {
        loadMedAdmin(patientId, 'woman');
    } else {
        $("#tbl-med-woman").html(
            `<tr><td colspan="9" class="text-center text-warning">No woman selected</td></tr>`
        );
    }

    if (partnerId) {
        loadMedAdmin(partnerId, 'partner');
    } else {
        $("#tbl-med-partner").html(
            `<tr><td colspan="9" class="text-center text-warning">No partner linked yet</td></tr>`
        );
    }

    $('.anc-refresh').on('click', function() {
        const who = $(this).data('who');
        if (who === 'woman' && patientId) loadMedAdmin(patientId, 'woman');
        if (who === 'partner' && partnerId) loadMedAdmin(partnerId, 'partner');
    });
});


function loadMedAdmin(id, who) {
    if (!id) return;

    const apiUrl = who === 'woman' ?
        base_url + "../app/api/anc/get_med_woman.php" :
        base_url + "../app/api/anc/get_med_partner.php";

    const dataParam = who === 'woman' ? {
        patient_id: id,
        date: new Date().toISOString().split('T')[0]
    } : {
        partner_id: id,
        date: new Date().toISOString().split('T')[0]
    };

    const tableBody = who === 'woman' ?
        "#tbl-med-woman" :
        "#tbl-med-partner";

    $.ajax({
        url: apiUrl,
        method: "GET",
        data: dataParam,
        dataType: "json",
        success: function(response) {

            if (!Array.isArray(response) || response.length === 0) {
                $(tableBody).html(
                    `<tr><td colspan="9" class="text-center text-muted">No medication data found</td></tr>`
                );
                return;
            }

            let rows = "";
            response.forEach((row, i) => {
                const dateStr = row.date ? new Date(row.date).toLocaleDateString() : "-";

                rows += `
                    <tr>
                        <td>${i + 1}</td>
                        <td>${row.drug_description || ""}</td>
                        <td>${row.quantity || ""}</td>
                        <td>${row.dosage || ""}</td>
                        <td>${row.duration || ""}</td>
                        <td>${row.practitioner_name || "-"}</td>
                        <td>${dateStr}</td>
                        <td class="text-end"></td>
                    </tr>`;
            });

            $(tableBody).html(rows);
        },
        error: function(xhr) {
            console.error(`Error loading ${who} medication:`, xhr.responseText);
            $(tableBody).html(
                `<tr><td colspan="9" class="text-center text-danger">Failed to load medication data</td></tr>`
            );
        }
    });
}
