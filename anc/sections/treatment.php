<?php require_once __DIR__ . '/_common.php'; ?>
<link rel="stylesheet" href="../anc/assets/css/anc.css">
<script src="../anc/assets/js/anc.js"></script>

<div class="anc-guard-container"></div>

<div class="card anc-card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <span>Medication Administration <?= $patient_id; ?></span>
        <button class="btn btn-sm btn-light anc-refresh" onclick="loadMedAdmin()">Refresh</button>
    </div>
    <div class="card-body two-col">
        <div class="table-responsive">
            <table class="table table-sm table-striped">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Drug & Presentation</th>
                        <th>Route</th>
                        <th>Practitioner</th>
                        <th>Administered</th>
                        <th>Dosage</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody id="tbl-med-admin"></tbody>
            </table>
        </div>

<<<<<<< HEAD
        <div class="mt-2">
            <button class="btn btn-outline-primary" type="button" onclick="showMedAdminForm()">Add New
                Administration</button>
        </div>
=======
        <!-- <div class="mt-2">
            <button class="btn btn-outline-primary" type="button" onclick="showMedAdminForm()">Add New
                Administration</button>
        </div> -->
>>>>>>> febee735744b725ca994111e6d77e85bd7e9d89b

        <form id="form-med-admin" class="mt-3" style="display:none;">
            <input type="hidden" name="consultation_id">
            <div class="row">
                <div class="col-md-6"><label class="form-label">Drug & Presentation&nbsp;<font color=red>*</font>
                    </label><input name="drug_presentation" class="form-control" required></div>
                <div class="col-md-6"><label class="form-label">Route&nbsp;<font color=red>*</font></label><input
                        name="route" class="form-control" required></div>
                <div class="col-md-6"><label class="form-label">Drug Name / Description</label><input name="drug_name"
                        class="form-control"></div>
                <div class="col-md-6"><label class="form-label">Healthcare Practitioner&nbsp;<font color=red>*</font>
                    </label><input name="practitioner_name" class="form-control" required></div>
                <div class="col-md-6"><label class="form-label">Date & Time Administered&nbsp;<font color=red>*</font>
                    </label><input type="datetime-local" name="administered_at" class="form-control" required></div>
                <div class="col-md-6"><label class="form-label">End Date & Time</label><input type="datetime-local"
                        name="end_at" class="form-control"></div>
                <div class="col-md-6"><label class="form-label">Dosage&nbsp;<font color=red>*</font></label><input
                        name="dosage" class="form-control" required></div>
            </div>
            <div class="mt-2 d-flex gap-2">
                <button class="btn btn-primary mx-2" type="submit">Save</button>
                <button class="btn btn-outline-secondary" type="button" onclick="hideMedAdminForm()">Cancel</button>
            </div>
        </form>
    </div>
</div>

<script>
$(function() {
    ancGuardPatientDetails(() => {});
    $('input[name=consultation_id]').val(ancGetConsultationId() || '');
    ancBindForm('form-med-admin', 'anc_med_admin');
    loadMedAdmin();
});

function loadMedAdmin() {
    const filters = {
        patient_id: ancGetPatientId()
    };
    const cid = ancGetConsultationId();
    if (cid) filters.consultation_id = cid;
    ancList('anc_med_admin', filters, function(err, rows) {
        if (err) {
            alert(err);
            return;
        }
        const cols = ['anc_med_admin_id', 'drug_presentation', 'route', 'practitioner_name', 'administered_at',
            'dosage'
        ];
        ancRenderRows($('#tbl-med-admin'), rows, cols, 'anc_med_admin_id', 'anc_med_admin');
    });
}

function showMedAdminForm() {
    const $f = $('#form-med-admin');
    if ($f[0] && $f[0].reset) $f[0].reset();
    $f.show();
}

function hideMedAdminForm() {
    $('#form-med-admin').hide();
}
</script>
<script>
function loadMedAdmin() {
    const patientId = <?= json_encode($patient_id ?? null); ?>;
    const date = new Date().toISOString().split('T')[0];
    if (!patientId) {
        $("#tbl-med-admin").html(
            `<tr><td colspan="7" class="text-center text-warning">No patient selected</td></tr>`
        );
        return;
    }

    $.ajax({
        url: base_url + "app/api/get_med_woman.php",
        method: "GET",
        data: {
            patient_id: patientId,
            date: date
        },
        dataType: "json",
        success: function(response) {
            if (!Array.isArray(response) || response.length === 0) {
                $("#tbl-med-admin").html(
                    `<tr><td colspan="7" class="text-center text-muted">No medication administered on ${date}</td></tr>`
                );
                return;
            }

            let rows = "";
            response.forEach((row, i) => {
                const dateStr = new Date(row.date).toLocaleDateString();
                rows += `
                    <tr>
                        <td>${i + 1}</td>
                        <td>${row.drug_description || ""}</td>
                        <td>${row.route || "-"}</td>
                        <td>${row.practitioner_name || "-"}</td>
                        <td>${dateStr}</td>
                        <td>${row.dosage || ""}${row.duration ? " for " + row.duration : ""}</td>
                        <td class="text-end">
                            <button class="btn btn-sm btn-outline-primary">View</button>
                        </td>
                    </tr>`;
            });

            $("#tbl-med-admin").html(rows);
        },
        error: function(xhr) {
            console.error("Error loading medication administration:", xhr.responseText);
            $("#tbl-med-admin").html(
                `<tr><td colspan="7" class="text-center text-danger">Failed to load medication data</td></tr>`
            );
        }
    });
}
</script>