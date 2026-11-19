/* =============================================================================
   anc/assets/js/sections/patient_details.js — the Patient details form (save/edit/refresh, the live partner search).
   Moved out of anc/sections/patient_details.php on 7 Oct 2026 (code quality pass, phase 4): the 3 inline
   script blocks of the section, unchanged and in their order, loaded where the last one stood.
   Needs nothing from PHP.
   Relies on anc/assets/js/anc.js (ancSave / ancList / ancBindForm …) and jQuery, loaded earlier on cpn.php.
   ========================================================================== */
/* Partner = a registered patient, searched live in the host register (7 Oct 2026). */
document.addEventListener("DOMContentLoaded", function() {

    const accompaniedSelect = document.getElementById('accompanied_by_partner');
    const partnerLabel = document.getElementById('partner_label');
    const partnerIdInput = document.getElementById('partner_id');       // hidden, name="partner_name" (the column the host joins)
    const search = document.getElementById('partner_search');
    const results = document.getElementById('partner_results');
    const card = document.getElementById('partner_card');
    const note = document.getElementById('partner_note');
    const partnerSection = document.getElementById('partnerSection'); // whole block
    const partnerHiv = document.getElementById('partner_hiv_status');
    const today = (function () { var n = new Date(); return n.getFullYear() + '-' + String(n.getMonth() + 1).padStart(2, '0') + '-' + String(n.getDate()).padStart(2, '0'); })();
    const esc = function (s) { return String(s == null ? '' : s).replace(/[&<>"]/g, function (c) { return ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' })[c]; }); };
    const years = function (d) { return d == null ? '' : Math.floor(d / 365.25) + ' yrs'; };
    let timer = null, lastQ = '';

    function searchUrl(q) {
        return base_url + '../care/api/patient_search.php?service=2&date=' + encodeURIComponent(today) + '&limit=12&q=' + encodeURIComponent(q);
    }
    function showNote(msg) { note.textContent = msg || ''; note.hidden = !msg; }

    function setPartner(row) {
        partnerIdInput.value = row ? String(row.client_id) : '';
        results.hidden = true; results.innerHTML = '';
        if (row) {
            search.value = ''; search.hidden = true;
            card.innerHTML = '<span class="pc-name">' + esc(row.name) + '</span>' +
                '<span class="pc-meta">#' + esc(row.client_id) + (row.upid ? ' · UPID ' + esc(row.upid) : '') + (row.sex ? ' · ' + esc(row.sex) : '') +
                (row.age_days != null ? ' · ' + years(row.age_days) : '') + (row.tel ? ' · ' + esc(row.tel) : '') +
                (row.in_queue ? ' · <b>in today\'s CPN queue</b>' : '') + '</span>' +
                '<button type="button" id="partner_change">Change</button>';
            card.hidden = false;
            document.getElementById('partner_change').addEventListener('click', function () { setPartner(null); search.focus(); });
            window.partnerId = String(row.client_id);                     // Investigation / Treatment / Consumables partner tables
            showNote(row.sex === 'F' ? 'This patient is registered as female — check the pick.' : '');
        } else {
            card.hidden = true; card.innerHTML = ''; search.hidden = false; window.partnerId = null; showNote('');
        }
    }

    function render(rows, q) {
        if (!rows.length) {
            results.innerHTML = '<div class="pr-empty">No patient matches "' + esc(q) + '". If he is not registered yet, register him at Reception (service CPN) first.</div>';
        } else {
            results.innerHTML = rows.map(function (r, i) {
                return '<button type="button" data-i="' + i + '"' + (i === 0 ? ' class="is-hot"' : '') + '>' +
                    '<span class="pr-name">' + esc(r.name) + '</span>' +
                    (r.sex ? '<span class="pr-tag' + (r.sex === 'F' ? ' is-f' : '') + '">' + esc(r.sex) + '</span>' : '') +
                    '<span class="pr-meta">#' + esc(r.client_id) + (r.upid ? ' · ' + esc(r.upid) : '') + (r.age_days != null ? ' · ' + years(r.age_days) : '') + (r.in_queue ? ' · in queue today' : '') + '</span>' +
                    '</button>';
            }).join('');
            results.querySelectorAll('button').forEach(function (b) { b.addEventListener('click', function () { setPartner(rows[Number(b.dataset.i)]); }); });
        }
        results.hidden = false;
    }

    function doSearch(q) {
        lastQ = q;
        fetch(searchUrl(q), { credentials: 'same-origin' }).then(function (r) { return r.json(); }).then(function (j) {
            if (q !== lastQ) return;                                     // a newer query is in flight
            if (!j || j.status !== 'success') { results.innerHTML = '<div class="pr-empty">Search failed: ' + esc((j && j.message) || 'server error') + '</div>'; results.hidden = false; return; }
            // men first (partners), then whoever is in today's queue
            var rows = (j.rows || []).slice().sort(function (a, b) { return ((b.sex === 'M') - (a.sex === 'M')) || ((b.in_queue ? 1 : 0) - (a.in_queue ? 1 : 0)); });
            render(rows, q);
        }).catch(function () { results.innerHTML = '<div class="pr-empty">Cannot reach the server.</div>'; results.hidden = false; });
    }

    search.addEventListener('input', function () {
        var q = this.value.trim(); clearTimeout(timer);
        if (q.length < 2) { results.hidden = true; results.innerHTML = ''; return; }
        timer = setTimeout(function () { doSearch(q); }, 220);
    });
    search.addEventListener('keydown', function (e) {
        if (e.key === 'Enter') { e.preventDefault(); var hot = results.querySelector('button.is-hot') || results.querySelector('button'); if (hot && !results.hidden) hot.click(); }
        if (e.key === 'Escape') { results.hidden = true; }
        if (e.key === 'ArrowDown' || e.key === 'ArrowUp') {
            var bs = Array.prototype.slice.call(results.querySelectorAll('button')); if (!bs.length) return; e.preventDefault();
            var i = bs.findIndex(function (b) { return b.classList.contains('is-hot'); }); i = (i + (e.key === 'ArrowDown' ? 1 : -1) + bs.length) % bs.length;
            bs.forEach(function (b, k) { b.classList.toggle('is-hot', k === i); });
        }
    });
    document.addEventListener('click', function (e) { if (!e.target.closest('.anc-partner')) results.hidden = true; });

    /* a stored partner id (edit / reload) → fetch his card; a legacy free-text name → show it as text to re-link */
    function hydrate() {
        var v = (partnerIdInput.value || '').trim();
        if (!v) { setPartner(null); return; }
        if (!/^\d+$/.test(v)) { setPartner(null); search.value = v; showNote('Stored as a name only (' + v + ') — search and pick him so the record links to his file.'); return; }
        fetch(searchUrl(v), { credentials: 'same-origin' }).then(function (r) { return r.json(); }).then(function (j) {
            var row = ((j && j.rows) || []).find(function (r) { return String(r.client_id) === v; });
            if (row) setPartner(row); else { setPartner(null); partnerIdInput.value = v; showNote('Partner #' + v + ' is not in the register any more.'); }
        }).catch(function () {});
    }
    window.ancHydratePartner = hydrate;

    accompaniedSelect.addEventListener('change', function() {
        if (this.value === '1') {
            partnerSection.style.display = 'flex';
            partnerLabel.innerHTML = "Partner <span style='color:red;'>*</span>";
            hydrate();
        } else {
            partnerSection.style.display = 'none';
            partnerLabel.innerHTML = "Partner";
            setPartner(null); partnerIdInput.value = ''; search.value = '';
            if (partnerHiv) partnerHiv.value = '';
        }
    });

    /* accompanied = Yes needs a linked partner (the host joins the id to his file) */
    var pdForm = document.getElementById('form-anc-patient-details');
    if (pdForm) pdForm.addEventListener('submit', function (e) {
        if (accompaniedSelect.value === '1' && !/^\d+$/.test((partnerIdInput.value || '').trim())) {
            e.preventDefault(); e.stopImmediatePropagation();
            search.hidden = false; search.focus();
            showNote('Pick the partner from the search list (type his name, UPID or patient #). If he is not registered, register him at Reception first.');
        }
    }, true);

});
// Religion select toggle logic
const religionSelect = document.getElementById('religion_select');
const religionOther = document.getElementById('religion_other');
const religionFinal = document.getElementById('religion_final');

function updateReligionUI() {
    if (!religionSelect) return;
    if (religionSelect.value === 'Other') {
        religionOther.style.display = 'block';
        religionOther.disabled = false;
        religionOther.required = true;
    } else {
        religionOther.style.display = 'none';
        religionOther.disabled = true;
        religionOther.required = false;
        religionOther.value = '';
    }
}
if (religionSelect) {
    religionSelect.addEventListener('change', updateReligionUI);
}

$(function() {
    // Bind form with extra provider to compute final religion value
    ancBindForm('form-anc-patient-details', 'anc_patient_details', function() {
        let val = '';
        const sel = religionSelect ? religionSelect.value : '';
        if (sel === 'Other') {
            val = (religionOther && religionOther.value) ? religionOther.value.trim() : '';
        } else {
            val = sel || '';
        }
        // Set hidden input so it's part of FormData as well
        if (religionFinal) religionFinal.value = val;
        return {
            religion: val
        };
    }, function() {
        // Success callback - refresh tab protection
        if (typeof window.refreshTabProtection === 'function') {
            window.refreshTabProtection();
        }
    });
    loadAncPatientDetails();
});

document.getElementById('lmp_date').addEventListener('change', function() {
    const lmpDate = new Date(this.value);
    if (isNaN(lmpDate)) return;

    // Calculate EDD = LMP + 280 days (40 weeks)
    const eddDate = new Date(lmpDate);
    eddDate.setDate(eddDate.getDate() + 280);

    // Calculate pregnancy weeks
    const today = new Date();
    const diffInMs = today - lmpDate;
    const weeks = Math.floor(diffInMs / (7 * 24 * 60 * 60 * 1000));

    // Update fields
    document.getElementById('pregnancy_weeks').value = weeks >= 0 ? weeks : 0;
    document.getElementById('edd_date').value = eddDate.toISOString().split('T')[0];
});

function loadAncPatientDetails() {
    ancList('anc_patient_details', {
        patient_id: ancGetPatientId()
    }, function(err, rows) {
        if (err) {
            ancToast(err);
            return;
        }
        const $tb = $('#tbl-anc-patient-details-body').empty();
        if (!rows || !rows.length) {
            $tb.append('<tr><td colspan="10"><em>No records</em></td></tr>');
            return;
        }
        rows.forEach((r, i) => {

            const actions = `
<div class="d-flex justify-content-end gap-2">
    <button class="btn btn-sm btn-info" data-view="${r.anc_patient_details_id}">View</button>
    <button class="btn btn-sm btn-outline-secondary" data-edit="${r.anc_patient_details_id}">Edit</button>
    <button class="btn btn-sm btn-outline-danger" data-del="${r.anc_patient_details_id}">Delete</button>
</div>`;

            $tb.append(`
        <tr>
          <td>${i + 1}</td>
          <td>${r.visit_date || ''}</td>
          <td>${r.gravida || ''}</td>
          <td>${r.abortions || ''}</td>
          <td>${r.blood_group || ''}</td>
          <td>${r.marital_status || ''}</td>
          <td>${r.religion || ''}</td>
          <td class="text-end">${actions}</td>
        </tr>`);
        });
        // Bind actions
        $tb.find('button[data-del]').on('click', function() {
            const id = parseInt(this.getAttribute('data-del'), 10);
            if (confirm('Delete this record?')) {
                ancDelete('anc_patient_details', id, function(err) {
                    if (err) {
                        ancToast(err);
                        return;
                    }
                    loadAncPatientDetails();
                });
            }
        });
        $tb.find('button[data-edit]').on('click', function() {
            const id = parseInt(this.getAttribute('data-edit'), 10);
            const row = rows.find(x => parseInt(x.anc_patient_details_id, 10) === id);
            if (row) {
                showAncPdForm('edit', row);
            }
        });
        $tb.find('button[data-view]').on('click', function() {
            const id = parseInt(this.getAttribute('data-view'), 10);
            const row = rows.find(x => parseInt(x.anc_patient_details_id, 10) === id);
            if (row) {
                showAncDetailsModal(row);
            }
        });

    });
}

function showAncDetailsModal(r) {
    const fields = [
        ["Visit Date", r.visit_date],
        ["Gravida", r.gravida],
        ["Abortions", r.abortions],
        ["Blood Group", r.blood_group],
        ["Marital Status", r.marital_status],
        ["Religion", r.religion],
        ["LMP Date", r.lmp_date],
        ["EDD Date", r.edd_date],
        ["Pregnancy Weeks", r.pregnancy_weeks],
        ["Term Deliveries", r.term_deliveries],
        ["Premature Deliveries", r.premature_deliveries],
        ["Alive Children", r.alive_children],
        ["Parity (Alive Births)", r.parity_with_alive_births],
        ["Months Since Last Born", r.months_since_last_born],
        ["Age of Last Born", r.age_of_last_born]
    ];

    let html = `
        <div class="row g-3">
    `;

    fields.forEach(([label, value]) => {
        html += `
            <div class="col-md-6">
                <div class="border rounded p-2 bg-light">
                    <small class="text-muted fw-semibold">${label}</small><br>
                    <span class="fs-6">${value || '<span class="text-muted">N/A</span>'}</span>
                </div>
            </div>
        `;
    });

    html += `</div>`;

    $("#anc-details-body").html(html);
    $("#ancDetailsModal").modal("show");
}



function refreshAncPd() {
    hideAncPdForm();
    loadAncPatientDetails();
}

function showAncPdForm(mode, row) {
    $('#anc-pd-form-wrap').show();
    if (mode === 'add') {
        clearAncPdForm();
    } else if (mode === 'edit' && row) {
        fillAncPdForm(row);
    }
}

function hideAncPdForm() {
    $('#anc-pd-form-wrap').hide();
    clearAncPdForm();
}

function clearAncPdForm() {
    const $f = $('#form-anc-patient-details');
    $f[0].reset();
    $f.find('[name=anc_patient_details_id]').val('');
    $f.find('[name=patient_id]').val(ancGetPatientId());
}

function fillAncPdForm(r) {
    const $f = $('#form-anc-patient-details');
    $f.find('[name=anc_patient_details_id]').val(r.anc_patient_details_id || '');
    $f.find('[name=patient_id]').val(ancGetPatientId());
    $f.find('[name=upid]').val(r.upid || '');
    // Populate religion select/other
    (function() {
        const known = new Set(['Catholic', 'Adventist', 'Pentecost', 'Protestant', 'Islam', 'Other', '']);
        const rel = r.religion || '';
        if (known.has(rel) && rel !== 'Other') {
            $('#religion_select').val(rel);
            $('#religion_other').val('').prop('disabled', true).hide();
        } else if (rel) {
            $('#religion_select').val('Other');
            $('#religion_other').val(rel).prop('disabled', false).show();
        } else {
            $('#religion_select').val('');
            $('#religion_other').val('').prop('disabled', true).hide();
        }
        if ($('#religion_select').length) {
            updateReligionUI();
        }
        $('#religion_final').val('');
    })();
    $f.find('[name=marital_status]').val(r.marital_status || '');
    $f.find('[name=blood_group]').val(r.blood_group || '');
    $f.find('[name=phone_number]').val(r.phone_number || '');
    $f.find('[name=accompanied_by_partner]').val(String(r.accompanied_by_partner ?? '0'));
    $f.find('[name=partner_name]').val(r.partner_name || '');   // the partner's patient id (or a legacy free-text name)
    $f.find('[name=visit_date]').val(r.visit_date || '');
    $f.find('[name=invoiced]').val(String(r.invoiced ?? '0'));
    $f.find('[name=term_deliveries]').val(r.term_deliveries ?? '');
    $f.find('[name=alive_children]').val(r.alive_children ?? '');
    $f.find('[name=premature_deliveries]').val(r.premature_deliveries ?? '');
    $f.find('[name=parity_with_alive_births]').val(r.parity_with_alive_births ?? '');
    $f.find('[name=months_since_last_born]').val(r.months_since_last_born ?? '');
    $f.find('[name=number_of_abortions]').val(r.number_of_abortions ?? '');
    $f.find('[name=age_of_last_born]').val(r.age_of_last_born ?? '');

    $f.find('[name=gravida]').val(r.gravida || '');
    $f.find('[name=abortions]').val(r.abortions || '0');
    $f.find('[name=lmp_date]').val(r.lmp_date || '');
    $f.find('[name=edd_date]').val(r.edd_date || '');
    $f.find('[name=pregnancy_weeks]').val(r.pregnancy_weeks || '');
    document.getElementById('gravida').dispatchEvent(new Event('input'));
    /* partner fields: prefill then re-run the show/hide + name lookup (13 Sep 2026) */
    $f.find('[name=partner_hiv_status]').val(r.partner_hiv_status || '');
    $f.find('[name=partner_hiv_type]').val(r.partner_hiv_type || '');
    $f.find('[name=partner_on_art]').val(r.partner_on_art != null ? String(r.partner_on_art) : '');
    $f.find('[name=partner_art_start_date]').val(r.partner_art_start_date || '');
    var accEl = document.getElementById('accompanied_by_partner');
    if (accEl) accEl.dispatchEvent(new Event('change', { bubbles: true }));

}

document.getElementById('gravida').addEventListener('input', function() {
    const gravida = parseInt(this.value) || 0;
    const section = document.getElementById('previousPregnancySection');

    // Show or hide the extra section
    if (gravida > 1) {
        section.style.display = 'flex';
        section.querySelectorAll('input').forEach(input => input.required = true);
    } else {
        section.style.display = 'none';
        section.querySelectorAll('input').forEach(input => input.required = false);
    }
});

// Calculate Parity with Alive Births dynamically
const inputs = ['term_deliveries', 'premature_deliveries', 'abortions'];
inputs.forEach(id => {
    document.getElementById(id).addEventListener('input', calculateParity);
});

function calculateParity() {
    const term = parseInt(document.getElementById('term_deliveries').value) || 0;
    const premature = parseInt(document.getElementById('premature_deliveries').value) || 0;
    const abortions = parseInt(document.getElementById('abortions').value) || 0;

    const parity = term + premature - abortions;
    document.getElementById('parity_with_alive_births').value = parity >= 0 ? parity : 0;
}

const ageInput = document.getElementById('age_last_born');
const monthsInput = document.getElementById('months_last_born');

ageInput.addEventListener('input', function() {
    const ageYears = parseFloat(this.value);
    if (!isNaN(ageYears)) {
        // Convert years to months
        const months = Math.round(ageYears * 12);
        monthsInput.value = months;
    } else {
        monthsInput.value = '';
    }
});

document.addEventListener("DOMContentLoaded", function() {

    const accompanied = document.getElementById('accompanied_by_partner');
    const partnerSection = document.getElementById('partnerSection');
    const partnerHiv = document.getElementById('partner_hiv_status');
    const partnerPositiveSection = document.getElementById('partnerPositiveSection');
    const partnerOnArt = document.getElementById('partner_on_art');
    const partnerArtDate = document.getElementById('partnerArtDateSection');

    // Show partner section
    accompanied.addEventListener('change', function() {
        if (this.value === '1') {
            partnerSection.style.display = 'flex';
        } else {
            partnerSection.style.display = 'none';
            partnerPositiveSection.style.display = 'none';
            partnerArtDate.style.display = 'none';
        }
    });

    // Show HIV positive details
    partnerHiv.addEventListener('change', function() {
        if (this.value === 'Positive') {
            partnerPositiveSection.style.display = 'flex';
        } else {
            partnerPositiveSection.style.display = 'none';
            partnerArtDate.style.display = 'none';
        }
    });

    // Show ART date
    partnerOnArt.addEventListener('change', function() {
        if (this.value === '1') {
            partnerArtDate.style.display = 'block';
        } else {
            partnerArtDate.style.display = 'none';
        }
    });

});
