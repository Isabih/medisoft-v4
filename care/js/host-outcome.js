/* =============================================================================
   care/js/host-outcome.js — saves and restores the visit outcome (Résultat A/H/R/C/D) of the
   OPD-style consultation pages through the host endpoint APIs/opd/updateOutcomeSelection.php
   (7 Oct 2026, code quality pass phase 3: one copy instead of opd/js/opd.js + an inline script in cpn.php).

   Works with care/sections/outcome-opd.php: the block #hzOutcome carries data-date / data-client /
   data-service, the radios are name="outcome_selection" with ids pcm21–pcm25 (value = the id's number).
     on load    GET ?action=get&date&client&service   → {status:'success', selected: 21..25 | null} → tick the radio
     on change  GET ?value&date&client&service&type=radio  (the same request the pages always sent)
   Requires jQuery and `base_url` (both on every consultation page). Writes: the host endpoint only.
   ========================================================================== */
(function () {
    function outcomeBox() { return document.getElementById('hzOutcome'); }
    function visit() {
        var b = outcomeBox();
        return b ? { date: b.getAttribute('data-date'), client: b.getAttribute('data-client'), service: b.getAttribute('data-service') } : null;
    }

    /** Save one outcome (21–25) for the visit; kept global because older inline onclick handlers call it. */
    window.updateOutcomeSelection = function (selectedValue, date, client, service) {
        var v = visit() || {};
        $.ajax({
            url: base_url + '../APIs/opd/updateOutcomeSelection.php', type: 'GET',
            data: { value: selectedValue, date: date || v.date, client: client || v.client, service: service || v.service, type: 'radio' },
            success: function (r) { console.log('Outcome selection updated:', r); },
            error: function (x, t, e) { console.error('Outcome NOT saved: ' + e); }
        });
    };

    $(function () {
        var v = visit(); if (!v) return;
        // restore what was recorded for this visit
        $.ajax({
            url: base_url + '../APIs/opd/updateOutcomeSelection.php', type: 'GET',
            data: { action: 'get', date: v.date, client: v.client, service: v.service },
            success: function (r) {
                if (typeof r === 'string') { try { r = JSON.parse(r); } catch (e) { return; } }
                if (r && r.status === 'success' && r.selected !== null) $("input[name='outcome_selection'][id='pcm" + r.selected + "']").prop('checked', true);
            }
        });
        // save on choice (replaces the inline onclick of each radio)
        $(document).on('change', "#hzOutcome input[name='outcome_selection']", function () {
            if (this.checked) window.updateOutcomeSelection(parseInt(this.value, 10), v.date, v.client, v.service);
        });
    });
})();
