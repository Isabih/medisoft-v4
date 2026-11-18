<?php
// transfer-hearts.php — "Transfer out" block of the Discharge tab (Phase 5, 6 Oct 2026).
// Included from labour-guide/discharge.php. One row per transfer in `maternity_transfer`
// (migration 060) through app/api/maternity/transfer.php — list + modal, like the labour
// observations. Needs $db and $patient_id from the including page. Markup and page JS only.
$tx_from = '';
try {
    $q = $db->prepare("SELECT hc FROM address WHERE address_id = 1");
    $q->execute();
    $tx_from = (string) ($q->fetchColumn() ?: '');
} catch (Throwable $e) { $tx_from = ''; }
?>
<div class="card mb-4 anc-card mat-form" id="transferCard">
    <div class="card-header d-flex align-items-center justify-content-between">
        <span>Transfer out <small class="text-muted">the clinical note that travels with her — not the queue's Internal Orientation</small></span>
        <button type="button" id="addTransferBtn" class="btn btn-sm btn-primary mat-add"><i class="fas fa-plus"></i> Record a transfer</button>
    </div>
    <div class="card-body">
        <input type="hidden" id="tx_patient_id" value="<?= htmlspecialchars((string) $patient_id) ?>">
        <div class="mat-hint" id="txStatusHint" style="display:none;">Patient status is <strong>Transferred out</strong> but no transfer note is recorded yet.</div>
        <table id="txTable" class="table table-sm mat-table">
            <thead>
                <tr>
                    <th>#</th>
                    <th>When</th>
                    <th>To</th>
                    <th>Department</th>
                    <th>Reason</th>
                    <th>Transport</th>
                    <th>Consent</th>
                    <th style="width:120px;">Actions</th>
                </tr>
            </thead>
            <tbody></tbody>
        </table>
        <div id="txEmpty" class="anc-field-note">No transfer recorded for this admission.</div>
    </div>
</div>

<div class="modal fade mat-modal" id="txModal" tabindex="-1" aria-labelledby="txModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-scrollable">
        <div class="modal-content anc-card mat-form">
            <form id="txForm" novalidate>
                <div class="modal-header">
                    <h5 class="modal-title" id="txModalLabel">Transfer out</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="anc-grp">
                        <div class="anc-grp-h">Where and when</div>
                        <div class="anc-grid anc-grid--q">
                            <div class="anc-f">
                                <label class="form-label" for="tx_datetime">Date &amp; time of transfer <span class="text-danger">*</span></label>
                                <input type="datetime-local" id="tx_datetime" class="form-control" data-field="transfer_datetime">
                            </div>
                            <div class="anc-f">
                                <label class="form-label" for="tx_from">From</label>
                                <input type="text" id="tx_from" class="form-control" data-field="transfer_from" value="<?= htmlspecialchars($tx_from) ?>">
                            </div>
                            <div class="anc-f">
                                <label class="form-label" for="tx_to">To (receiving facility) <span class="text-danger">*</span></label>
                                <input type="text" id="tx_to" class="form-control" data-field="transfer_to" placeholder="District / referral hospital">
                            </div>
                            <div class="anc-f">
                                <label class="form-label" for="tx_dept">Receiving department</label>
                                <input type="text" id="tx_dept" class="form-control" data-field="receiving_department" placeholder="Maternity / theatre / NICU…">
                            </div>
                        </div>
                    </div>
                    <div class="anc-grp">
                        <div class="anc-grp-h">Why</div>
                        <div class="anc-grid anc-grid--q">
                            <div class="anc-f anc-span-all">
                                <label class="form-label" for="tx_reason">Reason for transfer <span class="text-danger">*</span></label>
                                <textarea id="tx_reason" class="form-control" rows="2" data-field="reason"></textarea>
                            </div>
                            <div class="anc-f anc-span-all">
                                <label class="form-label" for="tx_dx">Diagnosis sent with her</label>
                                <input type="text" id="tx_dx" class="form-control" data-field="diagnosis" placeholder="Working diagnosis">
                            </div>
                            <div class="anc-f anc-span-all">
                                <label class="form-label" for="tx_tx">Treatment received before leaving</label>
                                <textarea id="tx_tx" class="form-control" rows="2" data-field="treatment_received" placeholder="Drugs, doses, times; IV line; oxygen…"></textarea>
                            </div>
                        </div>
                    </div>
                    <div class="anc-grp">
                        <div class="anc-grp-h">How</div>
                        <div class="anc-grid anc-grid--q">
                            <div class="anc-f">
                                <label class="form-label" for="tx_transport">Transport</label>
                                <select id="tx_transport" class="form-control" data-field="transport_type" data-anc-force="1">
                                    <option value="">Select</option>
                                    <option value="1">Ambulance</option>
                                    <option value="2">Private vehicle</option>
                                    <option value="3">Public transport</option>
                                    <option value="4">On foot</option>
                                    <option value="5">Other</option>
                                </select>
                            </div>
                            <div class="anc-f anc-branch" id="txTransportOther" style="display:none;">
                                <label class="form-label" for="tx_transport_other">Which transport?</label>
                                <input type="text" id="tx_transport_other" class="form-control" data-field="transport_other">
                            </div>
                            <div class="anc-f">
                                <label class="form-label" for="tx_monitor">Monitoring needed en route?</label>
                                <select id="tx_monitor" class="form-control" data-field="monitoring_required"><option value="">Select</option><option value="1">Yes</option><option value="2">No</option></select>
                            </div>
                            <div class="anc-f">
                                <label class="form-label" for="tx_escort">Accompanied by</label>
                                <input type="text" id="tx_escort" class="form-control" data-field="accompanied_by" placeholder="Nurse / midwife / relative">
                            </div>
                            <div class="anc-f">
                                <label class="form-label" for="tx_consent">Consent to transfer</label>
                                <select id="tx_consent" class="form-control" data-field="consent" data-anc-force="1">
                                    <option value="">Select</option>
                                    <option value="1">Yes, by the woman</option>
                                    <option value="2">Refused</option>
                                    <option value="3">Unable — relative consented</option>
                                </select>
                            </div>
                            <div class="anc-f anc-span-all">
                                <label class="form-label" for="tx_notes">Notes</label>
                                <textarea id="tx_notes" class="form-control" rows="2" data-field="notes"></textarea>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary"><i class="fas fa-check"></i> Save transfer</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', () => {
    const API = '../app/api/maternity/transfer.php';
    const patientId = document.getElementById('tx_patient_id')?.value;
    const tbody = document.querySelector('#txTable tbody');
    const empty = document.getElementById('txEmpty');
    const hint = document.getElementById('txStatusHint');
    const modalEl = document.getElementById('txModal');
    const form = document.getElementById('txForm');
    const title = document.getElementById('txModalLabel');
    const saveBtn = form.querySelector('button[type="submit"]');
    const transport = document.getElementById('tx_transport');
    const otherBox = document.getElementById('txTransportOther');
    const fromDefault = document.getElementById('tx_from').value;
    const statusSel = document.querySelector('[data-field="patient_status"]');
    if (!patientId || !tbody) return;
    let editingId = null;
    const fields = () => form.querySelectorAll('[data-field]');
    const esc = v => String(v ?? '').replace(/[&<>"]/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c]));
    const nowLocal = () => { const n = new Date(); return new Date(n.getTime() - n.getTimezoneOffset() * 60000).toISOString().slice(0, 16); };
    const TRANSPORT = { 1: 'Ambulance', 2: 'Private vehicle', 3: 'Public transport', 4: 'On foot', 5: 'Other' };
    const CONSENT = { 1: 'Yes', 2: 'Refused', 3: 'Relative' };

    function toggleOther() { otherBox.style.display = transport.value === '5' ? '' : 'none'; }
    transport.addEventListener('change', toggleOther);

    function refreshHint(count) {
        hint.style.display = (statusSel && statusSel.value === '7' && count === 0) ? '' : 'none';
    }
    if (statusSel) statusSel.addEventListener('change', () => refreshHint(tbody.children.length));

    async function load() {
        try {
            const r = await (await fetch(`${API}?patient_id=${patientId}`)).json();
            tbody.innerHTML = '';
            if (r.ok) r.data.forEach((t, i) => {
                const tr = document.createElement('tr'); tr.dataset.id = t.id;
                const tp = TRANSPORT[t.transport_type] ? (t.transport_type == 5 && t.transport_other ? esc(t.transport_other) : TRANSPORT[t.transport_type]) : '';
                tr.innerHTML = `<td>${i + 1}</td><td>${esc((t.transfer_datetime || '').slice(0, 16).replace('T', ' '))}</td><td>${esc(t.transfer_to)}</td><td>${esc(t.receiving_department)}</td><td>${esc((t.reason || '').slice(0, 60))}${(t.reason || '').length > 60 ? '…' : ''}</td><td>${tp}</td><td>${CONSENT[t.consent] || ''}</td>
                    <td class="mat-row-actions">
                        <button type="button" class="btn btn-sm btn-light view-btn" title="View"><i class="fas fa-eye"></i></button>
                        <button type="button" class="btn btn-sm btn-light edit-btn" title="Edit"><i class="fas fa-edit"></i></button>
                        <button type="button" class="btn btn-sm btn-light delete-btn text-danger" title="Delete"><i class="fas fa-trash"></i></button>
                    </td>`;
                tbody.appendChild(tr);
            });
            empty.style.display = tbody.children.length ? 'none' : '';
            refreshHint(tbody.children.length);
        } catch (err) { console.error('transfer list', err); }
    }

    function fill(d, readOnly) {
        fields().forEach(f => { let v = d[f.dataset.field] ?? ''; if (f.type === 'datetime-local' && v) v = String(v).replace(' ', 'T').slice(0, 16); f.value = v; f.disabled = readOnly; });
        saveBtn.style.display = readOnly ? 'none' : 'inline-block';
        title.textContent = readOnly ? 'Transfer out (view)' : 'Edit transfer';
        toggleOther();
        bootstrap.Modal.getOrCreateInstance(modalEl).show();
    }
    function reset() {
        form.reset(); fields().forEach(f => f.disabled = false);
        document.getElementById('tx_datetime').value = nowLocal();
        document.getElementById('tx_from').value = fromDefault;
        saveBtn.style.display = 'inline-block'; title.textContent = 'Transfer out'; toggleOther();
    }

    document.getElementById('addTransferBtn').addEventListener('click', () => { editingId = null; reset(); bootstrap.Modal.getOrCreateInstance(modalEl).show(); });

    tbody.addEventListener('click', async (e) => {
        const btn = e.target.closest('button'); if (!btn) return;
        const id = btn.closest('tr').dataset.id;
        if (btn.classList.contains('view-btn') || btn.classList.contains('edit-btn')) {
            const ro = btn.classList.contains('view-btn');
            const r = await (await fetch(`${API}?id=${id}`)).json();
            if (!r.ok || !r.data) { alert(r.error || 'Record not found'); return; }
            editingId = ro ? null : r.data.id; fill(r.data, ro);
        }
        if (btn.classList.contains('delete-btn')) {
            if (!confirm('Delete this transfer note?')) return;
            const r = await (await fetch(`${API}?action=delete`, { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ patient_id: patientId, id }) })).json();
            if (r.ok) load(); else alert('Not deleted: ' + (r.error || ''));
        }
    });

    form.addEventListener('submit', async (e) => {
        e.preventDefault();
        const data = {}; fields().forEach(f => { data[f.dataset.field] = f.value === '' ? null : f.value; });
        for (const [k, msg] of [['transfer_datetime', 'Date & time of transfer is required.'], ['transfer_to', 'Say where she is transferred to.'], ['reason', 'A reason for the transfer is required.']]) {
            if (!data[k]) { alert(msg); form.querySelector(`[data-field="${k}"]`).focus(); return; }
        }
        const payload = { patient_id: patientId, data, ...(editingId && { id: editingId }) };
        saveBtn.disabled = true;
        try {
            const r = await (await fetch(API, { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(payload) })).json();
            if (r.ok) { bootstrap.Modal.getOrCreateInstance(modalEl).hide(); editingId = null; await load(); }
            else alert('Not saved: ' + (r.error || 'Unknown error'));
        } catch (err) { console.error(err); alert('Failed to save the transfer.'); }
        finally { saveBtn.disabled = false; }
    });

    load();
});
</script>
