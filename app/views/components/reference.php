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

    $reasonQuery = mysqli_query($link, "SELECT id, name FROM reference_reasons ORDER BY id ASC");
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
                <select id="reference-reason" name="reference_reason_id" class="form-select form-select-sm border-success" style="width: 200px;" required>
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
        <div class="mt-2 small text-muted" id="reference-feedback"></div>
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

(function () {
    const form = document.getElementById('orderreferForm');
    const feedback = document.getElementById('reference-feedback');
    const hospitalSelect = document.getElementById('reference-hospital');
    const reasonSelect = document.getElementById('reference-reason');
    const refSummary = document.getElementById('reference-summary');

    if (!form) return;

    // Remove any legacy handler after DOM is ready to prevent double submission.
    if (window.jQuery) {
        jQuery(function () {
            jQuery(form).off('submit');
        });
    }

    function buildEndpoint() {
        if (typeof base_url === 'string' && base_url.length > 0) {
            return base_url + "../app/api/opd/reference/sendReference.php";
        }
        const parts = window.location.pathname.split('/').filter(Boolean);
        const idx = parts.indexOf('medisoft');
        if (idx === -1) return null;
        const base = '/' + parts.slice(0, idx + 1).join('/');
        return window.location.origin + base + '/app/api/opd/reference/sendReference.php';
    }

    form.addEventListener('submit', async function (e) {
        e.preventDefault();

        const hospitalId = form.reference_hospital_id.value;
        const reasonId = form.reference_reason_id.value;

        // Ensure the hidden ref summary is populated even if change events did not fire
        if (hospitalSelect && reasonSelect && refSummary && !refSummary.value) {
            const hospitalText = hospitalSelect.options[hospitalSelect.selectedIndex]?.text || '';
            const reasonText = reasonSelect.options[reasonSelect.selectedIndex]?.text || '';
            refSummary.value = (hospitalId && reasonId) ? `${hospitalText} - ${reasonText}` : '';
        }

        const refText = form.ref.value;

        if (!hospitalId || !reasonId || !refText) {
            feedback.textContent = 'Please select both hospital and reason.';
            feedback.className = 'mt-2 small text-danger';
            return;
        }

        const endpoint = buildEndpoint();
        if (!endpoint) {
            feedback.textContent = 'Endpoint not reachable.';
            feedback.className = 'mt-2 small text-danger';
            return;
        }

        const payload = {
            client_id: form.client_id.value,
            diag_id: form.diag_id.value || 0,
            diag_id_sec: form.diag_id_sec.value || 0,
            date: form.date.value,
            ref: refText,
            reference_hospital_id: hospitalId,
            reference_reason_id: reasonId,
            user: form.user.value || '',
            rhie_status: form.rhie_status.value || 0
        };

        feedback.textContent = 'Saving reference...';
        feedback.className = 'mt-2 small text-muted';

        try {
            const res = await fetch(endpoint, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify(payload)
            });

            const rawText = await res.text();

            let data;
            try {
                data = JSON.parse(rawText);
            } catch (jsonErr) {
                console.error('Reference response not JSON:', rawText);
                feedback.textContent = `Unexpected response (${res.status}): ${rawText.slice(0, 120)}...`;
                feedback.className = 'mt-2 small text-danger';
                return;
            }

            if (data.status === 'success') {
                feedback.textContent = 'Reference saved successfully.';
                feedback.className = 'mt-2 small text-success';
                form.reset();
                // reset hidden ref summary
                document.getElementById('reference-summary').value = '';
            } else {
                const detail = data.detail ? ` (${data.detail})` : '';
                feedback.textContent = (data.message || 'Failed to save reference.') + detail;
                feedback.className = 'mt-2 small text-danger';
                console.error('Reference save error:', data);
            }
        } catch (err) {
            feedback.textContent = 'Error saving reference. Please retry.';
            feedback.className = 'mt-2 small text-danger';
            console.error('Reference submission error:', err);
        }
    });
})();
</script>
