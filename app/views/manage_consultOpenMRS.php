<?php
include_once(__DIR__ . '/../../app/api/get_address.php');  // populates $ds (district), $hc (health center)
?>
<nav>
    <div class="nav nav-tabs mx-4" id="nav-tab" role="tablist">
        <button class="nav-link border border-info mr-1 active" id="nav-consult-tab" data-bs-toggle="tab"
            data-bs-target="#nav-consult" type="button" role="tab" aria-controls="nav-consult"
            aria-selected="true"><?= substr('CONSULTATION', 0, 8); ?></button>
        <button class="nav-link border border-info mr-1" id="nav-exam-tab" data-bs-toggle="tab"
            data-bs-target="#nav-exam" type="button" role="tab" aria-controls="nav-exam"
            aria-selected="false"><?= substr('EXAMS', 0, 5); ?></button>
        <button class="nav-link border border-info mr-1" id="nav-diag-tab" data-bs-toggle="tab"
            data-bs-target="#nav-diag" type="button" role="tab" aria-controls="nav-diag"
            aria-selected="false"><?= substr('DIAGNOSTICS', 0, 8); ?></button>
        <button class="nav-link border border-info mr-1" id="nav-med-tab" data-bs-toggle="tab" data-bs-target="#nav-med"  type="button" role="tab" aria-controls="nav-med"
            aria-selected="false"><?= substr('MEDICAMENTS', 0, 8); ?></button>
        <button class="nav-link border border-info mr-1" id="nav-consum-tab" data-bs-toggle="tab"
            data-bs-target="#nav-consum" type="button" role="tab" aria-controls="nav-consum"
            aria-selected="false"><?= substr('CONSUMMABLES', 0, 8); ?></button>
        <button class="nav-link border border-info mr-1" id="nav-act-med-tab" data-bs-toggle="tab"
            data-bs-target="#nav-act-med" type="button" role="tab" aria-controls="nav-act-med"
            aria-selected="false"><?= substr('ACTS MEDICAL', 0, 10) . "..."; ?></button>
        <button class="nav-link border border-info mr-1" id="nav-hospital-tab" data-bs-toggle="tab"
            data-bs-target="#nav-hospital" type="button" role="tab" aria-controls="nav-hospital"
            aria-selected="false"><?= substr('HOSPITALISATION', 0, 10); ?></button>
        <button class="nav-link border border-info mr-1" id="nav-refer-tab" data-bs-toggle="tab"
            data-bs-target="#nav-refer" type="button" role="tab" aria-controls="nav-refer"
            aria-selected="false"><?= substr('REFERENCE', 0, 8); ?></button>
        <button class="nav-link border border-info mr-1" id="nav-sec-diag-tab" data-bs-toggle="tab"
            data-bs-target="#nav-sec-diag" type="button" role="tab" aria-controls="nav-sec-diag"
            aria-selected="false"><?= substr('2nd DIAG  FOUNDATION', 0, 10) . "...."; ?></button>
        <!-- <button class="nav-link border border-info mr-1" id="nav-ncds-followup-tab" data-bs-toggle="tab" data-bs-target="#nav-ncds-followup" type="button" role="tab" aria-controls="nav-ncds-followup" aria-selected="false"><?= substr('NCDs Followup', 0, 15); ?></button> -->
    </div>

</nav>
<div class="tab-content mx-4 rounded border border-secondary shadow-sm" id="nav-tabContent"
    style="height: 220px; background:#daf0f0;">
    <div class="tab-pane fade show active mx-2 m-3" id="nav-consult" role="tabpanel" aria-labelledby="nav-consult-tab">
        <form id="orderConsultForm">
            <div class="d-flex">
                <input class="col-5 form-control border border-success" type="text" id="searchConsult"
                    placeholder="Search consultation..." autocomplete="off"
                    onkeyup="fetchConsults(this.value,<?= $insu_id ?>)">
                <button type="submit" class="btn btn-primary mx-3" id="okConsult">OK</button>
            </div>
            <div id="searchResultsConsult" class="suggestions-box"></div>
            <input type="hidden" name="client_id" value="<?= $code ?>">
            <input type="hidden" name="item" id="consult_id" readonly>
            <input type="hidden" name="type" value="consultation" readonly>
            <input type="hidden" name="unityp" id="price" readonly>
            <input type="hidden" name="service" value="<?= $_GET['service'] ?>">
            <input type="hidden" name="period" value="<?php echo $period; ?>">
            <input type="hidden" name="date" value="<?= $date ?>">
            <input type="hidden" name="status" value="finished" readonly>
            <input type="hidden" name="insured" id="insured" readonly>
            <input type="hidden" name="quantity" value="1" readonly>
            <input type="hidden" name="user" value="<?= $_SESSION['user_id'] ?? '' ?>">
        </form>
        <input type="hidden" id="code" value="<?php echo $code; ?>" />
        <input type="hidden" id="date" value="<?php echo $date; ?>" />
        <input type="hidden" id="service" value="<?php echo $service; ?>" />
        <input type="hidden" id="insu" value="<?php echo $insu; ?>" />
        <input type="hidden" id="percentage" value="<?php echo 0; ?>" />
    </div>
    <div class="tab-pane fade mx-2 m-3" id="nav-exam" role="tabpanel" aria-labelledby="nav-exam-tab">
        <form id="orderExamForm">
            <div class="d-flex">
                <input class="col-5 form-control border border-success" type="text" id="searchExams"
                    placeholder="Search Exams..." autocomplete="off" onkeyup="fetchExam(this.value,<?= $insu_id ?>)">
                <button type="submit" class="btn btn-primary mx-3" id="okConsult">OK</button>
            </div>
            <div id="searchResultsExams" class="suggestions-box"></div>
            <input type="hidden" name="client_id" value="<?= $code ?>">
            <input type="hidden" name="item" id="act_id" readonly>
            <input type="hidden" name="type" value="laboratoire" readonly>
            <input type="hidden" name="unityp" id="priceExam" readonly>
            <input type="hidden" name="service" value="<?= $_GET['service'] ?>">
            <input type="hidden" name="period" value="<?php echo $period; ?>">
            <input type="hidden" name="date" value="<?= $date ?>">
            <input type="hidden" name="status" value="finished" readonly>
            <input type="hidden" name="insured" id="insured_exam" readonly>
            <input type="hidden" name="quantity" value="1" readonly>
            <input type="hidden" name="user" value="<?= $_SESSION['user_id'] ?? '' ?>">
            <input type="hidden" id="insu" value="<?php echo $insu; ?>" />
        </form>

    </div>

    <div class="tab-pane fade mx-2 m-3" id="nav-diag" role="tabpanel" aria-labelledby="nav-diag-tab">
        <form id="orderDiagForm">
            <?php
            if ($service == 1 && getClientPlaint($link, $code, 'vital_sign', 'vital_id', [9, 7, 8, 37], $date,'patient_id')):
                displayDiagnosticForm($code, $date);
            elseif ($service == 2 && getClientPlaint($link, $code, 'vital_sign', 'vital_id', [8, 9, 20, 2, 3, 11, 12, 5, 18], $date,'patient_id')):
                displayDiagnosticForm($code, $date);
            elseif ($service == 3 && getClientPlaint($link, $code, 'vital_sign', 'vital_id', [9, 7, 8, 37], $date,'patient_id')):
                displayDiagnosticForm($code, $date);
            elseif ($service == 4 && getClientPlaint($link, $code, 'vital_sign', 'vital_id', [9, 7, 8, 37], $date,'patient_id')):
                displayDiagnosticForm($code, $date);
            elseif ($service == 5 && getClientPlaint($link, $code, 'cpns_2', 'vitael_id', [8, 9, 20, 2, 3, 11, 12, 5, 18], $date,'client_id')):
                displayDiagnosticForm($code, $date);
            elseif ($service == 6 && getClientPlaint($link, $code, 'vital_sign', 'vital_id', [9, 7, 8, 37], $date,'patient_id')):
                displayDiagnosticForm($code, $date);
            elseif ($service == 7 && getClientPlaint($link, $code, 'vital_sign', 'vital_id', [9, 2,1, 8], $date,'patient_id')):
                displayDiagnosticForm($code, $date);
            elseif ($service == 8 && getClientPlaint($link, $code, 'vital_sign', 'vital_id', [9, 7, 8, 37], $date,'patient_id')):
                displayDiagnosticForm($code, $date);
            elseif ($service == 9 && getClientPlaint($link, $code, 'vital_sign', 'vital_id', [9, 7, 8, 37], $date,'patient_id')):
                displayDiagnosticForm($code, $date);
            elseif ($service == 10 && getClientPlaint($link, $code, 'ncds', 'vitael_id', [18], $date,'client_id')):
                displayDiagnosticForm($code, $date);
            elseif ($service == 11 && getClientPlaint($link, $code, 'vital_sign', 'vital_id', [9, 7, 8, 37], $date,'patient_id')):
                displayDiagnosticForm($code, $date);
            elseif ($service == 13 && getClientPlaint($link, $code, 'vital_sign', 'vital_id', [9, 7, 8, 37], $date,'patient_id')):
                displayDiagnosticForm($code, $date);
            elseif ($service == 14 && getClientPlaint($link, $code, 'vital_sign', 'vital_id', [9, 7, 8, 37], $date,'patient_id')):
                displayDiagnosticForm($code, $date);
            elseif ($service == 15 && getClientPlaint($link, $code, 'vital_sign', 'vital_id', [9, 7, 8, 37], $date,'patient_id')):
                displayDiagnosticForm($code, $date);
            elseif ($service == 19 && getClientPlaint($link, $code, 'vital_sign', 'vital_id', [9, 7, 8, 37], $date,'patient_id')):
                displayDiagnosticForm($code, $date);
            ?>

            <?php
            else:
                echo '<div class="alert alert-danger">'.$date.' You cannot add diagnostics to this patient. Please check the patient\'s complaints.</div>';
            endif;
            ?>
        </form>
    </div>
    <!-- in the belloa div let it be scrollable -->

    <div class="tab-pane fade mx-2 m-3" id="nav-med" role="tabpanel" aria-labelledby="nav-med-tab"
     style="max-height: 200px; overflow-y: auto;">

        <form id="orderDrugForm">
            <div class="d-flex">
                <input type="text" name="item_poso" id="searchDrugs" class="col-5 form-control border border-success"
                    placeholder="Search Drug..." onkeyup="fetchDrugs(this.value)">
                <input type="number" name="quantity" id="quantity" class="col-1 mx-2 form-control border border-success"
                    placeholder="qtty" oninput="checkQuantity()">
                <input type="text" name="posologie" class="col-2 mx-2 form-control border border-success"
                    placeholder="posologie" oninput="checkQuantity()">
                <input type="number" name="duration" class="col-1 mx-2 form-control border border-success"
                    placeholder="duration" oninput="checkQuantity()">
                <button type="submit" class="btn btn-primary mx-3" id="okConsult">OK</button>
            </div>
            <div id="searchResultsDrugs" class="searchResultsDrugs-box list-group col-5 ml-1 "></div>
            <input type="hidden" name="client_id" id="code" value="<?= $code ?>">
            <input type="hidden" name="encount_id" value="<?= $encount_id ?>">
            <input type="hidden" name="item" id="drug_id" readonly>
            <input type="hidden" name="type" value="med" readonly>
            <input type="hidden" name="type-encounter" value="medication" readonly>
            <input type="hidden" name="unityp" id="pricedrug" readonly>
            <input type="hidden" name="service" id="service" value="<?= $_GET['service'] ?>">
            <input type="hidden" name="period" value="<?php echo $period; ?>">
            <input type="hidden" name="date" id="date" value="<?= $date ?>">
            <input type="hidden" name="upid" value="<?= $upid ?>">
            <input type="hidden" name="status" value="finished" readonly>
            <input type="hidden" name="insured" id="insured_drug" readonly>
            <input type="hidden" name="availableqtty" id="qtty" readonly>
            <input type="hidden" name="user" value="<?= $_SESSION['user_id'] ?? '' ?>">
            <input type="hidden" id="insu" value="<?php echo $insu; ?>" />
            <div id="qty-feedback" class="col-5"></div>
            <div id="drugOrderMessage" class="text-danger mt-2"></div>
        </form>
    </div>
    <div class="tab-pane fade mx-2 m-3" id="nav-consum" role="tabpanel" aria-labelledby="nav-consum-tab">
        <form id="orderConsumForm">
            <div class="d-flex">
                <input class="col-5 form-control border border-success" type="text" id="searchConsum"
                    placeholder="Search Consummables..." autocomplete="off" onkeyup="fetchConsum(this.value)">
                <input type="number" name="quantity" id="quantityConsum"
                    class="col-1 mx-2 form-control border border-success" placeholder="qtty"
                    oninput="checkQuantityConsum()">
                <button type="submit" class="btn btn-primary mx-3" id="okConsult">OK</button>
            </div>
            <div id="searchResultsConsum" class="suggestions-box"></div>
            <input type="hidden" name="client_id" value="<?= $code ?>">
            <input type="hidden" name="item" id="consum_id" readonly>
            <input type="hidden" name="type" value="consommable" readonly>
            <input type="hidden" name="unityp" id="priceConsum" readonly>
            <input type="hidden" name="service" value="<?= $_GET['service'] ?>">
            <input type="hidden" name="period" value="<?php echo $period; ?>">
            <input type="hidden" name="date" value="<?= $date ?>">
            <input type="hidden" name="status" value="finished" readonly>
            <input type="hidden" name="insured" value="1" readonly>
            <input type="hidden" name="availableqtty" id="qttyConsum" readonly>
            <input type="hidden" name="user" value="<?= $_SESSION['user_id'] ?? '' ?>">
            <input type="hidden" id="insu" value="<?php echo $insu; ?>" />
            <div id="qtyconsum-feedback" class="col-5"></div>
        </form>
    </div>
    <div class="tab-pane fade mx-2 m-3" id="nav-act-med" role="tabpanel" aria-labelledby="nav-act-med-tab">
        <form id="orderActForm">
            <div class="d-flex">
                <input class="col-5 form-control border border-success" type="text" id="searchActs"
                    placeholder="Search Acts..." autocomplete="off" onkeyup="fetchActs(this.value,<?= $insu_id ?>)">
                <input type="number" name="quantity" id="" class="col-1 mx-2 form-control border border-success"
                    placeholder="qtty">
                <button type="submit" class="btn btn-primary mx-3" id="okConsult">OK</button>
            </div>
            <div id="searchResultsActs" class="suggestions-box"></div>
            <input type="hidden" name="client_id" value="<?= $code ?>">
            <input type="hidden" name="item" id="act_med_id" readonly>
            <input type="hidden" name="type" value="soins" readonly>
            <input type="hidden" name="unityp" id="priceActs" readonly>
            <input type="hidden" name="service" value="<?= $_GET['service'] ?>">
            <input type="hidden" name="period" value="<?php echo $period; ?>">
            <input type="hidden" name="date" value="<?= $date ?>">
            <input type="hidden" name="status" value="finished" readonly>
            <input type="hidden" name="insured" id="insured_acts" readonly>
            <input type="hidden" name="user" value="<?= $_SESSION['user_id'] ?? '' ?>">
            <input type="hidden" id="insu" value="<?php echo $insu; ?>" />
        </form>
    </div>
    <div class="tab-pane fade mx-2 m-3" id="nav-hospital" role="tabpanel" aria-labelledby="nav-hospital-tab">
        <form id="orderHospForm">
            <div class="d-flex">
                <div class="col-5">
                    <label for="">Type</label>
                    <input class="form-control border border-success" type="text" id="searchHosp"
                        placeholder="Search Hospitalisation..." autocomplete="off"
                        onkeyup="fetchHosp(this.value,<?= $insu_id ?>)">
                </div>
                <div class="col-2">
                    <label for="">Entry </label>
                    <input type="date" name="entry_date" value="<?= $date ?>"
                        class="form-control border border-success">
                </div>
                <div class="col-2">
                    <label for="">Exit</label>
                    <input type="date" name="exit_date" value="<?= $date ?>" class="form-control border border-success">
                </div>
                <div class="col-1">
                    <label for="">&nbsp;</label>
                    <button type="submit" class="btn btn-primary mx-3" id="okConsult">OK</button>
                </div>
            </div>
            <div id="searchResultsHosp" class="suggestions-box"></div>
            <input type="hidden" name="client_id" value="<?= $code ?>">
            <input type="hidden" name="item" id="act_hosp_id" readonly>
            <input type="hidden" name="type" value="hospitalisation" readonly>
            <input type="hidden" name="unityp" id="priceHosp" readonly>
            <input type="hidden" name="service" value="<?= $_GET['service'] ?>">
            <input type="hidden" name="period" value="<?php echo $period; ?>">
            <input type="hidden" name="date" value="<?= $date ?>">
            <input type="hidden" name="status" value="finished" readonly>
            <input type="hidden" name="insured" id="insured_hosp" readonly>
            <input type="hidden" name="quantity" value="1" readonly>
            <input type="hidden" name="user" value="<?= $_SESSION['user_id'] ?? '' ?>">
            <input type="hidden" id="insu" value="<?php echo $insu; ?>" />
        </form>
    </div>
    <div class="tab-pane fade mx-2 m-3" id="nav-refer" role="tabpanel" aria-labelledby="nav-refer-tab">
        <form id="orderreferForm">
            <div class="d-flex">
                <input class="col-5 form-control border border-success" name="ref" type="text" placeholder="insert reference..." autocomplete="off">
                <button type="submit" class="btn btn-primary mx-3" id="okConsult">OK</button>
            </div>
            <input type="hidden" name="client_id" value="<?= $code ?>">
            <input type="hidden" name="diag_id" value="0" readonly>
            <input type="hidden" name="diag_id_sec" value="0" readonly>
            <input type="hidden" name="date" value="<?= $date ?>">
            <input type="hidden" name="user" value="<?= $_SESSION['user_id'] ?? '' ?>">
            <input type="hidden" name="online" value="0" readonly>
            <input type="hidden" id="insu" value="<?php echo $insu; ?>" />
            <input type="hidden" name="rhie_status" value="0" readonly>
        </form>        
        <?php //require_once __DIR__.'/../api/OpenMRS/create_visit.php'; ?>
    </div>
    <div class="tab-pane fade mx-2 m-3" id="nav-sec-diag" role="tabpanel" aria-labelledby="nav-sec-diag-tab">
        <form id="orderSecondDiagForm">
            <div class="d-flex">
                <input class="col-5 form-control border border-success" type="text" id="searchSecondDiag"
                    placeholder="Search Second Diag..." autocomplete="off" onkeyup="fetchSecondDiag(this.value)">
                <button type=" submit" class="btn btn-primary mx-3" id="okConsult">OK</button>
            </div>
            <div id="searchResultsSecondDiag" class="suggestions-box"></div>
            <input type="hidden" name="client_id" value="<?= $code ?>">
            <input type="hidden" name="diag_id" id="secdiagid" readonly>
            <input type="hidden" name="date" value="<?= $date ?>">
            <input type="hidden" name="user" value="<?= $_SESSION['user_id'] ?? '' ?>">
            <input type="hidden" name="online" value="0" readonly>
            <input type="hidden" id="insu" value="<?php echo $insu; ?>" />
            <input type="hidden" name="rhie_status" value="0" readonly>
        </form>
    </div>
    <div class="tab-pane fade mx-2 m-3" id="nav-ncds-followup" role="tabpanel" aria-labelledby="nav-ncds-followup-tab">
        <!-- call form from app/views ncds_form.php -->
        <?php include_once(__DIR__ . '/../views/ncds_form.php'); ?>
    </div>

</div>

<!-- Modal: Create Visit (loads create_visit.php) -->
<div class="modal fade" id="createVisitModal" tabindex="-1" aria-labelledby="createVisitModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="createVisitModalLabel">Create Visit</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="text-center py-4">
                    <div class="spinner-border" role="status" aria-hidden="true"></div>
                    <div>Loading...</div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const referForm = document.getElementById('orderreferForm');
    if (!referForm) return;

    referForm.addEventListener('submit', async function (e) {
        e.preventDefault();

        const modalEl = document.getElementById('createVisitModal');
        const modalBody = modalEl.querySelector('.modal-body');
        const bsModal = new bootstrap.Modal(modalEl);

        // Show spinner while processing the reference (POST to API)
        modalBody.innerHTML = '<div class="text-center py-4"><div class="spinner-border" role="status" aria-hidden="true"></div><div>Processing reference...</div></div>';
        bsModal.show();

        // Gather form data as JSON
        const fd = new FormData(referForm);
        const payload = {};
        fd.forEach((v, k) => payload[k] = v);

        // console.log('Data za Form : ' + JSON.stringify(payload));

        try {
            // POST to order_reference API
            const resp = await fetch('../app/api/order_reference.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                credentials: 'same-origin',
                body: JSON.stringify(payload)
            });

            const respText = await resp.text();

            // Try to parse JSON safely. If not JSON, show server response for debugging.
            let json;
            try {
                json = JSON.parse(respText);
            } catch (parseErr) {
                // If server returned HTML (e.g. PHP warning/HTML page) or other non-JSON, show it.
                modalBody.innerHTML = '<div class="alert alert-danger">Server returned invalid JSON response:<pre>' + escapeHtml(respText) + '</pre></div>';
                return;
            }

            if (!resp.ok) {
                // If status not OK but we have JSON, show JSON error if present
                modalBody.innerHTML = '<div class="alert alert-danger">Reference request failed: ' + resp.status + ' ' + resp.statusText + '<pre>' + escapeHtml(JSON.stringify(json, null, 2)) + '</pre></div>';
                return;
            }

            // Expecting { status: 'success', patient_uuid: '...', patient_id: '...' } (or similar)
            if (json.patient_uuid && json.patient_id) {
                // Load create_visit.php with parameters into modal body
                const visitUrl = '../api/OpenMRS/create_visit.php?patient_uuid=' + encodeURIComponent(json.patient_uuid) + '&patient_id=' + encodeURIComponent(json.patient_id);
                modalBody.innerHTML = '<div class="text-center py-4"><div class="spinner-border" role="status" aria-hidden="true"></div><div>Loading visit form...</div></div>';

                const visitResp = await fetch(visitUrl, { credentials: 'same-origin' });
                if (!visitResp.ok) {
                    const txt = await visitResp.text();
                    modalBody.innerHTML = '<div class="alert alert-danger">Failed loading visit form: ' + visitResp.status + '<pre>' + escapeHtml(txt) + '</pre></div>';
                    return;
                }
                const html = await visitResp.text();
                modalBody.innerHTML = html;
            } else if (json.status === 'success' && (json.patient_uuid || json.patient_id)) {
                // fallback if only one present
                const pu = json.patient_uuid || '';
                const pid = json.patient_id || '';
                const visitUrl = '../api/OpenMRS/create_visit.php?patient_uuid=' + encodeURIComponent(pu) + '&patient_id=' + encodeURIComponent(pid);
                const visitResp = await fetch(visitUrl, { credentials: 'same-origin' });
                const html = await visitResp.text();
                modalBody.innerHTML = html;
            } else {
                // If API didn't provide the required params, show the API response for debugging
                modalBody.innerHTML = '<div class="alert alert-warning">Reference processed but visit parameters were not returned.<pre>' + escapeHtml(JSON.stringify(json, null, 2)) + '</pre></div>';
            }
        } catch (err) {
            console.log(err);
            modalBody.innerHTML = '<div class="alert alert-danger">Error: ' + escapeHtml(err.message) + '</div>';
        }

        // helper to escape HTML for safe display
        function escapeHtml(str) {
            if (!str) return '';
            return str.replace(/[&<>"'`=\/]/g, function (s) {
                return ({
                    '&': '&amp;',
                    '<': '&lt;',
                    '>': '&gt;',
                    '"': '&quot;',
                    "'": '&#39;',
                    '/': '&#x2F;',
                    '`': '&#x60;',
                    '=': '&#x3D;'
                })[s];
            });
        }
    });
});
</script>

<?php
function displayDiagnosticForm($code, $date)
{
?>
    <div class="d-flex">
        <input class="col-5 form-control border border-success" type="text" id="searchDiag"
            placeholder="Search diagnostic..." autocomplete="off" onkeyup="fetchDiag(this.value)">
        <button type="submit" class="btn btn-primary mx-3" id="okConsult">OK</button>
    </div>
    <div id="searchResultsDiag" class="suggestions-box"></div>
    <input type="hidden" name="client_id" value="<?= $code ?>">
    <input type="hidden" name="diag_id" id="diagid" readonly>
    <input type="hidden" name="diag_id_sec" value="0" readonly>
    <input type="hidden" name="date" value="<?= $date ?>">
    <input type="hidden" name="ref" value="none" readonly>
    <input type="hidden" name="user" value="<?= $_SESSION['user_id'] ?? '' ?>">
    <input type="hidden" name="online" value="0" readonly>
    <input type="hidden" name="rhie_status" value="0" readonly>
<?php
}
?>