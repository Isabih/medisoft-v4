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
    const debtPill = document.getElementById('patient-debt-pill');

    if (!codeField || !debtPill) {
        return;
    }

    const patientCode = codeField.value;

    // Derive the project base path from the current URL (find the "medisoft" segment).
    function resolveApiUrl() {
        const pathParts = window.location.pathname.split('/').filter(Boolean);
        const medisoftIndex = pathParts.indexOf('medisoft');
        if (medisoftIndex === -1) {
            return null;
        }
        const baseParts = pathParts.slice(0, medisoftIndex + 1);
        const basePath = '/' + baseParts.join('/');
        return window.location.origin + basePath + '/app/api/cashier/analysis/calculatePatientDebt.php?patient_id=' + encodeURIComponent(patientCode);
    }

    function setState(text, cssClass) {
        debtPill.className = 'badge ' + cssClass + ' px-3 py-2';
        debtPill.textContent = text;
    }

    const endpoint = resolveApiUrl();
    if (!endpoint) {
        setState('Unable to verify debt status', 'bg-warning text-dark');
        return;
    }

    fetch(endpoint, { method: 'GET' })
        .then(resp => resp.json())
        .then(data => {
            if (data.status !== 'success') {
                setState('Unable to verify debt status', 'bg-warning text-dark');
                return;
            }

            const dueFromSummary = data.summary ? Number(data.summary.total_debt_due || 0) : 0;
            const due = Number.isFinite(dueFromSummary) ? dueFromSummary : 0;

            if (due <= 0) {
                setState('Umurwayi nta mwenda afite', 'bg-success');
            } else {
                setState('Umwenda utarishyurwa: ' + due.toLocaleString() + ' FRW', 'bg-danger');
            }
        })
        .catch((err) => {
            console.warn('Debt status fetch failed', err);
            setState('Unable to verify debt status', 'bg-warning text-dark');
        });
})();
</script>
