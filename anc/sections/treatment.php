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
        <h6 class="form-section-title">Woman's Medications <?= $patient_id; ?></h6>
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
                <tbody id="tbl-med-woman"></tbody>
            </table>
        </div>

        <!-- Partner's Medication Table -->
        <h6 class="form-section-title">Partner's Medications <?= $partner_id; ?></h6>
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
                <tbody id="tbl-med-partner"></tbody>
            </table>
        </div>

    </div>
</div>
<script>
    $(function() {
        ancGuardPatientDetails(() => {});
        $('input[name=consultation_id]').val(ancGetConsultationId() || '');

        // Load both on page load
        if (patientId) {
            loadMedAdmin(patientId, 'woman');
        } else {
            $("#tbl-med-woman").html(
                `<tr><td colspan="7" class="text-center text-warning">No woman selected</td></tr>`
            );
        }

        if (partnerId) {
            loadMedAdmin(partnerId, 'partner');
        } else {
            $("#tbl-med-partner").html(
                `<tr><td colspan="7" class="text-center text-warning">No partner linked yet</td></tr>`
            );
        }

        // Refresh buttons
        $('.anc-refresh').on('click', function() {
            const who = $(this).data('who');
            if (who === 'woman' && patientId) loadMedAdmin(patientId, 'woman');
            if (who === 'partner' && partnerId) loadMedAdmin(partnerId, 'partner');
        });
    });

    /**
     * Load medication administration for woman or partner
     * @param {number} id - patient_id or partner_id
     * @param {'woman'|'partner'} who
     */
    function loadMedAdmin(id, who) {
        if (!id) return;

        // EXACT SAME PATTERN AS CONSUMABLES
        const apiUrl = who === 'woman' ?
            base_url + "app/api/get_med_woman.php" :
            base_url + "app/api/get_med_partner.php";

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
                        `<tr><td colspan="7" class="text-center text-muted">No medication data found</td></tr>`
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
                        <td>${row.route || "-"}</td>
                        <td>${row.practitioner_name || "-"}</td>
                        <td>${dateStr}</td>
                        <td>${row.dosage || ""}${row.duration ? " for " + row.duration : ""}</td>
                        <td class="text-end">
                            <button class="btn btn-sm btn-outline-primary">View</button>
                        </td>
                    </tr>`;
                });

                $(tableBody).html(rows);
            },
            error: function(xhr) {
                console.error(`Error loading ${who} medication:`, xhr.responseText);
                $(tableBody).html(
                    `<tr><td colspan="7" class="text-center text-danger">Failed to load medication data</td></tr>`
                );
            }
        });
    }
</script>