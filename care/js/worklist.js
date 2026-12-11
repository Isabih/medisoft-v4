/* =============================================================================
   care/js/worklist.js — the queue worklist page (PCIME, OPD adults and siblings, Maternity).
   Moved out of worklist.php on 7 Oct 2026 (code quality pass, phase 2); the code is the page's
   inline script unchanged. The page passes what differs per service in window.HZ_WL:
     { service: <id>, profile: <$hz_wl — title, wording, care page, age groups, vitals columns>,
       hasServices: <bool — the row menu offers "Transfer to"> }
   and `base_url` (BASE_URL). Reads api/worklist.php (+ api/patient_search.php for the register
   search); writes through the host endpoints only (transfer, mark complete), as before.
   The ANC queue (service 2) does not load this file: sections/worklist-anc.php renders the
   reference ANC worklist with js/anc-dash.js.
   ========================================================================== */
(function () {
    var SERVICE = window.HZ_WL.service;
    var WL = window.HZ_WL.profile;
    var GROUP_LABEL = {};
    WL.groups.forEach(function (g) { GROUP_LABEL[g.k] = g.label; });
    function many(n) { return n === 1 ? WL.one : WL.many; }
    /* Everything from the server that reaches innerHTML goes through here.
       Patient and insurance names come from the host register, which does
       not sanitise them. The apostrophe is escaped so the result is also
       safe inside a single-quoted attribute. */
    var esc = function (t) {
        return String(t === null || t === undefined ? '' : t)
            .replace(/[&<>"']/g, function (c) {
                return ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[c];
            });
    };
    var dash = '<span class="hz-wl-none">&ndash;</span>';
    var dateEl = document.getElementById('hzWlDate');
    var body = document.getElementById('hzWlBody');
    var bar = document.getElementById('hzWlBar');
    var caption = document.getElementById('hzWlCaption');
    var search = document.getElementById('hzWlSearch');

    var state = { rows: [], counts: null, filter: 'all', q: '', terms: [], sort: 'triage', page: 1, per: 7, group: null };

    /* Search matching, identical to the report page's: lower-cased and
       accent-stripped on both sides so "uwase" finds "Uwasé", and split into
       words so "pam 522" matches in any order. */
    function norm(t) {
        return String(t == null ? '' : t).toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, '');
    }
    function terms(q) { return norm(q).split(/\s+/).filter(Boolean); }
    var TODAY = (function () { var n = new Date();
        return n.getFullYear() + '-' + String(n.getMonth() + 1).padStart(2, '0') + '-' + String(n.getDate()).padStart(2, '0'); })();

    function bandLabel(g) {
        if (GROUP_LABEL[g]) return GROUP_LABEL[g];
        return g === 'Adult' ? 'Over 5' : (g === 'Under5' ? 'Under 5' : g);
    }

    function ageLabel(days) {
        if (days === null || days === undefined) return dash;
        if (days < 60) return days + ' day' + (days === 1 ? '' : 's');
        var m = Math.floor(days / 30.4375);
        if (m < 24) return m + ' month' + (m === 1 ? '' : 's');
        return Math.floor(days / 365.25) + ' yr';
    }

    var wlPaths = {
        all:       'M3.5 5.5h13M3.5 10h13M3.5 14.5h13',
        emergency: 'M10 3.4 2.9 16.1h14.2ZM10 8.2v3.3M10 13.9h.01',
        priority:  'M5.2 3v14.2M5.2 4.1h9.3l-2.1 3 2.1 3H5.2',
        untriaged: 'M7.4 4H5.8A1.6 1.6 0 0 0 4.2 5.6v9.8A1.6 1.6 0 0 0 5.8 17h8.4a1.6 1.6 0 0 0 1.6-1.6V5.6A1.6 1.6 0 0 0 14.2 4h-1.6M7.4 2.7h5.2v2.6H7.4ZM10 8.6v3.6M8.2 10.4h3.6',
        labs:      'M8.1 2.6v5.1L4 15.1A1.6 1.6 0 0 0 5.4 17.5h9.2a1.6 1.6 0 0 0 1.4-2.4L11.9 7.7V2.6M6.9 2.6h6.2M6.2 12.3h7.6',
        open:      'M2.6 10h3.1l1.9-4.6 3 9.2 1.9-4.6h4.9',
        completed: 'M17.2 9.3V10a7.2 7.2 0 1 1-4.3-6.6M17.4 4.6 10 12l-2.2-2.2',
        any:       'M10 2.8 3 6.3l7 3.5 7-3.5ZM3 10l7 3.5 7-3.5M3 13.7l7 3.5 7-3.5'
    };
    function ico(key) {
        if (!wlPaths[key]) return '';
        return '<svg class="hz-wl-ico" viewBox="0 0 20 20" aria-hidden="true"><path d="' + wlPaths[key] + '"/></svg>';
    }

    function seg(group, items) {
        return '<div class="hz-wl-fg" data-g="' + group + '">' + items.map(function (it) {
            var count = (it.n === null || it.n === undefined) ? '' : '<b' + (it.tone ? ' class="is-' + it.tone + '"' : '') + '>' + it.n + '</b>';
            var cls = (it.on ? 'is-on' : '') + (it.tone ? (it.on ? ' ' : '') + 'has-' + it.tone : '');
            return '<button type="button" data-v="' + it.v + '"' +
                (cls ? ' class="' + cls + '"' : '') + (it.hint ? ' title="' + it.hint + '"' : '') + '>' +
                (it.dot ? '<i class="hz-wl-dot is-' + it.dot + '"></i>' : ico(it.icon || it.v)) +
                '<span>' + it.label + '</span>' + count + '</button>';
        }).join('') + '</div>';
    }

    function drawBar() {
        var c = state.counts;
        if (!c) { bar.innerHTML = ''; return; }
        var f = state.filter, g = c.groups || {};
        var status = [
            { v: 'all',       label: 'All',        n: c.total,     on: f === 'all' },
            { v: 'emergency', label: 'Emergency',  n: c.emergency, on: f === 'emergency', tone: c.emergency > 0 ? 'danger' : '' },
            { v: 'priority',  label: 'Priority',   n: c.priority,  on: f === 'priority' },
            { v: 'untriaged', label: 'To triage',  n: c.untriaged, on: f === 'untriaged' },
            { v: 'labs',      label: 'Labs',
              n: (c.labs_any || 0) === 0 ? 0 : (c.labs_results || 0) + '/' + c.labs_any,
              tone: (c.labs_results || 0) > 0 ? 'back' : '',
              on: f === 'labs',
              hint: (c.labs_any || 0) === 0 ? 'No labs ordered today'
                  : (c.labs_results || 0) + ' of ' + c.labs_any + ' ' + many(c.labs_any) + ' have results back' },
            { v: 'open',      label: 'Open',       n: c.total - c.completed, on: f === 'open', hint: 'Not completed yet' },
            { v: 'completed', label: 'Done',       n: c.completed, on: f === 'completed' }
        ];
        var order = WL.groups.map(function (x) { return x.k; });
        Object.keys(g).forEach(function (k) { if (order.indexOf(k) === -1 && g[k] > 0) order.push(k); });
        var meta = {};
        WL.groups.forEach(function (x) { meta[x.k] = x; });
        var cat = [{ v: '', label: 'Any age', n: null, on: !state.group, icon: 'any' }].concat(order.filter(function (k) {
            return k in g;
        }).map(function (k) {
            var m = meta[k] || {};
            /* the IMCI bands are real colours, so they get a true colour sample;
               the adult chips are age ranges and get no swatch */
            return { v: k, label: bandLabel(k), n: g[k], on: state.group === k,
                     dot: (m.dot || !meta[k]) ? k.toLowerCase() : '',
                     hint: m.hint || (k === 'Unknown' ? 'Date of birth could not be read' : 'Outside these age groups') };
        }));
        bar.innerHTML = seg('status', status) + '<span class="hz-wl-div"></span>' + seg('group', cat);
    }

    function match(r) {
        if (state.group && r.group !== state.group) return false;
        if (state.filter === 'emergency' && r.severity !== 'emergency') return false;
        if (state.filter === 'priority' && r.severity !== 'priority') return false;
        if (state.filter === 'untriaged' && r.triaged) return false;
        if (state.filter === 'labs' && !r.labs) return false;
        if (state.filter === 'open' && r.completed) return false;
        if (state.filter === 'completed' && !r.completed) return false;
        if (state.terms.length) {
            var hay = norm(r.name + ' ' + (r.registered_name || '') + ' ' + (r.beneficiary || '') +
                           ' ' + (r.upid || '') + ' ' + (r.patient_id || '') + ' ' + r.client_id);
            for (var t = 0; t < state.terms.length; t++) {
                if (hay.indexOf(state.terms[t]) === -1) return false;   // every word must appear
            }
        }
        return true;
    }

    function vitalsCell(r) {
        if (!r.triaged) return '<span class="hz-wl-untriaged">not triaged</span>';
        var v = r.vitals, bits = [];
        var lvlOf = function (kind) {
            var f = r.flags.filter(function (x) { return x.kind === kind; })[0];
            return f ? f.level : null;
        };
        var add = function (label, val, unit, kind) {
            if (val === null) return;
            var lvl = kind ? lvlOf(kind) : null;
            bits.push('<span' + (lvl ? ' class="is-' + lvl + '"' : '') + '>' + label +
                      ' <b>' + val + '</b>' + (unit || '') + '</span>');
        };
        WL.vitals.forEach(function (c) {
            if (c[1] === 'bp') {
                /* one reading, two numbers: show 150/– rather than drop a half */
                if (v.sbp === null && v.dbp === null) return;
                add(c[0], (v.sbp === null ? '–' : v.sbp) + '/' + (v.dbp === null ? '–' : v.dbp), '', 'bp');
            } else {
                add(c[0], v[c[1]] === undefined ? null : v[c[1]], c[2], c[1] === 'weight' ? null : c[1]);
            }
        });
        return bits.length ? '<div class="hz-wl-vitals">' + bits.join('') + '</div>' : dash;
    }

    /* A row with no flag reads "clear" -- but only for what was graded. When
       the date of birth cannot be read, heart rate, breathing rate and blood
       pressure are not graded at all, and the row says so rather than
       letting "clear" imply they were checked. */
    function flagsCell(r) {
        var out = r.flags.map(function (f) {
            return '<span class="hz-wl-flag is-' + esc(f.level) + '"><span>' + esc(f.text) + '</span></span>';
        }).join('');
        var v = r.vitals || {};
        if (r.rules === 'unknown-age' && (v.hr != null || v.resp != null || v.sbp != null || v.dbp != null)) {
            out += '<span class="hz-wl-ok" title="The date of birth on file could not be read, so the age-dependent limits were not applied.">age unknown: HR, RR, BP not graded</span>';
        } else if (!r.flags.length) {
            out = r.triaged ? '<span class="hz-wl-ok"' + (WL.clearHint ? ' title="' + esc(WL.clearHint) + '"' : '') + '>' + esc(WL.clear || 'clear') + '</span>' : dash;
        }
        return out;
    }

    function labsCell(r) {
        if (!r.labs) return dash;                       /* none ordered: not a zero */
        var back = r.labs.results || 0, out = r.labs.awaiting || 0;
        if (out === 0) return '<span class="hz-wl-lab is-ready">all ' + r.labs.n + ' back</span>';
        if (back > 0) return '<span class="hz-wl-lab is-back">' + back + ' of ' + r.labs.n + ' back</span>';
        return '<span class="hz-wl-lab is-pending">' + out + ' pending</span>';
    }

    function waitCell(r) {
        var arrived = r.arrived_at ? String(r.arrived_at).replace(' ', 'T') : null;
        var clock = r.time ? esc(r.time) : dash;
        if (r.completed) return '<span class="hz-wl-time">' + clock + '</span>';
        if (!arrived || dateEl.value !== TODAY) return '<span class="hz-wl-time">' + clock + '</span>';
        var mins = Math.floor((Date.now() - new Date(arrived).getTime()) / 60000);
        if (isNaN(mins) || mins < 0) return '<span class="hz-wl-time">' + clock + '</span>';
        var txt = mins < 60 ? mins + 'm' : Math.floor(mins / 60) + 'h ' + (mins % 60) + 'm';
        var cls = mins >= 120 ? ' is-long' : (mins >= 60 ? ' is-mid' : '');
        return '<span class="hz-wl-wait' + cls + '">' + txt + '</span><em class="hz-wl-time">' + (r.time ? esc(r.time) : '') + '</em>';
    }

    function queueCell(r) {
        if (!r.queue) return dash;
        var from = r.queue_from === 'triage' ? 'Joined at triage' : (r.queue_from === 'reception' ? 'Joined at reception' : '');
        var when = r.arrived_from ? String(r.arrived_from).slice(11, 16) : '';
        var tip = from + (when ? ' at ' + when : '');
        var tok = (r.token !== null && r.token !== r.queue) ? '<em class="hz-wl-toksrc">tok ' + r.token + '</em>' : '';
        return '<span class="hz-wl-qn' + (r.queue_from === 'triage' ? ' is-triage' : '') + '"'
             + (tip ? ' title="' + esc(tip) + '"' : '') + '>' + r.queue + '</span>' + tok;
    }
    /* Sort order for "Sickest first". The rule the nurses asked for: anyone
       who could deteriorate comes before anyone who is merely waiting.
       Untriaged outranks labs-pending because an unmeasured patient might be
       an emergency nobody has seen yet, while a patient waiting on a result
       has at least been assessed. Completed visits sink to the bottom. */
    function rank(r) {
        if (r.completed) return 5;
        if (r.severity === 'emergency') return 0;
        if (r.severity === 'priority') return 1;
        if (!r.triaged) return 2;
        if (r.labs && r.labs.awaiting > 0) return 3;
        return 4;
    }
    function ordered(list) {
        var l = list.slice();
        if (state.sort === 'queue') {
            l.sort(function (a, b) { return (a.queue || 9e9) - (b.queue || 9e9); });
            return l;
        }
        l.sort(function (a, b) {
            var d = rank(a) - rank(b);
            if (d) return d;
            return (a.queue || 9e9) - (b.queue || 9e9);
        });
        return l;
    }

    function drawPager(total, from, to, pages) {
        var foot = document.getElementById('hzWlFoot');
        foot.hidden = false;
        var manyPages = pages > 1 && state.per !== 0;
        var btn = function (p, label, dis, on) {
            return '<button type="button" class="hz-wl-pg' + (on ? ' is-on' : '') + '" data-p="' + p + '"' +
                   (dis ? ' disabled' : '') + '>' + label + '</button>';
        };
        var nums = '';
        if (manyPages) {
            var win = [];
            for (var i = 1; i <= pages; i++) {
                if (i === 1 || i === pages || Math.abs(i - state.page) <= 1) win.push(i);
            }
            var last = 0;
            win.forEach(function (i) {
                if (last && i - last > 1) nums += '<span class="hz-wl-gap">…</span>';
                nums += btn(i, i, false, i === state.page);
                last = i;
            });
        }
        foot.innerHTML =
            '<div class="hz-wl-showing">Showing <b>' + from + '\u2013' + to + '</b> of <b>' + total + '</b></div>' +
            (manyPages
                ? '<div class="hz-wl-pages">' +
                    btn(state.page - 1, '\u2190 Prev', state.page <= 1, false) + nums +
                    btn(state.page + 1, 'Next \u2192', state.page >= pages, false) +
                  '</div>'
                : '<div class="hz-wl-pages"></div>') +
            '<label class="hz-wl-per">Rows <select id="hzWlPer">' +
                [7, 10, 25, 50, 100].map(function (n) { return '<option value="' + n + '"' + (state.per === n ? ' selected' : '') + '>' + n + '</option>'; }).join('') +
                '<option value="0"' + (state.per === 0 ? ' selected' : '') + '>All</option>' +
            '</select></label>';
    }


    /* Open the selected patient's medical history. */
    document.getElementById('hzWlBody').addEventListener(
        'click', function (event) {
            var trigger = event.target.closest(
                '[data-hz-history-id]'
            );

            if (!trigger || !this.contains(trigger)) return;

            event.preventDefault();
            event.stopPropagation();

            var patient = state.rows.find(function (row) {
                return String(row.client_id) ===
                    trigger.dataset.hzHistoryId;
            });

            if (!patient || !window.HzWorklistHistory) return;

            window.HzWorklistHistory.open({
                client_id: patient.client_id,
                name: patient.name,
                insurance: patient.insurance,
                date: document.getElementById('hzWlDate').value,
                service: window.HZ_WL.profile.label,
                triaged: patient.triaged,
                completed: patient.completed
            }, trigger);
        }, true
    );

    function draw() {
        drawBar();
        var all = ordered(state.rows.filter(match));
        var total = all.length;
        var pages = state.per === 0 ? 1 : Math.max(1, Math.ceil(total / state.per));
        if (state.page > pages) state.page = pages;
        if (state.page < 1) state.page = 1;
        var start = state.per === 0 ? 0 : (state.page - 1) * state.per;
        var shown = state.per === 0 ? all : all.slice(start, start + state.per);
        caption.innerHTML = total === state.rows.length
            ? '<b>' + total + '</b> patient' + (total === 1 ? '' : 's')
            : '<b>' + total + '</b> of ' + state.rows.length + ' shown';
        var foot = document.getElementById('hzWlFoot');
        if (!state.rows.length) {
            foot.hidden = true; foot.innerHTML = '';
            body.innerHTML = '<div class="hz-wl-msg">No ' + WL.many + ' were queued for ' + esc(WL.label) + ' on this date.' +
                (state.recent && state.recent.length
                    ? '<div class="hz-wl-recent">Recent days with patients: ' + state.recent.map(function (d) {
                          return '<button type="button" class="hz-wl-day" data-d="' + d.d + '">' + d.d + ' <i>' + d.n + '</i></button>';
                      }).join('') + '</div>'
                    : '') + '</div>';
            return;
        }
        if (!shown.length) {
            foot.hidden = true; foot.innerHTML = '';
            /* name the search term when there is one: "nothing matches this
               filter" is confusing when the nurse is looking at a typo */
            body.innerHTML = '<div class="hz-wl-msg">' + (state.q
                ? 'Nothing in this list matches \u201c' + esc(state.q) + '\u201d.'
                : 'Nothing matches this filter.') + '</div>';
            return;
        }

        var prevRank = null;
        body.innerHTML = '<table class="hz-wl-t"><thead><tr>' +
            '<th class="hz-wl-tok" title="Queue number: first in, first served, counted from reception or triage, whichever came first">#</th><th>Patient</th><th class="hz-wl-agec">Age</th>' +
            '<th>Triage vitals</th><th>Needs attention</th><th>Labs</th><th class="hz-wl-waitc">Waiting</th><th></th>' +
            '</tr></thead><tbody>' + shown.map(function (r) {
                var band = '';
                if (state.sort === 'triage') {
                    var rk = rank(r);
                    if (rk !== prevRank) {
                        var titles = ['Emergency: see now', 'Priority', 'Awaiting triage', 'Waiting on labs', 'Routine', 'Completed'];
                        band = '<tr class="hz-wl-band is-r' + rk + '"><td colspan="8">' + titles[rk] + '</td></tr>';
                        prevRank = rk;
                    }
                }
                return band + '<tr class="hz-wl-r' + (r.severity ? ' is-' + r.severity : '') + (r.completed ? ' is-done' : '') + '">' +
                    '<td class="hz-wl-tok">' + queueCell(r) + '</td>' +
                    '<td class="hz-wl-p"><div class="hz-wl-nm"><button type="button" class="hz-history-trigger" data-hz-history-id="' + esc(r.client_id) + '"><b>' + esc(r.name) + '</b></button><span class="hz-wl-id" title="Patient code">Code ' + esc(r.client_id) + '</span></div>' +
                        '<em>' + [r.upid, r.sex, r.insurance].filter(Boolean).map(esc).join(' · ') + '</em>' + extraCell(r) + ipdCell(r) + '</td>' +
                    '<td class="hz-wl-agec">' + ageLabel(r.age_days) +
                        '<span class="hz-wl-grp is-' + esc(r.group).toLowerCase() + '">' + esc(bandLabel(r.group)) + '</span></td>' +
                    '<td>' + vitalsCell(r) + '</td>' +
                    '<td class="hz-wl-flags">' + flagsCell(r) + '</td>' +
                    '<td>' + labsCell(r) + '</td>' +
                    '<td class="hz-wl-waitc" data-cid="' + r.client_id + '">' + waitCell(r) + '</td>' +
                    '<td class="hz-wl-go"><a class="hz-btn hz-btn-sm ' + (r.completed ? '' : 'hz-btn-primary') + '" href="' + WL.care + '?service=' +
                        SERVICE + '&client_id=' + r.client_id + '&date=' + encodeURIComponent(dateEl.value) + '">' +
                        (r.completed ? 'Review' : 'Open care') + '</a>' +
                        '<button type="button" class="hz-wl-more" data-cid="' + r.client_id +
                        '" aria-haspopup="menu" aria-expanded="false" aria-label="More actions for ' + esc(r.name) + '">' +
                        '<svg viewBox="0 0 20 20" aria-hidden="true"><circle cx="4.5" cy="10" r="1.5"/><circle cx="10" cy="10" r="1.5"/><circle cx="15.5" cy="10" r="1.5"/></svg>' +
                        '</button></td>' +
                    '</tr>';
            }).join('') + '</tbody></table>';
        drawPager(total, start + 1, start + shown.length, pages);
    }

    /* Background refresh. The list keeps itself current without the nurse doing
       anything: poll while the tab is visible, redraw only when the data actually
       changed, and never redraw out from under someone who is mid-action. */
    var poll = { ms: 30000, timer: null, sig: null, fails: 0, lastOk: null, pending: false };

    function busy() {
        if (document.getElementById('hzWorklistHistory')?.open)
            return true;
        return !menu.hidden
            || !xfer.hidden || !done.hidden
            || document.activeElement === search
            || (regBox && regBox.innerHTML !== '' && search.value.trim() !== '');
    }
    function sigOf(d) { return JSON.stringify(d.rows) + '|' + JSON.stringify(d.counts); }

    function refreshWaits() {
        if (dateEl.value !== TODAY) return;
        var by = {};
        state.rows.forEach(function (r) { by[r.client_id] = r; });
        body.querySelectorAll('td.hz-wl-waitc[data-cid]').forEach(function (td) {
            var r = by[td.dataset.cid];
            if (r) td.innerHTML = waitCell(r);
        });
    }

    function staleNote() {
        var el = document.getElementById('hzWlStale');
        if (poll.fails < 3) { if (el) el.remove(); return; }
        if (!el) {
            el = document.createElement('span');
            el.id = 'hzWlStale';
            el.className = 'hz-wl-stale';
            caption.parentNode.insertBefore(el, caption.nextSibling);
        }
        el.textContent = 'not updating \u00b7 last refreshed ' + (poll.lastOk || '\u2013');
        el.title = 'The background refresh has failed ' + poll.fails + ' times. The list below may be out of date.';
    }

    function schedule() {
        clearTimeout(poll.timer);
        poll.timer = setTimeout(tick, poll.ms);
    }
    function tick() {
        if (document.visibilityState !== 'visible') { schedule(); return; }
        if (document.querySelector('.hz-wl-go a.is-opening')) { schedule(); return; }   // 8 Dec 2026: a consultation is opening: no redraw under it
        load({ silent: true }).then(schedule, schedule);
    }
    document.addEventListener('visibilitychange', function () {
        if (document.visibilityState === 'visible') { clearTimeout(poll.timer); tick(); }
    });

    /* Profile 'extra' (Dentistry, 14 Oct 2026; Eye-care, 22 Oct 2026): per-patient chips from a read-only endpoint, merged here so
       api/worklist.php is untouched. A failed or partial read shows no chip -- never a made-up one. */
    var extra = { date: null, rows: {}, available: false, sig: '' };
    function loadExtra(date) {
        if (!WL.extra) return;
        fetch(base_url + WL.extra + '?service=' + SERVICE + '&date=' + encodeURIComponent(date))
            .then(function (r) { return r.json(); })
            .then(function (d) {
                if (!d || d.status !== 'success') throw new Error(d && d.message ? d.message : 'bad');
                var sig = JSON.stringify(d.rows) + d.available;
                if (extra.date === date && extra.sig === sig) return;
                extra = { date: date, rows: d.rows || {}, available: !!d.available, sig: sig };
                var y = window.scrollY; draw(); window.scrollTo(0, y);
            })
            .catch(function (e) {
                extra = { date: date, rows: {}, available: false, sig: '' };
                if (window.console) console.warn('worklist: ' + (WL.extraLabel || 'extra') + ' chips not loaded (' + e.message + ')');
            });
    }
    function extraCell(r) {
        if (!WL.extra || extra.date !== dateEl.value) return '';
        var x = extra.rows[r.client_id]; if (!x) return '';
        /* Nutrition (16 Oct 2026, PLANS/09-nutrition): a row may carry ready chips {text, cls, title}; cls is one of
           the hz-badge colours. Dentistry rows carry no chips and keep the branch below. */
        if (Array.isArray(x.chips)) {
            return x.chips.length ? '<span class="hz-wl-xchips">' + x.chips.map(function (c) {
                var cls = /^(info|muted|success|warning|danger)$/.test(c.cls) ? c.cls : 'muted';
                return '<span class="hz-badge hz-badge-' + cls + '"' + (c.title ? ' title="' + esc(c.title) + '"' : '') + '>' + esc(c.text) + '</span>';
            }).join('') + '</span>' : '';
        }
        var out = x.kind === 'followup'
            ? '<span class="hz-badge hz-badge-info" title="Last ' + esc(WL.label) + ' visit ' + esc(x.previous_visit || '') + '">Follow-up</span>'
            : '<span class="hz-badge hz-badge-muted" title="No earlier ' + esc(WL.label) + ' visit on record">New</span>';
        if (x.rdv_expected) {
            var st = { on_time: ['hz-badge-success', 'on time'], late: ['hz-badge-warning', 'came late'], early: ['hz-badge-info', 'came early'] }[x.rdv_expected_state] || ['hz-badge-muted', ''];
            out += '<span class="hz-badge ' + st[0] + '" title="RDV given at the last visit">RDV ' + esc(x.rdv_expected) + (st[1] ? ' · ' + st[1] : '') + '</span>';
        }
        if (x.rdv_set) out += '<span class="hz-badge hz-badge-muted" title="Next RDV recorded today">Next RDV ' + esc(x.rdv_set) + '</span>';
        return '<span class="hz-wl-xchips">' + out + '</span>';
    }

    /* Inpatient bed chip for any queue. A missing table or a failed read shows nothing. */
    var ipdExtra = { date: null, rows: {}, available: false, sig: '' };
    function chipHtml(chips) {
        return chips.map(function (c) {
            var cls = /^(info|muted|success|warning|danger)$/.test(c.cls) ? c.cls : 'muted';
            return '<span class="hz-badge hz-badge-' + cls + '"' + (c.title ? ' title="' + esc(c.title) + '"' : '') + '>' + esc(c.text) + '</span>';
        }).join('');
    }
    function loadIpd(date) {
        fetch(base_url + 'api/ipd_worklist_extra.php?date=' + encodeURIComponent(date))
            .then(function (r) { return r.json(); })
            .then(function (d) {
                if (!d || d.status !== 'success') throw new Error('bad');
                var sig = JSON.stringify(d.rows) + d.available;
                if (ipdExtra.date === date && ipdExtra.sig === sig) return;
                ipdExtra = { date: date, rows: d.rows || {}, available: !!d.available, sig: sig };
                var y = window.scrollY; draw(); window.scrollTo(0, y);
            })
            .catch(function () { ipdExtra = { date: date, rows: {}, available: false, sig: '' }; });
    }
    function ipdCell(r) {
        if (ipdExtra.date !== dateEl.value || !ipdExtra.available) return '';
        var x = ipdExtra.rows[r.client_id] || ipdExtra.rows[String(r.client_id)];
        if (!x || !Array.isArray(x.chips) || !x.chips.length) return '';
        return '<span class="hz-wl-xchips">' + chipHtml(x.chips) + '</span>';
    }

    function load(opts) {
        opts = opts || {};
        if (!opts.silent) {
            body.innerHTML = '<div class="hz-wl-msg">Loading the queue&hellip;</div>';
            bar.innerHTML = '';
            caption.textContent = 'Loading…';
        }
        return fetch(base_url + 'api/worklist.php?service=' + SERVICE + '&date=' + encodeURIComponent(dateEl.value))
            .then(function (r) { return r.json(); })
            .then(function (d) {
                if (!d || d.status !== 'success') throw new Error(d && d.message ? d.message : 'bad');
                poll.fails = 0;
                poll.lastOk = new Date().toTimeString().slice(0, 5);
                staleNote();

                var sig = sigOf(d);
                if (opts.silent) {
                    if (sig === poll.sig) { refreshWaits(); loadExtra(dateEl.value); loadIpd(dateEl.value); return; }   // nothing moved (extra chips can still change)
                    if (busy()) { poll.pending = true; return; }        // wait for them to finish
                }
                poll.sig = sig;
                poll.pending = false;

                state.rows = d.rows || [];
                state.counts = d.counts;
                if (!opts.silent) state.page = 1;
                state.recent = d.recent_days || [];
                var meta = document.getElementById('hzWlMeta');
                if (meta) {
                    var p = dateEl.value.split('-');
                    var when = new Date(+p[0], +p[1] - 1, +p[2]).toLocaleDateString(undefined,
                        { weekday: 'long', day: 'numeric', month: 'long', year: 'numeric' });
                    var n = state.rows.length;
                    meta.textContent = WL.label + ' \u00b7 ' + when + ' \u00b7 ' +
                        (n ? n + ' ' + many(n) + ' queued' : 'no ' + WL.many + ' queued');
                }
                if (opts.silent) {
                    var y = window.scrollY;
                    draw();
                    window.scrollTo(0, y);
                } else {
                    draw();
                }
                loadExtra(dateEl.value);
                loadIpd(dateEl.value);
            })
            .catch(function () {
                if (opts.silent) {
                    /* a blip: keep the last good list rather than blanking it, but say
                       so once the failures stop looking like a blip */
                    poll.fails++;
                    staleNote();
                    return;
                }
                state.rows = []; state.counts = null;
                bar.innerHTML = '';
                caption.textContent = '';
                body.innerHTML = '<div class="hz-wl-msg is-err">The worklist could not be loaded, so no numbers are shown. ' +
                    'Check the connection and refresh. Do not assume the queue is empty.</div>';
            });
    }

    bar.addEventListener('click', function (e) {
        var b = e.target.closest('button[data-v]'); if (!b) return;
        var which = b.parentElement.dataset.g;
        if (which === 'status') state.filter = b.dataset.v;
        else state.group = b.dataset.v || null;
        state.page = 1;
        draw();
    });

    /* pager: page buttons and the rows-per-page choice */
    document.getElementById('hzWlFoot').addEventListener('click', function (e) {
        var b = e.target.closest('.hz-wl-pg'); if (!b || b.disabled) return;
        state.page = parseInt(b.dataset.p, 10) || 1;
        draw();
        document.querySelector('.hz-wl-panel').scrollIntoView({ block: 'start', behavior: 'smooth' });
    });
    document.getElementById('hzWlFoot').addEventListener('change', function (e) {
        if (e.target.id !== 'hzWlPer') return;
        state.per = parseInt(e.target.value, 10);
        state.page = 1;
        draw();
    });
    /* 8 Dec 2026: Open care / Review answer at once. On a busy computer the consultation page can take a few seconds to
       come; without a sign the user clicked again or went back, which started the load over. The first click shows
       "Opening..." and further clicks are ignored; a page restored with Back gets its buttons back. */
    body.addEventListener('click', function (e) {
        var a = e.target.closest('.hz-wl-go a.hz-btn'); if (!a) return;
        /* 10 Dec 2026: PCIME takes children up to WL.max_age_years (5); an older patient is not opened here but offered a
           transfer to OPD (the server refuses too: pcmi/pcmi.php). */
        if (WL.max_age_years != null) {
            var m1 = (a.getAttribute('href') || '').match(/[?&]client_id=([^&]+)/);
            var r1 = m1 ? state.rows.find(function (x) { return String(x.client_id) === decodeURIComponent(m1[1]); }) : null;
            if (r1 && r1.age_years != null && r1.age_years > WL.max_age_years) { e.preventDefault(); tooOldForService(r1); return; }
        }
        if (e.ctrlKey || e.metaKey || e.shiftKey || e.button > 0) return;      // new tab / window: leave it alone
        if (a.classList.contains('is-opening')) { e.preventDefault(); return; }
        a.classList.add('is-opening'); a.setAttribute('aria-busy', 'true');
        a.dataset.label = a.textContent; a.textContent = 'Opening\u2026';
        a.style.opacity = '.7'; a.style.cursor = 'progress'; document.body.style.cursor = 'progress';
    });
    window.addEventListener('pageshow', function () {
        document.body.style.cursor = '';
        [].forEach.call(document.querySelectorAll('.hz-wl-go a.is-opening'), function (a) {
            a.classList.remove('is-opening'); a.removeAttribute('aria-busy'); a.textContent = a.dataset.label || a.textContent;
            a.style.opacity = ''; a.style.cursor = '';
        });
    });
    body.addEventListener('click', function (e) {
        var d = e.target.closest('.hz-wl-day'); if (!d) return;
        dateEl.value = d.dataset.d; load();
    });
    
    var regBox = document.getElementById('hzWlReg');
    var clearBtn = document.getElementById('hzWlClear');
    var kbd = document.getElementById('hzWlKbd');
    var regTimer = null, regSeq = 0;

    function regRow(r) {
        var when = r.last_visit
            ? '<b>' + esc(r.last_visit) + '</b>' + (r.visits > 1 ? ' <i>' + r.visits + ' visits</i>' : '')
            : '<span class="hz-wl-none">never seen in ' + esc(WL.label) + '</span>';
        var href = WL.care + '?service=' + SERVICE + '&client_id=' + r.client_id +
                   '&date=' + encodeURIComponent(r.last_visit || dateEl.value);
        return '<tr class="hz-wl-r">' +
            '<td class="hz-wl-tok">' + dash + '</td>' +
            '<td class="hz-wl-p"><div class="hz-wl-nm"><b>' + esc(r.name) + '</b><span class="hz-wl-id" title="Patient ID / client code">Code ' + esc(r.patient_id || r.client_id) + '</span></div><em>' +
                [r.upid, r.sex].filter(Boolean).map(esc).join(' · ') + '</em></td>' +
            '<td class="hz-wl-agec">' + ageLabel(r.age_days) +
                '<span class="hz-wl-grp is-' + esc(r.group).toLowerCase() + '">' + esc(bandLabel(r.group)) + '</span></td>' +
            '<td class="hz-wl-lastseen" colspan="3">' + when + '</td>' +
            '<td class="hz-wl-waitc"></td>' +
            '<td class="hz-wl-go">' + (r.last_visit
                ? '<span class="hz-wl-datehint" style="display:inline-block;white-space:normal;max-width:330px;text-align:right;font-size:12px;line-height:1.35;color:#b45309;">Not on ' + esc(dateEl.value) + ' &ndash; change the date to <a href="#" class="hz-wl-jump" style="font-weight:800;color:#1B3B6F;text-decoration:underline;" data-d="' + esc(r.last_visit) + '">' + esc(r.last_visit) + '</a> to open this patient</span>'
                : '<span class="hz-wl-ok">not queued</span>') + '</td>' +
            '</tr>';
    }

    /* 18 Nov 2026: a patient who is not on the selected date is not opened from here; the row tells the user which date holds
       the patient's token and the date in it switches the worklist to that day. */
    regBox.addEventListener('click', function (e) {
        var j = e.target.closest('.hz-wl-jump'); if (!j) return;
        e.preventDefault();
        dateEl.value = j.dataset.d; load();
    });

    function drawRegister(q, d) {
        if (!q || !d || d.status !== 'success') { regBox.innerHTML = ''; return; }
        
        var here = {};
        state.rows.forEach(function (r) { here[r.client_id] = 1; });
        var extra = d.rows.filter(function (r) { return !here[r.client_id]; });
        if (!extra.length) {
            regBox.innerHTML = d.rows.length
                ? '<div class="hz-wl-regnote">Everyone matching &ldquo;' + esc(q) + '&rdquo; in the register is already on this list.</div>'
                : '<div class="hz-wl-regnote">No one else in the register matches &ldquo;' + esc(q) + '&rdquo;.</div>';
            return;
        }
        regBox.innerHTML = '<div class="hz-wl-reghead">' +
                '<b>' + extra.length + (d.truncated ? '+' : '') + '</b> more in the register' +
                '<span>not on this date&rsquo;s list</span></div>' +
            '<table class="hz-wl-t hz-wl-regt"><tbody>' + extra.map(regRow).join('') + '</tbody></table>' +
            (d.truncated ? '<div class="hz-wl-regnote">Showing the first ' + extra.length + '. Type more to narrow it.</div>' : '');
    }

    function askRegister(q) {
        if (q.length < 2) { regBox.innerHTML = ''; return; }
        var seq = ++regSeq;
        regBox.innerHTML = '<div class="hz-wl-regnote">Searching the register&hellip;</div>';
        fetch(base_url + 'api/patient_search.php?service=' + SERVICE +
              '&date=' + encodeURIComponent(dateEl.value) + '&q=' + encodeURIComponent(q))
            .then(function (r) { return r.json(); })
            .then(function (d) { if (seq === regSeq) drawRegister(q, d); })
            .catch(function () { if (seq === regSeq) regBox.innerHTML =
                '<div class="hz-wl-regnote is-err">Could not reach the register.</div>'; });
    }

    function onSearch() {
        var raw = search.value.trim();
        state.q = raw;
        state.terms = terms(raw);
        state.page = 1;
        draw();
        clearBtn.hidden = !raw;
        kbd.hidden = !!raw;
        document.getElementById('hzWlSearchWrap').classList.toggle('is-live', !!raw);
        clearTimeout(regTimer);
        if (!raw) { regBox.innerHTML = ''; regSeq++; return; }
        regTimer = setTimeout(function () { askRegister(raw); }, 250);
    }

    var HAS_SERVICES = window.HZ_WL.hasServices;
    var menu = document.createElement('div');
    menu.className = 'hz-wl-menu';
    menu.setAttribute('role', 'menu');
    menu.hidden = true;
    document.body.appendChild(menu);
    var menuRow = null;

    function rowById(cid) {
        for (var i = 0; i < state.rows.length; i++) {
            if (String(state.rows[i].client_id) === String(cid)) return state.rows[i];
        }
        return null;
    }
    function who(r) {
        return esc(r.name) + ' · ' + esc(r.upid || ('Code ' + r.client_id)) + ' · ' + ageLabel(r.age_days);
    }
    function mIco(d) { return '<svg viewBox="0 0 20 20" aria-hidden="true"><path d="' + d + '"/></svg>'; }

    function flushPending() { if (poll.pending && !busy()) { poll.pending = false; load({ silent: true }); } }
    function closeMenu() {
        menu.hidden = true;
        menuRow = null;
        var b = document.querySelector('.hz-wl-more.is-on');
        if (b) { b.classList.remove('is-on'); b.setAttribute('aria-expanded', 'false'); }
        flushPending();
    }
    function openMenu(btn) {
        var r = rowById(btn.dataset.cid);
        if (!r) return;
        closeMenu();
        menuRow = r;
        var items = [
            '<a role="menuitem" target="_blank" rel="noopener" href="' + WL.fiche + '?client_id=' +
                r.client_id + '&date=' + encodeURIComponent(dateEl.value) + '&service=' + SERVICE + '">' +
                mIco('M6 7.2V3.2h8v4M6 15.4H4.6A1.4 1.4 0 0 1 3.2 14V9.4A1.4 1.4 0 0 1 4.6 8h10.8a1.4 1.4 0 0 1 1.4 1.4V14a1.4 1.4 0 0 1-1.4 1.4H14M6 12.6h8v4.2H6z') +
                '<span>Fiche MUSA</span></a>'
        ];
        if (HAS_SERVICES) {
            items.push('<button type="button" role="menuitem" data-a="xfer">' +
                mIco('M3.2 7h11.6l-2.8-2.8M16.8 13H5.2l2.8 2.8') +
                '<span>Internal orientation&hellip;</span></button>');
        }
        if (!r.completed) {
            items.push('<button type="button" role="menuitem" data-a="done">' +
                mIco('M17.2 9.3V10a7.2 7.2 0 1 1-4.3-6.6M17.4 4.6 10 12l-2.2-2.2') +
                '<span>Mark complete</span></button>');
        } else {
            items.push('<span class="hz-wl-menu-note">Completed' + (r.done_at ? ' at ' + esc(String(r.done_at).substr(11, 5)) : '') + '</span>');
        }
        menu.innerHTML = items.join('');
        menu.hidden = false;
        
        var b = btn.getBoundingClientRect(), w = menu.offsetWidth, h = menu.offsetHeight;
        menu.style.left = Math.max(8, Math.min(b.right - w, window.innerWidth - w - 8)) + 'px';
        menu.style.top = (b.bottom + 6 + h > window.innerHeight - 8 ? Math.max(8, b.top - h - 6) : b.bottom + 6) + 'px';
        btn.classList.add('is-on');
        btn.setAttribute('aria-expanded', 'true');
    }

    body.addEventListener('click', function (e) {
        var b = e.target.closest('.hz-wl-more');
        if (!b) return;
        e.stopPropagation();
        if (b.classList.contains('is-on')) closeMenu(); else openMenu(b);
    });
    document.addEventListener('click', function (e) { if (!menu.hidden && !menu.contains(e.target)) closeMenu(); });
    document.addEventListener('keydown', function (e) { if (e.key === 'Escape' && !menu.hidden) closeMenu(); });
    window.addEventListener('resize', closeMenu);
    window.addEventListener('scroll', closeMenu, true);

    /* ---- the two dialogs ---------------------------------------------- */
    var xfer = document.getElementById('hzWlXfer'), done = document.getElementById('hzWlDone');
    var xferGo = document.getElementById('hzXferGo'), doneGo = document.getElementById('hzDoneGo');
    var actRow = null;

    function msg(el, text, kind) {
        el.hidden = !text;
        el.textContent = text || '';
        el.className = 'hz-wl-dlg-msg' + (kind ? ' is-' + kind : '');
    }
    function openDlg(d) { d.hidden = false; document.body.classList.add('hz-wl-dlg-open'); }
    function closeDlg(d) {
        d.hidden = true;
        if (xfer.hidden && done.hidden) document.body.classList.remove('hz-wl-dlg-open');
        flushPending();
    }
    [xfer, done].forEach(function (d) {
        d.addEventListener('click', function (e) {
            if (e.target === d || e.target.closest('[data-close]')) closeDlg(d);
        });
    });
    document.addEventListener('keydown', function (e) {
        if (e.key !== 'Escape') return;
        if (!xfer.hidden) closeDlg(xfer);
        else if (!done.hidden) closeDlg(done);
    });

    menu.addEventListener('click', function (e) {
        var b = e.target.closest('[data-a]');
        if (!b || !menuRow) return;
        actRow = menuRow;
        var a = b.dataset.a;
        closeMenu();
        if (a === 'xfer') {
            document.getElementById('hzXferWho').innerHTML = who(actRow);
            document.getElementById('hzXferTo').value = '';
            document.getElementById('hzXferWhy').value = '';
            msg(document.getElementById('hzXferMsg'), '');
            xferGo.disabled = false;
            xferGo.textContent = 'Transfer';
            openDlg(xfer);
            document.getElementById('hzXferTo').focus();
        } else if (a === 'done') {
            document.getElementById('hzDoneWho').innerHTML = who(actRow);
            msg(document.getElementById('hzDoneMsg'), '');
            doneGo.disabled = false;
            doneGo.textContent = 'Mark complete';
            openDlg(done);
        }
    });

    xferGo.addEventListener('click', function () {
        if (!actRow) return;
        var to = document.getElementById('hzXferTo').value;
        var why = document.getElementById('hzXferWhy').value.trim();
        var m = document.getElementById('hzXferMsg');
        if (!to) { msg(m, 'Choose the service to send this ' + WL.one + ' to.', 'err'); return; }
        if (!why) { msg(m, 'A reason is required for every transfer.', 'err'); return; }
        xferGo.disabled = true; xferGo.textContent = 'Transferring…';
        msg(m, '');
        var fd = new URLSearchParams({
            client_id: actRow.client_id, from_service_id: SERVICE, to_service_id: to,
            transfer_date: dateEl.value, reason: why
        });
        fetch(base_url + '../APIs/opd/internal_transfer.php', {
            method: 'POST', credentials: 'same-origin',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' }, body: fd
        }).then(function (r) { return r.json(); }).then(function (d) {
            if (d && d.status === 'success') { closeDlg(xfer); load(); }
            else { xferGo.disabled = false; xferGo.textContent = 'Transfer';
                   msg(m, (d && d.message) || 'The transfer was refused.', 'err'); }
        }).catch(function () {
            xferGo.disabled = false; xferGo.textContent = 'Transfer';
            msg(m, 'Could not reach the transfer service.', 'err');
        });
    });

    /* 10 Dec 2026: too old for this service (PCIME > 5 years): the transfer dialog, ready for OPD */
    function tooOldForService(r) {
        var to = document.getElementById('hzXferTo');
        var text = r.name + ' is ' + r.age_years + ' years old. ' + WL.label + ' takes children up to ' + WL.max_age_years +
                   ' years: send ' + (r.sex === 'F' ? 'her' : 'him') + ' to ' + (WL.over_label || 'OPD') + '.';
        if (!xfer || !to || !to.querySelector('option[value="' + WL.over_service + '"]')) { alert(text); return; }
        actRow = r;
        document.getElementById('hzXferWho').innerHTML = who(r);
        to.value = String(WL.over_service);
        document.getElementById('hzXferWhy').value = r.age_years + ' years old: ' + WL.label + ' is for children up to ' + WL.max_age_years + ' years.';
        msg(document.getElementById('hzXferMsg'), text, 'err');
        xferGo.disabled = false;
        xferGo.textContent = 'Transfer';
        openDlg(xfer);
        xferGo.focus();
    }

    doneGo.addEventListener('click', function () {
        if (!actRow) return;
        var m = document.getElementById('hzDoneMsg');
        doneGo.disabled = true; doneGo.textContent = 'Closing…';
        var fd = new URLSearchParams({
            completed: '1', client_id: actRow.client_id,
            date: dateEl.value, service: SERVICE
        });
        
        fetch('../app/views/complete_token.php', {
            method: 'POST', credentials: 'same-origin',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' }, body: fd
        }).then(function (r) {
            /* complete_token.php answers with HTML, not JSON, so the status
               line is all there is to check -- but it must be checked: a 500
               resolved as "success" would close the dialog on an unclosed visit. */
            if (!r.ok) throw new Error('http ' + r.status);
            closeDlg(done); load();
        }).catch(function () {
            doneGo.disabled = false; doneGo.textContent = 'Mark complete';
            msg(m, 'The visit was NOT closed \u2014 the server could not be reached. Try again.', 'err');
        });
    });

    search.addEventListener('blur', function () { setTimeout(flushPending, 150); });
    search.addEventListener('input', onSearch);
    clearBtn.addEventListener('click', function () { search.value = ''; onSearch(); search.focus(); });
    search.addEventListener('keydown', function (e) { if (e.key === 'Escape') { search.value = ''; onSearch(); } });
    
    document.addEventListener('keydown', function (e) {
        if (e.key !== '/' || e.ctrlKey || e.metaKey || e.altKey) return;
        var t = e.target, tag = t && t.tagName;
        if (tag === 'INPUT' || tag === 'TEXTAREA' || tag === 'SELECT' || (t && t.isContentEditable)) return;
        e.preventDefault();
        search.focus();
        search.select();
    });
    document.getElementById('hzWlSort').addEventListener('click', function (e) {
        var b = e.target.closest('button[data-s]'); if (!b) return;
        state.sort = b.dataset.s;
        state.page = 1;
        [].forEach.call(this.querySelectorAll('button'), function (x) { x.classList.toggle('is-on', x === b); });
        draw();
    });
    dateEl.addEventListener('change', load);
    document.getElementById('hzWlRefresh').addEventListener('click', load);
    document.getElementById('hzWlToday').addEventListener('click', function () {
        var n = new Date();
        dateEl.value = n.getFullYear() + '-' + String(n.getMonth() + 1).padStart(2, '0') + '-' + String(n.getDate()).padStart(2, '0');
        load();
    });
    load().then(schedule, schedule);
})();
