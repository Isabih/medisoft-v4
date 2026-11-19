/* =============================================================================
   care/js/host-orientation.js — the Internal Orientation (patient transfer) dialog's behaviour, shared by
   the consultation pages (7 Oct 2026, code quality pass phase 6: one copy instead of an inline block in
   cpn/cpn.php, opd/opd-adult.php and maternity/maternity.php — they were identical bar whitespace).

   Works with care/sections/orientation-modal.php (the #internalOrientationModal markup, #hzXferMsg,
   #toServiceSelect, #transferReason, #hzXferGo). The page supplies window.HZ_XFER = {code, service, date}.
     openInternalOrientation()  — refuses with a message when no patient, else shows the modal
     submitTransferReason()     — validates service + reason, POSTs to APIs/opd/internal_transfer.php, reloads on success
     hzXferMsg(text, kind)      — the in-dialog message (a native alert() froze the page)
   Requires jQuery and `base_url`. Writes: the host endpoint only.
   ========================================================================== */
(function () {
    var X = window.HZ_XFER || { code: '', service: '', date: '' };

    function hzXferMsg(text, kind) {
        var m = document.getElementById('hzXferMsg'); if (!m) return;
        m.hidden = !text; m.textContent = text || '';
        m.className = 'hz-wl-dlg-msg' + (kind ? ' is-' + kind : '');
    }

    window.openInternalOrientation = function () {
        if (!X.code) { hzXferMsg('Please select a patient first.', 'err'); return; }
        hzXferMsg('');
        /* 6 Nov 2026: shown from the body, like the care popup's own dialogs. Left inside .hz-app the dialog (z-index 1065)
           sits under the backdrop (body > .modal-backdrop, 1070 - care/css/hearts.css), so it could not be clicked. */
        var m = document.getElementById('internalOrientationModal');
        if (m && m.parentNode !== document.body) document.body.appendChild(m);
        $('#internalOrientationModal').modal('show');
    };

    window.submitTransferReason = function () {
        var reason = document.getElementById('transferReason').value.trim();
        var to = document.getElementById('toServiceSelect').value;
        if (!to) { hzXferMsg('Choose the service to send this patient to.', 'err'); return; }
        if (!reason) { hzXferMsg('A reason is required for every transfer.', 'err'); return; }
        var data = { client_id: X.code, from_service_id: X.service, to_service_id: to, transfer_date: X.date, reason: reason };
        var go = document.getElementById('hzXferGo'); go.disabled = true;
        $.post(base_url + '../APIs/opd/internal_transfer.php', data)
            .done(function (response) {
                if (response.status === 'success') { $('#internalOrientationModal').modal('hide'); location.reload(); }
                else { go.disabled = false; hzXferMsg('Transfer NOT done: ' + (response.message || 'the server refused it.'), 'err'); }
            })
            .fail(function () { go.disabled = false; hzXferMsg('Transfer NOT done: the server could not be reached.', 'err'); });
    };

    window.hzXferMsg = hzXferMsg;
})();
