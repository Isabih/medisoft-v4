/* Cancer Screening care page: load/save + conditional show/hide */
(function () {
    var C = window.CANCER || {};
    if (!C.patientId) return;

    function $(sel, root) { return (root || document).querySelector(sel); }
    function $all(sel, root) { return Array.prototype.slice.call((root || document).querySelectorAll(sel)); }

    function setStatus(el, ok, msg) {
        if (!el) return;
        el.textContent = msg || '';
        el.className = 'hz-cancer-status' + (ok ? '' : ' err');
    }

    function applyConditionals(root) {
        $all('[data-show-when]', root).forEach(function (el) {
            var rule = el.getAttribute('data-show-when') || '';
            var ok = rule.split('|').some(function (part) {
                var kv = part.split('=');
                if (kv.length !== 2) return false;
                var field = $('[data-c="' + kv[0] + '"],[data-b="' + kv[0] + '"],[data-h="' + kv[0] + '"],[data-ur="' + kv[0] + '"],[data-up="' + kv[0] + '"]', root)
                    || $('[data-c="' + kv[0] + '"],[data-b="' + kv[0] + '"],[data-h="' + kv[0] + '"],[data-ur="' + kv[0] + '"],[data-up="' + kv[0] + '"]');
                // search within closest pane
                var pane = el.closest('.hz-cancer-pane') || root;
                field = $('[data-c="' + kv[0] + '"],[data-b="' + kv[0] + '"],[data-h="' + kv[0] + '"],[data-ur="' + kv[0] + '"],[data-up="' + kv[0] + '"]', pane);
                return field && String(field.value) === kv[1];
            });
            el.classList.toggle('hz-cancer-hide', !ok);
        });
        $all('[data-hide-when]', root).forEach(function (el) {
            var rule = el.getAttribute('data-hide-when') || '';
            var hide = rule.split('|').some(function (part) {
                var kv = part.split('=');
                if (kv.length !== 2) return false;
                var pane = el.closest('.hz-cancer-pane') || root;
                var field = $('[data-c="' + kv[0] + '"],[data-b="' + kv[0] + '"]', pane);
                return field && String(field.value) === kv[1];
            });
            el.classList.toggle('hz-cancer-hide', hide);
        });
        $all('[data-show-when-check]', root).forEach(function (el) {
            var key = el.getAttribute('data-show-when-check');
            var pane = el.closest('.hz-cancer-pane') || root;
            var cb = $('[data-b-check="' + key + '"]', pane);
            el.classList.toggle('hz-cancer-hide', !(cb && cb.checked));
        });
    }

    function collectAttrs(root, attr) {
        var out = {};
        $all('[' + attr + ']', root).forEach(function (el) {
            var path = el.getAttribute(attr);
            var val = el.type === 'checkbox' ? (el.checked ? 1 : 0) : el.value;
            setPath(out, path, val === '' ? null : val);
        });
        return out;
    }

    function setPath(obj, path, val) {
        var parts = path.split('.');
        var cur = obj;
        for (var i = 0; i < parts.length - 1; i++) {
            var p = parts[i];
            var nextIsIndex = /^\d+$/.test(parts[i + 1]);
            if (cur[p] == null) cur[p] = nextIsIndex ? [] : {};
            cur = cur[p];
        }
        cur[parts[parts.length - 1]] = val;
    }

    function fillAttrs(root, attr, data) {
        if (!data) return;
        $all('[' + attr + ']', root).forEach(function (el) {
            var path = el.getAttribute(attr);
            var val = getPath(data, path);
            if (val == null) return;
            if (el.type === 'checkbox') el.checked = !!val;
            else el.value = String(val);
        });
    }

    function getPath(obj, path) {
        return path.split('.').reduce(function (o, k) {
            if (o == null) return null;
            return o[k];
        }, obj);
    }

    function collectChecks(root, attr, prefix) {
        var out = {};
        $all('[' + attr + ']', root).forEach(function (el) {
            var path = el.getAttribute(attr);
            if (prefix && path.indexOf(prefix) !== 0) return;
            setPath(out, path, !!el.checked);
        });
        return out;
    }

    function api(path, body) {
        var opts = { credentials: 'same-origin', headers: {} };
        if (body !== undefined) {
            opts.method = 'POST';
            opts.headers['Content-Type'] = 'application/json';
            opts.body = JSON.stringify(body);
        }
        return fetch(C.apiBase + path, opts).then(function (r) { return r.json().then(function (j) { return { ok: r.ok, j: j }; }); });
    }

    function load() {
        api('visit.php?patient_id=' + encodeURIComponent(C.patientId) + '&date=' + encodeURIComponent(C.date))
            .then(function (res) {
                if (!res.j || res.j.status !== 'success') return;
                var d = res.j; // hz_ok merges payload at top level with status
                window._cancerBundle = d;
                fillCervical(d);
                fillBreast(d);
                fillHpv(d);
                fillUs(d);
                fillDisp(d);
                applyConditionals(document);
            });
    }

    function fillCervical(d) {
        var row = d.cervical_followup || d.cervical;
        var payload = (row && row.payload) || {};
        var pane = $('#cervicalPane');
        var merged = Object.assign({}, payload);
        if (row) {
            ['screening_method', 'via_result', 'disposition', 'next_appointment', 'followup_reason'].forEach(function (k) {
                if (row[k] != null && merged[k] == null) merged[k] = row[k];
            });
        }
        if (d.visit) {
            ['entry_mode', 'service_unit'].forEach(function (k) {
                if (d.visit[k] != null && merged[k] == null) merged[k] = d.visit[k];
            });
        }
        fillAttrs(pane, 'data-c', merged);
    }

    function fillBreast(d) {
        var row = d.breast;
        var payload = (row && row.payload) || {};
        var merged = Object.assign({}, payload);
        if (row) {
            ['exam_reason', 'cbe_finding', 'clinical_diagnosis', 'disposition', 'next_appointment'].forEach(function (k) {
                if (row[k] != null) merged[k] = row[k];
            });
            if (row.us_requested != null) merged.us_requested = String(row.us_requested);
        }
        if (d.visit) {
            ['entry_mode', 'service_unit'].forEach(function (k) {
                if (d.visit[k] != null && merged[k] == null) merged[k] = d.visit[k];
            });
        }
        fillAttrs($('#breastPane'), 'data-b', merged);
        // checkboxes nested
        if (merged.complaints) Object.keys(merged.complaints).forEach(function (k) {
            var el = $('[data-b-check="complaints.' + k + '"]');
            if (el) el.checked = !!merged.complaints[k];
        });
        if (merged.skin) Object.keys(merged.skin).forEach(function (k) {
            var el = $('[data-b-check="skin.' + k + '"]');
            if (el) el.checked = !!merged.skin[k];
        });
        if (merged.discharge) Object.keys(merged.discharge).forEach(function (k) {
            var el = $('[data-b-check="discharge.' + k + '"]');
            if (el) el.checked = !!merged.discharge[k];
        });
        if (merged.mgmt) Object.keys(merged.mgmt).forEach(function (k) {
            var el = $('[data-b-check="mgmt.' + k + '"]');
            if (el) el.checked = !!merged.mgmt[k];
        });
    }

    function fillHpv(d) {
        var row = d.hpv_lab;
        if (!row) return;
        var payload = row.payload || {};
        fillAttrs($('#hpvPane'), 'data-h', Object.assign({}, payload, {
            specimen_code: row.specimen_code,
            sampling_method: row.sampling_method,
            result: row.result,
            lab_order_id: row.lab_order_id
        }));
        (row.genotypes || []).forEach(function (g) {
            var el = $('[data-h-geno="' + g + '"]');
            if (el) el.checked = true;
        });
    }

    function fillUs(d) {
        if (d.us_request) {
            var p = d.us_request.payload || {};
            fillAttrs($('#usReqPane'), 'data-ur', Object.assign({}, p, { rad_order_id: d.us_request.rad_order_id }));
            if (p.indication) Object.keys(p.indication).forEach(function (k) {
                var el = $('[data-ur-check="indication.' + k + '"]');
                if (el) el.checked = !!p.indication[k];
            });
        }
        if (d.us_report) {
            var r = d.us_report.payload || {};
            fillAttrs($('#usRepPane'), 'data-up', Object.assign({}, r, { birads: d.us_report.birads }));
            if (r.rec) Object.keys(r.rec).forEach(function (k) {
                var el = $('[data-up-check="rec.' + k + '"]');
                if (el) el.checked = !!r.rec[k];
            });
        }
    }

    function fillDisp(d) {
        if (d.visit && d.visit.programme) $('#dispProgramme').value = d.visit.programme;
        $('#dispVisitDisposition').value = (d.visit && d.visit.disposition) || (d.cervical && d.cervical.disposition) || (d.breast && d.breast.disposition) || '';
        $('#dispCervNext').value = (d.cervical && d.cervical.next_appointment) || (d.cervical_followup && d.cervical_followup.next_appointment) || '';
        $('#dispBreastNext').value = (d.breast && d.breast.next_appointment) || '';
        $('#dispHpv').value = (d.hpv_lab && d.hpv_lab.result) || '';
        var us = '';
        if (d.us_report && d.us_report.birads) us = 'BI-RADS ' + d.us_report.birads;
        else if (d.us_request || (d.breast && d.breast.us_requested)) us = 'US requested';
        $('#dispUs').value = us;
    }

    function saveCervical(asFollowup) {
        var pane = $('#cervicalPane');
        var payload = collectAttrs(pane, 'data-c');
        var body = {
            patient_id: C.patientId,
            date: C.date,
            followup: asFollowup ? 1 : 0,
            entry_mode: payload.entry_mode,
            service_unit: payload.service_unit,
            followup_reason: payload.followup_reason,
            screening_method: payload.screening_method,
            via_result: payload.via_result,
            disposition: payload.disposition,
            next_appointment: payload.next_appointment,
            payload: payload
        };
        api('cervical.php' + (asFollowup ? '?action=followup' : ''), body).then(function (res) {
            var warn = res.j.warnings || [];
            var w = $('#cervicalWarn');
            if (warn.length) {
                w.textContent = warn.join(' · ');
                w.classList.remove('hz-cancer-hide');
            } else w.classList.add('hz-cancer-hide');
            setStatus($('#cervicalStatus'), res.ok && res.j.status === 'success', res.ok ? 'Saved' : (res.j.message || 'Save failed'));
            if (res.ok) load();
        });
    }

    function saveBreast() {
        var pane = $('#breastPane');
        var payload = collectAttrs(pane, 'data-b');
        Object.assign(payload, collectChecks(pane, 'data-b-check'));
        var body = {
            patient_id: C.patientId,
            date: C.date,
            entry_mode: payload.entry_mode,
            service_unit: payload.service_unit,
            followup_reason: payload.followup_reason,
            exam_reason: payload.exam_reason,
            cbe_finding: payload.cbe_finding,
            clinical_diagnosis: payload.clinical_diagnosis,
            us_requested: payload.us_requested === '1' || payload.us_requested === 1 ? 1 : 0,
            disposition: payload.disposition,
            next_appointment: payload.next_appointment,
            payload: payload
        };
        api('breast.php', body).then(function (res) {
            var warn = res.j.warnings || [];
            var w = $('#breastWarn');
            if (warn.length) {
                w.textContent = warn.join(' · ');
                w.classList.remove('hz-cancer-hide');
            } else w.classList.add('hz-cancer-hide');
            setStatus($('#breastStatus'), res.ok && res.j.status === 'success', res.ok ? 'Saved' : (res.j.message || 'Save failed'));
            if (res.ok) load();
        });
    }

    function saveHpv() {
        var pane = $('#hpvPane');
        var payload = collectAttrs(pane, 'data-h');
        var genos = $all('[data-h-geno]:checked', pane).map(function (el) { return el.getAttribute('data-h-geno'); });
        api('hpv.php', {
            patient_id: C.patientId,
            date: C.date,
            specimen_code: payload.specimen_code,
            sampling_method: payload.sampling_method,
            result: payload.result,
            lab_order_id: payload.lab_order_id,
            genotypes: genos,
            payload: Object.assign({}, payload, { genotypes: genos })
        }).then(function (res) {
            setStatus($('#hpvStatus'), res.ok && res.j.status === 'success', res.ok ? 'Saved' : (res.j.message || 'Save failed'));
            if (res.ok) load();
        });
    }

    function saveUsReq() {
        var pane = $('#usReqPane');
        var payload = collectAttrs(pane, 'data-ur');
        Object.assign(payload, collectChecks(pane, 'data-ur-check'));
        api('us.php?action=request', {
            patient_id: C.patientId,
            date: C.date,
            rad_order_id: payload.rad_order_id,
            payload: payload
        }).then(function (res) {
            setStatus($('#usReqStatus'), res.ok && res.j.status === 'success', res.ok ? 'Saved' : (res.j.message || 'Save failed'));
            if (res.ok) load();
        });
    }

    function saveUsRep() {
        var pane = $('#usRepPane');
        var payload = collectAttrs(pane, 'data-up');
        Object.assign(payload, collectChecks(pane, 'data-up-check'));
        api('us.php?action=report', {
            patient_id: C.patientId,
            date: C.date,
            birads: payload.birads,
            payload: payload
        }).then(function (res) {
            setStatus($('#usRepStatus'), res.ok && res.j.status === 'success', res.ok ? 'Saved' : (res.j.message || 'Save failed'));
            if (res.ok) load();
        });
    }

    document.addEventListener('change', function (e) {
        if (e.target.closest && e.target.closest('.hz-cancer-pane')) {
            applyConditionals(document);
        }
    });

    var massIdx = 1;
    var addMass = $('#btnAddMass');
    if (addMass) addMass.addEventListener('click', function () {
        var box = $('#breastMasses');
        var div = document.createElement('div');
        div.className = 'hz-cancer-mass';
        div.innerHTML = '<strong>Mass ' + (massIdx + 1) + '</strong><div class="hz-cancer-grid">' +
            '<div class="hz-cancer-field"><label>Side</label><select class="form-select form-select-sm" data-b="masses.' + massIdx + '.side"><option value="">—</option><option value="left">Left</option><option value="right">Right</option></select></div>' +
            '<div class="hz-cancer-field"><label>Clock face</label><input type="text" class="form-control form-control-sm" data-b="masses.' + massIdx + '.clock"></div>' +
            '<div class="hz-cancer-field"><label>Cm from nipple</label><input type="number" step="0.1" class="form-control form-control-sm" data-b="masses.' + massIdx + '.from_nipple"></div>' +
            '<div class="hz-cancer-field"><label>Size (cm)</label><input type="text" class="form-control form-control-sm" data-b="masses.' + massIdx + '.size"></div></div>';
        box.appendChild(div);
        massIdx++;
    });

    $('#btnSaveCervical') && $('#btnSaveCervical').addEventListener('click', function () { saveCervical(false); });
    $('#btnSaveCervicalFu') && $('#btnSaveCervicalFu').addEventListener('click', function () { saveCervical(true); });
    $('#btnSaveBreast') && $('#btnSaveBreast').addEventListener('click', saveBreast);
    $('#btnSaveHpv') && $('#btnSaveHpv').addEventListener('click', saveHpv);
    $('#btnSaveUsReq') && $('#btnSaveUsReq').addEventListener('click', saveUsReq);
    $('#btnSaveUsRep') && $('#btnSaveUsRep').addEventListener('click', saveUsRep);
    $('#btnSaveProgramme') && $('#btnSaveProgramme').addEventListener('click', function () {
        api('visit.php', {
            patient_id: C.patientId,
            date: C.date,
            programme: $('#dispProgramme').value || null
        }).then(function (res) {
            setStatus($('#dispStatus'), res.ok && res.j.status === 'success', res.ok ? 'Saved' : (res.j.message || 'Save failed'));
            if (res.ok) load();
        });
    });

    applyConditionals(document);
    load();
})();
