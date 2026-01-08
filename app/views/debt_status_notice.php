<?php
// app/views/debt_status_notice.php
// Renders a debt status badge for the current patient using the calculatePatientDebt API.
?>
<div id="patient-debt-banner" class="d-flex align-items-center mx-2 my-1">
    <div id="patient-debt-pill" class="badge bg-secondary text-white px-3 py-2">
        Checking patient debt status...
    </div>
</div>

<script>
(function () {
    const codeField = document.getElementById('code');
    if (!codeField) {
        return;
    }

    const patientCode = codeField.value;
    const debtPill = document.getElementById('patient-debt-pill');
    const banner = document.getElementById('patient-debt-banner');

    const endpoint = '../api/cashier/analysis/calculatePatientDebt.php?patient_id=' + encodeURIComponent(patientCode);

    function setState(text, cssClass) {
        debtPill.className = 'badge ' + cssClass + ' px-3 py-2';
        debtPill.textContent = text;
    }

    fetch(endpoint, { method: 'GET' })
        .then(resp => resp.json())
        .then(data => {
            if (data.status !== 'success' || !data.summary) {
                setState('Unable to verify debt status', 'bg-warning text-dark');
                return;
            }

            const due = Number(data.summary.total_debt_due || 0);

            if (due <= 0) {
                setState('Patient has no outstanding debt', 'bg-success');
            } else {
                setState('Outstanding debt: ' + due.toLocaleString() + ' FRW', 'bg-danger');
            }
        })
        .catch(() => {
            setState('Unable to verify debt status', 'bg-warning text-dark');
        });
})();
</script>
