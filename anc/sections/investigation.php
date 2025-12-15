<?php
require_once __DIR__ . '/_common.php';
?>
<link rel="stylesheet" href="../anc/assets/css/anc.css">
<script src="../anc/assets/js/anc.js"></script>

<div class="anc-guard-container"></div>

<div class="card anc-card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <span>Investigations</span>
        <div>
            <button class="btn btn-sm btn-light anc-refresh" onclick="loadLabOrders('Woman')">Refresh Woman</button>
            <button class="btn btn-sm btn-light anc-refresh" onclick="loadLabOrders('Partner')">Refresh Partner</button>
        </div>
    </div>
    <div class="card-body">

        <h6 class="form-section-title">Woman's Lab Tests (table) <?= $patient_id ?></h6>
        <div class="mb-2">
            <label class="form-check-label mx-4"><input type="checkbox" class="form-check-input " id="lab-show-all">
                Show all visits (ignore active visit filter)</label>
        </div>
        <div class="table-responsive">
            <table class="table table-sm table-striped">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Code</th>
                        <th>Name</th>
                        <th>Reason</th>
                        <th>Requested At</th>
                        <th>Billable</th>
                        <th>Test Requested</th>
                        <th>Invoiced</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody id="tbl-lab-woman"></tbody>
            </table>
        </div>
<<<<<<< HEAD
        <div class="mt-2">
            <button class="btn btn-outline-primary" type="button" onclick="ancShowForm('lab-woman')">Add New Lab
                Test</button>
        </div>
=======
        <!-- <div class="mt-2">
            <button class="btn btn-outline-primary" type="button" onclick="ancShowForm('lab-woman')">Add New Lab
                Test</button>
        </div> -->
>>>>>>> febee735744b725ca994111e6d77e85bd7e9d89b
        <form id="form-lab-woman" class="two-col mt-2" style="display:none;">
            <input type="hidden" name="consultation_id">
            <input type="hidden" name="who" value="Woman">
            <div class="row">
                <div class="col-md-6"><label class="form-label">Lab Test Code&nbsp;<font color=red>*</font>
                    </label><input name="lab_test_code" class="form-control" required></div>
                <div class="col-md-6"><label class="form-label">Lab Test Name</label><input name="lab_test_name"
                        class="form-control"></div>
                <div class="col-md-12"><label class="form-label">Clinical Information</label><textarea
                        name="clinical_info" class="form-control"></textarea></div>
                <div class="col-md-6"><label class="form-label">Request Reason</label>
                    <select name="request_reason" class="form-control">
                        <option value=""> --- Select </option>
                        <option>Diagnostic</option>
                        <option>Urgent</option>
                        <option>Control</option>
                        <option>Check Up</option>
                    </select>
                </div>
                <div class="col-md-6"><label class="form-label">Requested At</label><input type="datetime-local"
                        name="requested_at" class="form-control" required></div>
                <div class="col-md-4">
                    <label class="form-label">Is Billable</label>
                    <select name="is_billable" class="form-control">
                        <option value=""> </option>
                        <option value="0">No</option>
                        <option value="1">Yes</option>
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label">Test Requested</label>
                    <select name="test_requested" class="form-control">
                        <option value=""> </option>
                        <option value="0">No</option>
                        <option value="1">Yes</option>
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label">Invoiced</label>
                    <select name="invoiced" class="form-control">
                        <option value=""> </option>
                        <option value="0">No</option>
                        <option value="1">Yes</option>
                    </select>
                </div>
            </div>
            <div class="mt-2 d-flex gap-2">
                <button class="btn btn-primary mx-2" type="submit">Save</button>
                <button class="btn btn-outline-secondary" type="button"
                    onclick="ancHideForm('lab-woman')">Cancel</button>
            </div>
        </form>

        <hr />

        <h6 class="form-section-title">Partner's Lab Tests (table)<?= $partner_id ?></h6>
        <div class="mb-2">
            <label class="form-check-label mx-4"><input type="checkbox" class="form-check-input"
                    id="lab-show-all-partner"> Show all visits (ignore active visit filter)</label>
        </div>
        <div class="table-responsive">
            <table class="table table-sm table-striped">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Code</th>
                        <th>Name</th>
                        <th>Reason</th>
                        <th>Requested At</th>
                        <th>Billable</th>
                        <th>Test Requested</th>
                        <th>Invoiced</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody id="tbl-lab-partner"></tbody>
            </table>
        </div>
<<<<<<< HEAD
        <div class="mt-2">
            <button class="btn btn-outline-primary" type="button" onclick="ancShowForm('lab-partner')">Add New Lab
                Test</button>
        </div>
=======
        <!-- <div class="mt-2">
            <button class="btn btn-outline-primary" type="button" onclick="ancShowForm('lab-partner')">Add New Lab
                Test</button>
        </div> -->
>>>>>>> febee735744b725ca994111e6d77e85bd7e9d89b
        <form id="form-lab-partner" class="two-col mt-2" style="display:none;">
            <input type="hidden" name="consultation_id">
            <input type="hidden" name="who" value="Partner">
            <div class="row">
                <div class="col-md-6"><label class="form-label">Lab Test Code&nbsp;<font color=red>*</font>
                    </label><input name="lab_test_code" class="form-control" required></div>
                <div class="col-md-6"><label class="form-label">Lab Test Name</label><input name="lab_test_name"
                        class="form-control"></div>
                <div class="col-md-12"><label class="form-label">Clinical Information</label><textarea
                        name="clinical_info" class="form-control"></textarea></div>
                <div class="col-md-6"><label class="form-label">Request Reason</label>
                    <select name="request_reason" class="form-control">
                        <option value=""> --- Select </option>
                        <option>Diagnostic</option>
                        <option>Urgent</option>
                        <option>Control</option>
                        <option>Check Up</option>
                    </select>
                </div>
                <div class="col-md-6"><label class="form-label">Requested At</label><input type="datetime-local"
                        name="requested_at" class="form-control" required></div>
                <div class="col-md-4">
                    <label class="form-label">Is Billable</label>
                    <select name="is_billable" class="form-control">
                        <option value=""> </option>
                        <option value="0">No</option>
                        <option value="1">Yes</option>
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label">Test Requested</label>
                    <select name="test_requested" class="form-control">
                        <option value=""> </option>
                        <option value="0">No</option>
                        <option value="1">Yes</option>
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label">Invoiced</label>
                    <select name="invoiced" class="form-control">
                        <option value=""> </option>
                        <option value="0">No</option>
                        <option value="1">Yes</option>
                    </select>
                </div>
            </div>
            <div class="mt-2 d-flex gap-2">
                <button class="btn btn-primary mx-2" type="submit">Save</button>
                <button class="btn btn-outline-secondary" type="button"
                    onclick="ancHideForm('lab-partner')">Cancel</button>
            </div>
        </form>

        <hr />

        <h6 class="form-section-title">Woman's Rapid Tests (table)</h6>
        <div class="mb-2">
            <label class="form-check-label mx-4"><input type="checkbox" class="form-check-input" id="rapid-show-all">
                Show all visits (ignore active visit filter)</label>
        </div>
        <div class="table-responsive">
            <table class="table table-sm table-striped">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Item Code</th>
                        <th>Name</th>
                        <th>Result</th>
                        <th>Type</th>
                        <th>Date & Time</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody id="tbl-rapid-woman"></tbody>
            </table>
        </div>
<<<<<<< HEAD
        <div class="mt-2">
            <button class="btn btn-outline-primary" type="button" onclick="ancShowForm('rapid-woman')">Add New Rapid
                Test</button>
        </div>
=======
        <!-- <div class="mt-2">
            <button class="btn btn-outline-primary" type="button" onclick="ancShowForm('rapid-woman')">Add New Rapid
                Test</button>
        </div> -->
>>>>>>> febee735744b725ca994111e6d77e85bd7e9d89b
        <form id="form-rapid-woman" class="two-col mt-2" style="display:none;">
            <input type="hidden" name="consultation_id"><input type="hidden" name="who" value="Woman">
            <div class="row">
                <div class="col-md-6"><label class="form-label">Rapid Test Code&nbsp;<font color=red>*</font>
                    </label><input name="rapid_test_code" class="form-control" required></div>
                <div class="col-md-6"><label class="form-label">Rapid Test Name</label><input name="rapid_test_name"
                        class="form-control"></div>
                <div class="col-md-6"><label class="form-label">Result (value)</label><input name="result_value"
                        class="form-control"></div>
                <div class="col-md-6"><label class="form-label">Result (select)</label><input name="result_select"
                        class="form-control"></div>
                <div class="col-md-6"><label class="form-label">Result Type</label><input name="result_type"
                        class="form-control"></div>
                <div class="col-md-6"><label class="form-label">Item Code</label><input name="item_code"
                        class="form-control"></div>
                <div class="col-md-6"><label class="form-label">Item</label><input name="item" class="form-control">
                </div>
                <div class="col-md-6"><label class="form-label">Performed At</label><input type="datetime-local"
                        name="performed_at" class="form-control" required></div>
            </div>
            <div class="mt-2 d-flex gap-2">
                <button class="btn btn-primary mx-2" type="submit">Save</button>
                <button class="btn btn-outline-secondary" type="button"
                    onclick="ancHideForm('rapid-woman')">Cancel</button>
            </div>
        </form>

        <hr />

        <h6 class="form-section-title">Partner's Rapid Tests (table)</h6>
        <div class="mb-2">
            <label class="form-check-label mx-4"><input type="checkbox" class="form-check-input"
                    id="rapid-show-all-partner"> Show all visits (ignore active visit filter)</label>
        </div>
        <div class="table-responsive">
            <table class="table table-sm table-striped">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Item Code</th>
                        <th>Name</th>
                        <th>Result</th>
                        <th>Type</th>
                        <th>Date & Time</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody id="tbl-rapid-partner"></tbody>
            </table>
        </div>
<<<<<<< HEAD
        <div class="mt-2">
            <button class="btn btn-outline-primary" type="button" onclick="ancShowForm('rapid-partner')">Add New Rapid
                Test</button>
        </div>
=======
        <!-- <div c    <button class="btn btn-outline-primary" type="button" onclick="ancShowForm('rapid-partner')">Add New Rapid
                Test</button>
        </div>lass="mt-2"> -->
        
>>>>>>> febee735744b725ca994111e6d77e85bd7e9d89b
        <form id="form-rapid-partner" class="two-col mt-2" style="display:none;">
            <input type="hidden" name="consultation_id"><input type="hidden" name="who" value="Partner">
            <div class="row">
                <div class="col-md-6"><label class="form-label">Rapid Test Code&nbsp;<font color=red>*</font>
                    </label><input name="rapid_test_code" class="form-control" required></div>
                <div class="col-md-6"><label class="form-label">Rapid Test Name</label><input name="rapid_test_name"
                        class="form-control"></div>
                <div class="col-md-6"><label class="form-label">Result (value)</label><input name="result_value"
                        class="form-control"></div>
                <div class="col-md-6"><label class="form-label">Result (select)</label><input name="result_select"
                        class="form-control"></div>
                <div class="col-md-6"><label class="form-label">Result Type</label><input name="result_type"
                        class="form-control"></div>
                <div class="col-md-6"><label class="form-label">Item Code</label><input name="item_code"
                        class="form-control"></div>
                <div class="col-md-6"><label class="form-label">Item</label><input name="item" class="form-control">
                </div>
                <div class="col-md-6"><label class="form-label">Performed At</label><input type="datetime-local"
                        name="performed_at" class="form-control" required></div>
            </div>
            <div class="mt-2 d-flex gap-2">
                <button class="btn btn-primary mx-2" type="submit">Save</button>
                <button class="btn btn-outline-secondary" type="button"
                    onclick="ancHideForm('rapid-partner')">Cancel</button>
            </div>
        </form>

    </div>
</div>

<script>
// Helpers to normalize values prior to API save (global in this page)
function ancFmtDT(val) {
    if (!val) return null;
    const parts = String(val).split('T');
    if (parts.length === 2) {
        return parts[0] + ' ' + parts[1] + ':00';
    }
    return val;
}

function norm01(v) {
    if (v === undefined || v === null || v === '') return 0;
    const n = parseInt(v, 10);
    if (isNaN(n)) return 0;
    return n ? 1 : 0;
}

$(function() {
    ancGuardPatientDetails(() => {});
    ['woman', 'partner'].forEach(x => {}); // noop
    // Bind Lab Orders with normalization
    ['form-lab-woman', 'form-lab-partner'].forEach(fid => {
        ancBindForm(fid, 'anc_lab_orders', function() {
            const $f = $('#' + fid);
            const dt = $f.find('[name="requested_at"]').val();
            return {
                requested_at: ancFmtDT(dt),
                is_billable: norm01($f.find('[name="is_billable"]').val()),
                test_requested: norm01($f.find('[name="test_requested"]').val()),
                invoiced: norm01($f.find('[name="invoiced"]').val())
            };
        });
    });
    // Bind Rapid Tests with normalization
    ['form-rapid-woman', 'form-rapid-partner'].forEach(fid => {
        ancBindForm(fid, 'anc_rapid_tests', function() {
            const $f = $('#' + fid);
            const dt = $f.find('[name="performed_at"]').val();
            return {
                performed_at: ancFmtDT(dt)
            };
        });
    });
    $('input[name=consultation_id]').val(ancGetConsultationId() || '');
    loadLabOrders('Woman');
    loadLabOrders('Partner');
    loadRapid('Woman');
    loadRapid('Partner');

    // Reload on toggle
    $('#lab-show-all, #lab-show-all-partner').on('change', function() {
        loadLabOrders('Woman');
        loadLabOrders('Partner');
    });
    $('#rapid-show-all, #rapid-show-all-partner').on('change', function() {
        loadRapid('Woman');
        loadRapid('Partner');
    });
});

function loadLabOrders(who) {
    const filters = {
        patient_id: ancGetPatientId(),
        who: who
    };
    const cid = ancGetConsultationId();
    const ignore = (who === 'Woman') ? $('#lab-show-all').is(':checked') : $('#lab-show-all-partner').is(':checked');
    if (cid && !ignore) filters.consultation_id = cid;
    ancList('anc_lab_orders', filters, function(err, rows) {
        if (err) {
            alert(err);
            return;
        }
        const cols = ['anc_lab_order_id', 'lab_test_code', 'lab_test_name', 'request_reason', 'requested_at',
            'is_billable', 'test_requested', 'invoiced'
        ];
        const tb = who === 'Woman' ? $('#tbl-lab-woman') : $('#tbl-lab-partner');
        ancRenderRows(tb, rows, cols, 'anc_lab_order_id', 'anc_lab_orders');
    });
}

function loadRapid(who) {
    const filters = {
        patient_id: ancGetPatientId(),
        who: who
    };
    const cid = ancGetConsultationId();
    const ignore = (who === 'Woman') ? $('#rapid-show-all').is(':checked') : $('#rapid-show-all-partner').is(
        ':checked');
    if (cid && !ignore) filters.consultation_id = cid;
    ancList('anc_rapid_tests', filters, function(err, rows) {
        if (err) {
            alert(err);
            return;
        }
        const cols = ['anc_rapid_test_id', 'item_code', 'rapid_test_name', 'result_value', 'result_type',
            'performed_at'
        ];
        const tb = who === 'Woman' ? $('#tbl-rapid-woman') : $('#tbl-rapid-partner');
        ancRenderRows(tb, rows, cols, 'anc_rapid_test_id', 'anc_rapid_tests');
    });
}

// Show/hide Investigation forms (defined once)
function ancShowForm(key) {
    const sel = {
        'lab-woman': '#form-lab-woman',
        'lab-partner': '#form-lab-partner',
        'rapid-woman': '#form-rapid-woman',
        'rapid-partner': '#form-rapid-partner'
    } [key];
    if (!sel) return;
    const $f = $(sel);
    if ($f[0] && $f[0].reset) $f[0].reset();
    $f.show();
}

function ancHideForm(key) {
    const sel = {
        'lab-woman': '#form-lab-woman',
        'lab-partner': '#form-lab-partner',
        'rapid-woman': '#form-rapid-woman',
        'rapid-partner': '#form-rapid-partner'
    } [key];
    if (!sel) return;
    $(sel).hide();
}
</script>
<script>
const partnerId = <?= json_encode($partner_id ?? null); ?>;
const patientId = <?= json_encode($patient_id ?? null); ?>;

$(function() {
    loadLabExams('woman');
    if (partnerId) loadLabExams('partner');
});

function loadLabExams(who) {
    const id = who === 'woman' ? patientId : partnerId;
    if (!id) return;

    const apiUrl = who === 'woman' ?
        base_url + "app/api/get_woman_lab_exams.php" :
        base_url + "app/api/get_partner_lab_exams.php";

    const date = new Date().toISOString().split('T')[0];

    $.ajax({
        url: apiUrl,
        method: "GET",
        data: who === 'woman' ? {
            patient_id: id,
            date
        } : {
            partner_id: id,
            date
        },
        dataType: "json",
        success: function(response) {
            const tableBody = who === 'woman' ? "#tbl-lab-woman" : "#tbl-lab-partner";

            if (!Array.isArray(response) || response.length === 0) {
                $(tableBody).html(
                    `<tr><td colspan="9" class="text-center text-muted">No exams foundttt</td></tr>`);
                return;
            }

            let rows = "";
            response.forEach((row, i) => {
                const dateStr = new Date(row.date).toLocaleString();
                rows += `
                    <tr>
                        <td>${i + 1}</td>
                        <td>${row.act_code || ""}</td>
                        <td>${row.act_name || ""}</td>
                        <td>-</td>
                        <td>${dateStr}</td>
                        <td>Yes</td>
                        <td>${row.result_text || "Pending"}</td>
                        <td>No</td>
                        <td class="text-end">
                            <button class="btn btn-sm btn-outline-primary">View</button>
                        </td>
                    </tr>`;
            });

            $(tableBody).html(rows);
        },
        error: function(xhr) {
            const tableBody = who === 'woman' ? "#tbl-lab-woman" : "#tbl-lab-partner";
            $(tableBody).html(
                `<tr><td colspan="9" class="text-center text-danger">Failed to load data</td></tr>`);
        }
    });
}
</script>