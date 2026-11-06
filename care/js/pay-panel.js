/* care/js/pay-panel.js
 *
 * Payment panel for the consultation pages that have no care modal (NCDs, the other services): the same
 * Cash / Irembo payment as the Invoice step of the care modal, on the same server rules.
 *
 *   <div id="hzPayPanel" data-client="9611" data-date="2026-11-01" data-service="1" data-api="../app/api/"></div>
 *
 * Everything that matters is decided by app/api/pay_visit.php (what is due, which insurance rules apply, the
 * TM ticket, the receipt); this file only shows it and sends the choice. It refreshes by itself when a line is
 * added or removed on the page, and never while a payment is being confirmed or waiting for Irembo.
 * No library needed. Styles: care/css/pay-panel.css.
 */
(function () {
    'use strict';

    function ready(fn) { if (document.readyState !== 'loading') fn(); else document.addEventListener('DOMContentLoaded', fn); }

    ready(function () {
        var root = document.getElementById('hzPayPanel');
        if (!root) return;
        var api = root.getAttribute('data-api') || '../app/api/';
        var client = root.getAttribute('data-client') || '';
        var date = root.getAttribute('data-date') || '';
        var service = parseInt(root.getAttribute('data-service'), 10) || 0;
        var method = 'CASH';
        try { var m0 = localStorage.getItem('hzPmMethod'); if (m0 === 'CASH' || m0 === 'IREMBO') method = m0; } catch (e) {}
        var stage = 'idle';          // idle | confirm | wait | done   (only 'idle' is refreshed)
        var data = null, pending = null, loadSeq = 0, timer = null;

        var nf = new Intl.NumberFormat('fr-FR', { maximumFractionDigits: 2 });
        function fr(v) { return nf.format(Number(v) || 0); }
        function esc(t) { return String(t == null ? '' : t).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); }
        function q(sel) { return root.querySelector(sel); }

        /* ---------------- data ---------------- */
        function load() {
            var my = ++loadSeq;
            fetch(api + 'pay_visit.php?action=quote&client_id=' + encodeURIComponent(client) + '&date=' + encodeURIComponent(date) + '&all=1', { credentials: 'same-origin' })
                .then(function (r) { return r.json(); })
                .then(function (d) {
                    if (my !== loadSeq) return;
                    if (!d || d.status !== 'success') throw new Error((d && d.message) || 'bad');
                    data = d; if (stage === 'idle') draw();
                })
                .catch(function (e) {
                    if (my !== loadSeq || stage !== 'idle') return;
                    root.innerHTML = '<div class="hzp-head"><h4>Payment</h4></div><div class="hzp-body"><div class="hzp-fail">The invoice could not be loaded, so no amount is shown. ' +
                        esc(e && e.message && e.message !== 'bad' ? e.message : 'Check with the cashier before telling the family what to pay.') +
                        ' <button type="button" class="hzp-btn" data-act="refresh">Try again</button></div></div>';
                });
        }
        function later() { clearTimeout(timer); timer = setTimeout(load, 700); }

        /* ---------------- drawing ---------------- */
        function draw() {
            var d = data, p = d.pay || {};
            var n = (d.orders_insured || []).length + (d.orders_not_insured || []).length + (d.orders_ambulance || []).length;
            var due = Number(p.due);
            var h = '<div class="hzp-head"><h4>Payment</h4>' +
                '<span class="hzp-chip ' + (d.paid ? 'is-paid' : 'is-due') + '">' + (d.paid ? 'paid' : (n ? 'not paid' : 'nothing billed')) + '</span>' +
                '<button type="button" class="hzp-link" data-act="refresh" title="Reload the invoice">Refresh</button></div><div class="hzp-body">';

            if (n) {
                h += '<table class="hzp-led"><tbody>' +
                    '<tr><td>Insurance</td><td>' + fr(d.total_insured) + ' Frw</td></tr>' +
                    '<tr><td>Patient</td><td>' + fr(d.total_not_insured) + ' Frw</td></tr>' +
                    (p.ticket_zero_order ? '' : '<tr><td>Ticket modérateur' + (p.ticket_pending ? ' <em>added when you pay</em>' : '') + '</td><td>' + fr(d.total_tm) + ' Frw</td></tr>') +
                    (Number(d.tm_ambulance) ? '<tr><td>Ambulance</td><td>' + fr(d.tm_ambulance) + ' Frw</td></tr>' : '') +
                    '<tr class="is-due"><td>Due today</td><td>' + fr(due) + ' Frw</td></tr></tbody></table>';
            }

            if (!n) {
                h += '<div class="hzp-none">Nothing billed yet, so there is nothing to pay.</div>';
            } else if (d.paid) {
                var r = d.last_receipt;
                h += '<div class="hzp-ok"><b>Settled' + (r ? ' · receipt ' + esc(r.receipt_id) : '') + '</b><span>' +
                     (r ? 'Paid ' + (r.method === 'IREMBO' ? 'with Irembo' + (r.invoice ? ' (invoice ' + esc(r.invoice) + ')' : '') : 'in cash') + '. ' : '') +
                     'These lines are closed.</span></div>' +
                     (r ? '<a class="hzp-btn hzp-wide" target="_blank" rel="noopener" href="' + api + '../../journal/receipt_copy.php?receipt=' + encodeURIComponent(r.receipt_id) +
                          '&client_id=' + encodeURIComponent(client) + '">Print receipt</a>' : '');
            } else if (!p.can_pay) {
                h += '<div class="hzp-none">' + esc(p.reason || 'This visit cannot be paid from here.') + '</div>';
            } else if (isNaN(due)) {
                h += '<div class="hzp-fail">The amount due could not be read, so no receipt can be issued from here.</div>';
            } else {
                h += '<div class="hzp-seg" role="group" aria-label="Payment method">' +
                       '<button type="button" data-act="method" data-m="CASH" class="' + (method === 'CASH' ? 'is-on' : '') + '"><b>Cash</b></button>' +
                       '<button type="button" data-act="method" data-m="IREMBO" class="' + (method === 'IREMBO' ? 'is-on' : '') + '"><b>Irembo</b><small>mobile money / card</small></button></div>' +
                     /* Cash box (amount received / change) hidden (2026-11-01): the receipt is issued for the amount due. */
                     '<div class="hzp-box" data-for="IREMBO"' + (method === 'IREMBO' ? '' : ' hidden') + '>' +
                       /* Payer phone field hidden (2026-11-01): pay_visit.php uses the patient's phone from the record, else a default. */
                       '<span class="hzp-note">The Irembo window opens. The receipt is issued once Irembo confirms the payment.</span></div>' +
                     '<p class="hzp-err" id="hzpErr" role="alert"></p>' +
                     '<button type="button" class="hzp-btn is-primary hzp-wide" data-act="go" id="hzpGo">' +
                       (method === 'CASH' ? 'Receive ' + fr(due) + ' Frw, issue receipt' : 'Pay ' + fr(due) + ' Frw with Irembo') + '</button>' +
                     '<details class="hzp-rules"><summary>How this amount is calculated</summary><ul>' +
                       (p.rules || []).map(function (x) { return '<li>' + esc(x) + '</li>'; }).join('') + '</ul></details>';
            }
            root.innerHTML = h + '</div>';
        }

        function setErr(t) { var e = q('#hzpErr'); if (e) e.textContent = t || ''; }
        function box(html) { root.innerHTML = '<div class="hzp-head"><h4>Payment</h4></div><div class="hzp-body">' + html + '</div>'; }
        function idle() { stage = 'idle'; load(); }

        function failed(msg) {
            stage = 'confirm';   // stays put (no auto refresh) until the user presses Back
            box('<div class="hzp-fail"><b>Not paid</b><span>' + esc(msg) + '</span><button type="button" class="hzp-btn hzp-wide" data-act="back">Back</button></div>');
        }
        function paid(title, text) {
            stage = 'done';
            box('<div class="hzp-ok"><b>' + esc(title) + '</b><span>' + esc(text) + '</span></div>');
            setTimeout(idle, 900);
        }

        /* ---------------- actions ---------------- */
        root.addEventListener('click', function (e) {
            var t = e.target.closest ? e.target.closest('[data-act]') : null;
            if (!t) return;
            var act = t.getAttribute('data-act');
            if (act === 'refresh' || act === 'back') { idle(); return; }
            if (act === 'method') {
                method = t.getAttribute('data-m');
                try { localStorage.setItem('hzPmMethod', method); } catch (x) {}
                draw(); return;
            }
            if (act === 'go') { start(); return; }
            if (act === 'no') { idle(); return; }
            if (act === 'yes') { pay(t); return; }
        });
        function start() {
            var p = data.pay, due = Number(p.due), choice;
            if (method === 'CASH') {
                choice = { method: 'CASH' };
            } else {
                if (Math.round(due) <= 0) { setErr('The amount due is 0 Frw, so there is nothing to pay by Irembo. Use Cash to close the visit.'); return; }
                choice = { method: 'IREMBO' };
            }
            pending = choice; stage = 'confirm';
            box('<div class="hzp-warn"><b>Issue the receipt for ' + fr(due) + ' Frw paid ' + (choice.method === 'CASH' ? 'in cash' : 'with Irembo') + '?</b><span>' +
                (p.ticket_pending ? 'The ' + fr(p.ticket_amount) + ' Frw ticket modérateur is added to the visit. ' : '') +
                (choice.method === 'IREMBO' ? 'The Irembo window opens next; the lines are settled only after Irembo confirms.' : 'Every line billed today is marked as settled and can no longer be edited or removed.') +
                '</span><div class="hzp-two"><button type="button" class="hzp-btn" data-act="no">Cancel</button><button type="button" class="hzp-btn is-primary" data-act="yes">Confirm payment</button></div></div>');
        }

        function pay(btn) {
            btn.disabled = true; btn.textContent = pending.method === 'IREMBO' ? 'Creating the Irembo invoice…' : 'Issuing receipt…';
            stage = 'wait';
            fetch(api + 'pay_visit.php', {
                method: 'POST', headers: { 'Content-Type': 'application/json' }, credentials: 'same-origin',
                body: JSON.stringify({ action: 'pay', client_id: client, date: date, service: service, method: pending.method, received: pending.received, phone: pending.phone })
            })
            .then(function (r) { return r.json(); })
            .then(function (res) {
                if (!res || res.status !== 'success') { failed((res && res.message) || 'The server did not confirm the payment.'); return; }
                if (pending.method === 'CASH') {
                    paid('Receipt ' + res.receipt_id + ' issued', res.total_items + ' line' + (res.total_items > 1 ? 's' : '') + ' settled in cash' + (res.change > 0 ? ' · change ' + fr(res.change) + ' Frw' : '') + '.');
                } else { irembo(res); }
            })
            .catch(function () { failed('The server could not be reached. Nothing was charged. Check with the cashier.'); });
        }

        /* Irembo: the invoice exists; show the Irembo window and issue the receipt only when Irembo confirms. */
        function irembo(res) {
            var inv = res && res.irembo && res.irembo.invoiceNumber;
            if (!inv) { failed('Irembo did not return an invoice number.'); return; }
            box('<div class="hzp-warn"><b>Waiting for Irembo…</b><span>Invoice ' + esc(inv) + '. Complete the payment in the Irembo window.</span></div>');
            fetch(api + 'irembo_public_settings.php', { credentials: 'same-origin' })
            .then(function (r) { return r.json(); })
            .then(function (k) {
                if (!k || k.status !== 'success' || !k.publicKey) throw new Error((k && k.message) || 'No Irembo public key is saved.');
                return new Promise(function (resolve, reject) {
                    if (window.IremboPay) return resolve(k.publicKey);
                    var s = document.createElement('script');
                    s.src = 'https://dashboard.irembopay.com/assets/payment/inline.js';
                    s.onload = function () { resolve(k.publicKey); };
                    s.onerror = function () { reject(new Error('The Irembo window could not be loaded. Check the internet connection.')); };
                    document.head.appendChild(s);
                });
            })
            .then(function (publicKey) {
                IremboPay.initiate({
                    publicKey: publicKey, invoiceNumber: inv, locale: IremboPay.locale.EN,
                    callback: function (err) {
                        if (err) { failed('The Irembo payment was not completed. Nothing is settled: try again, or choose Cash.'); return; }
                        fetch(api + 'confirm_irembo_payment.php', {
                            method: 'POST', headers: { 'Content-Type': 'application/json' }, credentials: 'same-origin',
                            body: JSON.stringify({ invoiceNumber: inv, client_id: client, date: date })
                        })
                        .then(function (r) { return r.json(); })
                        .then(function (c) {
                            if (c && c.status === 'success') paid('Receipt ' + c.receipt_id + ' issued', c.total_items + ' line' + (c.total_items > 1 ? 's' : '') + ' settled with Irembo.');
                            else failed('Irembo took the payment but the receipt could not be issued: ' + ((c && c.message) || 'unknown error') + '. Tell the cashier before the patient leaves.');
                        })
                        .catch(function () { failed('Irembo took the payment but the receipt could not be issued (server not reached). Tell the cashier before the patient leaves.'); });
                    }
                });
            })
            .catch(function (e) { failed(e && e.message ? e.message : 'Irembo could not be started.'); });
        }

        /* the page adds and removes lines by itself: look again, a moment after the last change */
        if ('MutationObserver' in window) {
            var mo = new MutationObserver(function () { if (stage === 'idle') later(); });
            ['ordersConsultTable', 'ordersExamTable', 'ordersDrugTable', 'ordersConsumTable', 'ordersActMedicalTable', 'ordersHospTable'].forEach(function (id) {
                var el = document.getElementById(id); if (el) mo.observe(el, { childList: true, subtree: true });
            });
        }
        load();
    });
})();
