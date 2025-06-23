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
        <button class="nav-link border border-info mr-1" id="nav-diag-tab" 
        data-bs-toggle="tab"
        data-bs-target="#nav-diag"
        data-tab="diag"
        type="button" role="tab"
        aria-controls="nav-diag" aria-selected="false">
    <?= substr('DIAGNOSTICS', 0, 8); ?>
</button>
        <button class="nav-link border border-info mr-1" id="nav-med-tab" data-bs-toggle="tab" data-bs-target="#nav-med"
            type="button" role="tab" aria-controls="nav-med"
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
        <!-- <form id="orderDiagForm"> -->
            <?php
            if (isset($_GET['tab']) && $_GET['tab'] === 'diag') {
                ob_start();
                echo '<div id="diag-container"><form id="orderDiagForm">';
                if ($service == 1 && getClientPlaint($link, $code, 'evaluations_old', 'indicator_id', [9, 7, 8, 37], $date)):
                    displayDiagnosticForm($code, $date);
                elseif ($service == 2 && getClientPlaint($link, $code, 'evaluations_old', 'indicator_id', [9, 7, 8, 37], $date)):
                    displayDiagnosticForm($code, $date);
                elseif ($service == 3 && getClientPlaint($link, $code, 'evaluations_old', 'indicator_id', [9, 7, 8, 37], $date)):
                    displayDiagnosticForm($code, $date);
                elseif ($service == 4 && getClientPlaint($link, $code, 'evaluations_old', 'indicator_id', [9, 7, 8, 37], $date)):
                    displayDiagnosticForm($code, $date);
                elseif ($service == 5 && getClientPlaint($link, $code, 'evaluations_old', 'indicator_id', [9, 7, 8, 37], $date)):
                    displayDiagnosticForm($code, $date);
                elseif ($service == 6 && getClientPlaint($link, $code, 'evaluations_old', 'indicator_id', [9, 7, 8, 37], $date)):
                    displayDiagnosticForm($code, $date);
                elseif ($service == 7 && getClientPlaint($link, $code, 'evaluations', 'pcmid', [215, 211, 212], $date)):
                    displayDiagnosticForm($code, $date);
                elseif ($service == 8 && getClientPlaint($link, $code, 'evaluations_old', 'indicator_id', [9, 7, 8, 37], $date)):
                    displayDiagnosticForm($code, $date);
                elseif ($service == 9 && getClientPlaint($link, $code, 'evaluations_old', 'indicator_id', [9, 7, 8, 37], $date)):
                    displayDiagnosticForm($code, $date);
                elseif ($service == 10 && getClientPlaint($link, $code, 'ncds', 'vitael_id', [18], $date)):
                    displayDiagnosticForm($code, $date);
                elseif ($service == 11 && getClientPlaint($link, $code, 'evaluations_old', 'indicator_id', [9, 7, 8, 37], $date)):
                    displayDiagnosticForm($code, $date);
                elseif ($service == 13 && getClientPlaint($link, $code, 'evaluations_old', 'indicator_id', [9, 7, 8, 37], $date)):
                    displayDiagnosticForm($code, $date);
                elseif ($service == 14 && getClientPlaint($link, $code, 'evaluations_old', 'indicator_id', [9, 7, 8, 37], $date)):
                    displayDiagnosticForm($code, $date);
                elseif ($service == 15 && getClientPlaint($link, $code, 'evaluations_old', 'indicator_id', [9, 7, 8, 37], $date)):
                    displayDiagnosticForm($code, $date);
                else:
                    echo '<div class="alert alert-danger">You cannot add diagnostics to this patient. Please check the patient\'s complaints.</div>';
                endif;
                echo '</form></div>';
                echo ob_get_clean();
            }
            ?>

           
        <!-- </form> -->
    </div>
    <div class="tab-pane fade mx-2 m-3" id="nav-med" role="tabpanel" aria-labelledby="nav-med-tab">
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
                <input class="col-5 form-control border border-success" name="ref" type="text"
                    placeholder="insert reference..." autocomplete="off">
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
        <?php include_once(__DIR__ . '/../views/ncds_form.php'); ?>
    </div>

</div>

<?php
function displayDiagnosticForm($code, $date)
{
    ?>
    <form id="orderDiagForm" method="POST" action="">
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
    </form>
    <?php
}

?>
<script>
 document.querySelectorAll('[data-bs-toggle="tab"]').forEach(tab => {
    tab.addEventListener('shown.bs.tab', function () {
        const tabKey = this.getAttribute('data-tab');
        if (!tabKey) return;

        const targetId = this.getAttribute('data-bs-target').substring(1);
        const container = document.getElementById(targetId);

        container.innerHTML = `
            <div class="d-flex justify-content-center p-3">
                <div class="spinner-border text-primary" role="status">
                    <span class="visually-hidden">Loading...</span>
                </div>
            </div>`;

        fetch(`<?= $_SERVER['PHP_SELF'] ?>?tab=${tabKey}&code=<?= $code ?>&date=<?= $date ?>&service=<?= $service ?>`)
            .then(response => response.text())
            .then(html => {
                const parser = new DOMParser();
                const doc = parser.parseFromString(html, 'text/html');
                const newContent = doc.querySelector('#diag-container');
                if (newContent) {
                    container.innerHTML = newContent.innerHTML;
                    attachDiagFormHandler(); // 👈 Add submit logic here
                } else {
                    container.innerHTML = '<div class="alert alert-danger">Failed to load diagnostics.</div>';
                }
            })
            .catch(error => {
                console.error(error);
                container.innerHTML = '<div class="alert alert-danger">Error loading tab content.</div>';
            });
    });

    if (tab.classList.contains('active') && tab.getAttribute('data-tab')) {
        tab.dispatchEvent(new Event('shown.bs.tab'));
    }
});

// 👇 Attach AJAX or normal form submit handler
function attachDiagFormHandler() {
    const form = document.getElementById('orderDiagForm');
    if (!form) return;

    form.addEventListener('submit', function (e) {
        e.preventDefault(); // Prevent default page reload

        const formData = new FormData(form);

        fetch("", {
            method: "POST",
            body: formData
        })
        .then(res => res.text())
        .then(result => {
            alert("Diagnostic submitted successfully!");
            // Optional: clear fields or reload diagnostics
        })
        .catch(err => {
            console.error(err);
            alert("Error submitting form.");
        });
    });
}
</script>


