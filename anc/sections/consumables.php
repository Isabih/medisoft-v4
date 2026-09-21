<?php require_once __DIR__ . '/_common.php'; ?>
<link rel="stylesheet" href="../anc/assets/css/anc.css?v=2">
<script src="../anc/assets/js/anc.js"></script>

<div class="anc-guard-container"></div>

<div class="card anc-card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <span>Consumables</span>
        <div>
            <button class="btn btn-sm btn-light anc-refresh" data-who="woman">Refresh Woman</button>
            <button class="btn btn-sm btn-light anc-refresh" data-who="partner">Refresh Partner</button>
        </div>
    </div>
    <div class="card-body two-col">

        <h6 class="form-section-title">Woman's consumables</h6>
        <div class="table-responsive">
            <table class="table table-sm table-striped">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Item Code</th>
                        <th>Name/Desc</th>
                        <th>Qty</th>
                        <th>UOM</th>
                        <th>Date</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody id="tbl-cons-woman"></tbody>
            </table>
        </div>
        <!-- <div class="mt-2">
            <button class="btn btn-outline-primary" type="button" onclick="ancShowConsForm('woman')">Add New
                Consumable</button>
        </div> -->
        <form id="form-cons-woman" class="mt-2" style="display:none;">
            <input type="hidden" name="consultation_id"><input type="hidden" name="who" value="Woman">
            <div class="anc-grid">
                <div class="col-md-6"><label class="form-label">Item Code&nbsp;<font color=red>*</font></label><input
                        name="item_code" class="form-control" <?php if ($discharged === true) echo 'disabled'; ?> required></div>
                <div class="col-md-6"><label class="form-label">Stock Quantity</label><input type="number"
                        name="stock_qty" class="form-control" <?php if ($discharged === true) echo 'disabled'; ?>></div>
                <div class="col-md-6"><label class="form-label">Name / Description</label><input name="name_desc"
                        class="form-control" <?php if ($discharged === true) echo 'disabled'; ?>></div>
                <div class="col-md-6"><label class="form-label">Quantity&nbsp;<font color=red>*</font></label><input
                        type="number" name="qty" class="form-control" <?php if ($discharged === true) echo 'disabled'; ?> required></div>
                <div class="col-md-6"><label class="form-label">UOM&nbsp;<font color=red>*</font></label><input
                        name="uom" class="form-control" <?php if ($discharged === true) echo 'disabled'; ?> required></div>
                <div class="col-md-6"><label class="form-label">Date&nbsp;<font color=red>*</font></label><input
                        type="date" name="inv_date" class="form-control" <?php if ($discharged === true) echo 'disabled'; ?> required></div>
                <div class="col-md-6"><label class="form-label">Invoiced</label><select name="invoiced"
                        class="form-control" <?php if ($discharged === true) echo 'disabled'; ?>>
                        <option value="0">No</option>
                        <option value="1">Yes</option>
                    </select></div>
                <div class="col-md-6"><label class="form-label">Dispensed</label><select name="dispensed"
                        class="form-control" <?php if ($discharged === true) echo 'disabled'; ?>>
                        <option value="0">No</option>
                        <option value="1">Yes</option>
                    </select></div>
                <div class="col-md-6"><label class="form-label">Patient code</label><input name="patient_code"
                        class="form-control" <?php if ($discharged === true) echo 'disabled'; ?>></div>
                <div class="col-md-6"><label class="form-label">Company</label><input name="company"
                        class="form-control" <?php if ($discharged === true) echo 'disabled'; ?>></div>
                <div class="col-md-12 anc-span-all"><label class="form-label">Comment</label><textarea name="comment"
                        class="form-control" <?php if ($discharged === true) echo 'disabled'; ?>></textarea></div>
            </div>
            <div class="mt-2 d-flex gap-2">
                <button class="btn btn-primary mx-2" type="submit">Save</button>
                <button class="btn btn-outline-secondary" type="button"
                    onclick="ancHideConsForm('woman')">Cancel</button>
            </div>
        </form>

        <hr />

        <h6 class="form-section-title">Partner's consumables</h6>
        <div class="table-responsive">
            <table class="table table-sm table-striped">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Item Code</th>
                        <th>Name/Desc</th>
                        <th>Qty</th>
                        <th>UOM</th>
                        <th>Date</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody id="tbl-cons-partner"></tbody>
            </table>
        </div>
        <!-- <div class="mt-2">
            <button class="btn btn-outline-primary" type="button" onclick="ancShowConsForm('partner')">Add New
                Consumable</button>
        </div> -->
        <form id="form-cons-partner" class="mt-2" style="display:none;">
            <input type="hidden" name="consultation_id"><input type="hidden" name="who" value="Partner">
            <div class="anc-grid">
                <div class="col-md-6"><label class="form-label">Item Code&nbsp;<font color=red>*</font></label><input
                        name="item_code" class="form-control" <?php if ($discharged === true) echo 'disabled'; ?> required></div>
                <div class="col-md-6"><label class="form-label">Stock Quantity</label><input type="number"
                        name="stock_qty" class="form-control" <?php if ($discharged === true) echo 'disabled'; ?>></div>
                <div class="col-md-6"><label class="form-label">Name / Description</label><input name="name_desc"
                        class="form-control" <?php if ($discharged === true) echo 'disabled'; ?>></div>
                <div class="col-md-6"><label class="form-label">Quantity&nbsp;<font color=red>*</font></label><input
                        type="number" name="qty" class="form-control" <?php if ($discharged === true) echo 'disabled'; ?> required></div>
                <div class="col-md-6"><label class="form-label">UOM&nbsp;<font color=red>*</font></label><input
                        name="uom" class="form-control" <?php if ($discharged === true) echo 'disabled'; ?> required></div>
                <div class="col-md-6"><label class="form-label">Date&nbsp;<font color=red>*</font></label><input
                        type="date" name="inv_date" class="form-control" <?php if ($discharged === true) echo 'disabled'; ?> required></div>
                <div class="col-md-6"><label class="form-label">Invoiced</label><select name="invoiced"
                        class="form-control" <?php if ($discharged === true) echo 'disabled'; ?>>
                        <option value="0">No</option>
                        <option value="1">Yes</option>
                    </select></div>
                <div class="col-md-6"><label class="form-label">Dispensed</label><select name="dispensed"
                        class="form-control" <?php if ($discharged === true) echo 'disabled'; ?>>
                        <option value="0">No</option>
                        <option value="1">Yes</option>
                    </select></div>
                <div class="col-md-6"><label class="form-label">Patient code</label><input name="patient_code"
                        class="form-control" <?php if ($discharged === true) echo 'disabled'; ?>></div>
                <div class="col-md-6"><label class="form-label">Company</label><input name="company"
                        class="form-control" <?php if ($discharged === true) echo 'disabled'; ?>></div>
                <div class="col-md-12 anc-span-all"><label class="form-label">Comment</label><textarea name="comment"
                        class="form-control" <?php if ($discharged === true) echo 'disabled'; ?>></textarea></div>
            </div>
            <div class="mt-2 d-flex gap-2">
                <button class="btn btn-primary mx-2" type="submit">Save</button>
                <button class="btn btn-outline-secondary" type="button"
                    onclick="ancHideConsForm('partner')">Cancel</button>
            </div>
        </form>

    </div>
</div>
<script>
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
    console.log("patientId:", patientId, "partnerId:", partnerId);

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
</script>

<!-- <button class="btn btn-sm btn-outline-primary">View</button> -->
