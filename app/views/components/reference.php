<?php
// Pull reference hospitals and reasons
if (!isset($link)) {
    require_once __DIR__ . '/../../../link.php';
}

$referenceHospitals = [];
$referenceReasons = [];

if (isset($link)) {
    $hospitalQuery = mysqli_query($link, "SELECT id, name FROM reference_hospital ORDER BY name ASC");
    if ($hospitalQuery) {
        while ($row = mysqli_fetch_assoc($hospitalQuery)) {
            $referenceHospitals[] = $row;
        }
    }

    $reasonQuery = mysqli_query($link, "SELECT id, name FROM reference_reasons ORDER BY name ASC");
    if ($reasonQuery) {
        while ($row = mysqli_fetch_assoc($reasonQuery)) {
            $referenceReasons[] = $row;
        }
    }
}
?>

<div class="tab-pane fade mx-2 m-3" id="nav-refer" role="tabpanel" aria-labelledby="nav-refer-tab">
    <form id="orderreferForm" class="border border-secondary rounded p-3 bg-white shadow-sm">
        <div class="row g-3 align-items-end">
            <div class="col-md-5">
                <label for="reference-hospital" class="form-label mb-1 small text-muted">Hospital Reference</label>
                <select id="reference-hospital" name="reference_hospital_id" class="form-select form-select-sm border-success" required>
                    <option value="" selected disabled>Select hospital</option>
                    <?php foreach ($referenceHospitals as $hospital): ?>
                        <option value="<?= htmlspecialchars($hospital['id']); ?>">
                            <?= htmlspecialchars($hospital['name']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-5">
                <label for="reference-reason" class="form-label mb-1 small text-muted">Reference Reason</label>
                <select id="reference-reason" name="reference_reason_id" class="form-select form-select-sm border-success" required>
                    <option value="" selected disabled>Select reason</option>
                    <?php foreach ($referenceReasons as $reason): ?>
                        <option value="<?= htmlspecialchars($reason['id']); ?>">
                            <?= htmlspecialchars($reason['name']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-2 d-flex justify-content-end">
                <button type="submit" class="btn btn-primary btn-sm px-3" id="okConsult">Save</button>
            </div>
        </div>

        <input type="hidden" name="ref" id="reference-summary" value="">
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

<script>
(function () {
    const hospitalSelect = document.getElementById('reference-hospital');
    const reasonSelect = document.getElementById('reference-reason');
    const refSummary = document.getElementById('reference-summary');

    if (!hospitalSelect || !reasonSelect || !refSummary) {
        return;
    }

    function updateSummary() {
        const hospitalText = hospitalSelect.options[hospitalSelect.selectedIndex]?.text || '';
        const reasonText = reasonSelect.options[reasonSelect.selectedIndex]?.text || '';

        if (hospitalSelect.value && reasonSelect.value) {
            refSummary.value = `${hospitalText} - ${reasonText}`;
        } else {
            refSummary.value = '';
        }
    }

    hospitalSelect.addEventListener('change', updateSummary);
    reasonSelect.addEventListener('change', updateSummary);
})();
</script>
