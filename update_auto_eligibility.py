from pathlib import Path

page_path = Path("care/worklist.php")
api_path = Path("care/api/worklist.php")
page = page_path.read_text()
api = api_path.read_text()

def replace_one(text, old, new):
    count = text.count(old)
    if count != 1:
        raise ValueError(f"Expected one occurrence, got {count}: {old[:65]}")
    return text.replace(old, new, 1)

api = replace_one(api, "p.beneficiary, p.age AS dob, p.sex, p.tel, p.insurance_id,",
    "p.beneficiary, p.age AS dob, p.sex, p.tel, p.insurance_id, p.nida, p.insurance_code,")
api = replace_one(api, "            'insurance' => $insu[(int) $r['insurance_id']] ?? null,",
    "            'insurance' => $insu[(int) $r['insurance_id']] ?? null,\n"
    "            'insurance_nida' => trim((string) ($r['nida'] ?? '')),\n"
    "            'insurance_code' => trim((string) ($r['insurance_code'] ?? '')),")

page = replace_one(page, "        var state = { rows:", """        var eligibility = {};
        var checksRunning = 0;
        var MAX_CHECKS = 2;

        function eligibilityDetails(r) {
            var scheme = String(r.insurance || '').toLowerCase();
            var type = /cbhi|mutuelle|musa/.test(scheme) ? 'cbhi'
                : /rama|rssb/.test(scheme) ? 'rama'
                : /mmi/.test(scheme) ? 'mmi' : '';
            var identifier = type === 'cbhi'
                ? String(r.insurance_nida || r.insurance_code || '').trim()
                : String(r.insurance_code || r.insurance_nida || '').trim();
            return type && identifier ? { type: type, identifier: identifier } : null;
        }
        function eligibilityKey(r) {
            var details = eligibilityDetails(r);
            return dateEl.value + ':' + r.client_id + ':' +
                (details ? details.type + ':' + details.identifier : '');
        }
        function eligibilityCell(r) {
            var details = eligibilityDetails(r);
            if (!details) return '<span title="No supported insurance type or identifier">—</span>';
            if (!INSURANCE_FOSA) return '<span title="Facility FOSA ID is missing">Unconfigured</span>';
            var value = eligibility[eligibilityKey(r)];
            if (value === true) return '<span style="color:#137647;font-weight:600" title="RHIP confirmed eligibility">✓ Eligible</span>';
            if (value === false) return '<span style="color:#b42332;font-weight:600" title="RHIP confirmed ineligible">✕ Not eligible</span>';
            return '<span style="color:#64748b">' +
                (value === 'loading' ? 'Checking…' : value === 'error' ? 'Check failed' :
                 value === 'unknown' ? 'Unconfirmed' : 'Pending') + '</span>';
        }
        function parseEligibility(data, identifier) {
            if (!data || typeof data !== 'object' || data.success === false ||
                data.status === 'error' || data.error || data.raw) return 'error';
            var expected = String(identifier).trim().toLowerCase();
            var values = [];
            var visited = new Set();
            function scan(item, depth) {
                if (!item || typeof item !== 'object' || depth > 7 || visited.has(item)) return;
                visited.add(item);
                if (Array.isArray(item)) {
                    item.forEach(function (child) { scan(child, depth + 1); });
                    return;
                }
                var keys = ['documentNumber', 'nid', 'identifier', 'cardNumber', 'patientId', 'patientID', 'id'];
                var matches = keys.some(function (key) {
                    return item[key] != null && String(item[key]).trim().toLowerCase() === expected;
                });
                if (matches) {
                    if (item.isEligible === true || item.eligible === true) values.push(true);
                    else if (item.isEligible === false || item.eligible === false) values.push(false);
                }
                Object.keys(item).forEach(function (key) { scan(item[key], depth + 1); });
            }
            scan(data, 0);
            return values.length && values.every(function (v) { return v === values[0]; })
                ? values[0] : 'unknown';
        }
        function scheduleEligibility() {
            if (checksRunning >= MAX_CHECKS) return;
            var cells = body.querySelectorAll('td.hz-eligibility[data-cid]');
            for (var i = 0; i < cells.length && checksRunning < MAX_CHECKS; i++) {
                var cid = cells[i].dataset.cid;
                var r = state.rows.find(function (row) { return String(row.client_id) === cid; });
                if (!r) continue;
                var details = eligibilityDetails(r);
                if (!details) continue;
                var key = eligibilityKey(r);
                if (eligibility[key] !== undefined) continue;
                eligibility[key] = 'loading';
                cells[i].innerHTML = eligibilityCell(r);
                checksRunning++;
                (function (row, info, cacheKey) {
                    fetch(base_url + '../app/api/insurance_eligibility.php', {
                        method: 'POST', credentials: 'same-origin',
                        headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
                        body: JSON.stringify({
                            insuranceType: info.type, identifier: info.identifier,
                            fosaid: INSURANCE_FOSA, sendOTP: false
                        })
                    }).then(function (response) {
                        if (!response.ok) throw new Error('HTTP ' + response.status);
                        return response.json();
                    }).then(function (data) {
                        eligibility[cacheKey] = parseEligibility(data, info.identifier);
                    }).catch(function () {
                        eligibility[cacheKey] = 'error';
                    }).finally(function () {
                        checksRunning--;
                        var current = body.querySelector('td.hz-eligibility[data-cid="' + row.client_id + '"]');
                        if (current && eligibilityKey(row) === cacheKey) current.innerHTML = eligibilityCell(row);
                        scheduleEligibility();
                    });
                })(r, details, key);
            }
        }
        var state = { rows:""")
page = replace_one(page, "        var SERVICE = <?= (int) $service ?>;",
    """        var INSURANCE_FOSA = <?= json_encode((function () use ($dbh) {
            try {
                return (string) $dbh->query("SELECT fosaid FROM address WHERE address_id = 1 LIMIT 1")->fetchColumn();
            } catch (Throwable $e) {
                return '';
            }
        })(), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
        var SERVICE = <?= (int) $service ?>;""")
page = replace_one(page, "            if (checksRunning >= MAX_CHECKS) return;",
    "            if (!INSURANCE_FOSA || checksRunning >= MAX_CHECKS) return;")
page = replace_one(page,
    "'<th>Triage vitals</th><th>Needs attention</th><th>Labs</th><th class=\"hz-wl-waitc\">Waiting</th><th></th>' +",
    "'<th>Triage vitals</th><th>Needs attention</th><th>Labs</th><th>Insurance eligibility</th><th class=\"hz-wl-waitc\">Waiting</th><th></th>' +")
page = replace_one(page, 'colspan="8">\' + titles[rk]', 'colspan="9">\' + titles[rk]')
page = replace_one(page, "                        '<td>' + labsCell(r) + '</td>' +",
    "                        '<td>' + labsCell(r) + '</td>' +\n"
    "                        '<td class=\"hz-eligibility\" data-cid=\"' + esc(r.client_id) + '\">' + eligibilityCell(r) + '</td>' +")
page = replace_one(page, "            drawPager(total, start + 1, start + shown.length, pages);",
    "            drawPager(total, start + 1, start + shown.length, pages);\n"
    "            scheduleEligibility();")

from datetime import datetime
backup = datetime.now().strftime("%Y%m%d-%H%M%S")
page_path.with_name(page_path.name + ".bak-" + backup).write_text(page_path.read_text())
api_path.with_name(api_path.name + ".bak-" + backup).write_text(api_path.read_text())
page_path.write_text(page)
api_path.write_text(api)
print("Updated worklist and API; backups end in " + backup)
