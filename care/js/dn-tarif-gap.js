/* care/js/dn-tarif-gap.js — the Dental tariff gap page (care/dn-tarif-gap.php). Read only:
   one GET of api/dn_tarif_gap.php, two tables (missing, then present), CSV through the same API. */
(function () {
    var body = document.getElementById('hzTgBody'), kpis = document.getElementById('hzTgKpis'), cap = document.getElementById('hzTgCap');
    var csv = document.getElementById('hzTgCsv'), pr = document.getElementById('hzTgPrint');
    var esc = function (t) { return String(t == null ? '' : t).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); };
    var fr = function (v) { return v === null || v === undefined || v === '' ? '<span class="hz-muted">–</span>' : Number(v).toLocaleString('en-US', { maximumFractionDigits: 2 }); };
    var kpi = function (n, label, cls) { return '<div class="hz-rp-kpi ' + (cls || '') + '"><b>' + n + '</b><span>' + label + '</span></div>'; };
    pr.addEventListener('click', function () { window.print(); });

    function state(cls, icon, title, text) {
        body.innerHTML = '<div class="hz-rp-state ' + cls + '" role="status"><i class="fas ' + icon + '"></i><b>' + esc(title) + '</b>' + (text ? '<span>' + esc(text) + '</span>' : '') + '</div>';
    }

    fetch('api/dn_tarif_gap.php', { credentials: 'same-origin' })
        .then(function (r) { if (r.status === 401) throw new Error('auth'); if (!r.ok) throw new Error('http ' + r.status); return r.json(); })
        .then(function (d) {
            if (!d || d.status !== 'success') throw new Error((d && d.message) || 'bad answer');
            var c = d.counts;
            kpis.innerHTML = kpi(c.catalogue, 'eBuzima procedures', 'is-hero') + kpi(c.present, 'in Medisoft') + kpi(c.missing, 'missing', c.missing ? 'is-danger' : '');
            cap.innerHTML = c.missing ? '<b>' + c.missing + '</b> to be priced by management' : 'Every eBuzima Dentistry procedure exists in this catalogue';
            var miss = d.missing.map(function (m) {
                return '<tr><td class="hz-tg-no">' + m.no + '</td><td>' + esc(m.procedure) + '</td><td><span class="hz-badge hz-badge-danger">Missing</span> <small>not orderable until priced</small></td></tr>';
            }).join('');
            var pres = d.present.map(function (p) {
                return p.acts.map(function (a, i) {
                    return '<tr>' + (i ? '<td></td><td></td>' : '<td class="hz-tg-no">' + p.no + '</td><td>' + esc(p.procedure) + '</td>') +
                        '<td><span class="hz-badge hz-badge-success">In Medisoft</span> <small>#' + esc(a.act_id) + '</small> ' + esc(a.act) +
                        (a.speciality ? ' <small>· ' + esc(a.speciality) + '</small>' : '') + '</td>' +
                        ['ta', 'tb', 'tc', 'td', 'te'].map(function (k) { return '<td class="hz-tg-p">' + fr(a[k]) + '</td>'; }).join('') + '</tr>';
                }).join('');
            }).join('');
            body.innerHTML =
                (c.missing ? '<div class="hz-tg-h">Missing from Medisoft acts <b>' + c.missing + '</b></div>' +
                    '<div class="hz-rp-scroll"><table class="hz-rp-t"><thead><tr><th>#</th><th>eBuzima procedure</th><th>Status</th></tr></thead><tbody>' + miss + '</tbody></table></div>' : '') +
                (c.present ? '<div class="hz-tg-h">Already in Medisoft <b>' + c.present + '</b> <small>current prices, read from the act catalogue</small></div>' +
                    '<div class="hz-rp-scroll"><table class="hz-rp-t"><thead><tr><th>#</th><th>eBuzima procedure</th><th>Medisoft act</th><th class="hz-tg-p">ta</th><th class="hz-tg-p">tb</th><th class="hz-tg-p">tc</th><th class="hz-tg-p">td</th><th class="hz-tg-p">te</th></tr></thead><tbody>' + pres + '</tbody></table></div>' : '');
            csv.hidden = false; csv.removeAttribute('aria-disabled'); pr.disabled = false;
        })
        .catch(function (e) {
            if (e.message === 'auth') state('is-err', 'fa-lock', 'Your session has expired', 'Sign in again, then reload this page.');
            else state('is-err', 'fa-exclamation-triangle', 'The comparison could not be loaded', 'Nothing is known about the gap right now: do not take an empty page as "nothing missing". (' + e.message + ')');
        });
})();
