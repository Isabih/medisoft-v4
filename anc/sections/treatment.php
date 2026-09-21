<div class="card anc-card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <span>Medication Administration</span>
        <div>
            <button class="btn btn-sm btn-light anc-refresh" data-who="woman">Refresh Woman</button>
            <button class="btn btn-sm btn-light anc-refresh" data-who="partner">Refresh Partner</button>
        </div>
    </div>
    <div class="card-body two-col">

        <!-- Woman's Medication Table -->
        <h6 class="form-section-title">Woman's medications</h6>
        <div class="table-responsive">
            <table class="table table-sm table-striped">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Drug & Presentation</th>
                        <th>Quantity</th>
                        <th>Posologie</th>
                        <th>Duration</th>
                        <th>Practitioner</th>
                        <th>Administered</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody id="tbl-med-woman"></tbody>
            </table>
        </div>

        <!-- Partner's Medication Table -->
        <h6 class="form-section-title">Partner's medications</h6>
        <div class="table-responsive">
            <table class="table table-sm table-striped">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Drug & Presentation</th>
                        <th>Quantity</th>
                        <th>Posologie</th>
                        <th>Duration</th>
                        <th>Practitioner</th>
                        <th>Administered</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody id="tbl-med-partner"></tbody>
            </table>
        </div>

    </div>
</div>

<script>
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
</script>
<!-- <button class="btn btn-sm btn-outline-primary">View</button> -->